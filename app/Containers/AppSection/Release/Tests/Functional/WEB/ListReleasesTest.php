<?php

namespace App\Containers\AppSection\Release\Tests\Functional\WEB;

use App\Containers\AppSection\Authorization\Enums\Permission;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Release\UI\WEB\Controllers\ListReleasesController;
use App\Containers\AppSection\User\Models\User;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ListReleasesController::class)]
final class ListReleasesTest extends WebTestCase
{
    /**
     * @return void
     */
    public function testUserWithPermissionSeesDraftsAndPublishedNewestFirst(): void
    {
        Release::factory()->published(now()->subDay())->createOne(['version' => '1.3.0', 'created_at' => now()->subDays(2)]);
        Release::factory()->draft()->createOne(['version' => '1.4.0', 'created_at' => now()->subDay()]);
        $user = User::factory()->withWorkspacePermissions(Permission::RELEASES_MANAGE)->createOne();

        $this->actingAs($user, 'web')
            ->get(route('settings.releases.index'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->component('settings')
                ->where('tab', 'releases')
                ->has('releases.data', 2)
                ->where('releases.data.0.version', '1.4.0')
                ->where('releases.data.0.published_at', null)
                ->where('releases.data.1.version', '1.3.0')
                ->whereType('releases.data.1.published_at', 'string')
                ->where('auth.user.permissions.manage_releases', true));
    }

    /**
     * @return void
     */
    public function testSuperAdminOpensReleasesTab(): void
    {
        $this->actingAs(User::factory()->superAdmin()->createOne(), 'web')
            ->get(route('settings.releases.index'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->component('settings')
                ->where('tab', 'releases')
                ->where('auth.user.permissions.manage_releases', true));
    }

    /**
     * @return void
     */
    public function testUserWithoutPermissionIsForbidden(): void
    {
        $user = User::factory()->withWorkspacePermissions(Permission::PROJECTS_CREATE, Permission::TEAM_VIEW)->createOne();

        $this->actingAs($user, 'web')
            ->get(route('settings.releases.index'))
            ->assertForbidden();
    }

    /**
     * @return void
     */
    public function testUserWithoutPermissionDoesNotGetManageFlag(): void
    {
        $this->actingAs(User::factory()->createOne(), 'web')
            ->get(route('projects.index'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->where('auth.user.permissions.manage_releases', false));
    }
}
