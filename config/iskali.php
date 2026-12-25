<?php

return [
    'contacto' => [
        'correo' => env('ISKALI_CONTACTO_CORREO', ''),
        'whatsapp' => env('ISKALI_CONTACTO_WHATSAPP', ''),
    ],
    'landing' => [
        'registro_donador_activo' => (bool) env('ISKALI_REGISTRO_DONADOR_ACTIVO', true),
    ],
    'institucion' => [
        'nombre' => 'Colectivo Juventud Iskali',
        'lema' => 'JUNTOS SUMAMOS ESFUERZOS',
        'logo' => 'logo-iskali.png',
        'logo_cuadrado' => 'logo-iskali-cuadrado.png',
        'sello' => 'sello-oficial.png',
        'firmas' => [
            [
                'cargo' => 'Presidenta',
                'nombre' => env('ISKALI_FIRMA1_NOMBRE', 'Jessica García Hernandez'),
                'imagen' => 'firma-presidenta.png',
            ],
            [
                'cargo' => 'Vicepresidenta',
                'nombre' => env('ISKALI_FIRMA2_NOMBRE', 'Nombre de la Vicepresidenta'),
                'imagen' => 'firma-vicepresidenta.png',
            ],
        ],
    ],
    'colores' => [
        'teal' => '#00909A',
        'magenta' => '#B5007F',
        'tinta' => '#2B2B3A',
        'papel' => '#FFFDF8',
    ],
    'niveles' => [
        'bronce' => [
            'nombre' => 'Bronce',
            'inicial' => 'B',
            'color' => '#B0703C',
            'color_claro' => '#EBCFB2',
            'color_oscuro' => '#7A4A22',
            'leyenda' => 'Gracias por dar el primer paso hacia una sociedad mejor.',
        ],
        'plata' => [
            'nombre' => 'Plata',
            'inicial' => 'P',
            'color' => '#8A96A3',
            'color_claro' => '#DDE3EA',
            'color_oscuro' => '#566170',
            'leyenda' => 'Su constancia fortalece nuestra labor comunitaria.',
        ],
        'oro' => [
            'nombre' => 'Oro',
            'inicial' => 'O',
            'color' => '#C9A227',
            'color_claro' => '#F3E3A6',
            'color_oscuro' => '#8C6F0E',
            'leyenda' => 'Su compromiso multiplica el impacto social de nuestro colectivo.',
        ],
        'diamante' => [
            'nombre' => 'Diamante',
            'inicial' => 'D',
            'color' => '#3FB6E0',
            'color_claro' => '#CDEEFA',
            'color_oscuro' => '#1A7FA6',
            'leyenda' => 'Su liderazgo como aliado estratégico transforma vidas y comunidades.',
        ],
    ],
    'umbral_minimo' => 50,
    'umbral_maximo' => 200,
    'umbral_defecto' => 100,
    'penalizacion_retardo' => (int) env('ISKALI_PEN_RETARDO', 2),
    'penalizacion_inasistencia' => (int) env('ISKALI_PEN_INASISTENCIA', 5),
    'respaldos' => [
        'retencion_dias' => 365,
    ],
    'credencial' => [
        'vigencia_horas' => 2,
        'apertura_minutos' => 30,
    ],
];
