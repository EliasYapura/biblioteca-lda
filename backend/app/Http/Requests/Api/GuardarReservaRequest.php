<?php

namespace App\Http\Requests\Api;

use App\Support\DiasHabiles;
use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/reservas — el mismo endpoint para el personal y el socio
 * (docs/api-contrato.md, 10.2). Los campos dependen de quién reserva:
 *
 * - El personal reserva para un socio: indica el socio y las fechas de inicio y fin,
 *   igual que en el mostrador.
 * - El socio reserva para sí mismo: sólo indica el ejemplar y el día de retiro. No puede
 *   mandar `id_socio` ni `fecha_fin`: la reserva es siempre suya y el fin lo calcula el
 *   servidor.
 */
class GuardarReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ejemplar = ['required', 'integer', Rule::exists('ejemplares', 'id_ejemplar')];

        if ($this->esDelPersonal()) {
            return [
                'id_socio' => ['required', 'integer', Rule::exists('socios', 'id_socio')],
                'id_ejemplar' => $ejemplar,
                'fecha_inicio' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'fecha_fin' => ['required', 'date_format:Y-m-d', 'after:fecha_inicio'],
            ];
        }

        return [
            'id_socio' => ['prohibited'],
            'id_ejemplar' => $ejemplar,
            'fecha_inicio' => ['required', 'date_format:Y-m-d', 'after:today'],
            'fecha_fin' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_socio.required' => 'El socio es obligatorio.',
            'id_socio.exists' => 'El socio seleccionado no existe.',
            'id_socio.prohibited' => 'La reserva es siempre del socio que la pide: no se indica el socio.',
            'id_ejemplar.required' => 'El ejemplar es obligatorio.',
            'id_ejemplar.exists' => 'El ejemplar seleccionado no existe.',
            'fecha_inicio.required' => 'La fecha de retiro es obligatoria.',
            'fecha_inicio.date_format' => 'La fecha de retiro no es válida.',
            'fecha_inicio.after_or_equal' => 'La fecha de retiro no puede ser anterior a hoy.',
            'fecha_inicio.after' => 'La fecha de retiro debe ser, como mínimo, mañana.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.date_format' => 'La fecha de fin no es válida.',
            'fecha_fin.after' => 'La fecha de fin debe ser posterior a la fecha de retiro.',
            'fecha_fin.prohibited' => 'La fecha de fin la calcula el servidor.',
        ];
    }

    /** Socio de la reserva: el indicado por el personal, o el propio. */
    public function idSocio(): int
    {
        return $this->esDelPersonal()
            ? (int) $this->validated('id_socio')
            : (int) $this->user()->id_socio;
    }

    public function inicio(): Carbon
    {
        return Carbon::parse($this->validated('fecha_inicio'));
    }

    /** Fin indicado por el personal, o 7 días hábiles desde el retiro para el socio. */
    public function fin(): Carbon
    {
        return $this->esDelPersonal()
            ? Carbon::parse($this->validated('fecha_fin'))
            : DiasHabiles::calcularFechaVencimiento($this->inicio())->startOfDay();
    }

    private function esDelPersonal(): bool
    {
        return $this->user()->tienePermiso(Permiso::RESERVAS_GESTIONAR);
    }
}
