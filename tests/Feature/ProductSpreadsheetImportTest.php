<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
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

        $this->assertSame(['products' => 2, 'variants' => 2], app(ProductSpreadsheetService::class)->import($this->workbookPath));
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

    private function writeWorkbook(array $rows): void
    {
        ob_start();
        app(ProductSpreadsheetService::class)->downloadTemplate()->sendContent();
        file_put_contents($this->workbookPath, ob_get_clean());
        $spreadsheet = IOFactory::load($this->workbookPath);
        $spreadsheet->getSheetByName('Products')->fromArray($rows, null, 'A2');
        (new Xlsx($spreadsheet))->save($this->workbookPath);
        $spreadsheet->disconnectWorksheets();
    }
}
