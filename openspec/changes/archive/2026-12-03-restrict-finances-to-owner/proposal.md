# Proposal

## Why

Зараз фінанси проєкту доступні кожному учаснику з будь-якою роллю, включно з `client` і `executor`: вони бачать усі доходи й витрати, створюють записи й отримують погодинні ставки інших учасників (через `tasks.payments[].hourly_rate` і JSON неоплачених задач), хоча на сторінці учасників ставки приховані. Фінанси — конфіденційні дані власника проєкту, тож доступ до них має бути лише в нього.

## What Changes

- **BREAKING**: переглядати список фінансів проєкту (`projects.finances.index`) може лише власник проєкту; адміни, виконавці й клієнти отримують 403.
- **BREAKING**: створювати записи (`projects.finances.store`) і отримувати неоплачені задачі з годинами та ставками (`projects.finances.tasks`) може лише власник проєкту.
- **BREAKING**: редагувати запис (`projects.finances.update`) може власник проєкту, до якого належить запис, — незалежно від того, хто запис створив; автор, який не є власником, втрачає право редагування.
- Пункт «Фінанси» в навігації проєкту показується лише власнику; бекенд віддає для цього прапорець `permissions.manage_finances` у `ProjectTransformer`.
- Записи, раніше створені не-власниками, залишаються в базі й видимі власнику.

## Capabilities

### New Capabilities
- `project-finances-access`: хто має доступ до фінансів проєкту — перегляд, створення, редагування записів, перегляд неоплачених годин і ставок, видимість розділу в навігації.

### Modified Capabilities
<!-- немає: специфікацій фінансів ще не існує -->

## Impact

- Backend: `Project/Policies/ProjectPolicy` (нова перевірка `manageFinances`), `Project/UI/API/Transformers/ProjectTransformer` (`permissions.manage_finances`), `Finance/Policies/FinancePolicy`, `Finance/UI/WEB/Requests/{ListFinances,CreateFinance,ListFinanceTasks}Request`, `Finance/Data/Repositories/FinanceRepository::scopeVisibleForUser`.
- Frontend: `widgets/project-layout/ui/ProjectLayout.vue`, `entities/project/model/types.ts` (`ProjectPermissions`).
- Тести: `Finance/Tests/Functional/WEB/*` (оновлення сценаріїв, де учасник не є власником), тести `ProjectTransformer`-прапорця.
- Міграцій немає; API-маршрути не змінюються, змінюються лише відповіді 403 для не-власників.
