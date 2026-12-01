<?php

namespace App\Containers\AppSection\User\Tests\Functional\WEB;

use App\Containers\AppSection\Authentication\UI\WEB\Controllers\LoginController;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Notifications\ConfirmEmailChangeNotification;
use App\Containers\AppSection\User\Notifications\EmailChangedNotification;
use App\Containers\AppSection\User\Tests\Functional\WebTestCase;
use App\Containers\AppSection\User\UI\WEB\Controllers\ConfirmEmailChangeController;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ConfirmEmailChangeController::class)]
final class ConfirmEmailChangeTest extends WebTestCase
{
    /** @var User */
    private User $user;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->user = User::factory()->unverified()->createOne([
            'email' => 'old@example.com',
            'pending_email' => 'real@example.com',
            'remember_token' => 'old-remember-token',
        ]);
    }

    /**
     * @return void
     */
    public function testConfirmsNewEmail(): void
    {
        $this->actingAs($this->user, 'web')
            ->get($this->confirmationUrl('real@example.com'))
            ->assertRedirect(route('profile.show', ['tab' => 'email']))
            ->assertInertiaFlash('status');

        $this->user->refresh();
        self::assertSame('real@example.com', $this->user->email);
        self::assertNotNull($this->user->email_verified_at);
        self::assertNull($this->user->pending_email);
        self::assertNotSame('old-remember-token', $this->user->getRememberToken());

        Notification::assertSentOnDemand(
            EmailChangedNotification::class,
            static fn (EmailChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => 'old@example.com' === $notifiable->routeNotificationFor('mail')
                && 'real@example.com' === $notification->newEmail,
        );
    }

    /**
     * @return void
     */
    public function testExpiredLinkDoesNotChangeEmail(): void
    {
        $url = $this->confirmationUrl('real@example.com');

        $this->travel(61)->minutes();

        $this->actingAs($this->user, 'web')
            ->get($url)
            ->assertRedirect(route('profile.show', ['tab' => 'email']))
            ->assertInertiaFlash('error');

        $this->assertEmailUnchanged();
    }

    /**
     * @return void
     */
    public function testForgedSignatureDoesNotChangeEmail(): void
    {
        $this->actingAs($this->user, 'web')
            ->get($this->confirmationUrl('real@example.com') . 'tampered')
            ->assertRedirect(route('profile.show', ['tab' => 'email']))
            ->assertInertiaFlash('error');

        $this->assertEmailUnchanged();
    }

    /**
     * @return void
     */
    public function testGuestIsRedirectedToLogin(): void
    {
        $this->get($this->confirmationUrl('real@example.com'))
            ->assertRedirect(action([LoginController::class, 'showForm']));

        $this->assertEmailUnchanged();
    }

    /**
     * @return void
     */
    public function testOtherUserIsForbidden(): void
    {
        $other = User::factory()->createOne(['email' => 'other@example.com', 'pending_email' => 'another@example.com']);

        $this->actingAs($other, 'web')
            ->get($this->confirmationUrl('real@example.com'))
            ->assertForbidden();

        $this->assertEmailUnchanged();
        self::assertSame('other@example.com', $other->refresh()->email);
    }

    /**
     * @return void
     */
    public function testLinkForReplacedPendingEmailIsRejected(): void
    {
        $url = $this->confirmationUrl('real@example.com');
        $this->user->update(['pending_email' => 'second@example.com']);

        $this->actingAs($this->user, 'web')->get($url)->assertForbidden();

        self::assertSame('old@example.com', $this->user->refresh()->email);
        self::assertSame('second@example.com', $this->user->pending_email);
    }

    /**
     * @return void
     */
    public function testLinkAfterCancellationIsRejected(): void
    {
        $url = $this->confirmationUrl('real@example.com');
        $this->user->update(['pending_email' => null]);

        $this->actingAs($this->user, 'web')->get($url)->assertForbidden();

        self::assertSame('old@example.com', $this->user->refresh()->email);
    }

    /**
     * @return void
     */
    public function testEmailTakenBeforeConfirmationIsRejected(): void
    {
        User::factory()->createOne(['email' => 'Real@Example.com']);

        $this->actingAs($this->user, 'web')
            ->get($this->confirmationUrl('real@example.com'))
            ->assertRedirect(route('profile.show', ['tab' => 'email']))
            ->assertInertiaFlash('error');

        $this->user->refresh();
        self::assertSame('old@example.com', $this->user->email);
        self::assertNull($this->user->pending_email);
        Notification::assertNothingSent();
    }

    /**
     * @return void
     */
    public function testDeletesOtherSessionsAndKeepsCurrent(): void
    {
        $currentSessionId = Str::random(40);
        $otherUser = User::factory()->createOne();
        $this->insertSession($currentSessionId, $this->user->id);
        $this->insertSession('other-device-session', $this->user->id);
        $this->insertSession('other-user-session', $otherUser->id);

        $this->actingAs($this->user, 'web')
            ->withCookie(config()->string('session.cookie'), $currentSessionId)
            ->get($this->confirmationUrl('real@example.com'))
            ->assertRedirect();

        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId]);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-user-session']);
    }

    /**
     * @return void
     */
    public function testDeletesPasswordResetTokensForOldEmail(): void
    {
        DB::table('password_reset_tokens')->insert(['email' => 'old@example.com', 'token' => 'hashed-token', 'created_at' => now()]);

        $this->actingAs($this->user, 'web')
            ->get($this->confirmationUrl('real@example.com'))
            ->assertRedirect();

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old@example.com']);
    }

    /**
     * @param string $pendingEmail
     * @return string
     */
    private function confirmationUrl(string $pendingEmail): string
    {
        return (new ConfirmEmailChangeNotification($pendingEmail))->confirmationUrl();
    }

    /**
     * @return void
     */
    private function assertEmailUnchanged(): void
    {
        $this->user->refresh();
        self::assertSame('old@example.com', $this->user->email);
        self::assertSame('real@example.com', $this->user->pending_email);
        Notification::assertNothingSent();
    }

    /**
     * @param string $id
     * @param int $userId
     * @return void
     */
    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);
    }
}
