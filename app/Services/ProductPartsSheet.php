<?php

namespace App\Services;

use App\Models\Part;
use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The "Parts" sheet of the product workbook: one row per part, linked to the Products sheet by SKU.
 */
class ProductPartsSheet
{
    public const TITLE = 'Parts';

    private const HEADERS = ['sku', 'part_name', 'part_type', 'price', 'price1', 'price2', 'price3', 'part_id'];

    private const TEXT_FIELDS = ['sku', 'part_name'];

    /** Price tiers, stored in the part's info column. */
    private const TIERS = ['price1', 'price2', 'price3'];

    private const MAX_ROWS = 5000;

    /**
     * @param  iterable<Product>  $products
     * @return array<int, array<string, mixed>>
     */
    public function rows(iterable $products): array
    {
        $rows = [];
        foreach ($products as $product) {
            foreach ($product->parts->sortBy([['type', 'asc'], ['id', 'asc']]) as $part) {
                $info = $this->info($part);
                $row = [
                    'sku' => $product->sku, 'part_name' => $part->name, 'part_type' => $part->type,
                    'price' => $part->price, 'part_id' => $part->id,
                ];
                foreach (self::TIERS as $tier) {
                    $row[$tier] = is_numeric($info[$tier] ?? null) ? (float) $info[$tier] : null;
                }
                $rows[] = $row;
            }
        }
        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['products' => 'The selection has '.number_format(count($rows)).' parts, but a file is limited to '.number_format(self::MAX_ROWS).'. Select fewer products.']);
        }

        return $rows;
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    public function write(Spreadsheet $spreadsheet, array $rows): void
    {
        $sheet = $spreadsheet->createSheet()->setTitle(self::TITLE);
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->getStyle('H:H')->getFont()->getColor()->setRGB('808080');
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setWidth(22);
        }
        $sheet->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        foreach ($rows as $index => $row) {
            foreach (self::HEADERS as $column => $header) {
                if ($row[$header] !== null) {
                    $sheet->setCellValueExplicit(
                        [$column + 1, $index + 2],
                        $row[$header],
                        in_array($header, self::TEXT_FIELDS, true) ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC
                    );
                }
            }
        }

        $types = $spreadsheet->createSheet()->setTitle('Part types');
        $types->fromArray(['part_type', 'name'], null, 'A1');
        $row = 2;
        foreach (Part::TYPES as $type => $name) {
            $types->setCellValue("A{$row}", $type);
            $types->setCellValue("B{$row}", $name);
            $row++;
        }
        $types->getColumnDimension('A')->setWidth(15);
        $types->getColumnDimension('B')->setWidth(45);
    }

    /**
     * Validate the sheet and add its parts to the matching product entries.
     *
     * @param  array<string, array<string, mixed>>  $products  entries read from the Products sheet, by SKU
     * @param  array<int, string>  $sheetSkus  every SKU on the Products sheet, including those on invalid rows
     * @return array<int, string> errors
     */
    public function read(Worksheet $sheet, array &$products, array $sheetSkus, bool $canCreate, bool $canUpdate): array
    {
        if ($sheet->getHighestDataRow() > self::MAX_ROWS + 1) {
            return ['The Parts sheet can contain at most '.number_format(self::MAX_ROWS).' data rows.'];
        }
        $rows = $sheet->rangeToArray('A1:'.$sheet->getHighestDataColumn().$sheet->getHighestDataRow(), null, false, false, false);
        if ($rows[0] !== self::HEADERS) {
            return ['The Parts sheet headers do not match the template.'];
        }

        // A renamed product can be referenced by its new or its previous SKU.
        $keys = [];
        foreach ($products as $sku => $entry) {
            if ($entry['model']) {
                $keys[$entry['model']->sku] = $sku;
            }
        }
        foreach ($products as $sku => $entry) {
            $keys[$sku] = $sku;
        }

        $errors = [];
        $seen = [];
        $creates = $updates = false;
        foreach (array_slice($rows, 1) as $index => $cells) {
            $number = $index + 2;
            $cells = array_map(fn ($cell) => is_string($cell) ? (trim($cell) === '' ? null : trim($cell)) : $cell, $cells);
            if (array_filter($cells, fn ($cell) => $cell !== null) === []) {
                continue;
            }
            foreach (array_keys(self::HEADERS) as $column) {
                if ($sheet->getCell([$column + 1, $number])->getDataType() === DataType::TYPE_FORMULA) {
                    $errors[] = "Parts row {$number}: formulas are not allowed.";

                    continue 2;
                }
            }
            $row = array_combine(self::HEADERS, $cells);
            $key = is_string($row['sku']) ? ($keys[$row['sku']] ?? null) : null;
            $part = $key !== null && is_numeric($row['part_id'])
                ? $products[$key]['model']?->parts->firstWhere('id', (int) $row['part_id'])
                : null;

            $tier = 'nullable|numeric|min:0|max:9999999999.99|decimal:0,2';
            $typeRule = match (true) {
                // Parts saved without a type, or with one unknown here, stay editable as they are.
                $part !== null && $part->type === $row['part_type'] => 'nullable',
                default => 'required|integer|between:0,'.array_key_last(Part::TYPES),
            };
            $validator = Validator::make($row, [
                'sku' => 'required|string|max:100',
                'part_name' => 'required|string|max:255',
                'part_type' => $typeRule,
                'price' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
                'price1' => $tier, 'price2' => $tier, 'price3' => $tier,
                'part_id' => 'nullable|integer|min:1',
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = "Parts row {$number}: {$message}";
                }

                continue;
            }
            if ($key === null) {
                // Rows rejected on the Products sheet are already reported there.
                if (! in_array($row['sku'], $sheetSkus, true)) {
                    $errors[] = "Parts row {$number}: SKU {$row['sku']} is not on the Products sheet.";
                }

                continue;
            }
            if ($row['part_id'] !== null && ! $part) {
                $errors[] = "Parts row {$number}: part_id {$row['part_id']} does not belong to SKU {$row['sku']}.";

                continue;
            }
            if ($part && isset($seen[$part->id])) {
                $errors[] = "Parts row {$number}: part_id {$part->id} is used more than once.";

                continue;
            }
            if ($part) {
                $seen[$part->id] = true;
            }
            $part ? $updates = true : $creates = true;
            $products[$key]['parts'][] = ['row' => $row, 'number' => $number, 'model' => $part];
        }

        foreach ($products as $sku => $entry) {
            array_push($errors, ...$this->duplicateErrors((string) $sku, $entry));
        }
        if ($creates && ! $canCreate) {
            $errors[] = 'You do not have permission to add parts.';
        }
        if ($updates && ! $canUpdate) {
            $errors[] = 'You do not have permission to edit parts.';
        }

        return $errors;
    }

    /**
     * @param  array<int, array{row: array<string, mixed>, model: ?Part}>  $parts
     * @return array{parts: int, parts_updated: int}
     */
    public function save(Product $product, array $parts): array
    {
        $counts = ['parts' => 0, 'parts_updated' => 0];
        foreach ($parts as ['row' => $row, 'model' => $model]) {
            $part = $model ?? $product->parts()->make();
            $part->fill(['name' => $row['part_name'], 'type' => $row['part_type'], 'price' => $row['price']]);

            // Other metadata is kept, and tiers are only rewritten when their amount differs.
            $info = $this->info($part);
            foreach (self::TIERS as $tier) {
                if ($row[$tier] === null) {
                    unset($info[$tier]);
                } elseif (! is_numeric($info[$tier] ?? null) || (float) $info[$tier] !== (float) $row[$tier]) {
                    $info[$tier] = $row[$tier];
                }
            }
            if ($info !== ($part->info ?? [])) {
                $part->info = $info ?: null;
            }
            $part->save();

            if ($part->wasRecentlyCreated) {
                $counts['parts']++;
            } elseif ($part->wasChanged()) {
                $counts['parts_updated']++;
            }
        }

        return $counts;
    }

    /**
     * New or renamed parts may not repeat a name and type, so importing the same file twice cannot double deductions.
     *
     * @return array<int, string>
     */
    private function duplicateErrors(string $sku, array $entry): array
    {
        $identity = fn ($name, $type): string => mb_strtolower(trim((string) $name)).'|'.$type;
        $identities = [];
        foreach ($entry['model']?->parts ?? [] as $part) {
            $identities[$part->id] = $identity($part->name, $part->type);
        }
        foreach ($entry['parts'] as $index => $part) {
            $identities[$part['model']?->id ?? "new-{$index}"] = $identity($part['row']['part_name'], $part['row']['part_type']);
        }
        $counts = array_count_values($identities);

        $errors = [];
        foreach ($entry['parts'] as $part) {
            $current = $identity($part['row']['part_name'], $part['row']['part_type']);
            $previous = $part['model'] ? $identity($part['model']->name, $part['model']->type) : null;
            if ($counts[$current] > 1 && $previous !== $current) {
                $errors[] = "Parts row {$part['number']}: SKU {$sku} already has a part with this name and type.";
            }
        }

        return $errors;
    }

    /**
     * The dashboard form saves the metadata as a JSON string inside the JSON column, which pricing cannot read.
     *
     * @return array<string, mixed>
     */
    private function info(Part $part): array
    {
        $info = $part->info;
        if (is_string($info)) {
            $info = json_decode($info, true);
        }

        return is_array($info) ? $info : [];
    }
}
