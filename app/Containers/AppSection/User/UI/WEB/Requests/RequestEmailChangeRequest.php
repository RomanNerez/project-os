<?php

namespace App\Containers\AppSection\User\UI\WEB\Requests;

use App\Containers\AppSection\User\Models\User;
use App\Containers\AppSection\User\Tasks\IsEmailTakenTask;
use App\Ship\Parents\Requests\Request as ParentRequest;

final class RequestEmailChangeRequest extends ParentRequest
{
    /** @var array<string> */
    protected array $decode = [];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $user = $this->user('web');
                    $email = is_string($value) ? strtolower($value) : '';

                    if ($email === $user->email) {
                        $fail('Новий email збігається з поточним.');

                        return;
                    }

                    if (app(IsEmailTakenTask::class)->run($email, $user->id)) {
                        $fail('Цей email вже використовується.');
                    }
                },
            ],
            'current_password' => ['required', 'current_password:web'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => 'новий email',
            'current_password' => 'поточний пароль',
        ];
    }

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user('web')->can('update', [User::class, $this->user('web')->id]);
    }
}
