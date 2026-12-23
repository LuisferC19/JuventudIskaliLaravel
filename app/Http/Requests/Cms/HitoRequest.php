<?php

namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HitoRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'titulo' => trim(strip_tags((string) $this->input('titulo'))),
            'texto' => trim(strip_tags((string) $this->input('texto'))) ?: null,
            'alt' => trim(strip_tags((string) $this->input('alt'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        $hito = $this->route('hito');
        $id = is_object($hito) ? $hito->id_hito : $hito;
        return [
            'anio' => ['required','integer','between:2000,'.now()->year, Rule::unique('cms_hitos','anio')->ignore($id, 'id_hito')],
            'titulo' => ['required','string','max:80'],
            'texto' => ['nullable','string','max:400'],
            'imagen' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
            'alt' => ['nullable','string','max:150','required_with:imagen'],
            'activo' => ['sometimes','boolean'],
            'quitar_imagen' => ['sometimes','boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'anio.unique' => 'Ya existe un hito registrado para ese año.',
            'imagen.image' => 'La imagen debe ser un archivo de imagen válido.',
            'imagen.mimes' => 'La imagen debe tener formato JPG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede superar los 4 MB.',
            'imagen.uploaded' => 'No se pudo subir la imagen. Revisa que pese menos de 4 MB y que el servidor permita archivos de ese tamaño.',
            'alt.required_with' => 'El texto alternativo es obligatorio cuando hay una imagen.',
        ];
    }
}
