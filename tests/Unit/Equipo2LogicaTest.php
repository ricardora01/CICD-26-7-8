<?php
namespace Tests\Unit;

use App\Http\Controllers\OperationsController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class Equipo2LogicaTest extends TestCase
{
    // Datos válidos que utilizaremos como base.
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

    // Accedemos al método privado evaluar().
    private function evaluar(array $datos): array
    {
        $metodo = new ReflectionMethod(
            OperationsController::class,
            'evaluar'
        );

        return $metodo->invoke(new OperationsController(), $datos);
    }

    public function test_espacio_sin_proyector_no_es_adecuado_si_se_requiere(): void
{
    $resultado = $this->evaluar(
        $this->datos([
            'personas' => 20,
            'requiere_proyector' => true,
            'espacio' => [
                'capacidad' => 30,
                'tiene_proyector' => false,
            ],
        ])
    );

    $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
    $this->assertStringContainsString(
        'Se requiere proyector',
        $resultado['requisitos_faltantes'][0]
    );
}

public function test_espacio_no_accesible_no_es_adecuado_si_se_requiere(): void
{
    $resultado = $this->evaluar(
        $this->datos([
            'personas' => 20,
            'requiere_accesibilidad' => true,
            'espacio' => [
                'capacidad' => 30,
                'es_accesible' => false,
            ],
        ])
    );

    $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
    $this->assertStringContainsString(
        'accesibilidad',
        $resultado['requisitos_faltantes'][0]
    );
}

public function test_una_sala_admite_exactamente_sesenta_personas(): void
{
    $resultado = $this->evaluar(
        $this->datos([
            'tipo_espacio' => 'sala',
            'personas' => 60,
            'espacio' => [
                'capacidad' => 60,
            ],
        ])
    );

    $this->assertSame('ADECUADO', $resultado['dictamen']);
    $this->assertSame([], $resultado['requisitos_faltantes']);
}

public function test_una_sala_no_admite_sesenta_y_un_personas(): void
{
    $resultado = $this->evaluar(
        $this->datos([
            'tipo_espacio' => 'sala',
            'personas' => 61,
            'espacio' => [
                'capacidad' => 61,
            ],
        ])
    );

    $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
}

public function test_una_sala_no_es_adecuada_para_actividades_con_computadoras(): void
{
    $resultado = $this->evaluar(
        $this->datos([
            'tipo_espacio' => 'sala',
            'personas' => 20,
            'requiere_computadoras' => true,
            'espacio' => [
                'capacidad' => 30,
                'computadoras_disponibles' => 20,
            ],
        ])
    );

    $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
    $this->assertStringContainsString(
        'deben realizarse en un laboratorio',
        $resultado['requisitos_faltantes'][0]
    );
}
}
