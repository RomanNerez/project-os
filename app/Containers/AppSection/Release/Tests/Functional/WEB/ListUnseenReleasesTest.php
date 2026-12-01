<?php

namespace App\Containers\AppSection\Release\Tests\Functional\WEB;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Release\UI\WEB\Controllers\ListUnseenReleasesController;
use App\Containers\AppSection\User\Models\User;
use App\Ship\Middleware\HandleInertiaRequests;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ListUnseenReleasesController::class)]
#[CoversClass(HandleInertiaRequests::class)]
final class ListUnseenReleasesTest extends WebTestCase
{
    /**
     * @return void
     */
    public function testReturnsOnlyUnseenPublishedReleasesNewestFirst(): void
    {
        $user = User::factory()->createOne(['releases_seen_at' => now()->subDays(3)]);
        Release::factory()->published(now()->subDays(5))->createOne(['version' => '1.2.0']);
        Release::factory()->published(now()->subDays(2))->createOne(['version' => '1.3.0']);
        Release::factory()->published(now()->subDay())->createOne(['version' => '1.4.0']);
        Release::factory()->draft()->createOne(['version' => '1.5.0']);

        $this->actingAs($user, 'web')
            ->getJson(route('releases.unseen'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.version', '1.4.0')
            ->assertJsonPath('data.1.version', '1.3.0');
    }

    /**
     * @return void
     */
    public function testUserWhoNeverSawReleasesGetsAllPublished(): void
    {
        $user = User::factory()->createOne(['releases_seen_at' => null]);
        Release::factory()->published(now()->subYear())->createOne(['version' => '1.0.0']);
        Release::factory()->published(now()->subDay())->createOne(['version' => '1.1.0']);

        $this->actingAs($user, 'web')
            ->getJson(route('releases.unseen'))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->get(route('projects.index'))
            ->assertInertia(static fn (AssertableInertia $page) => $page->where('auth.user.has_unseen_releases', true));
    }

    /**
     * @return void
     */
    public function testDraftsDoNotRaiseUnseenFlag(): void
    {
        Release::factory()->draft()->createOne();

        $this->actingAs(User::factory()->createOne(['releases_seen_at' => null]), 'web')
            ->get(route('projects.index'))
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page) => $page->where('auth.user.has_unseen_releases', false));
    }

    /**
     * @return void
     */
    public function testUnpublishedReleaseIsNoLongerShown(): void
    {
        $release = Release::factory()->published()->createOne();
        $release->update(['published_at' => null]);

        $this->actingAs(User::factory()->createOne(['releases_seen_at' => null]), 'web')
            ->getJson(route('releases.unseen'))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /**
     * @return void
     */
    public function testGuestCannotListReleases(): void
    {
        $this->getJson(route('releases.unseen'))->assertUnauthorized();
    }
}
