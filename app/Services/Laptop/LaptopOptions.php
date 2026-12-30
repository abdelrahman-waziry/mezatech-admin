<?php

namespace App\Services\Laptop;

use App\Enums\Laptop\LaptopComponent;
use App\Models\Brand;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use Illuminate\Support\Collection;

/** What the customer can choose from. Never includes a price. */
class LaptopOptions
{
    /** @return array{brands: list<array<string, mixed>>, questions: list<array<string, mixed>>} */
    public function all(): array
    {
        $rules = LaptopPriceRule::query()->where('is_active', true)->orderBy('id')->get()
            ->groupBy(fn (LaptopPriceRule $rule): string => $rule->component->value);
        $models = LaptopModel::query()->where('is_active', true)->get(['id', 'brand_id', 'name'])->groupBy('brand_id');
        $brandIds = $models->keys()
            ->merge($rules->get(LaptopComponent::NOT_WORKING->value, collect())->pluck('brand_id'))
            ->unique();

        return [
            'brands' => Brand::query()->whereKey($brandIds)->orderBy('name')->get(['id', 'name'])
                ->map(fn (Brand $brand): array => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'models' => $models->get($brand->id, collect())
                        ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                        ->map(fn (LaptopModel $model): array => ['id' => $model->id, 'name' => $model->name])
                        ->values()->all(),
                ])->all(),
            'questions' => array_map(fn (LaptopComponent $component): array => [
                'key' => $component->value,
                'label' => $component->label(),
                'allowsSeveral' => $component->allowsSeveral(),
                'goodAnswer' => $component->goodKey(),
                'options' => $this->options($rules->get($component->value, collect())),
            ], LaptopComponent::questions()),
        ];
    }

    /**
     * One entry per answer. brandIds is null when it applies to every brand.
     *
     * @param  Collection<int, LaptopPriceRule>  $rules
     * @return list<array<string, mixed>>
     */
    private function options(Collection $rules): array
    {
        return $rules->groupBy('key')->map(function (Collection $sameKey): array {
            $rule = $sameKey->firstWhere('brand_id', null) ?? $sameKey->first();

            return [
                'key' => $rule->key,
                'label' => $rule->label,
                'labelAr' => $rule->label_ar,
                'group' => $rule->group,
                'brandIds' => $rule->brand_id === null ? null : $sameKey->pluck('brand_id')->all(),
            ];
        })->values()->all();
    }
}
