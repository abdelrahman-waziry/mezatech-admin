<?php

namespace App\Filament\Resources\Conditions\Tables;

use App\Filament\Actions\DeleteCatalogueRecord;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\Conditions\ConditionResource;

class ConditionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('ID')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Condition')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('price_modifier')
                    ->label('Price Modifier')
                    ->formatStateUsing(fn ($state) => is_numeric($state) ? number_format($state, 2) : $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil')
                    ->url(fn ($record) => ConditionResource::getUrl('edit', ['record' => $record['id']])),
                DeleteCatalogueRecord::make(),
            ])
;
    }
}
