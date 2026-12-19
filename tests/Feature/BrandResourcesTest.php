<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandResourcesTest extends TestCase
{
    public function test_sample_brand_images_are_available_as_base64_pngs(): void
    {
        $files = [
            'logo-iskali.png',
            'logo-iskali-cuadrado.png',
            'sello-oficial.png',
            'firma-presidenta.png',
            'firma-vicepresidenta.png',
            'mascota-iski.png',
        ];

        foreach ($files as $file) {
            $resource = recurso_iskali_base64($file);

            $this->assertStringStartsWith('data:image/png;base64,', $resource, $file);
            $this->assertNotFalse(base64_decode(substr($resource, strlen('data:image/png;base64,')), true), $file);
        }
    }

    public function test_brand_resource_helper_rejects_missing_files_and_path_traversal(): void
    {
        $this->assertSame('', recurso_iskali_base64('no-existe.png'));
        $this->assertSame('', recurso_iskali_base64('../.env'));
        $this->assertSame('', recurso_iskali_base64('..\\.env'));
    }

    public function test_web_recognition_renders_the_proof_logo_seal_mascot_and_signatures(): void
    {
        $html = view('reconocimientos.diploma', [
            'reconocimiento' => (object) [
                'folio' => 'ISK-TEST-00001',
                'fecha_emision' => now(),
                'descripcion' => 'Reconocimiento de prueba',
            ],
            'receptor' => 'Persona de prueba',
            'campana' => null,
        ])->render();

        $this->assertGreaterThanOrEqual(6, substr_count($html, 'data:image/png;base64,'));
        $this->assertStringContainsString('Sello de prueba', $html);
    }
}
