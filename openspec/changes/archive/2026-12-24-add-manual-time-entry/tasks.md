# Tasks

## 1. Backend: створення завершеного запису

- [x] 1.1 Додати маршрут `UI/WEB/Routes/CreateTimeEntry.v1.private.php`: `POST projects/{project}/time-tracker/entries` з іменем `projects.time-tracker.store` і `auth:web`; перевірити `php artisan route:list --name=time-tracker`
- [x] 1.2 Створити `UI/WEB/Requests/CreateTimeEntryRequest.php`: `authorize()` через `can('view', project)`, правила `description`/`task_id` як у `StartTimeEntryRequest`, `started_at` (`required, date`), `stopped_at` (`required, date, after_or_equal:started_at`), `attributes()` і `messages()` українською; PHPDoc на всіх методах і властивостях
- [x] 1.3 Створити `Actions/CreateTimeEntryAction.php`: перевірка задачі через `FindVisibleTaskTask` і належність проєкту (інакше `ValidationException` на `task_id`), `description ?? task->title`, час через `startOfSecond()`, створення через `CreateTimeEntryTask` без зупинки запущеного таймера
- [x] 1.4 Створити `UI/WEB/Controllers/CreateTimeEntryController.php` (invokable, `RedirectResponse` `back()`), як `StartTimeEntryController`
- [x] 1.5 Додати функціональні тести в `Tests/Functional/WEB/TimeTrackerTest.php` (`#[CoversClass(CreateTimeEntryController::class)]`): створення довільного запису з точним періодом; запис задачі отримує назву задачі; запущений таймер не зупиняється; запис нульової тривалості; помилки валідації (без часу, `stopped_at` раніше `started_at`, без назви й задачі); задача іншого проєкту; чужий проєкт — 403. Перевірити: `vendor/bin/phpunit --filter TimeTrackerTest` у тестовому стеку проходить
- [x] 1.6 Запустити `vendor/bin/php-cs-fixer fix` лише на нових/змінених файлах і `vendor/bin/phpstan` — без нових помилок
- [x] 1.7 Регенерувати `resources/js/ziggy.js` / `ziggy.d.ts` (`php artisan ziggy:generate`) і перевірити, що в них є `projects.time-tracker.store`

## 2. Frontend: модель і складання періоду

- [x] 2.1 У `lib/composeRange.ts` виділити чисту функцію `composeNewRange(date, start, stop)` (секунди `0`, кінець < початку → наступний день, рівний — ні) і перевикористати спільні хелпери в `composeRange`; перевірити, що редагування в рядку працює як раніше і `npm run type-check` проходить
- [x] 2.2 У `model/types.ts` додати `TIME_TRACKER_INPUT` (`TIMER` | `MANUAL`) і розширити `TimeEntryDraft` / `emptyTimeEntryDraft` полями `date` (сьогодні), `start`, `stop` (порожні)
- [x] 2.3 У `model/useTimeTracker.ts` додати `inputMode` і дію `add(projectId)`: payload з `composeNewRange` (порожні поля → `null`), `post(route('projects.time-tracker.store', …))`, `onSuccess` скидає назву й задачу, час заповнює поточним, день лишає; при перемиканні в ручний режим поля часу заповнюються поточним часом; `start` не надсилає нові поля; перевірити `npm run type-check`

## 3. Frontend: UI форми

- [x] 3.1 У `ui/TimeEntryTimeRange.vue` підтримати порожнє значення часу (`toTime('')` → `null`) без зміни поведінки рядка; перевірити вручну, що редагування часу й дня в рядку працює
- [x] 3.2 У `ui/TimeTrackerForm.vue` додати стовпчик із двох кнопок-іконок праворуч від кнопки сабміту (`pi pi-clock` «Таймер», іконка ручного додавання «Додати вручну», `aria-label`, `aria-pressed`, виділення активної); перевірити у браузері вигляд і перемикання
- [x] 3.3 Приховувати кнопки режимів, поки таймер запущено, і повертати форму в режим таймера при його запуску; у ручному режимі показувати поля чернетки, `TimeEntryTimeRange` замість лічильника з помилками `started_at`/`stopped_at` під полями, кнопку «Додати» (`pi pi-plus`) замість «Старт/Стоп»; `submit()` вибирає `add`/`start`/`stop`; перевірити у браузері: додавання довільного запису й запису задачі, запис через північ (23:00–01:00), вибір іншого дня, поля часу заповнені поточним часом, рівні початок і кінець дають запис 00:00, помилки українською (зокрема старт і редагування в рядку), кнопки режимів зникають при запущеному таймері, форма очищається (час — поточний) і лишається в ручному режимі
- [x] 3.4 Запустити `npm run type-check` і `npm run build` — без помилок

## Workflow follow-up

- Після рев'ю заархівувати зміну (`openspec-archive-change`) і перевірити, що `openspec/specs/time-entry-manual-create/spec.md` створено.
