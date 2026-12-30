<?php

namespace App\Filament\Resources\LaptopPriceRules;

use App\Enums\Laptop\LaptopComponent;
use App\Filament\Resources\LaptopPriceRules\Pages\ManageLaptopPriceRules;
use App\Models\LaptopPriceRule;
use App\Services\Laptop\LaptopQuoteService;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class LaptopPriceRuleResource extends Resource
{
    protected static ?string $model = LaptopPriceRule::class;

    protected static ?string $modelLabel = 'laptop price';

    protected static ?string $slug = 'laptop-prices';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|UnitEnum|null $navigationGroup = 'Laptop Pricing';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('component')
                ->options(LaptopComponent::options())
                ->required()
                ->live()
                ->disabledOn('edit')
                ->afterStateUpdated(function (mixed $state, Set $set): void {
                    if (self::component($state) === LaptopComponent::NOT_WORKING) {
                        $set('key', LaptopComponent::NOT_WORKING_KEY);
                    }
                }),
            Select::make('brand_id')
                ->label('Brand')
                ->relationship('brand', 'name')
                ->searchable()
                ->preload()
                ->placeholder('Every brand')
                ->required(fn (Get $get): bool => self::component($get('component')) === LaptopComponent::NOT_WORKING)
                ->helperText('Choose a brand only to give it a price of its own.'),
            TextInput::make('label')->label('Answer')->required()->maxLength(255),
            TextInput::make('label_ar')->label('Answer in Arabic')->maxLength(255)->extraInputAttributes(['dir' => 'rtl'])
                ->helperText('Optional. Arabic customers see the English answer when this is blank.'),
            TextInput::make('key')
                ->required()
                ->maxLength(100)
                ->regex('/^[a-z0-9_]+$/')
                ->notIn([LaptopQuoteService::NOT_SURE])
                ->disabledOn('edit')
                ->readOnly(fn (Get $get): bool => self::component($get('component')) === LaptopComponent::NOT_WORKING)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                    ->where('component', self::component($get('component'))?->value)
                    ->where('brand_scope', (int) $get('brand_id')))
                ->validationMessages(['unique' => 'This answer already has a price for this brand.'])
                ->helperText('Lower case letters, numbers and _ only, such as nvidia_rtx_3050_4gb.'),
            TextInput::make('group')->maxLength(64)->helperText('Optional heading in the list, such as Intel or SSD.'),
            TextInput::make('amount')
                ->prefix('EGP')
                ->numeric()
                ->minValue(-9999999999.99)
                ->maxValue(9999999999.99)
                ->rule('decimal:0,2')
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    if ($error = self::component($get('component'))?->amountError($get('key'), $value)) {
                        $fail($error);
                    }
                })
                ->helperText('Deductions need a minus sign. Blank means not set and goes to manual review. Enter 0 for no change.'),
            TextInput::make('repair_key')
                ->maxLength(64)
                ->regex('/^[a-z0-9_]+$/')
                ->helperText('Faults with the same repair key are deducted once, using the largest.'),
            Toggle::make('needs_review')->label('Always needs a person'),
            Toggle::make('is_active')->label('Active')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('component')->formatStateUsing(fn (LaptopComponent $state): string => $state->label())->badge()->sortable(),
                TextColumn::make('label')->label('Answer')->searchable()->sortable(),
                TextColumn::make('label_ar')->label('Arabic')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('brand.name')->label('Brand')->placeholder('Every brand')->sortable(),
                TextColumn::make('amount')->money('EGP')->sortable()->placeholder('Not set'),
                IconColumn::make('needs_review')->label('Needs a person')->boolean()->trueColor('warning')->falseColor('gray'),
                TextColumn::make('repair_key')->placeholder('-')->toggleable(),
                TextColumn::make('key')->searchable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('component')->options(LaptopComponent::options()),
                SelectFilter::make('brand_id')->label('Brand')->relationship('brand', 'name')->searchable()->preload(),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return ['index' => ManageLaptopPriceRules::route('/')];
    }

    /** The form holds text when creating and the enum when editing. */
    private static function component(mixed $state): ?LaptopComponent
    {
        return $state instanceof LaptopComponent ? $state : LaptopComponent::tryFrom((string) $state);
    }
}
