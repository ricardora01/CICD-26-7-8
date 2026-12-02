<?php

namespace Tests\Unit;

use App\Http\Controllers\Equipo1Controller;
use PHPUnit\Framework\TestCase;

class Equipo1LogicaTest extends TestCase
{
    /**
     * Comprueba que el controlador pueda ser creado.
     */
    public function test_controller_can_be_instantiated(): void
    {
        $controller = new Equipo1Controller;

        $this->assertInstanceOf(Equipo1Controller::class, $controller);
    }

    /**
     * Proporciona datos válidos para las pruebas unitarias.
     *
     * @return array{asset_type: string, criticality: int, probability: int, impact: int, internet_exposed: bool, mfa_enabled: bool, encryption_enabled: bool, patches_updated: bool, backups_enabled: bool, monitoring_enabled: bool}
     */
    private function riskPayload(): array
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

    public function test_mitigation_simulates_missing_controls(): void
    {
        // Crear una instancia del controlador.
        $controller = new Equipo1Controller;

        // Obtener los datos del escenario de riesgo crítico.
        $data = $this->riskPayload();

        // Ejecutar la simulación con un riesgo actual de 90.
        $result = $controller->simulateMitigation($data, 90);

        // Comprobar todos los resultados de la simulación.
        $this->assertSame([
            'current_risk' => 90,
            'projected_risk' => 36,
            'risk_difference' => 54,
            'projected_level' => 'ALTO',
        ], $result);
    }

