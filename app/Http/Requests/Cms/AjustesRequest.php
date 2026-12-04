<?php
namespace App\Http\Requests\Cms;

use App\Services\CmsService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class AjustesRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        $datos=[];
        foreach (array_keys($this->all()) as $clave) {
            if (in_array($clave, CmsService::CLAVES_PERMITIDAS, true)) {
                $datos[$clave] = trim(strip_tags((string)$this->input($clave))) ?: null;
            }
        }
        $this->replace($datos);
    }
    public function rules(): array
    {
        return [
            'sitio_titulo' => ['nullable','string','max:150'],
            'sitio_descripcion' => ['nullable','string','max:300'],
            'hero_titulo' => ['nullable','string','max:200'],
            'hero_texto' => ['nullable','string','max:500'],
            'nosotros_titulo' => ['nullable','string','max:200'],
            'nosotros_texto' => ['nullable','string','max:5000'],
            'eje_servicio' => ['nullable','string','max:1000'],
            'eje_ambiente' => ['nullable','string','max:1000'],
            'eje_inclusion' => ['nullable','string','max:1000'],
            'eje_liderazgo' => ['nullable','string','max:1000'],
            'contacto_whatsapp' => ['nullable','regex:/^[0-9]{10,13}$/'],
            'contacto_correo' => ['nullable','email','max:150'],
            'contacto_horario' => ['nullable','string','max:255'],
            'red_facebook' => ['nullable','url','starts_with:https://', $this->dominio('facebook')],
            'red_instagram' => ['nullable','url','starts_with:https://', $this->dominio('instagram')],
            'red_tiktok' => ['nullable','url','starts_with:https://', $this->dominio('tiktok')],
            'aviso_privacidad' => ['nullable','string','max:20000'],
        ];
    }
    private function dominio(string $servicio): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($servicio) {
            $host=strtolower((string)parse_url((string)$value, PHP_URL_HOST));
            $dominio=$servicio.'.com';
            if ($host !== '' && $host !== $dominio && !str_ends_with($host, '.'.$dominio)) $fail("La URL debe pertenecer a {$dominio}.");
        };
    }
}
