<?php

namespace Database\Seeders;

use App\Enums\Laptop\LaptopComponent;
use App\Models\Brand;
use App\Models\LaptopPriceRule;
use Illuminate\Database\Seeder;

/**
 * Lists every answer in the laptop workflow, so the business team only has to fill in prices.
 * Prices start blank, except answers that mean "nothing to add". Safe to run again: existing rows only get an Arabic label if they have none.
 */
class LaptopPricingSeeder extends Seeder
{
    private const BRANDS = ['Dell', 'HP', 'Lenovo', 'Apple', 'ASUS', 'Acer', 'Microsoft'];

    /** Names of parts, such as "16 GB SSD", are the same in both languages and are not listed. */
    private const ARABIC = [
        'gpu.integrated' => 'كارت شاشة مدمج',
        'display.working' => 'تعمل بشكل سليم',
        'display.scratches' => 'خدوش',
        'display.dead_pixels' => 'بيكسلات ميتة أو بقع',
        'display.lines_flickering' => 'خطوط أو اهتزاز في الصورة',
        'display.cracked' => 'مكسورة',
        'display.not_working' => 'لا تعمل',
        'battery.90_plus' => '90% فأكثر، ممتازة',
        'battery.85_89' => 'من 85% إلى 89%، جيدة',
        'battery.80_84' => 'من 80% إلى 84%، ضعيفة',
        'battery.below_80' => 'أقل من 80% أو تحتاج صيانة',
        'body.excellent' => 'ممتاز',
        'body.minor_scratches' => 'خدوش خفيفة',
        'body.visible_scratches' => 'خدوش واضحة',
        'body.dents' => 'انبعاجات',
        'body.cracks_broken' => 'شروخ أو أجزاء مكسورة',
        'body.hinge_damage' => 'تلف في المفصلات',
        'input.all_working' => 'كلها تعمل بشكل سليم',
        'input.keyboard' => 'مشاكل في لوحة المفاتيح',
        'input.touchpad' => 'مشاكل في لوحة اللمس',
        'input.ports' => 'مشاكل في المنافذ',
        'charger.original' => 'شاحن أصلي',
        'charger.compatible' => 'شاحن متوافق',
        'charger.missing' => 'لا يوجد شاحن',
        'charger.damaged' => 'الشاحن تالف',
        'camera_mic.both_working' => 'كلاهما يعمل',
        'camera_mic.camera' => 'الكاميرا لا تعمل',
        'camera_mic.microphone' => 'الميكروفون لا يعمل',
    ];

