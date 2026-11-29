<?php

namespace Tests\Feature;

use Tests\TestCase;

class Equipo1ApiTest extends TestCase
{
    private const ENDPOINT = '/api/equipo-1/evaluar-riesgos';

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

    public function test_api_evaluates_a_valid_critical_asset(): void
    {
        $this->postJson(self::ENDPOINT, $this->validPayload())
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('initial_risk', 100)
            ->assertJsonPath('adjusted_risk', 120)
            ->assertJsonPath('risk_reduction_percentage', 25)
            ->assertJsonPath('residual_risk', 90)
            ->assertJsonPath('risk_level', 'CRITICO')
            ->assertJsonPath('security_status', 'INSEGURO')
            ->assertJsonPath('missing_controls', ['MFA', 'Parches de seguridad', 'Monitoreo'])
            ->assertJsonStructure(['critical_findings', 'observations', 'recommendations']);
    }

    public function test_api_calculates_risk_difference_for_exposed_asset(): void
    {
        $this->postJson(self::ENDPOINT, $this->validPayload())
            ->assertOk()
            ->assertJsonPath('residual_risk', 90)
            ->assertJsonPath('internal_residual_risk', 75)
            ->assertJsonPath('exposure_risk_difference', 15);
    }

    public function test_api_reports_zero_exposure_difference_for_internal_asset(): void
    {
        $payload = $this->validPayload();
        $payload['internet_exposed'] = false;

        $this->postJson(self::ENDPOINT, $payload)
            ->assertOk()
            ->assertJsonPath('residual_risk', 75)
            ->assertJsonPath('internal_residual_risk', 75)
            ->assertJsonPath('exposure_risk_difference', 0);
    }

    public function test_api_distinguishes_control_coverage_from_weighted_reduction(): void
    {
        $this->postJson(self::ENDPOINT, $this->validPayload())
            ->assertOk()
            ->assertJsonPath('active_controls', 2)
            ->assertJsonPath('inactive_controls', 3)
            ->assertJsonPath('control_coverage_percentage', 40)
            ->assertJsonPath('risk_reduction_percentage', 25);
    }

    public function test_api_reports_full_coverage_when_all_controls_are_enabled(): void
    {
        $data = array_replace($this->validPayload(), [
            'mfa_enabled' => true,
            'patches_updated' => true,
            'monitoring_enabled' => true,
        ]);

        $this->postJson(self::ENDPOINT, $data)
            ->assertOk()
            ->assertJsonPath('active_controls', 5)
            ->assertJsonPath('inactive_controls', 0)
            ->assertJsonPath('control_coverage_percentage', 100)
            ->assertJsonPath('risk_reduction_percentage', 70);
    }

    public function test_api_reports_zero_coverage_on_both_sides_of_the_low_risk_boundary(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'server',
            'criticality' => 3,
            'probability' => 5,
            'impact' => 1,
            'internet_exposed' => false,
            'encryption_enabled' => false,
            'backups_enabled' => false,
        ]);

        $this->postJson(self::ENDPOINT, $data)
            ->assertOk()
            ->assertJsonPath('active_controls', 0)
            ->assertJsonPath('inactive_controls', 5)
            ->assertJsonPath('control_coverage_percentage', 0)
            ->assertJsonPath('residual_risk', 15)
            ->assertJsonPath('risk_level', 'BAJO');

        $this->postJson(self::ENDPOINT, array_replace($data, [
            'criticality' => 4,
            'probability' => 4,
        ]))
            ->assertOk()
            ->assertJsonPath('active_controls', 0)
            ->assertJsonPath('inactive_controls', 5)
            ->assertJsonPath('control_coverage_percentage', 0)
            ->assertJsonPath('residual_risk', 16)
            ->assertJsonPath('risk_level', 'MODERADO');
    }

    public function test_api_rejects_a_numeric_string(): void
    {
        $payload = $this->validPayload();
        $payload['probability'] = '4';

        $this->postJson(self::ENDPOINT, $payload)
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['probability'])
            ->assertJsonMissingPath('trace');
    }

    public function test_api_returns_full_mitigation_simulation(): void
    {
        $this->postJson(self::ENDPOINT, $this->validPayload())
            ->assertOk()
            ->assertJsonPath('mitigation_simulation.current_risk', 90)
            ->assertJsonPath('mitigation_simulation.projected_risk', 36)
            ->assertJsonPath('mitigation_simulation.risk_difference', 54)
            ->assertJsonPath('mitigation_simulation.projected_level', 'ALTO');
    }

    public function test_api_reports_no_additional_mitigation_with_all_controls(): void
    {
        $data = array_replace($this->validPayload(), [
            'mfa_enabled' => true,
            'patches_updated' => true,
            'monitoring_enabled' => true,
        ]);

        $this->postJson(self::ENDPOINT, $data)
            ->assertOk()
            ->assertJsonPath('residual_risk', 36)
            ->assertJsonPath('mitigation_simulation.projected_risk', 36)
            ->assertJsonPath('mitigation_simulation.risk_difference', 0);
    }

    public function test_api_reports_raised_risk_classification(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'database',
            'criticality' => 4,
            'probability' => 1,
            'impact' => 1,
            'internet_exposed' => false,
            'mfa_enabled' => true,
            'encryption_enabled' => false,
            'patches_updated' => true,
            'monitoring_enabled' => true,
        ]);

        $this->postJson(self::ENDPOINT, $data)
            ->assertOk()
            ->assertJsonPath('residual_risk', 2)
            ->assertJsonPath('mathematical_risk_level', 'BAJO')
            ->assertJsonPath('risk_level', 'ALTO')
            ->assertJsonPath('classification_was_raised', true);
    }

    public function test_api_reports_unchanged_risk_classification(): void
    {
        $data = array_replace($this->validPayload(), [
            'asset_type' => 'database',
            'criticality' => 5,
            'probability' => 5,
            'impact' => 5,
            'internet_exposed' => false,
            'mfa_enabled' => true,
            'encryption_enabled' => false,
            'patches_updated' => true,
            'monitoring_enabled' => true,
        ]);

        $this->postJson(self::ENDPOINT, $data)
            ->assertOk()
            ->assertJsonPath('residual_risk', 57)
            ->assertJsonPath('mathematical_risk_level', 'ALTO')
            ->assertJsonPath('risk_level', 'ALTO')
            ->assertJsonPath('classification_was_raised', false);
    }
}
