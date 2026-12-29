<?php

namespace Tests\Feature;

use App\Enums\Grading\AnnotationSource;
use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\GradingReview;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class GradingDataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_photo_starts_unlabelled_with_its_path_hash(): void
    {
        $image = GradingImage::create(['disk' => 'grading', 'path' => 'iphone-13/front/a.jpg'])->fresh();

        $this->assertSame(ImageStatus::NEW, $image->status);
        $this->assertNull($image->split);
        $this->assertSame(GradingImage::hashPath('grading', 'iphone-13/front/a.jpg'), $image->path_hash);
    }

    public function test_the_same_photo_cannot_be_stored_twice(): void
    {
        GradingImage::factory()->create(['disk' => 'grading', 'path' => 'a.jpg']);
        GradingImage::factory()->create(['disk' => 'other', 'path' => 'a.jpg']);
        GradingImage::factory()->create(['disk' => 'grading', 'path' => 'A.jpg']);

        $this->expectException(QueryException::class);
        GradingImage::factory()->create(['disk' => 'grading', 'path' => 'a.jpg']);
    }

    public function test_long_unicode_values_fit(): void
    {
        $image = GradingImage::factory()->create([
            'path' => str_repeat('é', 1024),
            'device_model' => str_repeat('é', 191),
            'angle' => str_repeat('é', 64),
            'device_key' => str_repeat('é', 191),
        ]);

        $this->assertSame(1024, mb_strlen($image->fresh()->path));
    }

    public function test_deleting_a_product_or_user_keeps_the_grading_data(): void
    {
        $product = Product::create([
            'name' => 'Phone', 'sku' => 'PHONE', 'condition' => 0,
            'minimum_buying_price' => 10, 'waste_price' => 1,
        ]);
        $user = User::factory()->create();
        $image = GradingImage::factory()->lockedBy($user)->create(['product_id' => $product->id]);
        $batch = GradingBatch::factory()->create(['created_by' => $user->id]);
        $review = GradingReview::factory()->create(['user_id' => $user->id]);

        $product->delete();
        $user->delete();

        $this->assertNull($image->fresh()->product_id);
        $this->assertNull($image->fresh()->locked_by);
        $this->assertNull($batch->fresh()->created_by);
        $this->assertNull($review->fresh()->user_id);
        $this->assertNull($review->resultSet->fresh()->created_by);
    }

    public function test_one_batch_cannot_add_two_sets_to_a_photo(): void
    {
        $set = AnnotationSet::factory()->create();
        AnnotationSet::factory()->human()->count(2)->create(['grading_image_id' => $set->grading_image_id]);
        AnnotationSet::factory()->create(['grading_image_id' => $set->grading_image_id]);
        $this->assertSame(4, $set->image->annotationSets()->count());

        $this->expectException(QueryException::class);
        AnnotationSet::factory()->create([
            'grading_image_id' => $set->grading_image_id,
            'grading_batch_id' => $set->grading_batch_id,
        ]);
    }

    public function test_an_ai_set_can_stop_being_current_but_not_change(): void
    {
        $set = AnnotationSet::factory()->create();
        $set->update(['is_current' => false]);
        $this->assertFalse($set->fresh()->is_current);

        $this->assertThrows(fn () => $set->fresh()->update(['source' => AnnotationSource::HUMAN]), LogicException::class);
        $this->assertThrows(fn () => $set->fresh()->delete(), LogicException::class);
        $this->assertSame(AnnotationSource::AI, $set->fresh()->source);
    }

    public function test_marks_in_an_ai_set_cannot_change(): void
    {
        $mark = Annotation::factory()->create(['defect_type' => 'crack']);
        $human = AnnotationSet::factory()->human()->create();

        $this->assertThrows(fn () => $mark->fresh()->update(['defect_type' => 'dent']), LogicException::class);
        $this->assertThrows(fn () => $mark->fresh()->update(['annotation_set_id' => $human->id]), LogicException::class);
        $this->assertThrows(fn () => $mark->fresh()->delete(), LogicException::class);
        $this->assertSame('crack', $mark->fresh()->defect_type);
    }

    public function test_marks_in_a_human_set_can_change(): void
    {
        $mark = Annotation::factory()->for(AnnotationSet::factory()->human())->create(['defect_type' => 'crack']);

        $mark->update(['defect_type' => 'dent']);
        $this->assertSame('dent', $mark->fresh()->defect_type);
        $this->assertTrue($mark->delete());
    }

    public function test_a_clean_phone_differs_from_an_unreviewed_photo(): void
    {
        $unreviewed = GradingImage::factory()->create();
        $clean = AnnotationSet::factory()->human()->create()->image;

        $this->assertNull($unreviewed->currentAnnotationSet);
        $this->assertSame(AnnotationSource::HUMAN, $clean->currentAnnotationSet->source);
        $this->assertCount(0, $clean->currentAnnotationSet->annotations);
    }

    public function test_marks_keep_their_values(): void
    {
        $values = ['x' => 0.123456789, 'y' => 0.0, 'width' => 0.5, 'height' => 1.0, 'confidence' => 0.875];
        $mark = Annotation::factory()->create([...$values, 'polygon' => [[0.1, 0.2], [0.3, 0.4], [0.5, 0.6]]])->fresh();

        $this->assertEqualsWithDelta($values, $mark->only(array_keys($values)), 1e-12);
        $this->assertSame([[0.1, 0.2], [0.3, 0.4], [0.5, 0.6]], $mark->polygon);
    }

    public function test_a_review_links_the_ai_set_to_the_human_set(): void
    {
        $review = GradingReview::factory()->create();

        $this->assertTrue($review->image->is($review->reviewedSet->image));
        $this->assertTrue($review->image->is($review->resultSet->image));
        $this->assertTrue($review->resultSet->parent->is($review->reviewedSet));
        $this->assertTrue($review->image->currentAnnotationSet->is($review->resultSet));
        $this->assertNull(GradingReview::factory()->skipped()->create()->result_set_id);
    }

    public function test_splits_are_stored(): void
    {
        $this->assertSame(DatasetSplit::TEST, GradingImage::factory()->test()->create()->fresh()->split);
        $this->assertSame(DatasetSplit::TRAIN, GradingImage::factory()->train()->create()->fresh()->split);
    }

    public function test_the_migrations_can_be_rolled_back_and_run_again(): void
    {
        $tables = ['grading_images', 'grading_batches', 'annotation_sets', 'annotations', 'grading_reviews', 'grading_batch_items'];
        $files = array_reverse(glob(database_path('migrations/2026_12_28_00000*.php')));
        $this->assertCount(5, $files);

        foreach ($files as $file) {
            (require $file)->down();
        }
        foreach ($tables as $table) {
            $this->assertFalse(Schema::hasTable($table));
        }

        foreach (array_reverse($files) as $file) {
            (require $file)->up();
        }
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }
}
