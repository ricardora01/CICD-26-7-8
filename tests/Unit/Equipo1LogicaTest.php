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
}
