<?php
namespace App\Http\Requests\Cms;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicacionRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        $this->merge([
            'titulo' => trim(strip_tags((string) $this->input('titulo'))),
            'descripcion' => trim(strip_tags((string) $this->input('descripcion'))) ?: null,
            'alt' => trim(strip_tags((string) $this->input('alt'))),
        ]);
    }
    public function rules(): array
    {
        return [
            'titulo' => ['required','string','max:150'],
            'descripcion' => ['nullable','string','max:5000'],
            'imagen' => [$this->isMethod('post') ? 'required' : 'nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
            'alt' => ['required','string','max:150'],
            'categoria' => ['required',Rule::in(['social','ambiental'])],
            'fecha_jornada' => ['nullable','date','before_or_equal:today'],
            'sin_menores_confirmado' => [
                $this->isMethod('post') || $this->hasFile('imagen') ? 'required' : 'sometimes',
                'accepted',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'imagen.image' => 'La imagen debe ser un archivo de imagen válido.',
            'imagen.mimes' => 'La imagen debe tener formato JPG, PNG o WebP.',
            'imagen.max' => 'La imagen no puede superar los 4 MB.',
            'imagen.uploaded' => 'No se pudo subir la imagen. Revisa que pese menos de 4 MB y que el servidor permita archivos de ese tamaño.',
        ];
    }
}
