# Design

## Context

- Форма трекера (`resources/js/pages/time-tracker/ui/TimeTrackerForm.vue`) має перемикач «Задача / Довільна назва» (`TIME_TRACKER_MODE`), поле назви або `TaskSelect`, лічильник `formatDuration(elapsed)` і кнопку «Старт/Стоп». Стан форми й запити — у `model/useTimeTracker.ts` (`useForm<TimeEntryDraft>`, `start`, `stop`).
- Запис створюється лише через `POST projects/{project}/time-tracker/start` (`StartTimeEntryAction`): перевіряє задачу через `FindVisibleTaskTask` і належність до проєкту, зупиняє запущений таймер (`StopRunningTimeEntriesTask`) і створює запис через `CreateTimeEntryTask` з `stopped_at = null`.
- Редагування в рядку вже має компонент `ui/TimeEntryTimeRange.vue` (два `DatePicker time-only` + іконка календаря з `Popover`) і `lib/composeRange.ts`, який складає період із дня й `HH:mm` з правилом «кінець ≤ початку → наступного дня». `composeRange` прив'язаний до існуючого `TimeEntry` (зберігає секунди оригіналу).
- `UpdateTimeEntryRequest` уже валідує `started_at`/`stopped_at` як `date`, `after:started_at`, з українськими назвами атрибутів.

## Goals / Non-Goals

**Goals:**
- Окремий серверний ендпоінт для створення завершеного запису, що не чіпає запущений таймер.
- Мінімальні зміни у фронтенді: розширити наявну форму, перевикористати `TimeEntryTimeRange` і логіку переходу через північ.

**Non-Goals:**
- Редагування тривалості в ручному режимі (є в рядку після додавання).
- Заборона перетину з іншими записами чи майбутнього часу — зараз її немає й у редагуванні в рядку.
- Запам'ятовування вибраного режиму між візитами.

## Decisions

### 1. Новий маршрут `projects.time-tracker.store`, а не параметр у `start`
`POST projects/{project}/time-tracker/entries` → `CreateTimeEntryController` → `CreateTimeEntryAction` → `CreateTimeEntryTask`. REST-шлях збігається з наявними `entries/{id}` (update/destroy).
Альтернатива — додати `started_at`/`stopped_at` у `StartTimeEntryRequest` і гілку в `StartTimeEntryAction`: змішує «запустити таймер» (з зупинкою поточного) і «створити готовий запис», ускладнює валідацію (`required_with`) і тести. Окремий ендпоінт простіший і не змінює поведінку старту.

### 2. Валідація в `CreateTimeEntryRequest`
Правила: `description` / `task_id` — як у `StartTimeEntryRequest` (`required_without` одне одного); `started_at` — `required, date`; `stopped_at` — `required, date, after_or_equal:started_at` (дозволено запис нульової тривалості). Повідомлення — українською в `messages()`, як в `InviteUserRequest`. `attributes()` — як в `UpdateTimeEntryRequest` («назва», «початок», «кінець») плюс «задача». `authorize()` — `can('view', project)`, як у старті й оновленні.

### 3. Перевірка задачі в `CreateTimeEntryAction`
Та сама логіка, що в `StartTimeEntryAction`: `FindVisibleTaskTask::run($taskId, $userId)`, задача має належати проєкту з URL, інакше `ValidationException` на `task_id` («Задачу не знайдено.»); `description ?? $task->title`. Дублювання — кілька рядків; виносити в окремий Task варто лише якщо з'явиться третій споживач. Без `DB::transaction` і без `StopRunningTimeEntriesTask`. Час обрізається до секунд (`Carbon::parse(...)->startOfSecond()`), часовий пояс — як у наявному оновленні (клієнт надсилає ISO у UTC).

### 4. Період складає клієнт
Фронтенд надсилає готові `started_at`/`stopped_at` у ISO, як і редагування в рядку; перехід через північ вирішує клієнт, бо лише він знає локальний часовий пояс користувача. Для цього з `composeRange.ts` виділяється чиста функція (напр. `composeNewRange(date, start, stop)`), яка складає час на вибраний день із секундами `0` і переносить кінець на наступний день, якщо він < початку (рівний не переноситься: чернетка «зараз - зараз» стає записом 00:00, а не на 24 години); `composeRange` перевикористовує її внутрішні хелпери. Сервер лише перевіряє `after_or_equal:started_at`.

### 5. Режим вводу окремо від режиму назви
У `model/types.ts` — новий `TIME_TRACKER_INPUT` (`TIMER` | `MANUAL`), незалежний від `TIME_TRACKER_MODE` (задача/назва). У `useTimeTracker` — `inputMode` ref і дія `add(projectId)`: `form.transform(...)` додає `started_at`/`stopped_at` з `composeNewRange`, `post(route('projects.time-tracker.store', { project }))`, `onSuccess` скидає `description`, `task_id` і заповнює `start`/`stop` поточним часом, день лишає. Поточний час підставляється й при перемиканні `inputMode` у `MANUAL`. Чернетка `TimeEntryDraft` розширюється полями `date: Date`, `start: string`, `stop: string`. Порожні поля часу → у payload `started_at`/`stopped_at = null`, тож помилку «обов'язкове» повертає сервер (одне джерело валідації).

### 6. UI форми
- Кнопки режимів — два `Button` `text`/`size="small"` з `pi pi-clock` і `pi pi-pencil` (або `pi pi-plus-circle`) у `flex flex-col` праворуч від кнопки «Старт/Додати»; активна — без `text` / з `severity="primary"`, неактивна — `severity="secondary"`; `aria-label` «Таймер» / «Додати вручну», `aria-pressed`.
- Поки таймер запущено, кнопки режимів приховані, а `inputMode` примусово повертається в `TIMER` (watch на `isRunning`, зокрема при відновленні запису з рядка). Ручний режим доступний лише без запущеного таймера; в режимі таймера поведінка без змін. Сервер при цьому таймер не чіпає.
- Замість лічильника — `TimeEntryTimeRange` з `v-model:date/start/stop`. Компонент зараз очікує непорожні `HH:mm` (`toTime('')` дає `Invalid Date`) і викликає `save` на blur/Enter. Зміни: `toTime` повертає `null` для порожнього рядка; подія `save` у формі ігнорується (`pickDay` емітить `save` — у ручному режимі нічого не робить); Enter у полі сабмітить форму природно, бо поле всередині `<form>`. Помилки `started_at`/`stopped_at` показуються під полями.
- Кнопка сабміту: у ручному режимі `label="Додати"`, `icon="pi pi-plus"`, `severity="primary"`; `submit()` вибирає `add` / `start` / `stop` за `inputMode` і `isRunning`.

## Risks / Trade-offs

- [Зміни в `TimeEntryTimeRange` можуть зачепити редагування в рядку] → зміни лише адитивні (порожнє значення), рядок завжди передає непорожні час; перевірити рядок вручну після зміни.
- [Дублювання перевірки задачі між Start і Create] → свідомо, кілька рядків; винести в Task, якщо логіка ускладниться.
- [Клієнт і сервер у різних часових поясах] → клієнт надсилає ISO з поясом, як і в редагуванні в рядку; групування списку за днем уже працює на тих самих даних.
