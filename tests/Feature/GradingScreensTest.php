<?php

namespace Tests\Feature;

use App\Enums\Grading\DatasetSplit;
use App\Enums\Grading\ImageStatus;
use App\Filament\Hub\Resources\GradingBatches\GradingBatchResource;
use App\Filament\Hub\Resources\GradingBatches\Pages\ListGradingBatches;
use App\Filament\Hub\Resources\GradingImages\GradingImageResource;
use App\Filament\Hub\Resources\GradingImages\Pages\ListGradingImages;
use App\Models\Annotation;
use App\Models\AnnotationSet;
use App\Models\GradingBatch;
use App\Models\GradingImage;
use App\Models\User;
use App\Services\ApiTokenService;
use App\Services\Grading\LabelingService;
use Database\Seeders\ShieldSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GradingScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('grading');
        Storage::fake('grading_derived');
        Filament::setCurrentPanel(Filament::getPanel('hub'));

        foreach (['GradingImage', 'GradingBatch'] as $subject) {
            foreach (['ViewAny', 'View', 'Create', 'Update'] as $prefix) {
                Permission::create(['name' => "{$prefix}:{$subject}", 'guard_name' => 'web']);
            }
        }
        Role::create(['name' => 'super_admin', 'guard_name' => 'web'])->givePermissionTo(Permission::all());
        $this->seed(ShieldSeeder::class);
    }

    #[DataProvider('roles')]
    public function test_only_editors_and_super_admins_can_open_the_screens_and_photos(?string $role, int $status): void
    {
        $image = $this->photo();
        $this->actingAs($this->user($role));

        $this->get(GradingImageResource::getUrl())->assertStatus($status);
        $this->get(GradingBatchResource::getUrl())->assertStatus($status);
        $this->get($this->photoUrl($image))->assertStatus($status);
    }

    public static function roles(): array
    {
        return [
            'super_admin' => ['super_admin', 200],
            'editor' => ['editor', 200],
            'analyst' => ['analyst', 403],
            'viewer' => ['viewer', 403],
            'no role' => [null, 403],
        ];
    }

    public function test_opening_an_admin_page_does_not_log_in_to_another_service(): void
    {
        $this->mock(ApiTokenService::class)->shouldNotReceive('fetchToken', 'getToken', 'isTokenExpired');
        $this->actingAs($this->user('editor'));

        $this->get(GradingImageResource::getUrl())->assertOk();
    }

    public function test_a_photo_needs_a_login(): void
    {
        $this->get($this->photoUrl($this->photo()))->assertRedirect(Filament::getLoginUrl());
    }

    public function test_a_photo_is_served_privately(): void
    {
        $this->actingAs($this->user('editor'));

        $response = $this->get($this->photoUrl($this->photo()))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($response->streamedContent())[2]);
    }

    public function test_missing_files_and_other_file_types_are_not_served(): void
    {
        $this->actingAs($this->user('editor'));
        $html = GradingImage::factory()->create(['path' => 'a/b/c.html']);
        Storage::disk('grading')->put($html->path, '<script></script>');

        $this->get($this->photoUrl($html))->assertNotFound();
        $this->get($this->photoUrl(GradingImage::factory()->create()))->assertNotFound();
    }

    public function test_clicking_a_photo_shows_it_with_marks_that_can_be_switched_off(): void
    {
        $this->actingAs($this->user('editor'));
        $image = $this->labelled(GradingImage::factory()->create(['device_model' => 'iPhone 13', 'angle' => 'back']));

        Livewire::test(ListGradingImages::class)->mountTableAction('view_photo', $image)
            ->assertMountedActionModalSee(['iPhone 13, back', 'Show marks', '1 Scratch', '80% sure'])
            ->assertMountedActionModalSeeHtml(['size=review', 'x="0.1" y="0.2" width="0.3" height="0.4"']);
    }

    public function test_the_popup_has_no_switch_without_marks(): void
    {
        $this->actingAs($this->user('editor'));
        $clean = GradingImage::factory()->create();
        AnnotationSet::factory()->for($clean, 'image')->create(['is_current' => true]);

        foreach ([[GradingImage::factory()->create(), 'Not labelled yet'], [$clean, 'No damage found']] as [$image, $note]) {
            Livewire::test(ListGradingImages::class)->mountTableAction('view_photo', $image)
                ->assertMountedActionModalSee($note)->assertMountedActionModalDontSee('Show marks');
        }
    }

    public function test_the_popup_never_shows_marks_on_a_test_photo(): void
    {
        $this->actingAs($this->user('editor'));
        $image = $this->labelled(GradingImage::factory()->create(['split' => DatasetSplit::TEST]));

        Livewire::test(ListGradingImages::class)->mountTableAction('view_photo', $image)
            ->assertMountedActionModalSee('never shown here')->assertMountedActionModalDontSee(['Show marks', 'Scratch']);
    }

    private function labelled(GradingImage $image): GradingImage
    {
        AnnotationSet::factory()->for($image, 'image')->create(['is_current' => true])->annotations()->create([
            'defect_type' => 'scratch', 'x' => .1, 'y' => .2, 'width' => .3, 'height' => .4, 'confidence' => .8,
        ]);

        return $image;
    }

    public function test_an_empty_list_says_why_it_is_empty(): void
    {
        $this->actingAs($this->user('editor'));
        Livewire::test(ListGradingImages::class)->assertSee('once they are imported');

        GradingImage::factory()->create();
        Livewire::test(ListGradingImages::class)->set('activeTab', 'failed')
            ->assertSee('Try the All tab')->assertDontSee('once they are imported');
    }

    public function test_photos_can_be_filtered(): void
    {
        $this->actingAs($this->user('editor'));
        $a = GradingImage::factory()->create(['device_model' => 'a', 'angle' => 'front']);
        $b = GradingImage::factory()->test()->create(['device_model' => 'b', 'angle' => 'back']);
        $batch = app(LabelingService::class)->send([$a->id], auth()->user());

        foreach ([['device_model', ['a']], ['angle', ['front']], ['batch', $batch->id]] as [$filter, $value]) {
            Livewire::test(ListGradingImages::class)
                ->assertCanSeeTableRecords([$a, $b])
                ->filterTable($filter, $value)
                ->assertCanSeeTableRecords([$a])
                ->assertCanNotSeeTableRecords([$b]);
        }
        Livewire::test(ListGradingImages::class)->filterTable('split', 'test')
            ->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a]);
        Livewire::test(ListGradingImages::class)->set('activeTab', 'queued')
            ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
        Livewire::withQueryParams(['filters' => ['batch' => ['value' => $batch->id]]])->test(ListGradingImages::class)
            ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
    }

    public function test_the_tabs_count_photos_per_status(): void
    {
        $this->actingAs($this->user('editor'));
        GradingImage::factory()->count(3)->create();
        GradingImage::factory()->count(2)->create(['status' => ImageStatus::FAILED]);

        $tabs = Livewire::test(ListGradingImages::class)->instance()->getTabs();

        $this->assertSame(['5', '3', '2', '0'], [
            $tabs['all']->getBadge(), $tabs['new']->getBadge(), $tabs['failed']->getBadge(), $tabs['reviewed']->getBadge(),
        ]);
    }

    public function test_selected_photos_are_sent_after_confirming(): void
    {
        $this->actingAs($this->user('editor'));
        $photos = GradingImage::factory()->count(3)->create();
        $other = GradingImage::factory()->create();

        Livewire::test(ListGradingImages::class)
            ->selectTableRecords($photos->modelKeys())
            ->mountTableBulkAction('send_for_labelling', $photos)
            ->assertMountedActionModalSee('Send 3 photos for labelling?')
            ->callMountedTableBulkAction()
            ->assertNotified('Batch 1: 3 photos sent');

        $this->assertSame(3, GradingBatch::sole()->total);
        $this->assertSame(auth()->id(), GradingBatch::sole()->created_by);
        $this->assertSame(ImageStatus::NEW, $other->fresh()->status);
    }

    public function test_photos_that_cannot_be_sent_cannot_be_selected(): void
    {
        $this->actingAs($this->user('editor'));
        $table = Livewire::test(ListGradingImages::class)->instance()->getTable();

        $this->assertTrue($table->isRecordSelectable(GradingImage::factory()->create()));
        $this->assertFalse($table->isRecordSelectable(GradingImage::factory()->test()->create()));
        $this->assertFalse($table->isRecordSelectable(GradingImage::factory()->create(['status' => ImageStatus::QUEUED])));
        $this->assertTrue($table->selectsCurrentPageOnly());
    }

    public function test_a_balanced_set_is_picked_and_sent(): void
    {
        $this->actingAs($this->user('editor'));
        GradingImage::factory()->count(6)->create();

        Livewire::test(ListGradingImages::class)
            ->callAction('pick_balanced_set', ['count' => 501])
            ->assertHasActionErrors(['count']);
        $this->assertDatabaseCount('grading_batches', 0);

        Livewire::test(ListGradingImages::class)
            ->callAction('pick_balanced_set', ['count' => 4])
            ->assertHasNoActionErrors();
        $this->assertSame(4, GradingBatch::sole()->total);
    }

    public function test_someone_who_may_only_look_cannot_send_or_retry(): void
    {
        $user = $this->user(null)->givePermissionTo(['ViewAny:GradingImage', 'View:GradingImage', 'ViewAny:GradingBatch', 'View:GradingBatch']);
        $this->actingAs($user);
        $batch = GradingBatch::factory()->create(['failed' => 1]);

        Livewire::test(ListGradingImages::class)
            ->assertActionHidden('pick_balanced_set')
            ->assertTableBulkActionHidden('send_for_labelling');
        Livewire::test(ListGradingBatches::class)->assertTableActionHidden('retry_failed', $batch);
    }

    public function test_failed_photos_can_be_retried_from_the_batch_list(): void
    {
        $this->actingAs($this->user('editor'));
        $image = GradingImage::factory()->create();
        $batch = app(LabelingService::class)->send([$image->id], auth()->user());
        Livewire::test(ListGradingBatches::class)->assertTableActionHidden('retry_failed', $batch);

        $batch->items()->update(['status' => 'failed', 'error' => 'The photo file is missing.']);
        $image->update(['status' => ImageStatus::FAILED]);
        app(LabelingService::class)->refreshProgress($batch);

        Livewire::test(ListGradingBatches::class)
            ->assertSee('1 of 1')
            ->assertSee('The photo file is missing.')
            ->callTableAction('retry_failed', $batch->fresh())
            ->assertNotified('1 photo queued again');
        $this->assertSame(ImageStatus::QUEUED, $image->fresh()->status);
    }

    public function test_the_label_summary_is_shown(): void
    {
        $this->actingAs($this->user('editor'));
        $labelled = GradingImage::factory()->create(['status' => ImageStatus::NEEDS_REVIEW]);
        Annotation::factory()->count(2)->for(AnnotationSet::factory()->for($labelled, 'image'))->create();
        AnnotationSet::factory()->for(GradingImage::factory(), 'image')->create();

        Livewire::test(ListGradingImages::class)->assertSee('2 marks')->assertSee('No damage found');
    }

    public function test_labels_are_never_shown_for_test_photos(): void
    {
        $this->actingAs($this->user('editor'));
        $photo = GradingImage::factory()->test()->create();
        Annotation::factory()->count(2)->for(AnnotationSet::factory()->for($photo, 'image'))->create();

        Livewire::test(ListGradingImages::class)->assertSee('Test photo')->assertDontSee('2 marks');
    }

    private function photo(): GradingImage
    {
        $image = GradingImage::factory()->create();
        ob_start();
        imagejpeg(imagecreatetruecolor(60, 40));
        Storage::disk('grading')->put($image->path, ob_get_clean());

        return $image;
    }

    private function photoUrl(GradingImage $image): string
    {
        return route('filament.hub.grading.photo', $image);
    }

    private function user(?string $role): User
    {
        $user = User::factory()->create();

        return $role === null ? $user : $user->assignRole($role);
    }
}
