<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div style="margin-top: 1rem">
            <x-filament::button type="submit" size="lg" style="width: 100%" wire:target="save, data.receipt">Save price</x-filament::button>
        </div>
    </form>

    @if (($prices = $this->recentPrices())->isNotEmpty())
        <x-filament::section compact>
            <x-slot name="heading">Added by you today</x-slot>

            @foreach ($prices as $price)
                <div wire:key="price-{{ $price->id }}" style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .5rem 0; font-size: .875rem; @unless ($loop->first) border-top: 1px solid rgba(128, 128, 128, .25); @endunless">
                    <div style="min-width: 0">
                        <strong>{{ $price->item->part_name }}</strong>, {{ $price->item->quality->getLabel() }}
                        <div style="opacity: .7">{{ $price->item->device_name }}, {{ $price->source->name }}</div>
                    </div>
                    <div style="text-align: end; white-space: nowrap">
                        <div>{{ number_format((float) $price->amount, 2) }} {{ $price->currency }}</div>
                        <x-filament::link tag="button" color="danger" size="sm" wire:click="leaveOut({{ $price->id }})" wire:confirm="Leave this price out?">Remove</x-filament::link>
                    </div>
                </div>
            @endforeach
        </x-filament::section>
    @endif
</x-filament-panels::page>
