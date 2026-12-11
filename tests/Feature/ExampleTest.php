<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_visitors_can_read_the_school_service_notice(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('SMPN 1 Badegan')
            ->assertSee('Layanan E-Surat')
            ->assertSee('Tata Usaha');
    }
}
