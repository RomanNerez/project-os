<?php

namespace App\Containers\AppSection\Release\Tests\Functional\WEB;

use App\Containers\AppSection\Authorization\Enums\Permission;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Release\UI\WEB\Controllers\DeleteReleaseController;
use App\Containers\AppSection\User\Models\User;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(DeleteReleaseController::class)]
final class DeleteReleaseTest extends WebTestCase
{
    /**
     * @return void
     */
    public function testDeletesRelease(): void
    {
        $release = Release::factory()->published()->createOne();
        $this->actingAs(User::factory()->withWorkspacePermissions(Permission::RELEASES_MANAGE)->createOne(), 'web');

        $this->delete(route('settings.releases.destroy', ['release' => $release->id]))->assertRedirect();

        self::assertNull(Release::find($release->id));
    }

    /**
     * @return void
     */
    public function testUserWithoutPermissionIsForbidden(): void
    {
        $release = Release::factory()->createOne();
        $this->actingAs(User::factory()->createOne(), 'web');

        $this->delete(route('settings.releases.destroy', ['release' => $release->id]))->assertForbidden();

        self::assertNotNull(Release::find($release->id));
    }
}
