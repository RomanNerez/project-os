# Tasks

## 1. Модель видалення

- [x] 1.1 У `resources/js/pages/time-tracker/model/useTimeTracker.ts` замінити `deleteTimeEntry` на composable `useDeleteTimeEntry()`, що повертає `processing` (ref) і `destroy(projectId, timeEntryId, { onSuccess })` на основі `router.delete(route('projects.time-tracker.destroy', ...), { preserveScroll: true })` з ігноруванням повторного виклику, поки запит виконується; перевірити через `npm run type-check`, що інших використань старої функції не лишилося

## 2. Діалог підтвердження

- [x] 2.1 Створити `resources/js/pages/time-tracker/ui/TimeEntryDeleteModal.vue` за зразком `features/media-delete/ui/MediaDeleteModal.vue`: обгортка над `ConfirmModal` з `@/shared/ui` (`header="Видалити запис"`, `icon="pi pi-exclamation-triangle"`, `severity="danger"`, `confirm-label="Видалити"`, `:processing`), текст із назвою запису в «…» і попередженням «Цю дію неможливо скасувати.»; після `onSuccess` закривати діалог, на `cancel` — лише закривати; перевірити через `npm run type-check`
- [x] 2.2 У `resources/js/pages/time-tracker/ui/TimeEntryRow.vue` кнопка з кошиком має лише відкривати `TimeEntryDeleteModal` (локальний `ref` видимості), передаючи `projectId`, `entry.id` і `entry.description`; перевірити через `npm run type-check`, що типи сходяться

## 3. Перевірка

- [x] 3.1 Вручну в браузері на сторінці трекера часу перевірити сценарії зі `specs/time-entry-delete/spec.md`: клік по кошику відкриває діалог без запиту (вкладка Network), «Скасувати» лишає запис, «Видалити» прибирає запис і оновлює підсумок дня, кнопка показує завантаження під час запиту, діалог працює і для запущеного таймера
- [x] 3.2 Переконатися, що наявний функціональний тест видалення в `app/Containers/AppSection/TimeEntry/Tests/Functional/WEB/TimeTrackerTest.php` проходить без змін (`vendor/bin/phpunit app/Containers/AppSection/TimeEntry/Tests/Functional/WEB/TimeTrackerTest.php` у testing-стеку) — бекенд не змінюється, нові PHP-тести не потрібні
