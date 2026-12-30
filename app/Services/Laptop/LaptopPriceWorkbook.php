<?php

namespace App\Services\Laptop;

use App\Enums\Laptop\LaptopComponent;
use App\Models\Brand;
use App\Models\LaptopModel;
use App\Models\LaptopPriceRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laptop models and prices as one Excel file: download, fill in, upload.
 * Rows are matched by brand and name, or by component, key and brand. The whole file is refused if any row is invalid.
 */
class LaptopPriceWorkbook
{
    private const MODELS = 'Models';

    private const PRICES = 'Prices';

    private const HEADERS = [
        self::MODELS => ['brand', 'model', 'base_value', 'not_working_price', 'active'],
        self::PRICES => ['component', 'group', 'key', 'label', 'brand', 'amount', 'needs_review', 'repair_key', 'active', 'label_ar'],
    ];

    private const NUMBERS = ['base_value', 'not_working_price', 'amount'];

    private const MAX_ROWS = 2000;

    private const MAX_ERRORS = 20;

    public function download(): StreamedResponse
    {
        $yesNo = fn (bool $value): string => $value ? 'yes' : 'no';
        $order = array_flip(array_column(LaptopComponent::cases(), 'value'));

        $models = LaptopModel::query()->with('brand')->get()
            ->sortBy(fn (LaptopModel $model): string => $model->brand->name.'|'.$model->name, SORT_NATURAL)
            ->map(fn (LaptopModel $model): array => [
                $model->brand->name, $model->name, $model->base_value, $model->not_working_price, $yesNo($model->is_active),
            ])->values()->all();
        $prices = LaptopPriceRule::query()->with('brand')->orderBy('id')->get()
            ->sortBy(fn (LaptopPriceRule $rule): int => $order[$rule->component->value])
            ->map(fn (LaptopPriceRule $rule): array => [
                $rule->component->value, $rule->group, $rule->key, $rule->label, $rule->brand?->name, $rule->amount,
                $yesNo($rule->needs_review), $rule->repair_key, $yesNo($rule->is_active), $rule->label_ar,
            ])->values()->all();

        return response()->streamDownload(function () use ($models, $prices): void {
            $spreadsheet = new Spreadsheet;
            $spreadsheet->removeSheetByIndex(0);
            $this->writeSheet($spreadsheet, self::MODELS, $models);
            $this->writeSheet($spreadsheet, self::PRICES, $prices);
            $this->writeInstructions($spreadsheet);
            $spreadsheet->setActiveSheetIndex(0);
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'laptop-prices-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{created: int, updated: int}
     *
     * @throws ValidationException
     */
    public function import(string $path, bool $canCreate = true, bool $canUpdate = true): array
    {
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly([self::MODELS, self::PRICES]);
            $spreadsheet = $reader->load($path);
        } catch (ReaderException) {
            throw ValidationException::withMessages(['file' => 'The file is not a valid Excel workbook.']);
        }

        try {
            $brands = Brand::query()->pluck('id', 'name')->mapWithKeys(fn (int $id, string $name) => [mb_strtolower($name) => $id])->all();
            $errors = [];
            $records = [
                ...$this->readSheet($spreadsheet, self::MODELS, $errors, fn (array $row): Model|string => $this->modelFrom($row, $brands)),
                ...$this->readSheet($spreadsheet, self::PRICES, $errors, fn (array $row): Model|string => $this->ruleFrom($row, $brands)),
            ];
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        $created = array_filter($records, fn (Model $record): bool => ! $record->exists);
        $updated = array_filter($records, fn (Model $record): bool => $record->exists && $record->isDirty());
        if ($created !== [] && ! $canCreate) {
            $errors[] = 'You do not have permission to add laptop models or prices.';
        }
        if ($updated !== [] && ! $canUpdate) {
            $errors[] = 'You do not have permission to edit laptop models or prices.';
        }
        if ($records === [] && $errors === []) {
            $errors[] = 'The file has no rows.';
        }
        if ($errors !== []) {
            $more = count($errors) - self::MAX_ERRORS;
            throw ValidationException::withMessages(['file' => [
                ...array_slice($errors, 0, self::MAX_ERRORS), ...($more > 0 ? ["And {$more} more."] : []),
            ]]);
        }

        DB::transaction(function () use ($created, $updated): void {
            foreach ([...$created, ...$updated] as $record) {
                $record->save();
            }
        });

        return ['created' => count($created), 'updated' => count($updated)];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $brands
     */
    private function modelFrom(array $row, array $brands): Model|string
    {
        $brandId = $brands[mb_strtolower((string) $row['brand'])] ?? null;
        if ($brandId === null) {
            return "brand \"{$row['brand']}\" does not exist. Add it under Brands first.";
        }

        return LaptopModel::firstOrNew(['brand_id' => $brandId, 'name' => (string) $row['model']])->fill([
            'base_value' => $row['base_value'],
            'not_working_price' => $row['not_working_price'],
            'is_active' => $row['active'] !== 'no',
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $brands
     */
    private function ruleFrom(array $row, array $brands): Model|string
    {
        $component = LaptopComponent::from($row['component']);
        $brandId = null;
        if ($row['brand'] !== null) {
            $brandId = $brands[mb_strtolower((string) $row['brand'])] ?? null;
            if ($brandId === null) {
                return "brand \"{$row['brand']}\" does not exist. Add it under Brands first.";
            }
        }
        if ($component === LaptopComponent::NOT_WORKING && ($brandId === null || $row['key'] !== LaptopComponent::NOT_WORKING_KEY)) {
            return 'a Not Working price needs a brand and the key "'.LaptopComponent::NOT_WORKING_KEY.'".';
        }
        if ($error = $component->amountError($row['key'], $row['amount'])) {
            return $error;
        }

        return LaptopPriceRule::firstOrNew(['component' => $component->value, 'key' => $row['key'], 'brand_id' => $brandId])->fill([
            'group' => $row['group'],
            'label' => (string) $row['label'],
            'amount' => $row['amount'],
            'needs_review' => $row['needs_review'] === 'yes',
            'repair_key' => $row['repair_key'],
            'is_active' => $row['active'] !== 'no',
            'label_ar' => $row['label_ar'],
        ]);
    }

    /**
     * @param  list<string>  $errors
     * @param  \Closure(array<string, mixed>): (Model|string)  $toRecord  the record to save, or why the row is invalid
     * @return list<Model>
     */
    private function readSheet(Spreadsheet $spreadsheet, string $title, array &$errors, \Closure $toRecord): array
    {
        $headers = self::HEADERS[$title];
        $sheet = $spreadsheet->getSheetByName($title);
        if ($sheet === null || $sheet->getHighestDataRow() > self::MAX_ROWS + 1) {
            $errors[] = "The file needs a {$title} sheet with at most ".number_format(self::MAX_ROWS).' rows.';

            return [];
        }
        $rows = $sheet->rangeToArray('A1:'.$sheet->getHighestDataColumn().$sheet->getHighestDataRow(), null, false, false, false);
        if ($rows[0] !== $headers) {
            $errors[] = "The {$title} sheet headers do not match the template.";

            return [];
        }

        $records = [];
        $seen = [];
        foreach (array_slice($rows, 1) as $index => $cells) {
            $number = $index + 2;
            $cells = array_map(fn ($cell) => is_string($cell) ? (trim($cell) === '' ? null : trim($cell)) : $cell, $cells);
            if (array_filter($cells, fn ($cell) => $cell !== null) === []) {
                continue;
            }
            if ($this->hasFormula($sheet, $number, count($headers))) {
                $errors[] = "{$title} row {$number}: formulas are not allowed.";

                continue;
            }

            $row = $this->normalize(array_combine($headers, $cells));
            $validator = Validator::make($row, array_intersect_key($this->columnRules(), $row));
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = "{$title} row {$number}: {$message}";
                }

                continue;
            }
            $record = $toRecord($row);
            if (is_string($record)) {
                $errors[] = "{$title} row {$number}: {$record}";

                continue;
            }
            $identity = mb_strtolower(implode('|', [$row['brand'], $row['model'] ?? $row['component'].'|'.$row['key']]));
            if (isset($seen[$identity])) {
                $errors[] = "{$title} row {$number}: repeats row {$seen[$identity]}.";

                continue;
            }
            $seen[$identity] = $number;
            $records[] = $record;
        }

        return $records;
    }

    /**
     * Excel turns text such as "12" into a number; only the price columns may stay numbers.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        foreach ($row as $column => $value) {
            if ($value !== null && ! in_array($column, self::NUMBERS, true)) {
                $row[$column] = is_bool($value) ? ($value ? 'yes' : 'no') : (string) $value;
            }
        }
        foreach (['component', 'needs_review', 'active'] as $column) {
            if (isset($row[$column])) {
                $row[$column] = mb_strtolower($row[$column]);
            }
        }

        return $row;
    }

    /** @return array<string, mixed> */
    private function columnRules(): array
    {
        $price = 'nullable|numeric|min:0|max:9999999999.99|decimal:0,2';

        return [
            'brand' => 'nullable|string|max:255',
            'model' => 'required|string|max:255',
            'base_value' => $price,
            'not_working_price' => $price,
            'component' => ['required', Rule::enum(LaptopComponent::class)],
            'group' => 'nullable|string|max:64',
            'key' => ['required', 'max:100', 'regex:/^[a-z0-9_]+$/', Rule::notIn([LaptopQuoteService::NOT_SURE])],
            'label' => 'required|string|max:255',
            'label_ar' => 'nullable|string|max:255',
            'amount' => 'nullable|numeric|min:-9999999999.99|max:9999999999.99|decimal:0,2',
            'needs_review' => 'nullable|in:yes,no',
            'repair_key' => ['nullable', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'active' => 'nullable|in:yes,no',
        ];
    }

    private function hasFormula(Worksheet $sheet, int $row, int $columns): bool
    {
        foreach (range(1, $columns) as $column) {
            if ($sheet->getCell([$column, $row])->getDataType() === DataType::TYPE_FORMULA) {
                return true;
            }
        }

        return false;
    }

    /** @param  list<list<mixed>>  $rows */
    private function writeSheet(Spreadsheet $spreadsheet, string $title, array $rows): void
    {
        $headers = self::HEADERS[$title];
        $sheet = $spreadsheet->createSheet()->setTitle($title);
        $sheet->fromArray($headers, null, 'A1');
        $sheet->freezePane('A2');
        $sheet->getStyle([1, 1, count($headers), 1])->getFont()->setBold(true);
        foreach ($headers as $index => $header) {
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth(in_array($header, ['label', 'label_ar', 'model'], true) ? 36 : 20);
        }
        foreach ($rows as $index => $row) {
            foreach ($row as $column => $value) {
                if ($value !== null) {
                    $isNumber = in_array($headers[$column], self::NUMBERS, true);
                    $sheet->setCellValueExplicit([$column + 1, $index + 2], $value, $isNumber ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
                }
            }
        }
    }

    private function writeInstructions(Spreadsheet $spreadsheet): void
    {
        $sheet = $spreadsheet->createSheet()->setTitle('Instructions');
        $lines = [
            'All prices are in EGP. Do not change the headers or sheet names.',
            'A blank price means "not set": the customer is sent to manual review. Enter 0 when an answer should cost nothing.',
            'Models sheet: base_value is the price of the model without its CPU, RAM, storage and graphics card.',
            'Models sheet: not_working_price is optional. When blank, the price of the brand is used.',
            'Prices sheet: amount is added to the base value. Type deductions with a minus sign, such as -300.',
            'Prices sheet: leave brand blank for a price that applies to every brand. Add a row with a brand to give that brand its own price.',
            'Prices sheet: not_working rows hold the price each brand pays for a laptop that does not work.',
            'needs_review = yes sends the customer to a person, even when there is a price.',
            'repair_key: faults with the same repair_key are fixed by one repair, so only the largest deduction counts.',
            'label_ar: the answer in Arabic. When blank, Arabic customers see the English label.',
            'Graphics cards: add one row for each card and memory size, such as key nvidia_rtx_3050_4gb.',
            'key: lower case letters, numbers and _ only. Changing a key adds a new row instead of renaming the old one.',
            'Rows removed from the file are left unchanged. To stop using a row, set active to no.',
            'The file replaces the current values, so download a fresh one before editing. If any row is invalid, nothing is saved.',
        ];
        foreach ($lines as $index => $line) {
            $sheet->setCellValueExplicit('A'.($index + 1), $line, DataType::TYPE_STRING);
        }
        $sheet->getColumnDimension('A')->setWidth(130);
    }
}
