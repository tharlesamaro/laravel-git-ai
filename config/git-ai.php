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
    | Commit Message Settings
    |--------------------------------------------------------------------------
    |
    | Controls how commit message body and footers are handled.
    |
    */

    'commit' => [

        // Body behavior: 'auto' (AI decides), 'always' (AI must include), 'never' (stripped from output)
        'body' => env('GIT_AI_COMMIT_BODY', 'auto'),

        // Footer settings
        'footer' => [

            // Whether to include the BREAKING CHANGE footer when applicable
            'breaking_change' => true,

            // Whether to include a "Co-Authored-By" trailer in commit messages
            // Set to false to prevent AI attribution lines in commits
            'co_authored_by' => env('GIT_AI_CO_AUTHORED_BY', false),

            // Custom footer lines to append to every commit message
            // Example: ['Signed-off-by: Name <email@example.com>']
            'lines' => [],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Commit Templates
    |--------------------------------------------------------------------------
    |
    | Named presets that bundle body + footer settings.
    | A template overrides the 'commit' section values when selected.
    |
    | Built-in templates: 'minimal', 'detailed'
    | Custom templates can be defined here.
    |
    */

    'templates' => [

        // Default template to use (null = no template, use 'commit' settings directly)
        'default' => env('GIT_AI_TEMPLATE'),

        // Custom template definitions
        'presets' => [
            // 'my-team' => [
            //     'body' => 'always',
            //     'footer' => [
            //         'breaking_change' => true,
            //         'lines' => ['Signed-off-by: Team <team@example.com>'],
            //     ],
            // ],
        ],
    ],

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
