<?php

namespace App\Filament\Resources\Variants\Tables;

use App\Models\Product;
use App\Filament\Actions\DeleteCatalogueRecord;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\Variants\VariantResource;

class VariantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Variant')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('product_name')->label('Product')->sortable(),
                Tables\Columns\TextColumn::make('buying_price')
                    ->label('Buying Price')
                    ->money('EGP')
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_after_discount')
                    ->label('Final Price')
                    ->money('EGP')
                    ->sortable(),
                Tables\Columns\TextColumn::make('stock')->label('Stock')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->label('Created')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product_id')
                    ->label('Product')
                    ->options(fn () => Product::all()->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->preload()
                    ->placeholder('Select a product to view variants')
                    ->default(null)
                    ->query(function ($query, array $data) {
                        return $query->when($data['value'] ?? null, fn ($query, $productId) => $query->where('product_id', $productId));
                    }),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil')
                    ->url(fn ($record) => VariantResource::getUrl('edit', ['record' => $record['id']]) . '?product_id=' . ($record['product_id'] ?? '')),
                DeleteCatalogueRecord::make(),
            ])
            ->toolbarActions([
                DeleteCatalogueRecord::bulk(),
            ])
        ;
    }
}
