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
            'imagen' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096','dimensions:min_width=600'],
            'alt' => ['nullable','string','max:150','required_with:imagen'],
            'boton_texto' => ['nullable','string','max:40'],
            'boton_url' => ['nullable','string','max:255', function (string $a, mixed $v, Closure $f) {
                $v=(string)$v;
                if ($v !== '' && !str_starts_with($v,'#') && !str_starts_with($v,'/') && !str_starts_with($v,'https://')) $f('La URL del botón solo puede empezar con #, / o https://.');
            }],
            'activo' => ['sometimes','boolean'],
            'quitar_imagen' => ['sometimes','boolean'],
            'visible_desde' => ['nullable','date'],
            'visible_hasta' => ['nullable','date','after_or_equal:visible_desde'],
        ];
    }
    public function messages(): array
    {
        return [
            'imagen.image' => 'La imagen debe ser un archivo de imagen válido.',
            'imagen.mimes' => 'La imagen debe tener formato JPG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede superar los 4 MB.',
            'imagen.dimensions' => 'La imagen debe tener al menos 600 píxeles de ancho.',
            'imagen.uploaded' => 'No se pudo subir la imagen. Revisa que pese menos de 4 MB y que el servidor permita archivos de ese tamaño.',
            'alt.required_with' => 'El texto alternativo es obligatorio cuando se elige una imagen.',
        ];
    }
}
