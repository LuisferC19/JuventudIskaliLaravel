<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PremioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $imagenes = collect(glob(public_path('img/diseno/premios/*.png')) ?: [])
            ->map(fn (string $ruta): string => 'img/diseno/premios/'.basename($ruta))
            ->all();

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'costo_puntos' => ['required', 'integer', 'min:1', 'max:100000'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'activo' => ['sometimes', 'boolean'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'imagen_catalogo' => ['nullable', 'string', Rule::in($imagenes)],
        ];
    }
}
