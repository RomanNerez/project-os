<?php

namespace App\Containers\AppSection\Release\Tests\Functional\WEB;

use App\Containers\AppSection\Authorization\Enums\Permission;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tasks\HasUnseenReleasesTask;
use App\Containers\AppSection\Release\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Release\UI\WEB\Controllers\UpdateReleaseController;
use App\Containers\AppSection\User\Models\User;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(UpdateReleaseController::class)]
final class UpdateReleaseTest extends WebTestCase
{
    /**
     * @return void
     */
    public function testEditingPublishedReleaseKeepsPublishedAtAndDoesNotReshowIt(): void
    {
        $publishedAt = now()->subDay()->startOfSecond();
        $release = Release::factory()->published($publishedAt)->createOne(['version' => '1.3.0']);
        $reader = User::factory()->createOne(['releases_seen_at' => now()]);
        $this->actingAs(User::factory()->withWorkspacePermissions(Permission::RELEASES_MANAGE)->createOne(), 'web');

        $this->update($release, ['version' => '1.3.1', 'body' => '<p>Виправлено</p>'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $release->refresh();
        self::assertSame('1.3.1', $release->version);
        self::assertSame('<p>Виправлено</p>', $release->body);
        self::assertTrue($publishedAt->equalTo($release->published_at));
        self::assertFalse(app(HasUnseenReleasesTask::class)->run($reader->fresh()));
    }

    /**
     * @return void
     */
    public function testKeepingOwnVersionIsNotADuplicate(): void
    {
        $release = Release::factory()->createOne(['version' => '1.4.0']);
        $this->actingAs(User::factory()->superAdmin()->createOne(), 'web');

        $this->update($release, ['version' => '1.4.0'])->assertSessionHasNoErrors();
    }

    /**
     * @return void
     */
    public function testRejectsVersionOfAnotherRelease(): void
    {
        Release::factory()->createOne(['version' => '1.3.0']);
        $release = Release::factory()->createOne(['version' => '1.4.0']);
        $this->actingAs(User::factory()->superAdmin()->createOne(), 'web');

        $this->update($release, ['version' => '1.3.0'])->assertSessionHasErrors('version');

        self::assertSame('1.4.0', $release->fresh()?->version);
    }

    /**
     * @return void
     */
    public function testUserWithoutPermissionIsForbidden(): void
    {
        $release = Release::factory()->createOne(['version' => '1.4.0']);
        $this->actingAs(User::factory()->createOne(), 'web');

        $this->update($release, ['version' => '2.0.0'])->assertForbidden();

        self::assertSame('1.4.0', $release->fresh()?->version);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function update(Release $release, array $overrides): TestResponse
    {
        return $this->patch(route('settings.releases.update', ['release' => $release->id]), [
            'version' => $release->version,
            'body' => $release->body,
            ...$overrides,
        ]);
    }
}
