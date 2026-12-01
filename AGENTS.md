# AGENTS.md

Guidance for AI coding agents (Codex, Cursor, Claude Code, etc.) working in this repository.

## Stack

Project OS is a project/task management app built on **Apiato 13** (Laravel, Porto SAP architecture) with an **Inertia v3 + Vue 3 + TypeScript** frontend (PrimeVue 5, Tailwind 3, Tiptap). PostgreSQL 16, Redis, Passport (OAuth2), spatie/laravel-permission, spatie/laravel-medialibrary, Ziggy for named routes in JS, and LLPhant for the AI agent.

## Commands

Everything runs in Docker. The dev stack is `app` (php-fpm + node), `nginx` (http://localhost:8000), `db` (Postgres on 127.0.0.1:5433), `redis`, `supervisor` (queue workers + scheduler), `mailhog` (UI on :8025).

```bash
make local-up / make local-down          # start/stop dev stack
docker compose exec app php artisan ...  # artisan inside the app container
docker compose exec app npm run dev      # Vite dev server (port 5173)
npm run build                            # production asset build
npm run type-check                       # vue-tsc --noEmit
make migrate                             # php artisan migrate --force
make optimize                            # php artisan optimize:clear
make seed-projects / seed-tasks PROJECT=<id> / seed-comments PROJECT=<id> / seed-media PROJECT=<id>  # dev data, see README.md
php artisan ziggy:generate               # regenerate resources/js/ziggy.js after adding/renaming routes
```

### Tests

Tests run in a separate Docker stack (`docker-compose.testing.yml`, project `project-os-testing`) against a tmpfs Postgres (`db.testing`). `.env.testing` is mounted as the container's `.env` (copy from `.env.testing.example`).

```bash
make testing-up        # start testing stack (first time: make testing-build)
make testing-bash      # shell into app.testing, then:
vendor/bin/phpunit                                   # all suites
vendor/bin/phpunit --testsuite Functional            # suites: Unit, Functional, Ship-Unit
vendor/bin/phpunit --filter testFiltersByPartialTitleMatch
vendor/bin/phpunit app/Containers/AppSection/Project/Tests/Functional/WEB/ListProjectsTest.php
vendor/bin/paratest                                  # parallel run
```

Note: `make testing-down` currently runs `up -d` (Makefile bug) — use `docker compose -f docker-compose.testing.yml -p project-os-testing down` to stop it.

Test discovery (phpunit.xml): `app/Containers/*/*/Tests/{Unit,Functional}`, `app/Ship/Tests/Unit`, `tests/Unit`. Each container has its own `Tests/` base classes (`ContainerTestCase`, `UnitTestCase`, `FunctionalTestCase`, `WebTestCase`/`ApiTestCase`); new tests must be Functional (see Coding rules), extend the container's base and use `#[CoversClass(...)]`.

### Static analysis / style

```bash
composer fixer          # php-cs-fixer (@Symfony + rules in .php-cs-fixer.dist.php), app/ only
vendor/bin/phpstan      # level max, strict rules + larastan + safe-rule; cache in phpstan_cache/
vendor/bin/psalm
```

## Coding rules

- **Tests: functional only.** Write new tests only as Functional tests (`Tests/Functional/{WEB,API}`, extending the container's `WebTestCase`/`ApiTestCase`/`FunctionalTestCase`). Do not add Unit tests.
- **PHPDoc on every method and property.** Each method gets `@param` for every parameter and `@return`; each property gets `@var`. Types only — no descriptions, summaries or extra comments:

```php
/** @var array<string, string> */
protected array $fieldSearchable = [];

/**
 * @param int $projectId
 * @param array<string, mixed> $data
 * @return Task
 */
public function run(int $projectId, array $data): Task
```

## Backend architecture (Porto)

- `app/Ship/` — shared kernel: `Parents/*` base classes every container class must extend (`Parents\Actions\Action`, `Parents\Tasks\Task`, `Parents\Controllers\WebController`, `Parents\Requests\Request`, `Parents\Repositories\Repository`, ...), reusable Criteria, `HandleInertiaRequests` middleware (shares `auth.user`), `PaginatorScrollMetadata`, seeders, Ship-level migrations.
- `app/Containers/{Section}/{Container}/` — feature modules. Sections: `AppSection` (Authentication, Authorization, User, Project, Task, Comment, Media, TimeEntry) and `Integration` (AiAgent). Each container's `composer.json` is merged into the root via wikimedia/composer-merge-plugin.
- Apiato auto-discovers per-container `Configs/`, `Data/Migrations/`, `Data/Seeders/`, `Providers/`, and `UI/{WEB,API}/Routes/*.php` — no central registration needed. Config key = file name (e.g. `config('appSection-task.…')`, `config('integration-aiAgent.…')`).

### Request flow

`UI/WEB/Routes/<Name>.v1.private.php` → invokable `UI/WEB/Controllers/<Name>Controller` → `Actions/<Name>Action::run($request)` → one or more `Tasks/*Task::run(...)` → `Data/Repositories/*Repository` (l5-repository).

- Controllers are thin: call an Action, transform with **Fractal transformers that live in `UI/API/Transformers`** even for web pages (`fractal($data, new XTransformer())->parseIncludes([...])->toArray()`), then `Inertia::render('<page-name>', [...])`. Mutating controllers typically redirect back.
- Actions orchestrate and may call Actions/Tasks from other containers (e.g. `ListTasksController` uses `Project\Actions\ListAllProjectsAction`). Tasks do single units of work against a repository.
- Authorization: Request `authorize()` calls `$this->user()->can(...)` against container Policies (`Project/Policies/ProjectPolicy`, `ProjectMemberPolicy` — the latter registered via `Gate::policy` in `ProjectServiceProvider`; both extend `BasePolicy` with owner/admin checks). Transformers expose the same checks to the UI as a permissions object (see `ProjectTransformer`: `update`, `delete`, `manage_members`), so the frontend decides what to show from these flags instead of duplicating the rules.
- Visibility scoping lives in repositories (e.g. `TaskRepository::scopeVisibleForUser` — tasks in projects the user owns/is a member of, or project-less tasks they created/are assigned).

### Filtering & infinite scroll pattern

- List filters use l5-repository request criteria: declare `$fieldSearchable` on the repository (e.g. `'title' => 'ilike'`, `'status' => 'in'`) and call `->addRequestCriteria()` in the Task. The frontend builds l5-repository `search` params (`field:value;field:value`, joined by `searchJoin`) in `resources/js/shared/lib/search-param.ts`, with generic query helpers in `query.ts`.
- Paginated lists are returned with `Inertia::paginatedScroll($transformed, $paginator)` and consumed on the client with Inertia's `<InfiniteScroll>` component (see `pages/tasks/ui/TasksPage.vue`).

### AI agent (Integration/AiAgent)

`SendChatMessageAction` stores the user message plus a `PENDING` assistant message, then dispatches `RunAiAgentJob` (queue) which runs the LLM via LLPhant. Provider is chosen by `LLPHANT_PROVIDER` (openrouter default, openai, gemini) in `Configs/integration-aiAgent.php`. Agent tools extend `Tools/BaseTool` and must be registered in that config's `tools` array.

## Frontend architecture (Feature-Sliced Design)

`resources/js/` with `@` aliased to it. Layers (import only downward): `app` → `pages` → `widgets` → `features` → `entities` → `shared`. Each slice exposes a public API via `index.ts` and has `ui/`, `model/`, `api/` segments as needed.

- Inertia page resolution: `Inertia::render('tasks')` loads `resources/js/pages/tasks/index.ts` (its default export is the page component). Page names in controllers must match `pages/*` directory names.
- PrimeVue components are auto-imported (`unplugin-vue-components`; types in `components.d.ts`) — don't import them manually.
- Named routes use Ziggy's `route()` (`@routes` in `resources/views/app.blade.php`; types in `ziggy.d.ts`).

## Agent skills

Skills live in `.agents/skills/` (source of truth). `.claude/skills/` contains only symlinks to them — never create real directories there. After adding a skill run `make skills-link`; update Laravel Boost skills with `make boost-update` (Boost writes to `.agents/skills` via `config/boost.php`, then the links are refreshed).

## OpenSpec workflow

Feature work is spec-driven via OpenSpec (`openspec/`): current specs in `openspec/specs/<capability>/`, completed changes in `openspec/changes/archive/`. Use the `openspec` CLI (v2.2+) and the OpenSpec skills in `.agents/skills/` (`openspec` as the entry point, plus `openspec-propose`, `openspec-apply-change`, `openspec-archive-change`, `openspec-sync-specs`, `openspec-update-change`, `openspec-explore`) for the propose → apply → archive/sync flow when asked to plan or implement a change. There are no `/opsx:*` commands anymore — OpenSpec 2.x is skills-only. Update with `npm i -g @fission-ai/openspec@latest && openspec update`.

- **Language: all OpenSpec artifacts (proposal, design, specs, tasks) are written in Ukrainian.** Keep only the format elements the validator parses in English: section headers (`## Why`, `## What Changes`, `## ADDED/MODIFIED/REMOVED/RENAMED Requirements`, `### Requirement:`, `#### Scenario:`), the keywords `SHALL`/`MUST` and `GIVEN`/`WHEN`/`THEN`/`AND`, plus code, class/file/route names. Example: `Система SHALL показувати …`. Rules are in `openspec/config.yaml`. Run `openspec validate --all` after editing specs.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## Testing

- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

=== spatie/laravel-activitylog/core rules ===

## Activitylog

- `spatie/laravel-activitylog` logs model events and manual activities to a database table, with subjects, causers, tracked attribute changes, and custom properties.
- Always activate the `activitylog-development` skill when working with activity logging or any code that uses the `LogsActivity`, `CausesActivity`, or `HasActivity` traits, `LogOptions`, the `Activity` model, or the `activity()` helper.
- If the skill is unavailable, read `vendor/spatie/laravel-activitylog/resources/boost/skills/activitylog-development/SKILL.md` before making changes.

=== spatie/laravel-medialibrary/core rules ===

## Media Library

- `spatie/laravel-medialibrary` associates files with Eloquent models, with support for collections, conversions, and responsive images.
- Always activate the `medialibrary-development` skill when working with media uploads, conversions, collections, responsive images, or any code that uses the `HasMedia` interface or `InteractsWithMedia` trait.

</laravel-boost-guidelines>
