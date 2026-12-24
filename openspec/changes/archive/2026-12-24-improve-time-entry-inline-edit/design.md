# Design

## Context

Мотивація описана в proposal.md (Why), вимоги в `specs/time-entry-editing/spec.md`.

Що є зараз:
- Сторінку `pages/time-tracker` складено з віджетів `widgets/time-tracker` (`TimeTracker.vue`) і `widgets/time-entry-list` (`TimeEntryList.vue`), а модалка редагування живе у `features/time-entry-edit`. Усі три слайси використовує лише сторінка трекера.
- `entities/time-entry/ui/TimeEntryRow.vue` показує діапазон текстом (`formatTimeOfDay` із секундами) і має emits `edit`/`delete`. `useTimeEntryUpdate` (сутність) і `TimeEntryEditModal` (фіча) редагують запис через `DatePicker showTime`.
- `entities/time-entry/api/timeEntryRoutes.ts` використовують `useTimeTracker` і `deleteTimeEntry` у сутності, `useTimeEntryUpdate` та `widgets/project-layout/ui/ProjectLayout.vue` (`index`). Маршрути `projects.time-tracker.*` уже є в `ziggy.js`.
- Поза трекером з `entities/time-entry` імпортують лише типи (`TimeEntryIncludes` у `pages/tasks`, `pages/project`, `features/finance-form`, `widgets/task-edit-form-modal`; `TimeEntry`) і `TaskTimeEntryRow` (`widgets/task-edit-form-modal`). `TimeEntryRow`, `useTimeTracker`/`deleteTimeEntry`, `useElapsedSeconds`, `TIME_TRACKER_MODE*`, `TimeEntryDraft`/`emptyTimeEntryDraft` використовує тільки трекер.
- `widgets/project-layout` обгортають у шаблоні 5 сторінок проєкту: `project`, `tasks`, `project-members`, `finances`, `time-tracker`. Чотири з них передають слот `#actions`, трекер його не використовує.
- Inertia 3.6: `createInertiaApp({ layout: (name, page) => … })` призначає лейаут ззовні сторінки. `setLayoutProps({...})` зі сторінки передає лейауту пропси, а типи цих пропсів задаються через `declare module '@inertiajs/core' { interface InertiaConfig { layoutProps } }`.
- Бекенд (`UpdateTimeEntryRequest`): `started_at` і `stopped_at` обов'язкові, `stopped_at` має бути `after:started_at`, `description` надсилається за потреби. Контролер повертає `back()`, тож проп `entries` перезавантажується, а тривалість і групи днів перераховуються.

## Goals / Non-Goals

**Goals:**
- Inline-редагування часу, дня й назви в рядку без діалогу.
- Принцип FSD «спершу сторінка»: код, який використовує одна сторінка, живе в ній. Це стосується й `entities/time-entry`: там лишається тільки те, що імпортують інші слайси. Нових `features`/`widgets` не створюємо.
- Перший лейаут у шарі `app` (лейаут проєкту) і переведення на нього сторінки трекера.
- Маршрути time-tracker у зачеплених файлах беруться з `route()`.

**Non-Goals:**
- Переведення інших 4 сторінок проєкту на app-лейаут (окремий наступний крок, див. Migration Plan).
- Перенесення коду `widgets/project-layout` в `app` у цій зміні.
- Зміни бекенду, API чи валідації. Редагування запущеного запису. Точність до секунд у полях.

## Decisions

### 1. Лейаут проєкту в `app/layouts`
Структура:
- `app/layouts/ProjectLayout.vue` — тонка обгортка: приймає `title`, `description`, `breadcrumbs` як пропси (їх заповнює `setLayoutProps`) і рендерить `widgets/project-layout` `ProjectLayout` з дефолтним слотом.
- `app/layouts/index.ts` — `resolveLayout(name: string)`, який повертає `ProjectLayout` для сторінок зі списку `PROJECT_LAYOUT_PAGES = ['time-tracker']`, інакше `undefined` (сторінка без лейаута, як зараз).
- `app/index.ts` — `createInertiaApp({ …, layout: resolveLayout })`.
- `app/types/inertia.d.ts` — augmentation `InertiaConfig.layoutProps` (`title?: string; description?: string; breadcrumbs?: BreadcrumbItem[]`, тип з `@/shared/types`), щоб `setLayoutProps` на сторінці був типізований без імпорту з `app`.

