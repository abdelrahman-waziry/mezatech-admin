<?php

namespace App\Services\Laptop;

use App\Enums\Laptop\LaptopComponent;
use App\Enums\Laptop\QuoteState;
use App\Exceptions\Grading\LabellingRefusedException;
use App\Models\Brand;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use App\Models\TradeInPhoto;
use App\Models\TradeInRequest;
use App\Models\User;
use App\Services\Grading\LabelerPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** The life of a laptop request: submitted, priced by a person when needed, then accepted or rejected. */
class LaptopRequestService
{
    public const VALID_DAYS = 7;

    private const PHOTO_SIDE = 1600;

    /** Facts for the inspector. None of them changes the price. */
    public const DETAILS = [
        'cpu_model' => 'Exact CPU model',
        'gpu_model' => 'Exact graphics card',
        'screen_size' => 'Screen size',
        'body_areas' => 'Damaged areas',
        'faults' => 'Faulty keys, touchpad functions or ports',
        'charger' => 'Charger type and wattage',
        'notes' => 'Notes',
    ];

    public function __construct(private readonly LaptopQuoteService $quotes) {}

    /**
     * @param  array{name: string, email: string, phone: string}  $customer
     * @param  array<string, mixed>  $answers
     * @param  array<string, string|null>  $details
     * @param  array<string, list<UploadedFile>>  $photos  by what they show
     * @return array{TradeInRequest, string} the request and the customer's token, which is not stored anywhere
     *
     * @throws ValidationException
     */
    public function submit(array $customer, array $answers, array $details = [], array $photos = []): array
    {
        $quote = $this->quotes->calculate($answers);
        if ($this->needsScreenPhoto($answers) && empty($photos['display'])) {
            throw ValidationException::withMessages(['photos.display' => 'Add a photo of the damaged screen.']);
        }
        $photos = $this->preparePhotos($photos);
        $model = filled($answers['laptop_model_id'] ?? null) ? LaptopModel::find($answers['laptop_model_id']) : null;
        $brand = Brand::findOrFail($answers['brand_id'])->name;
        $token = Str::random(48);

        $request = DB::transaction(function () use ($customer, $answers, $details, $photos, $quote, $model, $brand, $token): TradeInRequest {
            $request = TradeInRequest::create([
                'device_type' => TradeInRequest::LAPTOP,
                'laptop_model_id' => $model?->id,
                'device_name' => Str::limit($brand.' '.($model?->name ?? $answers['typed_model']), 250),
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'],
                'status' => 'pending',
                'trade_in_quote' => $quote->price,
                'quote_state' => $quote->state,
                'quote_expires_at' => $quote->price === null ? null : now()->addDays(self::VALID_DAYS),
                'price_lines' => $quote->lines,
                'calculated_price' => $quote->price,
                'review_reasons' => $quote->reasons,
                'laptop_answers' => $this->describe($answers, $details),
                'access_token_hash' => self::hash($token),
            ]);
            $this->savePhotos($request, $photos);

            return $request;
        });

        return [$request, $token];
    }

    /**
     * The customer's own answer to the price.
     *
     * @param  'accepted'|'rejected'  $decision
     *
     * @throws ValidationException
     */
    public function decide(TradeInRequest $request, string $decision): TradeInRequest
    {
        return DB::transaction(function () use ($request, $decision): TradeInRequest {
            $request = TradeInRequest::query()->lockForUpdate()->findOrFail($request->id);
            $problem = match (true) {
                $request->status !== 'pending' => 'This request has already been answered.',
                $request->trade_in_quote === null => 'This request does not have a price yet.',
                $decision === 'accepted' && $request->quote_expires_at?->isPast() => 'This price has expired. Please request a new one.',
                default => null,
            };
            if ($problem !== null) {
                throw ValidationException::withMessages(['decision' => $problem])->status(409);
            }
            $request->update(['status' => $decision]);

            return $request;
        });
    }

