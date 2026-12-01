<?php

namespace App\Containers\AppSection\Release\UI\WEB\Requests;

use Illuminate\Validation\Rules\Unique;

final class UpdateReleaseRequest extends CreateReleaseRequest
{
    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('update', $this->route('release'));
    }

    /**
     * @return Unique
     */
    protected function uniqueVersionRule(): Unique
    {
        return parent::uniqueVersionRule()->ignore($this->route('release'));
    }
}
