<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Feature;
use App\Models\Product;
use App\Models\Variant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductSpreadsheetService
{
    private const HEADERS = [
        'sku', 'product_name', 'brand_id', 'condition', 'minimum_buying_price', 'waste_price',
        'description', 'notes', 'variant_name', 'buying_price', 'price_before_discount',
        'discount', 'price_after_discount', 'stock', 'variant_attributes',
    ];

    /** Appended after HEADERS so that templates downloaded before these columns existed still import. */
    private const ID_HEADERS = ['product_id', 'variant_id'];

    private const TEXT_FIELDS = ['sku', 'product_name', 'description', 'notes', 'variant_name', 'variant_attributes'];

    private const MAX_ROWS = 2000;

    private const MAX_CELL_LENGTH = 32767;

    private const PRODUCT_FIELDS = [
        'product_name', 'brand_id', 'condition', 'minimum_buying_price', 'waste_price', 'description', 'notes',
    ];

    public function __construct(private readonly ProductPartsSheet $partsSheet) {}

    public function downloadTemplate(): StreamedResponse
    {
        return $this->downloadWorkbook([], [], 'products-import-template.xlsx');
    }

    /**
     * Download the import template pre-filled with the given products, one row per variant and per part.
     *
     * @param  array<int, int|string>  $productIds
     */
    public function downloadProducts(array $productIds, bool $withParts = true): StreamedResponse
    {
        $this->raiseLimits();
        $rows = [];
        $products = $this->loadProducts($productIds)->sortBy('name');
        foreach ($products as $product) {
            $productRow = [
                'sku' => $product->sku, 'product_name' => $product->name, 'brand_id' => $product->brand_id,
                'condition' => $product->condition, 'minimum_buying_price' => $product->minimum_buying_price,
                'waste_price' => $product->waste_price, 'description' => $product->description,
                'notes' => $product->notes, 'product_id' => $product->id,
            ];
            if ($product->variants->isEmpty()) {
                $rows[] = $productRow;
            }
            foreach ($product->variants->sortBy('id') as $variant) {
                $rows[] = $productRow + [
                    'variant_name' => $variant->name, 'buying_price' => $variant->buying_price,
                    'price_before_discount' => $variant->price_before_discount, 'discount' => $variant->discount,
                    'price_after_discount' => $variant->price_after_discount, 'stock' => $variant->stock,
                    'variant_attributes' => $this->formatAttributes($variant), 'variant_id' => $variant->id,
                ];
            }
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['products' => 'The selection needs '.number_format(count($rows)).' rows, but a file is limited to '.number_format(self::MAX_ROWS).'. Select fewer products.']);
        }
        foreach ($rows as $row) {
            foreach (self::TEXT_FIELDS as $field) {
                if (mb_strlen((string) ($row[$field] ?? '')) > self::MAX_CELL_LENGTH) {
                    throw ValidationException::withMessages(['products' => "The {$field} of SKU {$row['sku']} is too long for an Excel cell. Leave this product out of the selection."]);
                }
            }
        }

        return $this->downloadWorkbook($rows, $withParts ? $this->partsSheet->rows($products) : [], 'products-bulk-edit-'.now()->format('Y-m-d').'.xlsx');
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $partRows
     */
    private function downloadWorkbook(array $rows, array $partRows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows, $partRows): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet()->setTitle('Products');
            $headers = [...self::HEADERS, ...self::ID_HEADERS];
            $sheet->fromArray($headers, null, 'A1');
            $sheet->freezePane('A2');
            $sheet->getStyle('A1:Q1')->getFont()->setBold(true);
            $sheet->getStyle('P:Q')->getFont()->getColor()->setRGB('808080');
            foreach (range('A', 'Q') as $column) {
                $sheet->getColumnDimension($column)->setWidth(22);
            }
            $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
            foreach ($rows as $index => $row) {
                foreach ($headers as $column => $header) {
                    if (($row[$header] ?? null) !== null) {
                        $sheet->setCellValueExplicit(
                            [$column + 1, $index + 2],
                            $row[$header],
                            in_array($header, self::TEXT_FIELDS, true) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC
                        );
                    }
                }
            }

            $this->partsSheet->write($spreadsheet, $partRows);

            $instructions = $spreadsheet->createSheet()->setTitle('Instructions');
            $lines = [
                'Enter data on the Products sheet, one row per variant. Do not change the headers.',
                'Repeat all product fields exactly for each row with the same SKU. A product without variants needs one row with the variant fields empty.',
                'To add products, leave product_id and variant_id empty. The SKU must be new and unique.',
                'To edit existing products, select them in the Products list and use "Export for bulk edit". Do not change product_id or variant_id: they identify what is updated.',
                'To add a variant to an existing product, add a row with the same product_id and product fields and an empty variant_id.',
                'When editing, an emptied optional cell clears that value (stock becomes 0). Products, variants and parts whose rows are removed from the file are left unchanged; none of them is deleted.',
                'Values in the file replace the current values, so export a fresh file before editing.',
                'brand_id must be an existing ID from the Brands sheet.',
                'condition: 0 = Brand New, 1 = Like New, 2 = Good, 3 = Fair.',
                'Product name, SKU, brand_id, condition, minimum_buying_price and waste_price are required.',
                'Prices must be non-negative with at most two decimal places. Stock must be a non-negative integer.',
                'variant_attributes holds the variant features and is optional: use Feature=Value pairs separated by semicolons, e.g. Storage=128GB;Color=Black.',
                'Do not use = or ; inside feature names or values. Variant names must be unique within a product.',
                'Parts sheet: one row per part. The sku must also be on the Products sheet. part_name, part_type and price are required; part_type is an ID from the Part types sheet.',
                'Trade-in prices are deducted per part, so a product without parts cannot be quoted.',
                'price1, price2 and price3 are the deductions that battery (2), back frame (4), screen (3) and frame (29-32) parts use by condition. Battery: price1 below 85%, price2 85-89%, price3 90-97%. Back frame: price1 when broken, price2 in any other condition. Screen and other frames: price1 when broken, price2 when visibly worn.',
                'To add a part leave part_id empty. To edit exported parts do not change part_id.',
                'Maximum 2,000 rows on the Products sheet and 5,000 on the Parts sheet. The entire file is rejected if any row is invalid.',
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
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Rows with a product_id / variant_id update that record; rows without one create it.
     *
     * @return array{products: int, variants: int, parts: int, products_updated: int, variants_updated: int, parts_updated: int}
     */
    public function import(
        string $path,
        bool $canCreate = true,
        bool $canUpdate = true,
        bool $canCreateParts = true,
        bool $canUpdateParts = true,
    ): array {
        $this->raiseLimits();
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly(['Products', ProductPartsSheet::TITLE]);
            $spreadsheet = $reader->load($path);
        } catch (ReaderException $exception) {
            throw ValidationException::withMessages(['file' => 'The file is not a valid Excel workbook with a Products sheet.']);
        }

        try {
            $sheet = $spreadsheet->getSheetByName('Products');
            if (! $sheet || $sheet->getHighestDataRow() > self::MAX_ROWS + 1 || ! in_array($sheet->getHighestDataColumn(), ['O', 'Q'], true)) {
                throw ValidationException::withMessages(['file' => 'The Products sheet must contain the template columns and no more than 2,000 data rows.']);
            }

            $lastColumn = $sheet->getHighestDataColumn();
            $headers = $lastColumn === 'Q' ? [...self::HEADERS, ...self::ID_HEADERS] : self::HEADERS;
            $rows = $sheet->rangeToArray("A1:{$lastColumn}".$sheet->getHighestDataRow(), null, false, false, false);
            if (($rows[0] ?? []) !== $headers) {
                throw ValidationException::withMessages(['file' => 'The Products sheet headers do not match the template.']);
            }

            $existing = $this->loadProducts(array_column(array_slice($rows, 1), count(self::HEADERS)))->keyBy('id');
            $products = [];
            $errors = [];
            foreach (array_slice($rows, 1) as $index => $cells) {
                $rowNumber = $index + 2;
                if (collect($cells)->every(fn ($cell) => $cell === null || trim((string) $cell) === '')) {
                    continue;
                }
                $row = array_combine($headers, array_map(
                    fn ($cell) => is_string($cell) ? (trim($cell) === '' ? null : trim($cell)) : $cell,
                    $cells
                )) + ['product_id' => null, 'variant_id' => null];
                foreach (array_keys($headers) as $column) {
                    if ($sheet->getCell([$column + 1, $rowNumber])->getDataType() === DataType::TYPE_FORMULA) {
                        $errors[] = "Row {$rowNumber}: formulas are not allowed.";
                        continue 2;
                    }
                }

                $current = is_numeric($row['product_id']) ? $existing->get((int) $row['product_id']) : null;
                $currentVariant = is_numeric($row['variant_id']) ? $current?->variants->firstWhere('id', (int) $row['variant_id']) : null;
                // Attributes left as exported are not parsed, so values the sheet cannot express are never lost.
                $attributesUnchanged = $currentVariant && trim((string) $this->formatAttributes($currentVariant)) === (string) $row['variant_attributes'];

                $price = 'nullable|numeric|min:0|max:9999999999.99|decimal:0,2';
                $validator = Validator::make($row, [
                    'sku' => 'required|string|max:100',
                    'product_name' => 'required|string|max:255',
                    // Deleting a brand leaves its products without one; those stay editable.
                    'brand_id' => ($current && $current->brand_id === null ? 'nullable' : 'required').'|integer|exists:brands,id',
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
                    'variant_attributes' => $attributesUnchanged ? 'nullable' : 'nullable|string|max:5000',
                    'product_id' => 'nullable|integer|min:1',
                    'variant_id' => 'nullable|integer|min:1',
                ]);
                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $message) {
                        $errors[] = "Row {$rowNumber}: {$message}";
                    }
                    continue;
                }
                if ($row['product_id'] !== null && ! $current) {
                    $errors[] = "Row {$rowNumber}: product_id {$row['product_id']} does not exist.";
                    continue;
                }
                if ($row['variant_id'] !== null && ! $currentVariant) {
                    $errors[] = "Row {$rowNumber}: variant_id {$row['variant_id']} does not belong to the product in product_id.";
                    continue;
                }
                $attributes = [];
                if (! $attributesUnchanged && filled($row['variant_attributes'])) {
                    foreach (explode(';', $row['variant_attributes']) as $pair) {
                        $parts = explode('=', $pair);
                        if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '' || mb_strlen(trim($parts[0])) > 255 || mb_strlen(trim($parts[1])) > 255 || isset($attributes[trim($parts[0])])) {
                            $errors[] = "Row {$rowNumber}: variant_attributes must contain unique Feature=Value pairs separated by semicolons.";
                            continue 2;
                        }
                        $attributes[trim($parts[0])] = trim($parts[1]);
                    }
                }
                if (! filled($row['variant_name']) && collect(['buying_price', 'price_before_discount', 'discount', 'price_after_discount', 'stock', 'variant_attributes', 'variant_id'])->contains(fn ($field) => filled($row[$field]))) {
                    $errors[] = "Row {$rowNumber}: variant_name is required when variant fields are supplied.";
                    continue;
                }
                $sku = $row['sku'];
                $productData = array_intersect_key($row, array_flip(self::PRODUCT_FIELDS));
                if (isset($products[$sku]) && ($products[$sku]['data'] != $productData || $products[$sku]['model']?->id !== $current?->id)) {
                    $errors[] = "Row {$rowNumber}: product fields do not match the other rows for SKU {$sku}.";
                    continue;
                }
                $products[$sku] ??= ['data' => $productData, 'model' => $current, 'variants' => [], 'parts' => [], 'row' => $rowNumber, 'without_variant' => false];
                if (! filled($row['variant_name'])) {
                    if ($products[$sku]['without_variant']) {
                        $errors[] = "Row {$rowNumber}: duplicate product-only row for SKU {$sku}.";
                    }
                    $products[$sku]['without_variant'] = true;
                } else {
                    $products[$sku]['variants'][] = [
                        'row' => $row, 'number' => $rowNumber, 'model' => $currentVariant,
                        'attributes' => $attributes, 'attributes_unchanged' => $attributesUnchanged,
                    ];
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
            array_push($errors, ...$this->skuErrors($products), ...$this->variantErrors($products));
            // Files downloaded before the Parts sheet existed do not have one.
            if ($partsSheet = $spreadsheet->getSheetByName(ProductPartsSheet::TITLE)) {
                $sheetSkus = array_map(fn ($sku) => trim((string) $sku), array_column($rows, 0));
                array_push($errors, ...$this->partsSheet->read($partsSheet, $products, $sheetSkus, $canCreateParts, $canUpdateParts));
            }
            $creates = collect($products)->contains(fn ($product) => ! $product['model'] || collect($product['variants'])->contains(fn ($variant) => ! $variant['model']));
            if ($creates && ! $canCreate) {
                $errors[] = 'You do not have permission to add products or variants.';
            }
            if (! $canUpdate && collect($products)->contains(fn ($product) => $product['model'] !== null)) {
                $errors[] = 'You do not have permission to edit existing products.';
            }
            if ($errors) {
                throw ValidationException::withMessages(['file' => $errors]);
            }

            return DB::transaction(fn (): array => $this->save($products));
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /** A full workbook needs more than PHP's default 128 MB and 30 seconds; limits already higher are kept. */
    private function raiseLimits(): void
    {
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($memory > 0 && $memory < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }
        $seconds = (int) ini_get('max_execution_time');
        if ($seconds > 0 && $seconds < 300) {
            set_time_limit(300);
        }
    }

    /** @return Collection<int, Product> */
    private function loadProducts(array $ids): Collection
    {
        $products = new Collection;
        $ids = array_unique(array_map('intval', array_filter($ids, 'is_numeric')));
        foreach (array_chunk($ids, 500) as $chunk) {
            $products = $products->concat(
                Product::query()->whereKey($chunk)
                    ->with(['parts', 'variants.variantFeatures.feature', 'variants.variantFeatures.featureValue'])
                    ->get()
            );
        }

        return $products;
    }

    private function formatAttributes(Variant $variant): ?string
    {
        return $variant->variantFeatures->sortBy('id')
            ->map(fn ($variantFeature) => $variantFeature->feature?->name.'='.$variantFeature->featureValue?->value)
            ->implode(';') ?: null;
    }

    /** @return array<int, string> */
    private function skuErrors(array $products): array
    {
        $errors = [];
        $skusById = [];
        foreach ($products as $sku => $entry) {
            if (! $entry['model']) {
                continue;
            }
            $id = $entry['model']->id;
            if (isset($skusById[$id])) {
                $errors[] = "Row {$entry['row']}: product_id {$id} is used with more than one SKU.";
            }
            $skusById[$id] = (string) $sku;
        }
        foreach (array_chunk(array_map('strval', array_keys($products)), 500) as $skus) {
            foreach (Product::query()->whereIn('sku', $skus)->get(['id', 'sku']) as $match) {
                if (mb_strtolower($skusById[$match->id] ?? '') !== mb_strtolower($match->sku)) {
                    $errors[] = "SKU {$match->sku} already exists.";
                }
            }
        }

        return $errors;
    }

    /** @return array<int, string> */
    private function variantErrors(array $products): array
    {
        $errors = [];
        foreach ($products as $sku => $entry) {
            $names = $entry['model'] ? $entry['model']->variants->pluck('name', 'id')->all() : [];
            $seen = [];
            foreach ($entry['variants'] as $index => $variant) {
                $id = $variant['model']?->id;
                if ($id && isset($seen[$id])) {
                    $errors[] = "Row {$variant['number']}: variant_id {$id} is used more than once.";
                }
                $seen[$id ?? "new-{$index}"] = true;
                $names[$id ?? "new-{$index}"] = $variant['row']['variant_name'];
            }
            $counts = array_count_values(array_map('trim', $names));
            foreach ($entry['variants'] as $variant) {
                $name = $variant['row']['variant_name'];
                // Duplicates already in the database must not block editing their prices or stock.
                if (($counts[$name] ?? 0) > 1 && trim((string) $variant['model']?->name) !== $name) {
                    $errors[] = "Row {$variant['number']}: duplicate variant name for SKU {$sku}.";
                }
            }
        }

        return $errors;
    }

    /** @return array{products: int, variants: int, parts: int, products_updated: int, variants_updated: int, parts_updated: int} */
    private function save(array $products): array
    {
        $counts = ['products' => 0, 'variants' => 0, 'parts' => 0, 'products_updated' => 0, 'variants_updated' => 0, 'parts_updated' => 0];
        foreach ($products as $sku => $entry) {
            $data = $entry['data'];
            $product = $entry['model'] ?? new Product;
            $product->fill([
                'sku' => (string) $sku, 'name' => $data['product_name'], 'brand_id' => $data['brand_id'],
                'condition' => $data['condition'], 'minimum_buying_price' => $data['minimum_buying_price'],
                'waste_price' => $data['waste_price'], 'description' => $data['description'], 'notes' => $data['notes'],
            ])->save();
            if ($product->wasRecentlyCreated) {
                $counts['products']++;
            } elseif ($product->wasChanged()) {
                $counts['products_updated']++;
            }

            $features = $product->features()->with('values')->get()->keyBy('name');
            foreach ($entry['variants'] as $variantData) {
                $row = $variantData['row'];
                $variant = $variantData['model'] ?? $product->variants()->make();
                $variant->fill([
                    'name' => $row['variant_name'], 'buying_price' => $row['buying_price'],
                    'price_before_discount' => $row['price_before_discount'], 'discount' => $row['discount'],
                    'price_after_discount' => $row['price_after_discount'], 'stock' => $row['stock'] ?? 0,
                ])->save();
                if (! $variantData['attributes_unchanged']) {
                    $this->syncAttributes($product, $variant, $variantData['attributes'], $features);
                }
                if ($variant->wasRecentlyCreated) {
                    $counts['variants']++;
                } elseif ($variant->wasChanged() || ! $variantData['attributes_unchanged']) {
                    $counts['variants_updated']++;
                }
            }
            foreach ($this->partsSheet->save($product, $entry['parts']) as $key => $count) {
                $counts[$key] += $count;
            }
        }

        return $counts;
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  Collection<string, Feature>  $features  the product's features by name, shared between its variants
     */
    private function syncAttributes(Product $product, Variant $variant, array $attributes, Collection $features): void
    {
        $keep = [];
        foreach ($attributes as $name => $value) {
            $feature = $features->get($name);
            if (! $feature) {
                $feature = $product->features()->create(['name' => $name])->setRelation('values', new Collection);
                $features->put($name, $feature);
            }
            $featureValue = $feature->values->firstWhere('value', '===', $value);
            if (! $featureValue) {
                $featureValue = $feature->values()->create(['value' => $value]);
                $feature->values->push($featureValue);
            }
            $keep[] = $variant->variantFeatures()->updateOrCreate(
                ['feature_id' => $feature->id],
                ['feature_value_id' => $featureValue->id]
            )->id;
        }
        $variant->variantFeatures()->whereKeyNot($keep)->delete();
    }
}
