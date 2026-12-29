<x-filament-panels::page>
    <form wire:submit="check">
        {{ $this->form }}

        <div style="margin-top: 1rem">
            <x-filament::button type="submit" :color="$checkedHash ? 'gray' : 'primary'" wire:target="check, data.file">Check file</x-filament::button>
        </div>
    </form>

    @if ($problems)
        <x-filament::section compact icon="heroicon-o-exclamation-triangle" icon-color="danger">
            <x-slot name="heading">Nothing was saved. Fix these rows and upload the file again.</x-slot>
            <ul style="font-size: .875rem; line-height: 1.75">
                @foreach ($problems as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif

    @if ($checkedHash)
        <x-filament::section compact>
            <x-slot name="heading">{{ trans_choice('{1} 1 price is ready|[2,*] :count prices are ready', $total) }}</x-slot>
            <x-slot name="description">Nothing is saved yet. Live prices will not change.</x-slot>

            <div style="overflow-x: auto; max-height: 28rem">
                <table style="width: 100%; font-size: .875rem; border-collapse: collapse">
                    <thead>
                        <tr>
                            @foreach (['Part', 'Quality', 'New price', 'Last collected'] as $heading)
                                <th style="text-align: {{ $loop->index > 1 ? 'end' : 'start' }}; padding: .5rem; white-space: nowrap">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview as $row)
                            <tr style="border-top: 1px solid rgba(128, 128, 128, .25)">
                                <td style="padding: .5rem">{{ $row['part'] }}</td>
                                <td style="padding: .5rem; white-space: nowrap">{{ $row['quality'] }}</td>
                                <td style="padding: .5rem; text-align: end; white-space: nowrap">{{ number_format($row['amount'], 2) }}</td>
                                <td style="padding: .5rem; text-align: end; white-space: nowrap; opacity: .7">{{ $row['last'] === null ? 'None' : number_format($row['last'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($total > count($preview))
                <p style="margin-top: .5rem; font-size: .875rem; opacity: .7">Showing the first {{ count($preview) }}.</p>
            @endif

            <div style="margin-top: 1rem">
                <x-filament::button wire:click="save">{{ trans_choice('{1} Save 1 price|[2,*] Save :count prices', $total) }}</x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
