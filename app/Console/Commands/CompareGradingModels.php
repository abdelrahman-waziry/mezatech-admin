<?php

namespace App\Console\Commands;

use App\Exceptions\Grading\LabellingFailedException;
use App\Exceptions\Grading\SpendingLimitException;
use App\Services\Grading\LabelerSpending;
use App\Services\Grading\MarkValidator;
use App\Services\Grading\OpenRouterDamageLabeler;
use App\Services\Grading\TrialAnswers;
use App\Services\Grading\TrialScorer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Answers are kept, so running it again only pays for what is missing. */
class CompareGradingModels extends Command
{
    protected $signature = 'grading:compare-models
        {photos : Folder with the photos}
        {answers : COCO file with the damage a person marked}
        {--models= : OpenRouter model names, separated by commas}
        {--limit= : Only the first so many photos}
        {--run : Really send the photos. This costs money}';

    protected $description = 'Compares image models from OpenRouter on photos with known damage';

    public function handle(LabelerSpending $spending, MarkValidator $validator): int
    {
        $models = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $this->option('models'))))));
        $limit = $this->option('limit');

        if ($models === []) {
            $this->error('Name at least one model with --models.');

            return self::FAILURE;
        }
        if ($limit !== null && (! ctype_digit($limit) || (int) $limit < 1)) {
            $this->error('--limit must be a number above 0.');

            return self::FAILURE;
        }

        try {
            $answers = TrialAnswers::read($this->argument('answers'), $this->argument('photos'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $answers = array_slice($answers, 0, $limit === null ? null : (int) $limit, true);
        $labelers = [];
        $results = [];
        $missing = [];

        foreach ($models as $model) {
            $labelers[$model] = app(OpenRouterDamageLabeler::class, ['model' => $model]);
            $results[$model] = [];
            foreach (array_keys($answers) as $path) {
                $saved = $this->saved($labelers[$model], $path);
                $saved === null ? $missing[] = [$model, $path] : $results[$model][$path] = $saved;
            }
        }

        $most = count($missing) * $spending->mostPerCall();
        $this->line(sprintf('%d photos, %d models. %d requests to send, %d already answered.', count($answers), count($models), count($missing), count($answers) * count($models) - count($missing)));
        $this->line(sprintf('At most $%.2f, usually far less. Daily limit $%.2f, of which $%.2f is used.', $most, $spending->limit(), $spending->today()));

        if (! $this->option('run')) {
            $this->warn('Nothing was sent. Add --run to send the photos to OpenRouter and pay for it.');
        } elseif ($missing !== []) {
            if (blank(config('grading.openrouter.key'))) {
                $this->error('OPENROUTER_API_KEY is not set.');

                return self::FAILURE;
            }
            $this->send($missing, $labelers, $validator, $results);
        }

        $this->report($answers, $results);

        return self::SUCCESS;
    }

    /**
     * @param  list<array{string, string}>  $missing
     * @param  array<string, OpenRouterDamageLabeler>  $labelers
     * @param  array<string, array<string, array<string, mixed>>>  $results
     */
    private function send(array $missing, array $labelers, MarkValidator $validator, array &$results): void
    {
        foreach ($missing as $index => [$model, $path]) {
            $prefix = sprintf('%d/%d %s, %s: ', $index + 1, count($missing), $model, basename($path));

            try {
                $answer = $labelers[$model]->labelBytes((string) file_get_contents($path));
                $answer['marks'] = $validator->validate($answer['marks']);
            } catch (SpendingLimitException $e) {
                $this->error($e->getMessage().' Run the same command again to go on.');

                return;
            } catch (LabellingFailedException $e) {
                $this->warn($prefix.$e->getMessage());

                continue;
            }

            Storage::disk('local')->put($this->file($labelers[$model], $path), json_encode($answer, JSON_THROW_ON_ERROR));
            $results[$model][$path] = $answer;
            $this->line($prefix.count($answer['marks']).' marks');
        }
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $answers
     * @param  array<string, array<string, array<string, mixed>>>  $results
     */
    private function report(array $answers, array $results): void
    {
        $results = array_filter($results);

        if ($results === []) {
            return;
        }

        // Only photos that every model answered. Otherwise a model that failed on the hard ones would look better.
        $shared = array_intersect_key($answers, ...array_values($results));
        $rows = [];

        foreach ($results as $model => $photos) {
            $score = TrialScorer::score(array_map(fn (string $path): array => [$answers[$path], $photos[$path]['marks']], array_keys($shared)));
            $costs = array_filter(array_column($photos, 'cost'), fn (mixed $cost): bool => $cost !== null);

            $rows[] = [
                $model,
                count($photos).' of '.count($answers),
                $this->share($score['found'], $score['damage']),
                $score['false_marks'],
                $this->share($score['right_type'], $score['found']),
                $score['overlap'] === null ? '-' : round($score['overlap'] * 100).'%',
                $this->share($score['clean_flagged'], $score['clean']),
                $costs === [] ? 'unknown' : sprintf('$%.4f', array_sum($costs) / count($costs)),
                round(array_sum(array_column($photos, 'milliseconds')) / count($photos) / 1000, 1).' s',
            ];
        }

        $this->newLine();
        $this->line('Scores use the '.count($shared).' photos that every model below answered.');
        $this->table(['Model', 'Answered', 'Damage found', 'False marks', 'Right type', 'Box match', 'Clean phones flagged', 'Cost per photo', 'Time'], $rows);
    }

    private function share(int $part, int $total): string
    {
        return $total === 0 ? '-' : sprintf('%d of %d (%d%%)', $part, $total, round($part / $total * 100));
    }

    /** @return array<string, mixed>|null */
    private function saved(OpenRouterDamageLabeler $labeler, string $path): ?array
    {
        $saved = json_decode((string) Storage::disk('local')->get($this->file($labeler, $path)), true);

        return is_array($saved['marks'] ?? null) ? $saved : null;
    }

    /** The name changes with the photo, the model, the prompt and the settings that change an answer. */
    private function file(OpenRouterDamageLabeler $labeler, string $path): string
    {
        return 'grading-trials/'.hash('sha256', implode("\n", [
            hash_file('sha256', $path),
            $labeler->modelVersion(),
            $labeler->promptVersion(),
            (string) config('grading.openrouter.reasoning_effort'),
            implode(',', array_keys(config('grading.defect_types'))),
        ])).'.json';
    }
}
