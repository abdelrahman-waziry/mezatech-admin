<?php

namespace App\Console\Commands;

use App\Enums\Grading\DatasetSplit;
use App\Services\Grading\DatasetFile;
use App\Services\Grading\LabelExport;
use Illuminate\Console\Command;
use RuntimeException;

/** Writes the reviewed labels for training. Reads the database only, never the photos. */
class ExportGradingLabels extends Command
{
    protected $signature = 'grading:export
        {--split=train,val : Which photos, separated by commas. Never test}
        {--dry-run : Show what would be exported and write nothing}';

    protected $description = 'Export the reviewed damage labels as a COCO file for training';

    public function handle(LabelExport $export): int
    {
        $names = array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower((string) $this->option('split')))))));
        $splits = array_filter(array_map(DatasetSplit::tryFrom(...), $names));

        if ($names === [] || count($splits) !== count($names)) {
            $this->error('--split must be train, val, or both.');

            return self::FAILURE;
        }

        try {
            ['coco' => $coco, 'summary' => $summary] = $export->collect($splits);
            $this->report($summary);

            if ($summary['photos'] === 0) {
                $this->error('There are no photos to export.');

                return self::FAILURE;
            }
            if ($this->option('dry-run')) {
                $this->warn('Nothing was written, because of --dry-run.');

                return self::SUCCESS;
            }

            $folder = DatasetFile::FOLDER.'/labels-'.now()->format('Y-m-d-His');
            DatasetFile::write("{$folder}/annotations.json", $coco);
            DatasetFile::write("{$folder}/summary.json", $summary);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Saved in private storage: {$folder}");

        return self::SUCCESS;
    }

    /** @param  array<string, mixed>  $summary */
    private function report(array $summary): void
    {
        $this->info("{$summary['photos']} photos with {$summary['marks']} marks.");

        $rows = [];
        foreach ($summary['photos_by_split'] as $split => $photos) {
            $rows[] = [$split, $photos, $summary['devices_by_split'][$split] ?? 0, $summary['clean_photos_by_split'][$split]];
        }
        $this->rows(['Split', 'Photos', 'Devices', 'Clean photos'], $rows);
        $this->nested('Marks of type', $summary['marks_by_split_and_type'], 'Marks');
        $this->nested('Side', $summary['photos_by_split_and_side'], 'Photos');
        $this->rows(['Labeller', 'Photos'], $this->pairs($summary['photos_by_labeller']));
        $this->rows(['Left out because', 'Photos'], $this->pairs($summary['left_out']));

        if ($summary['photos_without_device'] > 0) {
            $this->warn("{$summary['photos_without_device']} photos have no device, so nobody can tell whether it is also in another split.");
        }
        if ($summary['photos_without_sha256'] > 0) {
            $this->warn("{$summary['photos_without_sha256']} photos have no SHA-256, so their download cannot be checked.");
        }
    }

    /** @param  array<string, array<string, int>>  $counts */
    private function nested(string $title, array $counts, string $unit): void
    {
        $rows = [];
        foreach ($counts as $split => $names) {
            arsort($names);
            foreach ($names as $name => $count) {
                $rows[] = [$split, $name, $count];
            }
        }
        $this->rows(['Split', $title, $unit], $rows);
    }

    /**
     * @param  array<string, int>  $counts
     * @return list<array{string, int}>
     */
    private function pairs(array $counts): array
    {
        return array_map(null, array_keys($counts), array_values($counts));
    }

    /**
     * @param  list<string>  $titles
     * @param  list<list<mixed>>  $rows
     */
    private function rows(array $titles, array $rows): void
    {
        if ($rows !== []) {
            $this->table($titles, $rows);
        }
    }
}
