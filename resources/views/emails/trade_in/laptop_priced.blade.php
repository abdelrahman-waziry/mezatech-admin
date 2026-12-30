<x-mail::message>
# Your laptop trade-in offer

We have reviewed your request **#{{ $tradeInRequest->id }}**. Our offer is:

<x-mail::panel>
**{{ number_format((float) $tradeInRequest->trade_in_quote, 0) }} EGP**
</x-mail::panel>

The offer is valid until {{ $tradeInRequest->quote_expires_at->format('j F Y') }}, and is confirmed after we inspect the laptop.

To accept or decline, reply to this email or call Black Mint on +201009925253.
</x-mail::message>
