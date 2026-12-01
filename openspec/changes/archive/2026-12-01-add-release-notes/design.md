# Design

## Context

Мотивація — див. `proposal.md`, вимоги — `specs/release-notes/spec.md`.

Поточний стан, який впливає на підхід:

- Налаштування (`pages/settings/ui/SettingsPage.vue`) — вкладки, кожна зі своїм маршрутом (`settings/roles`, `settings/permissions`), що обслуговуються контейнером `Authorization`. Пункт «Налаштування» в навігації (`widgets/workspace-layout/model/tabs.ts`) показується за прапорцем `manage_roles`, а `settings` редіректить на `settings/roles`. Ролі й доступи доступні лише super admin (`RolePolicy`, `PermissionPolicy`).
- Права робочого простору — `Authorization/Enums/Permission` (`<section>.<action>`), перевіряються в політиках через `$user->checkPermissionTo(Permission::X->value, Permission::GUARD)`; матриця «Доступи» будується з enum автоматично після запуску сідера прав.
- Усі шляхи створення користувача (реєстрація, створення адміністратором, `CreateAdminAction`) проходять через `User/Tasks/CreateUserTask`.
- `HandleInertiaRequests::share()` уже віддає `auth.user.permissions` на кожну сторінку.
- RichText-редактор — `shared/ui/form-fields/Editor.vue` (Tiptap, StarterKit + TextAlign + Placeholder). У проєкті немає `v-html` і немає HTML-санітайзера.

## Goals / Non-Goals

**Goals:**
- Окремий контейнер `AppSection/Release` за патерном Porto, без зміни поведінки наявних вкладок налаштувань.
- Мінімальний вплив на кожен запит: на кожній сторінці передається лише прапорець, а не HTML оновлень.
- Відображення опису без нових залежностей і без виконання довільного HTML.

**Non-Goals:**
- Публічна сторінка «Історія оновлень» для звичайних користувачів.
- Прив'язка версії до `config('app.version')`, git-тегів або CI.
- Відкладена (запланована) публікація, локалізація оновлень, сповіщення через email/Notification.
- Аудит змін оновлень через activitylog.

## Decisions

### D1. Контейнер `AppSection/Release`

Модель `Release`, міграція `releases`, `ReleaseRepository`, Actions/Tasks, `ReleasePolicy`, Requests, WEB-контролери, `ReleaseTransformer` у `UI/API/Transformers`, функціональні тести в `Tests/Functional/WEB`. Альтернатива — покласти в `Authorization`, оскільки там уже живуть вкладки налаштувань; відхилено, бо оновлення не стосуються авторизації, а маршрути `settings/*` не прив'язані до контейнера.

Таблиця `releases`:

| Поле | Тип | Примітка |
|---|---|---|
| `id` | bigint PK | |
| `version` | string(32), unique | semver, валідація regex `^\d+\.\d+\.\d+$` |
| `body` | text | HTML з Tiptap |
| `published_at` | timestamp, nullable, index | `NULL` = чернетка |
| `created_at`, `updated_at` | timestamps | |

Окреме поле `title` не додаємо — заголовком у модалці слугує версія, а за потреби заголовок пишеться першим рядком в `body`.

### D2. Відстеження переглядів через `users.releases_seen_at`

Nullable timestamp у таблиці `users`. Непереглянуті оновлення: `published_at IS NOT NULL AND (releases_seen_at IS NULL OR published_at > releases_seen_at)`, сортування `published_at DESC`.

Альтернативи:
- `last_seen_release_id` — ламається, якщо чернетки публікуються не в порядку створення (порядок `id` ≠ порядок `published_at`).
- Pivot `release_user` — гнучко, але зайва таблиця й записи N×M для задачі «показати все нове з моменту X».

Позначення переглянутим ставить `releases_seen_at = now()`. Граничний випадок: оновлення, опубліковане між завантаженням модалки і натисканням «Зрозуміло», вважатиметься переглянутим. Щоб цього уникнути, клієнт передає `seen_until` — максимальний `published_at` серед показаних оновлень, а сервер ставить `releases_seen_at = max(поточне, seen_until)`, обмежуючи значення поточним часом.

### D3. Нові користувачі

