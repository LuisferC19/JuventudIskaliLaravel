<?php
namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PuntoAcopioRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        foreach (['sede','nombre','direccion','referencia','telefono','horario','insumos_prioritarios','maps_url'] as $c) {
            $this->merge([$c => $this->has($c) ? trim(strip_tags((string)$this->input($c))) ?: null : null]);
        }
    }
    public function rules(): array
    {
        return [
            'sede' => ['required',Rule::in(['san_martin','tlaxcala'])],
            'nombre' => ['required','string','max:120'],
            'direccion' => ['required','string','max:255'],
            'referencia' => ['nullable','string','max:255'],
            'telefono' => ['nullable','string','regex:/^[0-9][0-9 \\-]{8,13}[0-9]$/'],
            'horario' => ['nullable','string','max:255'],
            'insumos_prioritarios' => ['nullable','string'],
            'maps_url' => ['nullable','url','starts_with:https://','max:255'],
            'orden' => ['sometimes','integer','min:0','max:65535'],
            'activo' => ['sometimes','boolean'],
        ];
    }
}
