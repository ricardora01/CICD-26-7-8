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
}
