<?php

namespace Tests\Feature;

use App\Enums\Prices\PartQuality;
use App\Enums\Prices\PriceKind;
use App\Enums\Prices\PriceSourceType;
use App\Filament\Hub\Pages\AddPartPrices;
use App\Filament\Hub\Pages\UploadPartPrices;
use App\Filament\Hub\Resources\PriceObservations\Pages\ListPriceObservations;
use App\Filament\Hub\Resources\PriceSources\Pages\ManagePriceSources;
use App\Models\Part;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use App\Models\Product;
use App\Models\User;
use App\Services\Prices\PartPriceRecorder;
use App\Services\Prices\PartPriceSheet;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PartPriceTest extends TestCase
{
    use RefreshDatabase;

    private Part $screen;

    private Part $battery;

    private PriceSource $shop;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Storage::fake('price_receipts');
        Filament::setCurrentPanel(Filament::getPanel('hub'));

        foreach (['PriceSource', 'PriceObservation', 'SourceListing', 'PriceSyncRun'] as $subject) {
            foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete', 'ForceDelete'] as $prefix) {
                Permission::create(['name' => "{$prefix}:{$subject}", 'guard_name' => 'web']);
            }
        }
        Role::create(['name' => 'super_admin', 'guard_name' => 'web'])->givePermissionTo(Permission::all());
        $this->seed(ShieldSeeder::class);

        $phone = Product::create(['sku' => 'P1', 'name' => 'Phone One', 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]);
        $this->part($phone, 'Functional Device', 0);
        $this->part($phone, 'Untyped', null);
        $this->screen = $this->part($phone, 'Screen', 3);
        $this->battery = $this->part($phone, 'Battery', 2);
        $this->shop = PriceSource::create(['name' => 'Corner shop', 'type' => PriceSourceType::SHOP]);
    }

    public function test_a_collector_adds_part_after_part_and_no_live_price_changes(): void
    {
        $this->actingAs($collector = $this->user('price_collector'));
        $live = Part::orderBy('id')->get()->toArray();

        $page = Livewire::test(AddPartPrices::class)
            ->fillForm(['source' => $this->shop->id, 'product' => $this->screen->product_id])
            ->fillForm(['part' => $this->screen->id, 'amount' => '1250.50', 'note' => 'With frame'])
            ->call('save')->assertHasNoFormErrors()->assertNotified('Price saved')
            ->assertSee('Added by you today')->assertSee('1,250.50 EGP')
            // The shop and device stay for the next part.
            ->assertFormSet(['source' => $this->shop->id, 'product' => $this->screen->product_id, 'part' => null, 'amount' => null, 'note' => null]);
        $page->fillForm(['part' => $this->battery->id, 'quality' => 'copy', 'amount' => 300])->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseCount('price_observations', 2);
        $price = PriceObservation::orderBy('id')->first();
        $this->assertSame(['1250.50', 'EGP', 'With frame', $collector->id], [$price->amount, $price->currency, $price->note, $price->entered_by]);
        $this->assertSame(PriceKind::QUOTED, $price->kind);
        $this->assertSame('Phone One, Screen, Original', $price->item->label());
        $this->assertSame($live, Part::orderBy('id')->get()->toArray());

        // The shop is remembered on the next visit to the page.
        Livewire::test(AddPartPrices::class)->assertFormSet(['source' => $this->shop->id]);
    }

    public function test_wrong_input_is_refused(): void
    {
        $this->actingAs($this->user('price_collector'));
        $off = PriceSource::create(['name' => 'Closed', 'type' => 'shop', 'is_active' => false]);
        $other = $this->part(Product::create(['sku' => 'P2', 'name' => 'Phone Two', 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]), 'Screen', 3);
        $good = ['source' => $this->shop->id, 'product' => $this->screen->product_id, 'part' => $this->screen->id, 'amount' => 10];

        foreach ([
            ['source', $off->id], ['part', $other->id], ['part', Part::where('type', 0)->value('id')], ['part', Part::whereNull('type')->value('id')],
            ['amount', 0], ['amount', -5], ['amount', 1.234], ['amount', 2000000], ['amount', null],
            ['date', PriceObservation::today()->addDay()->toDateString()], ['source', null],
        ] as [$field, $value]) {
            Livewire::test(AddPartPrices::class)->fillForm($good)->fillForm([$field => $value])->call('save')->assertHasFormErrors([$field]);
        }
        $this->assertDatabaseCount('price_observations', 0);
    }

    public function test_the_date_follows_egypt_just_after_midnight(): void
    {
        $this->travelTo('2026-12-29 22:30:00');
        $this->actingAs($this->user('price_collector'));

        Livewire::test(AddPartPrices::class)->assertFormSet(['date' => '2026-12-30'])
            ->fillForm(['source' => $this->shop->id, 'product' => $this->screen->product_id])
            ->fillForm(['part' => $this->screen->id, 'amount' => 10])
            ->call('save')->assertHasNoFormErrors()->assertSee('Added by you today');
        $this->assertSame('2026-12-30', PriceObservation::sole()->observed_on->toDateString());
        $this->get('/hub')->assertSeeInOrder(['Added today', '1']);
    }

    public function test_the_same_price_is_counted_once(): void
    {
        $user = $this->user('editor');
        [$first, $isNew] = $this->record($this->screen, 100, $user);
        [$again, $isNewAgain] = $this->record($this->screen, 100, $user);

        $this->assertTrue($isNew);
        $this->assertFalse($isNewAgain);
        $this->assertTrue($first->is($again));
        $this->assertTrue($this->record($this->screen, 101, $user)[1]);
        $this->assertTrue($this->record($this->screen, 100, $user, quality: PartQuality::COPY)[1]);
        $this->assertTrue($this->record($this->screen, 100, $user, daysAgo: 1)[1]);
        $this->assertDatabaseCount('market_items', 2);
    }

    public function test_a_receipt_is_stored_privately_and_shown_only_to_those_who_may_see_the_price(): void
    {
        $this->actingAs($collector = $this->user('price_collector'));
        $page = Livewire::test(AddPartPrices::class)
            ->fillForm(['source' => $this->shop->id, 'product' => $this->screen->product_id, 'receipt' => UploadedFile::fake()->image('receipt.jpg', 60, 40)]);
        $page->fillForm(['part' => $this->screen->id, 'amount' => 10])->call('save')->assertHasNoFormErrors();
        $page->fillForm(['part' => $this->battery->id, 'amount' => 20])->call('save')->assertHasNoFormErrors();

        $this->assertCount(1, Storage::disk('price_receipts')->allFiles());
        $this->assertSame(2, PriceObservation::whereNotNull('receipt_path')->count());
        $url = route('filament.hub.prices.receipt', PriceObservation::first());
        $this->assertStringContainsString('private', $this->get($url)->assertOk()->headers->get('Cache-Control'));

        $this->actingAs($this->user('price_collector'))->get($url)->assertForbidden();
        $this->actingAs($this->user('viewer'))->get($url)->assertForbidden();
        $this->actingAs($this->user('editor'))->get($url)->assertOk();
    }

    public function test_a_file_that_is_not_a_photo_is_refused(): void
    {
        $this->actingAs($this->user('price_collector'));
        Livewire::test(AddPartPrices::class)
            ->fillForm(['source' => $this->shop->id, 'product' => $this->screen->product_id, 'part' => $this->screen->id, 'amount' => 10, 'receipt' => UploadedFile::fake()->createWithContent('receipt.jpg', '<script></script>')])
            ->call('save')->assertHasErrors('data.receipt');
        $this->assertDatabaseCount('price_observations', 0);
    }

    public function test_collectors_see_and_correct_only_their_own_prices(): void
    {
        $collector = $this->user('price_collector');
        [$mine] = $this->record($this->screen, 100, $collector);
        [$theirs] = $this->record($this->screen, 200, $this->user('price_collector'));

        $this->actingAs($collector);
        Livewire::test(ListPriceObservations::class)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs])
            ->callAction(TestAction::make('leave_out')->table($mine), ['reason' => 'Typed wrong']);
        Livewire::test(AddPartPrices::class)->call('leaveOut', $theirs->id)->assertForbidden();
        $this->assertNotNull($mine->fresh()->excluded_at);
        $this->assertNull($theirs->fresh()->excluded_at);

        $this->actingAs($this->user('editor'));
        Livewire::test(ListPriceObservations::class)->assertCanSeeTableRecords([$mine, $theirs])
            ->callAction(TestAction::make('put_back')->table($mine))
            ->mountAction(TestAction::make('history')->table($mine))
            ->assertMountedActionModalSee(['Phone One, Screen, Original', 'Lowest', '100.00 EGP', '150.00 EGP', '200.00 EGP', 'Corner shop']);
        $this->assertNull($mine->fresh()->excluded_at);
    }

    public function test_the_history_popup_hides_other_collectors_prices(): void
    {
        $collector = $this->user('price_collector');
        [$mine] = $this->record($this->screen, 111, $collector);
        $this->record($this->screen, 222, $this->user('editor'));
        $this->actingAs($collector);

        Livewire::test(ListPriceObservations::class)->mountAction(TestAction::make('history')->table($mine))
            ->assertMountedActionModalSee('111.00')->assertMountedActionModalDontSee('222.00');
    }

    public function test_who_can_open_which_screen(): void
    {
        $screens = ['add', 'upload', 'history', 'sources'];
        foreach ([
            'super_admin' => [200, 200, 200, 200], 'editor' => [200, 200, 200, 200],
            'price_collector' => [200, 200, 200, 403], 'analyst' => [403, 403, 403, 403], 'viewer' => [403, 403, 403, 403],
        ] as $role => $expected) {
            $this->actingAs($this->user($role));
            foreach ($screens as $index => $screen) {
                $this->assertSame($expected[$index], $this->get("/hub/part-prices/{$screen}")->status(), "{$role} {$screen}");
            }
        }

        $this->assertTrue($this->user('super_admin')->can('create', PriceSource::class));
        $this->assertFalse($this->user('editor')->can('create', PriceSource::class));
        $this->assertFalse($this->user('editor')->can('update', $this->shop));
        $this->assertFalse($this->user('super_admin')->can('delete', $this->shop));
        $this->assertFalse($this->user('super_admin')->can('delete', new PriceObservation));
    }

    public function test_the_home_page_counts_only_visible_prices(): void
    {
        $collector = $this->user('price_collector');
        $this->record($this->screen, 100, $collector);
        $this->record($this->screen, 200, $this->user('editor'));

        $this->actingAs($collector)->get('/hub')->assertOk()->assertSeeInOrder(['Part prices', 'Added today', '1', 'Added in the last 7 days', '1'])
            ->assertDontSee('/hub/part-prices/sources');
    }

    public function test_a_super_admin_adds_a_shop(): void
    {
        $this->actingAs($this->user('super_admin'));
        Livewire::test(ManagePriceSources::class)
            ->callAction('create', ['name' => 'Mall supplier', 'type' => 'supplier', 'location' => 'Cairo', 'is_active' => true])->assertHasNoFormErrors()
            ->callAction('create', ['name' => 'Mall supplier', 'type' => 'shop'])->assertHasFormErrors(['name']);
        $this->assertDatabaseHas('price_sources', ['name' => 'Mall supplier', 'currency' => 'EGP']);
    }

    public function test_prices_outlive_a_deleted_part(): void
    {
        [$price] = $this->record($this->screen, 100, $this->user('editor'));
        $this->screen->delete();
        $this->assertSame('Phone One, Screen, Original', $price->fresh()->item->label());
        $this->assertNull($price->fresh()->item->part_id);
    }

    public function test_the_template_lists_only_parts_a_shop_could_sell(): void
    {
        $response = app(PartPriceSheet::class)->download([$this->screen->product_id]);
        ob_start();
        $response->sendContent();
        $path = $this->temporary(ob_get_clean());
        $rows = IOFactory::load($path)->getSheetByName('Part prices')->toArray(null, false, false, false);

        $this->assertSame([[$this->battery->id, 'Phone One', 'Battery', 'Original', null, null], [$this->screen->id, 'Phone One', 'Screen', 'Original', null, null]], array_slice($rows, 1));
        $this->expectException(ValidationException::class);
        app(PartPriceSheet::class)->read($path);
    }

    public function test_an_upload_is_shown_first_and_saved_once(): void
    {
        $this->actingAs($editor = $this->user('editor'));
        $this->record($this->screen, 900, $editor, daysAgo: 3);
        $file = fn (): UploadedFile => $this->workbook([
            [$this->screen->id, 'Phone One', 'Screen', 'Original', 1000, 'New'],
            [$this->screen->id, 'Phone One', 'Screen', 'high copy', '450.5', null],
            [$this->battery->id, 'Phone One', 'Battery', 'Original', null, null],
        ]);
        $upload = fn () => Livewire::test(UploadPartPrices::class)->fillForm(['source' => $this->shop->id, 'file' => $file()]);

        $upload()->call('save')->assertNotified('Check the file before saving it');
        $this->assertDatabaseCount('price_observations', 1);

        $upload()->call('check')->assertHasNoFormErrors()->assertSee('2 prices are ready')->assertSee('1,000.00')->assertSee('900.00')
            ->call('save')->assertNotified('2 prices saved')->assertRedirect('/hub/part-prices/history');
        $this->assertDatabaseCount('price_observations', 3);
        $this->assertSame(1, PriceObservation::whereNotNull('upload_id')->distinct()->count('upload_id'));

        $upload()->call('check')->call('save')->assertNotified('No new prices');
        $this->assertDatabaseCount('price_observations', 3);
    }

    public function test_one_bad_row_refuses_the_whole_file(): void
    {
        $this->actingAs($this->user('editor'));
        $id = $this->screen->id;
        foreach ([
            'part_id 999' => [[999, 'Phone One', 'Screen', 'Original', 10, null], 'no part with this part_id'],
            'shifted row' => [[$id, 'Phone One', 'Battery', 'Original', 10, null], 'says something else'],
            'quality' => [[$id, 'Phone One', 'Screen', 'Good', 10, null], 'quality must be'],
            'formula' => [[$id, 'Phone One', 'Screen', 'Original', '=5+5', null], 'plain number'],
            'text' => [[$id, 'Phone One', 'Screen', 'Original', '1,000', null], 'plain number'],
            'negative' => [[$id, 'Phone One', 'Screen', 'Original', -1, null], 'more than 0'],
            'decimals' => [[$id, 'Phone One', 'Screen', 'Original', 1.234, null], 'two decimals'],
            'repeated' => [[$this->battery->id, 'Phone One', 'Battery', 'Original', 6, null], 'already in row 2'],
        ] as $name => [$row, $message]) {
            $file = $this->workbook([[$this->battery->id, 'Phone One', 'Battery', 'Original', 5, null], $row]);
            try {
                app(PartPriceSheet::class)->read($file->getRealPath());
                $this->fail("{$name} was accepted");
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('Row 3: ', $exception->getMessage(), $name);
                $this->assertStringContainsString($message, $exception->getMessage(), $name);
            }
        }

        Livewire::test(UploadPartPrices::class)
            ->fillForm(['source' => $this->shop->id, 'file' => $this->workbook([[999, 'x', 'y', 'Original', 10, null]])])
            ->call('check')->assertSee('Nothing was saved')->assertSee('no part with this part_id')->assertDontSee('ready');
        $this->assertDatabaseCount('price_observations', 0);
    }

    /** @return array{0: PriceObservation, 1: bool} */
    private function record(Part $part, float $amount, User $user, int $daysAgo = 0, PartQuality $quality = PartQuality::ORIGINAL): array
    {
        return app(PartPriceRecorder::class)->record($part->load('product'), $quality, $amount, $this->shop, PriceKind::QUOTED, today()->subDays($daysAgo), $user);
    }

    private function part(Product $product, string $name, ?int $type): Part
    {
        return Part::create(['product_id' => $product->id, 'name' => $name, 'type' => $type, 'price' => 50]);
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    /** @param  list<list<mixed>>  $rows */
    private function workbook(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->setTitle('Part prices')->fromArray([['part_id', 'device', 'part', 'quality', 'price', 'note'], ...$rows], null, 'A1', true);
        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');

        return UploadedFile::fake()->createWithContent('prices.xlsx', ob_get_clean());
    }

    private function temporary(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'price');
        file_put_contents($path, $contents);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }
}
