<?php
namespace App\Http\Requests\Cms;

use App\Services\CmsService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjustesRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        $datos=[];
        $seccion = trim((string) $this->input('seccion'));
        if ($seccion !== '') {
            $datos['seccion'] = $seccion;
        }
        foreach (array_keys($this->all()) as $clave) {
            if (in_array($clave, CmsService::CLAVES_PERMITIDAS, true)) {
                $valor = (string) $this->input($clave);
                $datos[$clave] = $valor === '' ? null : trim(strip_tags($valor));
            }
        }
        if (isset($datos['contacto_whatsapp'])) {
            $datos['contacto_whatsapp'] = preg_replace('/[^0-9]/', '', (string) $datos['contacto_whatsapp']);
        }
        $this->replace($datos);
    }
    public function rules(): array
    {
        $seccion = (string) $this->input('seccion');
        $comunes = ['seccion' => ['required', Rule::in(['identidad','titulos','contacto','privacidad','decoracion'])]];
        $reglas = match ($seccion) {
            'identidad' => [
            'sitio_titulo' => ['nullable','string','max:150'],
            'sitio_descripcion' => ['nullable','string','max:300'],
            'hero_texto' => ['nullable','string','max:500'],
            'nosotros_texto' => ['nullable','string','max:5000'],
            'mostrar_cifras' => ['sometimes', Rule::in(['0','1'])],
            ],
            'titulos' => [
            'hero_titulo' => ['nullable','string','max:500', function (string $attribute, mixed $value, Closure $fail): void {
                $lineas = preg_split('/\R/', (string) $value) ?: [];
                if (count($lineas) > 3) {
                    $fail('El título del H1 puede tener como máximo 3 líneas.');
                    return;
                }
                foreach ($lineas as $linea) {
                    if (mb_strlen(trim($linea)) > 40) {
                        $fail('Cada línea del título del H1 puede tener como máximo 40 caracteres.');
                        return;
                    }
                }
            }],
            'titulo_nosotros' => ['nullable','string','max:120'],
            'titulo_hacemos' => ['nullable','string','max:120'],
            'titulo_historia' => ['nullable','string','max:120'],
            'titulo_noticias' => ['nullable','string','max:120'],
            'titulo_ayudar' => ['nullable','string','max:120'],
            'titulo_acopios' => ['nullable','string','max:120'],
            'titulo_aliados' => ['nullable','string','max:120'],
            'titulo_redes' => ['nullable','string','max:120'],
            ],
            'contacto' => [
            'contacto_whatsapp' => ['nullable','regex:/^[0-9]{10,13}$/'],
            'whatsapp_mensaje' => ['nullable','string','max:160'],
            'contacto_direccion' => ['nullable','string','max:200'],
            'contacto_correo' => ['nullable','email','max:150'],
            'contacto_horario' => ['nullable','string','max:255'],
            'red_facebook' => ['nullable','url','starts_with:https://', $this->dominio('facebook')],
            'red_instagram' => ['nullable','url','starts_with:https://', $this->dominio('instagram')],
            'red_tiktok' => ['nullable','url','starts_with:https://', $this->dominio('tiktok')],
            ],
            'privacidad' => [
            'aviso_privacidad' => ['nullable','string','max:20000'],
            ],
            'decoracion' => [
            'efectos_activo' => ['required', Rule::in(['0','1'])],
            'efectos_estacion' => ['required', Rule::in(['auto','invierno','primavera','verano','otono'])],
            ],
            default => [],
        };
        return $comunes + $reglas;
    }
    private function dominio(string $servicio): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($servicio) {
            $host=strtolower((string)parse_url((string)$value, PHP_URL_HOST));
            $dominio=$servicio.'.com';
            if ($host !== '' && $host !== $dominio && !str_ends_with($host, '.'.$dominio)) $fail("La URL debe pertenecer a {$dominio}.");
        };
    }

    public function messages(): array
    {
        return [
            'seccion.required' => 'Selecciona una sección válida.',
            'seccion.in' => 'La sección seleccionada no es válida.',
            'contacto_whatsapp.regex' => 'El WhatsApp debe contener entre 10 y 13 dígitos.',
            'contacto_correo.email' => 'Ingresa un correo electrónico válido.',
            'contacto_correo.max' => 'El correo no puede superar los 150 caracteres.',
            'red_facebook.url' => 'La dirección de Facebook debe ser una URL válida.',
            'red_facebook.starts_with' => 'La dirección de Facebook debe comenzar con https://.',
            'red_instagram.url' => 'La dirección de Instagram debe ser una URL válida.',
            'red_instagram.starts_with' => 'La dirección de Instagram debe comenzar con https://.',
            'red_tiktok.url' => 'La dirección de TikTok debe ser una URL válida.',
            'red_tiktok.starts_with' => 'La dirección de TikTok debe comenzar con https://.',
            'aviso_privacidad.max' => 'El aviso de privacidad no puede superar los 20,000 caracteres.',
        ];
    }
}
