<?php

namespace App\Containers\AppSection\Release\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class MarkReleasesSeenRequest extends ParentRequest
{
    /** @var array<string> */
    protected array $decode = [];

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return null !== $this->user();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'seen_until' => ['required', 'date'],
        ];
    }
}
