<?php

namespace Tests\Unit;

use App\Http\Controllers\OperationsController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class Equipo2LogicaTest extends TestCase
{
    // Datos válidos base (sala, 30 personas, nada especial requerido).
    // Cada prueba cambia solo lo que quiere probar.
    private function datos(array $cambios = []): array
    {
        return array_replace_recursive([
            'tipo_espacio' => 'sala',
            'personas' => 30,
            'requiere_proyector' => false,
            'requiere_computadoras' => false,
            'requiere_accesibilidad' => false,
            'espacio' => [
                'capacidad' => 30,
                'tiene_proyector' => false,
                'computadoras_disponibles' => 0,
                'es_accesible' => false,
            ],
        ], $cambios);
    }

    // El método evaluar() es privado, así que se llama con reflexión.
    private function evaluar(array $datos): array
    {
        $metodo = new ReflectionMethod(OperationsController::class, 'evaluar');

        return $metodo->invoke(new OperationsController, $datos);
    }

    public function test_capacidad_igual_al_numero_de_personas_es_suficiente(): void
    {
        $resultado = $this->evaluar($this->datos());

        $this->assertSame('ADECUADO', $resultado['dictamen']);
        $this->assertSame([], $resultado['requisitos_faltantes']);
    }

    public function test_capacidad_una_menos_que_las_personas_no_es_suficiente(): void
    {
        $resultado = $this->evaluar($this->datos(['espacio' => ['capacidad' => 29]]));

        $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
        $this->assertCount(1, $resultado['requisitos_faltantes']);
        $this->assertStringContainsString('Capacidad insuficiente', $resultado['requisitos_faltantes'][0]);
    }

    public function test_computadoras_exactas_para_las_personas_cumplen(): void
    {
        $resultado = $this->evaluar($this->datos([
            'tipo_espacio' => 'laboratorio',
            'personas' => 25,
            'requiere_computadoras' => true,
            'espacio' => ['capacidad' => 30, 'computadoras_disponibles' => 25],
        ]));

        $this->assertSame('ADECUADO', $resultado['dictamen']);
        $this->assertSame([], $resultado['requisitos_faltantes']);
    }

    public function test_una_computadora_menos_que_las_personas_no_cumple(): void
    {
        $resultado = $this->evaluar($this->datos([
            'tipo_espacio' => 'laboratorio',
            'personas' => 25,
            'requiere_computadoras' => true,
            'espacio' => ['capacidad' => 30, 'computadoras_disponibles' => 24],
        ]));

        $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
        $this->assertCount(1, $resultado['requisitos_faltantes']);
        $this->assertStringContainsString('Computadoras insuficientes', $resultado['requisitos_faltantes'][0]);
    }

    public function test_sin_computadoras_no_se_exigen_si_la_actividad_no_las_requiere(): void
    {
        $resultado = $this->evaluar($this->datos([
            'requiere_computadoras' => false,
            'espacio' => ['computadoras_disponibles' => 0],
        ]));

        $this->assertSame('ADECUADO', $resultado['dictamen']);
    }
}
