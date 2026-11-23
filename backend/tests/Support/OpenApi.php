<?php

namespace Tests\Support;

use RuntimeException;
use Symfony\Component\Yaml\Yaml;

/**
 * Lee la documentación OpenAPI (docs/openapi.yaml) y verifica respuestas contra sus esquemas.
 *
 * Es un validador mínimo, a propósito estricto: además de los tipos y los campos
 * obligatorios, un campo que la respuesta trae y el esquema no declara es un error. Así la
 * documentación no puede quedarse atrás de lo que la API devuelve de verdad.
 *
 * Cubre lo que usa el documento: type (también con null), required, properties,
 * additionalProperties, items, enum, const, allOf, oneOf, minItems/maxItems y los formatos
 * date y date-time.
 */
class OpenApi
{
    /** @var array<string, mixed> */
    public readonly array $documento;

    public function __construct(?string $ruta = null)
    {
        $ruta ??= base_path('../docs/openapi.yaml');

        if (! is_file($ruta)) {
            throw new RuntimeException("No se encontró la documentación OpenAPI en {$ruta}.");
        }

        $this->documento = Yaml::parseFile($ruta);
    }

    /**
     * Operaciones documentadas: "MÉTODO /ruta" => operación.
     *
     * @return array<string, array<string, mixed>>
     */
    public function operaciones(): array
    {
        $operaciones = [];

        foreach ($this->documento['paths'] as $ruta => $metodos) {
            foreach ($metodos as $metodo => $operacion) {
                $operaciones[strtoupper($metodo).' '.$ruta] = $operacion;
            }
        }

        return $operaciones;
    }

    /**
     * Resuelve una referencia interna ("#/components/schemas/Socio").
     *
     * @return array<string, mixed>
     */
    public function resolver(string $referencia): array
    {
        if (! str_starts_with($referencia, '#/')) {
            throw new RuntimeException("Referencia externa no admitida: {$referencia}");
        }

        $nodo = $this->documento;
        foreach (explode('/', substr($referencia, 2)) as $parte) {
            if (! is_array($nodo) || ! array_key_exists($parte, $nodo)) {
                throw new RuntimeException("La referencia {$referencia} no existe.");
            }
            $nodo = $nodo[$parte];
        }

        return $nodo;
    }

    /**
     * Todas las referencias del documento, para verificar que existan.
     *
     * @return list<string>
     */
    public function referencias(): array
    {
        $referencias = [];
        $documento = $this->documento;
        array_walk_recursive($documento, function ($valor, $clave) use (&$referencias) {
            if ($clave === '$ref') {
                $referencias[] = $valor;
            }
        });

        return array_values(array_unique($referencias));
    }

    /**
     * Esquema JSON documentado para una respuesta, o null si esa respuesta no tiene cuerpo.
     *
     * @return array<string, mixed>|null
     */
    public function esquemaDeRespuesta(string $operacion, int $estado): ?array
    {
        $documentada = $this->operaciones()[$operacion] ?? throw new RuntimeException("{$operacion} no está documentada.");
        $respuesta = $documentada['responses'][(string) $estado]
            ?? throw new RuntimeException("{$operacion} no documenta la respuesta {$estado}.");

        $respuesta = $this->sinReferencia($respuesta);

        return isset($respuesta['content']['application/json']['schema'])
            ? $respuesta['content']['application/json']['schema']
            : null;
    }

