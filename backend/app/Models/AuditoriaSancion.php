<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaSancion extends Model
{
    public const ACCION_APLICADA = 'aplicada';

    public const ACCION_LEVANTADA = 'levantada';

    protected $table = 'auditoria_sanciones';

    protected $primaryKey = 'id_auditoria_sancion';

    public $timestamps = false;

    protected $fillable = [
        'id_socio',
        'id_usuario',
        'accion',
        'motivo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class, 'id_socio', 'id_socio');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
