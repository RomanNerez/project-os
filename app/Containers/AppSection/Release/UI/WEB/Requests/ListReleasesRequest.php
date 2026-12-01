<?php

namespace App\Containers\AppSection\Release\UI\WEB\Requests;

use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Requests\Request as ParentRequest;

final class ListReleasesRequest extends ParentRequest
{
    /** @var array<string> */
    protected array $decode = [];

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('viewAny', Release::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
