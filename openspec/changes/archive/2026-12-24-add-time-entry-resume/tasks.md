# Tasks

## 1. Бекенд: регресійне покриття сценарію відновлення

- [x] 1.1 Додати в `app/Containers/AppSection/TimeEntry/Tests/Functional/WEB/TimeTrackerTest.php` тест `testStartingTheRunningTaskAgainStopsItAndCreatesANewEntry`: запущений запис задачі, повторний `POST projects.time-tracker.start` з тим самим `task_id` → старий запис має `stopped_at`, рівний `started_at` нового, а нових записів цієї задачі два. Перевірити: `vendor/bin/phpunit --filter testStartingTheRunningTaskAgainStopsItAndCreatesANewEntry` у testing-стеку проходить
- [x] 1.2 Додати тест `testFailedStartWithAForeignTaskKeepsTheRunningEntry`: запущений довільний запис, старт із задачею іншого проєкту → помилка валідації на `task_id`, запущений запис лишається без `stopped_at`. Перевірити: тест проходить разом з усім `TimeTrackerTest.php`

## 2. Фронтенд: кнопка відновлення

- [x] 2.1 У `resources/js/pages/time-tracker/model/useTimeTracker.ts` додати `useResumeTimeEntry(projectId, entry)` з власним `useForm({ task_id, description })`: для запису з задачею надсилає `{ task_id: entry.task.id, description: null }`, інакше `{ task_id: null, description: entry.description }` на `route('projects.time-tracker.start', { project })` з `preserveScroll: true`; повертає `resume`, `processing`, `error`; ігнорує виклик під час `processing`. Перевірити: `npm run type-check` без помилок
- [x] 2.2 У `resources/js/pages/time-tracker/ui/TimeEntryRow.vue` між тривалістю та кнопкою видалення додати `Button` з `icon="pi pi-play"`, `text`, `size="small"`, `aria-label="Відновити роботу"`, `:disabled="processing"`, який викликає `resume()` (у списку лише завершені записи, запущений показується у формі); рядок помилки під рядком показує помилку редагування або відновлення. Перевірити: `npm run type-check` і `npm run build` без помилок

## 3. Перевірка в застосунку

- [x] 3.1 На сторінці трекера проєкту вручну перевірити сценарії з `specs/time-entry-resume/spec.md`: відновлення завершеного запису задачі без запущеного таймера, відновлення довільного запису, відновлення при запущеному іншому записі (той зупиняється), відновлення завершеного запису тієї самої задачі, що зараз запущена (запущений зупиняється й з'являється в списку, стартує новий); кнопка стоїть між тривалістю й видаленням
- [x] 3.2 Запустити `openspec validate add-time-entry-resume --strict` і переконатися, що зміна валідна
