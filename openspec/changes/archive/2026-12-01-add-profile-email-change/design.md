# Design

## Context

- Мотивацію див. у proposal.md (Why), вимоги — у `specs/profile-email-change/spec.md`.
- Профіль живе в контейнері `AppSection/User`: `ShowProfileController` рендерить `profile` з `UserTransformer`, `UpdateProfileController` змінює ім'я/аватар, `UpdateProfilePasswordController` змінює пароль (re-auth через правило `current_password:web`, після зміни — `PasswordUpdatedNotification`). Поля `email` у цих запитах і в API `UpdateUserRequest` немає.
- `User` (через `UserModel`) реалізує `MustVerifyEmail`, геттер `email` повертає lowercase, `email` має unique-індекс. Сесії зберігаються в таблиці `sessions` (`SESSION_DRIVER=database`), скидання пароля — у `password_reset_tokens` (ключ — `email`). `LoginAction` вже використовує `redirect()->intended(...)`, а `bootstrap/app.php` — `redirectGuestsTo`, тож підтвердження після входу працює «з коробки».
- Пошта: черга + Mailhog у dev; `admin@admin.com` фактично недоставна.

## Goals / Non-Goals

**Goals:**
- Зміна email лише через підтвердження нової адреси, без зміни схеми автентифікації.
- Мінімум нових сутностей: одна колонка в `users`, без окремої таблиці токенів.

**Non-Goals:**
- Зміна email через API (`/v1/users/{id}`) та адміністратором для інших користувачів.
- Підтвердження зі старої адреси, 2FA, журнал змін email (activitylog) — можна додати пізніше.
- Відкликання Passport-токенів (веб-клієнт працює на сесіях; API-токенів у UI немає).

## Decisions

### D1. Зберігати очікувану адресу в колонці `users.pending_email`
Міграція `add_pending_email_to_users_table`: `pending_email` (string, nullable, без unique). Додати в `$fillable` та lowercase-геттер за зразком `email`.
- Альтернатива — таблиця `email_changes` з токеном: дає історію й кілька запитів, але потребує моделі, репозиторію, очищення прострочених записів. Для одного активного запиту на користувача колонки достатньо.
- Без unique, бо кілька користувачів можуть одночасно «претендувати» на адресу; фінальну перевірку робить підтвердження (D4).

### D2. Посилання — `URL::temporarySignedRoute`, прив'язане до адреси
Маршрут `profile.email.confirm` (`GET profile/email/confirm/{hash}`) з middleware `auth:web`, термін — `config('auth.verification.expire', 60)` хв. `hash = sha1(pending_email)` — той самий підхід, що в `EmailVerification\GenerateUrlAction`. Контролер перевіряє `hash_equals(sha1($user->pending_email), $hash)`; новий запит або скасування змінює/очищає `pending_email`, тож старі посилання автоматично стають недійсними без зберігання токенів.
- `user id` у посилання не кладемо: підтвердження завжди застосовується до `auth()->user()`. Посилання з чужого акаунта дасть невідповідність хешу → 403 (сценарій «інший користувач»), бо очікувана адреса поточного користувача інша.
- Альтернатива — гостьове підтвердження за самим посиланням: зручніше, але викрадений лист (або пересланий) одразу змінює email. Вимога сесії + re-auth при запиті закриває сценарій «викрадена сесія» (немає пароля) і «викрадена пошта» (немає сесії).
- Підпис перевіряється в Request/контролері через `$request->hasValidSignature()` замість middleware `signed`: прострочене чи підроблене посилання → редирект у профіль із flash-помилкою «Посилання недійсне або прострочене» (а не голий 403). Невідповідність хешу при валідному підписі (чужий акаунт) → 403 через `authorize()`.

