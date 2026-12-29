<?php

namespace App\Services\Prices;

use App\Enums\Prices\ListingHint;
use App\Enums\Prices\PartQuality;
use App\Models\MarketItem;
use Illuminate\Support\Collection;

/**
 * Suggests which part a shop's listing is. Only a suggestion: a person confirms every match.
 * Titles are informal Egyptian Arabic, so words are compared after evening out the spelling.
 */
class ListingMatcher
{
    /** Glass-only parts, seals, accessories and logic boards. Checked first. */
    private const NOT_A_PART = '/ووتر|باغه|قلم|ايكلاود|لزق|استيكر|اسكرينه|جراب|مفك/u';

    /** First match wins. An empty name means the words are known but the part is not clear. */
    private const PARTS = [
        '/(فلاته|بورده).{0,6}شحن/u' => 'Charging port',
        // A bare connector costs a fraction of the whole port, so a person decides.
        '/سوكي?ت/u' => '',
        '/كاميرا.*(اماميه|سيلفي)/u' => 'Front camera',
        '/كاميرا.*(خلفيه|ضهر)/u' => 'Back camera',
        '/سماعه.*(علويه|مكالمات)/u' => 'Ear speaker',
        '/سماعه.*(سفليه|خارجيه)|جرس/u' => 'Loud speaker',
        '/فلاته.*(وايرلس|وايراس|ويرلس)/u' => 'Wireless charging coil',
        '/فلاته.*(باور|بور)/u' => 'Power button',
        '/فلاته.*(صوت|فوليوم)/u' => 'Volume and silence buttons',
        '/سينسور|سنسور/u' => 'Proximity sensor',
        '/هوم/u' => 'Home button',
        '/بصمه/u' => 'Fingerprint sensor',
        '/فيس/u' => 'Face ID sensor',
        '/فيبر|هزاز/u' => 'Vibration motor',
        '/مايك/u' => 'Main microphone',
        '/درج/u' => 'SIM card tray',
        '/فلاته|بورده/u' => '',
        '/هاوسنج|ضهر/u' => 'Back frame',
        '/بطاريه/u' => 'Battery',
        '/شاشه/u' => 'Screen',
    ];

    private const QUALITIES = [
        '/خلع/u' => PartQuality::USED_ORIGINAL,
        '/هاي ?كوبي/u' => PartQuality::HIGH_COPY,
        '/كوبي|lcd|incell|تجاري/u' => PartQuality::COPY,
        '/توكيل|اصلي/u' => PartQuality::ORIGINAL,
    ];

    /** @var Collection<string, Collection<string, int>>|null part ids by device and part name */
    private ?Collection $catalogue = null;

    /**
     * @param  list<string>  $devices
     * @return array{hint: ListingHint, suggested_part_ids: list<int>, suggested_quality: ?PartQuality}
     */
    public function suggest(string $title, array $devices): array
    {
        $title = $this->plain($title);
        $known = array_values(array_filter(array_map(fn (string $device) => $this->catalogue()->get($this->device($device)), $devices)));
        $isPart = preg_match(self::NOT_A_PART, $title) !== 1;
        $name = $isPart ? ($this->first(self::PARTS, $title) ?? '') : '';
        $parts = $name === '' ? [] : array_values(array_unique(array_filter(array_map(fn (Collection $device): ?int => $device->get($name), $known))));

        return [
            'hint' => match (true) {
                ! $isPart => ListingHint::NOT_A_PART,
                $devices !== [] && $known === [] => ListingHint::OTHER_DEVICE,
                $parts !== [] => ListingHint::PART,
                default => ListingHint::UNSURE,
            },
            'suggested_part_ids' => $parts,
            'suggested_quality' => $this->first(self::QUALITIES, $title),
        ];
    }

    /** "Samsung S21plus", "Galaxy S21+" and "samsung s21 Plus" are one phone. */
    private function device(string $name): string
    {
        $name = strtolower($name);
        $name = preg_replace(['/\((\d)(st|nd|rd|th) gen\)/', '/samsung|galaxy|apple|\b[45]g\b/', '/plus/'], ['$1', '', '+'], $name);

        return preg_replace('/[^a-z0-9+]/', '', $name);
    }

    private function catalogue(): Collection
    {
        return $this->catalogue ??= MarketItem::sellableParts()->with('product')->orderByDesc('id')->get()
            ->filter(fn ($part): bool => $part->product !== null)
            ->groupBy(fn ($part): string => $this->device($part->product->name))
            ->map(fn (Collection $parts): Collection => $parts->pluck('id', 'name'));
    }

    private function plain(string $title): string
    {
        $title = strtr(mb_strtolower($title), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ـ' => '']);

        return preg_replace(['/[\x{064B}-\x{0652}]/u', '/\s+/u'], ['', ' '], $title);
    }

    /**
     * @template T
     *
     * @param  array<string, T>  $patterns
     * @return T|null
     */
    private function first(array $patterns, string $title): mixed
    {
        foreach ($patterns as $pattern => $value) {
            if (preg_match($pattern, $title)) {
                return $value;
            }
        }

        return null;
    }
}
