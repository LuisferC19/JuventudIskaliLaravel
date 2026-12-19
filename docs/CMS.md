# CMS del sitio público

## Activar imágenes

Ejecuta:

```bash
php artisan storage:link
```
Paso obligatorio en Windows/Laragon: abre la terminal como administrador si el enlace simbólico no puede crearse.

Las imágenes administradas se almacenan en `storage/app/public/cms`.

## Tamaños recomendados

- Banner de portada: imagen opcional, mínimo 600 px de ancho, máximo 4 MB. El sistema limita el ancho a 1920 px.
- Publicación: aproximadamente 1200 x 900 píxeles. El sistema limita el ancho a 1600 px.
- Logos de aliados: hasta 600 px de ancho. Usa PNG con fondo transparente cuando sea posible.

## Pestañas

- **Portada:** administra banners, texto, enlaces y fechas de visibilidad.
- **Publicaciones:** administra la galería y noticias, su categoría y publicaciones destacadas.
- **Puntos de acopio:** administra sedes, direcciones, teléfonos, horarios e insumos.
- **Aliados:** administra logos, URLs, tipo y nivel de colaboración.
- **Textos y contacto:** administra identidad, nosotros, datos de contacto, redes y aviso de privacidad.

## Protección de menores

No se debe publicar una fotografía con rostros de menores sin confirmar que no aparecen o que existe una carta de autorización firmada por sus tutores. La publicación exige la casilla RN-PRIV-01 y registra la confirmación en el evento de aplicación.
