# Contrato de datos del CMS para la landing

| Sección de la landing | Tabla / campos | Filtros públicos obligatorios |
|---|---|---|
| Aviso | `cms_banners`: título, texto, imagen, alt, botón, fechas y orden | Un solo registro activo y vigente (hoy entre `visible_desde` y `visible_hasta`), el de menor `orden`. |
| Ejes | `cms_ejes`: clave, nombre, descripción, proyectos, imagen, alt, activo y orden | `activo = 1`, orden ascendente. |
| Historia | `cms_hitos`: año, título, texto, imagen, alt y activo | `activo = 1`, año ascendente. |
| Noticias | `cms_publicaciones`: título, descripción, imagen, categoría, fecha, destacado y activo | `activo = 1` y `sin_menores_confirmado = 1`; destacadas primero y luego `fecha_jornada` descendente. |
| Calendario | `actividades`: título, fecha de inicio y zona | `publicar_en_web = 1`, estado distinto de `cancelada` y `fecha_inicio >= hoy`; exponer solo título, `fecha_inicio` y `zona`. Nunca exponer lugar, puntos, cupo, descripción ni responsable. |
| Acopios | `puntos_acopio`: sede, nombre, dirección, referencia, teléfono, horario, insumos y orden | `activo = 1`, orden ascendente. |
| Aliados | `cms_aliados`: nombre, logo, URL, tipo, nivel y orden | `activo = 1`, orden ascendente. |
| Textos, contacto y redes | `cms_ajustes`: claves generales, de contacto y redes | Los elementos cuyo valor esté vacío no se muestran. |
| Cifras | Conteos agregados de datos internos | Solo conteos agregados; el bloque completo requiere `mostrar_cifras = 1`. |