Чому обгортка, а не перенесення коду віджета в `app`. Інші 4 сторінки поки імпортують `widgets/project-layout`, а `widgets` не може імпортувати з `app`. Якщо перенести код зараз, його доведеться дублювати. Обгортка дає одне джерело розмітки, а коли всі сторінки перейдуть на app-лейаут, вміст віджета переїде в `app/layouts/project/` і віджет видалиться.

Чому лейаут призначається в `resolveLayout`, а не через `defineOptions({ layout })` на сторінці: інакше сторінка імпортувала б з `app`, тобто вгору за шарами.

Альтернатива: одразу перевести всі 5 сторінок. Відкинуто, бо слот `#actions` не передається через `setLayoutProps`, і для чотирьох сторінок треба окремо вирішувати, де будуть дії (у тілі сторінки чи через `Teleport` у хедер). Це окрема зміна.

### 2. Сторінка трекера поглинає віджети, фічу й частину сутності
Нова структура `pages/time-tracker/`:
- `index.ts` — без змін (default export сторінки).
- `ui/TimeTrackerPage.vue` — `Head` + `setLayoutProps({ title, description, breadcrumbs })`, без обгортки `ProjectLayout`. Вміст: `<TimeTrackerForm>` і `<TimeEntryList>`.
- `ui/TimeTrackerForm.vue` — колишній `widgets/time-tracker/ui/TimeTracker.vue` (назва змінена, щоб не плутати зі сторінкою).
- `ui/TimeEntryList.vue` — колишній `widgets/time-entry-list/ui/TimeEntryList.vue` без модалки.
- `ui/TimeEntryRow.vue` — колишній `entities/time-entry/ui/TimeEntryRow.vue`, тепер разом з inline-редагуванням (п. 4).
- `ui/TimeEntryTimeRange.vue`, `ui/TimeEntryDescriptionField.vue`, `ui/TimeEntryDurationField.vue` — контроли рядка (п. 5).
- `model/types.ts` — `TIME_TRACKER_MODE`, `TIME_TRACKER_MODE_OPTIONS`, `TimeTrackerMode`, `TimeEntryDraft`, `emptyTimeEntryDraft` (з `entities/time-entry/model/types.ts`).
- `model/useTimeTracker.ts` — start/stop і `deleteTimeEntry` (з сутності) на `route()`.
- `model/useElapsedSeconds.ts` — без змін, з сутності.
- `model/useTimeEntryInlineForm.ts` — форма одного запису (п. 3).
- `lib/composeRange.ts`, `lib/parseDuration.ts` — чисті функції обчислення дат і тривалості (п. 3).

Видаляються `widgets/time-tracker`, `widgets/time-entry-list` і `features/time-entry-edit`, а з сутності `ui/TimeEntryRow.vue`, `model/useTimeTracker.ts`, `model/useElapsedSeconds.ts`, `model/useTimeEntryUpdate.ts` і `api/timeEntryRoutes.ts`. Сегменти `ui`/`model`/`lib` відповідають тим, що вже є в `pages/tasks`, `pages/project`, `pages/finances`.

У `entities/time-entry` лишаються `model/types.ts` (`TimeEntry`, `TimeEntryID`, `TimeEntryTask`, `TimeEntryIncludes`) і `ui/TaskTimeEntryRow.vue`. `index.ts` експортує тільки їх.

### 3. Одна форма на запис і обчислення дат
`useTimeEntryInlineForm(projectId, entry)` створює `useForm` з полями `date: Date`, `start: 'HH:mm'`, `stop: 'HH:mm'`, `duration: 'HH:MM:SS'`, `description`. Кожне збереження шле повний payload (`started_at`, `stopped_at` і `description`, якщо запис без задачі) на `PATCH route('projects.time-tracker.update', { project, id })` з `preserveScroll`/`preserveState`. Payload повний, бо бекенд вимагає обидві дати.

Окремий `useForm` на поле, як у `useTaskFieldForm`, відкинуто, бо поля часу взаємозалежні.

`composeRange(date, start, stop, entry)`:
- `started_at` = дата + `start`. Секунди беруться з оригіналу, якщо `start` не змінився, інакше `00`. Те саме для `stopped_at`.
- Якщо змінено лише дату, а `start` і `stop` ті самі, кінець зберігає свій зсув у днях від початку. Тому нічний запис після зміни дати знову закінчується наступного дня, а запис довший за 24 год не змінюється, коли користувач лише фокусується на полі й виходить із нього.
- Інакше, якщо `stopped_at <= started_at`, до кінця додається 1 день (запис через північ).
- Час локальний (як у `toDayKey`), на сервер іде `toISOString()`.

