<?php

namespace App\Filament\Actions;

use App\Models\Brand;
use App\Models\Condition;
use App\Models\Part;
use App\Models\Tag;
use App\Models\Variant;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Deletes a catalogue record from the database, unless something still uses it.
 */
class DeleteCatalogueRecord
{
    public static function make(): DeleteAction
    {
        return DeleteAction::make()
            ->authorize('delete')
            ->before(function (DeleteAction $action, Model $record): void {
                $reason = self::blockedReason($record);

                if ($reason === null) {
                    return;
                }

                Notification::make()->danger()->title("\"{$record->name}\" was not deleted")->body($reason)->send();
                $action->cancel();
            });
    }

    public static function bulk(): BulkAction
    {
        return BulkAction::make('bulk_delete')
            ->label('Delete Selected')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->authorize(fn (BulkAction $action): bool => Gate::allows('Delete:'.class_basename($action->getModel())))
            ->requiresConfirmation()
            ->modalHeading('Delete Selected')
            ->modalDescription('Records that are still in use will be kept. This action cannot be undone.')
            ->modalSubmitActionLabel('Yes, delete them')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $kept = [];

                foreach ($records as $record) {
                    $reason = self::blockedReason($record);

                    if ($reason === null) {
                        $record->delete();
                    } else {
                        $kept[] = e("{$record->name}: {$reason}");
                    }
                }

                $deleted = $records->count() - count($kept);
                $more = count($kept) - 5;

                Notification::make()
                    ->status(match (true) {
                        $kept === [] => 'success',
                        $deleted === 0 => 'danger',
                        default => 'warning',
                    })
                    ->title($deleted.' deleted'.($kept === [] ? '' : ', '.count($kept).' kept'))
                    ->body(implode('<br>', array_slice($kept, 0, 5)).($more > 0 ? "<br>and {$more} more" : ''))
                    ->send();
            });
    }

    /** Why this record must stay, or null when it can be deleted. */
    public static function blockedReason(Model $record): ?string
    {
        $id = $record->getKey();

        // Read straight from the tables, so no model scope can hide a record that is in use.
        [$count, $user] = match ($record::class) {
            Brand::class => self::firstInUse([
                'product' => DB::table('products')->where('brand_id', $id),
                'device' => DB::table('devices')->where('brand_id', $id),
                'laptop model' => DB::table('laptop_models')->where('brand_id', $id),
                'laptop price' => DB::table('laptop_price_rules')->where('brand_id', $id),
            ]),
            Tag::class => self::firstInUse(['product' => DB::table('product_tag')->where('tag_id', $id)]),
            Condition::class => self::firstInUse(['device' => DB::table('devices')->where('condition_id', $id)]),
            Part::class => self::firstInUse([
                'trade-in request' => DB::table('trade_in_requests')->whereJsonContainsKey("selected_options->{$id}"),
            ]),
            Variant::class => self::firstInUse([
                'trade-in request' => DB::table('trade_in_requests')->where('variant_id', $id),
            ]),
        };

        return $count === 0 ? null : "Still used by {$count} ".Str::plural($user, $count).'.';
    }

    /**
     * @param  array<string, Builder>  $queries
     * @return array{int, string}
     */
    private static function firstInUse(array $queries): array
    {
        foreach ($queries as $user => $query) {
            if (($count = $query->count()) > 0) {
                return [$count, $user];
            }
        }

        return [0, ''];
    }
}
