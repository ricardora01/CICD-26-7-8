<?php

namespace Tests\Feature;

use Tests\TestCase;

class Equipo1ApiTest extends TestCase
{
    private const ENDPOINT = '/api/equipo-1/evaluar-riesgos';

    /**
     * Comprueba que la API responda correctamente.
     */
    public function test_api_accepts_a_valid_request(): void
    {
        $response = $this->postJson(
            self::ENDPOINT,
            $this->validPayload()
        );

        $response->assertOk()
            ->assertJsonPath('success', true);
    }

    /**
     * Proporciona datos válidos para las solicitudes HTTP.
     *
     * @return array{asset_type: string, criticality: int, probability: int, impact: int, internet_exposed: bool, mfa_enabled: bool, encryption_enabled: bool, patches_updated: bool, backups_enabled: bool, monitoring_enabled: bool}
     */
    private function validPayload(): array
    {
        return [
            'asset_type' => 'web_app',
            'criticality' => 5,
            'probability' => 4,
            'impact' => 5,
            'internet_exposed' => true,
            'mfa_enabled' => false,
            'encryption_enabled' => true,
            'patches_updated' => false,
            'backups_enabled' => true,
            'monitoring_enabled' => false,
        ];
    }

    public function test_api_returns_mitigation_simulation(): void
    {
        // Enviar una solicitud POST con datos válidos.
        $response = $this->postJson(
            self::ENDPOINT,
            $this->validPayload()
        );

        // Comprobar el código HTTP y los resultados.
        $response->assertOk()
            ->assertJsonPath('residual_risk', 90)
            ->assertJsonPath('mitigation_simulation.current_risk', 90)
            ->assertJsonPath('mitigation_simulation.projected_risk', 36)
            ->assertJsonPath('mitigation_simulation.risk_difference', 54)
            ->assertJsonPath('mitigation_simulation.projected_level', 'ALTO');
    }

    public function test_api_reports_no_additional_mitigation(): void
    {
        // Preparar un servidor con todos los controles activos.
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 2,
            'probability' => 2,
            'impact' => 2,
            'internet_exposed' => false,
            'mfa_enabled' => true,
            'encryption_enabled' => true,
            'patches_updated' => true,
            'backups_enabled' => true,
            'monitoring_enabled' => true,
        ]);

        // Enviar los datos a la API.
        $response = $this->postJson(self::ENDPOINT, $data);

        // Comprobar que no exista una reducción adicional.
        $response->assertOk()
            ->assertJsonPath('residual_risk', 3)
            ->assertJsonPath('mitigation_simulation.current_risk', 3)
            ->assertJsonPath('mitigation_simulation.projected_risk', 3)
            ->assertJsonPath('mitigation_simulation.risk_difference', 0)
            ->assertJsonPath('mitigation_simulation.projected_level', 'BAJO');
    }

    public function test_api_reports_maximum_initial_and_adjusted_risk(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 5, 'probability' => 5, 'impact' => 5,
            'internet_exposed' => true,
        ]);

        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('initial_risk', 125)
            ->assertJsonPath('adjusted_risk', 150);
    }

    public function test_api_reports_minimum_internal_initial_risk(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 1, 'probability' => 1, 'impact' => 1,
            'internet_exposed' => false,
        ]);

        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('initial_risk', 1)
            ->assertJsonPath('adjusted_risk', 1);
    }
}
