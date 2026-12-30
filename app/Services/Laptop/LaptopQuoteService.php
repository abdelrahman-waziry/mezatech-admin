<?php

namespace App\Services\Laptop;

use App\Enums\Laptop\LaptopComponent;
use App\Enums\Laptop\QuoteState;
use App\Models\Brand;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Prices a laptop from the business team's tables. A price nobody has set is never read as zero.
 *
 * Answers:
 * - brand_id, and laptop_model_id or typed_model
 * - battery_safety: safe or unsafe. Asked of everyone, so a swollen battery in a dead laptop is caught too.
 * - locks: none, locked or not_sure. A laptop tied to an account, a BIOS password or a company cannot be resold as it is.
 * - working: true or false. The rest is only needed when true.
 * - one entry per component: a price key, not_sure, or ['typed' => text] when it was not in the list.
 *   Components that can have several faults take a list of keys.
 */
class LaptopQuoteService
{
    public const NOT_SURE = 'not_sure';

    private const MAX_FAULTS = 20;

    /**
     * @param  array<string, mixed>  $answers
     *
     * @throws ValidationException
     */
    public function calculate(array $answers): LaptopQuote
    {
        $answers = $this->validateDevice($answers);

        if ($answers['battery_safety'] === 'unsafe') {
            return new LaptopQuote(QuoteState::SAFETY_REVIEW, null, [], ['Battery is swollen, overheating or unsafe.']);
        }

        if ($answers['locks'] !== 'none') {
            return new LaptopQuote(QuoteState::MANUAL_REVIEW, null, [], [
                $answers['locks'] === 'locked' ? 'Locked to an account, a BIOS password or a company.' : 'Locks: customer is not sure.',
            ]);
        }

        $brandId = (int) $answers['brand_id'];
        $typed = [];
        $model = $this->model($brandId, $answers, $typed);

        if (! $answers['working']) {
            return $this->notWorking($brandId, $model, $typed);
        }

        $selected = $this->validateComponents($answers);

        return $this->working($brandId, $model, $selected, $typed);
    }

    /** @param  list<string>  $typed */
    private function notWorking(int $brandId, ?LaptopModel $model, array $typed): LaptopQuote
    {
        $price = $this->notWorkingPrice($brandId, $model);
        if ($price === null) {
            return new LaptopQuote(QuoteState::MANUAL_REVIEW, null, [], ['No Not Working price is set for this brand.']);
        }

        // Only a price of the model's own depends on having understood the typed name.
        $typed = $model?->not_working_price === null ? [] : $typed;

        return $this->result(
            $typed === [] ? QuoteState::FINAL : QuoteState::PROVISIONAL,
            $price,
            [$this->line(LaptopComponent::NOT_WORKING->value, LaptopComponent::NOT_WORKING_KEY, 'Not working', $price)],
            $typed,
        );
    }

