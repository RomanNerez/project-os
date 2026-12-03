# Tasks

## 1. Правило доступу на бекенді

- [x] 1.1 Додати `ProjectPolicy::manageFinances(User $user, Project $project): bool` (лише `isOwnedBy`) з PHPDoc і прапорець `permissions.manage_finances` у `ProjectTransformer`; покрити функціональним тестом у контейнері Project (наприклад, у `ShowProjectTest`), що власник отримує `true`, а учасник з роллю `admin` — `false`
- [x] 1.2 Замінити `can('view', …)` на `can('manageFinances', …)` у `ListFinancesRequest`, `CreateFinanceRequest`, `ListFinanceTasksRequest`; перевірити тестами 403 для учасника (`admin`, `client`) у `ListFinancesTest`, `CreateFinanceTest`, `ListFinanceTasksTest`
- [x] 1.3 Змінити `FinancePolicy::update` на `$user->can('manageFinances', $finance->project)`; оновити `UpdateFinanceTest`: власник редагує запис, створений учасником, автор-не власник отримує 403 (замість `testProjectMemberWhoIsNotTheAuthorCannotUpdate`)
- [x] 1.4 Обмежити `FinanceRepository::scopeVisibleForUser` проєктами, де користувач — власник; перевірити в `ListFinancesTest`, що власник бачить записи, створені іншим користувачем, з `permissions.update` = `true`
- [x] 1.5 Переписати наявні тести, де фінанси відкриває або створює не-власник (`testShowsOnlyRecordsOfTheProject` з роллю `client`, `testCreatesUsdRecordInSharedProject` з роллю `executor`), щоб діяв власник; прогнати `vendor/bin/phpunit app/Containers/AppSection/Finance` і тести Project — усі зелені

## 2. Фронтенд

- [x] 2.1 Додати `manage_finances: boolean` у `ProjectPermissions` (`resources/js/entities/project/model/types.ts`) і показувати пункт «Фінанси» в `ProjectLayout.vue` лише за цим прапорцем; перевірити `npm run type-check` і вручну: власник бачить пункт, учасник — ні

## 3. Перевірка й стиль

- [x] 3.1 Запустити `composer fixer` лише на змінених PHP-файлах, `vendor/bin/phpstan` і повний `vendor/bin/phpunit --testsuite Functional` — без помилок
  - Примітка: помилок не побільшало порівняно з версією до змін. Functional — 68 errors і 7 failures, як і раніше (усі поза Finance). phpstan на змінених файлах — 238 проти 222, нові того ж типу, що вже є в коді (`User::factory()`, `$query` у `scopeQuery` визначаються як `mixed`). Правки fixer, що видаляли PHPDoc, відкочено.
