<?php

namespace Tests\Feature;

use App\Enums\Laptop\LaptopComponent;
use App\Enums\Laptop\QuoteState;
use App\Models\Brand;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use App\Services\Laptop\LaptopQuote;
use App\Services\Laptop\LaptopQuoteService;
use Database\Seeders\LaptopPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Uses the demo values of the business team's Latitude 7420 example. */
class LaptopQuoteTest extends TestCase
{
    use RefreshDatabase;

    private Brand $dell;

    private LaptopModel $latitude;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LaptopPricingSeeder::class);
        $this->dell = Brand::firstWhere('name', 'Dell');
        $this->latitude = LaptopModel::create(['brand_id' => $this->dell->id, 'name' => 'Latitude 7420', 'base_value' => 6000]);
        foreach ([
            'intel_core_i7_gen11' => 1200, '16gb' => 600, 'ssd_512gb' => 500, '85_89' => -300, 'minor_scratches' => -200,
            'dents' => -700, 'scratches' => -400, 'dead_pixels' => -900, 'keyboard' => -250, 'ports' => -150,
        ] as $key => $amount) {
            $this->price($key, $amount);
        }
    }

    public function test_the_business_example_gives_exactly_7800(): void
    {
        $quote = $this->quote();

        $this->assertSame(QuoteState::FINAL, $quote->state);
        $this->assertSame(7800.0, (float) $quote->price);
        $this->assertSame([], $quote->reasons);
        $this->assertSame(
            ['base', 'cpu', 'ram', 'storage', 'gpu', 'display', 'battery', 'body', 'input', 'charger', 'camera_mic'],
            array_column($quote->lines, 'component'),
        );
        $this->assertEquals([6000, 1200, 600, 500, 0, 0, -300, -200, 0, 0, 0], array_column($quote->lines, 'amount'));
    }

    public function test_an_unsafe_battery_stops_the_quote_even_when_the_laptop_does_not_work(): void
    {
        $this->notWorkingPrice(900);

        foreach ([true, false] as $working) {
            $quote = $this->quote(['battery_safety' => 'unsafe', 'working' => $working]);
            $this->assertSame(QuoteState::SAFETY_REVIEW, $quote->state);
            $this->assertNull($quote->price);
        }
    }

    public function test_a_laptop_that_does_not_work_gets_only_the_fixed_price(): void
    {
        $answers = ['brand_id' => $this->dell->id, 'laptop_model_id' => $this->latitude->id, 'battery_safety' => 'safe', 'locks' => 'none', 'working' => false];
        $service = app(LaptopQuoteService::class);

        $this->assertReview('No Not Working price', $service->calculate($answers));

        $this->notWorkingPrice(900);
        $quote = $service->calculate($answers);
        $this->assertSame(QuoteState::FINAL, $quote->state);
        $this->assertEquals(900, $quote->price);
        $this->assertCount(1, $quote->lines);
        $this->assertEquals(900, $quote->lines[0]['amount']);

        // The brand's price does not depend on the model, so an unlisted one changes nothing.
        $unlisted = ['laptop_model_id' => null, 'typed_model' => 'Unknown 1'] + $answers;
        $this->assertSame(QuoteState::FINAL, $service->calculate($unlisted)->state);

        $this->latitude->update(['not_working_price' => 1500]);
        $this->assertEquals(1500, $service->calculate($answers)->price);
        $this->assertSame(QuoteState::PROVISIONAL, $service->calculate(['laptop_model_id' => null, 'typed_model' => 'latitude 7420'] + $answers)->state);
    }

    /** @param  array<string, mixed>  $answers */
    #[DataProvider('reviews')]
    public function test_a_person_decides_when_something_is_unknown_severe_or_unpriced(array $answers, string $reason): void
    {
        $this->assertReview($reason, $this->quote($answers));
    }

    public static function reviews(): array
    {
        return [
            'unsure CPU' => [['cpu' => 'not_sure'], 'CPU: customer is not sure'],
            'unsure battery' => [['battery' => 'not_sure'], 'Battery: customer is not sure'],
            'unsure keyboard' => [['input' => ['not_sure']], 'not sure'],
            'price never set' => [['ram' => '32gb'], 'no price is set for "32 GB"'],
            'key that does not exist' => [['gpu' => 'nvidia_unknown'], 'not in the price list'],
            'typed and unknown' => [['gpu' => ['typed' => 'RTX 9999']], '"RTX 9999" is not in the price list'],
            'cracked screen' => [['display' => ['cracked']], 'needs a person'],
            'hinge damage beside a priced fault' => [['body' => ['dents', 'hinge_damage']], 'Hinge damage'],
            'locked to an account' => [['locks' => 'locked'], 'Locked to an account'],
            'locked and dead' => [['locks' => 'locked', 'working' => false], 'Locked to an account'],
            'unsure about locks' => [['locks' => 'not_sure'], 'Locks: customer is not sure'],
            'model not in the list' => [['laptop_model_id' => null, 'typed_model' => 'XPS 99'], 'Model is not in the list'],
        ];
    }

    public function test_a_blank_base_value_or_a_disabled_price_is_not_read_as_zero(): void
    {
        LaptopPriceRule::firstWhere('key', '16gb')->update(['is_active' => false]);
        $this->assertReview('not in the price list', $this->quote());

        LaptopPriceRule::firstWhere('key', '16gb')->update(['is_active' => true]);
        $this->latitude->update(['base_value' => null]);
        $this->assertReview('No base value', $this->quote());
    }

    public function test_typed_details_that_match_a_price_give_a_provisional_estimate(): void
    {
        $quote = $this->quote([
            'laptop_model_id' => null, 'typed_model' => ' LATITUDE-7420 ',
            'cpu' => ['typed' => 'intel core i7 11th gen'],
        ]);

        $this->assertSame(QuoteState::PROVISIONAL, $quote->state);
        $this->assertEquals(7800, $quote->price);
        $this->assertCount(2, $quote->reasons);
    }

    public function test_faults_fixed_by_one_repair_are_deducted_once(): void
    {
        $quote = $this->quote(['body' => ['minor_scratches', 'dents'], 'display' => ['scratches', 'dead_pixels'], 'input' => ['keyboard', 'ports']]);

        // 8,000 before the body, then 700 housing, 900 screen, 250 keyboard and 150 ports.
        $this->assertEquals(6000, $quote->price);
        $body = collect($quote->lines)->where('component', 'body')->values();
        $this->assertCount(1, $body);
        $this->assertSame('dents', $body[0]['key']);
        $this->assertSame(['Minor scratches'], $body[0]['covers']);
        $this->assertCount(2, collect($quote->lines)->where('component', 'input'));
        $this->assertEquals($quote->price, array_sum(array_column($quote->lines, 'amount')));
    }

    public function test_the_same_fault_sent_twice_counts_once(): void
    {
        LaptopPriceRule::firstWhere('key', 'keyboard')->update(['repair_key' => null]);

        $this->assertEquals(7550, $this->quote(['input' => ['keyboard', 'keyboard']])->price);
    }

    public function test_a_brands_own_price_replaces_the_shared_one_even_when_blank(): void
    {
        $own = LaptopPriceRule::create(['component' => 'ram', 'key' => '16gb', 'label' => '16 GB', 'brand_id' => $this->dell->id, 'amount' => 1000]);
        $this->assertEquals(8200, $this->quote()->price);

        $own->update(['amount' => null]);
        $this->assertReview('no price is set for "16 GB"', $this->quote());

        $own->update(['brand_id' => Brand::firstWhere('name', 'HP')->id, 'amount' => 1000]);
        $this->assertEquals(7800, $this->quote()->price);
    }

    public function test_deductions_never_go_below_the_not_working_price(): void
    {
        $this->price('dents', -20000);
        $this->assertReview('nothing to pay', $this->quote(['body' => ['dents']]));

        $this->notWorkingPrice(900);
        $quote = $this->quote(['body' => ['dents']]);
        $this->assertEquals(900, $quote->price);
        $this->assertSame('lowest_price', last($quote->lines)['component']);
        $this->assertEquals(900, array_sum(array_column($quote->lines, 'amount')));
    }

    /** @param  array<string, mixed>  $answers */
    #[DataProvider('invalid')]
    public function test_incomplete_or_contradicting_answers_are_refused(array $answers, string $field): void
    {
        try {
            $this->quote($answers);
            $this->fail('Invalid answers were accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    public static function invalid(): array
    {
        return [
            'missing answer' => [['ram' => null], 'ram'],
            'empty list' => [['body' => []], 'body'],
            'several answers where one is allowed' => [['ram' => ['8gb', '16gb']], 'ram'],
            'fine and damaged at once' => [['body' => ['excellent', 'dents']], 'body'],
            'not sure and damaged at once' => [['input' => ['not_sure', 'keyboard']], 'input'],
            'nested rubbish' => [['display' => [['working']]], 'display'],
            'safety not answered' => [['battery_safety' => null], 'battery_safety'],
            'locks not answered' => [['locks' => null], 'locks'],
            'too many faults' => [['body' => array_map(fn (int $i): string => "fault_{$i}", range(1, 21))], 'body'],
            'no model' => [['laptop_model_id' => null], 'laptop_model_id'],
            'unknown brand' => [['brand_id' => 9999], 'brand_id'],
        ];
    }

    public function test_a_model_of_another_brand_or_a_disabled_one_is_refused(): void
    {
        $other = LaptopModel::create(['brand_id' => Brand::firstWhere('name', 'HP')->id, 'name' => 'EliteBook', 'base_value' => 90000]);
        $disabled = LaptopModel::create(['brand_id' => $this->dell->id, 'name' => 'Old', 'base_value' => 1, 'is_active' => false]);

        foreach ([$other, $disabled] as $model) {
            try {
                $this->quote(['laptop_model_id' => $model->id]);
                $this->fail('The model was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('laptop_model_id', $exception->errors());
            }
        }
    }

    public function test_running_the_price_list_seeder_again_keeps_the_prices(): void
    {
        $count = LaptopPriceRule::count();
        $this->seed(LaptopPricingSeeder::class);

        $this->assertSame($count, LaptopPriceRule::count());
        $this->assertEquals(7800, $this->quote()->price);
        foreach (LaptopComponent::cases() as $component) {
            $this->assertTrue(LaptopPriceRule::where('component', $component)->exists(), $component->value);
        }
    }

    /** @param  array<string, mixed>  $changes */
    private function quote(array $changes = []): LaptopQuote
    {
        return app(LaptopQuoteService::class)->calculate($changes + [
            'brand_id' => $this->dell->id, 'laptop_model_id' => $this->latitude->id, 'battery_safety' => 'safe', 'locks' => 'none', 'working' => true,
            'cpu' => 'intel_core_i7_gen11', 'ram' => '16gb', 'storage' => 'ssd_512gb', 'gpu' => 'integrated',
            'display' => ['working'], 'battery' => '85_89', 'body' => ['minor_scratches'], 'input' => ['all_working'],
            'charger' => 'original', 'camera_mic' => ['both_working'],
        ]);
    }

    private function price(string $key, int $amount): void
    {
        LaptopPriceRule::where('key', $key)->whereNull('brand_id')->firstOrFail()->update(['amount' => $amount]);
    }

    private function notWorkingPrice(int $amount): void
    {
        LaptopPriceRule::where('component', 'not_working')->where('brand_id', $this->dell->id)->firstOrFail()->update(['amount' => $amount]);
    }

    private function assertReview(string $reason, LaptopQuote $quote): void
    {
        $this->assertSame(QuoteState::MANUAL_REVIEW, $quote->state);
        $this->assertNull($quote->price);
        $this->assertStringContainsString($reason, implode(' ', $quote->reasons));
    }
}
