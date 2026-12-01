<?php

namespace App\Containers\AppSection\User\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class ConfirmEmailChangeRequest extends ParentRequest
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
        if (!$this->hasValidSignature()) {
            return true;
        }

        $pendingEmail = $this->user('web')->pending_email;

        return null !== $pendingEmail && hash_equals(sha1($pendingEmail), (string) $this->route('hash'));
    }
}