    /**
     * Errores de $valor frente a $esquema; una lista vacía significa que cumple.
     *
     * @param  array<string, mixed>  $esquema
     * @return list<string>
     */
    public function validar(mixed $valor, array $esquema, string $donde = '$'): array
    {
        $esquema = $this->aplanar($esquema);

        if (isset($esquema['oneOf'])) {
            foreach ($esquema['oneOf'] as $alternativa) {
                if ($this->validar($valor, $alternativa, $donde) === []) {
                    return [];
                }
            }

            return ["{$donde}: no cumple ninguna de las alternativas de oneOf"];
        }

        if (array_key_exists('const', $esquema) && $valor !== $esquema['const']) {
            return ["{$donde}: se esperaba ".json_encode($esquema['const'])];
        }

        if (isset($esquema['type']) && ! $this->esDelTipo($valor, (array) $esquema['type'])) {
            return ["{$donde}: se esperaba ".implode('|', (array) $esquema['type']).', llegó '.json_encode($valor)];
        }

        if ($valor === null) {
            return [];
        }

        if (isset($esquema['enum']) && ! in_array($valor, $esquema['enum'], true)) {
            return ["{$donde}: ".json_encode($valor).' no está entre '.json_encode($esquema['enum'])];
        }

        $errores = [];

        if (is_string($valor) && isset($esquema['format'])) {
            $patron = match ($esquema['format']) {
                'date' => '/^\d{4}-\d{2}-\d{2}$/',
                'date-time' => '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}([+-]\d{2}:\d{2}|Z)$/',
                default => null,
            };
            if ($patron !== null && ! preg_match($patron, $valor)) {
                $errores[] = "{$donde}: \"{$valor}\" no tiene el formato {$esquema['format']}";
            }
        }

        if (is_array($valor) && array_is_list($valor) && $this->admite($esquema, 'array')) {
            if (isset($esquema['minItems']) && count($valor) < $esquema['minItems']) {
                $errores[] = "{$donde}: menos de {$esquema['minItems']} elementos";
            }
            if (isset($esquema['maxItems']) && count($valor) > $esquema['maxItems']) {
                $errores[] = "{$donde}: más de {$esquema['maxItems']} elementos";
            }
            foreach ($valor as $i => $elemento) {
                if (isset($esquema['items'])) {
                    array_push($errores, ...$this->validar($elemento, $esquema['items'], "{$donde}[{$i}]"));
                }
            }

            return $errores;
        }

        if (is_array($valor) && $this->admite($esquema, 'object')) {
            foreach ($esquema['required'] ?? [] as $campo) {
                if (! array_key_exists($campo, $valor)) {
                    $errores[] = "{$donde}.{$campo}: falta (es obligatorio en el documento)";
                }
            }

            $propiedades = $esquema['properties'] ?? [];
            foreach ($valor as $campo => $contenido) {
                if (isset($propiedades[$campo])) {
                    array_push($errores, ...$this->validar($contenido, $propiedades[$campo], "{$donde}.{$campo}"));
                } elseif (is_array($esquema['additionalProperties'] ?? null)) {
                    array_push($errores, ...$this->validar($contenido, $esquema['additionalProperties'], "{$donde}.{$campo}"));
                } elseif ($propiedades !== [] && ($esquema['additionalProperties'] ?? false) !== true) {
                    $errores[] = "{$donde}.{$campo}: la API lo devuelve y el documento no lo declara";
                }
            }
        }

        return $errores;
    }

    /**
     * Resuelve las referencias y combina allOf en un único esquema de objeto, para que un
     * campo declarado en cualquiera de las partes cuente como declarado.
     *
     * @param  array<string, mixed>  $esquema
     * @return array<string, mixed>
     */
    private function aplanar(array $esquema): array
    {
        $esquema = $this->sinReferencia($esquema);

        if (! isset($esquema['allOf'])) {
            return $esquema;
        }

        $combinado = array_diff_key($esquema, ['allOf' => true]);
        foreach ($esquema['allOf'] as $parte) {
            $parte = $this->aplanar($parte);
            $combinado['type'] ??= $parte['type'] ?? null;
            $combinado['properties'] = [...$combinado['properties'] ?? [], ...$parte['properties'] ?? []];
            $combinado['required'] = [...$combinado['required'] ?? [], ...$parte['required'] ?? []];
        }

        return array_filter($combinado, fn ($valor) => $valor !== null);
    }

    /**
     * @param  array<string, mixed>  $nodo
     * @return array<string, mixed>
     */
    private function sinReferencia(array $nodo): array
    {
        while (isset($nodo['$ref'])) {
            $nodo = $this->resolver($nodo['$ref']);
        }

        return $nodo;
    }

    /**
     * @param  array<string, mixed>  $esquema
     */
    private function admite(array $esquema, string $tipo): bool
    {
        return ! isset($esquema['type']) || in_array($tipo, (array) $esquema['type'], true);
    }

    /**
     * @param  list<string>  $tipos
     */
    private function esDelTipo(mixed $valor, array $tipos): bool
    {
        foreach ($tipos as $tipo) {
            $cumple = match ($tipo) {
                'null' => $valor === null,
                'boolean' => is_bool($valor),
                'integer' => is_int($valor),
                'number' => is_int($valor) || is_float($valor),
                'string' => is_string($valor),
                // Un objeto vacío llega desde JSON como array vacío.
                'array' => is_array($valor) && array_is_list($valor),
                'object' => is_array($valor) && ($valor === [] || ! array_is_list($valor)),
                default => false,
            };
            if ($cumple) {
                return true;
            }
        }

        return false;
    }
}