    /**
     * @param  array<string, list<array{key: ?string, typed: ?string}>>  $selected
     * @param  list<string>  $typed
     */
    private function working(int $brandId, ?LaptopModel $model, array $selected, array $typed): LaptopQuote
    {
        $lines = [];
        $reasons = [];

        if ($model === null) {
            $reasons[] = 'Model is not in the list.';
        } elseif ($model->base_value === null) {
            $reasons[] = "No base value is set for {$model->name}.";
        } else {
            $lines[] = $this->line('base', 'base', $model->name, $this->cents($model->base_value));
        }

        $rules = $this->rules($brandId);
        $faults = [];
        foreach (LaptopComponent::questions() as $component) {
            foreach ($selected[$component->value] as $choice) {
                if ($choice['key'] === self::NOT_SURE) {
                    $reasons[] = "{$component->label()}: customer is not sure.";

                    continue;
                }

                $rule = $this->match($rules->get($component->value, collect()), $choice);
                $name = $rule?->label ?? $choice['typed'] ?? $choice['key'];
                if ($rule === null) {
                    $reasons[] = "{$component->label()}: \"{$name}\" is not in the price list.";
                } elseif ($rule->needs_review) {
                    $reasons[] = "{$component->label()}: \"{$name}\" needs a person to check it.";
                } elseif ($rule->amount === null) {
                    $reasons[] = "{$component->label()}: no price is set for \"{$name}\".";
                } else {
                    if ($choice['typed'] !== null) {
                        $typed[] = "{$component->label()}: typed by the customer as \"{$choice['typed']}\".";
                    }
                    $line = $this->line($component->value, $rule->key, $rule->label, $this->cents($rule->amount));
                    // Faults fixed by the same repair are charged once.
                    if ($rule->repair_key !== null && $component->goodKey() !== null) {
                        $faults[$rule->repair_key][] = $line;
                    } else {
                        $lines[] = $line;
                    }
                }
            }
        }

        foreach ($faults as $sameRepair) {
            usort($sameRepair, fn (array $a, array $b): int => $a['cents'] <=> $b['cents']);
            $largest = array_shift($sameRepair);
            $largest['covers'] = array_column($sameRepair, 'label');
            $lines[] = $largest;
        }
        $lines = $this->inOrder($lines);

        if ($reasons !== []) {
            return $this->result(QuoteState::MANUAL_REVIEW, null, $lines, [...$reasons, ...$typed]);
        }

        $total = array_sum(array_column($lines, 'cents'));
        $lowest = $this->notWorkingPrice($brandId, $model);
        if ($lowest === null && $total <= 0) {
            return $this->result(QuoteState::MANUAL_REVIEW, null, $lines, ['Deductions leave nothing to pay, and no lowest price is set.', ...$typed]);
        }
        if ($lowest !== null && $total < $lowest) {
            $lines[] = $this->line('lowest_price', 'lowest_price', 'Raised to the lowest price', $lowest - $total);
            $total = $lowest;
        }

        return $this->result($typed === [] ? QuoteState::FINAL : QuoteState::PROVISIONAL, $total, $lines, $typed);
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function validateDevice(array $answers): array
    {
        return Validator::make($answers, [
            'brand_id' => ['required', 'integer', Rule::exists(Brand::class, 'id')],
            'laptop_model_id' => [
                'required_without:typed_model', 'nullable', 'integer',
                Rule::exists(LaptopModel::class, 'id')->where('brand_id', $answers['brand_id'] ?? null)->where('is_active', true),
            ],
            'typed_model' => ['required_without:laptop_model_id', 'nullable', 'string', 'max:255'],
            'battery_safety' => ['required', Rule::in(['safe', 'unsafe'])],
            'locks' => ['required', Rule::in(['none', 'locked', self::NOT_SURE])],
            'working' => ['required', 'boolean'],
        ])->validate() + $answers;
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<string, list<array{key: ?string, typed: ?string}>>
     */
    private function validateComponents(array $answers): array
    {
        $selected = [];
        $errors = [];
        foreach (LaptopComponent::questions() as $component) {
            $answer = $answers[$component->value] ?? null;
            $isList = is_array($answer) && array_is_list($answer);
            $choices = $isList && $component->allowsSeveral() ? $answer : [$answer];
            $parsed = [];
            foreach ($choices as $choice) {
                $key = is_string($choice) ? trim($choice) : null;
                $typed = is_array($choice) && is_string($choice['typed'] ?? null) ? trim($choice['typed']) : null;
                $text = $key ?? $typed ?? '';
                if ($text === '' || mb_strlen($text) > 255) {
                    $errors[$component->value] = "Answer the {$component->label()} question.";

                    continue 2;
                }
                $parsed[$key ?? "typed:{$typed}"] = ['key' => $key, 'typed' => $typed];
            }
            if ($parsed === [] || count($parsed) > self::MAX_FAULTS) {
                $errors[$component->value] = "Answer the {$component->label()} question.";
            } elseif (count($parsed) > 1 && (isset($parsed[$component->goodKey()]) || isset($parsed[self::NOT_SURE]))) {
                $errors[$component->value] = "{$component->label()}: this answer cannot be combined with others.";
            }
            $selected[$component->value] = array_values($parsed);
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $selected;
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  list<string>  $typed
     */
    private function model(int $brandId, array $answers, array &$typed): ?LaptopModel
    {
        $models = LaptopModel::query()->where('brand_id', $brandId)->where('is_active', true);
        if (filled($answers['laptop_model_id'] ?? null)) {
            return $models->findOrFail((int) $answers['laptop_model_id']);
        }

        $typed[] = "Model: typed by the customer as \"{$answers['typed_model']}\".";

        return $models->get()->first(fn (LaptopModel $model): bool => $this->same($model->name, $answers['typed_model']));
    }

    /**
     * Active prices by component. A brand's own price hides the shared one, even while it is blank.
     *
     * @return Collection<string, Collection<string, LaptopPriceRule>>
     */
    private function rules(int $brandId): Collection
    {
        return LaptopPriceRule::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('brand_id')->orWhere('brand_id', $brandId))
            ->orderBy('brand_scope')
            ->get()
            ->groupBy(fn (LaptopPriceRule $rule): string => $rule->component->value)
            ->map(fn (Collection $rules): Collection => $rules->keyBy('key'));
    }

    /**
     * @param  Collection<string, LaptopPriceRule>  $rules
     * @param  array{key: ?string, typed: ?string}  $choice
     */
    private function match(Collection $rules, array $choice): ?LaptopPriceRule
    {
        return $choice['key'] !== null
            ? $rules->get($choice['key'])
            : $rules->first(fn (LaptopPriceRule $rule): bool => $this->same($rule->label, $choice['typed']));
    }

    private function notWorkingPrice(int $brandId, ?LaptopModel $model): ?int
    {
        $price = $model?->not_working_price ?? LaptopPriceRule::query()
            ->where('component', LaptopComponent::NOT_WORKING)
            ->where('brand_id', $brandId)
            ->where('is_active', true)
            ->where('needs_review', false)
            ->first()?->amount;

        return $price === null ? null : $this->cents($price);
    }

    /** Ignores case, spaces and punctuation, so "core i7 11th gen" finds "Core i7, 11th Gen". */
    private function same(string $a, string $b): bool
    {
        $plain = fn (string $text): string => preg_replace('/[^\p{L}\p{N}+]+/u', '', mb_strtolower($text)) ?? '';

        return $plain($a) !== '' && $plain($a) === $plain($b);
    }

    private function cents(string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /** @return array{component: string, key: string, label: string, cents: int, covers: list<string>} */
    private function line(string $component, string $key, string $label, int $cents): array
    {
        return ['component' => $component, 'key' => $key, 'label' => $label, 'cents' => $cents, 'covers' => []];
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @return list<array<string, mixed>>
     */
    private function inOrder(array $lines): array
    {
        $order = array_flip(['base', ...array_column(LaptopComponent::questions(), 'value')]);
        usort($lines, fn (array $a, array $b): int => $order[$a['component']] <=> $order[$b['component']]);

        return $lines;
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  list<string>  $reasons
     */
    private function result(QuoteState $state, ?int $cents, array $lines, array $reasons): LaptopQuote
    {
        $lines = array_map(fn (array $line): array => [
            'component' => $line['component'], 'key' => $line['key'], 'label' => $line['label'],
            'amount' => $line['cents'] / 100, 'covers' => $line['covers'],
        ], $lines);

        return new LaptopQuote($state, $cents === null ? null : $cents / 100, $lines, $reasons);
    }
}
