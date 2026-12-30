<?php

namespace App\Filament\Resources\LaptopModels;

use App\Filament\Resources\LaptopModels\Pages\ManageLaptopModels;
use App\Models\LaptopModel;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class LaptopModelResource extends Resource
{
    protected static ?string $model = LaptopModel::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-computer-desktop';

    protected static string|UnitEnum|null $navigationGroup = 'Laptop Pricing';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        $price = fn (string $name): TextInput => TextInput::make($name)
            ->prefix('EGP')->numeric()->minValue(0)->maxValue(9999999999.99)->rule('decimal:0,2');

        return $schema->components([
            Select::make('brand_id')->label('Brand')->relationship('brand', 'name')->searchable()->preload()->required(),
            TextInput::make('name')
                ->label('Model')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('brand_id', $get('brand_id'))),
            $price('base_value')->helperText('Without CPU, RAM, storage and graphics card. Blank sends the customer to manual review.'),
            $price('not_working_price')->helperText('Optional. When blank, the price of the brand is used.'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('brand.name')->label('Brand')->sortable()->searchable(),
                TextColumn::make('name')->label('Model')->sortable()->searchable(),
                TextColumn::make('base_value')->money('EGP')->sortable()->placeholder('Not set'),
                TextColumn::make('not_working_price')->money('EGP')->sortable()->placeholder('Uses brand price'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('brand_id')->label('Brand')->relationship('brand', 'name')->searchable()->preload(),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return ['index' => ManageLaptopModels::route('/')];
    }
}
