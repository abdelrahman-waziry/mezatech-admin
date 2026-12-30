<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Labeller
    |--------------------------------------------------------------------------
    |
    | "fake" makes up marks for free. "openrouter" sends photos to a paid image
    | model. Restart the grading worker after changing any of this.
    |
    */

    'labeler' => env('GRADING_LABELER', 'fake'),

    'openrouter' => [
        'key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', ''),

        // Models that may be used although their provider can keep photos or train on
        // them, separated by commas. Only for photos checked for personal details first.
        'may_keep_photos' => array_filter(array_map('trim', explode(',', (string) env('OPENROUTER_MAY_KEEP_PHOTOS', '')))),

        // Counts trials and batches together, and every request before it is sent.
        'daily_limit_usd' => env('OPENROUTER_DAILY_LIMIT_USD', 5),

        // The highest price we accept, in dollars per million tokens.
        'max_price' => ['prompt' => 5, 'completion' => 25],

        // Room for the answer, including any reasoning the model does first.
        'max_tokens' => 6000,
        // On the safe side for the instructions and one photo.
        'prompt_tokens_estimate' => 8000,
        // Leave empty for the model's own default. Not every model accepts it.
        'reasoning_effort' => env('OPENROUTER_REASONING_EFFORT'),

        // Pixels. Larger shows finer scratches, and costs more with most models.
        'longest_side' => 2000,

        // Seconds. Must stay below the 60 seconds the queue job gets.
        'timeout' => 45,
    ],

    /*
    |--------------------------------------------------------------------------
    | Batch Size
    |--------------------------------------------------------------------------
    |
    | The most photos that can be sent for labelling at once.
    |
    */

    'max_batch_size' => 500,

    /*
    |--------------------------------------------------------------------------
    | Dataset
    |--------------------------------------------------------------------------
    |
    | The folder in the bucket that holds the "manifest" and "images" folders.
    |
    */

    'dataset_path' => env('GRADING_R2_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Export Key
    |--------------------------------------------------------------------------
    |
    | What the training project sends to fetch the reviewed labels. At least 32
    | random characters. Without it nobody can fetch anything.
    |
    */

    'export_key' => env('GRADING_EXPORT_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Review
    |--------------------------------------------------------------------------
    |
    | How long a photo stays reserved for one reviewer, how often a photo
    | without marks is mixed in, and the reasons a photo can be skipped.
    |
    */

    'review' => [
        'lock_minutes' => 10,
        'empty_photo_every' => 4,
        'skip_reasons' => [
            'blurry' => 'Too blurry or dark',
            'cut_off' => 'Phone is covered or cut off',
            'not_a_phone' => 'Not a phone',
            'personal' => 'Shows personal information',
            'other' => 'Something else',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Defect Types
    |--------------------------------------------------------------------------
    |
    | The kinds of damage a mark can describe. The key is stored with each
    | mark, so add new types freely but never rename or reuse a key.
    |
    */

    'defect_types' => [
        'crack' => ['label' => 'Crack'],
        'scratch' => ['label' => 'Scratch'],
        'dent' => ['label' => 'Dent'],
    ],

];
