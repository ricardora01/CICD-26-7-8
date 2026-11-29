<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Equipo3ApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prueba base de ejemplo. Los integrantes agregarán más aquí.
     */
    public function test_endpoint_requiere_metodo_post(): void
    {
        $response = $this->getJson('/api/equipo-3/validar-vuelo');

        // Espera 405 Method Not Allowed
        $response->assertStatus(405);
    }

    // =====================================================================
    // Pruebas de Diego Carmona (22151225)
    // Módulo: Manejo de errores 400 (aborts) y abuso de la API
    // =====================================================================

    /**
     * Itinerario válido que reutilizan mis pruebas: un vuelo nacional MEX -> CUN
     * dentro de 10 días (la regla exige "after:now") y una maleta de 20 kg.
     * El nombre lleva mi matrícula para no chocar con helpers de otros integrantes
     * cuando se fusionen las ramas en este mismo archivo.
     */
    private function itinerarioValido22151225(): array
    {
        $salida = now()->addDays(10)->setTime(8, 0);

        return [
            'passenger_class' => 'Economy',
            'segments' => [
                [
                    'origin' => 'MEX',
                    'destination' => 'CUN',
                    'departure_time' => $salida->format('Y-m-d H:i:s'),
                    'arrival_time' => $salida->copy()->addHours(2)->format('Y-m-d H:i:s'),
                    'type' => 'National',
                ],
            ],
            'baggage' => [
                ['weight_kg' => 20],
            ],
        ];
    }

    public function test_get_con_datos_en_la_url_devuelve_405_e_indica_que_solo_se_permite_post(): void
    {
        // Intento de abuso: mandar el itinerario completo por query string con GET.
        $url = '/api/equipo-3/validar-vuelo?'.http_build_query($this->itinerarioValido22151225());

        $response = $this->getJson($url);

        $response->assertStatus(405);
        // Laravel avisa en el encabezado "Allow" cuál es el único método aceptado.
        $response->assertHeader('Allow', 'POST');
        // Nunca debe llegar a generar una cotización.
        $response->assertJsonMissingPath('status');
        $response->assertJsonMissingPath('data');
    }

    public function test_metodos_put_patch_y_delete_tambien_devuelven_405(): void
    {
        foreach (['PUT', 'PATCH', 'DELETE'] as $metodo) {
            $response = $this->json($metodo, '/api/equipo-3/validar-vuelo', $this->itinerarioValido22151225());

            $response->assertStatus(405);
            $response->assertHeader('Allow', 'POST');
            $response->assertJsonMissingPath('data');
        }
    }

    public function test_peso_de_maleta_enviado_como_texto_devuelve_422(): void
    {
        $payload = $this->itinerarioValido22151225();
        $payload['baggage'][0]['weight_kg'] = 'veinte kilos';

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        $response->assertStatus(422);
        // El error apunta exactamente al campo culpable: la primera maleta.
        $response->assertJsonValidationErrors(['baggage.0.weight_kg']);
        $response->assertJsonMissingPath('data');
    }

    public function test_peso_de_maleta_enviado_como_arreglo_devuelve_422_y_no_un_error_500(): void
    {
        // Confusión de tipos: en lugar de un número mandan un arreglo.
        // Si no se validara, la comparación "$weight > 23" podría romper la API (500).
        $payload = $this->itinerarioValido22151225();
        $payload['baggage'][0]['weight_kg'] = [20, 30];

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['baggage.0.weight_kg']);
    }

    public function test_campos_extra_maliciosos_son_ignorados_y_no_alteran_la_cotizacion(): void
    {
        $payload = $this->itinerarioValido22151225();
        // Maleta 1: 25 kg -> 2 kg de exceso x $150 = $300 (es la maleta gratis de Economy).
        // Maleta 2: 10 kg -> maleta extra = $800.
        $payload['baggage'] = [
            ['weight_kg' => 25, 'cost' => 0, 'reason' => '<script>alert("xss")</script>'],
            ['weight_kg' => 10, 'cost' => 0],
        ];
        // Campos que el cliente NO debería poder controlar.
        $payload['total_to_pay'] = 0;
        $payload['additional_charges'] = -1100;
        $payload['discount'] = 100;
        $payload['is_admin'] = true;
        $payload['role'] = "admin'; DROP TABLE users; --";

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        // La API no explota: responde 200 y calcula todo del lado del servidor.
        $response->assertStatus(200);
        $response->assertJsonPath('status', 'success');
        $response->assertJsonPath('data.additional_charges', 0);
        $response->assertJsonPath('data.baggage_breakdown.0.cost', 300);
        $response->assertJsonPath('data.baggage_breakdown.1.cost', 800);
        $response->assertJsonPath('data.total_to_pay', 1100);

        // Los campos inyectados no aparecen en la respuesta.
        $response->assertJsonMissingPath('data.discount');
        $response->assertJsonMissingPath('data.is_admin');
        $response->assertJsonMissingPath('data.role');
        $response->assertDontSee('<script>', false);
        $response->assertDontSee('DROP TABLE', false);
    }

    public function test_error_de_negocio_responde_400_limpio_sin_exponer_informacion_interna(): void
    {
        // Forzamos modo debug para demostrar que, aun así, el abort(400)
        // no filtra la traza, archivos ni líneas del código.
        config(['app.debug' => true]);

        $payload = $this->itinerarioValido22151225();
        $llegada = now()->addDays(10)->setTime(10, 0);
        // Segundo vuelo sale de GDL, pero el primero aterrizó en CUN: conexión imposible.
        $payload['segments'][] = [
            'origin' => 'GDL',
            'destination' => 'MTY',
            'departure_time' => $llegada->copy()->addHours(3)->format('Y-m-d H:i:s'),
            'arrival_time' => $llegada->copy()->addHours(5)->format('Y-m-d H:i:s'),
            'type' => 'National',
        ];

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        $response->assertStatus(400);
        $response->assertJsonPath('status', 'error');
        $response->assertJsonPath('error_type', 'BUSINESS_RULE_VIOLATION');
        // Solo 3 claves: status, error_type y message. Nada más.
        $response->assertJsonCount(3);
        $response->assertJsonMissingPath('exception');
        $response->assertJsonMissingPath('file');
        $response->assertJsonMissingPath('line');
        $response->assertJsonMissingPath('trace');
        $response->assertJsonMissingPath('data');
    }

    // =====================================================================
    // Pruebas de 21151097
    // Módulo 3: Cargo por fatiga (calcularFatiga) y límites de segments
    // =====================================================================

    /**
     * Arma N vuelos nacionales encadenados con 3 h de escala, para que
     * siempre pasen las reglas de conexión y solo se evalúe la fatiga.
     */
    private function payloadFatiga21151097(int $cantidad): array
    {
        $aeropuertos = ['MEX', 'GDL', 'MTY', 'CUN', 'TIJ', 'MID'];
        $inicio = now()->addDays(10)->setTime(8, 0);
        $segments = [];

        for ($i = 0; $i < $cantidad; $i++) {
            $salida = $inicio->copy()->addHours($i * 5);
            $segments[] = [
                'origin' => $aeropuertos[$i],
                'destination' => $aeropuertos[$i + 1],
                'departure_time' => $salida->format('Y-m-d H:i:s'),
                'arrival_time' => $salida->copy()->addHours(2)->format('Y-m-d H:i:s'),
                'type' => 'National',
            ];
        }

        return ['passenger_class' => 'Economy', 'segments' => $segments, 'baggage' => []];
    }

    public function test_fatiga_dos_vuelos_no_cobra(): void
    {
        $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadFatiga21151097(2))
            ->assertStatus(200)
            ->assertJsonPath('data.total_layovers', 1)
            ->assertJsonPath('data.additional_charges', 0);
    }

    public function test_fatiga_tres_vuelos_cobra_exactamente_1000(): void
    {
        $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadFatiga21151097(3))
            ->assertStatus(200)
            ->assertJsonPath('data.total_layovers', 2)
            ->assertJsonPath('data.additional_charges', 1000)
            ->assertJsonPath('data.total_to_pay', 1000);
    }

    public function test_fatiga_cuatro_vuelos_sigue_cobrando_solo_1000(): void
    {
        $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadFatiga21151097(4))
            ->assertStatus(200)
            ->assertJsonPath('data.additional_charges', 1000);
    }

    public function test_fatiga_segments_vacio_devuelve_422(): void
    {
        $payload = $this->payloadFatiga21151097(2);
        $payload['segments'] = [];

        $this->postJson('/api/equipo-3/validar-vuelo', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['segments']);
    }

    // =====================================================================
    // Pruebas de Sara Elizabeth GH(22151232)
    // Módulo: Validaciones de entrada ($request->validate) - Errores 422
    // =====================================================================

    /**
     * funciones con 22151232 para evitar colisiones
     * esta etiqueta de return le indica a PHPStan qué tipos de datos contiene el arreglo.
     *
     * @return array<string, mixed>
     */
    private function payloadValido22151232(): array
    {
        $salida = now()->addDays(10)->setTime(9, 0);

        return [
            'passenger_class' => 'Economy',
            'segments' => [
                [
                    'origin' => 'MEX',
                    'destination' => 'CUN',
                    'departure_time' => $salida->format('Y-m-d H:i:s'),
                    'arrival_time' => $salida->copy()->addHours(2)->format('Y-m-d H:i:s'),
                    'type' => 'National',
                ],
            ],
            'baggage' => [
                ['weight_kg' => 15],
            ],
        ];
    }

    public function test_rechaza_json_sin_passenger_class_con_422(): void
    {
        $payload = $this->payloadValido22151232();
        unset($payload['passenger_class']);

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['passenger_class'])
            ->assertJsonMissingPath('data');
    }

    public function test_rechaza_fecha_con_formato_incorrecto_con_422(): void
    {
        $payload = $this->payloadValido22151232();
        $payload['segments'][0]['departure_time'] = '15/12/2026';

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['segments.0.departure_time'])
            ->assertJsonMissingPath('data');
    }

    public function test_rechaza_valor_de_type_no_permitido_con_422(): void
    {
        $payload = $this->payloadValido22151232();
        $payload['segments'][0]['type'] = 'Charter';

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['segments.0.type'])
            ->assertJsonMissingPath('data');
    }

    // =====================================================================
    // Pruebas de Ailyn Hernández 22151242
    // Módulo 1: Validación de conexiones (validarConexiones)
    // =====================================================================

    /**
     * Arma un itinerario de 2 vuelos MEX -> GDL -> MTY con una escala de
     * exactamente $minutosEscala minutos entre la llegada del 1º y la salida del 2º.
     *
     * @return array<string, mixed>
     */
    private function payloadConexion22151242(int $minutosEscala, string $tipo = 'National'): array
    {
        $salida1 = now()->addDays(10)->setTime(8, 0, 0);
        $llegada1 = $salida1->copy()->addHours(2);           // 10:00:00
        $salida2 = $llegada1->copy()->addMinutes($minutosEscala);

        return [
            'passenger_class' => 'Economy',
            'segments' => [
                [
                    'origin' => 'MEX',
                    'destination' => 'GDL',
                    'departure_time' => $salida1->format('Y-m-d H:i:s'),
                    'arrival_time' => $llegada1->format('Y-m-d H:i:s'),
                    'type' => $tipo,
                ],
                [
                    'origin' => 'GDL',
                    'destination' => 'MTY',
                    'departure_time' => $salida2->format('Y-m-d H:i:s'),
                    'arrival_time' => $salida2->copy()->addHours(2)->format('Y-m-d H:i:s'),
                    'type' => $tipo,
                ],
            ],
            'baggage' => [],
        ];
    }

    public function test_conexion_nacional_con_44_minutos_devuelve_400(): void
    {
        $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadConexion22151242(44))
            ->assertStatus(400)
            ->assertJsonPath('error_type', 'BUSINESS_RULE_VIOLATION')
            ->assertJsonPath('message', 'Tiempo de conexión insuficiente. Mínimo requerido: 45 min. Tiempo actual: 44 min.')
            ->assertJsonMissingPath('data');
    }

    public function test_conexion_nacional_con_45_minutos_devuelve_200(): void
    {
        $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadConexion22151242(45))
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.is_valid', true);
    }

    public function test_conexion_internacional_con_89_minutos_devuelve_400(): void
    {
        $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadConexion22151242(89, 'International'))
            ->assertStatus(400)
            ->assertJsonPath('error_type', 'BUSINESS_RULE_VIOLATION')
            ->assertJsonPath('message', 'Tiempo de conexión insuficiente. Mínimo requerido: 90 min. Tiempo actual: 89 min.')
            ->assertJsonMissingPath('data');
    }

    public function test_conexion_internacional_con_90_minutos_devuelve_200(): void
    {
        $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadConexion22151242(90, 'International'))
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.is_valid', true);
    }

    public function test_destinos_que_no_coinciden_devuelven_400(): void
    {
        // Con 3 h de escala el tiempo sobra: el único error posible es la ruta.
        $payload = $this->payloadConexion22151242(180);
        $payload['segments'][1]['origin'] = 'CUN'; // el 1er vuelo aterrizó en GDL, no en CUN

        $this->postJson('/api/equipo-3/validar-vuelo', $payload)
            ->assertStatus(400)
            ->assertJsonPath('error_type', 'BUSINESS_RULE_VIOLATION')
            ->assertJsonPath('message', 'Error de conexión: El destino del vuelo anterior no coincide con el origen del siguiente.')
            ->assertJsonMissingPath('data');
    }

    // =====================================================================
    // Pruebas Rammses
    // Módulo: Flujo Principal (Happy Path) y Seguridad 500
    // =====================================================================

    public function test_flujo_principal_completo_devuelve_200_y_calcula_todo_correctamente(): void
    {
        // Un JSON perfecto: 2 vuelos, conexión válida, pasajero Executive con 2 maletas (una con sobrepeso)
        $payload = [
            'passenger_class' => 'Executive',
            'segments' => [
                [
                    'origin' => 'MEX',
                    'destination' => 'GDL',
                    'departure_time' => now()->addDays(10)->setTime(8, 0)->format('Y-m-d H:i:s'),
                    'arrival_time' => now()->addDays(10)->setTime(10, 0)->format('Y-m-d H:i:s'),
                    'type' => 'National',
                ],
                [
                    'origin' => 'GDL',
                    'destination' => 'MTY',
                    'departure_time' => now()->addDays(10)->setTime(12, 0)->format('Y-m-d H:i:s'), // 2 horas de conexión
                    'arrival_time' => now()->addDays(10)->setTime(14, 0)->format('Y-m-d H:i:s'),
                    'type' => 'National',
                ],
            ],
            'baggage' => [
                ['weight_kg' => 20], // Maleta 1: Gratis (Executive)
                ['weight_kg' => 25], // Maleta 2: Gratis base, pero cobra 2kg excedentes (2 * 150 = 300)
            ],
        ];

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.is_valid', true)
            ->assertJsonPath('data.total_layovers', 1)
            ->assertJsonPath('data.additional_charges', 0) // 2 vuelos no cobran fatiga
            ->assertJsonPath('data.total_to_pay', 300); // 300 del exceso de equipaje
    }

    public function test_error_interno_inesperado_devuelve_500_sin_exponer_detalles(): void
    {
        // Forzamos un error interno pasando un arreglo asociativo en segments (rompe el for de conexiones)
        $payload = [
            'passenger_class' => 'Economy',
            'segments' => [
                'vuelo_1' => [ // En lugar de ser un índice 0, 1, etc.
                    'origin' => 'MEX',
                    'destination' => 'GDL',
                    'departure_time' => now()->addDays(10)->format('Y-m-d H:i:s'),
                    'arrival_time' => now()->addDays(10)->addHours(2)->format('Y-m-d H:i:s'),
                    'type' => 'National',
                ],
                'vuelo_2' => [
                    'origin' => 'GDL',
                    'destination' => 'MTY',
                    'departure_time' => now()->addDays(10)->addHours(3)->format('Y-m-d H:i:s'),
                    'arrival_time' => now()->addDays(10)->addHours(5)->format('Y-m-d H:i:s'),
                    'type' => 'National',
                ],
            ],
            'baggage' => [],
        ];

        $response = $this->postJson('/api/equipo-3/validar-vuelo', $payload);

        // Debe devolver 500, pero con un mensaje GENÉRICO, sin la palabra "Exception" ni rutas de archivos
        $response->assertStatus(500)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('error_type', 'SERVER_ERROR')
            ->assertJsonPath('message', 'Ocurrió un error inesperado al procesar la solicitud. Por favor, intente más tarde.')
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file')
            ->assertDontSee('Undefined'); // No debe filtrar el error real de PHP
    }
    // ===== MÓDULO 2: EQUIPAJE (calcularEquipaje) =====

    /**
     * Payload válido con UN solo vuelo nacional en el futuro.
     * Un solo vuelo = sin conexiones ni cargo de fatiga, así total_to_pay = costo de equipaje.
     */
    private function payloadEquipaje(array $maletas, string $clase = 'Economy'): array
    {
        $salida = now()->addDays(10)->setTime(8, 0, 0);
        $llegada = $salida->copy()->addHours(2);

        return [
            'passenger_class' => $clase,
            'segments' => [
                [
                    'origin' => 'MEX',
                    'destination' => 'CUN',
                    'departure_time' => $salida->format('Y-m-d H:i:s'),
                    'arrival_time' => $llegada->format('Y-m-d H:i:s'),
                    'type' => 'National',
                ],
            ],
            'baggage' => $maletas,
        ];
    }

    public function test_primera_maleta_de_23kg_es_gratis(): void
    {
        $response = $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadEquipaje([
            ['weight_kg' => 23],
        ]));

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.baggage_breakdown.0.reason', 'Incluida (Maleta gratis)');

        $this->assertEquals(0, $response->json('data.baggage_breakdown.0.cost'));
        $this->assertEquals(0, $response->json('data.additional_charges'));
        $this->assertEquals(0, $response->json('data.total_to_pay'));
    }

    public function test_maleta_de_24_5kg_cobra_excedente_exacto(): void
    {
        $response = $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadEquipaje([
            ['weight_kg' => 24.5],
        ]));

        $response->assertStatus(200);

        // ceil(24.5 - 23) = ceil(1.5) = 2 kg  ->  2 * 150 = 300 (no 225)
        $this->assertEquals(300, $response->json('data.baggage_breakdown.0.cost'));
        $this->assertEquals(300, $response->json('data.total_to_pay'));
        $this->assertStringContainsString(
            'Exceso de peso (2kg)',
            $response->json('data.baggage_breakdown.0.reason')
        );
    }

    public function test_segunda_maleta_en_economy_cobra_800(): void
    {
        $response = $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadEquipaje([
            ['weight_kg' => 20],
            ['weight_kg' => 20],
        ], 'Economy'));

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data.baggage_breakdown')
            ->assertJsonPath('data.baggage_breakdown.1.bag_index', 2)
            ->assertJsonPath('data.baggage_breakdown.1.reason', 'Cobro por maleta extra ($800)');

        $this->assertEquals(0, $response->json('data.baggage_breakdown.0.cost'));
        $this->assertEquals(800, $response->json('data.baggage_breakdown.1.cost'));
        $this->assertEquals(800, $response->json('data.total_to_pay'));
    }

    // Extra para la exposición: misma cantidad de maletas, otra clase
    public function test_executive_tiene_3_maletas_gratis(): void
    {
        $response = $this->postJson('/api/equipo-3/validar-vuelo', $this->payloadEquipaje([
            ['weight_kg' => 20],
            ['weight_kg' => 20],
            ['weight_kg' => 20],
        ], 'Executive'));

        $response->assertStatus(200);
        $this->assertEquals(0, $response->json('data.total_to_pay'));
    }
}
