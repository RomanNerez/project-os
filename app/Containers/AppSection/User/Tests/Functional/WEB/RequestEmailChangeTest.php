<?php

namespace App\Containers\AppSection\User\Tests\Functional\WEB;

use App\Containers\AppSection\Authentication\UI\WEB\Controllers\LoginController;
use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Notifications\ConfirmEmailChangeNotification;
use App\Containers\AppSection\User\Tests\Functional\WebTestCase;
use App\Containers\AppSection\User\UI\WEB\Controllers\RequestEmailChangeController;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(RequestEmailChangeController::class)]
final class RequestEmailChangeTest extends WebTestCase
{
    private const PASSWORD = 'Secret-pa$$word1';

    /** @var User */
    private User $user;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->user = User::factory()->createOne(['email' => 'old@example.com', 'password' => self::PASSWORD]);
        $this->actingAs($this->user, 'web');
    }

    /**
     * @return void
     */
    public function testStoresPendingEmailAndSendsConfirmationToNewAddress(): void
    {
        $this->requestChange()->assertRedirect()->assertSessionHasNoErrors();

        $this->user->refresh();
        self::assertSame('old@example.com', $this->user->email);
        self::assertSame('real@example.com', $this->user->pending_email);

        Notification::assertSentOnDemand(
            ConfirmEmailChangeNotification::class,
            static fn (ConfirmEmailChangeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => 'real@example.com' === $notifiable->routeNotificationFor('mail'),
        );
        Notification::assertSentOnDemandTimes(ConfirmEmailChangeNotification::class, 1);
        Notification::assertNothingSentTo($this->user);
    }

    /**
     * @return void
     */
    public function testRejectsWrongCurrentPassword(): void
    {
        $this->requestChange(['current_password' => 'wrong'])->assertSessionHasErrors('current_password');

        self::assertNull($this->user->refresh()->pending_email);
        Notification::assertNothingSent();
    }

    /**
     * @return void
     */
    public function testRejectsEmailTakenInDifferentCase(): void
    {
        User::factory()->createOne(['email' => 'Taken@Example.com']);

        $this->requestChange(['email' => 'taken@example.com'])->assertSessionHasErrors('email');

        self::assertNull($this->user->refresh()->pending_email);
        Notification::assertNothingSent();
    }

    /**
     * @return void
     */
    public function testRejectsCurrentEmailInDifferentCase(): void
    {
        $this->requestChange(['email' => 'Old@Example.com'])->assertSessionHasErrors('email');

        self::assertNull($this->user->refresh()->pending_email);
        Notification::assertNothingSent();
    }

    /**
     * @return void
     */
    public function testGuestIsRedirectedToLogin(): void
    {
        auth('web')->logout();

        $this->requestChange()->assertRedirect(action([LoginController::class, 'showForm']));

        self::assertNull($this->user->refresh()->pending_email);
        Notification::assertNothingSent();
    }

    /**
     * @return void
     */
    public function testNewRequestReplacesPendingEmail(): void
    {
        $this->requestChange(['email' => 'first@example.com'])->assertSessionHasNoErrors();
        $this->requestChange(['email' => 'second@example.com'])->assertSessionHasNoErrors();

        self::assertSame('second@example.com', $this->user->refresh()->pending_email);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function requestChange(array $overrides = []): TestResponse
    {
        return $this->put('/profile/email', [
            'email' => 'real@example.com',
            'current_password' => self::PASSWORD,
            ...$overrides,
        ]);
    }
}
