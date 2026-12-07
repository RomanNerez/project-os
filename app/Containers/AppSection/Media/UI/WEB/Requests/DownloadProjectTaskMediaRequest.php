<?php

namespace App\Containers\AppSection\Media\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class DownloadProjectTaskMediaRequest extends ParentRequest
{
    /** @var array<string> */
    protected array $decode = [];

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()->can('download', $this->route('media'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
