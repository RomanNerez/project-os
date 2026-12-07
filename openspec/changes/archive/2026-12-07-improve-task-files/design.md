## Context

- Завантаження: `POST projects/{project}/tasks/{task}/files` → `UploadProjectTaskFilesController` → `UploadTaskFilesAction` (`addMultipleMediaFromRequest(['files'])`). `UploadProjectTaskFilesRequest` валідує лише `files.*: file` — без розміру і типу.
- Ліміт 10 МБ іде з `Media/Configs/media-library.php` (`max_file_size`); бібліотека кидає `FileIsTooBig`, що дає 500, а не помилку валідації.
- PHP у контейнері `app` (`upload_max_filesize`/`post_max_size` = 1G) і nginx (`client_max_body_size 1G`) уже пропускають 50 МБ. `supervisor/custom-php.ini` (20M) стосується лише черг і на HTTP-завантаження не впливає.
- `MediaTransformer` віддає `origin_url` і `preview_url` (конверсія `preview` з `Task::registerMediaConversions`). Для не-зображень конверсія не генерується, тож `preview_url` веде на неіснуючий файл — картка показує зламаний `<img>`.
- `MediaPreview.vue` має кнопку з іконкою `Download`, що емітить `onDownload`, але `TaskEditFormModal` подію не обробляє — тому «перегляд» не працює.
- Видалення: `DELETE projects/{project}/tasks/{task}/media/{media}` зі `scopeBindings()` і `MediaPolicy::delete` → `TaskPolicy::deleteFiles`. Скачування повторює цей шаблон.

## Goals / Non-Goals

**Goals:**
- Помилка розміру повертається як помилка валідації (422/redirect з errors), а не 500.
- Скачування проходить через бекенд з перевіркою доступу і оригінальною назвою файлу, зокрема кириличною.

**Non-Goals:**
- Приватний диск / підписані URL для перегляду: файли лишаються на `public` диску, «Переглянути» відкриває публічний `origin_url`, як і зараз.
- Зміна обмежень для фінансових чеків і аватарів (свої `ACCEPT` у `FinanceMainFields`/`ProfileInfoForm`).
- Вбудований переглядач (lightbox) — лише нова вкладка.

## Decisions

1. **Ліміт розміру в двох місцях.** `max_file_size` у `media-library.php` → `1024 * 1024 * 50`; у `UploadProjectTaskFilesRequest` правило `max:51200` (КБ). Валідація спрацьовує раніше за бібліотеку і дає зрозуміле повідомлення; конфіг бібліотеки — страховка для інших шляхів додавання медіа (сидери, CLI).

2. **Тип файлу не обмежується.** `files.*` => `['file', 'max:51200']`. Користувачі прикріплюють до задач довільні файли (відео, архіви, макети), тож список дозволених типів не ведеться. Серверні скрипти (`php`, `phtml`, `cgi`, `asp`, `jsp` тощо) і далі відхиляє `disallowed_extensions` бібліотеки.

3. **Фронтенд-обмеження — константи у фічі.** У `features/task-upload-files/model/constants.ts`: `TASK_FILE_MAX_SIZE = 50 * 1024 * 1024` і текст підказки. Передаються у PrimeVue `FileUpload` як `:max-file-size` і `invalid-file-size-message`; підказка виводиться в `#header`, а повідомлення валідації — у перевизначеному слоті `#content` (слот-проп `messages`). Ліміт дублює правило з Request. Альтернатива — віддавати обмеження з бекенду пропом — відкинута, бо задача рендериться на кількох сторінках (`tasks`, `project`) і це зачепило б кілька контролерів заради статичних значень.

4. **Картка файлу.** `MediaPreview` отримує пропи `previewUrl` (мініатюра), `originUrl` (для перегляду), `mimeType`, опційний `downloadUrl`. Мініатюра показується лише для `image/jpeg`, `image/png`, `image/webp`, `image/gif` (для них є конверсія `preview`), а також ховається, якщо `<img>` не завантажився; інакше — іконка (`FilePdf` для PDF, загальна `File` для решти: відео, архіви, SVG тощо). «Переглянути» — `<a :href="originUrl" target="_blank" rel="noopener">` (кнопка `Eye`); «Скачати» — `<a :href="downloadUrl">` (кнопка `Download`), рендериться лише коли `downloadUrl` передано (у файлів у черзі його немає; для них «Переглянути» відкриває `blob:` URL). Подію `onDownload` прибрати. Посилання замість `window.open` — без JS і працює middle-click.

5. **Маршрут скачування.** `Media/UI/WEB/Routes/DownloadProjectTaskMedia.v1.private.php`: `GET projects/{project}/tasks/{task}/media/{media}/download`, `auth:web`, `scopeBindings()`, ім'я `projects.tasks.media.download`. `DownloadProjectTaskMediaController` повертає `response()->download($media->getPath(), $media->file_name)` — Laravel ставить `Content-Disposition: attachment; filename=<ASCII>; filename*=utf-8''<оригінал>`, тож кирилична назва зберігається. `Responsable` від Spatie відкинуто: він транслітерує назву через `Str::ascii` («Звіт.pdf» → «Zvit.pdf»). Окрема Action/Task не потрібна, бо немає роботи з репозиторієм. `DownloadProjectTaskMediaRequest::authorize()` → `can('download', $media)`.

6. **Політика.** `MediaPolicy::download` — власник має бути `Task` і `$user->can('viewFiles', $owner)`; `TaskPolicy::viewFiles` = лише учасник проєкту (`hasParticipant`: власник або член з будь-якою роллю); автор задачі без ролі в проєкті скачувати не може, на відміну від `comment`/`uploadFiles`. `TaskTransformer` віддає це як `permissions.view_files`, і `TaskEditFormModal` передає `download-url` лише за цим прапорцем. URL на фронтенді будується через Ziggy `route('projects.tasks.media.download', {...})` напряму, без обгортки в `mediaRoutes`.

## Risks / Trade-offs

- [Ліміт на фронті і бекенді може розійтися] → обидва місця згадані в tasks; бекенд лишається джерелом істини, тож розбіжність дає лише помилку валідації, а не дірку.
- [Довільні типи на `public` диску: HTML/SVG, відкриті через «Переглянути» з того ж origin, виконують JS (stored XSS)] → ризик прийнято свідомо; пом'якшення (окремий домен для файлів, приватний диск або заборона `html`/`svg`) — окрема зміна.
- [«Переглянути» відкриває публічний URL без перевірки доступу] → так працює і зараз (`origin_url`); перехід на приватний диск — окрема зміна.
- [Браузер може скачати, а не показати, файли на кшталт `docx`/`zip` при перегляді] → очікувано: інлайн-перегляд залежить від браузера.
