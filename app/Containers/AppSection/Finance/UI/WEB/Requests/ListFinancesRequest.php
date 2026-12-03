<?php

namespace App\Containers\AppSection\Finance\UI\WEB\Requests;

use App\Ship\Parents\Requests\Request as ParentRequest;

final class ListFinancesRequest extends ParentRequest
{
    protected array $decode = [];

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return $this->user()->can('manageFinances', $this->route('project'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:512'],
            'searchJoin' => ['nullable', 'string', 'in:and,or'],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'in:10,20,50'],
        ];
    }
}
