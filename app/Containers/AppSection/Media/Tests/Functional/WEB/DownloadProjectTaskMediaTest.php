<?php

namespace App\Containers\AppSection\Media\Tests\Functional\WEB;

use App\Containers\AppSection\Authentication\UI\WEB\Controllers\LoginController;
use App\Containers\AppSection\Media\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Media\UI\WEB\Controllers\DownloadProjectTaskMediaController;
use App\Containers\AppSection\Project\Enums\ProjectRole;
use App\Containers\AppSection\Project\Enums\ProjectStatus;
use App\Containers\AppSection\Project\Models\Project;
use App\Containers\AppSection\Task\Enums\TaskStatus;
use App\Containers\AppSection\Task\Models\Task;
use App\Containers\AppSection\User\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[CoversClass(DownloadProjectTaskMediaController::class)]
final class DownloadProjectTaskMediaTest extends WebTestCase
{
    /** @var User */
    private User $user;

    /** @var Project */
    private Project $project;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->user = User::factory()->createOne();
        $this->actingAs($this->user, 'web');

        $this->project = Project::create([
            'user_id' => User::factory()->createOne()->id,
            'title' => 'Проєкт',
            'description' => 'Тестовий проєкт',
            'status' => ProjectStatus::IN_PROGRESS->value,
            'budget' => 1000,
        ]);
    }

    /**
     * @return void
     */
    public function testTaskCreatorWithoutProjectRoleCannotDownloadFile(): void
    {
        $media = $this->createMedia(creator: $this->user);

        $this->downloadMedia($media)->assertForbidden();
    }

    /**
     * @return void
     */
    public function testProjectOwnerDownloadsFile(): void
    {
        $this->project->update(['user_id' => $this->user->id]);
        $media = $this->createMedia();

        $this->downloadMedia($media)
            ->assertOk()
            ->assertDownload('notes.pdf');
    }

    /**
     * @return array<string, array{ProjectRole}>
     */
    public static function memberRoles(): array
    {
        return [
            'admin' => [ProjectRole::ADMIN],
            'executor' => [ProjectRole::EXECUTOR],
            'client' => [ProjectRole::CLIENT],
        ];
    }

    /**
     * @param ProjectRole $role
     * @return void
     */
    #[DataProvider('memberRoles')]
    public function testMemberWithAnyRoleDownloadsFile(ProjectRole $role): void
    {
        $this->project->members()->attach($this->user->id, ['role' => $role->value]);
        $media = $this->createMedia();

        $this->downloadMedia($media)
            ->assertOk()
            ->assertDownload('notes.pdf');
    }

    /**
     * @return void
     */
    public function testKeepsCyrillicFileName(): void
    {
        $this->project->update(['user_id' => $this->user->id]);
        $media = $this->createMedia(fileName: 'Звіт.pdf');

        $this->downloadMedia($media)->assertHeader('Content-Disposition', "attachment; filename=Zvit.pdf; filename*=utf-8''" . rawurlencode('Звіт.pdf'));
    }

    /**
     * @return void
     */
    public function testOutsiderCannotDownloadFile(): void
    {
        $media = $this->createMedia();

        $this->downloadMedia($media)->assertForbidden();
    }

    /**
     * @return void
     */
    public function testFileFromAnotherTaskIsNotFound(): void
    {
        $this->project->update(['user_id' => $this->user->id]);
        $media = $this->createMedia();
        $otherTask = $this->createMedia()->model;
        self::assertInstanceOf(Task::class, $otherTask);

        $this->downloadMedia($media, $otherTask)->assertNotFound();
    }

    /**
     * @return void
     */
    public function testGuestIsRedirectedToLogin(): void
    {
        $media = $this->createMedia();
        auth('web')->logout();

        $this->downloadMedia($media)->assertRedirect(action([LoginController::class, 'showForm']));
    }

    /**
     * @param Media $media
     * @param Task|null $task
     * @return TestResponse
     */
    private function downloadMedia(Media $media, Task|null $task = null): TestResponse
    {
        return $this->get(action(DownloadProjectTaskMediaController::class, [
            'project' => $this->project->id,
            'task' => $task->id ?? $media->model_id,
            'media' => $media->id,
        ]));
    }

    /**
     * @param User|null $creator
     * @param string $fileName
     * @return Media
     */
    private function createMedia(User|null $creator = null, string $fileName = 'notes.pdf'): Media
    {
        $task = Task::create([
            'user_id' => ($creator ?? $this->project->user)->id,
            'project_id' => $this->project->id,
            'title' => 'Задача',
            'status' => TaskStatus::TODO->value,
        ]);

        return $task
            ->addMedia(UploadedFile::fake()->create($fileName, 10, 'application/pdf'))
            ->toMediaCollection();
    }
}
