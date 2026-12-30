@php($cell = 'padding: 0.5rem 0.75rem; border-bottom: 1px solid rgba(128, 128, 128, 0.25); text-align: left; vertical-align: top;')
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(20rem, 1fr)); gap: 1.5rem; font-size: 0.875rem;">
    <div>
        <strong>{{ $request->quote_state?->label() }}</strong>
        @if ($request->quote_expires_at)
            <span>- valid until {{ $request->quote_expires_at->format('j M Y') }}{{ $request->quote_expires_at->isPast() ? ' (expired)' : '' }}</span>
        @endif

        @if ($request->review_reasons)
            <p style="margin-top: 0.75rem; font-weight: 600;">Needs checking</p>
            <ul style="list-style: disc; padding-left: 1.25rem;">
                @foreach ($request->review_reasons as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
        @endif

        @if ($request->photos->isNotEmpty())
            <p style="margin-top: 0.75rem; font-weight: 600;">Photos</p>
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                @foreach ($request->photos as $photo)
                    <a href="{{ route('trade-in-photos.show', $photo) }}" target="_blank" rel="noopener">
                        <img src="{{ route('trade-in-photos.show', $photo) }}" alt="{{ \App\Models\TradeInPhoto::KINDS[$photo->kind] ?? 'Photo' }}" loading="lazy"
                            style="width: 7rem; height: 7rem; object-fit: cover; border-radius: 0.5rem;">
                        <small>{{ \App\Models\TradeInPhoto::KINDS[$photo->kind] ?? 'Photo' }}</small>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($request->price_note)
            <p style="margin-top: 0.75rem; font-weight: 600;">Priced by {{ $request->pricedBy?->name ?? 'a former user' }}, {{ $request->priced_at?->format('j M Y H:i') }}</p>
            <p style="white-space: pre-line;">{{ $request->price_note }}</p>
        @endif

        @if ($request->price_lines)
            <p style="margin-top: 0.75rem; font-weight: 600;">
                {{ $request->calculated_price === null ? 'Calculation (incomplete)' : 'Calculated price' }}
            </p>
            <table style="width: 100%; border-collapse: collapse;">
                @foreach ($request->price_lines as $line)
                    <tr>
                        <td style="{{ $cell }}">
                            {{ $line['label'] }}
                            @if ($line['covers'])
                                <br><small>Also covers: {{ implode(', ', $line['covers']) }}</small>
                            @endif
                        </td>
                        <td style="{{ $cell }} text-align: right; white-space: nowrap;">{{ number_format($line['amount'], 2) }}</td>
                    </tr>
                @endforeach
                @if ($request->calculated_price !== null)
                    <tr>
                        <td style="{{ $cell }} font-weight: 600;">Total</td>
                        <td style="{{ $cell }} text-align: right; font-weight: 600;">{{ number_format((float) $request->calculated_price, 2) }}</td>
                    </tr>
                @endif
            </table>
        @endif
    </div>

    <table style="width: 100%; border-collapse: collapse; align-self: start;">
        @foreach ($request->laptop_answers ?? [] as $row)
            <tr>
                <td style="{{ $cell }} font-weight: 500;">{{ $row['question'] }}</td>
                <td style="{{ $cell }} white-space: pre-line;">{{ $row['answer'] }}</td>
            </tr>
        @endforeach
    </table>
</div>
