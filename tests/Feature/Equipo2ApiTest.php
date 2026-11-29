<?php

namespace Tests\Feature;

use Tests\TestCase;

class Equipo2ApiTest extends TestCase
{
    private const URL = '/api/equipo-2/evaluar-espacio';

private function datos(array $cambios = []): array
{
    return array_replace_recursive([
        'tipo_espacio' => 'sala',
        'personas' => 20,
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

    public function test_espacio_adecuado_devuelve_resultado_correcto(): void
    {
        $respuesta = $this->postJson('/api/equipo-2/evaluar-espacio', [
            'tipo_espacio' => 'laboratorio',
            'personas' => 20,
            'requiere_proyector' => true,
            'requiere_computadoras' => true,
            'requiere_accesibilidad' => true,
            'espacio' => [
                'capacidad' => 30,
                'tiene_proyector' => true,
                'computadoras_disponibles' => 25,
                'es_accesible' => true,
            ],
        ]);

        $respuesta->assertOk()
            ->assertJsonPath('dictamen', 'ADECUADO');
    }

    public function test_capacidad_insuficiente_devuelve_no_adecuado(): void
    {
        $respuesta = $this->postJson('/api/equipo-2/evaluar-espacio', [
            'tipo_espacio' => 'sala',
            'personas' => 50,
            'requiere_proyector' => false,
            'requiere_computadoras' => false,
            'requiere_accesibilidad' => false,
            'espacio' => [
                'capacidad' => 20,
                'tiene_proyector' => false,
                'computadoras_disponibles' => 0,
                'es_accesible' => false,
            ],
        ]);

        $respuesta->assertOk()
            ->assertJsonPath('dictamen', 'NO_ADECUADO');
    }

    public function test_datos_invalidos_devuelven_error(): void
    {
        $respuesta = $this->postJson('/api/equipo-2/evaluar-espacio', []);

        $respuesta->assertStatus(422);
    }

    public function test_proyector_faltante_devuelve_no_adecuado(): void
{
    $this->postJson(self::URL, $this->datos([
        'requiere_proyector' => true,
        'espacio' => ['tiene_proyector' => false],
    ]))
        ->assertOk()
        ->assertJsonPath('dictamen', 'NO_ADECUADO');
}

public function test_accesibilidad_faltante_devuelve_no_adecuado(): void
{
    $this->postJson(self::URL, $this->datos([
        'requiere_accesibilidad' => true,
        'espacio' => ['es_accesible' => false],
    ]))
        ->assertOk()
        ->assertJsonPath('dictamen', 'NO_ADECUADO');
}

public function test_tipo_de_espacio_inexistente_es_rechazado(): void
{
    $this->postJson(self::URL, $this->datos([
        'tipo_espacio' => 'gimnasio',
    ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['tipo_espacio']);
}

public function test_valor_no_booleano_es_rechazado(): void
{
    $this->postJson(self::URL, $this->datos([
        'requiere_proyector' => 'tal vez',
    ]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['requiere_proyector']);
}

public function test_campo_adicional_no_permitido_es_rechazado(): void
{
    $datos = $this->datos();
    $datos['campo_extra'] = 'informacion no permitida';

    $this->postJson(self::URL, $datos)
        ->assertStatus(422);
}
}