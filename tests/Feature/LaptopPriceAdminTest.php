<?php

namespace Tests\Feature;

use App\Filament\Actions\DeleteCatalogueRecord;
use App\Filament\Resources\LaptopModels\Pages\ManageLaptopModels;
use App\Filament\Resources\LaptopPriceRules\Pages\ManageLaptopPriceRules;
use App\Models\Brand;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use App\Models\User;
use App\Services\Laptop\LaptopPriceWorkbook;
use Database\Seeders\LaptopModelSeeder;
use Database\Seeders\LaptopPricingSeeder;
use Database\Seeders\ShieldSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LaptopPriceAdminTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    private Brand $dell;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = tempnam(sys_get_temp_dir(), 'laptop-test-');
        foreach (['LaptopModel', 'LaptopPriceRule'] as $model) {
            foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete'] as $ability) {
                Permission::create(['name' => "{$ability}:{$model}", 'guard_name' => 'web']);
            }
        }
        $this->seed([ShieldSeeder::class, LaptopPricingSeeder::class]);
        $this->dell = Brand::firstWhere('name', 'Dell');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create()->assignRole('editor'));
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        parent::tearDown();
    }

    public function test_an_editor_adds_a_model_and_a_brand_price(): void
    {
        Livewire::test(ManageLaptopModels::class)
            ->callAction('create', ['brand_id' => $this->dell->id, 'name' => 'Latitude 7420', 'base_value' => 6000])
            ->assertHasNoFormErrors()
            ->callAction('create', ['brand_id' => $this->dell->id, 'name' => 'Latitude 7420'])
            ->assertHasFormErrors(['name' => 'unique']);
        $this->assertDatabaseHas('laptop_models', ['name' => 'Latitude 7420', 'base_value' => 6000, 'is_active' => true]);

        $price = ['component' => 'ram', 'key' => '16gb', 'label' => '16 GB', 'amount' => 700];
        Livewire::test(ManageLaptopPriceRules::class)
            ->callAction('create', $price)
            ->assertHasFormErrors(['key' => 'unique'])
            ->setActionData(['brand_id' => $this->dell->id])
            ->callMountedAction()
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('laptop_price_rules', ['key' => '16gb', 'brand_id' => $this->dell->id, 'amount' => 700]);
    }

    public function test_a_deduction_without_its_minus_sign_is_refused(): void
    {
        $dents = LaptopPriceRule::firstWhere('key', 'dents');

        Livewire::test(ManageLaptopPriceRules::class)
            ->callAction(TestAction::make('edit')->table($dents), ['amount' => 700])
            ->assertHasFormErrors(['amount'])
            ->setActionData(['amount' => -700])
            ->callMountedAction()
            ->assertHasNoFormErrors();
        $this->assertEquals(-700, $dents->refresh()->amount);
        $this->assertSame('dents', $dents->key);
    }

    public function test_the_starter_list_has_blank_prices_and_never_changes_existing_models(): void
    {
        LaptopModel::create(['brand_id' => $this->dell->id, 'name' => 'Latitude 7420', 'base_value' => 6000, 'is_active' => false]);

        $this->seed(LaptopModelSeeder::class);
        $this->seed(LaptopModelSeeder::class);

        $this->assertDatabaseCount('laptop_models', 40);
        $this->assertDatabaseHas('laptop_models', ['name' => 'Latitude 7420', 'base_value' => 6000, 'is_active' => false]);
        $this->assertSame(39, LaptopModel::whereNull('base_value')->whereNull('not_working_price')->count());
    }

    public function test_missing_prices_have_their_own_tab(): void
    {
        $missing = LaptopPriceRule::firstWhere('key', '8gb');
        $set = LaptopPriceRule::firstWhere('key', 'integrated');
        $review = LaptopPriceRule::firstWhere('key', 'cracked');

        Livewire::test(ManageLaptopPriceRules::class)
            ->set('activeTab', 'missing')
            ->filterTable('component', 'ram')
            ->assertCanSeeTableRecords([$missing])
            ->removeTableFilters()
            ->assertCanNotSeeTableRecords([$set, $review]);
    }

    public function test_a_viewer_reads_but_cannot_change_anything(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('viewer'));

        Livewire::test(ManageLaptopPriceRules::class)
            ->assertSuccessful()
            ->assertActionVisible('download_laptop_prices')
            ->assertActionHidden('import_laptop_prices')
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table(LaptopPriceRule::first()));

        $this->actingAs(User::factory()->create());
        Livewire::test(ManageLaptopPriceRules::class)->assertForbidden();
        Livewire::test(ManageLaptopModels::class)->assertForbidden();
    }

    public function test_the_downloaded_file_changes_nothing_when_uploaded_as_it_is(): void
    {
        LaptopModel::create(['brand_id' => $this->dell->id, 'name' => '7420', 'base_value' => 6000.5]);
        LaptopPriceRule::firstWhere('key', 'dents')->update(['amount' => -700.25]);
        $this->workbook();

        $this->assertSame(['created' => 0, 'updated' => 0], app(LaptopPriceWorkbook::class)->import($this->path));
    }

    public function test_a_completed_file_is_imported_from_the_screen(): void
    {
        $this->workbook(function (Spreadsheet $file): void {
            $file->getSheetByName('Models')->fromArray([['dell', 7420, 6000, null, 'yes'], ['HP', 'EliteBook 840', null, 800]], null, 'A2');
            $prices = $file->getSheetByName('Prices');
            $prices->setCellValue('F'.$this->row($prices, 'dents'), -700);
            $prices->setCellValue('J'.$this->row($prices, 'dents'), 'انبعاج');
            $prices->fromArray([['gpu', 'Dedicated NVIDIA', 'nvidia_rtx_3050_4gb', 'NVIDIA RTX 3050, 4 GB', null, 2500]], null, 'A'.($prices->getHighestDataRow() + 1));
        });

        Livewire::test(ManageLaptopPriceRules::class)
            ->callAction('import_laptop_prices', ['file' => UploadedFile::fake()->createWithContent('prices.xlsx', file_get_contents($this->path))])
            ->assertNotified('Laptop prices imported');

        $this->assertDatabaseHas('laptop_models', ['brand_id' => $this->dell->id, 'name' => '7420', 'base_value' => 6000]);
        $this->assertDatabaseHas('laptop_models', ['name' => 'EliteBook 840', 'base_value' => null, 'not_working_price' => 800, 'is_active' => true]);
        $this->assertDatabaseHas('laptop_price_rules', ['key' => 'dents', 'amount' => -700, 'repair_key' => 'housing', 'label_ar' => 'انبعاج']);
        $this->assertDatabaseHas('laptop_price_rules', ['key' => 'nvidia_rtx_3050_4gb', 'amount' => 2500, 'brand_id' => null]);
    }

    public function test_one_bad_row_refuses_the_whole_file(): void
    {
        $this->workbook(function (Spreadsheet $file): void {
            $file->getSheetByName('Models')->fromArray([
                ['Dell', 'Good', 6000], ['Nobody', 'Unknown brand', 1], ['Dell', 'good', 5], ['Dell', 'Formula', '=1+1'], ['Dell', 'Negative', -5],
            ], null, 'A2');
            $prices = $file->getSheetByName('Prices');
            $prices->setCellValue('F'.$this->row($prices, 'dents'), 700);
            $prices->setCellValue('A'.$this->row($prices, 'touchpad'), 'mouse');
        });

        try {
            app(LaptopPriceWorkbook::class)->import($this->path);
            $this->fail('The file was accepted.');
        } catch (ValidationException $exception) {
            $errors = implode(' ', $exception->errors()['file']);
            foreach (['"Nobody" does not exist', 'Models row 4: repeats row 2', 'Models row 5: formulas', 'Models row 6', 'zero or negative', 'component'] as $expected) {
                $this->assertStringContainsString($expected, $errors);
            }
        }
        $this->assertDatabaseCount('laptop_models', 0);
    }

    public function test_an_import_respects_what_the_person_may_do(): void
    {
        $this->workbook(function (Spreadsheet $file): void {
            $file->getSheetByName('Models')->fromArray([['Dell', 'New', 6000]], null, 'A2');
            $prices = $file->getSheetByName('Prices');
            $prices->setCellValue('F'.$this->row($prices, 'dents'), -700);
        });

        foreach ([[false, true, 'permission to add'], [true, false, 'permission to edit']] as [$create, $update, $message]) {
            try {
                app(LaptopPriceWorkbook::class)->import($this->path, $create, $update);
                $this->fail('The file was accepted.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString($message, implode(' ', $exception->errors()['file']));
            }
        }
        $this->assertDatabaseCount('laptop_models', 0);
    }

    public function test_a_brand_with_laptop_prices_is_kept(): void
    {
        $this->assertStringContainsString('laptop price', DeleteCatalogueRecord::blockedReason($this->dell));
        LaptopModel::create(['brand_id' => $this->dell->id, 'name' => 'Latitude']);
        $this->assertStringContainsString('laptop model', DeleteCatalogueRecord::blockedReason($this->dell));
    }

    private function workbook(?\Closure $edit = null): void
    {
        ob_start();
        app(LaptopPriceWorkbook::class)->download()->sendContent();
        file_put_contents($this->path, ob_get_clean());
        if ($edit !== null) {
            $file = IOFactory::createReader('Xlsx')->load($this->path);
            $edit($file);
            $writer = new Xlsx($file);
            $writer->setPreCalculateFormulas(false);
            $writer->save($this->path);
        }
    }

    private function row($sheet, string $key): int
    {
        foreach ($sheet->toArray(null, false, false) as $index => $row) {
            if ($row[2] === $key) {
                return $index + 1;
            }
        }
        $this->fail("{$key} is not in the file.");
    }
}
