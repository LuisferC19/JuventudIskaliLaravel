# Diseños de Juventud Iskali (material de referencia)

Abra **index.html** para ver todo.

## Qué hay
| Carpeta | Contenido |
|---|---|
| `documentos/` | PDF por tipo de documento; cada uno trae 10 estilos (una página por estilo) |
| `fondos/` | 30 fondos (10 estilos, en horizontal, vertical y tarjeta) |
| `firmas/`, `sellos/` | Firmas y sellos **de prueba** (SVG y PNG) |
| `insignias/`, `niveles/`, `premios/` | Gamificación (SVG y PNG) |
| `web/` | Portada, noticias, actividades, campañas y pantallas vacías |
| `redes/`, `credenciales/`, `correos/` | Publicaciones, gafetes, pase de actividad y correos |
| `integracion/` | Plantilla Blade, textos, catálogo CSV y SQL de ejemplo |

Estilos, en el orden de las páginas de cada PDF: 1. Koala Iski, 2. Fiesta de confeti, 3. Hojas, 4. Olas, 5. Geométrico, 6. Clásico dorado, 7. Noche estrellada, 8. Acuarela, 9. Papel picado, 10. Minimalista.

## Cómo conectarlo (después)
1. Copie esta carpeta como `resources/diseno-iskali`.
2. Verifique que exista `storage/fonts` (DomPDF escribe ahí; si falta, falla).
3. Registre la ruta de vistas una vez, en `AppServiceProvider::boot()`:
```php
view()->addNamespace('diseno', resource_path('diseno-iskali/integracion/blade'));
```
4. Genere un documento (cada elemento de `paginas` es una hoja):
```php
$pdf = Pdf::loadView('diseno::documento', ['paginas' => [[
    'formato' => 'h', 'estilo' => 'koala', 'colores' => ['#018E97', '#B90185'],
    'titulo' => 'RECONOCIMIENTO', 'subtitulo' => 'Nivel Oro', 'intro' => 'Se otorga a',
    'nombre' => $receptor, 'etiqueta' => 'Empresa donante', 'texto' => $texto,
    'fecha' => $fecha, 'folio' => $folio, 'qrimg' => qr_base64($url),
    'sello' => 'mecenas-oro', 'medalla' => 'niveles/nivel-oro.png',
    'cifras' => [['9', 'Aportaciones'], ['2026', 'Periodo']],
]]])->setPaper('a4', 'landscape');
```
Para `v` use `setPaper('a4','portrait')`; para `t`, `setPaper([0,0,595.28,419.53])`.

## Antes de usarlo de verdad
- **Firmas y sellos son ficticios.** Las firmas y sellos reales deben quedar fuera del repositorio público y guardarse en almacenamiento privado.
- La plantilla escribe "Nombre de quien firma" y carga `firmas/firma-*.png` y `sellos/sello-*.png`: cámbielos al pasar a producción.
- Quite `'muestra' => true` para que no salga la marca de agua.
- El permiso del tutor y la constancia de horas son borradores: que los revise la Directiva (y, el permiso, alguien con conocimiento legal).
- "Voluntario del mes" es opcional: no hay votación en el sistema ni en la base.
- No hay insignias para voluntarios en la base (solo `donador_insignias`). Falta definir ese modelo.
- Los puntos de premios e insignias nuevos son sugerencias.
- No se muestran "personas beneficiadas": el equipo decidió quitarlo porque no hay forma de saberlo. Su diploma actual todavía lo muestra.
