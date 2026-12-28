<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Brand;
use App\Models\Part;
use App\Models\Product;
use App\Models\User;
use App\Models\Variant;
use App\Models\VariantFeature;
use App\Services\PriceCalculationService;
use App\Services\ProductSpreadsheetService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class ProductSpreadsheetImportTest extends TestCase
{
    use RefreshDatabase;

    private string $workbookPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workbookPath = tempnam(sys_get_temp_dir(), 'products-test-');
        Brand::create(['name' => 'Example brand']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        if (is_file($this->workbookPath)) {
            unlink($this->workbookPath);
        }

        parent::tearDown();
    }

    public function test_downloaded_template_imports_products_variants_and_shared_attributes(): void
    {
        $this->writeWorkbook([
            ['PHONE-1', 'Phone', 1, 0, 100, 25, null, null, 'Black 128', 200, null, null, null, 2, 'Storage=128GB;Color=Black'],
            ['PHONE-1', 'Phone', 1, 0, 100, 25, null, null, 'Blue 128', 220, null, null, null, 0, 'Storage=128GB;Color=Blue'],
            ['PHONE-2', 'Other phone', 1, 1, 50, 10],
        ]);

        $this->assertSame(['products' => 2, 'variants' => 2, 'parts' => 0, 'products_updated' => 0, 'variants_updated' => 0, 'parts_updated' => 0], app(ProductSpreadsheetService::class)->import($this->workbookPath));
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('variants', 2);
        $this->assertDatabaseCount('features', 2);
        $this->assertDatabaseCount('feature_values', 3);
        $this->assertDatabaseCount('variant_features', 4);
        $this->assertDatabaseHas('variants', ['name' => 'Black 128', 'stock' => 2, 'buying_price' => 200]);
    }

    public function test_invalid_rows_and_existing_skus_reject_the_whole_file(): void
    {
        Product::create(['sku' => 'EXISTING', 'name' => 'Existing', 'brand_id' => 1, 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]);
        $this->writeWorkbook([
            ['NEW', 'Phone', 1, 0, 100, 25, null, null, '128GB', 200],
            ['EXISTING', 'Duplicate', 1, 0, 100, 25],
            ['INVALID', 'Bad', 999, 0, 100, 25],
        ]);
        try {
            app(ProductSpreadsheetService::class)->import($this->workbookPath);
            $this->fail('Invalid workbook was accepted.');
        } catch (ValidationException $exception) {
            $errors = implode(' ', $exception->errors()['file']);
            $this->assertStringContainsString('EXISTING', $errors);
            $this->assertStringContainsString('Row 4', $errors);
        }
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('variants', 0);
    }

    public function test_inconsistent_rows_and_formulas_are_rejected(): void
    {
        $this->writeWorkbook([
            ['NEW', 'Phone', 1, 0, 100, 25, null, null, '128GB'],
            ['NEW', 'Different', 1, 0, 100, 25, null, null, '256GB'],
            ['FORMULA', '=1+1', 1, 0, 100, 25],
        ]);
        try {
            app(ProductSpreadsheetService::class)->import($this->workbookPath);
            $this->fail('Invalid workbook was accepted.');
        } catch (ValidationException $exception) {
            $errors = implode(' ', $exception->errors()['file']);
            $this->assertStringContainsString('Row 3', $errors);
            $this->assertStringContainsString('Row 4', $errors);
        }
        $this->assertDatabaseCount('products', 0);
    }

    public function test_database_failure_rolls_back_all_rows(): void
    {
        $this->writeWorkbook([
            ['ONE', 'Phone', 1, 0, 100, 25, null, null, '128GB'],
            ['TWO', 'Phone 2', 1, 0, 100, 25],
        ]);
        Product::creating(function (Product $product): void {
            if ($product->sku === 'TWO') {
                throw new \RuntimeException('Simulated database failure');
            }
        });
        try {
            app(ProductSpreadsheetService::class)->import($this->workbookPath);
            $this->fail('Import should have failed.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated database failure', $exception->getMessage());
        } finally {
            Product::flushEventListeners();
        }
        $this->assertSame(0, DB::table('products')->count());
        $this->assertSame(0, DB::table('variants')->count());
    }

    public function test_import_action_is_hidden_without_create_permissions(): void
    {
        Gate::before(fn ($user, $ability) => $ability === 'viewAny' ? true : false);
        Livewire::test(ListProducts::class)->assertActionHidden('import_products');
    }

    public function test_dashboard_action_accepts_the_completed_workbook(): void
    {
        Gate::before(fn () => true);
        $this->writeWorkbook([
            ['DASHBOARD', 'Phone', 1, 0, 100, 25, null, null, '128GB', 200, null, null, null, 1, 'Storage=128GB'],
        ]);
        $upload = UploadedFile::fake()->createWithContent('products.xlsx', file_get_contents($this->workbookPath));

        Livewire::test(ListProducts::class)
            ->callAction('import_products', ['file' => $upload])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('products', ['sku' => 'DASHBOARD']);
        $this->assertDatabaseHas('variants', ['name' => '128GB', 'stock' => 1]);
        $this->assertDatabaseCount('variant_features', 1);
    }

    public function test_exported_products_import_back_without_changes(): void
    {
        $product = $this->createPhone();
        // Values the sheet cannot express, or that look like formulas, must survive an untouched round trip.
        $product->update(['description' => '=not a formula', 'notes' => "Line 1\nLine 2"]);
        $product->features()->first()->values()->first()->update(['value' => '128=GB;odd']);
        Product::create(['sku' => '00123', 'name' => 'No variants', 'brand_id' => null, 'condition' => 0, 'minimum_buying_price' => 1.25, 'waste_price' => 1]);
        $before = $this->snapshot();

        $this->exportWorkbook(Product::pluck('id')->all());

        $this->assertSame(['products' => 0, 'variants' => 0, 'parts' => 0, 'products_updated' => 0, 'variants_updated' => 0, 'parts_updated' => 0], $this->import());
        $this->assertSame($before, $this->snapshot());
    }

    public function test_edited_export_updates_products_variants_and_attributes_in_place(): void
    {
        $product = $this->createPhone();
        $untouched = Product::create(['sku' => 'OTHER', 'name' => 'Other', 'brand_id' => 1, 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]);
        [$black, $blue] = $product->variants()->orderBy('id')->get()->all();

        $this->exportWorkbook([$product->id], function ($sheet) use ($product): void {
            $this->assertSame(3, $sheet->getHighestDataRow());
            foreach ([2, 3] as $row) {
                $sheet->setCellValue("A{$row}", 'PHONE-RENAMED');
                $sheet->setCellValue("E{$row}", 150.5);
            }
            $sheet->setCellValue('I2', 'Black 256');
            $sheet->setCellValue('J2', 300);
            $sheet->setCellValue('O2', 'Storage=256GB');
            $sheet->setCellValue('J3', null);
            // A new variant on the existing product.
            $sheet->fromArray(['PHONE-RENAMED', 'Phone', 1, 0, 150.5, 25, null, null, 'Red', 210, null, null, null, 4, 'Storage=128GB;Color=Red', $product->id], null, 'A4', true);
        });

        $this->assertSame(['products' => 0, 'variants' => 1, 'parts' => 0, 'products_updated' => 1, 'variants_updated' => 2, 'parts_updated' => 0], $this->import());
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'sku' => 'PHONE-RENAMED', 'minimum_buying_price' => 150.5]);
        $this->assertDatabaseHas('products', ['id' => $untouched->id, 'sku' => 'OTHER']);
        $this->assertDatabaseHas('variants', ['id' => $black->id, 'name' => 'Black 256', 'buying_price' => 300, 'stock' => 2]);
        $this->assertDatabaseHas('variants', ['id' => $blue->id, 'name' => 'Blue 128', 'buying_price' => null, 'stock' => 0]);
        $this->assertDatabaseHas('variants', ['product_id' => $product->id, 'name' => 'Red', 'stock' => 4]);
        $this->assertDatabaseCount('features', 2);
        $this->assertSame(['Storage=256GB'], $this->attributes($black->id));
        $this->assertSame(['Storage=128GB', 'Color=Blue'], $this->attributes($blue->id));
    }

    public function test_rows_left_out_of_an_edit_are_not_deleted(): void
    {
        $product = $this->createPhone();
        $this->exportWorkbook([$product->id], fn ($sheet) => $sheet->removeRow(3));

        $this->import();
        $this->assertDatabaseCount('variants', 2);
    }

    public function test_invalid_ids_and_conflicts_reject_an_edit(): void
    {
        $product = $this->createPhone();
        $other = Product::create(['sku' => 'OTHER', 'name' => 'Other', 'brand_id' => 1, 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]);
        $foreign = $other->variants()->create(['name' => 'Foreign', 'stock' => 1]);
        $before = $this->snapshot();

        $cases = [
            'does not exist' => fn ($sheet) => $sheet->setCellValue('P2', 9999),
            'does not belong' => fn ($sheet) => $sheet->setCellValue('Q2', $foreign->id),
            'used more than once' => fn ($sheet) => $sheet->setCellValue('Q3', $sheet->getCell('Q2')->getValue()),
            'duplicate variant name' => fn ($sheet) => $sheet->setCellValue('I2', 'Blue 128'),
            'SKU OTHER already exists' => fn ($sheet) => $sheet->setCellValue('A2', 'OTHER')->setCellValue('A3', 'OTHER'),
            'more than one SKU' => fn ($sheet) => $sheet->setCellValue('A3', 'PHONE-SPLIT'),
            'SKU PHONE already exists' => fn ($sheet) => $sheet->removeColumn('P', 2),
            'product fields do not match' => fn ($sheet) => $sheet->setCellValue('B3', 'Renamed on one row only'),
        ];
        foreach ($cases as $message => $edit) {
            $this->exportWorkbook([$product->id], $edit);
            $this->assertImportFails($message);
            $this->assertSame($before, $this->snapshot(), $message);
        }
    }

    public function test_existing_duplicate_variant_names_can_still_be_edited(): void
    {
        $product = $this->createPhone();
        $product->variants()->update(['name' => 'Same']);
        $this->exportWorkbook([$product->id], fn ($sheet) => $sheet->setCellValue('N2', 9));

        $this->assertSame(1, $this->import()['variants_updated']);
        $this->assertSame([9, 0], $product->variants()->orderBy('id')->pluck('stock')->all());
    }

    public function test_templates_without_id_columns_still_import(): void
    {
        $this->writeWorkbook([['OLD', 'Phone', 1, 0, 100, 25]], fn ($sheet) => $sheet->removeColumn('P', 2));

        $this->assertSame(1, $this->import()['products']);
    }

    public function test_import_enforces_create_and_update_permissions_separately(): void
    {
        $product = $this->createPhone();
        $this->exportWorkbook([$product->id], fn ($sheet) => $sheet->setCellValue('N2', 9));
        $this->assertImportFails('permission to edit', canUpdate: false);
        $this->assertSame(1, $this->import(canCreate: false)['variants_updated']);

        $this->exportWorkbook([$product->id], fn ($sheet) => $sheet->setCellValue('Q2', null)->setCellValue('I2', 'New'));
        $this->assertImportFails('permission to add', canCreate: false);
    }

    public function test_oversized_selection_is_not_exported(): void
    {
        $product = $this->createPhone();
        DB::table('variants')->insert(array_map(fn ($i) => ['product_id' => $product->id, 'name' => "V{$i}", 'stock' => 0], range(1, 1999)));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('2,001 rows');
        app(ProductSpreadsheetService::class)->downloadProducts([$product->id]);
    }

    public function test_bulk_action_downloads_only_the_selected_products(): void
    {
        Gate::before(fn () => true);
        $product = $this->createPhone();
        Product::create(['sku' => 'OTHER', 'name' => 'Other', 'brand_id' => 1, 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]);

        $component = Livewire::test(ListProducts::class)
            ->callTableBulkAction('export_products_for_edit', [$product])
            ->assertFileDownloaded('products-bulk-edit-'.now()->format('Y-m-d').'.xlsx');

        file_put_contents($this->workbookPath, base64_decode($component->effects['download']['content']));
        $spreadsheet = IOFactory::load($this->workbookPath);
        $sheet = $spreadsheet->getSheetByName('Products');
        $this->assertSame(['PHONE', 'PHONE'], array_column($sheet->rangeToArray('A2:A'.$sheet->getHighestDataRow()), 0));
        $spreadsheet->disconnectWorksheets();
    }

    public function test_bulk_action_is_hidden_without_update_permission(): void
    {
        Gate::before(fn ($user, $ability) => $ability !== 'update');
        Livewire::test(ListProducts::class)
            ->assertActionVisible('import_products')
            ->assertTableBulkActionHidden('export_products_for_edit');
    }

    public function test_new_product_is_imported_with_parts_and_can_be_quoted(): void
    {
        $this->writeWorkbook([['PHONE', 'Phone', 1, 0, 100, 25, null, null, '128GB', 1000]], fn ($sheet, $parts) => $parts->fromArray([
            ['PHONE', 'Functional', 0, 0],
            ['PHONE', 'Battery', 2, 90, 80, 50, 20],
            ['PHONE', 'Front camera', 13, 60.5],
        ], null, 'A2', true));

        $counts = $this->import();
        $this->assertSame([1, 1, 3, 0], [$counts['products'], $counts['variants'], $counts['parts'], $counts['parts_updated']]);
        $battery = Part::where('type', 2)->sole();
        $camera = Part::where('type', 13)->sole();
        $this->assertSame(['price1' => 80, 'price2' => 50, 'price3' => 20], $battery->info);

        $quote = app(PriceCalculationService::class)->calculate(Variant::sole()->id, [$battery->id => 86, $camera->id => 0]);
        $this->assertSame(889.5, $quote['finalPrice']);
    }

    public function test_exported_parts_round_trip_and_edit_in_place(): void
    {
        $product = $this->createPhone();
        $battery = $product->parts()->create(['name' => 'Battery', 'type' => 2, 'price' => 90, 'info' => ['price1' => '80.00', 'price2' => 50.5, 'note' => 'keep']]);
        $untyped = $product->parts()->create(['name' => 'Untyped', 'type' => null, 'price' => 5]);
        $removed = $product->parts()->create(['name' => 'Camera', 'type' => 12, 'price' => 60]);
        $before = $this->snapshot();
        $this->exportWorkbook([$product->id]);
        $this->assertSame(0, $this->import()['parts_updated']);
        $this->assertSame($before, $this->snapshot());

        // Exported order: untyped, battery, camera. Renaming the product leaves the old SKU on the Parts sheet.
        $this->exportWorkbook([$product->id], function ($sheet, $parts): void {
            $sheet->setCellValue('A2', 'RENAMED')->setCellValue('A3', 'RENAMED');
            $parts->setCellValue('D3', 95)->setCellValue('E3', 85)->setCellValue('F3', null);
            $parts->fromArray(['RENAMED', 'Front camera', 13, 70], null, 'A4', true);
            $parts->setCellValue('H4', null);
        });
        $counts = $this->import();
        $this->assertSame([1, 1], [$counts['parts'], $counts['parts_updated']]);
        $this->assertSame(['price1' => 85, 'note' => 'keep'], $battery->fresh()->info);
        $this->assertSame(95.0, $battery->fresh()->price);
        $this->assertSame(60.0, $removed->fresh()->price);
        $this->assertNull($untyped->fresh()->type);
        $this->assertDatabaseHas('parts', ['product_id' => $product->id, 'name' => 'Front camera', 'type' => 13]);
    }

    public function test_metadata_saved_as_text_by_the_dashboard_is_exported_and_repaired(): void
    {
        $product = $this->createPhone();
        $part = $product->parts()->create(['name' => 'Battery', 'type' => 2, 'price' => 90, 'info' => '{"price1": 80}']);
        $this->assertIsString($part->fresh()->info);

        $this->exportWorkbook([$product->id], fn ($sheet, $parts) => $this->assertEquals(80, $parts->getCell('E2')->getValue()));
        $this->import();
        $this->assertSame(['price1' => 80], $part->fresh()->info);
    }

    public function test_invalid_parts_reject_the_whole_file(): void
    {
        $product = $this->createPhone();
        $product->parts()->create(['name' => 'Battery', 'type' => 2, 'price' => 90]);
        $product->parts()->create(['name' => 'Camera', 'type' => 12, 'price' => 60]);
        $other = Product::create(['sku' => 'OTHER', 'name' => 'Other', 'brand_id' => 1, 'condition' => 0, 'minimum_buying_price' => 1, 'waste_price' => 1]);
        $foreign = $other->parts()->create(['name' => 'Foreign', 'type' => 3, 'price' => 1]);
        $before = $this->snapshot();

        $cases = [
            'Parts row 2: SKU OTHER is not on the Products sheet' => fn ($sheet, $parts) => $parts->setCellValue('A2', 'OTHER'),
            'does not belong to SKU PHONE' => fn ($sheet, $parts) => $parts->setCellValue('H2', $foreign->id),
            'is used more than once' => fn ($sheet, $parts) => $parts->setCellValue('H3', $parts->getCell('H2')->getValue()),
            'already has a part with this name and type' => fn ($sheet, $parts) => $parts->fromArray(['PHONE', 'battery', 2, 90], null, 'A4', true),
            'Parts row 2: The part type' => fn ($sheet, $parts) => $parts->setCellValue('C2', 35),
            'Parts row 3: The price field is required' => fn ($sheet, $parts) => $parts->setCellValue('D3', null),
            'Parts row 2: formulas' => fn ($sheet, $parts) => $parts->setCellValue('D2', '=1+1'),
            'Parts sheet headers' => fn ($sheet, $parts) => $parts->setCellValue('B1', 'name'),
        ];
        foreach ($cases as $message => $edit) {
            $this->exportWorkbook([$product->id], $edit);
            $this->assertImportFails($message);
            $this->assertSame($before, $this->snapshot(), $message);
        }
    }

    public function test_parts_permissions_and_files_without_a_parts_sheet(): void
    {
        $product = $this->createPhone();
        $product->parts()->create(['name' => 'Battery', 'type' => 2, 'price' => 90]);

        $this->exportWorkbook([$product->id], fn ($sheet, $parts) => $parts->setCellValue('D2', 95));
        $this->assertImportFails('permission to edit parts', canUpdateParts: false);
        $this->exportWorkbook([$product->id], fn ($sheet, $parts) => $parts->setCellValue('B2', 'New')->setCellValue('H2', null));
        $this->assertImportFails('permission to add parts', canCreateParts: false);

        $this->saveWorkbook(app(ProductSpreadsheetService::class)->downloadProducts([$product->id], false), fn ($sheet, $parts) => $this->assertSame(1, $parts->getHighestDataRow()));
        $this->import(canCreateParts: false, canUpdateParts: false);

        $this->exportWorkbook([$product->id], fn ($sheet, $parts) => $sheet->getParent()->removeSheetByIndex($sheet->getParent()->getIndex($parts)));
        $this->import();
        $this->assertDatabaseCount('parts', 1);
    }

    private function createPhone(): Product
    {
        $this->writeWorkbook([
            ['PHONE', 'Phone', 1, 0, 100, 25, null, null, 'Black 128', 199.99, null, null, null, 2, 'Storage=128GB;Color=Black'],
            ['PHONE', 'Phone', 1, 0, 100, 25, null, null, 'Blue 128', 220, null, null, null, 0, 'Storage=128GB;Color=Blue'],
        ]);
        $this->import();

        return Product::where('sku', 'PHONE')->sole();
    }

    private function import(bool ...$permissions): array
    {
        return app(ProductSpreadsheetService::class)->import($this->workbookPath, ...$permissions);
    }

    private function assertImportFails(string $message, bool ...$permissions): void
    {
        try {
            $this->import(...$permissions);
        } catch (ValidationException $exception) {
            $this->assertStringContainsString($message, implode(' ', $exception->errors()['file']));

            return;
        }
        $this->fail("Import was accepted, expected: {$message}");
    }

    private function snapshot(): string
    {
        return json_encode(array_map(
            fn ($table) => DB::table($table)->orderBy('id')->get(),
            ['products', 'variants', 'features', 'feature_values', 'variant_features', 'parts']
        ));
    }

    private function attributes(int $variantId): array
    {
        return VariantFeature::with(['feature', 'featureValue'])->where('variant_id', $variantId)->orderBy('id')->get()
            ->map(fn ($item) => $item->feature->name.'='.$item->featureValue->value)->all();
    }

    private function exportWorkbook(array $productIds, ?\Closure $edit = null): void
    {
        $this->saveWorkbook(app(ProductSpreadsheetService::class)->downloadProducts($productIds), $edit);
    }

    private function writeWorkbook(array $rows, ?\Closure $edit = null): void
    {
        $this->saveWorkbook(app(ProductSpreadsheetService::class)->downloadTemplate(), function ($sheet) use ($rows, $edit): void {
            $sheet->fromArray($rows, null, 'A2', true);
            $edit && $edit($sheet, $sheet->getParent()->getSheetByName('Parts'));
        });
    }

    private function saveWorkbook(StreamedResponse $response, ?\Closure $edit): void
    {
        ob_start();
        $response->sendContent();
        file_put_contents($this->workbookPath, ob_get_clean());
        if (! $edit) {
            return;
        }
        $spreadsheet = IOFactory::load($this->workbookPath);
        $edit($spreadsheet->getSheetByName('Products'), $spreadsheet->getSheetByName('Parts'));
        (new Xlsx($spreadsheet))->save($this->workbookPath);
        $spreadsheet->disconnectWorksheets();
    }
}
