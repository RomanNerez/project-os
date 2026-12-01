# Tasks

## 1. Дані

- [x] 1.1 Додати міграцію `add_pending_email_to_users_table` у `User/Data/Migrations` (nullable string `pending_email`), додати поле в `$fillable` і lowercase-геттер у `User`, `@property` у PHPDoc; перевірити `make migrate`, `php artisan migrate:rollback --step=1` і повторну міграцію

## 2. Запит, повторне надсилання і скасування (backend)

- [x] 2.1 Створити `ConfirmEmailChangeNotification` (`ShouldQueue`, українські тексти за стилем `ResetPassword`, посилання через `URL::temporarySignedRoute('profile.email.confirm', ..., ['hash' => sha1($pendingEmail)])`, термін з `auth.verification.expire`); перевіряється тестами 2.2–2.3
- [x] 2.2 Реалізувати `PUT profile/email` (`profile.email.update`, `auth:web`, `throttle:6,1`): `RequestEmailChangeRequest` (валідація `email` — формат, відмінність від поточного без регістру, unique без регістру; `current_password:web`; `authorize()` як у `UpdateProfilePasswordRequest`), `RequestEmailChangeAction` (ставить `pending_email`, надсилає нотифікацію на нову адресу через `Notification::route('mail', ...)`), тонкий `RequestEmailChangeController` → `back()`; функціональний тест `WEB/RequestEmailChangeTest`: успіх (email не змінився, `pending_email` збережено, лист на нову адресу і не на стару), неправильний пароль, зайнятий email у іншому регістрі, той самий email, гість → редирект на вхід, повторний запит перезаписує `pending_email`
- [x] 2.3 Реалізувати `POST profile/email/resend` (`profile.email.resend`, `throttle:6,1`) і `DELETE profile/email` (`profile.email.cancel`) з відповідними Actions/Controllers; функціональні тести: повторне надсилання шле лист на `pending_email`, без `pending_email` — помилка/нічого не надсилається, скасування очищає `pending_email`, перевищення ліміту → 429
- [x] 2.4 У `ShowProfileController` передати проп `pending_email`; оновити `WEB/ShowProfileTest` перевіркою пропа (`null` і заповнене значення)

## 3. Підтвердження зміни (backend)

- [x] 3.1 Створити `EmailChangedNotification` (`ShouldQueue`, маскована нова адреса, порада змінити пароль); перевіряється тестами 3.2
- [x] 3.2 Реалізувати `GET profile/email/confirm/{hash}` (`profile.email.confirm`, `auth:web`): Request з перевіркою `hasValidSignature()` і `authorize()` через `hash_equals(sha1(pending_email), hash)`; `ConfirmEmailChangeAction` у транзакції з `lockForUpdate` (повторна перевірка унікальності, оновлення `email`, `email_verified_at = now()`, очищення `pending_email`, новий `remember_token`, видалення `password_reset_tokens` для старої адреси та інших записів `sessions` користувача, `session()->regenerate()`, після коміту — `EmailChangedNotification` на стару адресу); редирект у профіль на вкладку email з flash-статусом. Функціональний тест `WEB/ConfirmEmailChangeTest`: успіх (email змінено й підтверджено, `pending_email` = null, сповіщення на стару адресу), прострочене і підроблене посилання (email не змінено, flash-помилка), гість → редирект на вхід, інший користувач → 403, посилання після повторного запиту на іншу адресу або після скасування не діє, адресу зайняли до підтвердження (email не змінено, `pending_email` очищено, помилка), інша сесія користувача в `sessions` видалена а поточна збережена, токен скидання пароля для старої адреси видалено
- [x] 3.3 Запустити `php artisan ziggy:generate`, `composer fixer`, `vendor/bin/phpstan` для змінених файлів і всі тести контейнера `User` у тестовому стеку; переконатися, що все проходить

## 4. Frontend

- [x] 4.1 Створити в сторінці `pages/profile` (FSD: код з одним споживачем лишається в сторінці) `ui/ProfileEmailForm.vue` і `model/email-change.ts`: поточний email, форма «Новий email» + `FormPassword` «Поточний пароль» з помилками сервера, `route()` напряму; при наявності `pending_email` — повідомлення про надісланий лист з кнопками «Надіслати ще раз» і «Скасувати»; перевірити `npm run type-check`
- [x] 4.2 Додати вкладку «Email» (`pi pi-envelope`) у `pages/profile/ui/ProfilePage.vue`, проп `pending_email`, відкриття вкладки за `?tab=email` (`model/profile-tab.ts`) і показ flash-статусу/помилки після підтвердження; перевірити `npm run type-check`

## 5. Інтеграційна перевірка

- [x] 5.1 Вручну в dev-стеку з Mailhog: увійти як `admin@admin.com`, запросити зміну на реальну адресу, перевірити лист у Mailhog, підтвердити за посиланням; переконатися, що вхід працює з новою адресою, стара не працює, сесія в іншому браузері завершена, а на стару адресу пішло сповіщення
- [x] 5.2 Вручну: відкрити посилання підтвердження в браузері без сесії — після входу зміна застосовується; відкрити прострочене посилання — показується зрозуміле повідомлення
- [x] 5.3 Запустити `openspec validate add-profile-email-change --strict` і переконатися, що валідація проходить
