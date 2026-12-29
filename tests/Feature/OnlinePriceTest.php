<?php

namespace Tests\Feature;

use App\Enums\Prices\ListingHint;
use App\Enums\Prices\ListingStatus;
use App\Enums\Prices\PartQuality;
use App\Enums\Prices\PriceKind;
use App\Enums\Prices\PriceSourceType;
use App\Enums\Prices\SyncStatus;
use App\Exceptions\Prices\PriceSyncException;
use App\Filament\Hub\Pages\AddPartPrices;
use App\Filament\Hub\Resources\PriceSources\Pages\ManagePriceSources;
use App\Filament\Hub\Resources\PriceSyncRuns\Pages\ListPriceSyncRuns;
use App\Filament\Hub\Resources\SourceListings\Pages\ListSourceListings;
use App\Jobs\SyncPriceWebsite;
use App\Models\Part;
use App\Models\PriceObservation;
use App\Models\PriceSource;
use App\Models\PriceSyncRun;
use App\Models\Product;
use App\Models\SourceListing;
use App\Models\User;
use App\Services\Prices\ListingDecisions;
use App\Services\Prices\ListingMatcher;
use App\Services\Prices\PriceSyncService;
use App\Services\Prices\Websites\RobotsRules;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OnlinePriceTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://elhaddadparts.io';

    private Part $screen;

    private Part $battery;

    private Part $otherScreen;

    private PriceSource $site;

    private User $admin;

    /** @var array<string, array{0: string, 1: int}> path to body and status, changed by a test between runs */
    private array $web = [];

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Sleep::fake();
        Http::preventStrayRequests();
        Http::fake(fn (Request $request) => Http::response(...($this->web[parse_url($request->url(), PHP_URL_PATH)] ?? ['', 404])));
        Filament::setCurrentPanel(Filament::getPanel('hub'));

        foreach (['PriceSource', 'PriceObservation', 'SourceListing', 'PriceSyncRun'] as $subject) {
            foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete'] as $prefix) {
                Permission::create(['name' => "{$prefix}:{$subject}", 'guard_name' => 'web']);
            }
        }
        Role::create(['name' => 'super_admin', 'guard_name' => 'web'])->givePermissionTo(Permission::all());
        $this->seed(ShieldSeeder::class);

        $phone = $this->phone('iPhone 13');
        $this->screen = $this->part($phone, 'Screen', 3);
        $this->battery = $this->part($phone, 'Battery', 2);
        $this->otherScreen = $this->part($this->phone('Galaxy S21+'), 'Screen', 3);
        $this->admin = $this->user('super_admin');
        $this->actingAs($this->admin);
        $this->site = PriceSource::create(['name' => 'Online shop', 'type' => PriceSourceType::WEBSITE, 'website' => 'defohat', 'terms_note' => 'The shop agreed by phone']);
    }

    public function test_a_sync_reads_listings_and_saves_no_price_until_a_person_matches_them(): void
    {
        $live = Part::orderBy('id')->get()->toArray();
        $this->shop([1 => ['شاشه ايفون ١٣ خلع', '3500.00'], 2 => ['بطارية ١٣', '900.00'], 3 => ['ووتر بروف ١٣', '50.00']]);
        $run = $this->sync();

        $this->assertSame([SyncStatus::SUCCEEDED, 3, 3, 0, null], [$run->status, $run->position, $run->products_found, $run->prices_saved, $run->error]);
        $this->assertDatabaseCount('price_observations', 0);
        $listing = $this->listing(1);
        $this->assertSame([ListingHint::PART, [$this->screen->id], PartQuality::USED_ORIGINAL], [$listing->hint, $listing->suggested_part_ids, $listing->suggested_quality]);

        Livewire::test(ListSourceListings::class)
            ->assertCanSeeTableRecords([$listing, $this->listing(2)])->assertCanNotSeeTableRecords([$this->listing(3)])
            ->assertSee('Suggested: iPhone 13, Screen')
            ->mountAction(TestAction::make('match')->table($listing))
            ->assertSchemaStateSet(['parts' => [$this->screen->id], 'quality' => PartQuality::USED_ORIGINAL])
            ->callMountedAction()->assertHasNoFormErrors()->assertNotified('Match saved');

        $price = PriceObservation::sole();
        $this->assertSame(['3500.00', PriceKind::LISTED, null, $listing->id], [$price->amount, $price->kind, $price->entered_by, $price->source_listing_id]);
        $this->assertSame('iPhone 13, Screen, Used original', $price->item->label());

        // Next week the matched one is collected alone.
        $this->travel(7)->days();
        $this->shop([1 => ['شاشه ايفون ١٣ خلع', '3300.00'], 2 => ['بطارية ١٣', '950.00'], 3 => ['ووتر بروف ١٣', '50.00']]);
        $this->assertSame(1, $this->sync()->prices_saved);
        $this->assertSame(['3500.00', '3300.00'], PriceObservation::orderBy('id')->pluck('amount')->all());
        $this->assertSame($live, Part::orderBy('id')->get()->toArray());
    }

    public function test_a_renamed_listing_goes_back_to_a_person(): void
    {
        $this->matched();
        $this->travel(7)->days();
        $this->shop([1 => ['بطاريه ايفون ١٣', '900.00']]);

        $this->assertSame(0, $this->sync()->prices_saved);
        $this->assertSame(ListingStatus::PENDING, $this->listing(1)->status);
        $this->assertDatabaseCount('price_observations', 1);
        Livewire::test(ListSourceListings::class)->assertSee('Renamed on the website');
    }

    public function test_out_of_stock_and_missing_prices_are_not_collected(): void
    {
        $this->matched();
        $this->travel(7)->days();
        $this->shop([1 => ['شاشه ايفون ١٣', '100.00', 'OutOfStock'], 2 => ['شاشه ايفون ١٣', null]]);
        $run = $this->sync();

        $this->assertSame([SyncStatus::SUCCEEDED, 2, 0, 0], [$run->status, $run->products_found, $run->pages_unreadable, $run->prices_saved]);
        $this->assertDatabaseCount('source_listings', 1);
        $this->assertDatabaseCount('price_observations', 1);
    }

    public function test_correcting_or_ignoring_a_match_corrects_its_prices(): void
    {
        $listing = $this->matched();
        $decisions = app(ListingDecisions::class);

        $decisions->match($listing, Part::with('product')->whereKey($this->battery->id)->get(), PartQuality::ORIGINAL, $this->admin);
        $this->assertSame(['iPhone 13, Battery, Original'], PriceObservation::counted()->get()->map(fn ($price) => $price->item->label())->all());

        // Changing back restores the first price instead of losing it.
        $decisions->match($listing, Part::with('product')->whereKey($this->screen->id)->get(), PartQuality::ORIGINAL, $this->admin);
        $this->assertSame(['iPhone 13, Screen, Original'], PriceObservation::counted()->get()->map(fn ($price) => $price->item->label())->all());

        $decisions->ignore($listing, $this->admin);
        $this->assertSame(0, PriceObservation::counted()->count());
        $this->travel(7)->days();
        $this->assertSame(0, $this->sync()->prices_saved);
        $this->assertSame(ListingStatus::IGNORED, $this->listing(1)->status);
    }

    public function test_nothing_is_read_before_the_terms_were_checked(): void
    {
        $this->site->update(['sync_weekly' => true]);
        $this->assertTrue($this->site->fresh()->sync_weekly);
        $this->assertSame($this->admin->id, $this->site->terms_checked_by);

        $this->site->update(['terms_note' => null]);
        $this->assertFalse($this->site->fresh()->sync_weekly);
        $this->assertNull($this->site->terms_checked_at);
        try {
            app(PriceSyncService::class)->start($this->site);
            $this->fail('The sync started.');
        } catch (PriceSyncException) {
        }
        Queue::assertNothingPushed();
        Http::assertNothingSent();
    }

    public function test_a_refusal_ends_the_run_at_once(): void
    {
        foreach ([403, 429, 503] as $status) {
            $this->shop(array_fill(1, 5, ['شاشه ايفون ١٣', '100.00']));
            $this->web['/p/'.$this->id(2)] = ['', $status];
            Http::clearResolvedInstances();
            $run = $this->sync();
            $this->assertSame([SyncStatus::FAILED, 1], [$run->status, $run->position]);
            $this->assertStringContainsString("refused the request (status {$status})", $run->error);
        }
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), $this->id(3)));
    }

    public function test_robots_rules_are_followed(): void
    {
        $this->shop([1 => ['شاشه ايفون ١٣', '100.00']]);
        $pages = fn () => Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/p/'));

        $this->web['/robots.txt'] = ["User-agent: *\nDisallow: /p/", 200];
        $this->assertStringContainsString('does not allow', $this->sync()->error);
        $this->web['/robots.txt'] = ['', 500];
        $this->assertStringContainsString('could not be read', $this->sync()->error);
        $this->web['/robots.txt'] = ["User-agent: *\nCrawl-delay: 120", 200];
        $this->assertStringContainsString('120 seconds', $this->sync()->error);
        $pages();
    }

    public function test_robots_text_is_understood(): void
    {
        $rules = RobotsRules::parse("User-agent: Other\nUser-agent: PartPriceBot # us\nDisallow: /a\nAllow: /a/b\nDisallow: /*.pdf$\nCrawl-delay: 4\n\nUser-agent: *\nDisallow: /", 'PartPriceBot');
        $this->assertSame([true, false, true, false, true, 4.0], [
            $rules->allows('/x'), $rules->allows('/a/c'), $rules->allows('/a/b/c'), $rules->allows('/x.pdf'), $rules->allows('/x.pdf?y'), $rules->delay,
        ]);
        $this->assertFalse(RobotsRules::parse("User-agent: Other\nAllow: /\n\nUser-agent: *\nDisallow: /", 'PartPriceBot')->allows('/x'));
        $this->assertTrue(RobotsRules::parse('', 'PartPriceBot')->allows('/x'));
    }

    public function test_requests_are_slow_and_say_who_is_asking(): void
    {
        config(['prices.bot_contact' => 'prices@example.com']);
        $this->shop([1 => ['شاشه ايفون ١٣', '100.00'], 2 => ['شاشه ايفون ١٣', '100.00']]);
        $this->sync();

        // robots.txt, the sitemap and two pages.
        Http::assertSentCount(4);
        Sleep::assertSleptTimes(3);
        Http::assertSent(fn (Request $request) => $request->hasHeader('User-Agent', 'PartPriceBot/1.0 (weekly price check; prices@example.com)'));
    }

    public function test_only_the_shops_own_product_pages_are_opened(): void
    {
        $this->shop([1 => ['شاشه ايفون ١٣', '100.00']]);
        $this->web['/sitemap.xml'][0] .= '<loc>https://evil.test/p/'.$this->id(2).'</loc><loc>http://127.0.0.1/p/'.$this->id(3).'</loc><loc>'.self::SITE.'/admin</loc>';

        $this->assertSame(1, $this->sync()->pages_total);
        Http::assertNotSent(fn (Request $request) => ! str_starts_with($request->url(), self::SITE.'/'));
    }

    public function test_an_unhealthy_run_saves_no_prices(): void
    {
        $this->matched(array_fill(2, 9, ['شاشه', '10.00']));
        $this->travel(7)->days();

        // Far fewer products than last time.
        $this->shop([1 => ['شاشه ايفون ١٣', '1.00']]);
        $this->assertStringContainsString('Only 1 products', $this->sync()->error);

        // Too many broken pages.
        $this->shop([1 => ['شاشه ايفون ١٣', '1.00']] + array_fill(2, 9, ['شاشه', '10.00']));
        foreach ([3, 5, 7] as $number) {
            $this->web['/p/'.$this->id($number)] = ['<html>New design</html>', 200];
        }
        $this->assertStringContainsString('3 of 10 pages', $this->sync()->error);

        // A website that is down is left alone after ten pages.
        $this->shop(array_fill(1, 30, ['شاشه', '10.00']));
        foreach (range(1, 30) as $number) {
            unset($this->web['/p/'.$this->id($number)]);
        }
        $this->assertSame(10, $this->sync()->position);
        $this->assertDatabaseCount('price_observations', 1);
    }

    public function test_a_long_sync_continues_in_the_next_job_and_can_be_stopped(): void
    {
        $this->shop(array_fill(1, 3, ['شاشه ايفون ١٣', '100.00']));
        $service = app(PriceSyncService::class);
        $run = $service->start($this->site, $this->admin);
        Queue::assertPushedOn('prices', SyncPriceWebsite::class);

        config(['prices.seconds_per_job' => 0]);
        (new SyncPriceWebsite($run->id))->handle($service);
        Queue::assertPushed(SyncPriceWebsite::class, 2);

        // Only one run at a time, until the first has clearly died.
        Livewire::test(ManagePriceSources::class)->callAction(TestAction::make('sync')->table($this->site))->assertNotified('A sync is already running for this website.');

        Livewire::test(ListPriceSyncRuns::class)->callAction(TestAction::make('stop')->table($run));
        config(['prices.seconds_per_job' => 25]);
        (new SyncPriceWebsite($run->id))->handle($service);
        $this->assertSame([SyncStatus::STOPPED, 0], [$run->fresh()->status, $run->fresh()->position]);

        $dead = $service->start($this->site);
        $this->travel(31)->minutes();
        $service->start($this->site);
        $this->assertSame(SyncStatus::FAILED, $dead->fresh()->status);
    }

    public function test_the_weekly_command_starts_only_weekly_sources(): void
    {
        $this->artisan('prices:sync')->assertSuccessful();
        $this->assertDatabaseCount('price_sync_runs', 0);
        $this->site->update(['sync_weekly' => true]);
        $this->artisan('prices:sync')->assertSuccessful();
        $this->artisan('prices:sync')->expectsOutputToContain('already running')->assertSuccessful();
        $this->assertNull(PriceSyncRun::sole()->started_by);
    }

    public function test_a_price_outlives_a_part_deleted_from_the_catalogue(): void
    {
        $this->matched();
        $this->screen->delete();
        $this->travel(7)->days();

        $this->assertSame([SyncStatus::SUCCEEDED, 0], [($run = $this->sync())->status, $run->prices_saved]);
        $this->assertDatabaseCount('price_observations', 1);
        Livewire::test(ListSourceListings::class)->set('activeTab', 'matched')->assertSee('iPhone 13, Screen, Original');
    }

    public function test_suggestions_read_informal_titles(): void
    {
        $matcher = app(ListingMatcher::class);
        foreach ([
            ['شاشه سامسونج s21plus توكيل', ['Samsung S21plus'], ListingHint::PART, [$this->otherScreen->id], PartQuality::ORIGINAL],
            ['شاشة ايفون ١٣ هاي كوبي', ['Iphone 13 '], ListingHint::PART, [$this->screen->id], PartQuality::HIGH_COPY],
            ['شاشه ١٣ lcd', ['Iphone 13', 'Oppo A5'], ListingHint::PART, [$this->screen->id], PartQuality::COPY],
            // A phone must match exactly.
            ['شاشه ايفون ١٣ برو', ['Iphone 13 Pro'], ListingHint::OTHER_DEVICE, [], null],
            ['باغه شاشه ايفون ١٣', ['Iphone 13'], ListingHint::NOT_A_PART, [], null],
            ['سوكت شحن اصلي', ['Iphone 13'], ListingHint::UNSURE, [], PartQuality::ORIGINAL],
            ['شاشه', [], ListingHint::UNSURE, [], null],
        ] as [$title, $devices, $hint, $parts, $quality]) {
            $this->assertSame(['hint' => $hint, 'suggested_part_ids' => $parts, 'suggested_quality' => $quality], $matcher->suggest($title, $devices), $title);
        }
    }

    public function test_who_may_do_what(): void
    {
        $listing = $this->matched();
        $run = PriceSyncRun::sole();
        $this->actingAs($this->user('editor'));
        $this->get('/hub/part-prices/matching')->assertOk();
        $this->get('/hub/part-prices/syncs')->assertOk();
        Livewire::test(ListSourceListings::class)->set('activeTab', 'matched')->assertActionVisible(TestAction::make('match')->table($listing));
        Livewire::test(ManagePriceSources::class)->assertActionHidden(TestAction::make('sync')->table($this->site));
        $run->update(['status' => SyncStatus::RUNNING]);
        Livewire::test(ListPriceSyncRuns::class)->assertActionHidden(TestAction::make('stop')->table($run));

        foreach (['price_collector', 'analyst', 'viewer'] as $role) {
            $this->actingAs($user = $this->user($role));
            $this->get('/hub/part-prices/matching')->assertForbidden();
            $this->get('/hub/part-prices/syncs')->assertForbidden();
            $this->assertSame(0, PriceObservation::visibleTo($user)->count());
        }
    }

    public function test_a_website_is_added_on_screen_and_is_not_offered_for_typed_prices(): void
    {
        $this->site->delete();
        Livewire::test(ManagePriceSources::class)->callAction('create', [
            'name' => 'Defohat', 'type' => 'website', 'website' => 'defohat', 'terms_note' => 'Agreed', 'sync_weekly' => true,
        ])->assertHasNoFormErrors();
        $source = PriceSource::sole();
        $this->assertTrue($source->isSyncable() && $source->sync_weekly);

        Livewire::test(AddPartPrices::class)->fillForm(['source' => $source->id, 'product' => $this->screen->product_id, 'part' => $this->screen->id, 'amount' => 5])
            ->call('save')->assertHasFormErrors(['source']);
    }

    public function test_many_listings_are_ignored_together_but_matched_ones_are_kept(): void
    {
        $matched = $this->matched([2 => ['شاشه', '10.00'], 3 => ['قلم', '10.00']]);
        Livewire::test(ListSourceListings::class)->set('activeTab', null)
            ->selectTableRecords(SourceListing::pluck('id')->all())->callAction(TestAction::make('ignore_many')->table()->bulk());

        $this->assertSame(ListingStatus::MATCHED, $matched->fresh()->status);
        $this->assertSame(2, SourceListing::where('status', ListingStatus::IGNORED)->count());
    }

    /** Listing 1 is the iPhone 13 screen, with one price saved. */
    private function matched(array $others = []): SourceListing
    {
        $this->shop([1 => ['شاشه ايفون ١٣', '3500.00']] + $others);
        $this->sync();
        app(ListingDecisions::class)->match($this->listing(1), Part::with('product')->whereKey($this->screen->id)->get(), PartQuality::ORIGINAL, $this->admin);
        $this->assertDatabaseCount('price_observations', 1);

        return $this->listing(1);
    }

    /** @param  array<int, array{0: string, 1: ?string, 2?: string}>  $products  title, price and stock by number */
    private function shop(array $products): void
    {
        $this->web = ['/robots.txt' => ["User-agent: *\nAllow: /", 200]];
        $links = '';
        foreach ($products as $number => $product) {
            $path = '/p/'.$this->id($number);
            $links .= '<url><loc>'.self::SITE.$path.'</loc></url>';
            $data = json_encode(['@type' => 'Product', 'name' => $product[0], 'offers' => array_filter([
                'price' => $product[1], 'priceCurrency' => 'EGP', 'availability' => 'https://schema.org/'.($product[2] ?? 'InStock'),
            ])], JSON_UNESCAPED_UNICODE);
            $this->web[$path] = ['<html><body><script type="application/ld+json">'.$data.'</script><div><h2>الموديلات المتوافقة</h2><bdi>Iphone 13 </bdi></div></body></html>', 200];
        }
        $this->web['/sitemap.xml'] = ['<urlset>'.$links.'<url><loc>'.self::SITE.'/help/</loc></url></urlset>', 200];
    }

    private function sync(): PriceSyncRun
    {
        Cache::flush();
        $service = app(PriceSyncService::class);
        $run = $service->start($this->site);
        (new SyncPriceWebsite($run->id))->handle($service);

        return $run->fresh();
    }

    private function id(int $number): string
    {
        return sprintf('00000000-0000-0000-0000-%012d', $number);
    }

    private function listing(int $number): SourceListing
    {
        return SourceListing::where('external_id', $this->id($number))->sole();
    }

    private function phone(string $name): Product
    {
        return Product::create(['sku' => $name, 'name' => $name, 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]);
    }

    private function part(Product $product, string $name, int $type): Part
    {
        return Part::create(['product_id' => $product->id, 'name' => $name, 'type' => $type, 'price' => 100]);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
