<div
    wire:key="photo-popup-{{ $image->id }}-{{ $set?->id }}"
    x-data="{ visible: true, loaded: false, broken: false }"
    x-init="if ($refs.photo.complete) $refs.photo.naturalWidth > 0 ? loaded = true : broken = true"
>
    <style>
        .glp-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem; min-height: 2rem; margin-bottom: .75rem; font-size: .875rem; }
        .glp-switch { display: inline-flex; align-items: center; gap: .5rem; font-weight: 500; cursor: pointer; }
        .glp-muted { color: #6b7280; }
        .dark .glp-muted { color: #a1a1aa; }
        .glp-stage { position: relative; display: flex; align-items: center; justify-content: center; min-height: 16rem; border-radius: .75rem; background: #f3f4f6; overflow: hidden; }
        .dark .glp-stage { background: #27272a; }
        .glp-layer { position: relative; display: inline-block; line-height: 0; }
        .glp-layer img { max-width: 100%; max-height: 70vh; }
        .glp-layer svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; pointer-events: none; }
        .glp-shape { fill: transparent; vector-effect: non-scaling-stroke; }
        .glp-back { stroke: #000000; stroke-width: 4px; }
        .glp-front { stroke: #ffe600; stroke-width: 2px; }
        .glp-label { position: absolute; line-height: 1.25; font-size: 12px; font-weight: 700; background: #ffe600; color: #000000; padding: 0 5px; border-radius: 3px; white-space: nowrap; pointer-events: none; }
        .glp-off svg, .glp-off .glp-label { visibility: hidden; }
        .glp-message { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 1rem; text-align: center; }
    </style>

    <div class="glp-bar">
        @if ($marks)
            <label class="glp-switch">
                <x-filament::input.checkbox x-model="visible" />
                Show marks
            </label>
            <span class="glp-muted">{{ trans_choice('{1} 1 mark|[2,*] :count marks', count($marks)) }}@if ($isFake), made up by the fake labeller @endif</span>
        @else
            <span class="glp-muted">{{ $note }}</span>
        @endif
    </div>

    <div class="glp-stage">
        {{-- A class, not x-show: Alpine can lose an x-show that changes while the popup is still fading in. --}}
        <div class="glp-layer" x-bind:class="{ 'glp-off': ! visible || ! loaded }">
            <img
                x-ref="photo"
                src="{{ route('filament.admin.grading.photo', ['image' => $image, 'size' => 'review']) }}"
                alt="{{ $image->device_model }}, {{ $image->angle }}"
                x-on:load="loaded = true"
                x-on:error="broken = true"
            >
            @if ($marks)
                <svg viewBox="0 0 1 1" preserveAspectRatio="none" aria-hidden="true">
                    @foreach ($marks as $mark)
                        @foreach (['glp-back', 'glp-front'] as $line)
                            @if ($mark['points'])
                                <polygon class="glp-shape {{ $line }}" points="{{ $mark['points'] }}" />
                            @else
                                <rect class="glp-shape {{ $line }}" x="{{ $mark['x'] }}" y="{{ $mark['y'] }}" width="{{ $mark['width'] }}" height="{{ $mark['height'] }}" />
                            @endif
                        @endforeach
                    @endforeach
                </svg>
                @foreach ($marks as $mark)
                    <span
                        class="glp-label"
                        style="left: {{ $mark['x'] * 100 }}%; bottom: {{ (1 - $mark['y']) * 100 }}%"
                    >{{ $loop->iteration }} {{ $mark['label'] }}</span>
                @endforeach
            @endif
        </div>
        <div class="glp-message glp-muted" x-show="! loaded && ! broken">Loading the photo…</div>
        <div class="glp-message glp-muted" x-show="broken" x-cloak>This photo could not be loaded.</div>
    </div>

    @if ($marks)
        <p class="glp-muted" style="margin-top: .75rem; font-size: .875rem">
            @foreach ($marks as $mark)
                {{ $loop->iteration }}. {{ $mark['label'] }}@if ($mark['confidence'] !== null), {{ $mark['confidence'] }}% sure @endif{{ $loop->last ? '' : ' · ' }}
            @endforeach
        </p>
    @endif
</div>
