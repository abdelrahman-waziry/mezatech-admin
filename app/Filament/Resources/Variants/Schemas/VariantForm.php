<?php

namespace App\Filament\Resources\Variants\Schemas;

use App\Models\Feature;
use App\Models\FeatureValue;
use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class VariantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Variant Name')
                    ->required()
                    ->maxLength(255),

                Select::make('product_id')
                    ->label('Product')
                    ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->required()
                    ->searchable()
                    ->preload()
                    ->reactive()
                    ->afterStateUpdated(fn ($set) => $set('variant_features', [])),

                TextInput::make('buying_price')->numeric(),
                TextInput::make('price_before_discount')->numeric(),
                TextInput::make('discount')->numeric(),
                TextInput::make('price_after_discount')->numeric(),
                TextInput::make('stock')->numeric(),

                Repeater::make('variant_features')
                    ->relationship('variantFeatures')
                    ->label('Variant Features')
                    ->schema([
                        Select::make('feature_id')
                            ->label('Feature')
                            ->options(fn ($get) => self::getFeaturesMap($get('../../product_id')))
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(fn ($set) => $set('feature_value_id', null)),

                        // Renamed to feature_value_id to match API structure
                        Select::make('feature_value_id')
                            ->label('Value')
                            ->options(fn ($get) => self::getFeatureValues($get('../../product_id'), $get('feature_id')))
                            ->required()
                            ->reactive(),
                    ])
                    ->defaultItems(0)
                    ->collapsible()
                    ->itemLabel(fn ($state, $get) => 
                        (self::getFeaturesMap($get('../../product_id'))[$state['feature_id'] ?? ''] ?? 'Feature') . ' - ' .
                        (self::getFeatureValues($get('../../product_id'), $state['feature_id'] ?? '')[$state['feature_value_id'] ?? ''] ?? 'Value')
                    ),
            ]);
    }

    /** @return array<int, string> */
    protected static function getFeaturesMap($productId): array
    {
        return $productId
            ? Feature::query()->where('product_id', $productId)->orderBy('name')->pluck('name', 'id')->all()
            : [];
    }

    /** @return array<int, string> */
    protected static function getFeatureValues($productId, $featureId): array
    {
        return $productId && $featureId
            ? FeatureValue::query()
                ->where('feature_id', $featureId)
                ->whereRelation('feature', 'product_id', $productId)
                ->orderBy('id')
                ->pluck('value', 'id')
                ->all()
            : [];
    }
}
