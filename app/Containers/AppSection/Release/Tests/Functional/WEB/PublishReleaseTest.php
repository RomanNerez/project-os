<?php

namespace App\Containers\AppSection\Release\Tests\Functional\WEB;

use App\Containers\AppSection\Authorization\Enums\Permission;
use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Release\UI\WEB\Controllers\PublishReleaseController;
use App\Containers\AppSection\Release\UI\WEB\Controllers\UnpublishReleaseController;
use App\Containers\AppSection\User\Models\User;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(PublishReleaseController::class)]
#[CoversClass(UnpublishReleaseController::class)]
final class PublishReleaseTest extends WebTestCase
{
    /**
     * @return void
     */
    public function testPublishesDraft(): void
    {
        $this->freezeSecond();
        $release = Release::factory()->draft()->createOne();
        $this->actingAs(User::factory()->withWorkspacePermissions(Permission::RELEASES_MANAGE)->createOne(), 'web');

        $this->post(route('settings.releases.publish', ['release' => $release->id]))->assertRedirect();

        self::assertTrue(now()->equalTo($release->fresh()?->published_at));
    }

    /**
     * @return void
     */
    public function testUnpublishesRelease(): void
    {
        $release = Release::factory()->published()->createOne();
        $this->actingAs(User::factory()->superAdmin()->createOne(), 'web');

        $this->delete(route('settings.releases.unpublish', ['release' => $release->id]))->assertRedirect();

        self::assertNull($release->fresh()?->published_at);
    }

    /**
     * @return void
     */
    public function testUserWithoutPermissionCannotPublishOrUnpublish(): void
    {
        $draft = Release::factory()->draft()->createOne();
        $published = Release::factory()->published()->createOne();
        $this->actingAs(User::factory()->createOne(), 'web');

        $this->post(route('settings.releases.publish', ['release' => $draft->id]))->assertForbidden();
        $this->delete(route('settings.releases.unpublish', ['release' => $published->id]))->assertForbidden();

        self::assertNull($draft->fresh()?->published_at);
        self::assertNotNull($published->fresh()?->published_at);
    }
}
