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

    public function test_el_minimo_de_una_persona_es_aceptado(): void
    {
        $this->postJson(self::URL, $this->datos(['personas' => 1]))
            ->assertOk()
            ->assertJsonPath('dictamen', 'ADECUADO');
    }

    public function test_el_maximo_de_500_personas_es_aceptado_en_un_auditorio(): void
    {
        $this->postJson(self::URL, $this->datos([
            'tipo_espacio' => 'auditorio',
            'personas' => 500,
            'espacio' => ['capacidad' => 500],
        ]))
            ->assertOk()
            ->assertJsonPath('dictamen', 'ADECUADO');
    }

    public function test_personas_en_cero_es_rechazado_con_422(): void
    {
        $this->postJson(self::URL, $this->datos(['personas' => 0]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['personas']);
    }

    public function test_personas_en_501_es_rechazado_con_422(): void
    {
        $this->postJson(self::URL, $this->datos(['personas' => 501]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['personas']);
    }

    public function test_capacidad_en_cero_es_rechazada_con_422(): void
    {
        $this->postJson(self::URL, $this->datos(['espacio' => ['capacidad' => 0]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['espacio.capacidad']);
    }

    public function test_capacidad_en_10001_es_rechazada_con_422(): void
    {
        $this->postJson(self::URL, $this->datos(['espacio' => ['capacidad' => 10001]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['espacio.capacidad']);
    }

    public function test_computadoras_negativas_son_rechazadas_con_422(): void
    {
        $this->postJson(self::URL, $this->datos(['espacio' => ['computadoras_disponibles' => -1]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['espacio.computadoras_disponibles']);
    }
}
