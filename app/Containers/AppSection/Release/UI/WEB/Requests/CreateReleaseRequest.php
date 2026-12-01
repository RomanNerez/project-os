<?php

namespace App\Containers\AppSection\Release\UI\WEB\Requests;

use App\Containers\AppSection\Release\Models\Release;
use App\Ship\Parents\Requests\Request as ParentRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class CreateReleaseRequest extends ParentRequest
{
    public const VERSION_PATTERN = '/^\d+\.\d+\.\d+$/';

    /** @var array<string> */
    protected array $decode = [];

    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Release::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'max:32', 'regex:' . self::VERSION_PATTERN, $this->uniqueVersionRule()],
            'body' => ['required', 'string', 'max:65000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'version' => 'версія',
            'body' => 'опис',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'version.regex' => 'Версія має бути у форматі MAJOR.MINOR.PATCH, наприклад 1.4.0.',
            'version.unique' => 'Оновлення з такою версією вже існує.',
        ];
    }

    /**
     * @return Unique
     */
    protected function uniqueVersionRule(): Unique
    {
        return Rule::unique('releases', 'version');
    }
}
