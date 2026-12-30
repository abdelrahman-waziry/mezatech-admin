<?php

namespace App\Http\Controllers;

use App\Enums\Laptop\QuoteState;
use App\Mail\LaptopRequestReceived;
use App\Mail\TradeInStatusChanged;
use App\Models\TradeInPhoto;
use App\Models\TradeInRequest;
use App\Services\Laptop\LaptopOptions;
use App\Services\Laptop\LaptopQuoteService;
use App\Services\Laptop\LaptopRequestService;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** Public: customers have no account. The price always comes from the server, and a token opens only their own request. */
class LaptopTradeInController extends Controller
{
    public function options(LaptopOptions $options): JsonResponse
    {
        return response()->json(['data' => $options->all()]);
    }

    public function estimate(Request $request, LaptopQuoteService $quotes): JsonResponse
    {
        $answers = $request->validate(['answers' => 'required|array'])['answers'];
        $quote = $quotes->calculate($answers);

        return response()->json(['data' => $this->price($quote->state, $quote->price, $quote->lines)]);
    }

    public function store(Request $request, LaptopRequestService $requests): JsonResponse
    {
        $details = array_map(fn (): string => 'nullable|string|max:500', LaptopRequestService::DETAILS);
        $validated = $request->validate([
            'customer' => 'required|array',
            'customer.name' => 'required|string|max:255',
            'customer.email' => 'required|email|max:255',
            'customer.phoneNumber' => 'required|string|max:30',
            'answers' => 'required|array',
            'details' => 'sometimes|array',
            'photos' => ['sometimes', 'array:'.implode(',', array_keys(TradeInPhoto::KINDS))],
            'photos.*' => 'array|list|max:3',
            'photos.*.*' => 'file|mimes:jpg,jpeg,png,webp|max:5120',
            ...collect($details)->mapWithKeys(fn (string $rule, string $key): array => ["details.{$key}" => $rule]),
        ]);

        [$tradeIn, $token] = $requests->submit([
            'name' => $validated['customer']['name'],
            'email' => $validated['customer']['email'],
            'phone' => $validated['customer']['phoneNumber'],
        ], $validated['answers'], $validated['details'] ?? [], $validated['photos'] ?? []);

        if (in_array($tradeIn->quote_state, QuoteState::WAITING, true)) {
            $this->send($tradeIn, new LaptopRequestReceived($tradeIn));
        }

        return response()->json(['data' => $this->present($tradeIn) + ['token' => $token]], 201);
    }

    public function decide(Request $request, int $id, LaptopRequestService $requests): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|max:100',
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
        ]);
        $tradeIn = TradeInRequest::query()->where('device_type', TradeInRequest::LAPTOP)->find($id);
        // The same answer for a wrong id and a wrong token, so requests cannot be counted or guessed.
        abort_unless(
            $tradeIn !== null && hash_equals((string) $tradeIn->access_token_hash, LaptopRequestService::hash($validated['token'])),
            404,
        );

        $tradeIn = $requests->decide($tradeIn, $validated['decision']);
        if ($tradeIn->status === 'accepted') {
            $this->send($tradeIn, new TradeInStatusChanged($tradeIn));
        }

        return response()->json(['data' => $this->present($tradeIn)]);
    }

    /** @return array<string, mixed> */
    private function present(TradeInRequest $tradeIn): array
    {
        return [
            'id' => $tradeIn->id,
            'status' => $tradeIn->status,
            'expiresAt' => $tradeIn->quote_expires_at?->toIso8601String(),
        ] + $this->price(
            $tradeIn->quote_state,
            $tradeIn->trade_in_quote === null ? null : (float) $tradeIn->trade_in_quote,
            $tradeIn->price_lines ?? [],
        );
    }

    /**
     * Only a final estimate shows how it was reached. Why a request needs review is for staff.
     *
     * @param  list<array<string, mixed>>  $lines
     * @return array<string, mixed>
     */
    private function price(QuoteState $state, ?float $price, array $lines): array
    {
        return [
            'state' => $state->value,
            'price' => $price,
            'currency' => 'EGP',
            'lines' => $state === QuoteState::FINAL ? $lines : null,
        ];
    }

    /** The request is already saved, so a mail problem must not fail it. */
    private function send(TradeInRequest $tradeIn, Mailable $mail): void
    {
        try {
            Mail::to($tradeIn->customer_email)->send($mail);
        } catch (\Throwable $exception) {
            Log::error('Failed to email the customer of a laptop request', ['id' => $tradeIn->id, 'error' => $exception->getMessage()]);
        }
    }
}
