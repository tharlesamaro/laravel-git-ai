# Laravel Git AI

[![Versão no Packagist](https://img.shields.io/packagist/v/tharlesamaro/laravel-git-ai.svg?style=flat-square)](https://packagist.org/packages/tharlesamaro/laravel-git-ai)
[![Total de Downloads](https://img.shields.io/packagist/dt/tharlesamaro/laravel-git-ai.svg?style=flat-square)](https://packagist.org/packages/tharlesamaro/laravel-git-ai)

[English](README.md) | **Português**

Automação de workflow Git com IA para Laravel. Gere mensagens de commit inteligentes, changelogs automáticos e valide commits usando Conventional Commits — powered by Laravel AI SDK.

## Funcionalidades

- **`git:commit`** — Gera mensagens de commit a partir das suas mudanças em stage usando IA, seguindo Conventional Commits
- **`git:changelog`** — Gera changelogs estruturados do seu histórico de commits
- **`git:setup`** — Wizard de configuração interativo (idioma, provider, escopos, git hooks)
- **Multi-provider** — Funciona com Anthropic (Claude) e OpenAI (GPT)
- **Multi-idioma** — Mensagens de commit em português, inglês, espanhol e mais
- **Git hook** — Git hook opcional (commit-msg) para rejeitar commits não-convencionais
- **Saída estruturada** — Respostas da IA validadas contra um JSON schema, nunca texto livre

## Requisitos

- PHP 8.4+
- Laravel 12+
- [Laravel AI SDK](https://laravel.com/docs/12.x/ai-sdk) (`laravel/ai`)
- Uma chave de API da Anthropic ou OpenAI

## Instalação

Instale o pacote via Composer:

```bash
composer require tharlesamaro/laravel-git-ai
```

Publique o arquivo de configuração:

```bash
php artisan vendor:publish --tag=git-ai-config
```

Execute o wizard de configuração interativo:

```bash
php artisan git:setup
```

Adicione sua chave de API do provedor de IA no `.env`:

```env
# Para Anthropic (padrão)
ANTHROPIC_API_KEY=sua-chave-api

# Para OpenAI
OPENAI_API_KEY=sua-chave-api
```

## Uso

### Gerar mensagem de commit

Adicione suas mudanças ao stage e execute:

```bash
php artisan git:commit
```

Ou adicione tudo automaticamente ao stage:

```bash
php artisan git:commit --all
```

O comando irá:

1. Ler o diff das suas mudanças em stage
2. Enviar para o agente de IA
3. Mostrar uma mensagem de commit seguindo Conventional Commits
4. Permitir que você aceite, edite, regenere ou cancele

Exemplo de saída:

```
Mudanças em stage:
 src/Models/User.php | 12 ++++++---
 2 arquivos alterados, 8 inserções(+), 4 exclusões(-)

Mensagem de commit gerada:
  feat(auth): adicionar verificação de email no registro

O que você gostaria de fazer?
  ✅ Aceitar e fazer commit
  ✏️  Editar a mensagem
  🔄 Gerar nova sugestão
  ❌ Cancelar
```

### Gerar changelog

```bash
php artisan git:changelog
```

Com opções:

```bash
# A partir de uma tag específica
php artisan git:changelog --from=v1.0.0

# Entre duas referências
php artisan git:changelog --from=v1.0.0 --to=v1.1.0

# Com uma tag de versão
php artisan git:changelog --tag=v1.2.0

# Preview sem escrever no arquivo
php artisan git:changelog --dry-run
```

Exemplo de saída no `CHANGELOG.md`:

```markdown
## [v1.2.0] - 2026-02-10

### ✨ Funcionalidades

- Adicionar verificação de email durante registro de usuário
- Implementar redefinição de senha via SMS

### 🐛 Correções

- Resolver null pointer ao carregar preferências do usuário
- Corrigir tratamento de fuso horário em notificações agendadas

### 📚 Documentação

- Atualizar guia de autenticação da API com exemplos OAuth2
```

### Configuração interativa

```bash
php artisan git:setup
```

O wizard irá perguntar sobre:

- **Provider de IA** — Anthropic ou OpenAI
- **Idioma** — Para mensagens de commit (português, inglês, espanhol, etc.)
- **Escopos** — Escopos permitidos para seu projeto (ex: `auth`, `api`, `ui`)
- **Tipos** — Restringir quais tipos de commit são permitidos
- **Git hook** — Instalar um hook commit-msg para validação

## Configuração

Após publicar, edite `config/git-ai.php`:

```php
return [
    // Provider de IA: 'anthropic' ou 'openai'
    'provider' => env('GIT_AI_PROVIDER', 'anthropic'),

    // Modelo de IA (null = padrão do provider)
    'model' => env('GIT_AI_MODEL'),

    // Idioma das mensagens de commit
    'language' => env('GIT_AI_LANGUAGE', 'pt-BR'),

    // Escopos permitidos (vazio = qualquer escopo)
    'scopes' => ['auth', 'api', 'ui', 'database'],

    // Tipos permitidos (vazio = todos os tipos Conventional Commits)
    'types' => [],

    // Tamanho máximo do diff enviado à IA (em caracteres)
    'max_diff_size' => env('GIT_AI_MAX_DIFF_SIZE', 15000),

    // Configurações do changelog
    'changelog' => [
        'path' => 'CHANGELOG.md',
        'with_emojis' => true,
    ],

    // Configurações do git hook
    'hook' => [
        'enabled' => false,
        'strict' => true,
    ],
];
```

## Conventional Commits

Este pacote segue a especificação [Conventional Commits v1.0.0](https://www.conventionalcommits.org/pt-br/v1.0.0/):

```
<tipo>(<escopo>): <descrição>

[corpo opcional]

[rodapé(s) opcional(is)]
```

Tipos suportados:

| Tipo | Descrição |
|------|-----------|
| `feat` | Uma nova funcionalidade |
| `fix` | Correção de bug |
| `docs` | Mudanças na documentação |
| `style` | Mudanças de estilo de código (formatação, ponto e vírgula, etc.) |
| `refactor` | Refatoração de código (sem funcionalidade ou correção) |
| `perf` | Melhorias de performance |
| `test` | Adição ou correção de testes |
| `build` | Mudanças no sistema de build ou dependências |
| `ci` | Mudanças na configuração de CI |
| `chore` | Outras mudanças (ferramentas, configs, etc.) |
| `revert` | Reverte um commit anterior |

## Testes

Execute a suite de testes:

```bash
composer test
```

Este pacote usa [Pest PHP](https://pestphp.com/) para testes. Para executar com coverage:

```bash
composer test-coverage
```

## Contribuindo

Contribuições são bem-vindas! Por favor, siga Conventional Commits para suas mensagens de commit.

1. Fork o repositório
2. Crie sua branch de feature (`git checkout -b feat/funcionalidade-incrivel`)
3. Faça commit das suas mudanças (`php artisan git:commit` 😄)
4. Faça push para a branch (`git push origin feat/funcionalidade-incrivel`)
5. Abra um Pull Request

## Licença

Licença MIT (MIT). Veja o arquivo [LICENSE](LICENSE) para mais detalhes.
