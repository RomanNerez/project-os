<?php

namespace App\Containers\AppSection\User\UI\WEB\Controllers;

use App\Containers\AppSection\User\Actions\ConfirmEmailChangeAction;
use App\Containers\AppSection\User\UI\WEB\Requests\ConfirmEmailChangeRequest;
use App\Ship\Parents\Controllers\WebController;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class ConfirmEmailChangeController extends WebController
{
    /**
     * @param ConfirmEmailChangeAction $action
     */
    public function __construct(
        private readonly ConfirmEmailChangeAction $action,
    ) {
    }

    /**
     * @param ConfirmEmailChangeRequest $request
     * @return RedirectResponse
     */
    public function __invoke(ConfirmEmailChangeRequest $request): RedirectResponse
    {
        if (!$request->hasValidSignature()) {
            Inertia::flash('error', 'Посилання недійсне або прострочене. Запитайте зміну email ще раз.');

            return $this->toEmailTab();
        }

        if (!$this->action->run($request->user('web')->id, $request->session()->getId())) {
            Inertia::flash('error', 'Цей email вже використовується іншим акаунтом. Запитайте зміну на іншу адресу.');

            return $this->toEmailTab();
        }

        $request->session()->regenerate(true);

        Inertia::flash('status', 'Email змінено.');

        return $this->toEmailTab();
    }

    /**
     * @return RedirectResponse
     */
    private function toEmailTab(): RedirectResponse
    {
        return redirect()->route('profile.show', ['tab' => 'email']);
    }
}
