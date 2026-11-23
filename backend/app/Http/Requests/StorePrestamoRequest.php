<?php

namespace App\Http\Requests;

use App\Models\Prestamo;
use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valida el formato de la solicitud. Las reglas de negocio (sanción, límite
 * de 3 libros, vencidos, disponibilidad) se validan en PrestamoService dentro
 * de la transacción, con las filas bloqueadas.
 */
class StorePrestamoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::PRESTAMOS_GESTIONAR);
    }

    public function rules(): array
    {
        return [
            'id_socio' => ['required', 'integer', Rule::exists('socios', 'id_socio')],
            'id_ejemplar' => ['required', 'integer', Rule::exists('ejemplares', 'id_ejemplar')],
            'tipo' => ['required', Rule::in([Prestamo::TIPO_NORMAL, Prestamo::TIPO_SALA])],
        ];
    }

    public function messages(): array
    {
        return [
            'id_socio.required' => 'El socio es obligatorio.',
            'id_socio.exists' => 'El socio seleccionado no existe.',
            'id_ejemplar.required' => 'El ejemplar es obligatorio.',
            'id_ejemplar.exists' => 'El ejemplar seleccionado no existe.',
            'tipo.required' => 'El tipo de préstamo es obligatorio.',
            'tipo.in' => 'El tipo de préstamo debe ser normal o en sala.',
        ];
    }
}