    /**
     * A person sets the price. An earlier acceptance was for the old price, so the customer is asked again.
     *
     * @throws ValidationException
     */
    public function setPrice(TradeInRequest $request, float $price, string $note, User $user): TradeInRequest
    {
        return DB::transaction(function () use ($request, $price, $note, $user): TradeInRequest {
            $request = TradeInRequest::query()->lockForUpdate()->findOrFail($request->id);
            if (! $request->canBePriced()) {
                throw ValidationException::withMessages(['price' => 'The price of this request can no longer be changed.']);
            }
            $request->update([
                'trade_in_quote' => $price,
                'quote_state' => QuoteState::REVIEWED,
                'quote_expires_at' => now()->addDays(self::VALID_DAYS),
                'price_note' => $note,
                'priced_by' => $user->id,
                'priced_at' => now(),
                'status' => 'pending',
            ]);

            return $request;
        });
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** A laptop that goes to a person before the screen question is not asked about it. */
    private function needsScreenPhoto(array $answers): bool
    {
        return filter_var($answers['working'], FILTER_VALIDATE_BOOL)
            && $answers['battery_safety'] === 'safe'
            && $answers['locks'] === 'none'
            && array_diff((array) $answers['display'], [LaptopComponent::DISPLAY->goodKey(), LaptopQuoteService::NOT_SURE]) !== [];
    }

    /**
     * Fresh copies without metadata, because photos can hold the customer's location.
     *
     * @param  array<string, list<UploadedFile>>  $photos
     * @return list<array{kind: string, jpeg: string}>
     *
     * @throws ValidationException
     */
    private function preparePhotos(array $photos): array
    {
        $prepared = [];
        foreach ($photos as $kind => $files) {
            foreach ($files as $file) {
                try {
                    $prepared[] = ['kind' => $kind, 'jpeg' => LabelerPhoto::prepare($file->getContent(), self::PHOTO_SIDE)];
                } catch (LabellingRefusedException) {
                    throw ValidationException::withMessages(["photos.{$kind}" => 'A photo could not be read. Try another one.']);
                }
            }
        }

        return $prepared;
    }

    /** @param  list<array{kind: string, jpeg: string}>  $photos */
    private function savePhotos(TradeInRequest $request, array $photos): void
    {
        $disk = Storage::disk(TradeInPhoto::DISK);
        try {
            foreach ($photos as $photo) {
                $path = $request->id.'/'.Str::uuid().'.jpg';
                $disk->put($path, $photo['jpeg']);
                $request->photos()->create(['kind' => $photo['kind'], 'path' => $path]);
            }
        } catch (\Throwable $exception) {
            // The request is about to be undone, and its files must not stay behind.
            $disk->deleteDirectory((string) $request->id);

            throw $exception;
        }
    }

    /**
     * Questions and answers in words, so they stay readable after the price list changes.
     *
     * @param  array<string, mixed>  $answers
     * @param  array<string, string|null>  $details
     * @return list<array{question: string, answer: string}>
     */
    private function describe(array $answers, array $details): array
    {
        $words = ['safe' => 'Safe', 'unsafe' => 'Swollen, overheating or unsafe', 'none' => 'None', 'locked' => 'Locked', LaptopQuoteService::NOT_SURE => 'Not sure'];
        $rows = [
            ['question' => 'Working', 'answer' => filter_var($answers['working'], FILTER_VALIDATE_BOOL) ? 'Yes' : 'No'],
            ['question' => 'Battery safety', 'answer' => $words[$answers['battery_safety']]],
            ['question' => 'Account, BIOS or company lock', 'answer' => $words[$answers['locks'] ?? ''] ?? 'Not asked'],
        ];

        $labels = LaptopPriceRule::query()
            ->where(fn ($query) => $query->whereNull('brand_id')->orWhere('brand_id', $answers['brand_id']))
            ->orderBy('brand_scope')->get()
            ->mapWithKeys(fn (LaptopPriceRule $rule): array => ["{$rule->component->value}|{$rule->key}" => $rule->label]);
        foreach (LaptopComponent::questions() as $component) {
            $answer = $answers[$component->value] ?? null;
            if ($answer === null) {
                continue;
            }
            $texts = [];
            foreach (is_array($answer) && array_is_list($answer) ? $answer : [$answer] as $choice) {
                if (is_array($choice) && is_string($choice['typed'] ?? null)) {
                    $texts[] = Str::limit($choice['typed'], 250).' (typed)';
                } elseif (is_string($choice)) {
                    $texts[] = $labels["{$component->value}|{$choice}"] ?? $words[$choice] ?? Str::limit($choice, 100);
                }
            }
            $rows[] = ['question' => $component->label(), 'answer' => implode(', ', array_unique($texts))];
        }
        foreach (self::DETAILS as $key => $label) {
            if (filled($details[$key] ?? null)) {
                $rows[] = ['question' => $label, 'answer' => $details[$key]];
            }
        }

        return $rows;
    }
}
