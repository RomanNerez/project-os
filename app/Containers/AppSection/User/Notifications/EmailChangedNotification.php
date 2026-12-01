<?php

namespace App\Containers\AppSection\User\Notifications;

use App\Ship\Parents\Notifications\Notification as ParentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

final class EmailChangedNotification extends ParentNotification implements ShouldQueue
{
    use Queueable;

    /**
     * @param string $newEmail
     */
    public function __construct(
        public readonly string $newEmail,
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
            ->subject('Email акаунта в ' . config()->string('app.name') . ' змінено')
            ->greeting('Вітаємо!')
            ->line('Email вашого акаунта змінено на ' . $this->maskedEmail() . '. Ця адреса більше не використовується для входу.')
            ->line('Якщо це були не ви, негайно змініть пароль і зверніться до адміністратора.');
    }

    /**
     * @return string
     */
    public function maskedEmail(): string
    {
        $local = Str::before($this->newEmail, '@');
        $domain = Str::after($this->newEmail, '@');

        return Str::substr($local, 0, 2) . '***@' . $domain;
    }
}
