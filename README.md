# Laravel Git AI

**English** | [Português](README.pt-BR.md)

AI-powered Git workflow automation for Laravel. Generate smart commit messages, changelogs, and validate commits using Conventional Commits — powered by the Laravel AI SDK.

## Features

- **`git:commit`** — Generates commit messages from your staged changes using AI, following Conventional Commits
- **`git:changelog`** — Generates structured changelogs from your commit history
- **`git:setup`** — Interactive configuration wizard (language, provider, scopes, git hooks)
- **Multi-provider** — Works with Anthropic (Claude) and OpenAI (GPT)
- **Multi-language** — Commit messages in English, Portuguese, Spanish, and more
- **Git hook** — Optional commit-msg hook to reject non-conventional commits
- **Structured output** — AI responses are validated against a JSON schema, never free-form text

## Requirements

- PHP 8.4+
- Laravel 12+
- [Laravel AI SDK](https://laravel.com/docs/12.x/ai-sdk) (`laravel/ai`)
- An API key from Anthropic or OpenAI

## Installation

```bash
composer require tharlesamaro/laravel-git-ai
```

Publish the configuration file:

```bash
php artisan vendor:publish --tag=git-ai-config
```

Run the interactive setup:

```bash
php artisan git:setup
```

Add your AI provider API key to `.env`:

```env
# For Anthropic (default)
ANTHROPIC_API_KEY=your-api-key

# For OpenAI
OPENAI_API_KEY=your-api-key
```

## Usage

### Generate a commit message

Stage your changes and run:

```bash
php artisan git:commit
```

Or stage everything automatically:

```bash
php artisan git:commit --all
```

The command will:

1. Read your staged diff
2. Send it to the AI agent
3. Show you a commit message following Conventional Commits
4. Let you accept, edit, regenerate, or cancel

Example output:

```
Staged changes:
 src/Models/User.php | 12 ++++++---
 2 files changed, 8 insertions(+), 4 deletions(-)

Generated commit message:
  feat(auth): add email verification on registration

What would you like to do?
  ✅ Accept and commit
  ✏️  Edit the message
  🔄 Generate a new suggestion
  ❌ Cancel
```

### Generate a changelog

```bash
php artisan git:changelog
```

With options:

```bash
# From a specific tag
php artisan git:changelog --from=v1.0.0

# Between two references
php artisan git:changelog --from=v1.0.0 --to=v1.1.0

# With a version tag
php artisan git:changelog --tag=v1.2.0

# Preview without writing
php artisan git:changelog --dry-run
```

Example output in `CHANGELOG.md`:

```markdown
## [v1.2.0] - 2026-02-10

### ✨ Features

- Add email verification during user registration
- Implement password reset via SMS

### 🐛 Bug Fixes

- Resolve null pointer when loading user preferences
- Fix timezone handling in scheduled notifications

### 📚 Documentation

- Update API authentication guide with OAuth2 examples
```

### Interactive setup

```bash
php artisan git:setup
```

The wizard will ask you about:

- **AI provider** — Anthropic or OpenAI
- **Language** — For commit messages (English, Portuguese, Spanish, etc.)
- **Scopes** — Allowed scopes for your project (e.g., `auth`, `api`, `ui`)
- **Types** — Restrict which commit types are allowed
- **Git hook** — Install a commit-msg hook for validation

## Configuration

After publishing, edit `config/git-ai.php`:

```php
return [
    // AI provider: 'anthropic' or 'openai'
    'provider' => env('GIT_AI_PROVIDER', 'anthropic'),

    // AI model (null = provider default)
    'model' => env('GIT_AI_MODEL'),

    // Commit message language
    'language' => env('GIT_AI_LANGUAGE', 'en'),

    // Allowed scopes (empty = any scope)
    'scopes' => ['auth', 'api', 'ui', 'database'],

    // Allowed types (empty = all Conventional Commits types)
    'types' => [],

    // Max diff size sent to AI (in characters)
    'max_diff_size' => env('GIT_AI_MAX_DIFF_SIZE', 15000),

    // Changelog settings
    'changelog' => [
        'path' => 'CHANGELOG.md',
        'with_emojis' => true,
    ],

    // Git hook settings
    'hook' => [
        'enabled' => false,
        'strict' => true,
    ],
];
```

## Conventional Commits

This package follows the [Conventional Commits v1.0.0](https://www.conventionalcommits.org/en/v1.0.0/) specification:

```
<type>(<scope>): <description>

[optional body]

[optional footer(s)]
```

Supported types:

| Type | Description |
|------|-------------|
| `feat` | A new feature |
| `fix` | A bug fix |
| `docs` | Documentation changes |
| `style` | Code style changes (formatting, semicolons, etc.) |
| `refactor` | Code refactoring (no feature or fix) |
| `perf` | Performance improvements |
| `test` | Adding or fixing tests |
| `build` | Build system or dependency changes |
| `ci` | CI configuration changes |
| `chore` | Other changes (tooling, configs, etc.) |
| `revert` | Reverts a previous commit |

## Testing

```bash
composer test
```

This package uses [Pest PHP](https://pestphp.com/) for testing. To run with coverage:

```bash
composer test-coverage
```

## Contributing

Contributions are welcome! Please follow Conventional Commits for your commit messages.

1. Fork the repository
2. Create your feature branch (`git checkout -b feat/amazing-feature`)
3. Commit your changes (`php artisan git:commit` 😄)
4. Push to the branch (`git push origin feat/amazing-feature`)
5. Open a Pull Request

## License

The MIT License (MIT). See [LICENSE](LICENSE) for details.
