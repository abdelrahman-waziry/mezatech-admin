<x-mail::message>
# We received your request

Thank you for offering your laptop to Black Mint. Your request number is **#{{ $tradeInRequest->id }}**.

A specialist needs to look at the details before we can give you a price. We will reply within one working day.

@if($tradeInRequest->quote_state === \App\Enums\Laptop\QuoteState::SAFETY_REVIEW)
**Please stop using and charging the laptop.** A swollen or overheating battery can catch fire. Keep it away from anything that burns, and do not try to remove the battery.
@endif

If you did not send this request, you can ignore this email.

Questions? Write to support@mezatech.net.
</x-mail::message>
