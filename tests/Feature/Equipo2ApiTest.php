<?php

namespace Tests\Feature;

use Tests\TestCase;

class Equipo2ApiTest extends TestCase
{
    private const URL = '/api/equipo-2/evaluar-espacio';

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


    // ======================================================
    // PRUEBAS DE EDSON MARTÍNEZ
    // Matrícula: 23150331
    // ======================================================

    // Comprueba que un espacio adecuado devuelva ADECUADO.
    public function test_espacio_adecuado_devuelve_resultado_correcto(): void
    {
        $respuesta = $this->postJson(self::URL, [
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

    // Comprueba que una capacidad insuficiente devuelva NO_ADECUADO.
    public function test_capacidad_insuficiente_devuelve_no_adecuado(): void
    {
        $respuesta = $this->postJson(self::URL, [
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

    // Comprueba que los datos vacíos sean rechazados con HTTP 422.
    public function test_datos_invalidos_devuelven_error(): void
    {
        $respuesta = $this->postJson(self::URL, []);

        $respuesta->assertStatus(422);
    }

    // Comprueba que falte el proyector cuando es obligatorio.
    public function test_proyector_faltante_devuelve_no_adecuado(): void
    {
        $this->postJson(self::URL, $this->datos([
            'requiere_proyector' => true,
            'espacio' => ['tiene_proyector' => false],
        ]))
            ->assertOk()
            ->assertJsonPath('dictamen', 'NO_ADECUADO');
    }

    // Comprueba que falte la accesibilidad cuando es obligatoria.
    public function test_accesibilidad_faltante_devuelve_no_adecuado(): void
    {
        $this->postJson(self::URL, $this->datos([
            'requiere_accesibilidad' => true,
            'espacio' => ['es_accesible' => false],
        ]))
            ->assertOk()
            ->assertJsonPath('dictamen', 'NO_ADECUADO');
    }

    // Comprueba que un tipo de espacio inexistente sea rechazado.
    public function test_tipo_de_espacio_inexistente_es_rechazado(): void
    {
        $this->postJson(self::URL, $this->datos([
            'tipo_espacio' => 'gimnasio',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tipo_espacio']);
    }

    // Comprueba que un valor que no sea booleano sea rechazado.
    public function test_valor_no_booleano_es_rechazado(): void
    {
        $this->postJson(self::URL, $this->datos([
            'requiere_proyector' => 'tal vez',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['requiere_proyector']);
    }

    // Comprueba que no se permitan campos adicionales.
    public function test_campo_adicional_no_permitido_es_rechazado(): void
    {
        $datos = $this->datos();
        $datos['campo_extra'] = 'informacion no permitida';

        $this->postJson(self::URL, $datos)
            ->assertStatus(422);
    }


    // ======================================================
    // PRUEBAS DEL COMPAÑERO
    // Matrícula: 23150337
    // ======================================================

    // Comprueba que el mínimo de una persona sea aceptado.
    public function test_el_minimo_de_una_persona_es_aceptado(): void
    {
        $this->postJson(self::URL, $this->datos([
            'personas' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('dictamen', 'ADECUADO');
    }

    // Comprueba que el máximo de 500 personas sea aceptado
    // cuando se utiliza un auditorio con capacidad suficiente.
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

    // Comprueba que cero personas sea rechazado.
    public function test_personas_en_cero_es_rechazado_con_422(): void
    {
        $this->postJson(self::URL, $this->datos([
            'personas' => 0,
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['personas']);
    }

    // Comprueba que más de 500 personas sea rechazado.
    public function test_personas_en_501_es_rechazado_con_422(): void
    {
        $this->postJson(self::URL, $this->datos([
            'personas' => 501,
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['personas']);
    }

    // Comprueba que una capacidad de cero sea rechazada.
    public function test_capacidad_en_cero_es_rechazada_con_422(): void
    {
        $this->postJson(self::URL, $this->datos([
            'espacio' => ['capacidad' => 0],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['espacio.capacidad']);
    }

    // Comprueba que una capacidad superior a 10000 sea rechazada.
    public function test_capacidad_en_10001_es_rechazada_con_422(): void
    {
        $this->postJson(self::URL, $this->datos([
            'espacio' => ['capacidad' => 10001],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['espacio.capacidad']);
    }

    // Comprueba que no se permitan cantidades negativas
    // de computadoras disponibles.
    public function test_computadoras_negativas_son_rechazadas_con_422(): void
    {
        $this->postJson(self::URL, $this->datos([
            'espacio' => ['computadoras_disponibles' => -1],
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['espacio.computadoras_disponibles']);
    }

    // ======================================================
    // PRUEBAS DE LEONHARD CHAVARRIA
    // Matrícula: 23150350
    // Pruebas realizadas (formato y método de la solicitud):
    //  1. Datos enviados como formulario -> 415
    //  2. Solicitud mayor a 2048 bytes -> 413
    //  3. JSON mal formado -> 422
    //  4. Método GET no permitido -> 405
    //  5. Personas enviado como texto ("25") -> 422
    // ======================================================

    // Comprueba que la API solo acepte JSON: los mismos datos válidos
    // enviados como formulario se rechazan con 415 sin evaluarse.
    public function test_datos_enviados_como_formulario_son_rechazados_con_415(): void
    {
        $this->post(self::URL, $this->datos(), ['Accept' => 'application/json'])
            ->assertStatus(415)
            ->assertExactJson(['message' => 'El formato no es JSON.']);
    }

    // Comprueba que se rechace una solicitud de más de 2048 bytes con 413,
    // antes de validarla, para no procesar cargas desproporcionadas.
    public function test_solicitud_mayor_a_2048_bytes_es_rechazada_con_413(): void
    {
        $datos = $this->datos(['relleno' => str_repeat('a', 3000)]);

        $this->postJson(self::URL, $datos)
            ->assertStatus(413)
            ->assertExactJson(['message' => 'El tamaño excede el permitido.']);
    }

    // Comprueba que un JSON mal formado (sin cerrar) se rechace con 422
    // y un mensaje genérico, sin exponer el error interno del parser.
    public function test_json_mal_formado_es_rechazado_con_422(): void
    {
        $this->call('POST', self::URL, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], '{"tipo_espacio": "sala", "personas": 30,')
            ->assertStatus(422)
            ->assertExactJson(['message' => 'El cuerpo de la solicitud no es un JSON válido.']);
    }

    // Comprueba que el endpoint solo acepte POST: una solicitud GET
    // recibe 405 con un mensaje genérico, sin rutas ni trazas.
    public function test_metodo_get_no_esta_permitido_y_devuelve_405(): void
    {
        $this->getJson(self::URL)
            ->assertStatus(405)
            ->assertExactJson(['message' => 'Método no permitido.']);
    }

    // Comprueba que un número enviado como texto ("25") se rechace:
    // la regla integer de Laravel lo aceptaría, pero el controlador
    // exige un entero real del JSON.
    public function test_personas_enviado_como_texto_es_rechazado_con_422(): void
    {
        $this->postJson(self::URL, $this->datos(['personas' => '25']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['personas' => 'personas debe ser un número entero.'])
            ->assertJsonMissingPath('dictamen');
    }
}