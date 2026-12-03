# Design

## Context

Мотивація — див. proposal.md. Зараз доступ до фінансів перевіряється в чотирьох місцях, і жодне не враховує роль:

- `ListFinancesRequest`, `CreateFinanceRequest`, `ListFinanceTasksRequest` — `can('view', $project)` (`ProjectPolicy::view` → `hasParticipant`, тобто будь-який учасник).
- `FinancePolicy::update` — лише автор (`$finance->user_id === $user->id`); `UpdateFinanceRequest` перевіряє саме його. Політика знаходиться автоматично за конвенцією Laravel (`…\Finance\Policies\FinancePolicy`).
- `FinanceRepository::scopeVisibleForUser` — записи автора або проєктів, видимих учаснику (`Project::scopeVisibleTo`).
- `ProjectLayout.vue` показує пункт «Фінанси» без умов; `ProjectTransformer` уже віддає `permissions.*`, і фронтенд вирішує, що показати, за цими прапорцями.

## Goals / Non-Goals

**Goals:**
- Одне правило «лише власник проєкту» в одній політиці, яке використовують усі запити, трансформер і репозиторій.
- Фронтенд ховає розділ за прапорцем із бекенду, не дублюючи правило.

**Non-Goals:**
- Видимість `hourly_rate` на сторінці учасників (там її бачать власник і адміни через `manage_members`) і поля `budget` проєкту — це окремі рішення, не частина фінансів.
- Доступ для суперадміна воркспейсу — не додаємо, бо `ProjectPolicy::view` теж його не враховує.
- Видалення фінансових записів — маршруту немає й не з'являється.

## Decisions

### 1. Правило живе в `ProjectPolicy::manageFinances(User, Project)`
Повертає `$project->isOwnedBy($user)`. Доступ до фінансів — це право на рівні проєкту (як `createTask`/`deleteTask`), тому метод додається в `ProjectPolicy`, а не в `FinancePolicy`, яка оперує окремим записом.
- Альтернатива: `FinancePolicy::viewAny(User, Project)` — відкинуто, бо `ProjectTransformer` (контейнер Project) мав би звертатися до політики контейнера Finance заради прапорця навігації.

### 2. Запити перевіряють `can('manageFinances', $project)`
`ListFinancesRequest`, `CreateFinanceRequest`, `ListFinanceTasksRequest` замінюють `view` на `manageFinances`. `UpdateFinanceRequest` лишається на `can('update', $finance)`.

### 3. `FinancePolicy::update` делегує правилу проєкту
`return $user->can('manageFinances', $finance->project);` — редагує власник проєкту, автор більше не має значення. Маршрут оновлення вже має `scopeBindings()`, тож запис іншого проєкту не пройде через чужий `project` у URL. `FinanceTransformer` уже рахує `permissions.update` через цю політику, тож прапорець зміниться сам; у `ListFinancesTask` `project` уже підвантажується через `with`, тож N+1 не виникає.

### 4. `FinanceRepository::scopeVisibleForUser` — лише проєкти власника
Умова стає `whereHas('project', fn ($q) => $q->where('user_id', $userId))`. Гілку `user_id = автор` прибираємо: інакше колишній автор, який перестав бути власником, теоретично міг би бачити записи через інший шлях. Це другий рубіж після `authorize()`, а не основна перевірка.

### 5. Прапорець `permissions.manage_finances` у `ProjectTransformer`
Додається поруч з іншими прапорцями; у фронтенді — поле в `ProjectPermissions`, а `ProjectLayout.vue` додає пункт «Фінанси» лише коли `project.data.permissions.manage_finances === true` (layout уже читає `page.props.project`).

## Risks / Trade-offs

- [Адміни, які зараз ведуть фінанси, втратять доступ і не зможуть редагувати свої записи] → це свідома вимога; записи лишаються й доступні власнику.
- [Сторінка, яка передає `project` без `permissions`, сховає пункт] → усі сторінки під `ProjectLayout` передають `ProjectTransformer`, який завжди віддає `permissions`; перевірити в ході задач.
- [Прямі посилання на `/projects/{id}/finances` у не-власників] → отримають 403, що відповідає специфікації.

## Migration Plan

Міграцій немає. Розгортання — звичайний деплой бекенду й фронтенду (`npm run build`). Відкат — revert коміту.
