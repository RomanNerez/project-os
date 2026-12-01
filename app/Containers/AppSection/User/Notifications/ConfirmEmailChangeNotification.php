<?php

namespace App\Containers\AppSection\User\Notifications;

use App\Ship\Parents\Notifications\Notification as ParentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\URL;

final class ConfirmEmailChangeNotification extends ParentNotification implements ShouldQueue
{
    use Queueable;

    /**
     * @param string $pendingEmail
     */
    public function __construct(
        public readonly string $pendingEmail,
    ) {
    }

    /**
     * @param mixed $notifiable
     * @return list<string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    /**
     * @param mixed $notifiable
     * @return MailMessage
     */
    public function toMail(mixed $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Підтвердження нового email у ' . config()->string('app.name'))
            ->greeting('Вітаємо!')
            ->line('Ви отримали цей лист, бо для вашого акаунта надійшов запит на зміну email на цю адресу.')
            ->action('Підтвердити email', $this->confirmationUrl())
            ->line('Посилання діє ' . $this->expireMinutes() . ' хв. Щоб підтвердити зміну, потрібно увійти у свій акаунт.')
            ->line('Якщо ви не запитували зміну email, просто проігноруйте цей лист.');
    }

    /**
     * @return string
     */
    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute(
            'profile.email.confirm',
            Date::now()->addMinutes($this->expireMinutes()),
            ['hash' => sha1($this->pendingEmail)],
        );
    }

    /**
     * @return int
     */
    private function expireMinutes(): int
    {
        return config()->integer('auth.verification.expire', 60);
    }
}
