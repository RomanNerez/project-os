<?php

namespace App\Containers\AppSection\User\Tests\Functional\WEB;

use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Notifications\ConfirmEmailChangeNotification;
use App\Containers\AppSection\User\Tests\Functional\WebTestCase;
use App\Containers\AppSection\User\UI\WEB\Controllers\CancelEmailChangeController;
use App\Containers\AppSection\User\UI\WEB\Controllers\ResendEmailChangeController;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ResendEmailChangeController::class)]
#[CoversClass(CancelEmailChangeController::class)]
final class ManagePendingEmailChangeTest extends WebTestCase
{
    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    /**
     * @return void
     */
    public function testResendSendsConfirmationToPendingEmail(): void
    {
        $user = User::factory()->createOne(['pending_email' => 'real@example.com']);

        $this->actingAs($user, 'web')
            ->post('/profile/email/resend')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        Notification::assertSentOnDemand(
            ConfirmEmailChangeNotification::class,
            static fn (ConfirmEmailChangeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => 'real@example.com' === $notifiable->routeNotificationFor('mail'),
        );
    }

    /**
     * @return void
     */
    public function testResendWithoutPendingEmailFails(): void
    {
        $user = User::factory()->createOne();

        $this->actingAs($user, 'web')
            ->post('/profile/email/resend')
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    /**
     * @return void
     */
    public function testResendIsThrottled(): void
    {
        $user = User::factory()->createOne(['pending_email' => 'real@example.com']);
        $this->actingAs($user, 'web');

        for ($attempt = 0; $attempt < 6; ++$attempt) {
            $this->post('/profile/email/resend')->assertRedirect();
        }

        $this->post('/profile/email/resend')->assertTooManyRequests();

        Notification::assertSentOnDemandTimes(ConfirmEmailChangeNotification::class, 6);
    }

    /**
     * @return void
     */
    public function testCancelClearsPendingEmail(): void
    {
        $user = User::factory()->createOne(['pending_email' => 'real@example.com']);

        $this->actingAs($user, 'web')
            ->delete('/profile/email')
            ->assertRedirect();

        self::assertNull($user->refresh()->pending_email);
    }
}
