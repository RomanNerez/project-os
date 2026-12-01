<?php

namespace App\Containers\AppSection\Release\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class UnpublishReleaseRequest extends ParentRequest
{
    /** @var array<string> */
    protected array $decode = [];

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('publish', $this->route('release'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
