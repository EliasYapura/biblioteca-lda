<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Parámetros editables por la administración.
 *
 * Se accede siempre por las constantes y los ayudantes de esta clase, nunca por la
 * cadena de la clave suelta, para que el conjunto de parámetros válidos esté en un solo
 * lugar.
 */
class Configuracion extends Model
{
    /**
     * Días que dura la suspensión cuando el socio acumula el tope de sanciones.
     */
    public const SUSPENSION_DIAS = 'suspension_dias';

    /**
     * Días desde el alta durante los que un libro se considera novedad en el catálogo.
     */
    public const NOVEDAD_DIAS = 'novedad_dias';

    /**
     * Valores por omisión, usados cuando el parámetro todavía no está en la base.
     */
    public const PREDETERMINADOS = [
        self::SUSPENSION_DIAS => [
            'valor' => '30',
            'descripcion' => 'Días que dura la suspensión al acumular '
                .Socio::SANCIONES_PARA_SUSPENDER.' sanciones.',
        ],
        self::NOVEDAD_DIAS => [
            'valor' => '30',
            'descripcion' => 'Días desde su alta durante los que un libro figura como novedad.',
        ],
    ];

    public const NOVEDAD_DIAS_MINIMO = 1;

    public const NOVEDAD_DIAS_MAXIMO = 365;

    /**
     * Límites admitidos para la duración de la suspensión.
     *
     * Existen para que la validación del formulario y la defensa de la regla digan lo
     * mismo: una suspensión de cero días no suspende, y una de años sería una baja
     * encubierta, que es justamente lo que la corrección quiso evitar.
     */
    public const SUSPENSION_DIAS_MINIMO = 1;

    public const SUSPENSION_DIAS_MAXIMO = 365;

    protected $table = 'configuraciones';

    protected $primaryKey = 'id_configuracion';

    public $timestamps = false;

    protected $fillable = ['clave', 'valor', 'descripcion', 'id_usuario'];

    protected function casts(): array
    {
        return ['fecha_actualizacion' => 'datetime'];
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    /**
     * Duración de la suspensión, en días.
     */
    public static function diasDeSuspension(): int
    {
        $valor = static::valor(self::SUSPENSION_DIAS);

        return max(self::SUSPENSION_DIAS_MINIMO, (int) $valor);
    }

    /**
     * Criterio de novedad del catálogo, en días.
     */
    public static function diasDeNovedad(): int
    {
        return max(self::NOVEDAD_DIAS_MINIMO, (int) static::valor(self::NOVEDAD_DIAS));
    }

    public static function valor(string $clave): string
    {
        $registro = static::query()->where('clave', $clave)->first();

        return $registro->valor ?? self::PREDETERMINADOS[$clave]['valor'];
    }

    /**
     * Guarda el parámetro dejando registrado quién lo cambió.
     */
    public static function guardar(string $clave, string $valor, int $idUsuario): void
    {
        static::query()->updateOrCreate(
            ['clave' => $clave],
            [
                'valor' => $valor,
                'descripcion' => self::PREDETERMINADOS[$clave]['descripcion'],
                'id_usuario' => $idUsuario,
                'fecha_actualizacion' => now(),
            ],
        );
    }
}
