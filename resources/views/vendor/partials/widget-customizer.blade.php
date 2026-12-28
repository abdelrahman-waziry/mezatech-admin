@php
    $input = 'mt-1 w-full rounded-lg border border-border bg-white px-3 py-2 text-sm text-gray-900';
    $label = 'block text-sm font-medium text-gray-900';
    $legend = 'text-xs font-semibold uppercase tracking-wide text-muted-foreground';
    $versioned = fn (string $path): string => asset($path).'?v='.@filemtime(public_path($path));
    $settings = [
        'vendorId' => $vendor->id,
        'companyName' => $vendor->company_name,
        'apiBase' => config('app.url').'/api/v1/vendor/public',
        'clientId' => $vendor->embed_key ?? 'YOUR_EMBED_KEY',
        'scriptUrl' => config('app.url').'/vendor/trade-in-widget.js',
    ];
@endphp

<section id="widget-customizer" data-widget-customizer="{{ json_encode($settings) }}"
    class="bg-white rounded-2xl border border-border shadow-soft p-6">
    <div class="flex items-start justify-between flex-wrap gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Customise your widget</h2>
            <p class="mt-1 text-sm text-muted-foreground">Change the settings, try the widget, then copy the snippet into your website.</p>
        </div>
        <button type="button" data-reset-all class="text-sm font-medium text-gray-700 underline underline-offset-4 hover:text-black">Reset to defaults</button>
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-[300px_minmax(0,1fr)]">
        <form class="space-y-7" autocomplete="off" novalidate>
            <fieldset class="space-y-4">
                <legend class="{{ $legend }}">Look</legend>
                <label class="{{ $label }}">Theme
                    <select name="theme" class="{{ $input }}">
                        <option value="">Light</option>
                        <option value="dark">Dark</option>
                        <option value="auto">Match the visitor's device</option>
                    </select>
                </label>
                @foreach (['primary-color' => ['Brand colour', '#2563eb'], 'background-color' => ['Background', '#ffffff'], 'text-color' => ['Text', '#111827']] as $name => [$text, $default])
                    <div class="flex items-center justify-between gap-3">
                        <label for="wc-{{ $name }}" class="{{ $label }}">{{ $text }}</label>
                        <span class="flex items-center gap-3">
                            <button type="button" hidden data-reset-color="{{ $name }}" aria-label="Reset {{ strtolower($text) }}" class="text-xs font-medium text-gray-700 underline underline-offset-2">Reset</button>
                            <input id="wc-{{ $name }}" type="color" name="{{ $name }}" value="{{ $default }}" class="h-9 w-14 cursor-pointer rounded border border-border bg-white p-1">
                        </span>
                    </div>
                @endforeach
                @foreach (['radius' => ['Corner radius', 0, 28, 1, 14], 'max-width' => ['Maximum width', 320, 720, 10, 480]] as $name => [$text, $min, $max, $step, $default])
                    <div>
                        <div class="flex justify-between">
                            <label for="wc-{{ $name }}" class="{{ $label }}">{{ $text }}</label>
                            <span data-value-of="{{ $name }}" class="text-sm text-muted-foreground">{{ $default }}px</span>
                        </div>
                        <input id="wc-{{ $name }}" type="range" name="{{ $name }}" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ $default }}" class="mt-1 w-full accent-gray-900">
                    </div>
                @endforeach
                <label class="{{ $label }}">Font
                    <select name="font-family" class="{{ $input }}">
                        <option value="">IBM Plex Sans Arabic</option>
                        <option value="inherit">Same as my website</option>
                    </select>
                </label>
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="{{ $legend }}">Content</legend>
                <label class="{{ $label }}">Language
                    <select name="language" class="{{ $input }}">
                        <option value="en">English</option>
                        <option value="ar">العربية</option>
                    </select>
                </label>
                <div>
                    <label for="wc-logo" class="{{ $label }}">Logo address</label>
                    <input id="wc-logo" type="url" name="logo" placeholder="https://store.example.com/logo.svg" aria-describedby="wc-logo-error" class="{{ $input }}">
                    <p id="wc-logo-error" data-logo-error hidden class="mt-1 text-xs text-red-700">Enter a full address starting with https://</p>
                </div>
                <label class="{{ $label }}">Currency label
                    <input type="text" name="currency" placeholder="EGP" class="{{ $input }}">
                </label>
                <label class="{{ $label }}">First screen title
                    <input type="text" name="select-device" data-message placeholder="Select your device" class="{{ $input }}">
                </label>
                <label class="{{ $label }}">Quote button
                    <input type="text" name="get-quote" data-message placeholder="Get my quote" class="{{ $input }}">
                </label>
                <label class="{{ $label }}">Accept button
                    <input type="text" name="accept-offer" data-message placeholder="Accept offer" class="{{ $input }}">
                </label>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="{{ $legend }}">Behaviour</legend>
                @foreach (['auto-advance' => 'Go to the next question on tap', 'hide-progress' => 'Hide the progress bar', 'hide-breakdown' => 'Hide the price breakdown'] as $name => $text)
                    <label class="flex items-center gap-2.5 text-sm text-gray-900">
                        <input type="checkbox" name="{{ $name }}" class="h-4 w-4 accent-gray-900"> {{ $text }}
                    </label>
                @endforeach
                <label class="{{ $label }}">Brands to hide
                    <input type="text" name="exclude-brands" value="oppo" placeholder="oppo, nokia" class="{{ $input }}">
                </label>
                <label class="flex items-start gap-2.5 text-sm text-gray-900">
                    <input type="checkbox" name="events" checked class="mt-0.5 h-4 w-4 accent-gray-900">
                    <span>Include sample code for accepted and declined offers</span>
                </label>
            </fieldset>
        </form>

        <div class="min-w-0 lg:sticky lg:top-28 lg:self-start">
            <div class="flex items-center justify-between flex-wrap gap-3">
                <h3 class="text-sm font-semibold text-gray-900">Live preview</h3>
                <div class="flex items-center gap-4 text-sm">
                    <span role="group" aria-label="Preview size" class="inline-flex overflow-hidden rounded-lg border border-border">
                        <button type="button" data-preview-width="100%" aria-pressed="true" class="px-3 py-1.5 text-gray-700 aria-pressed:bg-gray-900 aria-pressed:text-white">Desktop</button>
                        <button type="button" data-preview-width="375px" aria-pressed="false" class="px-3 py-1.5 text-gray-700 aria-pressed:bg-gray-900 aria-pressed:text-white">Mobile</button>
                    </span>
                    <button type="button" data-restart class="font-medium text-gray-700 underline underline-offset-4 hover:text-black">Start over</button>
                </div>
            </div>
            <div class="mt-3 rounded-xl border border-border bg-gray-100 p-4 sm:p-6">
                <div data-preview-frame class="mx-auto">
                    <trade-in-calculator api-base="{{ url('/vendor/widget-preview') }}" client-id="preview"></trade-in-calculator>
                </div>
            </div>
            <p class="mt-2 text-xs text-muted-foreground">The preview uses real devices and prices. Nothing you enter is saved.</p>
        </div>
    </div>

    <div class="mt-8 border-t border-border pt-5">
        <div class="mb-3 flex items-center justify-between gap-3 flex-wrap">
            <h3 class="text-sm font-semibold text-gray-900">Embed snippet</h3>
            @if ($vendor->embed_key)
                <button type="button" data-copy-target="embed-snippet"
                    class="inline-flex h-10 items-center rounded-lg bg-gradient-primary px-5 text-sm font-medium text-black shadow-soft">Copy snippet</button>
            @endif
        </div>
        @unless ($vendor->embed_key)
            <p class="mb-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Generate an embed key in <a href="#trade-in-widget" class="font-semibold underline">Trade-in widget</a> below to get a snippet that works.
            </p>
        @endunless
        <pre id="embed-snippet" tabindex="0" class="overflow-x-auto rounded-xl bg-gray-950 p-4 text-xs leading-6 text-gray-100"><code></code></pre>
        <p class="mt-2 text-xs text-muted-foreground">After changing a setting, copy the snippet again and replace the one on your website. Your settings are remembered in this browser only.</p>
    </div>
</section>

@push('scripts')
    <script src="{{ $versioned('vendor/trade-in-widget.js') }}" defer></script>
    <script type="module" src="{{ $versioned('js/widget-customizer.js') }}"></script>
@endpush
