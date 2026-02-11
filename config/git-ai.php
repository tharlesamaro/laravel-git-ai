<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Provider
    |--------------------------------------------------------------------------
    |
    | The AI provider used to generate commit messages and changelogs.
    | Supported values: "anthropic", "openai", "claude-code"
    |
    | When using "claude-code", the package will use the Claude Code CLI
    | installed on your machine instead of an API key. This allows you to
    | use your existing Claude subscription (e.g. Max plan) without
    | purchasing separate API tokens.
    |
    */

    'provider' => env('GIT_AI_PROVIDER', 'anthropic'),

    /*
    |--------------------------------------------------------------------------
    | AI Model
    |--------------------------------------------------------------------------
    |
    | The AI model to use. If null, the provider's default will be used.
    |
    */

    'model' => env('GIT_AI_MODEL'),

    /*
    |--------------------------------------------------------------------------
    | Commit Language
    |--------------------------------------------------------------------------
    |
    | The language in which commit messages will be written.
    | Examples: "en" (English), "pt-BR" (Brazilian Portuguese), "es" (Spanish)
    |
    */

    'language' => env('GIT_AI_LANGUAGE', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Allowed Scopes
    |--------------------------------------------------------------------------
    |
    | List of allowed commit scopes. If empty, any scope is accepted.
    | Example: ['auth', 'api', 'ui', 'database', 'config']
    |
    */

    'scopes' => [],

    /*
    |--------------------------------------------------------------------------
    | Allowed Types
    |--------------------------------------------------------------------------
    |
    | List of allowed commit types. If empty, all Conventional Commits
    | types will be accepted.
    | Example: ['feat', 'fix', 'docs', 'refactor', 'test']
    |
    */

    'types' => [],

    /*
    |--------------------------------------------------------------------------
    | Max Diff Size
    |--------------------------------------------------------------------------
    |
    | Maximum diff size (in characters) sent to AI.
    | Larger diffs will be truncated to avoid exceeding token limits.
    |
    */

    'max_diff_size' => env('GIT_AI_MAX_DIFF_SIZE', 15000),

    /*
    |--------------------------------------------------------------------------
    | Changelog
    |--------------------------------------------------------------------------
    |
    | Changelog generation settings.
    |
    */

    'changelog' => [

        // Changelog file path relative to project root
        'path' => 'CHANGELOG.md',

        // Include emojis in changelog section titles
        'with_emojis' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Git Hook
    |--------------------------------------------------------------------------
    |
    | Git hook settings for commit validation.
    |
    */

    'hook' => [

        // Whether the validation git hook is enabled
        'enabled' => false,

        // Whether to reject commits that don't follow Conventional Commits format
        // When false, only displays a warning
        'strict' => true,
    ],

];
