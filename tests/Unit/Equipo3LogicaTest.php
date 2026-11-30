<?php

namespace Tests\Unit;

use App\Http\Controllers\Equipo3Controller;
use Illuminate\Http\Exceptions\HttpResponseException;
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

    // ---- Pruebas de 22151242: Módulo 1 (conexiones) ----

    /**
     * @param  array<int, array<string, string>>  $segments
     */
    private function conexiones22151242(array $segments): void
    {
        $metodo = new ReflectionMethod(Equipo3Controller::class, 'validarConexiones');
        $metodo->invoke(new Equipo3Controller, $segments);
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function dosVuelos22151242(string $salidaSegundo): array
    {
        return [
            ['origin' => 'MEX', 'destination' => 'GDL', 'departure_time' => '2026-12-20 08:00:00', 'arrival_time' => '2026-12-20 10:00:00', 'type' => 'National'],
            ['origin' => 'GDL', 'destination' => 'MTY', 'departure_time' => $salidaSegundo, 'arrival_time' => '2026-12-20 23:00:00', 'type' => 'National'],
        ];
    }

    public function test_conexiones_acepta_45_minutos_sin_lanzar_error(): void
    {
        $this->conexiones22151242($this->dosVuelos22151242('2026-12-20 10:45:00'));

        // Si el método hubiera rechazado la conexión, habría lanzado una excepción antes de llegar aquí.
        $this->addToAssertionCount(1);
    }

    public function test_conexiones_rechaza_44_minutos_con_400(): void
    {
        try {
            $this->conexiones22151242($this->dosVuelos22151242('2026-12-20 10:44:00'));
            $this->fail('Se esperaba que la conexión de 44 minutos fuera rechazada.');
        } catch (HttpResponseException $e) {
            $this->assertSame(400, $e->getResponse()->getStatusCode());
            $this->assertStringContainsString('Tiempo actual: 44 min', (string) $e->getResponse()->getContent());
        }
    }
}
