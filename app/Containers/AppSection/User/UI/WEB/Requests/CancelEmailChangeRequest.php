<?php

namespace App\Containers\AppSection\User\UI\WEB\Requests;

use App\Containers\AppSection\User\Models\User;
use App\Ship\Parents\Requests\Request as ParentRequest;

final class CancelEmailChangeRequest extends ParentRequest
{
    /** @var array<string> */
    protected array $decode = [];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user('web')->can('update', [User::class, $this->user('web')->id]);
    }
}