    public function run(): void
    {
        foreach (self::BRANDS as $name) {
            $brand = Brand::firstOrCreate(['name' => $name]);
            $this->rule(LaptopComponent::NOT_WORKING, LaptopComponent::NOT_WORKING_KEY, "{$name}, not working", ['brand_id' => $brand->id]);
        }

        foreach ([3, 5, 7, 9] as $family) {
            foreach (range(8, 14) as $generation) {
                $this->rule(LaptopComponent::CPU, "intel_core_i{$family}_gen{$generation}", "Intel Core i{$family}, {$generation}th Gen", ['group' => 'Intel']);
            }
        }
        foreach ([3, 5, 7, 9] as $family) {
            foreach (range(3000, 8000, 1000) as $series) {
                $this->rule(LaptopComponent::CPU, "amd_ryzen_{$family}_{$series}", "AMD Ryzen {$family}, {$series} series", ['group' => 'AMD']);
            }
        }
        foreach (range(1, 4) as $chip) {
            foreach (['', ' Pro', ' Max'] as $tier) {
                $this->rule(LaptopComponent::CPU, 'apple_m'.$chip.str_replace(' ', '_', strtolower($tier)), "Apple M{$chip}{$tier}", ['group' => 'Apple Silicon']);
            }
        }

        foreach ([4, 8, 12, 16, 24, 32, 64] as $size) {
            $this->rule(LaptopComponent::RAM, "{$size}gb", "{$size} GB");
        }

        foreach (['ssd' => 'SSD', 'hdd' => 'HDD', 'ssd_hdd' => 'SSD + HDD'] as $type => $label) {
            foreach (['128gb' => '128 GB', '256gb' => '256 GB', '512gb' => '512 GB', '1tb' => '1 TB', '2tb' => '2 TB'] as $size => $sizeLabel) {
                $this->rule(LaptopComponent::STORAGE, "{$type}_{$size}", "{$sizeLabel} {$label}", ['group' => $label]);
            }
        }

        // Dedicated cards are added one by one: each needs its exact model and memory.
        $this->rule(LaptopComponent::GPU, 'integrated', 'Integrated graphics', ['group' => 'Integrated', 'amount' => 0]);
        $this->rule(LaptopComponent::GPU, 'apple_gpu', 'Apple GPU', ['group' => 'Apple GPU', 'amount' => 0]);

        $this->condition(LaptopComponent::DISPLAY, [
            'working' => ['Working properly'],
            'scratches' => ['Scratches', 'screen'],
            'dead_pixels' => ['Dead pixels or spots', 'screen'],
            'lines_flickering' => ['Lines or flickering', 'screen', true],
            'cracked' => ['Cracked', 'screen', true],
            'not_working' => ['Not working', 'screen', true],
        ]);
        $this->condition(LaptopComponent::BATTERY, [
            '90_plus' => ['90% or more, excellent'],
            '85_89' => ['85% to 89%, good', 'battery'],
            '80_84' => ['80% to 84%, poor', 'battery'],
            'below_80' => ['Below 80% or service required', 'battery'],
        ]);
        $this->condition(LaptopComponent::BODY, [
            'excellent' => ['Excellent'],
            'minor_scratches' => ['Minor scratches', 'housing'],
            'visible_scratches' => ['Visible scratches', 'housing'],
            'dents' => ['Dents', 'housing'],
            'cracks_broken' => ['Cracks or broken parts', 'housing', true],
            'hinge_damage' => ['Hinge damage', 'hinge', true],
        ]);
        $this->condition(LaptopComponent::INPUT, [
            'all_working' => ['All working properly'],
            'keyboard' => ['Keyboard issues', 'keyboard'],
            'touchpad' => ['Touchpad issues', 'touchpad'],
            'ports' => ['Port issues', 'ports'],
        ]);
        $this->condition(LaptopComponent::CHARGER, [
            'original' => ['Original charger'],
            'compatible' => ['Compatible charger', 'charger'],
            'missing' => ['Charger missing', 'charger'],
            'damaged' => ['Charger damaged', 'charger'],
        ]);
        $this->condition(LaptopComponent::CAMERA_MIC, [
            'both_working' => ['Both working'],
            'camera' => ['Camera not working', 'camera'],
            'microphone' => ['Microphone not working', 'microphone'],
        ]);
    }

    /** @param  array<string, array{0: string, 1?: string, 2?: bool}>  $answers  key => label, repair key, needs review */
    private function condition(LaptopComponent $component, array $answers): void
    {
        foreach ($answers as $key => $answer) {
            $this->rule($component, (string) $key, $answer[0], [
                'amount' => $key === $component->goodKey() ? 0 : null,
                'repair_key' => $answer[1] ?? null,
                'needs_review' => $answer[2] ?? false,
            ]);
        }
    }

    /** @param  array<string, mixed>  $fields */
    private function rule(LaptopComponent $component, string $key, string $label, array $fields = []): void
    {
        $arabic = self::ARABIC["{$component->value}.{$key}"] ?? null;
        $rule = LaptopPriceRule::firstOrCreate(
            ['component' => $component->value, 'key' => $key, 'brand_id' => $fields['brand_id'] ?? null],
            ['label' => $label, 'label_ar' => $arabic] + $fields,
        );
        if ($rule->label_ar === null && $arabic !== null) {
            $rule->update(['label_ar' => $arabic]);
        }
    }
}
