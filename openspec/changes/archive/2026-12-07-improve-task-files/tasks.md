# Tasks

## 1. Ліміт розміру файлів (backend)

- [x] 1.1 У `app/Containers/AppSection/Media/Configs/media-library.php` змінити `max_file_size` на `1024 * 1024 * 50` (коментар `// 50MB`); перевірити `php artisan config:show media-library.max_file_size` = 52428800
- [x] 1.2 У `UploadProjectTaskFilesRequest::rules()` для `files.*` додати `max:51200` (без обмеження типу); додати PHPDoc до методів, де його бракує
- [x] 1.3 Розширити `Task/Tests/Functional/WEB/UploadProjectTaskFilesTest.php`: файл 30 МБ (`UploadedFile::fake()->create('a.pdf', 30 * 1024, 'application/pdf')`) зберігається; файли `.mp4`/`.zip`/`.exe` зберігаються; файл 51 МБ дає помилку валідації `files.0` і не створює записів у `media`; перевірити `vendor/bin/phpunit --filter UploadProjectTaskFilesTest` у testing-стеку

## 2. Скачування файлу (backend)

- [x] 2.1 Додати `TaskPolicy::viewFiles` (лише учасник проєкту: `$task->project->hasParticipant($user)`) і `MediaPolicy::download` (власник — `Task` і `can('viewFiles', $owner)`) з PHPDoc
- [x] 2.2 Створити `Media/UI/WEB/Requests/DownloadProjectTaskMediaRequest` (`authorize()` → `can('download', $this->route('media'))`), `Media/UI/WEB/Controllers/DownloadProjectTaskMediaController` (повертає `response()->download($media->getPath(), $media->file_name)`, щоб зберегти кириличну назву) і маршрут `Media/UI/WEB/Routes/DownloadProjectTaskMedia.v1.private.php` — `GET projects/{project}/tasks/{task}/media/{media}/download`, `auth:web`, `scopeBindings()`, ім'я `projects.tasks.media.download`; перевірити `php artisan route:list --name=projects.tasks.media`
- [x] 2.3 Створити `Media/Tests/Functional/WEB/DownloadProjectTaskMediaTest.php` (`#[CoversClass(DownloadProjectTaskMediaController::class)]`, за зразком `DeleteProjectTaskMediaTest`): учасник і власник проєкту отримують 200; автор задачі без ролі в проєкті — 403 з `Content-Disposition: attachment; filename=...`; кирилична назва передається в `filename*=utf-8''...`; сторонній користувач — 403; медіа іншої задачі — 404; гість — редірект на логін; перевірити `vendor/bin/phpunit --filter DownloadProjectTaskMediaTest`
- [x] 2.4 Запустити `php artisan ziggy:generate` і перевірити, що `projects.tasks.media.download` є в `resources/js/ziggy.js`
- [x] 2.5 Запустити `vendor/bin/phpstan` і php-cs-fixer лише на змінених/нових PHP-файлах; без нових помилок

## 3. Обмеження у формі завантаження (frontend)

- [x] 3.1 Додати `resources/js/features/task-upload-files/model/constants.ts` з `TASK_FILE_MAX_SIZE` (50 МБ у байтах) і текстом підказки
- [ ] 3.2 У `TaskUploadFiles.vue` передати в `FileUpload` `:max-file-size` і `invalid-file-size-message` українською, вивести в `#header` підказку «Будь-які файли · до 50 МБ», а повідомлення валідації — у слоті `#content`; перевірити в браузері, що файл 60 МБ не потрапляє в чергу і показується повідомлення

## 4. Картка файлу: перегляд і скачування (frontend)

- [x] 4.1 Переробити `entities/media/ui/MediaPreview.vue`: пропи `previewUrl`, `originUrl`, `mimeType`, опційний `downloadUrl`; мініатюра лише для `image/jpeg|png|webp|gif` і ховається при помилці завантаження, інакше іконка (`FilePdf` для PDF, `File` для решти: відео, архіви, SVG); кнопка «Переглянути» (`Eye`) — посилання на `originUrl` з `target="_blank" rel="noopener"`; кнопка «Скачати» (`Download`) — посилання на `downloadUrl`, лише якщо він переданий; прибрати подію `onDownload`; виправити `aria-label`
- [x] 4.2 У `TaskEditFormModal.vue` передати `preview-url`, `origin-url`, `mime-type` та `download-url` через `route('projects.tasks.media.download', { project, task, media })` лише коли `task.permissions.view_files` (новий прапорець у `TaskTransformer` і `TaskPermissions`); у `TaskUploadFiles.vue` для файлів у черзі передати `blob:` URL як `preview-url`/`origin-url` і `mime-type` без `download-url`
- [ ] 4.3 Запустити `npm run type-check` без помилок і перевірити в браузері: «Переглянути» відкриває зображення та PDF у новій вкладці, «Скачати» завантажує файл з оригінальною назвою, видалення працює як раніше, у відео, архівів та інших не-зображень немає зламаної мініатюри

## 5. Інтеграційна перевірка

- [ ] 5.1 Завантажити реальний файл 40 МБ через UI в dev-стеку: без помилки «файл завеликий», файл з'являється в задачі, його можна переглянути і скачати
- [x] 5.2 Запустити `openspec validate improve-task-files --strict` без помилок
