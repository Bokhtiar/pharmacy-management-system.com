<?php

namespace App\Http\Requests\Catalog;

use App\Enums\MasterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('type')->permission()->value);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var MasterType $type */
        $type = $this->route('type');
        $rules = [];

        foreach ($type->fields() as $field => $maxLength) {
            $rules[$field] = $field === $type->keyField()
                ? ['required', 'string', "max:{$maxLength}", Rule::unique($type->model(), $field)->ignore($this->route('id'))]
                : ['nullable', 'string', "max:{$maxLength}"];
        }

        return $rules;
    }
}
