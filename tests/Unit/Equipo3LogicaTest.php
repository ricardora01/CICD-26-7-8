<?php

namespace Tests\Unit;

use App\Http\Controllers\Equipo3Controller;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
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

    // ---- Pruebas unitarias Sara Elizabeth GH (22151232): Validaciones 422 ----

    /**
     * Escenario válido base para que solo falle el campo alterado en cada prueba.
     *
     * @return array<string, mixed>
     */
    private function payloadValido22151232(): array
    {
        $salida = now()->addDays(10)->setTime(9, 0);

        return [
            'passenger_class' => 'Economy',
            'segments' => [[
                'origin' => 'MEX',
                'destination' => 'CUN',
                'departure_time' => $salida->format('Y-m-d H:i:s'),
                'arrival_time' => $salida->copy()->addHours(2)->format('Y-m-d H:i:s'),
                'type' => 'National',
            ]],
            'baggage' => [['weight_kg' => 15]],
        ];
    }

    public function test_rechaza_json_sin_passenger_class_con_422(): void
    {
        $payload = $this->payloadValido22151232();
        unset($payload['passenger_class']);

        $this->expectException(ValidationException::class);

        (new Equipo3Controller)->procesarVuelo(
            Request::create('/validar-vuelo', 'POST', $payload)
        );
    }

    public function test_rechaza_fecha_con_formato_incorrecto_con_422(): void
    {
        $payload = $this->payloadValido22151232();
        $payload['segments'][0]['departure_time'] = '15/12/2026';

        $this->expectException(ValidationException::class);

        (new Equipo3Controller)->procesarVuelo(
            Request::create('/validar-vuelo', 'POST', $payload)
        );
    }

    public function test_rechaza_valor_de_type_no_permitido_con_422(): void
    {
        $payload = $this->payloadValido22151232();
        $payload['segments'][0]['type'] = 'Charter';

        $this->expectException(ValidationException::class);

        (new Equipo3Controller)->procesarVuelo(
            Request::create('/validar-vuelo', 'POST', $payload)
        );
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

    // ---- Pruebas de 22151161: Módulo 2 (equipaje) ----

    /**
     * @param  array<int, array<string, mixed>>  $maletas
     * @return array{cost: float, breakdown: list<array<string, mixed>>}
     */
    private function equipajeXXXXXXXX(array $maletas, string $clase = 'Economy'): array
    {
        $metodo = new ReflectionMethod(Equipo3Controller::class, 'calcularEquipaje');

        return $metodo->invoke(new Equipo3Controller, $maletas, $clase);
    }

    public function test_equipaje_maleta_de_24_5kg_cobra_300(): void
    {
        // ceil(24.5 - 23) = ceil(1.5) = 2 kg -> 2 * 150 = 300
        $this->assertSame(300.0, $this->equipajeXXXXXXXX([['weight_kg' => 24.5]])['cost']);
    }

    public function test_equipaje_segunda_maleta_economy_cobra_800(): void
    {
        $resultado = $this->equipajeXXXXXXXX([['weight_kg' => 20], ['weight_kg' => 20]], 'Economy');

        $this->assertSame(0.0, $resultado['breakdown'][0]['cost']);
        $this->assertSame(800.0, $resultado['breakdown'][1]['cost']);
    }
}
