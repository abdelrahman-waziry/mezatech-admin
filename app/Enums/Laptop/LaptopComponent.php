<?php

namespace App\Enums\Laptop;

enum LaptopComponent: string
{
    case CPU = 'cpu';
    case RAM = 'ram';
    case STORAGE = 'storage';
    case GPU = 'gpu';
    case DISPLAY = 'display';
    case BATTERY = 'battery';
    case BODY = 'body';
    case INPUT = 'input';
    case CHARGER = 'charger';
    case CAMERA_MIC = 'camera_mic';
    case NOT_WORKING = 'not_working';

    /** The only key a Not Working price can have: there is one per brand. */
    public const NOT_WORKING_KEY = 'not_working';

    public function label(): string
    {
        return match ($this) {
            self::CPU => 'CPU',
            self::RAM => 'RAM',
            self::STORAGE => 'Storage',
            self::GPU => 'Graphics card',
            self::DISPLAY => 'Display',
            self::BATTERY => 'Battery',
            self::BODY => 'Body',
            self::INPUT => 'Keyboard, touchpad and ports',
            self::CHARGER => 'Charger',
            self::CAMERA_MIC => 'Camera and microphone',
            self::NOT_WORKING => 'Not working',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case) => [$case->value, $case->label()], self::cases()), 1, 0);
    }

    /**
     * What a working laptop is asked about, in the order the price is shown.
     *
     * @return list<self>
     */
    public static function questions(): array
    {
        return array_values(array_filter(self::cases(), fn (self $case) => $case !== self::NOT_WORKING));
    }

    /** Several faults can be true at once, such as dents and a broken hinge. */
    public function allowsSeveral(): bool
    {
        return in_array($this, [self::DISPLAY, self::BODY, self::INPUT, self::CAMERA_MIC], true);
    }

    /** The answer that means nothing is wrong. Null when the component describes the laptop, not its condition. */
    public function goodKey(): ?string
    {
        return match ($this) {
            self::DISPLAY => 'working',
            self::BATTERY => '90_plus',
            self::BODY => 'excellent',
            self::INPUT => 'all_working',
            self::CHARGER => 'original',
            self::CAMERA_MIC => 'both_working',
            default => null,
        };
    }

    /** Why this amount cannot be saved, or null. Catches a deduction typed without its minus sign. */
    public function amountError(?string $key, mixed $amount): ?string
    {
        if (! is_numeric($amount)) {
            return null;
        }

        return match (true) {
            $this === self::NOT_WORKING && $amount < 0 => 'A Not Working price cannot be negative.',
            $this->goodKey() !== null && $key !== $this->goodKey() && $amount > 0 => 'A deduction must be zero or negative, such as -300.',
            default => null,
        };
    }
}
