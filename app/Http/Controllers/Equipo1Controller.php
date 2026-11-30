<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use JsonException;
use stdClass;
use Throwable;

/**
 * @phpstan-type RiskInput array{asset_type: string, criticality: int, probability: int, impact: int, internet_exposed: bool, mfa_enabled: bool, encryption_enabled: bool, patches_updated: bool, backups_enabled: bool, monitoring_enabled: bool}
 */
class Equipo1Controller extends Controller
{
    private const MAX_BODY_BYTES = 4096;

    private const CONTROL_WEIGHTS = [
        'mfa_enabled' => 15,
        'encryption_enabled' => 15,
        'patches_updated' => 20,
        'backups_enabled' => 10,
        'monitoring_enabled' => 10,
    ];

    public function evaluate(Request $request): JsonResponse
    {
        $contentType = strtolower(trim(explode(';', $request->headers->get('Content-Type') ?? '')[0]));

        if ($contentType !== 'application/json') {
            return $this->errorResponse('Se requiere application/json.', 415);
        }

        $body = $request->getContent();

        if (strlen($body) > self::MAX_BODY_BYTES) {
            return $this->errorResponse('La solicitud supera el tamaño permitido.', 413);
        }

        try {
            $decoded = json_decode($body, false, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->errorResponse('JSON inválido.', 400);
        }

        if (! $decoded instanceof stdClass) {
            return $this->errorResponse('Se requiere un objeto JSON.', 422);
        }

        if ($request->query->all() !== []) {
            return $this->errorResponse('No se permiten parámetros en la URL.', 422);
        }

        $data = get_object_vars($decoded);
        $errors = $this->validateInput($data);

        if ($errors !== []) {
            return $this->errorResponse('Datos de entrada inválidos.', 422, $errors);
        }

        try {
            /** @var RiskInput $validated */
            $validated = $data;

            return response()->json($this->assess($validated));
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorResponse('Error interno al evaluar el riesgo.', 500);
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<string, list<string>>
     */
    public function validateInput(array $data): array
    {
        $numericFields = ['criticality', 'probability', 'impact'];
        $booleanFields = ['internet_exposed', ...array_keys(self::CONTROL_WEIGHTS)];
        $allowedFields = ['asset_type', ...$numericFields, ...$booleanFields];
        $errors = [];

        if (array_diff(array_keys($data), $allowedFields) !== []) {
            $errors['unknown_fields'][] = 'Existen campos no permitidos.';
        }

        $asset = $data['asset_type'] ?? null;

        if (! is_string($asset) || ! in_array($asset, ['server', 'web_app', 'database', 'network'], true)) {
            $errors['asset_type'][] = 'Tipo de activo inválido.';
        }

        foreach ($numericFields as $field) {
            $value = $data[$field] ?? null;

            if (! is_int($value) || $value < 1 || $value > 5) {
                $errors[$field][] = 'Debe ser un entero entre 1 y 5.';
            }
        }

        foreach ($booleanFields as $field) {
            if (! is_bool($data[$field] ?? null)) {
                $errors[$field][] = 'Debe ser true o false.';
            }
        }

        return $errors;
    }

    public function calculateInitialRisk(int $criticality, int $probability, int $impact): int
    {
        return $criticality * $probability * $impact;
    }

    public function calculateExposure(int $initialRisk, bool $exposed): int
    {
        // El resultado se representa en décimas para evitar errores de redondeo.
        return $initialRisk * ($exposed ? 12 : 10);
    }

    /** @param RiskInput $data */
    public function calculateReduction(array $data): int
    {
        $reduction = 0;

        foreach (self::CONTROL_WEIGHTS as $control => $weight) {
            if ($data[$control]) {
                $reduction += $weight;
            }
        }

        return $reduction;
    }

    public function calculateResidualRisk(int $adjustedTenths, int $reduction): int
    {
        return intdiv($adjustedTenths * (100 - $reduction) + 999, 1000);
    }

    public function classifyRisk(int $score, int $minimumLevel = 0): string
    {
        $level = match (true) {
            $score >= 61 => 3,
            $score >= 36 => 2,
            $score >= 16 => 1,
            default => 0,
        };

        return match (max($level, $minimumLevel)) {
            0 => 'BAJO',
            1 => 'MODERADO',
            2 => 'ALTO',
            default => 'CRITICO',
        };
    }

    /**
     * @param  RiskInput  $data
     * @return array{minimum_level: int, findings: list<string>, observations: list<string>}
     */
    public function detectCriticalConditions(array $data): array
    {
        $minimumLevel = 0;
        $findings = [];
        $observations = [];

        if ($data['internet_exposed'] && ! $data['patches_updated']) {
            $minimumLevel = max($minimumLevel, 2);
            $findings[] = 'Sistema expuesto a Internet sin parches actualizados.';
        }

        if ($data['criticality'] === 5 && ! $data['backups_enabled']) {
            $minimumLevel = max($minimumLevel, 2);
            $findings[] = 'Activo de máxima criticidad sin respaldos.';
        }

        if ($data['asset_type'] === 'database' && $data['criticality'] >= 4 && ! $data['encryption_enabled']) {
            $minimumLevel = max($minimumLevel, 2);
            $findings[] = 'Base de datos crítica sin cifrado.';
        }

        if ($data['asset_type'] === 'web_app' && $data['internet_exposed'] && ! $data['mfa_enabled'] && ! $data['patches_updated']) {
            $minimumLevel = max($minimumLevel, 3);
            $findings[] = 'Aplicación web expuesta sin MFA y sin parches.';
        }

        if ($data['asset_type'] === 'network' && $data['criticality'] >= 4 && $data['internet_exposed'] && ! $data['monitoring_enabled']) {
            $minimumLevel = max($minimumLevel, 1);
            $findings[] = 'Red crítica expuesta sin monitoreo.';
        }

        if ($data['internet_exposed'] && ! $data['monitoring_enabled']) {
            $observations[] = 'El sistema está expuesto a Internet sin monitoreo.';
        }

        return [
            'minimum_level' => $minimumLevel,
            'findings' => $findings,
            'observations' => $observations,
        ];
    }

    /**
     * @param  RiskInput  $data
     * @return array{missing_controls: list<string>, recommendations: list<string>}
     */
    public function generateRecommendations(array $data): array
    {
        $messages = [
            'mfa_enabled' => 'Implementar autenticación multifactor.',
            'encryption_enabled' => 'Implementar cifrado de información.',
            'patches_updated' => 'Actualizar los parches de seguridad.',
            'backups_enabled' => 'Realizar respaldos periódicos.',
            'monitoring_enabled' => 'Implementar monitoreo de seguridad.',
        ];
        $missing = [];
        $recommendations = [];

        foreach ($messages as $control => $message) {
            if (! $data[$control]) {
                $missing[] = $control;
                $recommendations[] = $message;
            }
        }

        if ($missing === []) {
            $recommendations[] = 'Mantener y revisar periódicamente los controles.';
        }

        return [
            'missing_controls' => $missing,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * @param  RiskInput  $data
     * @return array{current_risk: int, projected_risk: int, risk_difference: int, projected_level: string}
     */
    public function simulateMitigation(array $data, int $currentRisk): array
    {
        foreach (array_keys(self::CONTROL_WEIGHTS) as $control) {
            $data[$control] = true;
        }

        $initial = $this->calculateInitialRisk($data['criticality'], $data['probability'], $data['impact']);
        $adjusted = $this->calculateExposure($initial, $data['internet_exposed']);
        $projected = $this->calculateResidualRisk($adjusted, $this->calculateReduction($data));
        $conditions = $this->detectCriticalConditions($data);

        return [
            'current_risk' => $currentRisk,
            'projected_risk' => $projected,
            'risk_difference' => $currentRisk - $projected,
            'projected_level' => $this->classifyRisk($projected, $conditions['minimum_level']),
        ];
    }

    /**
     * @param  RiskInput  $data
     * @return array<string, mixed>
     */
    public function assess(array $data): array
    {
        $initial = $this->calculateInitialRisk($data['criticality'], $data['probability'], $data['impact']);
        $adjusted = $this->calculateExposure($initial, $data['internet_exposed']);
        $reduction = $this->calculateReduction($data);
        $residual = $this->calculateResidualRisk($adjusted, $reduction);
        $conditions = $this->detectCriticalConditions($data);
        $level = $this->classifyRisk($residual, $conditions['minimum_level']);

        return [
            'success' => true,
            'asset_type' => $data['asset_type'],
            'initial_risk' => $initial,
            'adjusted_risk' => $adjusted / 10,
            'risk_reduction_percentage' => $reduction,
            'residual_risk' => $residual,
            'risk_level' => $level,
            'security_status' => match ($level) {
                'BAJO' => 'ACEPTABLE',
                'MODERADO' => 'REQUIERE_MEJORAS',
                default => 'INSEGURO',
            },
            'critical_findings' => $conditions['findings'],
            'observations' => $conditions['observations'],
            ...$this->generateRecommendations($data),
            'mitigation_simulation' => $this->simulateMitigation($data, $residual),
        ];
    }

    /** @param array<string, list<string>> $errors */
    private function errorResponse(string $message, int $status, array $errors = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
