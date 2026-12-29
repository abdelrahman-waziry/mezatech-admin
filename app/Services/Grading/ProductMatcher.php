<?php

namespace App\Services\Grading;

use App\Models\Product;

/** Links a photo to a product only when the names are the same apart from case, spaces, punctuation and the brand. */
class ProductMatcher
{
    /** Names people use in place of the brand. */
    private const FAMILIES = ['apple' => 'iphone', 'samsung' => 'galaxy'];

    /** @var array<string, array{id: int, name: string}|null>|null null when two products share a name */
    private ?array $products = null;

    /** @return array{id: int, name: string}|null */
    public function match(?string $brand, ?string $model): ?array
    {
        $this->products ??= $this->load();
        $brand = $this->normalise((string) $brand);
        $model = $this->normalise((string) $model);

        if ($model === '') {
            return null;
        }

        $family = self::FAMILIES[$brand] ?? null;
        $names = [$this->bare($model, $brand, $family)];
        if ($family !== null) {
            $names[] = "{$family} {$names[0]}";
        }

        $found = [];
        foreach ($names as $name) {
            if (array_key_exists($name, $this->products)) {
                $found[$this->products[$name]['id'] ?? 0] = $this->products[$name];
            }
        }

        return count($found) === 1 ? reset($found) : null;
    }

    /** The model without the brand and family in front: "Samsung Galaxy S22" and "S22" are the same. */
    private function bare(string $model, string $brand, ?string $family): string
    {
        foreach (array_filter([$brand, $family]) as $word) {
            if (str_starts_with($model, "{$word} ")) {
                $model = substr($model, strlen($word) + 1);
            }
        }

        return $model;
    }

    /** @return array<string, array{id: int, name: string}|null> */
    private function load(): array
    {
        $products = [];

        foreach (Product::query()->withoutGlobalScopes()->toBase()->get(['id', 'name']) as $product) {
            $name = $this->normalise((string) $product->name);
            // "Samsung Galaxy S25" is listed as "galaxy s25", like the others.
            foreach (array_keys(self::FAMILIES) as $brand) {
                $name = str_starts_with($name, "{$brand} ") ? substr($name, strlen($brand) + 1) : $name;
            }
            $products[$name] = array_key_exists($name, $products) ? null : ['id' => (int) $product->id, 'name' => trim((string) $product->name)];
        }

        return $products;
    }

    private function normalise(string $name): string
    {
        // A plus is part of the name: "S23+" is not "S23".
        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', str_replace('+', ' plus ', mb_strtolower($name))));
    }
}
