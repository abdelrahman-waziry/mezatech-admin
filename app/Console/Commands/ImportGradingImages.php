<?php

namespace App\Console\Commands;

use App\Models\GradingImage;
use App\Services\Grading\DatasetRecord;
use App\Services\Grading\ProductMatcher;
use Generator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Reads the manifest of the dataset, never the photos themselves. Safe to run again at any time. */
class ImportGradingImages extends Command
{
    protected $signature = 'grading:import
        {--category=phone : Kinds of device to import, separated by commas}
        {--any-photo : Also photos that the intake form did not ask a side for. These can be receipts or shop scenes}
        {--limit= : Stop after this many usable photos}
        {--dry-run : Show what would be imported and change nothing}';

    protected $description = 'Add the photos of the Cloudflare dataset to the grading screens';

    private const DISK = 'grading';

    private const CHUNK = 500;

    public function handle(ProductMatcher $products): int
    {
        $config = config('filesystems.disks.'.self::DISK);
        $limit = $this->option('limit');

        if ($config['driver'] === 's3' && (blank($config['key']) || blank($config['secret']) || blank($config['bucket']) || blank($config['endpoint']))) {
            $this->error('Set GRADING_R2_ACCESS_KEY_ID, GRADING_R2_SECRET_ACCESS_KEY, GRADING_R2_BUCKET and GRADING_R2_ENDPOINT first.');

            return self::FAILURE;
        }
        if ($limit !== null && (! ctype_digit($limit) || (int) $limit < 1)) {
            $this->error('--limit must be a number above 0.');

            return self::FAILURE;
        }

        $root = trim((string) config('grading.dataset_path'), '/');
        $categories = array_filter(array_map('trim', explode(',', strtolower((string) $this->option('category')))));
        $dryRun = (bool) $this->option('dry-run');

        $counts = ['new' => 0, 'changed' => 0, 'same' => 0];
        $splits = $angles = $models = $devices = $skipped = $rows = [];
        $usable = $unmatched = 0;

        try {
            foreach ($this->lines($root) as $line) {
                $photo = DatasetRecord::parse($line);
                $problem = match (true) {
                    is_string($photo) => $photo,
                    ! in_array($photo->category, $categories, true) => "another kind of device: {$photo->category}",
                    $photo->angle === null && ! $this->option('any-photo') => 'no side of the device was asked for',
                    default => null,
                };
                if ($problem !== null) {
                    $skipped[$problem] = ($skipped[$problem] ?? 0) + 1;

                    continue;
                }

                $product = $products->match($photo->brand, $photo->model);
                // The name of the product, so "13 Pro" and "iphone 13 pro" end up as one model.
                $model = $product['name'] ?? $photo->model;
                $path = ltrim("{$root}/{$photo->path}", '/');
                $usable++;
                $unmatched += (int) ($product === null);
                $splits[$photo->split->value] = ($splits[$photo->split->value] ?? 0) + 1;
                $angles[$photo->angle ?? 'unknown'] = ($angles[$photo->angle ?? 'unknown'] ?? 0) + 1;
                $models[$model ?? 'Unknown'] = ($models[$model ?? 'Unknown'] ?? 0) + 1;
                $devices[$photo->deviceKey ?? $path] = true;

                $rows[] = [
                    'disk' => self::DISK,
                    'path' => $path,
                    'path_hash' => GradingImage::hashPath(self::DISK, $path),
                    'etag' => $photo->sha256,
                    'bytes' => $photo->bytes,
                    'width' => $photo->width,
                    'height' => $photo->height,
                    'orientation' => $photo->orientation,
                    'device_model' => $model,
                    'product_id' => $product['id'] ?? null,
                    'angle' => $photo->angle,
                    'device_key' => $photo->deviceKey,
                    'split' => $photo->split->value,
                ];

                if (count($rows) === self::CHUNK) {
                    $this->store($rows, $counts, $dryRun);
                    $rows = [];
                    $this->line(now()->format('H:i:s')."  {$usable} photos so far");
                }
                if ($limit !== null && $usable >= (int) $limit) {
                    break;
                }
            }
            $this->store($rows, $counts, $dryRun);
        } catch (RuntimeException $e) {
            Log::error('The grading dataset could not be imported.', ['message' => $e->getMessage()]);
            $this->error('The import stopped. Check the R2 settings and the database; the details are in the application log. It is safe to run it again.');

            return self::FAILURE;
        }

        $this->info("{$usable} photos of ".count($devices).' devices.');
        $this->line("New: {$counts['new']}. Changed: {$counts['changed']}. Already known: {$counts['same']}.");
        $this->line("Without a matching product: {$unmatched}.");
        $this->counts('Split', $splits);
        $this->counts('Side', $angles);
        $this->counts('Model (30 most common)', $models);
        $this->counts('Left out because', $skipped);
        if ($dryRun) {
            $this->warn('Nothing was saved, because of --dry-run.');
        }

        return self::SUCCESS;
    }

    /** @return Generator<string> the lines of every part of the manifest */
    private function lines(string $root): Generator
    {
        $disk = Storage::disk(self::DISK);
        $parts = [];

        try {
            foreach ($disk->getDriver()->listContents(ltrim("{$root}/manifest/", '/'), false) as $file) {
                if (preg_match('/\Apart-\d+\.jsonl\.gz\z/', basename($file->path()))) {
                    $parts[] = $file->path();
                }
            }
        } catch (Throwable $e) {
            throw new RuntimeException('Listing the manifest failed: '.$e->getMessage(), previous: $e);
        }

        if ($parts === []) {
            throw new RuntimeException('There is no manifest in this folder. Check GRADING_R2_PREFIX.');
        }
        sort($parts);

        foreach ($parts as $part) {
            $temporary = tmpfile();
            $source = $disk->readStream($part);

            if (! is_resource($source) || stream_copy_to_stream($source, $temporary) === false) {
                throw new RuntimeException("Reading {$part} failed.");
            }

            $lines = gzopen(stream_get_meta_data($temporary)['uri'], 'r');
            try {
                while (($line = gzgets($lines)) !== false) {
                    if (trim($line) !== '') {
                        yield $line;
                    }
                }
            } finally {
                gzclose($lines);
                fclose($temporary);
            }
        }
    }

    /**
     * Adds new photos and refreshes what the dataset says about known ones. Their status, split and labels are left alone.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  array{new: int, changed: int, same: int}  $counts
     */
    private function store(array $rows, array &$counts, bool $dryRun): void
    {
        if ($rows === []) {
            return;
        }

        $known = GradingImage::query()->whereIn('path_hash', array_column($rows, 'path_hash'))->toBase()->pluck('etag', 'path_hash');

        foreach ($rows as $row) {
            $counts[match (true) {
                ! $known->has($row['path_hash']) => 'new',
                $known[$row['path_hash']] !== $row['etag'] => 'changed',
                default => 'same',
            }]++;
        }

        if (! $dryRun) {
            GradingImage::query()->upsert($rows, ['path_hash'], [
                'etag', 'bytes', 'width', 'height', 'orientation', 'device_model', 'product_id', 'angle', 'device_key',
            ]);
        }
    }

    /** @param  array<string, int>  $counts */
    private function counts(string $title, array $counts): void
    {
        if ($counts !== []) {
            arsort($counts);
            $counts = array_slice($counts, 0, 30, true);
            $this->table([$title, 'Photos'], array_map(null, array_map('strval', array_keys($counts)), array_values($counts)));
        }
    }
}