`CreateUserTask` встановлює `releases_seen_at = now()`, якщо значення не передано. Це єдина точка для всіх способів створення. Альтернатива — хук `creating` у моделі `User`; відхилено на користь явної логіки в Task, щоб фабрики в тестах не змінювали поведінку неявно (фабрика може ставити поле окремим станом). Міграція для наявних користувачів залишає `NULL` — вони побачать усі опубліковані оновлення (на момент запуску їх ще немає).

### D4. Право `releases.manage`

Новий case `Permission::RELEASES_MANAGE = 'releases.manage'` з міткою «Керування оновленнями». `ReleasePolicy` (методи `viewAny`, `create`, `update`, `delete`, `publish`) повертає `$user->isSuperAdmin() || $user->checkPermissionTo(Permission::RELEASES_MANAGE->value, Permission::GUARD)`. Requests викликають `$this->user()->can(...)` згідно з наявним патерном.

Прапорець `auth.user.permissions.manage_releases` додає контейнер `Release` (див. D6a), а не `HandleInertiaRequests` напряму.

**Навігація налаштувань.** Зараз пункт «Налаштування» показується лише за `manage_roles`, а `settings` завжди редіректить на `settings/roles`. Користувач лише з `releases.manage` інакше не потрапить у розділ, тому:
- у `tabs.ts` пункт «Налаштування» показується, якщо є `manage_roles` **або** `manage_releases`; посилання веде на першу доступну вкладку;
- у `SettingsPage.vue` масив вкладок фільтрується за правами (`roles`/`permissions` → `manage_roles`, `releases` → `manage_releases`);
- редірект `settings.index` визначає першу доступну вкладку на сервері (маленький контролер замість `Route::redirect`) або залишається як є, а клієнт посилається напряму на першу доступну вкладку. Обираємо клієнтський варіант як мінімальний: `settings.index` не змінюється, а посилання в навігації формується з першої дозволеної вкладки.

### D5. Маршрути

| Метод | URI | Ім'я | Призначення |
|---|---|---|---|
| GET | `settings/releases` | `settings.releases.index` | Вкладка зі списком (Inertia `settings`, `tab = releases`) |
| POST | `settings/releases` | `settings.releases.store` | Створити чернетку |
| PATCH | `settings/releases/{release}` | `settings.releases.update` | Редагувати версію/опис |
| DELETE | `settings/releases/{release}` | `settings.releases.destroy` | Видалити |
| POST | `settings/releases/{release}/publish` | `settings.releases.publish` | Опублікувати (`published_at = now()`) |
| DELETE | `settings/releases/{release}/publish` | `settings.releases.unpublish` | Зняти з публікації (`published_at = NULL`) |
| GET | `releases/unseen` | `releases.unseen` | JSON зі списком непереглянутих оновлень |
| POST | `releases/seen` | `releases.seen` | Позначити як переглянуті (`seen_until`) |

Мутуючі контролери редіректять назад (патерн проєкту). Після додавання маршрутів — `php artisan ziggy:generate`.

Вкладка `settings/releases` рендерить ту саму Inertia-сторінку `settings` з пропом `releases` — за аналогією з `ListWorkspaceRolesController` і `tab`. Повторна публікація після зняття ставить новий `published_at`, тобто оновлення знову з'явиться в модалці — це очікувано.

### D6. Доставка даних у модалку

На кожну сторінку віддається лише `auth.user.has_unseen_releases` (bool, один `exists`-запит по індексу `published_at`; реєструється через D6a). Якщо прапорець `true`, модалка в `WorkspaceLayout` завантажує список через `useHttp` з `releases.unseen` і показується.

Альтернативи:
- Віддавати весь HTML у shared props — роздуває кожну відповідь Inertia.
- `Inertia::optional()` / partial reload — прив'язує модалку до конкретної сторінки; shared-прапорець + окремий запит працює на будь-якій сторінці з `WorkspaceLayout`.

Після «Зрозуміло» — POST `releases.seen`, локальне закриття діалогу; прапорець оновиться при наступній навігації.

### D6a. Shared-пропси без залежності Ship від контейнера

`Ship/Middleware/HandleInertiaRequests` не імпортує класи `Release`. Він надає точку розширення `shareUserProp(string $key, Closure $resolver)`: ключ у dot-нотації відносно `auth.user` (наприклад, `permissions.manage_releases`), значення обчислюється лише для авторизованого користувача. `ReleaseServiceProvider::boot()` через `$this->app->afterResolving(HandleInertiaRequests::class, ...)` реєструє `has_unseen_releases` (`HasUnseenReleasesTask`) і `permissions.manage_releases` (`ReleasePolicy::viewAny`). Шляхи пропсів для фронтенду не змінюються.

