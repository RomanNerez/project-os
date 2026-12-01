<?php

namespace App\Containers\AppSection\User\Actions;

use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Notifications\ConfirmEmailChangeNotification;
use App\Ship\Parents\Actions\Action as ParentAction;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

final class ResendEmailChangeAction extends ParentAction
{
    /**
     * @param User $user
     * @return void
     */
    public function run(User $user): void
    {
        $pendingEmail = $user->pending_email;

        if (null === $pendingEmail) {
            throw ValidationException::withMessages(['email' => 'Немає очікуваної зміни email.']);
        }

        Notification::route('mail', $pendingEmail)->notify(new ConfirmEmailChangeNotification($pendingEmail));
    }
}
