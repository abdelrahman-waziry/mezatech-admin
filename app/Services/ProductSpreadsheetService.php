<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ProductSpreadsheetService
{
    private const HEADERS = [
        'sku', 'product_name', 'brand_id', 'condition', 'minimum_buying_price', 'waste_price',
        'description', 'notes', 'variant_name', 'buying_price', 'price_before_discount',
        'discount', 'price_after_discount', 'stock', 'variant_attributes',
    ];

    private const PRODUCT_FIELDS = [
        'product_name', 'brand_id', 'condition', 'minimum_buying_price', 'waste_price', 'description', 'notes',
    ];

    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet()->setTitle('Products');
            $sheet->fromArray(self::HEADERS, null, 'A1');
            $sheet->freezePane('A2');
            $sheet->getStyle('A1:O1')->getFont()->setBold(true);
            foreach (range('A', 'O') as $column) {
                $sheet->getColumnDimension($column)->setWidth(22);
            }
            $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');

            $instructions = $spreadsheet->createSheet()->setTitle('Instructions');
            $lines = [
                'Enter data on the Products sheet, one row per variant. Do not change the headers.',
                'Repeat all product fields exactly for each row with the same SKU. A product without variants needs one row with the variant fields empty.',
                'brand_id must be an existing ID from the Brands sheet. SKU must be new and unique.',
                'condition: 0 = Brand New, 1 = Like New, 2 = Good, 3 = Fair.',
                'Product name, SKU, brand_id, condition, minimum_buying_price and waste_price are required.',
                'Prices must be non-negative with at most two decimal places. Stock must be a non-negative integer.',
                'variant_attributes is optional: use Feature=Value pairs separated by semicolons, e.g. Storage=128GB;Color=Black.',
                'Do not use = or ; inside feature names or values. Variant names must be unique within a product.',
                'Maximum 2,000 data rows. The entire file is rejected if any row is invalid.',
            ];
            foreach ($lines as $index => $line) {
                $instructions->setCellValueExplicit('A'.($index + 1), $line, DataType::TYPE_STRING);
            }
            $instructions->getColumnDimension('A')->setWidth(120);

            $brands = $spreadsheet->createSheet()->setTitle('Brands');
            $brands->fromArray(['brand_id', 'name'], null, 'A1');
            foreach (Brand::query()->orderBy('name')->get(['id', 'name']) as $index => $brand) {
                $brands->setCellValue('A'.($index + 2), $brand->id);
                $brands->setCellValueExplicit('B'.($index + 2), $brand->name, DataType::TYPE_STRING);
            }
            $brands->getColumnDimension('A')->setWidth(15);
            $brands->getColumnDimension('B')->setWidth(35);
            $spreadsheet->setActiveSheetIndex(0);
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'products-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** @return array{products: int, variants: int} */
    public function import(string $path): array
    {
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly('Products');
            $spreadsheet = $reader->load($path);
        } catch (ReaderException $exception) {
            throw ValidationException::withMessages(['file' => 'The file is not a valid Excel workbook with a Products sheet.']);
        }

        try {
            $sheet = $spreadsheet->getSheetByName('Products');
            if (! $sheet || $sheet->getHighestDataRow() > 2001 || $sheet->getHighestDataColumn() !== 'O') {
                throw ValidationException::withMessages(['file' => 'The Products sheet must contain the template columns and no more than 2,000 data rows.']);
            }

            $rows = $sheet->rangeToArray('A1:O'.$sheet->getHighestDataRow(), null, false, false, false);
            if (($rows[0] ?? []) !== self::HEADERS) {
                throw ValidationException::withMessages(['file' => 'The Products sheet headers do not match the template.']);
            }

            $products = [];
            $errors = [];
            foreach (array_slice($rows, 1) as $index => $cells) {
                $rowNumber = $index + 2;
                if (collect($cells)->every(fn ($cell) => $cell === null || trim((string) $cell) === '')) {
                    continue;
                }
                $row = array_combine(self::HEADERS, array_map(
                    fn ($cell) => is_string($cell) ? (trim($cell) === '' ? null : trim($cell)) : $cell,
                    $cells
                ));
                foreach ($row as $value) {
                    if (is_string($value) && str_starts_with($value, '=')) {
                        $errors[] = "Row {$rowNumber}: formulas are not allowed.";
                        continue 2;
                    }
                }

                $price = 'nullable|numeric|min:0|max:9999999999.99|decimal:0,2';
                $validator = Validator::make($row, [
                    'sku' => 'required|string|max:100',
                    'product_name' => 'required|string|max:255',
                    'brand_id' => 'required|integer|exists:brands,id',
                    'condition' => 'required|integer|between:0,3',
                    'minimum_buying_price' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
                    'waste_price' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
                    'description' => 'nullable|string',
                    'notes' => 'nullable|string',
                    'variant_name' => 'nullable|string|max:255',
                    'buying_price' => $price,
                    'price_before_discount' => $price,
                    'discount' => $price,
                    'price_after_discount' => $price,
                    'stock' => 'nullable|integer|min:0|max:4294967295',
                    'variant_attributes' => 'nullable|string|max:5000',
                ]);
                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $message) {
                        $errors[] = "Row {$rowNumber}: {$message}";
                    }
                    continue;
                }
                $attributes = [];
                if (filled($row['variant_attributes'])) {
                    foreach (explode(';', $row['variant_attributes']) as $pair) {
                        $parts = explode('=', $pair);
                        if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '' || mb_strlen(trim($parts[0])) > 255 || mb_strlen(trim($parts[1])) > 255 || isset($attributes[trim($parts[0])])) {
                            $errors[] = "Row {$rowNumber}: variant_attributes must contain unique Feature=Value pairs separated by semicolons.";
                            continue 2;
                        }
                        $attributes[trim($parts[0])] = trim($parts[1]);
                    }
                }
                if (! filled($row['variant_name']) && collect(['buying_price', 'price_before_discount', 'discount', 'price_after_discount', 'stock', 'variant_attributes'])->contains(fn ($field) => filled($row[$field]))) {
                    $errors[] = "Row {$rowNumber}: variant_name is required when variant fields are supplied.";
                    continue;
                }
                $sku = $row['sku'];
                $productData = array_intersect_key($row, array_flip(self::PRODUCT_FIELDS));
                if (isset($products[$sku]) && $products[$sku]['data'] != $productData) {
                    $errors[] = "Row {$rowNumber}: product fields do not match the other rows for SKU {$sku}.";
                    continue;
                }
                $products[$sku] ??= ['data' => $productData, 'variants' => [], 'row' => $rowNumber, 'without_variant' => false];
                if (! filled($row['variant_name'])) {
                    if ($products[$sku]['without_variant']) {
                        $errors[] = "Row {$rowNumber}: duplicate product-only row for SKU {$sku}.";
                    }
                    $products[$sku]['without_variant'] = true;
                } elseif (isset($products[$sku]['variants'][$row['variant_name']])) {
                    $errors[] = "Row {$rowNumber}: duplicate variant name for SKU {$sku}.";
                } else {
                    $products[$sku]['variants'][$row['variant_name']] = ['row' => $row, 'attributes' => $attributes];
                }
            }
            if (! count($products) && ! count($errors)) {
                $errors[] = 'The Products sheet contains no data rows.';
            }
            foreach ($products as $sku => $product) {
                if ($product['without_variant'] && count($product['variants'])) {
                    $errors[] = "Row {$product['row']}: SKU {$sku} has both a product-only row and variant rows.";
                }
            }
            foreach (Product::query()->whereIn('sku', array_keys($products))->pluck('sku') as $sku) {
                $errors[] = "SKU {$sku} already exists.";
            }
            if ($errors) {
                throw ValidationException::withMessages(['file' => $errors]);
            }

            return DB::transaction(function () use ($products): array {
                $variantCount = 0;
                foreach ($products as $sku => $entry) {
                    $data = $entry['data'];
                    $product = Product::create([
                        'sku' => $sku, 'name' => $data['product_name'], 'brand_id' => $data['brand_id'],
                        'condition' => $data['condition'], 'minimum_buying_price' => $data['minimum_buying_price'],
                        'waste_price' => $data['waste_price'], 'description' => $data['description'], 'notes' => $data['notes'],
                    ]);
                    $features = [];
                    $values = [];
                    foreach ($entry['variants'] as $variantData) {
                        $row = $variantData['row'];
                        $variant = $product->variants()->create([
                            'name' => $row['variant_name'], 'buying_price' => $row['buying_price'],
                            'price_before_discount' => $row['price_before_discount'], 'discount' => $row['discount'],
                            'price_after_discount' => $row['price_after_discount'], 'stock' => $row['stock'] ?? 0,
                        ]);
                        $variantCount++;
                        foreach ($variantData['attributes'] as $name => $value) {
                            $features[$name] ??= $product->features()->create(['name' => $name]);
                            $values[$name][$value] ??= $features[$name]->values()->create(['value' => $value]);
                            $variant->variantFeatures()->create([
                                'feature_id' => $features[$name]->id,
                                'feature_value_id' => $values[$name][$value]->id,
                            ]);
                        }
                    }
                }

                return ['products' => count($products), 'variants' => $variantCount];
            });
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}