Тривалість: якщо поле `duration` змінено, `stopped_at` = обчислений `started_at` + тривалість у секундах (`lib/parseDuration.ts`, суворий формат `HH:MM:SS`: хвилини й секунди рівно по дві цифри, години від 1 до 3 цифр, тож можна більше за 24). Так можна задати запис довший за 24 год і точні секунди кінця. Некоректне або нульове значення не надсилається: поле мовчки повертається до збереженого, без повідомлення. Поле стилізоване як колишній текст тривалості (`font-mono text-sm tabular-nums`) з рамкою, як у полів часу: прозора в спокої, `--p-inputtext-border-color` при наведенні, колір фокусу при фокусі.

`isChanged()` порівнює обчислений payload з `entry` напряму, а не через асинхронний `form.isDirty`. `save()` нічого не робить, поки `processing` або якщо змін немає. `watch` на `entry` оновлює defaults і скидає лише поля, які зараз не редагуються, як у `useTaskFieldForm`. При `onError` форма повертається до значень `entry`.

### 4. Рядок запису
Після перенесення в сторінку `ui/TimeEntryRow.vue` стає одним компонентом. Слоти й окремий `TimeEntryEditableRow` більше не потрібні, бо сутність не мусить лишатися «чистою» від мутацій.
- Рядок створює `useTimeEntryInlineForm` і для завершеного запису рендерить `TimeEntryDescriptionField` (якщо `!entry.task`, інакше назву задачі текстом) та `TimeEntryTimeRange`.
- Усе в один рядок: назва (`flex-1`), діапазон часу з календарем, тривалість (`TimeEntryDurationField`), кнопка видалення. Тег проєкту прибрано, бо сторінка трекера вже відкрита в межах проєкту. У запущеного запису тривалість показується текстом.
- Для запущеного запису показує в тому ж рядку назву текстом і `formatTimeHM` початку без полів і календаря.
- Кнопка `pi pi-pencil` прибирається, кнопка видалення лишається й викликає `deleteTimeEntry`.
- Під рядком показується `<small class="text-red-500">` з першою помилкою `form.errors`.

### 5. Контроли PrimeVue
- Час: `DatePicker timeOnly hourFormat="24"`, стилізований як текст у рядку (`tabular-nums`, ~4.5rem, рамка лише при фокусі), `showOnFocus=false`: час вводиться з клавіатури без спливного вікна, бо клік по кнопках вибору часу знімає фокус із поля й запускав би збереження на кожному кроці. Збереження на `@blur` і `@keydown.enter`. `InputMask` відкинуто, бо тоді доведеться вручну валідувати години й хвилини.
- День: `Button icon="pi pi-calendar" text severity="secondary"` відкриває `Popover` з `DatePicker inline`. Вибір дати одразу викликає `save()` і закриває popover.

### 6. Маршрути й спільні утиліти
- `pages/time-tracker/model/useTimeTracker.ts` використовує `route('projects.time-tracker.start' | 'stop' | 'destroy', …)`.
- `widgets/project-layout/ui/ProjectLayout.vue`: `route('projects.time-tracker.index', { id })`.
- `shared/lib/duration.ts`: додати `formatTimeHM` (`HH:mm`).

## Risks / Trade-offs

- [`setLayoutProps` лишає значення від попередньої сторінки] → сторінка трекера щоразу задає всі три ключі. Інші сторінки app-лейаут поки не використовують. Під час реалізації перевірити переходи «трекер → задачі → трекер».
- [Обгортка над віджетом виглядає як тимчасове рішення] → так і є. Вона прибирається в наступній зміні, коли решта сторінок переїде на app-лейаут.
- [Змінене поле обрізає секунди до `:00`] → для ручної корекції це очікувано. Незмінене поле зберігає свої секунди.
- [Подвійне збереження: blur після Enter] → `save()` ігнорує виклик під час `processing` і без змін.
- [Запис довший за 24 год не задати полями] → таке трапляється рідко, а перенос кінця на наступний день покриває нічні сесії. Наявний довгий запис не псується: без зміни часу кінець зберігає свій зсув у днях.
- [Часовий пояс] → дата й час локальні, як і групування `toDayKey`. Сервер отримує UTC ISO.

## Migration Plan

Тільки фронтенд, розгортання через `npm run build`, відкат поверненням попереднього бандла.

Подальші кроки поза цією зміною: перевести `project`, `tasks`, `project-members`, `finances` на app-лейаут, вирішивши, куди йдуть дії зі слоту `#actions`. Потім перенести вміст `widgets/project-layout` в `app/layouts/project/` і видалити віджет.
