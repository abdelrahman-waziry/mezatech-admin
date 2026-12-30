<?php

namespace Tests\Feature;

use App\Enums\Laptop\QuoteState;
use App\Filament\Resources\TradeInRequests\Pages\EditTradeInRequest;
use App\Filament\Resources\TradeInRequests\Pages\ListTradeInRequests;
use App\Filament\Resources\TradeInRequests\TradeInRequestResource;
use App\Mail\LaptopRequestPriced;
use App\Mail\LaptopRequestReceived;
use App\Mail\TradeInStatusChanged;
use App\Models\Brand;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use App\Models\TradeInPhoto;
use App\Models\TradeInRequest;
use App\Models\User;
use Database\Seeders\LaptopPricingSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class LaptopRequestTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/laptop-trade-in';

    private Brand $dell;

    private LaptopModel $latitude;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake(TradeInPhoto::DISK);
        $this->seed(LaptopPricingSeeder::class);
        $this->dell = Brand::firstWhere('name', 'Dell');
        $this->latitude = LaptopModel::create(['brand_id' => $this->dell->id, 'name' => 'Latitude 7420', 'base_value' => 6000]);
        foreach (['intel_core_i7_gen11' => 1200, '16gb' => 600, 'ssd_512gb' => 500, '85_89' => -300, 'minor_scratches' => -200] as $key => $amount) {
            LaptopPriceRule::firstWhere('key', $key)->update(['amount' => $amount]);
        }
    }

    public function test_options_list_what_can_be_chosen_without_any_price(): void
    {
        LaptopModel::create(['brand_id' => $this->dell->id, 'name' => 'Hidden', 'is_active' => false]);
        LaptopPriceRule::firstWhere('key', '4gb')->update(['is_active' => false]);
        LaptopPriceRule::create(['component' => 'gpu', 'key' => 'dell_only', 'label' => 'Dell only', 'brand_id' => $this->dell->id, 'amount' => 4321]);
        LaptopPriceRule::create(['component' => 'ram', 'key' => '16gb', 'label' => '16 GB', 'brand_id' => $this->dell->id, 'amount' => 4321]);
        Brand::create(['name' => 'Phone brand']);

        $response = $this->getJson(self::API.'/options')->assertOk()
            ->assertDontSee('4321')->assertDontSee('amount')->assertDontSee('Hidden')->assertDontSee('Phone brand')->assertDontSee('not_working_price');

        $this->assertSame([['id' => $this->latitude->id, 'name' => 'Latitude 7420']], collect($response->json('data.brands'))->firstWhere('name', 'Dell')['models']);
        $questions = collect($response->json('data.questions'))->keyBy('key');
        $this->assertCount(10, $questions);
        $this->assertTrue($questions['body']['allowsSeveral']);
        $ram = collect($questions['ram']['options']);
        $this->assertNull($ram->firstWhere('key', '4gb'));
        $this->assertCount(1, $ram->where('key', '16gb'));
        $this->assertSame('مكسورة', collect($questions['display']['options'])->firstWhere('key', 'cracked')['labelAr']);
        $this->assertNull($ram->firstWhere('key', '16gb')['brandIds']);
        $this->assertSame([$this->dell->id], collect($questions['gpu']['options'])->firstWhere('key', 'dell_only')['brandIds']);
    }

    public function test_an_estimate_shows_the_lines_and_saves_nothing(): void
    {
        $this->postJson(self::API.'/estimate', ['answers' => $this->answers()])->assertOk()
            ->assertJsonPath('data.state', 'final')->assertJsonPath('data.price', 7800)->assertJsonCount(11, 'data.lines');

        // A provisional estimate shows only the total, and a review tells the customer no reasons.
        $this->postJson(self::API.'/estimate', ['answers' => $this->answers(['cpu' => ['typed' => 'Intel Core i7 11th Gen']])])->assertOk()
            ->assertJsonPath('data.state', 'provisional')->assertJsonPath('data.price', 7800)->assertJsonPath('data.lines', null);
        $this->postJson(self::API.'/estimate', ['answers' => $this->answers(['ram' => '32gb'])])->assertOk()
            ->assertJsonPath('data.state', 'manual_review')->assertJsonPath('data.price', null)->assertDontSee('no price is set');

        $this->postJson(self::API.'/estimate', ['answers' => $this->answers(['ram' => null])])->assertUnprocessable()->assertJsonValidationErrors('ram');
        $this->postJson(self::API.'/estimate', [])->assertUnprocessable();
        $this->assertDatabaseCount('trade_in_requests', 0);
        Mail::assertNothingSent();
    }

    public function test_a_priced_request_goes_from_submit_to_confirmed(): void
    {
        $response = $this->submit(extra: ['price' => 99999, 'tradeInQuote' => 99999, 'status' => 'confirmed', 'details' => ['cpu_model' => 'i7-1185G7', 'unknown' => 'x']])
            ->assertCreated()->assertJsonPath('data.price', 7800)->assertJsonPath('data.status', 'pending');
        $request = TradeInRequest::sole();
        $this->assertSame('Dell Latitude 7420', $request->device_name);
        $this->assertEquals(7800, $request->trade_in_quote);
        $this->assertTrue($request->quote_expires_at->isSameDay(now()->addDays(7)));
        $this->assertContains(['question' => 'RAM', 'answer' => '16 GB'], $request->laptop_answers);
        $this->assertContains(['question' => 'Exact CPU model', 'answer' => 'i7-1185G7'], $request->laptop_answers);
        $this->assertDatabaseMissing('trade_in_requests', ['access_token_hash' => $response->json('data.token')]);
        $this->assertArrayNotHasKey('access_token_hash', $request->toArray());
        Mail::assertNothingSent();

        // A later price change leaves the old request as it was.
        LaptopPriceRule::firstWhere('key', '16gb')->update(['amount' => 1, 'label' => 'Changed']);
        $this->assertEquals(7800, array_sum(array_column($request->refresh()->price_lines, 'amount')));

        $this->decide($request, $response->json('data.token'), 'accepted')->assertOk()->assertJsonPath('data.status', 'accepted');
        Mail::assertSent(TradeInStatusChanged::class, 'customer@example.com');

        $this->staff();
        Livewire::test(EditTradeInRequest::class, ['record' => $request->id])
            ->fillForm(['status' => 'confirmed'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('confirmed', $request->refresh()->status);
        $this->assertEquals(7800, $request->trade_in_quote);
        Mail::assertSent(TradeInStatusChanged::class, 2);
    }

    public function test_only_the_right_token_answers_and_only_once(): void
    {
        $token = $this->submit()->json('data.token');
        $other = $this->submit()->json('data.token');
        $request = TradeInRequest::orderBy('id')->first();

        $this->decide($request, $other, 'accepted')->assertNotFound();
        $this->decide($request, 'wrong', 'accepted')->assertNotFound();
        $this->postJson(self::API.'/requests/9999/decision', ['token' => $token, 'decision' => 'accepted'])->assertNotFound();
        $this->decide($request, $token, 'confirmed')->assertUnprocessable();
        $this->assertSame('pending', $request->refresh()->status);

        $this->decide($request, $token, 'rejected')->assertOk();
        $this->decide($request, $token, 'accepted')->assertConflict();
        $this->assertSame('rejected', $request->refresh()->status);
        Mail::assertNothingSent();
    }

    public function test_a_phone_request_cannot_be_answered_through_the_laptop_address(): void
    {
        $phone = TradeInRequest::create(['variant_id' => 1, 'trade_in_quote' => 5, 'customer_name' => 'A', 'customer_email' => 'a@example.com', 'customer_phone' => '1']);

        // Its token hash is empty, which no token may match.
        foreach (['', 'x'] as $token) {
            $this->assertContains($this->decide($phone, $token, 'accepted')->status(), [404, 422]);
        }
        $this->assertSame('phone', $phone->refresh()->device_type);
    }

    public function test_an_expired_price_can_be_declined_but_not_accepted(): void
    {
        $token = $this->submit()->json('data.token');
        $request = TradeInRequest::sole();
        $this->travel(8)->days();

        $this->decide($request, $token, 'accepted')->assertConflict()->assertSee('expired');
        $this->decide($request, $token, 'rejected')->assertOk();
    }

    public function test_staff_price_a_request_that_needs_review(): void
    {
        $token = $this->submit(['display' => ['cracked']])->assertCreated()->assertJsonPath('data.price', null)->json('data.token');
        $request = TradeInRequest::sole();
        Mail::assertSent(LaptopRequestReceived::class, 'customer@example.com');
        $this->decide($request, $token, 'accepted')->assertConflict();

        $this->staff();
        $this->assertSame('1', TradeInRequestResource::getNavigationBadge());
        Livewire::test(EditTradeInRequest::class, ['record' => $request->id])
            ->assertSee('needs a person to check it')->assertSee('Latitude 7420')
            ->fillForm(['status' => 'accepted'])->call('save')->assertHasFormErrors(['status'])
            ->callAction('set_laptop_price', ['price' => 0, 'note' => ''])->assertHasFormErrors(['price', 'note'])
            ->setActionData(['price' => 4500, 'note' => 'New screen costs 3,300', 'notify' => true])
            ->callMountedAction()->assertHasNoFormErrors();

        $request->refresh();
        $this->assertEquals(4500, $request->trade_in_quote);
        $this->assertSame(QuoteState::REVIEWED, $request->quote_state);
        $this->assertSame(auth()->id(), $request->priced_by);
        $this->assertNull(TradeInRequestResource::getNavigationBadge());
        Mail::assertSent(LaptopRequestPriced::class, 1);
        // What was missing stays visible after a person has set the price.
        Livewire::test(EditTradeInRequest::class, ['record' => $request->id])
            ->assertSee('Calculation (incomplete)')->assertDontSee('Total')->assertSee('New screen costs 3,300');

        // The note is for staff only.
        $this->decide($request, $token, 'accepted')->assertOk()->assertJsonPath('data.price', 4500)->assertDontSee('New screen');
    }

    public function test_a_new_price_after_acceptance_asks_the_customer_again(): void
    {
        $token = $this->submit()->json('data.token');
        $request = TradeInRequest::sole();
        $this->decide($request, $token, 'accepted')->assertOk();
        $this->staff();
        $setPrice = fn () => TestAction::make('set_laptop_price')->table($request);

        Livewire::test(ListTradeInRequests::class)->callAction($setPrice(), ['price' => 7000, 'note' => 'Dents found', 'notify' => false])->assertHasNoFormErrors();
        $this->assertSame('pending', $request->refresh()->status);
        $this->assertEquals([7000, 7800], [$request->trade_in_quote, $request->calculated_price]);
        Mail::assertNotSent(LaptopRequestPriced::class);

        foreach (['confirmed', 'closed', 'rejected'] as $status) {
            $request->update(['status' => $status]);
            Livewire::test(ListTradeInRequests::class)->assertActionHidden($setPrice());
        }
    }

    public function test_a_viewer_and_a_phone_request_have_no_price_button(): void
    {
        $this->submit(['display' => ['cracked']]);
        $phone = TradeInRequest::create(['variant_id' => 1, 'trade_in_quote' => 5, 'customer_name' => 'A', 'customer_email' => 'a@example.com', 'customer_phone' => '1', 'status' => 'pending']);
        $laptop = TradeInRequest::firstWhere('device_type', 'laptop');
        $action = fn (TradeInRequest $record) => TestAction::make('set_laptop_price')->table($record);

        $this->staff();
        Livewire::test(ListTradeInRequests::class)
            ->assertCanSeeTableRecords([$phone, $laptop])
            ->assertActionVisible($action($laptop))->assertActionHidden($action($phone))
            ->filterTable('device_type', 'laptop')->assertCanSeeTableRecords([$laptop])->assertCanNotSeeTableRecords([$phone]);

        $this->app['auth']->forgetGuards();
        $viewer = User::factory()->create();
        Gate::before(fn (User $user, string $ability) => $user->is($viewer) ? $ability !== 'update' : null);
        $this->actingAs($viewer);
        Livewire::test(ListTradeInRequests::class)->assertActionHidden($action($laptop));
    }

    public function test_the_staff_api_shows_a_missing_price_as_null_and_cannot_set_one(): void
    {
        $this->submit(['display' => ['cracked']]);
        $request = TradeInRequest::sole();
        $this->actingAs(User::factory()->create(), 'sanctum');
        $url = "/api/v1/trade-in-requests/{$request->id}";

        $this->getJson($url)->assertOk()->assertJsonPath('data.tradeInQuote', null)
            ->assertJsonPath('data.deviceType', 'laptop')->assertJsonPath('data.quoteState', 'manual_review');
        $this->putJson($url, ['status' => 'accepted', 'tradeInQuote' => 9000])->assertUnprocessable();
        $this->putJson($url, ['tradeInQuote' => 9000])->assertOk()->assertJsonPath('tradeInQuote', null);
        $this->putJson($url, ['status' => 'rejected'])->assertOk();
    }

    public function test_an_unsafe_battery_gets_a_safety_warning(): void
    {
        $this->submit(['battery_safety' => 'unsafe', 'laptop_model_id' => null, 'typed_model' => '[Click here](http://evil.example)'])
            ->assertCreated()->assertJsonPath('data.state', 'safety_review');

        Mail::assertSent(LaptopRequestReceived::class, function (LaptopRequestReceived $mail): bool {
            $mail->assertSeeInHtml('stop using and charging');
            // Anyone can enter someone else's address, so text they typed must not reach it.
            $mail->assertDontSeeInHtml('evil.example');
            $mail->assertDontSeeInHtml('Test Customer');

            return true;
        });
    }

    public function test_the_other_emails_fit_a_laptop(): void
    {
        $this->submit();
        $request = TradeInRequest::sole();

        (new LaptopRequestPriced($request))->assertSeeInHtml('7,800 EGP')->assertSeeInHtml(now()->addDays(7)->format('j F Y'));
        $request->status = 'accepted';
        (new TradeInStatusChanged($request))->assertSeeInHtml('BIOS password')->assertDontSeeInHtml('SIM cards')->assertDontSeeInHtml('fully functional');
        $request->device_type = 'phone';
        (new TradeInStatusChanged($request))->assertSeeInHtml('SIM cards')->assertSeeInHtml('fully functional');
    }

    public function test_a_mail_problem_does_not_lose_the_request(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Mail is down'));

        $this->submit(['display' => ['cracked']])->assertCreated();
        $this->assertDatabaseCount('trade_in_requests', 1);
    }

    public function test_bad_submissions_are_refused_and_one_address_is_limited(): void
    {
        $this->submit(customer: ['email' => 'not-an-email'])->assertUnprocessable()->assertJsonValidationErrors('customer.email');
        $this->submit(customer: ['email' => ['a@example.com']])->assertUnprocessable();
        $this->submit(extra: ['details' => ['notes' => str_repeat('a', 501)]])->assertUnprocessable();
        $this->submit(['cpu' => null])->assertUnprocessable()->assertJsonValidationErrors('cpu');
        $this->assertDatabaseCount('trade_in_requests', 0);

        $this->travel(2)->minutes();
        foreach (range(1, 5) as $attempt) {
            $this->submit(customer: ['email' => $attempt % 2 ? 'busy@example.com' : 'BUSY@example.com'])->assertCreated();
        }
        $this->submit(customer: ['email' => 'busy@example.com'])->assertTooManyRequests();
    }

    public function test_the_downloaded_report_holds_the_laptop_and_no_formulas(): void
    {
        $this->submit(['laptop_model_id' => null, 'typed_model' => 'X'], extra: ['details' => ['notes' => '=HYPERLINK("http://evil.example")']]);
        $request = TradeInRequest::sole();
        $this->staff();

        $content = base64_decode(Livewire::test(ListTradeInRequests::class)
            ->callAction(TestAction::make('download_report')->table($request))->effects['download']['content']);

        $this->assertStringContainsString('Dell X', $content);
        $this->assertStringContainsString('Model is not in the list', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);
    }

    public function test_deleting_a_model_keeps_its_requests_readable(): void
    {
        $this->submit();
        $this->latitude->delete();

        $request = TradeInRequest::sole();
        $this->assertNull($request->laptop_model_id);
        $this->assertSame('Dell Latitude 7420', $request->variantDisplayName());
    }

    public function test_a_damaged_screen_needs_a_photo_but_a_dead_laptop_does_not(): void
    {
        $this->submit(['display' => ['cracked']], extra: ['photos' => []])->assertUnprocessable()->assertJsonValidationErrors('photos.display');
        $this->submit(['display' => ['cracked']], extra: ['photos' => ['body' => [UploadedFile::fake()->image('a.jpg')]]])->assertUnprocessable();
        $this->assertDatabaseCount('trade_in_requests', 0);

        $this->submit(['display' => ['not_sure']])->assertCreated();
        $this->submit(['working' => false, 'display' => null])->assertCreated();
    }

    public function test_photos_are_kept_private_without_metadata(): void
    {
        $file = UploadedFile::fake()->image('big.png', 2000, 1000);
        $this->submit(['display' => ['cracked']], extra: ['photos' => ['display' => [$file], 'body' => [UploadedFile::fake()->image('b.jpg')]]])
            ->assertCreated()->assertDontSee('photo');
        $request = TradeInRequest::sole();
        $this->assertSame(['display', 'body'], $request->photos->pluck('kind')->all());
        $photo = $request->photos->first();
        $size = getimagesizefromstring(Storage::disk(TradeInPhoto::DISK)->get($photo->path));
        $this->assertSame([1600, 800, IMAGETYPE_JPEG], array_slice($size, 0, 3));

        $url = route('trade-in-photos.show', $photo);
        $this->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->staff();
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        Livewire::test(EditTradeInRequest::class, ['record' => $request->id])->assertSeeHtml($url);

        $request->delete();
        $this->assertDatabaseCount('trade_in_photos', 0);
        $this->assertSame([], Storage::disk(TradeInPhoto::DISK)->allFiles());
    }

    public function test_bad_photos_are_refused_and_nothing_is_saved(): void
    {
        $bad = [
            'not a photo' => ['display' => [UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')]],
            'cut off' => ['display' => [UploadedFile::fake()->createWithContent('a.png', "\x89PNG\r\n\x1a\n\0\0\0\rIHDR\0\0\0\x10\0\0\0\x10\x08\x02\0\0\0")]],
            'too many' => ['display' => array_fill(0, 4, UploadedFile::fake()->image('a.jpg'))],
            'too large' => ['display' => [UploadedFile::fake()->image('a.jpg')->size(6000)]],
            'unknown kind' => ['display' => [UploadedFile::fake()->image('a.jpg')], 'other' => [UploadedFile::fake()->image('a.jpg')]],
        ];
        foreach ($bad as $name => $photos) {
            $this->submit(['display' => ['cracked']], ['email' => md5($name).'@example.com'], ['photos' => $photos])->assertUnprocessable();
        }
        $this->assertDatabaseCount('trade_in_requests', 0);
        $this->assertSame([], Storage::disk(TradeInPhoto::DISK)->allFiles());
    }

    public function test_old_photos_are_deleted_and_the_request_stays(): void
    {
        $this->submit(['display' => ['cracked']]);
        $this->travel(89)->days();
        $this->artisan('trade-in:prune-photos');
        $this->assertDatabaseCount('trade_in_photos', 1);

        $this->submit(['display' => ['cracked']]);
        $this->travel(2)->days();
        $this->artisan('trade-in:prune-photos');
        $this->assertDatabaseCount('trade_in_requests', 2);
        $this->assertDatabaseCount('trade_in_photos', 1);
        $this->assertCount(1, Storage::disk(TradeInPhoto::DISK)->allFiles());
    }

    public function test_a_form_post_from_the_shop_page_is_read_like_json(): void
    {
        $answers = ['working' => '1', 'cpu' => ['typed' => 'Intel Core i7 11th Gen'], 'brand_id' => (string) $this->dell->id, 'laptop_model_id' => (string) $this->latitude->id] + $this->answers();
        $this->post(self::API.'/requests', [
            'customer' => ['name' => 'A', 'email' => 'a@example.com', 'phoneNumber' => '01000000000'], 'answers' => $answers,
        ], ['Accept' => 'application/json', 'Origin' => 'https://shop.example'])
            ->assertCreated()->assertJsonPath('data.price', 7800)->assertHeader('Access-Control-Allow-Origin', '*');

        $dead = ['working' => '0', 'cpu' => null] + $answers;
        $this->post(self::API.'/estimate', ['answers' => $dead], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.state', 'manual_review');
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  array<string, mixed>  $customer
     * @param  array<string, mixed>  $extra
     */
    private function submit(array $answers = [], array $customer = [], array $extra = []): TestResponse
    {
        if (array_diff($answers['display'] ?? [], ['working', 'not_sure']) !== []) {
            $extra += ['photos' => ['display' => [UploadedFile::fake()->image('screen.jpg', 80, 60)]]];
        }

        return $this->postJson(self::API.'/requests', $extra + [
            'customer' => $customer + ['name' => 'Test Customer', 'email' => 'customer@example.com', 'phoneNumber' => '01000000000'],
            'answers' => $this->answers($answers),
        ]);
    }

    private function decide(TradeInRequest $request, string $token, string $decision): TestResponse
    {
        return $this->postJson(self::API."/requests/{$request->id}/decision", ['token' => $token, 'decision' => $decision]);
    }

    /** @param  array<string, mixed>  $changes */
    private function answers(array $changes = []): array
    {
        return $changes + [
            'brand_id' => $this->dell->id, 'laptop_model_id' => $this->latitude->id, 'battery_safety' => 'safe', 'locks' => 'none', 'working' => true,
            'cpu' => 'intel_core_i7_gen11', 'ram' => '16gb', 'storage' => 'ssd_512gb', 'gpu' => 'integrated',
            'display' => ['working'], 'battery' => '85_89', 'body' => ['minor_scratches'], 'input' => ['all_working'],
            'charger' => 'original', 'camera_mic' => ['both_working'],
        ];
    }

    private function staff(): void
    {
        $staff = User::factory()->create();
        Gate::before(fn (User $user) => $user->is($staff) ? true : null);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($staff);
    }
}
