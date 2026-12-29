<?php

namespace Tests\Feature;

use App\Enums\Grading\AnnotationSource;
use App\Enums\Grading\ImageStatus;
use App\Enums\Grading\ReviewOutcome;
use App\Exceptions\Grading\ReviewConflictException;
use App\Filament\Hub\Pages\ReviewGradingImages;
use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingImage;
use App\Models\GradingReview;
use App\Models\User;
use App\Services\Grading\ReviewService;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GradingReviewTest extends TestCase
{
    use RefreshDatabase;

    private ReviewService $reviews;

    private User $anna;

    private User $ben;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reviews = app(ReviewService::class);
        $this->anna = $this->reviewer();
        $this->ben = $this->reviewer();
    }

    public function test_photos_come_lowest_confidence_first_with_empty_ones_mixed_in(): void
    {
        $order = [];
        foreach ([[0.9, 0.5], [0.95, 0.2], [0.8], [0.7], [0.99]] as $confidences) {
            $order[] = $this->photo($confidences)->id;
        }
        $empty = [$this->photo([])->id, $this->photo([])->id];
        [$c50, $c20, $c80, $c70, $c99] = $order;

        $seen = [];
        while ($photo = $this->reviews->claimNext($this->anna)) {
            $seen[] = $photo->id;
            $this->approve($photo, $this->anna);
        }

        $this->assertSame([$c20, $c50, $c70, $empty[0], $c80, $c99, $empty[1]], $seen);
    }

    public function test_only_photos_waiting_for_review_are_handed_out(): void
    {
        foreach (ImageStatus::cases() as $status) {
            if ($status !== ImageStatus::NEEDS_REVIEW) {
                $this->photo([0.5])->update(['status' => $status]);
            }
        }
        $this->photo([0.5])->update(['split' => 'test']);
        GradingImage::factory()->create(['status' => ImageStatus::NEEDS_REVIEW]);

        $this->assertNull($this->reviews->claimNext($this->anna));
        $this->assertSame(0, $this->reviews->remaining());
    }

    public function test_two_reviewers_never_get_the_same_photo(): void
    {
        $photos = collect(range(1, 6))->map(fn () => $this->photo([0.5]));
        $seen = [];

        for ($i = 0; $i < 3; $i++) {
            $a = $this->reviews->claimNext($this->anna);
            $b = $this->reviews->claimNext($this->ben);
            $seen = [...$seen, $a->id, $b->id];
            $this->approve($a, $this->anna);
            $this->approve($b, $this->ben);
        }

        $this->assertEqualsCanonicalizing($photos->pluck('id')->all(), $seen);
    }

    public function test_a_photo_taken_between_looking_and_claiming_is_not_shared(): void
    {
        [$first, $second] = [$this->photo([0.1]), $this->photo([0.2])];
        $ben = null;

        // Ben claims right after Anna's search found the first photo, before her claim.
        DB::listen(function (QueryExecuted $query) use (&$ben): void {
            if ($ben === null && str_contains($query->sql, 'min(annotations.confidence)')) {
                $ben = false;
                $ben = $this->reviews->claimNext($this->ben);
            }
        });
        $anna = $this->reviews->claimNext($this->anna);

        $this->assertTrue($ben->is($first));
        $this->assertTrue($anna->is($second));
    }

    public function test_a_reviewer_gets_their_own_photo_back_after_leaving(): void
    {
        $this->photo([0.5]);
        $this->photo([0.6]);
        $this->freezeTime();

        $photo = $this->reviews->claimNext($this->anna);

        // Twice at the same moment: nothing in the row changes the second time.
        $this->assertTrue($photo->is($this->reviews->claimNext($this->anna)));
        $this->assertTrue($photo->locked_until->equalTo(now()->addMinutes(10)->startOfSecond()));
    }

    public function test_an_expired_photo_goes_to_someone_else_and_the_late_decision_is_refused(): void
    {
        $this->photo([0.5]);
        $photo = $this->reviews->claimNext($this->anna);

        $this->travel(9)->minutes();
        $this->assertNull($this->reviews->claimNext($this->ben));

        $this->travel(2)->minutes();
        $this->assertTrue($photo->is($this->reviews->claimNext($this->ben)));

        $this->assertThrows(fn () => $this->approve($photo, $this->anna), ReviewConflictException::class);
        $this->assertDatabaseCount('grading_reviews', 0);

        $this->approve($photo, $this->ben);
        $this->assertThrows(fn () => $this->approve($photo, $this->anna), ReviewConflictException::class);
        $this->assertSame($this->ben->id, GradingReview::sole()->user_id);
        $this->assertSame(1, AnnotationSet::where('source', 'human')->count());
    }

    public function test_a_late_decision_is_kept_when_nobody_else_took_the_photo(): void
    {
        $this->photo([0.5]);
        $photo = $this->reviews->claimNext($this->anna);
        $this->travel(2)->hours();

        $this->approve($photo, $this->anna);

        $this->assertSame(ImageStatus::REVIEWED, $photo->fresh()->status);
    }

    public function test_approving_copies_the_marks_and_leaves_the_ai_set_alone(): void
    {
        $photo = $this->photo([0.4, 0.9]);
        $ai = $photo->currentAnnotationSet;
        $before = $ai->annotations()->orderBy('id')->get()->toArray();
        $this->reviews->claimNext($this->anna);

        $review = $this->approve($photo, $this->anna, seconds: 12);

        $human = $photo->fresh()->currentAnnotationSet;
        $this->assertSame(ReviewOutcome::APPROVED, $review->outcome);
        $this->assertSame(12, $review->seconds_spent);
        $this->assertSame([$ai->id, $human->id], [$review->reviewed_set_id, $review->result_set_id]);
        $this->assertSame([AnnotationSource::HUMAN, $ai->id, $this->anna->id], [$human->source, $human->parent_id, $human->created_by]);
        $fields = ['defect_type', 'x', 'y', 'width', 'height', 'polygon', 'confidence', 'note'];
        $this->assertEquals(
            array_map(fn (array $mark) => array_intersect_key($mark, array_flip($fields)), $before),
            $human->annotations()->orderBy('id')->get($fields)->toArray(),
        );
        $this->assertSame($before, $ai->annotations()->orderBy('id')->get()->toArray());
        $this->assertFalse($ai->fresh()->is_current);
        $this->assertNull($photo->fresh()->locked_by);
    }

    public function test_removing_a_wrong_mark_is_a_correction(): void
    {
        $photo = $this->photo([0.4, 0.9]);
        [$wrong, $right] = $photo->currentAnnotationSet->annotations()->orderBy('id')->get()->all();
        $this->reviews->claimNext($this->anna);

        $review = $this->approve($photo, $this->anna, [$wrong->id]);

        $this->assertSame(ReviewOutcome::CORRECTED, $review->outcome);
        $this->assertSame([$right->confidence], $review->resultSet->annotations->pluck('confidence')->all());
        $this->assertModelExists($wrong);
    }

    public function test_a_clean_phone_becomes_a_human_set_without_marks(): void
    {
        $photo = $this->photo([]);
        $this->reviews->claimNext($this->anna);

        $review = $this->approve($photo, $this->anna);

        $this->assertSame(ReviewOutcome::APPROVED, $review->outcome);
        $this->assertCount(0, $review->resultSet->annotations);
        $this->assertSame(ImageStatus::REVIEWED, $photo->fresh()->status);
    }

    public function test_missed_damage_keeps_the_right_marks_and_asks_for_drawing(): void
    {
        $photo = $this->photo([0.4, 0.9]);
        $wrong = $photo->currentAnnotationSet->annotations()->orderBy('id')->first();
        $this->reviews->claimNext($this->anna);

        $review = $this->reviews->reportMissedDamage($photo->id, $photo->currentAnnotationSet->id, $this->anna, [$wrong->id]);

        $this->assertSame(ReviewOutcome::MISSED_DAMAGE, $review->outcome);
        $this->assertCount(1, $review->resultSet->annotations);
        $this->assertSame(ImageStatus::NEEDS_DRAWING, $photo->fresh()->status);
    }

    public function test_skipping_stores_the_reason_and_no_labels(): void
    {
        $photo = $this->photo([0.4]);
        $this->reviews->claimNext($this->anna);

        $review = $this->reviews->skip($photo->id, $photo->currentAnnotationSet->id, $this->anna, 'blurry');

        $this->assertSame([ReviewOutcome::SKIPPED, 'blurry', null], [$review->outcome, $review->skip_reason, $review->result_set_id]);
        $this->assertSame(ImageStatus::SKIPPED, $photo->fresh()->status);
        $this->assertSame(AnnotationSource::AI, $photo->fresh()->currentAnnotationSet->source);
    }

    public function test_marks_of_another_photo_and_test_photos_are_refused(): void
    {
        $photo = $this->photo([0.4]);
        $foreign = $this->photo([0.9])->currentAnnotationSet->annotations->first();
        $this->reviews->claimNext($this->anna);

        $this->assertThrows(fn () => $this->approve($photo, $this->anna, [$foreign->id]), ReviewConflictException::class);
        $photo->update(['split' => 'test']);
        $this->assertThrows(fn () => $this->approve($photo, $this->anna), ReviewConflictException::class);
        $this->assertDatabaseCount('grading_reviews', 0);
        $this->assertTrue($photo->currentAnnotationSet->fresh()->is_current);
    }

    #[DataProvider('outcomes')]
    public function test_the_last_decision_can_be_undone(string $method, array $arguments): void
    {
        $photo = $this->photo([0.4, 0.9]);
        $other = $this->photo([0.95]);
        $ai = $photo->currentAnnotationSet;
        $this->reviews->claimNext($this->anna);
        $review = $this->reviews->{$method}($photo->id, $ai->id, $this->anna, ...$arguments);
        $this->reviews->claimNext($this->anna);

        $this->assertThrows(fn () => $this->reviews->undo($review->id, $this->ben), ReviewConflictException::class);
        $restored = $this->reviews->undo($review->id, $this->anna);

        $this->assertTrue($restored->is($photo));
        $this->assertSame([ImageStatus::NEEDS_REVIEW, $this->anna->id], [$photo->fresh()->status, $photo->fresh()->locked_by]);
        $this->assertTrue($photo->fresh()->currentAnnotationSet->is($ai));
        $this->assertNull($other->fresh()->locked_by);
        $this->assertDatabaseCount('grading_reviews', 0);
        $this->assertSame(0, AnnotationSet::where('source', 'human')->count());
        $this->assertDatabaseCount('annotations', 3);
        $this->assertThrows(fn () => $this->reviews->undo($review->id, $this->anna), ReviewConflictException::class);
        $this->assertTrue($photo->is($this->reviews->claimNext($this->anna)));
    }

    public static function outcomes(): array
    {
        return [
            'approve' => ['approve', []],
            'missed damage' => ['reportMissedDamage', []],
            'skip' => ['skip', ['blurry']],
        ];
    }

    public function test_undo_is_refused_once_the_photo_has_moved_on(): void
    {
        $photo = $this->photo([0.4]);
        $this->reviews->claimNext($this->anna);
        $review = $this->approve($photo, $this->anna);
        $photo->fresh()->currentAnnotationSet->update(['is_current' => false]);
        AnnotationSet::factory()->human()->create(['grading_image_id' => $photo->id]);

        $this->assertThrows(fn () => $this->reviews->undo($review->id, $this->anna), ReviewConflictException::class);
        $this->assertModelExists($review);
    }

    public function test_the_page_shows_the_photo_its_marks_and_the_shortcuts(): void
    {
        $photo = $this->photo([0.43], ['defect_type' => 'dent']);
        $this->signIn($this->anna);

        $this->get(ReviewGradingImages::getUrl())
            ->assertOk()
            ->assertSee(route('filament.hub.grading.photo', $photo))
            ->assertSee('Dent')
            ->assertSee('43% sure')
            ->assertSee('1 photo left to review')
            ->assertSee('Test labels')
            ->assertSee('Keyboard shortcuts');
    }

    public function test_every_page_action_works_and_moves_on(): void
    {
        $photos = collect([0.1, 0.2, 0.3])->map(fn (float $confidence) => $this->photo([$confidence, 0.99]));
        $this->signIn($this->anna);
        $wrong = $photos[0]->currentAnnotationSet->annotations()->orderBy('id')->first();

        $this->freezeTime();
        $page = Livewire::test(ReviewGradingImages::class)->assertSet('imageId', $photos[0]->id);
        $this->travel(7)->seconds();
        $page->call('approve', $photos[0]->id, [$wrong->id])
            ->assertSee('Last decision: Corrected')
            ->assertSet('imageId', $photos[1]->id)
            ->call('missedDamage', $photos[1]->id, [])
            ->assertSee('Last decision: Missed damage')
            ->assertSet('imageId', $photos[2]->id)
            ->call('skip', $photos[2]->id, 'cut_off')
            ->assertSet('imageId', null)
            ->assertSee('Nothing to review right now')
            ->call('undo')
            ->assertSet('imageId', $photos[2]->id)
            ->assertDontSee('Last decision');

        $this->assertSame(['corrected', 'missed_damage'], GradingReview::orderBy('id')->pluck('outcome')->map->value->all());
        $this->assertSame(7, GradingReview::orderBy('id')->first()->seconds_spent);
    }

    public function test_a_second_press_does_not_decide_the_next_photo(): void
    {
        [$first, $second] = [$this->photo([0.1]), $this->photo([0.2])];
        $this->signIn($this->anna);

        Livewire::test(ReviewGradingImages::class)
            ->call('approve', $first->id, [])
            ->call('approve', $first->id, [])
            ->assertSet('imageId', $second->id);

        $this->assertSame(ImageStatus::NEEDS_REVIEW, $second->fresh()->status);
        $this->assertDatabaseCount('grading_reviews', 1);
    }

    public function test_the_page_explains_a_lost_photo_and_moves_on(): void
    {
        [$first, $second] = [$this->photo([0.1]), $this->photo([0.2])];
        $this->signIn($this->anna);
        $page = Livewire::test(ReviewGradingImages::class);

        $this->travel(11)->minutes();
        $this->reviews->claimNext($this->ben);

        $page->call('approve', $first->id, [])->assertNotified('Not saved')->assertSet('imageId', $second->id);
        $this->assertDatabaseCount('grading_reviews', 0);
    }

    public function test_bad_input_and_changed_state_are_refused(): void
    {
        $photo = $this->photo([0.1]);
        $this->signIn($this->anna);

        Livewire::test(ReviewGradingImages::class)->call('skip', $photo->id, 'because')->assertStatus(422);
        Livewire::test(ReviewGradingImages::class)->call('approve', $photo->id, ['1 or 1'])->assertStatus(422);
        $this->assertThrows(fn () => Livewire::test(ReviewGradingImages::class)->set('imageId', 99));
        $this->assertDatabaseCount('grading_reviews', 0);
    }

    public function test_the_page_needs_both_permissions_for_every_action(): void
    {
        $photo = $this->photo([0.1]);
        $this->signIn($this->hubUser());
        $this->get(ReviewGradingImages::getUrl())->assertForbidden();
        $this->signIn($this->hubUser()->givePermissionTo('View:ReviewGradingImages'));
        $this->get(ReviewGradingImages::getUrl())->assertForbidden();
        $this->signIn($this->hubUser()->givePermissionTo('Update:GradingImage'));
        $this->get(ReviewGradingImages::getUrl())->assertForbidden();

        foreach ([['approve', $photo->id, []], ['missedDamage', $photo->id, []], ['skip', $photo->id, 'blurry'], ['undo'], ['loadNext']] as $call) {
            $this->anna->givePermissionTo('Update:GradingImage');
            $this->signIn($this->anna->fresh());
            $page = Livewire::test(ReviewGradingImages::class);
            $this->anna->revokePermissionTo('Update:GradingImage');
            $this->signIn($this->anna->fresh());
            $page->call(...$call)->assertForbidden();
        }
        $this->assertDatabaseCount('grading_reviews', 0);
    }

    /** @param  list<float>  $confidences  one mark for each */
    private function photo(array $confidences, array $mark = []): GradingImage
    {
        $set = AnnotationSet::factory()
            ->for(GradingImage::factory()->state(['status' => ImageStatus::NEEDS_REVIEW]), 'image')
            ->create();
        foreach ($confidences as $confidence) {
            Annotation::factory()->for($set)->create([...$mark, 'confidence' => $confidence]);
        }

        return $set->image;
    }

    /** @param  list<int>  $removed */
    private function approve(GradingImage $photo, User $user, array $removed = [], int $seconds = 0): GradingReview
    {
        $setId = $photo->annotationSets()->where('source', 'ai')->value('id');

        return $this->reviews->approve($photo->id, $setId, $user, $removed, $seconds);
    }

    private function reviewer(): User
    {
        foreach (['View:ReviewGradingImages', 'Update:GradingImage', 'View:GradingImage'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        return $this->hubUser()->givePermissionTo(['View:ReviewGradingImages', 'Update:GradingImage', 'View:GradingImage']);
    }

    private function hubUser(): User
    {
        return User::factory()->create()->assignRole(Role::findOrCreate('editor', 'web'));
    }

    private function signIn(User $user): void
    {
        Filament::setCurrentPanel(Filament::getPanel('hub'));
        $this->actingAs($user);
    }
}
