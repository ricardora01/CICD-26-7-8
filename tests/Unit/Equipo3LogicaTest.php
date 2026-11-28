<?php

namespace Tests\Unit;

use App\Http\Controllers\Equipo3Controller;
use ReflectionMethod;
use Tests\TestCase;

class Equipo3LogicaTest extends TestCase
{
    /**
     * Prueba base de ejemplo. Los integrantes agregarán más aquí.
     */
    public function test_ejemplo_logica(): void
    {

        $this->assertTrue(true);
    }

    // ---- Pruebas de 21151097: Módulo 3 (fatiga) ----

    private function fatiga21151097(int $vuelos): float
    {
        $metodo = new ReflectionMethod(Equipo3Controller::class, 'calcularFatiga');

        return $metodo->invoke(new Equipo3Controller, array_fill(0, $vuelos, []));
    }

    public function test_fatiga_2_vuelos_es_cero(): void
    {
        $this->assertSame(0.0, $this->fatiga21151097(2));
    }

    public function test_fatiga_3_vuelos_es_1000(): void
    {
        $this->assertSame(1000.0, $this->fatiga21151097(3));
    }
}
