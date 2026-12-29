<?php

namespace App\Services\Prices;

use App\Enums\Prices\PartQuality;
use App\Models\MarketItem;
use App\Models\Part;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** The Excel file for many part prices at once. One file holds the prices of one shop on one day. */
class PartPriceSheet
{
    private const TITLE = 'Part prices';

    private const HEADERS = ['part_id', 'device', 'part', 'quality', 'price', 'note'];

    private const MAX_ROWS = 5000;

    private const MAX_PRICE = 1_000_000;

    private const MAX_ERRORS = 50;

    /** @param  list<int|string>  $productIds */
    public function download(array $productIds): StreamedResponse
    {
        $parts = MarketItem::sellableParts()->whereIn('product_id', $productIds)->with('product')->get()
            ->sortBy([['product.name', 'asc'], ['name', 'asc'], ['id', 'asc']])->values();

        if ($parts->count() > self::MAX_ROWS) {
            throw ValidationException::withMessages(['devices' => 'That is more than '.number_format(self::MAX_ROWS).' parts. Choose fewer devices.']);
        }

        return response()->streamDownload(function () use ($parts): void {
            $this->raiseLimits();
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet()->setTitle(self::TITLE);
            $sheet->fromArray(self::HEADERS, null, 'A1');
            $sheet->getStyle('A1:F1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            foreach (['A' => 10, 'B' => 28, 'C' => 32, 'D' => 14, 'E' => 14, 'F' => 30] as $column => $width) {
                $sheet->getColumnDimension($column)->setWidth($width);
            }
            foreach ($parts as $index => $part) {
                $row = $index + 2;
                $sheet->setCellValue("A{$row}", $part->id);
                $sheet->setCellValueExplicit("B{$row}", $part->product->name, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$row}", $part->name, DataType::TYPE_STRING);
                $sheet->setCellValue("D{$row}", PartQuality::ORIGINAL->getLabel());
            }
            $help = $spreadsheet->createSheet()->setTitle('Help');
            $help->fromArray([
                ['Fill in the price column. Rows without a price are ignored.'],
                ['Quality is one of: '.implode(', ', array_map(fn (PartQuality $quality): string => $quality->getLabel(), PartQuality::cases())).'.'],
                ['For a second quality of the same part, copy the row and change the quality.'],
                ['Do not change part_id, device or part. They are checked, so a price cannot land on the wrong part.'],
                ['Use plain numbers in EGP, without formulas.'],
            ], null, 'A1');
            $help->getColumnDimension('A')->setWidth(100);
            $spreadsheet->setActiveSheetIndex(0);
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'part-prices.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Reads the whole file and saves nothing. One bad row refuses the file.
     *
     * @return list<array{part: Part, quality: PartQuality, amount: float, note: ?string}>
     *
     * @throws ValidationException
     */
    public function read(string $path): array
    {
        $this->raiseLimits();
        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setLoadSheetsOnly([self::TITLE]);
            $spreadsheet = $reader->load($path);
        } catch (Throwable) {
            $this->refuse(['This is not an Excel file made from the template.']);
        }

        try {
            $sheet = $spreadsheet->getSheetByName(self::TITLE);
            if ($sheet === null) {
                $this->refuse(['The file has no "'.self::TITLE.'" sheet. Start from the template.']);
            }
            $last = $sheet->getHighestDataRow();
            if ($last > self::MAX_ROWS + 1) {
                $this->refuse(['The file has more than '.number_format(self::MAX_ROWS).' rows.']);
            }
            $cells = $sheet->rangeToArray("A1:F{$last}", null, false, false, false);
            if ($cells[0] !== self::HEADERS) {
                $this->refuse(['The column names do not match the template.']);
            }

            return $this->rows(array_slice($cells, 1));
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * @param  list<list<mixed>>  $cells
     * @return list<array{part: Part, quality: PartQuality, amount: float, note: ?string}>
     */
    private function rows(array $cells): array
    {
        $ids = array_filter(array_column($cells, 0), 'is_numeric');
        $parts = collect(array_chunk(array_unique(array_map('intval', $ids)), 500))
            ->flatMap(fn (array $chunk) => MarketItem::sellableParts()->whereKey($chunk)->with('product')->get())->keyBy('id');

        $rows = $errors = $seen = [];
        foreach ($cells as $index => $row) {
            [$id, $device, $name, $qualityText, $price, $note] = array_map(fn ($cell) => is_string($cell) && trim($cell) === '' ? null : (is_string($cell) ? trim($cell) : $cell), $row);
            if ($price === null) {
                continue;
            }

            $part = is_numeric($id) ? $parts->get((int) $id) : null;
            $quality = $this->quality($qualityText);
            $problem = match (true) {
                $part === null || (float) $id !== (float) $part->id => 'there is no part with this part_id.',
                (string) $device !== trim($part->product->name) || (string) $name !== trim($part->name) => "part_id {$part->id} is {$part->product->name}, {$part->name}. The row says something else.",
                $quality === null => 'the quality must be '.implode(', ', array_map(fn (PartQuality $case): string => $case->getLabel(), PartQuality::cases())).'.',
                // Text that starts with "=" is a formula, which is not worked out here.
                ! is_int($price) && ! is_float($price) && ! (is_string($price) && preg_match('/\A\d+(\.\d+)?\z/', $price)) => 'the price must be a plain number.',
                (float) $price <= 0 || (float) $price > self::MAX_PRICE => 'the price must be more than 0 and at most '.number_format(self::MAX_PRICE).'.',
                abs(round((float) $price, 2) - (float) $price) > 0.000001 => 'the price can have two decimals at most.',
                mb_strlen((string) $note) > 255 => 'the note is longer than 255 characters.',
                isset($seen["{$part->id}|{$quality->value}"]) => 'this part and quality is already in row '.$seen["{$part->id}|{$quality->value}"].'.',
                default => null,
            };
            if ($problem !== null) {
                $errors[] = 'Row '.($index + 2).': '.$problem;

                continue;
            }

            $seen["{$part->id}|{$quality->value}"] = $index + 2;
            $rows[] = ['part' => $part, 'quality' => $quality, 'amount' => round((float) $price, 2), 'note' => $note === null ? null : (string) $note];
        }

        if ($errors !== []) {
            $this->refuse($errors);
        }
        if ($rows === []) {
            $this->refuse(['No row has a price.']);
        }

        return $rows;
    }

    private function quality(mixed $text): ?PartQuality
    {
        foreach (PartQuality::cases() as $quality) {
            if (is_string($text) && Str::lower($text) === Str::lower($quality->getLabel())) {
                return $quality;
            }
        }

        return null;
    }

    /** @param  list<string>  $errors */
    private function refuse(array $errors): never
    {
        $more = count($errors) - self::MAX_ERRORS;
        $errors = array_slice($errors, 0, self::MAX_ERRORS);
        if ($more > 0) {
            $errors[] = "And {$more} more.";
        }

        throw ValidationException::withMessages(['file' => $errors]);
    }

    private function raiseLimits(): void
    {
        $memory = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($memory > 0 && $memory < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }
    }
}