    public function test_mitigation_preserves_risk_with_all_controls(): void
    {
        $controller = new Equipo1Controller;

        // Crear un escenario con todos los controles activos.
        $data = array_replace($this->riskPayload(), [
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

        // Ejecutar la simulación.
        $result = $controller->simulateMitigation($data, 3);

        // El riesgo no debe disminuir nuevamente.
        $this->assertSame([
            'current_risk' => 3,
            'projected_risk' => 3,
            'risk_difference' => 0,
            'projected_level' => 'BAJO',
        ], $result);
    }

    public function test_mitigation_recalculates_critical_conditions(): void
    {
        $controller = new Equipo1Controller;

        // Preparar una aplicación web expuesta y sin MFA ni parches.
        $data = array_replace($this->riskPayload(), [
            'asset_type' => 'web_app',
            'criticality' => 2,
            'probability' => 1,
            'impact' => 1,
            'internet_exposed' => true,
            'mfa_enabled' => false,
            'patches_updated' => false,
        ]);

        // Comprobar que inicialmente existe una condición crítica.
        $conditions = $controller->detectCriticalConditions($data);

        $this->assertSame(3, $conditions['minimum_level']);

        // Simular la implementación de todos los controles.
        $result = $controller->simulateMitigation($data, 2);

        // Comprobar que la clasificación proyectada disminuye.
        $this->assertSame([
            'current_risk' => 2,
            'projected_risk' => 1,
            'risk_difference' => 1,
            'projected_level' => 'BAJO',
        ], $result);
    }

    public function test_initial_risk_minimum_and_maximum(): void
    {
        $controller = new Equipo1Controller;

        $this->assertSame(1, $controller->calculateInitialRisk(1, 1, 1));
        $this->assertSame(125, $controller->calculateInitialRisk(5, 5, 5));
    }

    public function test_exposure_applies_twenty_percent_only_to_public_assets(): void
    {
        $controller = new Equipo1Controller;

        $this->assertSame(1000, $controller->calculateExposure(100, false));
        $this->assertSame(1200, $controller->calculateExposure(100, true));
    }

    // Prueba unitaria 1: reducción del riesgo mediante controles de seguridad.
    public function test_reduction_with_no_single_and_all_controls(): void
    {
        $controller = new Equipo1Controller;

        // Escenario sin controles de seguridad.
        $none = array_replace($this->riskPayload(), [
            'mfa_enabled' => false,
            'encryption_enabled' => false,
            'patches_updated' => false,
            'backups_enabled' => false,
            'monitoring_enabled' => false,
        ]);

        // Escenario con todos los controles activos.
        $all = array_replace($none, [
            'mfa_enabled' => true,
            'encryption_enabled' => true,
            'patches_updated' => true,
            'backups_enabled' => true,
            'monitoring_enabled' => true,
        ]);

        // Sin controles: reducción del 0 %.
        $this->assertSame(0, $controller->calculateReduction($none));

        // Solo parches: reducción del 20 %.
        $this->assertSame(20, $controller->calculateReduction(
            array_replace($none, ['patches_updated' => true])
        ));

        // Todos los controles: reducción del 70 %.
        $this->assertSame(70, $controller->calculateReduction($all));
    }

    // Prueba unitaria 2: cálculo y redondeo del riesgo residual.
    public function test_residual_risk_rounds_up_and_preserves_unreduced_risk(): void
    {
        $controller = new Equipo1Controller;

        // Con reducción del 70 %: 8 x 0.30 = 2.4, redondeado a 3.
        $this->assertSame(3, $controller->calculateResidualRisk(80, 70));

        // Sin reducción: el riesgo permanece en 8.
        $this->assertSame(8, $controller->calculateResidualRisk(80, 0));
    }

    public function test_risk_classification_at_all_boundaries(): void
    {
        $controller = new Equipo1Controller;
        $this->assertSame('BAJO', $controller->classifyRisk(15));
        $this->assertSame('MODERADO', $controller->classifyRisk(16));
        $this->assertSame('MODERADO', $controller->classifyRisk(35));
        $this->assertSame('ALTO', $controller->classifyRisk(36));
        $this->assertSame('ALTO', $controller->classifyRisk(60));
        $this->assertSame('CRITICO', $controller->classifyRisk(61));
    }

    public function test_minimum_level_can_raise_but_never_lower_classification(): void
    {
        $controller = new Equipo1Controller;
        $this->assertSame('ALTO', $controller->classifyRisk(5, 2));
        $this->assertSame('CRITICO', $controller->classifyRisk(61, 1));
    }

    public function test_network_condition_respects_criticality_and_higher_level(): void
    {
        $controller = new Equipo1Controller;

        $data = array_replace($this->riskPayload(), [
            'asset_type' => 'network',
            'criticality' => 4,
            'internet_exposed' => true,
            'monitoring_enabled' => false,
            'patches_updated' => true,
        ]);

        $this->assertSame(1, $controller->detectCriticalConditions($data)['minimum_level']);
        $this->assertSame(0, $controller->detectCriticalConditions(
            array_replace($data, ['criticality' => 3])
        )['minimum_level']);
        $this->assertSame(2, $controller->detectCriticalConditions(
            array_replace($data, ['patches_updated' => false])
        )['minimum_level']);
    }

    public function test_recommendations_match_missing_controls(): void
    {
        $controller = new Equipo1Controller;

        $result = $controller->generateRecommendations($this->riskPayload());

        $this->assertSame([
            'mfa_enabled',
            'patches_updated',
            'monitoring_enabled',
        ], $result['missing_controls']);
        $this->assertCount(3, $result['recommendations']);
    }

    public function test_validation_accepts_complete_valid_payload(): void
    {
        $controller = new Equipo1Controller;
        $this->assertSame([], $controller->validateInput($this->riskPayload()));
    }

    public function test_validation_rejects_invalid_and_unknown_fields(): void
    {
        $controller = new Equipo1Controller;
        $data = array_replace($this->riskPayload(), [
            'criticality' => '5',
            'probability' => 6,
            'mfa_enabled' => 1,
            'extra' => true,
        ]);
        unset($data['impact']);
        $errors = $controller->validateInput($data);
        $this->assertArrayHasKey('criticality', $errors);
        $this->assertArrayHasKey('probability', $errors);
        $this->assertArrayHasKey('mfa_enabled', $errors);
        $this->assertArrayHasKey('unknown_fields', $errors);
        $this->assertArrayHasKey('impact', $errors);
    }
}
