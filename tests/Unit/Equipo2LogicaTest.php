<?php

namespace Tests\Unit;

use App\Http\Controllers\OperationsController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class Equipo2LogicaTest extends TestCase
{
    // ======================================================
    // CONFIGURACIÓN GENERAL DE LAS PRUEBAS
    // ======================================================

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

    // Accedemos al método privado evaluar() mediante reflexión.
    private function evaluar(array $datos): array
    {
        $metodo = new ReflectionMethod(
            OperationsController::class,
            'evaluar'
        );

        return $metodo->invoke(new OperationsController(), $datos);
    }


    // ======================================================
    // PRUEBAS DE EDSON MARTÍNEZ
    // Matrícula: 23150331
    // ======================================================

    // Comprueba que un espacio sin proyector no sea adecuado
    // cuando la actividad necesita uno.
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

    // Comprueba que un espacio no accesible no sea adecuado
    // cuando la actividad requiere accesibilidad.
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

    // Comprueba que una sala pueda admitir exactamente 60 personas.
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

    // Comprueba que una sala no admita más de 60 personas.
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

    // Comprueba que una sala no sea adecuada para actividades
    // que requieren computadoras; deben realizarse en laboratorio.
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


    // ======================================================
    // PRUEBAS DEL COMPAÑERO
    // Matrícula: 23150337
    // ======================================================

    // Comprueba que la capacidad exacta para el número de personas
    // sea suficiente.
    public function test_capacidad_igual_al_numero_de_personas_es_suficiente(): void
    {
        $resultado = $this->evaluar($this->datos());

        $this->assertSame('ADECUADO', $resultado['dictamen']);
        $this->assertSame([], $resultado['requisitos_faltantes']);
    }

    // Comprueba que una persona más que la capacidad disponible
    // provoque un dictamen no adecuado.
    public function test_capacidad_una_menos_que_las_personas_no_es_suficiente(): void
    {
        $resultado = $this->evaluar(
            $this->datos([
                'espacio' => ['capacidad' => 29],
            ])
        );

        $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
        $this->assertCount(1, $resultado['requisitos_faltantes']);
        $this->assertStringContainsString(
            'Capacidad insuficiente',
            $resultado['requisitos_faltantes'][0]
        );
    }

    // Comprueba que existan suficientes computadoras para todos.
    public function test_computadoras_exactas_para_las_personas_cumplen(): void
    {
        $resultado = $this->evaluar(
            $this->datos([
                'tipo_espacio' => 'laboratorio',
                'personas' => 25,
                'requiere_computadoras' => true,
                'espacio' => [
                    'capacidad' => 30,
                    'computadoras_disponibles' => 25,
                ],
            ])
        );

        $this->assertSame('ADECUADO', $resultado['dictamen']);
        $this->assertSame([], $resultado['requisitos_faltantes']);
    }

    // Comprueba que una computadora menos de las necesarias
    // provoque un dictamen no adecuado.
    public function test_una_computadora_menos_que_las_personas_no_cumple(): void
    {
        $resultado = $this->evaluar(
            $this->datos([
                'tipo_espacio' => 'laboratorio',
                'personas' => 25,
                'requiere_computadoras' => true,
                'espacio' => [
                    'capacidad' => 30,
                    'computadoras_disponibles' => 24,
                ],
            ])
        );

        $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
        $this->assertCount(1, $resultado['requisitos_faltantes']);
        $this->assertStringContainsString(
            'Computadoras insuficientes',
            $resultado['requisitos_faltantes'][0]
        );
    }

    // Comprueba que no se exijan computadoras cuando la actividad
    // no las necesita.
    public function test_sin_computadoras_no_se_exigen_si_la_actividad_no_las_requiere(): void
    {
        $resultado = $this->evaluar(
            $this->datos([
                'requiere_computadoras' => false,
                'espacio' => [
                    'computadoras_disponibles' => 0,
                ],
            ])
        );

        $this->assertSame('ADECUADO', $resultado['dictamen']);
    }

    // Requisito no solicitado
    public function test_un_requisito_no_solicitado_no_aparece_en_el_resultado(): void
    {
        $resultado = $this->evaluar($this->datos([
            'requiere_proyector' => false,
            'espacio' => ['tiene_proyector' => true],
        ]));

        $mensajes = implode(' ', array_merge(
            $resultado['requisitos_cumplidos'],
            $resultado['requisitos_faltantes']
        ));

        $this->assertSame('ADECUADO', $resultado['dictamen']);
        $this->assertStringNotContainsString('proyector', $mensajes);
    }

    // Varios requisitos fallidos
    public function test_cuando_fallan_varios_requisitos_se_devuelven_todos_los_motivos(): void
    {
        $resultado = $this->evaluar($this->datos([
            'personas' => 61,
            'requiere_proyector' => true,
            'requiere_computadoras' => true,
            'requiere_accesibilidad' => true,
            'espacio' => ['capacidad' => 50],
        ]));

        $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
        $this->assertSame([], $resultado['requisitos_cumplidos']);
        $this->assertCount(6, $resultado['requisitos_faltantes']);
    }

    // Requisitos cumplidos
    public function test_proyector_y_accesibilidad_disponibles_aparecen_como_cumplidos(): void
    {
        $resultado = $this->evaluar($this->datos([
            'requiere_proyector' => true,
            'requiere_accesibilidad' => true,
            'espacio' => ['tiene_proyector' => true, 'es_accesible' => true],
        ]));

        $this->assertSame('ADECUADO', $resultado['dictamen']);
        $this->assertContains('Cuenta con proyector.', $resultado['requisitos_cumplidos']);
        $this->assertContains('El espacio es accesible.', $resultado['requisitos_cumplidos']);
        $this->assertSame([], $resultado['requisitos_faltantes']);
    }

    // Comprueba que un laboratorio admite exactamente su límite de 40 personas.
    public function test_un_laboratorio_admite_exactamente_cuarenta_personas(): void
    {
        $resultado = $this->evaluar($this->datos([
            'tipo_espacio' => 'laboratorio',
            'personas' => 40,
            'espacio' => [
                'capacidad' => 40,
                'computadoras_disponibles' => 0,
            ],
        ]));

        $this->assertSame('ADECUADO', $resultado['dictamen']);
        $this->assertContains(
            'Un espacio tipo laboratorio es adecuado para 40 personas.',
            $resultado['requisitos_cumplidos']
        );
        $this->assertSame([], $resultado['requisitos_faltantes']);
    }

    // ======================================================
    // PRUEBAS DE RAÚL DORAY
    // Matrícula: 23150333
    // ======================================================

    // Valor límite: con 41 personas el laboratorio ya no es adecuado,
    // aunque la capacidad alcance. El único motivo debe ser el límite del tipo.
    public function test_un_laboratorio_no_admite_cuarenta_y_un_personas_aunque_quepan(): void
    {
        $resultado = $this->evaluar($this->datos([
            'tipo_espacio' => 'laboratorio',
            'personas' => 41,
            'espacio' => ['capacidad' => 41],
        ]));

        $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
        $this->assertCount(1, $resultado['requisitos_faltantes']);
        $this->assertStringContainsString('hasta 40 personas', $resultado['requisitos_faltantes'][0]);
    }

    // Regla de negocio: un auditorio no sirve para actividades con
    // computadoras, aunque tenga suficientes; deben hacerse en un laboratorio.
    public function test_un_auditorio_no_es_adecuado_para_actividades_con_computadoras(): void
    {
        $resultado = $this->evaluar($this->datos([
            'tipo_espacio' => 'auditorio',
            'requiere_computadoras' => true,
            'espacio' => ['computadoras_disponibles' => 30],
        ]));

        $this->assertSame('NO_ADECUADO', $resultado['dictamen']);
        $this->assertContains(
            'Computadoras suficientes: 30 para 30 asistentes.',
            $resultado['requisitos_cumplidos']
        );
        $this->assertCount(1, $resultado['requisitos_faltantes']);
        $this->assertStringContainsString('deben realizarse en un laboratorio', $resultado['requisitos_faltantes'][0]);
    }
}
