# Landing final · Juventud Iskali (maquetado de referencia)

Abre `index.html` en Chrome o Edge. Solo necesita internet para cargar la fuente Nunito.
`login.html` y `registro.html` son **vistas provisionales**: el registro se diseña después.

## Estructura
```
index.html                 la landing completa
login.html / registro.html pantallas provisionales (solo para que los enlaces no den error)
assets/css/landing.css     todos los estilos (tokens, componentes y secciones)
assets/js/landing.js       animaciones e interacciones (JavaScript puro)
assets/img/                logo, mascota Iski, logos de aliados e IMAGEN DE PRUEBA
```

## Qué sección viene de qué opción
| Sección | Origen |
|---|---|
| Encabezado con **Iniciar sesión** y **Únete** | nuevo |
| Inicio (titular grande, formas, Iski) + accesos rápidos | B |
| Cinta de lemas | nuevo |
| Cifras | A |
| Quiénes somos (tarjetas con efecto 3D) | C |
| Lo que hacemos (franja de tarjetas, ahora con imagen por eje) | B |
| Nuestra historia (línea de tiempo, versión compacta) | C |
| Noticias y actividades (carrusel + calendario, sin puntos) | C |
| Cómo ayudar (pestañas) | C, con los cambios acordados |
| Acopios (categorías + mapa + puntos) | A |
| Colaboradores (carrusel de logos) | A |
| Redes | C |

## Decisiones aplicadas
- **Un solo acceso** (Iniciar sesión) para todos los roles, más **Únete**, que lleva a la pantalla de crear cuenta.
- **Crear cuenta** = pre-registro. Una sola pantalla con dos opciones: Voluntariado y Donador (`?tipo=voluntario` / `?tipo=donador`). El formulario inline de la opción C se reemplazó por botones hacia esa pantalla.
- Voluntarios: **desde 15 años**; de 15 a 17 con autorización del tutor; quedan en **lista de espera**; al aprobarse pasan a capacitación y luego a activos.
- Donadores: pueden donar **sin cuenta** (anónimo, sin diploma), crear su cuenta antes, o recibir invitación al donar.
- **No se muestran puntos** en ninguna parte de la landing.
- **Ubicación de actividades:** en la landing solo aparece el **municipio o zona**. El punto de encuentro exacto se muestra a las personas voluntarias al iniciar sesión (aviso con candado en el calendario).
- Solo donaciones **en especie**.

## Conexión con Laravel (atributos `data-ruta`)
| Elemento | Ruta |
|---|---|
| Iniciar sesión | `route('login')` |
| Únete / Crear cuenta | `route('registro')` |
| Crear cuenta de voluntario | `route('registro', ['tipo' => 'voluntario'])` |
| Crear cuenta de donador | `route('registro', ['tipo' => 'donador'])` |

| Parte del maquetado | Fuente de datos |
|---|---|
| Titular y textos del inicio | `cms_ajustes` |
| Noticias (carrusel) | `cms_publicaciones` activas |
| Calendario y actividades | `actividades` programadas: título, fecha y zona (**sin** puntos ni dirección exacta) |
| Acopios y mapa | `cms_puntos_acopio` activos |
| Colaboradores | `cms_aliados` activos |
| Banners / fotos | `cms_banners` y `cms_publicaciones` (hoy todas usan la imagen de prueba) |
| Cifras | conteos agregados con caché |
| Línea de tiempo | datos editables por año (hoy texto de ejemplo) |
| Redes y contacto | `cms_ajustes` |

## De ejemplo en este maquetado
Cifras (48, 320, 1,250, 3), noticias 2 a 6, actividades del 19 y 20 de diciembre, textos de la línea de tiempo, direcciones y horarios de acopio, teléfono y correo. Lo real: lema, ejes, proyectos y actividades (cartera), logo, mascota, logos de aliados y el hito de más de 150 juguetes en Antorcha Campesina.

## Para el proyecto real
Animaciones con GSAP + ScrollTrigger, carruseles con Swiper, mapa con Leaflet y fuente Nunito autoalojada. Sin JavaScript, todo el contenido sigue visible; con `prefers-reduced-motion` se desactivan las animaciones.
