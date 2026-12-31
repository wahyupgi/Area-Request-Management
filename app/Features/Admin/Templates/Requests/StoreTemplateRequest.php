<?php

namespace App\Features\Admin\Templates\Requests;

use App\Models\DocumentTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $type = (string) $this->input('type');
        $table = DocumentTemplate::tableForType($type);

        $nameRules = ['required', 'string', 'max:255'];
        if ($table !== null) {
            $nameRules[] = Rule::unique($table, 'name')->where('type', $type);
        }

        return [
            'name' => $nameRules,
            'type' => ['required', 'in:memo,ba,form'],
            'category' => ['nullable', 'string', 'max:100'],
            'document_defaults' => ['nullable', 'array'],
            'document_defaults.*' => ['nullable', 'string', 'max:255'],
            'field_schema' => ['required', 'array', 'min:1'],
            'field_schema.*.key' => ['required', 'string'],
            'field_schema.*.label' => ['required', 'string'],
            'field_schema.*.type' => ['required', 'in:text,textarea,number,date,select,table'],
            'field_schema.*.required' => ['required', 'boolean'],
        ];
    }
}
