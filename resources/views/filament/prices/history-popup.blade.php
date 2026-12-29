<div class="php-box">
    <style>
        .php-box { font-size: .875rem; }
        .php-sums { display: flex; flex-wrap: wrap; gap: .5rem 2rem; margin-bottom: 1rem; }
        .php-sums strong { display: block; font-size: 1.125rem; }
        .php-row { display: flex; justify-content: space-between; gap: 1rem; padding: .5rem 0; border-top: 1px solid rgba(128, 128, 128, .25); }
        .php-row > :last-child { text-align: end; white-space: nowrap; }
        .php-muted { opacity: .7; }
        .php-out { text-decoration: line-through; }
    </style>

    @if ($recent->isNotEmpty())
        <div class="php-sums">
            @foreach (['Lowest' => $recent->min(), 'Middle' => $recent->median(), 'Highest' => $recent->max()] as $label => $amount)
                <div><span class="php-muted">{{ $label }}</span><strong>{{ number_format($amount, 2) }} {{ $currency }}</strong></div>
            @endforeach
        </div>
        <p class="php-muted">From {{ trans_choice('{1} 1 price|[2,*] :count prices', $recent->count()) }} in the last 30 days.</p>
    @else
        <p class="php-muted">No prices in the last 30 days.</p>
    @endif

    <div style="margin-top: 1rem">
        @foreach ($prices as $price)
            <div class="php-row">
                <div>
                    {{ $price->source->name }}
                    <div class="php-muted">{{ $price->observed_on->format('j M Y') }}, {{ strtolower($price->kind->getLabel()) }}@if ($price->excluded_at), left out: {{ $price->excluded_reason }}@endif</div>
                </div>
                <div @class(['php-out' => $price->excluded_at])>{{ number_format((float) $price->amount, 2) }} {{ $price->currency }}</div>
            </div>
        @endforeach
        @if ($total > $prices->count())
            <p class="php-muted">Showing the latest {{ $prices->count() }} of {{ number_format($total) }}.</p>
        @endif
    </div>
</div>
