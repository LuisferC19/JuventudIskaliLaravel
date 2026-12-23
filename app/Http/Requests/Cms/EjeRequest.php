<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;

class EjeRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => trim(strip_tags((string) $this->input('nombre'))),
            'descripcion' => trim(strip_tags((string) $this->input('descripcion'))),
            'proyectos' => trim((string) $this->input('proyectos')),
            'alt' => trim(strip_tags((string) $this->input('alt'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required','string','max:60'],
            'descripcion' => ['required','string','max:200'],
            'proyectos' => ['nullable','string', function (string $attribute, mixed $value, \Closure $fail): void {
                $lineas = array_values(array_filter(preg_split('/\R/', (string) $value), fn ($linea) => trim($linea) !== ''));
                if (count($lineas) > 12) {
                    $fail('Los proyectos no pueden exceder 12 líneas.');
                    return;
                }
                foreach ($lineas as $linea) {
                    if (mb_strlen(trim($linea)) > 80) {
                        $fail('Cada proyecto puede tener como máximo 80 caracteres.');
                        return;
                    }
                }
            }],
            'imagen' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
            'alt' => ['nullable','string','max:150','required_with:imagen'],
            'activo' => ['sometimes','boolean'],
            'quitar_imagen' => ['sometimes','boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'imagen.image' => 'La imagen debe ser un archivo de imagen válido.',
            'imagen.mimes' => 'La imagen debe tener formato JPG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede superar los 4 MB.',
            'imagen.uploaded' => 'No se pudo subir la imagen. Revisa que pese menos de 4 MB y que el servidor permita archivos de ese tamaño.',
            'alt.required_with' => 'El texto alternativo es obligatorio cuando se elige una imagen.',
        ];
    }
}