Альтернатива — `Inertia::share('auth.user.…')` у провайдері; відхилено: провайдер виконується раніше за middleware, а `Inertia::share($array)` у middleware робить `array_merge` за верхнім ключем `auth` і затирає вкладений ключ. Middleware резолвиться заново на кожен запит, тож зареєстровані резолвери не накопичуються між запитами й тестами.

### D7. Відображення опису — read-only Tiptap

Модалка рендерить `body` через `Editor.vue` у режимі `readonly` (Tiptap з `editable: false`, без тулбара) — той самий набір розширень, що й під час редагування. ProseMirror парсить HTML за схемою: невідомі теги (`<script>`, `<iframe>`) і атрибути (`onerror`, `style`) відкидаються, а DOM будується з вузлів схеми, тож `v-html` не використовується. Набір розширень винесено у фабрику `createEditorExtensions` у `shared/ui/form-fields/editorExtensions.ts` — внутрішній модуль сегмента без публічного експорту, доки в нього немає зовнішніх споживачів.

Альтернативи: серверний санітайзер (`mews/purifier`) або DOMPurify + `v-html` — потребують нової залежності, що вимагає погодження; відкладено, доки HTML оновлень не знадобиться поза Tiptap.

### D8. Frontend (FSD)

Код розміщується за правилом виносу FSD: окремий слайс лише тоді, коли код використовують кілька споживачів.

- `entities/release` — лише спільне для сторінки налаштувань і `workspace-layout`: тип `Release` (`model/release.ts`) і `formatReleaseDate`.
- Маршрути викликаються напряму через Ziggy — `route('settings.releases.*')`, `route('releases.*')` — без обгорток на кшталт `releaseRoutes`: імена вже типізовані в `ziggy.d.ts`.
- `pages/settings` — вкладка `releases` і фільтрація вкладок за правами; `ui/SettingsReleases.vue` (таблиця з діями), `ui/ReleaseFormModal.vue` (створення/редагування: версія + `Editor`, Inertia `useForm`), `ui/ReleaseDeleteModal.vue` (підтвердження видалення), `ui/ReleaseStatusTag.vue`; `model/release-form.ts`, `model/release-publish.ts` (публікація / зняття). Окремих features/widgets немає — у них був би один споживач.
- `widgets/workspace-layout` — модалка «Що нового»: `ui/ReleaseNotesDialog.vue` (read-only `Editor`, кнопка «Зрозуміло») і `model/unseen-releases.ts` (`useHttp` до `releases.unseen` / `releases.seen`); її єдиний споживач — цей layout. Пункт «Налаштування» в `model/tabs.ts` показується за `manage_roles` або `manage_releases`.

## Risks / Trade-offs

- [Super admin без ролі з `releases.manage` не бачить вкладку через фільтр `manage_roles`] → прапорець `manage_releases` обчислюється через `ReleasePolicy`, який уже враховує super admin.
- [Read-only Tiptap не врятує, якщо HTML колись відображатиметься інакше (email, API)] → у такому разі додати серверну санітизацію; зафіксовано як Non-Goal першої ітерації.
- [Додатковий `exists`-запит на кожну сторінку] → індекс на `published_at`, запит дешевий; за потреби кешувати «час останньої публікації» в Redis.
- [Редагування опублікованого оновлення не повідомляє тих, хто вже бачив] → свідоме рішення (див. spec); для суттєвих змін — нове оновлення або зняття й повторна публікація.
- [Модалка з'являється й на сторінках без `WorkspaceLayout` (логін тощо) — ні] → вона підключається лише в `WorkspaceLayout`, тобто після входу.

## Migration Plan

1. Міграції: `create_releases_table`, `add_releases_seen_at_to_users_table` (nullable, без бекфілу).
2. `make migrate`, потім сідер прав (`AuthorizationPermissionsSeeder_3`), щоб `releases.manage` з'явилося в матриці «Доступи».
3. `php artisan ziggy:generate`, `npm run build`.
4. Відкат: rollback двох міграцій і видалення case з enum; дані оновлень втрачаються, інших таблиць це не зачіпає.
