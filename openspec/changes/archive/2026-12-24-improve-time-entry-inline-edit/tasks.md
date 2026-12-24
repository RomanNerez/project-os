# Tasks

## 1. Лейаут проєкту в шарі app

- [x] 1.1 Створити `app/types/inertia.d.ts` з augmentation `InertiaConfig.layoutProps` (`title`, `description`, `breadcrumbs: BreadcrumbItem[]`). Перевірка: `npm run type-check` без помилок.
- [x] 1.2 Створити `app/layouts/ProjectLayout.vue` (обгортка над `widgets/project-layout`, пропси з layout props, дефолтний слот) і `app/layouts/index.ts` з `resolveLayout(name)` та `PROJECT_LAYOUT_PAGES = ['time-tracker']`, підключити `layout: resolveLayout` у `app/index.ts`. Перевірка: `npm run type-check` без помилок, сторінки поза списком (наприклад, `tasks`, `login`) відкриваються як раніше.

## 2. Сторінка трекера на app-лейауті й поглинання віджетів та сутності

- [x] 2.1 Перенести з `entities/time-entry` у `pages/time-tracker/model/`: `types.ts` (лише `TIME_TRACKER_MODE`, `TIME_TRACKER_MODE_OPTIONS`, `TimeTrackerMode`, `TimeEntryDraft`, `emptyTimeEntryDraft`), `useTimeTracker.ts` (start/stop і `deleteTimeEntry` на `route('projects.time-tracker.start' | 'stop' | 'destroy', …)`), `useElapsedSeconds.ts`. Перевірка: `npm run type-check` без помилок після кроку 2.4.
- [x] 2.2 Перенести `widgets/time-tracker/ui/TimeTracker.vue` у `pages/time-tracker/ui/TimeTrackerForm.vue`, `widgets/time-entry-list/ui/TimeEntryList.vue` у `pages/time-tracker/ui/TimeEntryList.vue`, `entities/time-entry/ui/TimeEntryRow.vue` у `pages/time-tracker/ui/TimeEntryRow.vue`, переключити імпорти на відносні. Видалити обидва віджети. Перевірка: `grep -rn "widgets/time-tracker\|widgets/time-entry-list" resources/js` нічого не знаходить.
- [x] 2.3 Переписати `pages/time-tracker/ui/TimeTrackerPage.vue`: прибрати обгортку `ProjectLayout`, задати `setLayoutProps({ title, description, breadcrumbs })`. Перевірка: сайдбар, хедер, заголовок «Трекер часу» і хлібні крихти на місці, переходи «трекер → задачі → трекер» показують правильні заголовки, старт і стоп таймера та лічильник працюють, видалення запису працює.
- [x] 2.4 Залишити в `entities/time-entry` лише `model/types.ts` (`TimeEntry`, `TimeEntryID`, `TimeEntryTask`, `TimeEntryIncludes`) і `ui/TaskTimeEntryRow.vue`. Видалити `api/timeEntryRoutes.ts` і `model/useTimeEntryUpdate.ts`, оновити `index.ts`. `widgets/project-layout/ui/ProjectLayout.vue` перевести на `route('projects.time-tracker.index', { id })`. Перевірка: `grep -rn "timeEntryRoutes\|useTimeEntryUpdate" resources/js` нічого не знаходить, `npm run type-check` без помилок, модалка задачі показує записи часу (`TaskTimeEntryRow`), пункт меню «Трекер часу» підсвічується як активний.

## 3. Спільні утиліти

- [x] 3.1 Додати `formatTimeHM` (`HH:mm`) у `shared/lib/duration.ts` та експорт у `shared/lib/index.ts`. Перевірка: `npm run type-check` без помилок.

## 4. Inline-редагування запису

- [x] 4.1 Створити `pages/time-tracker/lib/composeRange.ts` (дата + `HH:mm` → ISO, збереження секунд незміненого поля, перенос кінця на наступний день, якщо він `<=` початку). Перевірка: у браузері запис 23:00–01:00 зберігається з кінцем наступного дня (сценарій «Кінець раніше за початок»).
- [x] 4.2 Створити `pages/time-tracker/model/useTimeEntryInlineForm.ts` (`useForm`, `watch` на `entry`, `isChanged()`, `save()` на `PATCH route('projects.time-tracker.update', …)` з `preserveScroll`/`preserveState`, захист від повторного виклику, скидання при `onError`). Перевірка: фокус і вихід без змін не створюють запиту у вкладці Network.
- [x] 4.3 Створити `pages/time-tracker/ui/TimeEntryTimeRange.vue` (два `DatePicker timeOnly`, роздільник `-`, кнопка `pi pi-calendar` з `Popover` + `DatePicker inline`). Перевірка: вигляд як на макеті (`09:32 - 10:34` + іконка календаря), сценарії «Зміна часу початку», «Збереження клавішею Enter», «Перенесення запису на інший день» і «Перенесення нічного запису» відпрацьовують.
- [x] 4.4 Створити `pages/time-tracker/ui/TimeEntryDescriptionField.vue` (inline-назва для довільного запису, збереження на blur/Enter). Перевірка: сценарії «Перейменування довільного запису» й «Порожня назва».
- [x] 4.5 Оновити `pages/time-tracker/ui/TimeEntryRow.vue`: прибрати `pi pi-pencil` і emit `edit`, для завершеного запису рендерити `TimeEntryDescriptionField`/назву задачі й `TimeEntryTimeRange`, для запущеного назву й `formatTimeHM` початку текстом, під рядком показувати помилку `form.errors`. Перевірка: сценарії «Дії рядка», «Рядок запущеного запису» й «Відхилене значення» відпрацьовують.
- [x] 4.6 У `pages/time-tracker/ui/TimeEntryList.vue` прибрати `editing`/`isEditOpen`/`TimeEntryEditModal`, видалити `features/time-entry-edit`. Перевірка: `grep -rn "time-entry-edit\|TimeEntryEditModal" resources/js` нічого не знаходить, тривалість і підсумок дня оновлюються після збереження.

## 5. Інтеграційна перевірка

- [x] 5.1 Запустити `npm run type-check` і `npm run build`. Перевірка: обидві команди завершуються без помилок.
- [x] 5.2 Запустити `vendor/bin/phpunit app/Containers/AppSection/TimeEntry/Tests/Functional/WEB/TimeTrackerTest.php` у testing-стеку. Перевірка: усі тести зелені.
- [x] 5.3 Пройти в браузері всі сценарії `specs/time-entry-editing/spec.md` у світлій і темній темах, а також відкрити інші сторінки проєкту (`project`, `tasks`, `project-members`, `finances`). Перевірка: сценарії дають описаний результат, інші сторінки виглядають і працюють як раніше.

## Workflow follow-up

- Окремою зміною перевести решту сторінок проєкту на app-лейаут, вирішити долю слоту `#actions`, перенести вміст `widgets/project-layout` в `app/layouts/project/` і видалити віджет.
- Після рев'ю заархівувати цю зміну через `openspec-archive-change`.
