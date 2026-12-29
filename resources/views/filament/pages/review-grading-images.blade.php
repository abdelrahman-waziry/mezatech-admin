<x-filament-panels::page>
    <style>
        .gl-page { --gl-line: #e5e7eb; --gl-card: #ffffff; --gl-soft: #f3f4f6; --gl-text: #111827; --gl-muted: #6b7280; color: var(--gl-text); display: flex; flex-direction: column; gap: 1rem; }
        .dark .gl-page { --gl-line: #374151; --gl-card: #18181b; --gl-soft: #27272a; --gl-text: #f9fafb; --gl-muted: #a1a1aa; }
        .gl-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem; font-size: .875rem; color: var(--gl-muted); min-height: 2.25rem; }
        .gl-layout { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
        @media (min-width: 1024px) { .gl-layout { grid-template-columns: minmax(0, 1fr) 20rem; } }
        .gl-card { background: var(--gl-card); border: 1px solid var(--gl-line); border-radius: .75rem; padding: 1rem; }
        .gl-stage { position: relative; height: 68vh; min-height: 20rem; overflow: hidden; display: flex; align-items: center; justify-content: center; background: var(--gl-soft); border: 1px solid var(--gl-line); border-radius: .75rem; cursor: grab; touch-action: none; user-select: none; }
        .gl-stage.gl-dragging { cursor: grabbing; }
        .gl-layer { position: relative; display: inline-block; line-height: 0; transform-origin: center; }
        .gl-layer img { max-width: 100%; max-height: 68vh; pointer-events: none; }
        .gl-layer svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; pointer-events: none; }
        .gl-shape { fill: transparent; vector-effect: non-scaling-stroke; }
        .gl-shape-back { stroke: #000000; stroke-width: 4px; }
        .gl-shape-front { stroke: #ffe600; stroke-width: 2px; }
        .gl-number { position: absolute; line-height: 1.25; font-size: 12px; font-weight: 700; background: #ffe600; color: #000000; padding: 0 5px; border-radius: 3px; transform-origin: bottom left; white-space: nowrap; pointer-events: none; }
        .gl-message { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; text-align: center; padding: 1rem; color: var(--gl-muted); }
        .gl-side { display: flex; flex-direction: column; gap: 1rem; }
        .gl-title { font-weight: 600; margin-bottom: .5rem; }
        .gl-muted { color: var(--gl-muted); font-size: .875rem; }
        .gl-mark { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .4rem 0; border-top: 1px solid var(--gl-line); font-size: .875rem; }
        .gl-mark.gl-removed .gl-mark-name { text-decoration: line-through; color: var(--gl-muted); }
        .gl-actions { display: flex; flex-direction: column; gap: .5rem; }
        .gl-button { display: flex; align-items: center; justify-content: space-between; gap: .75rem; width: 100%; text-align: start; padding: .6rem .8rem; border-radius: .5rem; border: 1px solid var(--gl-line); background: var(--gl-card); color: var(--gl-text); font-size: .875rem; font-weight: 500; cursor: pointer; }
        .gl-button:hover:not(:disabled) { background: var(--gl-soft); }
        .gl-button:disabled { opacity: .5; cursor: not-allowed; }
        .gl-button:focus-visible, .gl-small:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
        .gl-approve { background: #15803d; border-color: #15803d; color: #ffffff; }
        .gl-approve:hover:not(:disabled) { background: #166534; }
        .gl-small { padding: .25rem .6rem; border-radius: .375rem; border: 1px solid var(--gl-line); background: var(--gl-card); color: var(--gl-text); font-size: .8125rem; cursor: pointer; white-space: nowrap; }
        .gl-small:hover { background: var(--gl-soft); }
        .gl-key { font-family: ui-monospace, monospace; font-size: .75rem; border: 1px solid currentColor; border-radius: .25rem; padding: 0 .35rem; opacity: .8; white-space: nowrap; }
        .gl-keys { display: grid; grid-template-columns: auto 1fr; gap: .35rem .75rem; align-items: center; font-size: .8125rem; color: var(--gl-muted); }
        .gl-keys dt { justify-self: start; }
        .gl-tools { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .5rem; }
        .gl-empty { text-align: center; padding: 3rem 1rem; }
    </style>

    @script
        <script>
            Alpine.data('gradingReview', (imageId, marks, reasons) => ({
                marks,
                removed: [],
                visible: true,
                loaded: false,
                broken: false,
                busy: false,
                skipping: false,
                zoom: 1,
                x: 0,
                y: 0,
                drag: null,

                init() {
                    // The photo may have come from the browser cache before Alpine was listening.
                    const photo = this.$refs.photo;
                    if (photo.complete) {
                        photo.naturalWidth > 0 ? this.loaded = true : this.broken = true;
                    }
                },

                isRemoved(id) { return this.removed.includes(id); },
                toggleMark(id) {
                    this.removed = this.isRemoved(id) ? this.removed.filter((other) => other !== id) : [...this.removed, id];
                },
                get kept() { return this.marks.length - this.removed.length; },

                // Nothing can be decided about a photo that is not on the screen yet.
                get canDecide() { return this.loaded && ! this.busy; },
                async send(method, ...values) {
                    if (this.busy) return;
                    this.busy = true;
                    try {
                        await this.$wire[method](...values);
                    } finally {
                        this.busy = false;
                    }
                },
                approve() { if (this.canDecide) this.send('approve', imageId, this.removed); },
                missed() { if (this.canDecide) this.send('missedDamage', imageId, this.removed); },
                skip(reason) { this.send('skip', imageId, reason); },
                undo() { this.send('undo'); },

                zoomBy(factor, atX = 0, atY = 0) {
                    const next = Math.min(12, Math.max(1, this.zoom * factor));
                    const ratio = next / this.zoom;
                    this.x = atX - (atX - this.x) * ratio;
                    this.y = atY - (atY - this.y) * ratio;
                    this.zoom = next;
                    if (next === 1) this.resetView();
                },
                resetView() { this.zoom = 1; this.x = 0; this.y = 0; },
                pan(x, y) { if (this.zoom > 1) { this.x += x; this.y += y; } },
                wheel(event) {
                    const box = this.$refs.stage.getBoundingClientRect();
                    this.zoomBy(event.deltaY < 0 ? 1.2 : 1 / 1.2, event.clientX - box.left - box.width / 2, event.clientY - box.top - box.height / 2);
                },
                startDrag(event) {
                    if (event.button !== 0) return;
                    this.drag = { x: event.clientX - this.x, y: event.clientY - this.y };
                    this.$refs.stage.setPointerCapture(event.pointerId);
                },
                moveDrag(event) {
                    if (this.drag && this.zoom > 1) {
                        this.x = event.clientX - this.drag.x;
                        this.y = event.clientY - this.drag.y;
                    }
                },

                key(event) {
                    const target = event.target;
                    if (event.ctrlKey || event.metaKey || event.altKey
                        || target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)) return;

                    // Key positions, not letters, so the shortcuts also work on an Arabic keyboard.
                    const digit = event.code.match(/^(?:Digit|Numpad)([1-9])$/)?.[1];
                    const moves = {
                        Equal: () => this.zoomBy(1.4), NumpadAdd: () => this.zoomBy(1.4),
                        Minus: () => this.zoomBy(1 / 1.4), NumpadSubtract: () => this.zoomBy(1 / 1.4),
                        Digit0: () => this.resetView(), Numpad0: () => this.resetView(),
                        ArrowLeft: () => this.pan(60, 0), ArrowRight: () => this.pan(-60, 0),
                        ArrowUp: () => this.pan(0, 60), ArrowDown: () => this.pan(0, -60),
                    };
                    const once = {
                        KeyA: () => this.approve(),
                        KeyM: () => this.missed(),
                        KeyS: () => this.skipping = ! this.skipping,
                        KeyU: () => this.undo(),
                        KeyH: () => this.visible = ! this.visible,
                        Escape: () => this.skipping = false,
                    };

                    if (moves[event.code]) {
                        if (event.code.startsWith('Arrow') && this.zoom === 1) return;
                        event.preventDefault();
                        moves[event.code]();
                    } else if (event.repeat) {
                        // Holding a key down must not decide photo after photo.
                        return;
                    } else if (digit) {
                        event.preventDefault();
                        if (this.skipping) {
                            if (reasons[digit - 1]) this.skip(reasons[digit - 1]);
                        } else if (this.marks[digit - 1]) {
                            this.toggleMark(this.marks[digit - 1].id);
                        }
                    } else if (once[event.code]) {
                        event.preventDefault();
                        once[event.code]();
                    }
                },
            }));
        </script>
    @endscript

    <div class="gl-page">
        @if ($isFake)
            <x-filament::callout
                color="warning"
                icon="heroicon-o-exclamation-circle"
                heading="Test labels"
                description="These marks come from a fake labeller. They are made up and say nothing about the real phone."
            />
        @endif

        <div class="gl-bar">
            <span>{{ trans_choice('{0} No photos left to review|{1} 1 photo left to review|[2,*] :count photos left to review', $remaining) }}</span>
            <span aria-live="polite">
                @if ($lastReview)
                    Last decision: {{ $lastReview->outcome->label() }}
                    <button type="button" class="gl-small" wire:click="undo" wire:loading.attr="disabled">Undo last</button>
                @endif
            </span>
        </div>

        @if ($image === null)
            <div class="gl-card gl-empty" x-data x-on:keydown.window="if ($event.code === 'KeyU' && ! $event.repeat && ! $event.ctrlKey && ! $event.metaKey && ! $event.altKey && ! ['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) $wire.undo()">
                <p class="gl-title">Nothing to review right now</p>
                <p class="gl-muted">Every photo is decided or open on someone else's screen.</p>
                <p style="margin-top: 1rem"><button type="button" class="gl-small" wire:click="loadNext">Check again</button></p>
            </div>
        @else
            <div
                class="gl-layout"
                wire:key="review-{{ $image->id }}-{{ $startedAt }}"
                x-data="gradingReview({{ $image->id }}, @js($marks), @js(array_keys($skipReasons)))"
                x-on:keydown.window="key($event)"
            >
                <div>
                    <div
                        class="gl-stage"
                        x-ref="stage"
                        x-bind:class="{ 'gl-dragging': drag }"
                        x-on:wheel.prevent="wheel($event)"
                        x-on:pointerdown="startDrag($event)"
                        x-on:pointermove="moveDrag($event)"
                        x-on:pointerup="drag = null"
                        x-on:pointercancel="drag = null"
                        x-on:dblclick="zoom > 1 ? resetView() : zoomBy(2.5)"
                    >
                        <div class="gl-layer" x-bind:style="`transform: translate(${x}px, ${y}px) scale(${zoom})`">
                            <img
                                x-ref="photo"
                                src="{{ route('filament.admin.grading.photo', $image) }}"
                                alt="{{ $image->device_model }}, {{ $image->angle }}"
                                draggable="false"
                                x-on:load="loaded = true"
                                x-on:error="broken = true"
                            >
                            <svg viewBox="0 0 1 1" preserveAspectRatio="none" aria-hidden="true" x-show="visible && loaded">
                                @foreach ($marks as $mark)
                                    <g x-show="! isRemoved({{ $mark['id'] }})">
                                        @foreach (['gl-shape-back', 'gl-shape-front'] as $line)
                                            @if ($mark['points'])
                                                <polygon class="gl-shape {{ $line }}" points="{{ $mark['points'] }}" />
                                            @else
                                                <rect class="gl-shape {{ $line }}" x="{{ $mark['x'] }}" y="{{ $mark['y'] }}" width="{{ $mark['width'] }}" height="{{ $mark['height'] }}" />
                                            @endif
                                        @endforeach
                                    </g>
                                @endforeach
                            </svg>
                            @foreach ($marks as $mark)
                                <span
                                    class="gl-number"
                                    x-show="visible && loaded && ! isRemoved({{ $mark['id'] }})"
                                    style="left: {{ $mark['x'] * 100 }}%; bottom: {{ (1 - $mark['y']) * 100 }}%"
                                    x-bind:style="{ transform: `scale(${1 / zoom})` }"
                                >{{ $loop->iteration }} {{ $mark['label'] }}</span>
                            @endforeach
                        </div>
                        <div class="gl-message" x-show="! loaded && ! broken">Loading the photo…</div>
                        <div class="gl-message" x-show="broken" x-cloak>This photo could not be loaded. You can only skip it.</div>
                    </div>
                    <div class="gl-tools">
                        <button type="button" class="gl-small" x-on:click="zoomBy(1.4)">Zoom in</button>
                        <button type="button" class="gl-small" x-on:click="zoomBy(1 / 1.4)">Zoom out</button>
                        <button type="button" class="gl-small" x-on:click="resetView()">Fit</button>
                        <button type="button" class="gl-small" x-on:click="visible = ! visible" x-text="visible ? 'Hide marks' : 'Show marks'">Hide marks</button>
                    </div>
                </div>

                <div class="gl-side">
                    <div class="gl-card">
                        <p class="gl-title">{{ $image->device_model ?? 'Unknown model' }}, {{ $image->angle ?? 'unknown angle' }}</p>
                        @forelse ($marks as $mark)
                            <div class="gl-mark" x-bind:class="{ 'gl-removed': isRemoved({{ $mark['id'] }}) }">
                                <span class="gl-mark-name">
                                    {{ $loop->iteration }}. {{ $mark['label'] }}@if ($mark['confidence'] !== null), {{ $mark['confidence'] }}% sure @endif
                                </span>
                                <button
                                    type="button"
                                    class="gl-small"
                                    x-on:click="toggleMark({{ $mark['id'] }})"
                                    x-text="isRemoved({{ $mark['id'] }}) ? 'Put back' : 'Remove'"
                                    aria-label="Remove or put back mark {{ $loop->iteration }}"
                                >Remove</button>
                            </div>
                        @empty
                            <p class="gl-muted">No damage was found. Look closely: this is where missed damage hides.</p>
                        @endforelse
                    </div>

                    <div class="gl-card gl-actions">
                        <button type="button" class="gl-button gl-approve" x-on:click="approve()" x-bind:disabled="! canDecide">
                            <span x-text="kept === 0 ? 'Approve: this side has no damage' : 'Approve: every mark is right, and nothing is missing'">Approve</span>
                            <span class="gl-key">A</span>
                        </button>
                        <button type="button" class="gl-button" x-on:click="missed()" x-bind:disabled="! canDecide">
                            <span>Missed damage: something is not marked</span>
                            <span class="gl-key">M</span>
                        </button>
                        <button type="button" class="gl-button" x-on:click="skipping = ! skipping" x-bind:disabled="busy" x-bind:aria-expanded="skipping">
                            <span>Skip this photo…</span>
                            <span class="gl-key">S</span>
                        </button>
                        <div class="gl-actions" x-show="skipping" x-cloak>
                            <p class="gl-muted">Why?</p>
                            @foreach ($skipReasons as $reason => $label)
                                <button type="button" class="gl-button" x-on:click="skip('{{ $reason }}')" x-bind:disabled="busy">
                                    <span>{{ $label }}</span>
                                    <span class="gl-key">{{ $loop->iteration }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="gl-card">
                        <p class="gl-title">Keyboard shortcuts</p>
                        <dl class="gl-keys">
                            <dt class="gl-key">A</dt><dd>Approve</dd>
                            <dt class="gl-key">1 to 9</dt><dd>Remove a mark, or put it back</dd>
                            <dt class="gl-key">M</dt><dd>Missed damage</dd>
                            <dt class="gl-key">S</dt><dd>Skip, then a number for the reason</dd>
                            <dt class="gl-key">U</dt><dd>Undo last</dd>
                            <dt class="gl-key">H</dt><dd>Hide or show the marks</dd>
                            <dt class="gl-key">+ − 0</dt><dd>Zoom in, zoom out, fit</dd>
                            <dt class="gl-key">Arrows</dt><dd>Move a zoomed photo</dd>
                        </dl>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
