<?php

namespace App\Filament\Resources\Variants\Schemas;

use App\Models\Product;
use App\Services\ApiTokenService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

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

    // --- Helper Methods (Cached & Safe) ---

    protected static function getFeaturesMap($productId)
    {
        if (!$productId) return [];
        $features = self::fetchProductFeatures((int)$productId);
        
        $map = [];
        foreach ($features as $f) {
            if (isset($f['id']) && isset($f['name'])) {
                $map[(int)$f['id']] = $f['name'];
            }
        }
        return $map;
    }

    protected static function getFeatureValues($productId, $featureId)
    {
        if (!$productId || !$featureId) return [];
        $features = self::fetchProductFeatures((int)$productId);
        
        // Find the feature object by ID
        $feature = collect($features)->firstWhere('id', (int)$featureId);
        
        if (!$feature || !is_array($feature['values'] ?? null)) return [];

        $map = [];
        foreach ($feature['values'] as $val) {
            // Handle structure: ['id' => 1, 'value' => 'Red']
            $id = $val['id'] ?? null;
            $label = $val['value'] ?? $val['name'] ?? null;
            
            if ($id && $label) {
                $map[(int)$id] = $label;
            }
        }
        return $map;
    }

    protected static function fetchProductFeatures(int $productId): array
    {
        return Cache::remember("product_features_safe_{$productId}", 600, function () use ($productId) {
            try {
                $token = app(ApiTokenService::class)->getToken();
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json'
                ])->timeout(5)->get("https://bestrepairegypt.com/v1/products/{$productId}");
                
                if (!$response->successful()) return [];
                $json = $response->json();
                
                return $json['features'] ?? [];
            } catch (\Exception $e) {
                return [];
            }
        });
    }
}
