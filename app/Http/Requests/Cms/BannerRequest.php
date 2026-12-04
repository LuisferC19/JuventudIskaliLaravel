<?php
namespace App\Http\Requests\Cms;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        $this->merge([
            'titulo' => trim(strip_tags((string) $this->input('titulo'))),
            'texto' => trim(strip_tags((string) $this->input('texto'))) ?: null,
            'alt' => trim(strip_tags((string) $this->input('alt'))),
            'boton_texto' => trim(strip_tags((string) $this->input('boton_texto'))) ?: null,
            'boton_url' => trim((string) $this->input('boton_url')) ?: null,
        ]);
    }
    public function rules(): array
    {
        return [
            'titulo' => ['required','string','max:150'],
            'texto' => ['nullable','string','max:300'],
            'imagen' => [$this->isMethod('post') ? 'required' : 'nullable','image','mimes:jpg,jpeg,png,webp','max:4096','dimensions:min_width=1200'],
            'alt' => ['required','string','max:150'],
            'boton_texto' => ['nullable','string','max:40'],
            'boton_url' => ['nullable','string','max:255', function (string $a, mixed $v, Closure $f) {
                $v=(string)$v;
                if ($v !== '' && !str_starts_with($v,'#') && !str_starts_with($v,'/') && !str_starts_with($v,'https://')) $f('La URL del botón solo puede empezar con #, / o https://.');
            }],
            'activo' => ['sometimes','boolean'],
            'visible_desde' => ['nullable','date'],
            'visible_hasta' => ['nullable','date','after_or_equal:visible_desde'],
        ];
    }
}
