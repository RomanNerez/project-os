<?php

namespace App\Containers\AppSection\Release\Tests\Functional\WEB;

use App\Containers\AppSection\Release\Models\Release;
use App\Containers\AppSection\Release\Tests\Functional\WebTestCase;
use App\Containers\AppSection\Release\UI\WEB\Controllers\MarkReleasesSeenController;
use App\Containers\AppSection\User\Models\User;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(MarkReleasesSeenController::class)]
final class MarkReleasesSeenTest extends WebTestCase
{
    /**
     * @return void
     */
    public function testUnseenFlagIsClearedAfterMarkingSeen(): void
    {
        $release = Release::factory()->published(now()->subHour())->createOne();
        $user = User::factory()->createOne(['releases_seen_at' => null]);
        $this->actingAs($user, 'web');

        $this->postJson(route('releases.seen'), ['seen_until' => $release->published_at?->toIso8601String()])
            ->assertOk();

        $this->get(route('projects.index'))
            ->assertInertia(static fn (AssertableInertia $page) => $page->where('auth.user.has_unseen_releases', false));
        $this->getJson(route('releases.unseen'))->assertJsonCount(0, 'data');
    }

    /**
     * @return void
     */
    public function testReleasePublishedAfterSeenUntilStaysUnseen(): void
    {
        $shown = Release::factory()->published(now()->subMinutes(10))->createOne(['version' => '1.3.0']);
        Release::factory()->published(now()->subMinute())->createOne(['version' => '1.4.0']);
        $user = User::factory()->createOne(['releases_seen_at' => null]);
        $this->actingAs($user, 'web');

        $this->postJson(route('releases.seen'), ['seen_until' => $shown->published_at?->toIso8601String()])
            ->assertOk();

        $this->getJson(route('releases.unseen'))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.version', '1.4.0');
    }

    /**
     * @return void
     */
    public function testSeenMarkIsCappedAtNow(): void
    {
        $this->freezeSecond();
        $user = User::factory()->createOne(['releases_seen_at' => null]);

        $this->actingAs($user, 'web')
            ->postJson(route('releases.seen'), ['seen_until' => now()->addYear()->toIso8601String()])
            ->assertOk();

        self::assertTrue(now()->equalTo($user->fresh()?->releases_seen_at));
    }

    /**
     * @return void
     */
    public function testSeenMarkNeverMovesBack(): void
    {
        $seenAt = now()->subHour()->startOfSecond();
        $user = User::factory()->createOne(['releases_seen_at' => $seenAt]);

        $this->actingAs($user, 'web')
            ->postJson(route('releases.seen'), ['seen_until' => now()->subYear()->toIso8601String()])
            ->assertOk();

        self::assertTrue($seenAt->equalTo($user->fresh()?->releases_seen_at));
    }

    /**
     * @return void
     */
    public function testRequiresSeenUntil(): void
    {
        $this->actingAs(User::factory()->createOne(), 'web')
            ->postJson(route('releases.seen'), [])
            ->assertJsonValidationErrors('seen_until');
    }
}
