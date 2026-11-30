<?php

namespace Tests\Unit;

use App\Http\Controllers\Equipo3Controller;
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
}
