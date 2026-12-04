<?php
namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AliadoRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => trim(strip_tags((string)$this->input('nombre'))),
            'url' => trim((string)$this->input('url')) ?: null,
            'nivel' => trim((string)$this->input('nivel')) ?: null,
        ]);
    }
    public function rules(): array
    {
        return [
            'nombre' => ['required','string','max:120'],
            'logo' => [$this->isMethod('post') ? 'required' : 'nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
            'url' => ['nullable','url','starts_with:https://','max:255'],
            'tipo' => ['required',Rule::in(['aliado','academico','benefactor'])],
            'nivel' => ['nullable',Rule::in(['Bronce','Plata','Oro','Diamante'])],
            'orden' => ['sometimes','integer','min:0','max:65535'],
            'activo' => ['sometimes','boolean'],
        ];
    }
}
