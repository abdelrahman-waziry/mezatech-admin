<?php

namespace App\Services\Prices\Websites;

/** The part of a robots.txt that applies to one bot. The longest matching rule wins (RFC 9309). */
final readonly class RobotsRules
{
    /** @param  list<array{allow: bool, path: string}>  $rules */
    private function __construct(private array $rules, public float $delay) {}

    public static function parse(string $text, string $bot): self
    {
        $groups = [];
        $names = [];
        $inRules = false;
        foreach (preg_split('/\R/', $text) as $line) {
            if (! preg_match('/^\s*([a-z-]+)\s*:\s*(.*?)\s*$/i', preg_replace('/#.*/', '', $line), $match)) {
                continue;
            }
            [$key, $value] = [strtolower($match[1]), $match[2]];
            if ($key === 'user-agent') {
                // Names that follow each other share the rules below them.
                $names = $inRules ? [strtolower($value)] : [...$names, strtolower($value)];
                $inRules = false;
                foreach ($names as $name) {
                    $groups[$name] ??= ['rules' => [], 'delay' => 0.0];
                }

                continue;
            }
            $inRules = true;
            foreach ($names as $name) {
                if (in_array($key, ['allow', 'disallow'], true) && $value !== '') {
                    $groups[$name]['rules'][] = ['allow' => $key === 'allow', 'path' => $value];
                } elseif ($key === 'crawl-delay' && is_numeric($value)) {
                    $groups[$name]['delay'] = max(0.0, (float) $value);
                }
            }
        }
        $group = $groups[strtolower($bot)] ?? $groups['*'] ?? ['rules' => [], 'delay' => 0.0];

        return new self($group['rules'], $group['delay']);
    }

    public function allows(string $path): bool
    {
        $best = ['length' => -1, 'allow' => true];
        foreach ($this->rules as $rule) {
            $pattern = '#\A'.str_replace(['\*', '\$'], ['.*', '\z'], preg_quote($rule['path'], '#')).'#';
            $length = strlen($rule['path']);
            if (preg_match($pattern, $path) && ($length > $best['length'] || ($length === $best['length'] && $rule['allow']))) {
                $best = ['length' => $length, 'allow' => $rule['allow']];
            }
        }

        return $best['allow'];
    }
}
