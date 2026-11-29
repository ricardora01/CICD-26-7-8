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
            'criticality' => 5,
            'probability' => 5,
            'impact' => 5,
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
            'criticality' => 1,
            'probability' => 1,
            'impact' => 1,
            'internet_exposed' => false,
        ]);

        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('initial_risk', 1)
            ->assertJsonPath('adjusted_risk', 1);
    }

    // Prueba funcional 1: evaluación del riesgo sin controles de seguridad.
    public function test_api_returns_unreduced_risk_without_controls(): void
    {
        // Preparar un servidor interno sin controles de seguridad.
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 3,
            'probability' => 3,
            'impact' => 3,
            'internet_exposed' => false,
            'mfa_enabled' => false,
            'encryption_enabled' => false,
            'patches_updated' => false,
            'backups_enabled' => false,
            'monitoring_enabled' => false,
        ]);

        // Enviar la solicitud y comprobar la respuesta de la API.
        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('risk_reduction_percentage', 0)
            ->assertJsonPath('residual_risk', 27);
    }

    // Prueba funcional 2: combinación de controles de seguridad.
    public function test_api_applies_combined_control_weights(): void
    {
        // Preparar un servidor con cifrado y parches activos.
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 3,
            'probability' => 3,
            'impact' => 3,
            'internet_exposed' => false,
            'mfa_enabled' => false,
            'encryption_enabled' => true,
            'patches_updated' => true,
            'backups_enabled' => false,
            'monitoring_enabled' => false,
        ]);

        // Comprobar una reducción del 35 % y un riesgo residual de 18.
        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('risk_reduction_percentage', 35)
            ->assertJsonPath('residual_risk', 18);
    }

    public function test_api_classifies_moderate_risk_at_lower_boundary(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 4,
            'probability' => 4,
            'impact' => 1,
            'internet_exposed' => false,
            'mfa_enabled' => false,
            'encryption_enabled' => false,
            'patches_updated' => false,
            'backups_enabled' => false,
            'monitoring_enabled' => false,
        ]);
        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('residual_risk', 16)
            ->assertJsonPath('risk_level', 'MODERADO')
            ->assertJsonPath('security_status', 'REQUIERE_MEJORAS');
    }

    public function test_api_raises_low_score_due_to_critical_database(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'database',
            'criticality' => 4,
            'probability' => 1,
            'impact' => 1,
            'internet_exposed' => false,
            'mfa_enabled' => false,
            'encryption_enabled' => false,
            'patches_updated' => false,
            'backups_enabled' => false,
            'monitoring_enabled' => false,
        ]);
        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('residual_risk', 4)
            ->assertJsonPath('risk_level', 'ALTO')
            ->assertJsonPath('security_status', 'INSEGURO');
    }

    public function test_api_reports_unmonitored_critical_network(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'network',
            'criticality' => 4,
            'probability' => 1,
            'impact' => 1,
            'internet_exposed' => true,
            'mfa_enabled' => true,
            'encryption_enabled' => true,
            'patches_updated' => true,
            'backups_enabled' => true,
            'monitoring_enabled' => false,
        ]);

        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('residual_risk', 2)
            ->assertJsonPath('risk_level', 'MODERADO')
            ->assertJsonPath('critical_findings.0', 'Red crítica expuesta sin monitoreo.');
    }

    public function test_api_recommends_only_missing_security_controls(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 3,
            'internet_exposed' => false,
            'mfa_enabled' => true,
            'encryption_enabled' => false,
            'patches_updated' => true,
            'backups_enabled' => true,
            'monitoring_enabled' => false,
        ]);

        $this->postJson(self::ENDPOINT, $data)->assertOk()
            ->assertJsonPath('missing_controls', [
                'encryption_enabled',
                'monitoring_enabled',
            ])
            ->assertJsonPath('recommendations.0', 'Implementar cifrado de información.')
            ->assertJsonPath('recommendations.1', 'Implementar monitoreo de seguridad.')
            ->assertJsonCount(2, 'recommendations');
    }

    public function test_api_rejects_invalid_field_values(): void
    {
        $data = array_replace($this->validPayload(), [
            'criticality' => '5',
            'impact' => 0,
            'monitoring_enabled' => 'true',
            'extra' => true,
        ]);
        $this->postJson(self::ENDPOINT, $data)->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => [
                'criticality',
                'impact',
                'monitoring_enabled',
                'unknown_fields',
            ]])
            ->assertJsonMissingPath('trace');
    }

    public function test_api_rejects_malformed_json(): void
    {
        $this->call('POST', self::ENDPOINT, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{"asset_type":')->assertStatus(400)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('trace');
    }

    public function test_api_rejects_non_json_content_type(): void
    {
        $this->call('POST', self::ENDPOINT, [], [], [], [
            'CONTENT_TYPE' => 'text/plain',
            'HTTP_ACCEPT' => 'application/json',
        ], 'texto')->assertStatus(415)
            ->assertJsonPath('success', false);
    }

    public function test_api_rejects_oversized_json_body(): void
    {
        $this->postJson(self::ENDPOINT, [
            'extra' => str_repeat('a', 4097),
        ])->assertStatus(413)
            ->assertJsonPath('success', false);
    }

    public function test_api_rejects_query_parameters_and_array_root(): void
    {
        $this->postJson(self::ENDPOINT.'?extra=1', $this->validPayload())
            ->assertStatus(422)->assertJsonPath('success', false);
        $this->postJson(self::ENDPOINT, [1, 2])
            ->assertStatus(422)->assertJsonPath('success', false);
    }
}
