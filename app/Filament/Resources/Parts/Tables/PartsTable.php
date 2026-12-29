<?php

namespace App\Filament\Resources\Parts\Tables;

use App\Models\Product;
use App\Filament\Actions\DeleteCatalogueRecord;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\Parts\PartResource;

class PartsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Part')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('product_name')->label('Product')->sortable(),
                Tables\Columns\TextColumn::make('price')->label('Price')->money('EGP')->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Type ID')
                    ->placeholder('Unset')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')->label('Created')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product_id')
                    ->label('Product')
                    ->options(fn () => Product::all()->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload()
                    ->placeholder('Select a product to view parts')
                    ->default(null)
                    ->query(function ($query, array $data) {
                        // This filter will be handled by the ListParts page
                        // which sets Part::$filterProductId before querying
                        return $query;
                    }),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil')
                    ->url(fn ($record) => PartResource::getUrl('edit', ['record' => $record['id']])),
                DeleteCatalogueRecord::make(),
            ])
;
    }
}