### D3. Request/Action/Task-розкладка в контейнері `User`
- `RequestEmailChangeRequest` (`PUT profile/email`, `profile.email.update`): `email` → `required|email|max:255|different` від поточного (порівняння lowercase) і `Rule::unique('users', 'email')` з перевіркою `lower(email)`; `current_password` → `required|current_password:web`; `authorize()` — як у `UpdateProfilePasswordRequest`.
- `RequestEmailChangeAction`: `UpdateUserTask` ставить `pending_email`, потім `notify` нотифікацією `ConfirmEmailChangeNotification` через `Notification::route('mail', $pendingEmail)` (адресат — нова адреса, а не `routeNotificationForMail` користувача).
- `ResendEmailChangeAction` (`POST profile/email/resend`, `profile.email.resend`) і `CancelEmailChangeAction` (`DELETE profile/email`, `profile.email.cancel`) — за наявності `pending_email`.
- `ConfirmEmailChangeAction` (`profile.email.confirm`) — D4.
- Усі маршрути — `auth:web`; `update` і `resend` з `throttle:6,1`. Контролери тонкі, повертають `back()` / `redirect()->route('profile.show')` з flash-статусом.

### D4. Підтвердження в одній транзакції
`ConfirmEmailChangeAction::run(User $user, Request $request)`:
1. `DB::transaction` + `lockForUpdate` на користувача; перевірити, що `pending_email` не зайнятий іншим (lower). Якщо зайнятий — очистити `pending_email`, повернути помилку (сценарій «адресу зайняли»). Unique-індекс додатково страхує від гонки.
2. `old = email`; оновити `email = pending_email`, `email_verified_at = now()`, `pending_email = null`, новий `remember_token`.
3. Видалити `password_reset_tokens` для `old`; видалити з `sessions` записи `user_id = $user->id` та `id != $request->session()->getId()`.
4. Після коміту: `Notification::route('mail', $old)->notify(new EmailChangedNotification($newEmail))`. `$request->session()->regenerate()`.
- Альтернатива для п.3 — `Auth::logoutOtherDevices($password)`: потребує пароля, якого на кроці підтвердження немає; і діє лише з `AuthenticateSession` middleware, яке не підключене. Пряме видалення з `sessions` — надійніше для драйвера `database`.

### D5. Нотифікації
`ConfirmEmailChangeNotification` і `EmailChangedNotification` в `User/Notifications`, `ShouldQueue`, тексти українською за стилем `Authentication\Notifications\ResetPassword` (subject, greeting, action, термін дії, «якщо це були не ви…»). `EmailChangedNotification` містить нову адресу в маскованому вигляді (`re***@example.com`) і пораду змінити пароль.

### D6. Frontend
- `ShowProfileController` передає окремий проп `pending_email` (не через `UserTransformer`, щоб не світити його в адмінських списках).
- Форма живе в сторінці `pages/profile` (`ui/ProfileEmailForm.vue`, `model/email-change.ts`), а не в `features`, бо за FSD v2.1 код з одним споживачем лишається в сторінці: `useForm({ email, current_password })`, `route('profile.email.update')` напряму. Якщо є `pending_email` — `Message` «Ми надіслали лист на … Перейдіть за посиланням…» з кнопками «Надіслати ще раз» (`router.post`) і «Скасувати» (`router.delete`).
- Нова вкладка «Email» (`pi pi-envelope`) у `ProfilePage.vue`; flash-статус після підтвердження показується в цій вкладці (вкладку відкривати через query `?tab=email` у редиректі, логіка — `pages/profile/model/profile-tab.ts`).

## Risks / Trade-offs

- [Користувач помилився в новій адресі] → email не зміниться без підтвердження; очікувану зміну можна скасувати або перезаписати.
- [Нова адреса недоставна / лист у спамі] → кнопка повторного надсилання; поточний email продовжує працювати.
- [Зловмисник із сесією, але без пароля] → не пройде re-auth. [Зловмисник із паролем і сесією] → повний контроль у будь-якому разі; пом'якшення — сповіщення на стару адресу (якщо вона доставна).
- [Спам листами на довільну адресу] → re-auth + `throttle:6,1` на запит і повторне надсилання.
- [Гонка за адресу між двома користувачами] → повторна перевірка під блокуванням + unique-індекс; виняток unique-порушення перетворюється на ту саму помилку «адреса зайнята».
- [Перехоплений лист підтвердження] → без сесії власника посилання марне; термін 60 хв.

## Migration Plan

- Одна адитивна міграція (nullable-колонка), безпечна для відкату `migrate:rollback --step=1`. Бекфілу немає.
- Після деплою: `php artisan ziggy:generate`, `npm run build`. Черга має бути запущена (supervisor) для надсилання листів.
