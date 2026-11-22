<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Support\Permiso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Qué permisos tiene cada rol (docs/api-contrato.md, sección 3) y cuándo se pierden.
 */
class PermisosTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_rol_tiene_los_permisos_del_contrato(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $operador = Usuario::factory()->operador()->create();
        $socio = Usuario::factory()->socio()->create();

        $esperado = [
            // permiso                         admin  operador socio
            Permiso::CIRCULACION_CONSULTAR => [true,  true,    true],
            Permiso::CUENTA_PROPIA => [false, false,   true],
            Permiso::PANEL_CONSULTAR => [true,  true,    false],
            Permiso::SOCIOS_GESTIONAR => [true,  true,    false],
            Permiso::LIBROS_GESTIONAR => [true,  true,    false],
            Permiso::PRESTAMOS_GESTIONAR => [true,  true,    false],
            Permiso::RESERVAS_GESTIONAR => [true,  true,    false],
            Permiso::SOLICITUDES_RESOLVER => [true,  true,    false],
            Permiso::USUARIOS_GESTIONAR => [true,  false,   false],
            Permiso::CONFIGURACION_GESTIONAR => [true,  false,   false],
        ];

        $this->assertEqualsCanonicalizing(array_keys($esperado), Permiso::todos());

        foreach ($esperado as $permiso => [$deAdmin, $deOperador, $deSocio]) {
            $this->assertSame($deAdmin, Gate::forUser($admin)->allows($permiso), "Administrador: {$permiso}");
            $this->assertSame($deOperador, Gate::forUser($operador)->allows($permiso), "Operador: {$permiso}");
            $this->assertSame($deSocio, Gate::forUser($socio)->allows($permiso), "Socio: {$permiso}");
        }
    }

    public function test_una_cuenta_inactiva_no_tiene_permisos(): void
    {
        $admin = Usuario::factory()->administrador()->create(['activo' => false]);

        $this->assertSame([], $admin->permisos());
        $this->assertTrue(Gate::forUser($admin)->denies(Permiso::SOCIOS_GESTIONAR));
    }

    public function test_un_socio_con_la_ficha_dada_de_baja_no_tiene_permisos(): void
    {
        $socio = Usuario::factory()->socio()->create();
        $socio->socio->forceFill(['activo' => false])->save();

        $this->assertSame([], $socio->fresh()->permisos());
    }

    public function test_un_socio_sin_ficha_vinculada_no_tiene_permisos(): void
    {
        $socio = Usuario::factory()->create(['rol' => Usuario::ROL_SOCIO, 'id_socio' => null]);

        $this->assertSame([], $socio->permisos());
    }
}
