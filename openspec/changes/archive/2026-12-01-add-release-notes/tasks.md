# Tasks

## 1. Дані та право доступу

- [x] 1.1 Створити контейнер `app/Containers/AppSection/Release` (`composer.json`, базові `Tests/` класи за зразком сусідніх контейнерів) і переконатися, що `composer dump-autoload` проходить без помилок
- [x] 1.2 Додати міграцію `create_releases_table` (`version` unique, `body` text, `published_at` nullable з індексом, timestamps), модель `Release` з кастом `published_at`, `ReleaseFactory` зі станами `published`/`draft`, `ReleaseRepository`; перевірити через `make migrate` і `php artisan migrate:rollback --step=1` + повторну міграцію
- [x] 1.3 Додати міграцію `add_releases_seen_at_to_users_table` (nullable timestamp, без бекфілу) і каст у `User`; перевірити міграцією в тестовому стеку
- [x] 1.4 Додати `Permission::RELEASES_MANAGE = 'releases.manage'` з міткою «Керування оновленнями»; перевірити, що після сідера прав право з'являється у вкладці «Доступи» (оновити `ListWorkspaceRolesTest`, якщо він перевіряє список прав)
- [x] 1.5 Створити `ReleasePolicy` (super admin або `releases.manage`) і зареєструвати її; функціональні тести в наступних групах покривають дозволи й 403

## 2. Керування оновленнями (backend)

- [x] 2.1 Реалізувати `settings.releases.index` (Action → Task з сортуванням від новіших, `ReleaseTransformer` у `UI/API/Transformers`, `Inertia::render('settings', ['tab' => 'releases', ...])`); функціональний тест: користувач із правом бачить список із чернетками й опублікованими, без права — 403
- [x] 2.2 Реалізувати `settings.releases.store` з валідацією (semver regex, unique `version`, обов'язковий `body`), запис створюється чернеткою; тести: успішне створення, невірний формат версії, дублікат, порожній опис, 403 без права
- [x] 2.3 Реалізувати `settings.releases.update` (unique з ігноруванням поточного запису, `published_at` не змінюється) і `settings.releases.destroy`; тести: редагування опублікованого не змінює `published_at`, видалення, 403 без права
- [x] 2.4 Реалізувати `settings.releases.publish` (`published_at = now()`) і `settings.releases.unpublish` (`published_at = NULL`); тести: зміна статусу, 403 без права
- [x] 2.5 Додати `manage_releases` в `auth.user.permissions` (через `ReleasePolicy`, реєстрація в `ReleaseServiceProvider` через `HandleInertiaRequests::shareUserProp`, див. design D6a); тест: прапорець `true` для super admin і власника права, `false` для інших

## 3. Перегляд оновлень користувачами (backend)

- [x] 3.1 Додати Task для вибірки непереглянутих оновлень (`published_at > releases_seen_at` або `releases_seen_at IS NULL`, сортування `published_at DESC`) і прапорець `auth.user.has_unseen_releases` (реєстрація в `ReleaseServiceProvider` через `shareUserProp`); тести: чернетки не враховуються, після перегляду прапорець `false`, користувач із `NULL` бачить усі опубліковані
- [x] 3.2 Реалізувати `releases.unseen` (JSON зі списком через `ReleaseTransformer`); тест: повертає лише непереглянуті опубліковані у правильному порядку, доступно без права `releases.manage`
- [x] 3.3 Реалізувати `releases.seen` з параметром `seen_until` (обмеження поточним часом, значення не зменшується); тести: після виклику прапорець `false`, оновлення, опубліковане пізніше за `seen_until`, залишається непереглянутим
- [x] 3.4 У `CreateUserTask` встановлювати `releases_seen_at = now()`; функціональний тест реєстрації та створення користувача адміністратором: новий користувач не має непереглянутих оновлень, опублікованих раніше

## 4. Frontend: розділ «Оновлення» в налаштуваннях

- [x] 4.1 Запустити `php artisan ziggy:generate`; створити `entities/release` (тип `Release`, `formatReleaseDate`; маршрути — напряму через Ziggy `route()`) і додати `manage_releases`, `has_unseen_releases` у тип користувача; перевірити `npm run type-check`
- [x] 4.2 Винести спільний набір розширень Tiptap у `shared/ui/form-fields` і використати його в `Editor.vue`; перевірити, що опис задачі редагується як раніше
- [x] 4.3 Створити діалог створення/редагування в `pages/settings` (`ui/ReleaseFormModal.vue`, `model/release-form.ts`: версія + `Editor`, помилки валідації з сервера); перевірити вручну створення й редагування, `npm run type-check`
- [x] 4.4 Створити таблицю `pages/settings/ui/SettingsReleases.vue` (версія, `ReleaseStatusTag`, дата публікації; дії «Опублікувати», «Зняти з публікації», «Редагувати», «Видалити» з підтвердженням); перевірити вручну всі дії
- [x] 4.5 Додати вкладку `releases` у `SettingsPage.vue`, фільтрувати вкладки за `manage_roles`/`manage_releases`; у `widgets/workspace-layout/model/tabs.ts` показувати «Налаштування» за будь-яким із цих прав і вести на першу доступну вкладку; перевірити вручну під користувачем лише з `releases.manage` і під super admin

## 5. Frontend: модальне вікно «Що нового»

- [x] 5.1 Створити модалку `widgets/workspace-layout/ui/ReleaseNotesDialog.vue` (+ `model/unseen-releases.ts`): при `has_unseen_releases` завантажує `releases.unseen` через `useHttp`, показує оновлення (версія, дата, read-only Tiptap зі спільним набором розширень), кнопка «Зрозуміло» надсилає `releases.seen` з `seen_until`; `npm run type-check`
- [x] 5.2 Підключити діалог у `WorkspaceLayout.vue`; перевірити вручну: модалка з'являється з кількома оновленнями (новіші першими), після «Зрозуміло» не з'являється при переходах і повторному вході, з'являється знову після нової публікації
- [x] 5.3 Перевірити вручну безпеку: оновлення з `<script>` та `<img onerror>` в `body` (вставленим напряму в БД) відображається без виконання скрипта

## 6. Інтеграційна перевірка

- [x] 6.1 Прогнати `vendor/bin/phpunit` у тестовому стеку, `vendor/bin/phpstan`, `composer fixer`, `npm run type-check` і `npm run build` — усе без помилок
- [x] 6.2 Пройти повний сценарій: створити чернетку → вона не видна користувачам → опублікувати → звичайний користувач бачить модалку → новий зареєстрований користувач її не бачить

## Workflow follow-up

- Після рев'ю — архівувати change і синхронізувати spec `release-notes` в `openspec/specs/`.
