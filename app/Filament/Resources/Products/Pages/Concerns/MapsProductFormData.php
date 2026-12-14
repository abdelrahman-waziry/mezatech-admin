<?php

namespace App\Filament\Resources\Products\Pages\Concerns;

trait MapsProductFormData
{
    /** @var array<int, int> */
    protected array $tagIds = [];

    /**
     * features_summary / tags_summary are form-only fields: the products table
     * stores the text in notes and tags live in the product_tag pivot.
     */
    protected function mapProductFormData(array $data): array
    {
        $tags = $data['tags_summary'] ?? [];
        if (! is_array($tags)) {
            $tags = explode(',', (string) $tags);
        }

        $this->tagIds = array_values(array_unique(array_map('intval', array_filter(
            array_map(fn ($id) => trim((string) $id), $tags),
            fn ($id) => $id !== '' && is_numeric($id)
        ))));

        if (array_key_exists('features_summary', $data)) {
            $data['notes'] = $data['features_summary'];
        }

        unset($data['tags_summary'], $data['features_summary']);

        return $data;
    }
}
