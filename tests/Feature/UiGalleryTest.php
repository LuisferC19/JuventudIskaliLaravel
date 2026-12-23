<?php

namespace Tests\Feature;

use Tests\TestCase;

class UiGalleryTest extends TestCase
{
    public function test_ui_gallery_is_available_when_debug_is_enabled(): void
    {
        $this->withoutVite();
        config(['app.debug' => true]);

        $this->get('/ui')->assertOk()->assertSee('Galería de componentes');
    }

    public function test_ui_gallery_is_hidden_in_production_when_debug_is_disabled(): void
    {
        $this->withoutVite();
        $this->app['env'] = 'production';
        config(['app.debug' => false]);

        $this->get('/ui')->assertNotFound();
    }
}
