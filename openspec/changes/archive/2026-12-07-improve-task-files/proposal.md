## Why

Користувачі вже можуть прикріплювати файли до задач, але завантаження файлів понад 10 МБ падає з помилкою, бо `spatie/laravel-medialibrary` обмежує `max_file_size` до 10 МБ. Крім того, форма не підказує максимальний розмір файлу, а картка завантаженого файлу недороблена: кнопка перегляду нічого не робить, а скачати файл неможливо.

## What Changes

- Підняти максимальний розмір файлу задачі до 50 МБ: `max_file_size` у `media-library.php` та валідація в `UploadProjectTaskFilesRequest` (`max:51200`).
- Тип файлу не обмежується: задача приймає будь-які файли (крім серверних скриптів, які блокує сама `spatie/laravel-medialibrary`), обмеження лише за розміром.
- На фронтенді у `TaskUploadFiles` показати підказку з максимальним розміром і передати `maxFileSize` у PrimeVue `FileUpload`, щоб завеликі файли відсіювались ще до відправки.
- Доробити картку файлу (`MediaPreview`): кнопка «Переглянути» відкриває оригінал файлу в новій вкладці; мініатюра показується лише для растрових зображень (`jpeg`, `png`, `webp`, `gif`), для решти (відео, архіви, документи) — іконка файлу.
- Додати нову дію «Скачати файл»: маршрут `GET projects/{project}/tasks/{task}/media/{media}/download` (`projects.tasks.media.download`), що віддає файл як вкладення з оригінальною назвою (зокрема кириличною) через `response()->download`, лише для учасників проєкту задачі; на картці — кнопка «Скачати».

## Capabilities

### New Capabilities
- `task-files`: прикріплення файлів до задач — обмеження розміру, перегляд, скачування та видалення файлів задачі.

### Modified Capabilities
<!-- Немає: поведінка файлів задач раніше не була описана в specs. -->

## Impact

- Backend: `Media/Configs/media-library.php`, `Task/UI/WEB/Requests/UploadProjectTaskFilesRequest.php`, нові `Media/UI/WEB/{Routes,Controllers,Requests}/DownloadProjectTaskMedia*`, `Media/Policies/MediaPolicy.php` (нова здатність `download`), `Task/Policies/TaskPolicy.php` (`viewFiles`), `Task/UI/API/Transformers/TaskTransformer.php` (прапорець `permissions.view_files`).
- Frontend: `features/task-upload-files` (обмеження та підказка), `entities/media/ui/MediaPreview.vue` (перегляд, скачування, іконка), `widgets/task-edit-form-modal/ui/TaskEditFormModal.vue` (передача URL-ів), `resources/js/ziggy.js` після `ziggy:generate`.
- Інфраструктура: PHP (`upload_max_filesize`/`post_max_size` = 1G) і nginx (`client_max_body_size 1G`) у контейнері `app` уже дозволяють 50 МБ — змін не потрібно.
- Тести: нові Functional-тести на завантаження (розмір, довільний тип) та скачування.
