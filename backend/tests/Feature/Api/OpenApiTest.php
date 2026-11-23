<?php

namespace Tests\Feature\Api;

use App\Models\Ejemplar;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\SolicitudRenovacion;
use App\Models\Usuario;
use App\Services\SolicitudRenovacionService;
use App\Support\Permiso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\Support\OpenApi;
use Tests\TestCase;

/**
 * La documentación OpenAPI (docs/openapi.yaml) frente a la API real.
 *
 * Verifica que no se desincronicen: cada ruta está documentada y nada documentado falta,
 * cada operación declara su autenticación, su permiso y sus errores, y las respuestas reales
 * de un escenario completo cumplen los esquemas documentados, sin campos de más ni de menos.
 */
class OpenApiTest extends TestCase
{
    use RefreshDatabase;

    private OpenApi $openApi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openApi = new OpenApi;
    }

    public function test_cada_ruta_de_la_api_esta_documentada_y_nada_documentado_falta(): void
    {
        $rutas = array_keys($this->rutasDeLaApi());
        $documentadas = array_keys($this->openApi->operaciones());
        sort($rutas);
        sort($documentadas);

        $this->assertSame([], array_values(array_diff($rutas, $documentadas)), 'Rutas sin documentar');
        $this->assertSame([], array_values(array_diff($documentadas, $rutas)), 'Operaciones documentadas que no existen');
    }

    public function test_cada_operacion_declara_su_autenticacion_su_permiso_y_sus_errores(): void
    {
        $operaciones = $this->openApi->operaciones();
        $permisos = Permiso::todos();

        foreach ($this->rutasDeLaApi() as $clave => $ruta) {
            $operacion = $operaciones[$clave];
            $middleware = $ruta->gatherMiddleware();
            $protegida = in_array('auth:sanctum', $middleware, true);
            $declarado = (array) ($operacion['x-permiso'] ?? []);

            $this->assertNotEmpty($operacion['summary'] ?? null, "{$clave}: falta el resumen");
            $this->assertNotEmpty($operacion['tags'] ?? null, "{$clave}: falta el grupo");
            $this->assertNotSame([], $declarado, "{$clave}: falta x-permiso");
            $this->assertStringContainsString('**Permiso:**', $operacion['description'] ?? '', "{$clave}: la descripción no indica el permiso");

            if (! $protegida) {
                // Público: sin token, y lo dice.
                $this->assertSame([], $operacion['security'] ?? null, "{$clave}: es pública y no lo declara");
                $this->assertSame(['publico'], $declarado, $clave);

                continue;
            }

            // Protegida: usa el token global y documenta el 401.
            $this->assertArrayNotHasKey('security', $operacion, "{$clave}: es protegida y anula el token");
            $this->assertArrayHasKey('401', $operacion['responses'], "{$clave}: falta el 401");

            foreach ($declarado as $permiso) {
                $this->assertContains($permiso, [...$permisos, 'autenticado'], "{$clave}: permiso desconocido {$permiso}");
            }

            // Si la ruta pide un permiso por middleware, es ese el documentado, y documenta el 403.
            foreach ($middleware as $regla) {
                if (str_starts_with($regla, 'can:') && in_array(substr($regla, 4), $permisos, true)) {
                    $this->assertContains(substr($regla, 4), $declarado, "{$clave}: documenta otro permiso que el de la ruta");
                }
            }
            if ($declarado !== ['autenticado']) {
                $this->assertArrayHasKey('403', $operacion['responses'], "{$clave}: falta el 403");
            }

            // Un recurso con identificador puede no existir.
            if (str_contains($clave, '{') && ! str_starts_with($clave, 'GET /catalogo/circulacion')) {
                $this->assertArrayHasKey('404', $operacion['responses'], "{$clave}: falta el 404");
            }
        }
    }

    public function test_la_documentacion_se_navega_desde_el_servidor(): void
    {
        $this->get(route('documentacion-api'))
            ->assertOk()
            ->assertSee('data-especificacion="'.route('documentacion-api.especificacion').'"', false);

        $documento = $this->get(route('documentacion-api.especificacion'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/yaml; charset=UTF-8');

        // Es el mismo archivo de docs/, no una copia.
        $this->assertSame(file_get_contents(base_path('../docs/openapi.yaml')), $documento->getContent());
    }

    public function test_las_referencias_del_documento_existen(): void
    {
        foreach ($this->openApi->referencias() as $referencia) {
            $this->assertNotEmpty($this->openApi->resolver($referencia), $referencia);
        }
    }

    public function test_las_respuestas_del_personal_cumplen_el_documento(): void
    {
        ['socio' => $usuarioSocio, 'prestamo' => $prestamo, 'reserva' => $reserva, 'solicitud' => $solicitud] = $this->escenario();
        $administrador = Usuario::factory()->administrador()->create();
        $socio = $usuarioSocio->socio;
        $libro = $prestamo->ejemplar->libro;

        // Públicos.
        $this->cumple($this->getJson('/api/v1/catalogo/libros'), 'GET /catalogo/libros');
        $this->cumple($this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}"), 'GET /catalogo/libros/{libro}');
        $this->cumple($this->getJson('/api/v1/catalogo/disciplinas'), 'GET /catalogo/disciplinas');
        $this->cumple($this->getJson('/api/v1/catalogo/editoriales'), 'GET /catalogo/editoriales');

        $this->como($administrador);
        $this->cumple($this->getJson('/api/v1/sesiones/actual'), 'GET /sesiones/actual');
        $this->cumple($this->getJson('/api/v1/panel'), 'GET /panel');
        $this->cumple($this->getJson("/api/v1/catalogo/libros/{$libro->id_libro}/circulacion"), 'GET /catalogo/libros/{libro}/circulacion');
        $this->cumple($this->getJson("/api/v1/catalogo/circulacion?libros={$libro->id_libro}"), 'GET /catalogo/circulacion');
        $this->cumple($this->getJson('/api/v1/libros'), 'GET /libros');
        $this->cumple($this->getJson("/api/v1/libros/{$libro->id_libro}"), 'GET /libros/{libro}');
        $this->cumple($this->getJson("/api/v1/libros/{$libro->id_libro}/ejemplares"), 'GET /libros/{libro}/ejemplares');
        $this->cumple($this->getJson('/api/v1/socios'), 'GET /socios');
        $this->cumple($this->getJson("/api/v1/socios/{$socio->id_socio}"), 'GET /socios/{socio}');
        $this->cumple($this->getJson('/api/v1/prestamos?estado=todos'), 'GET /prestamos');
        $this->cumple($this->getJson("/api/v1/prestamos/{$prestamo->id_prestamo}"), 'GET /prestamos/{prestamo}');
        $this->cumple($this->getJson('/api/v1/solicitudes-renovacion'), 'GET /solicitudes-renovacion');
        $this->cumple($this->getJson('/api/v1/reservas?estado=todas'), 'GET /reservas');
        $this->cumple($this->getJson("/api/v1/reservas/{$reserva->id_reserva}"), 'GET /reservas/{reserva}');
        $this->cumple($this->getJson('/api/v1/usuarios'), 'GET /usuarios');
        $this->cumple($this->getJson("/api/v1/usuarios/{$usuarioSocio->id_usuario}"), 'GET /usuarios/{usuario}');
        $this->cumple($this->getJson('/api/v1/configuracion'), 'GET /configuracion');

        // Escrituras.
        $this->cumple(
            $this->postJson("/api/v1/libros/{$libro->id_libro}/ejemplares", ['codigo_ejemplar' => 'DOC-001', 'observacion' => 'Nuevo']),
            'POST /libros/{libro}/ejemplares',
        );
        $libre = Ejemplar::factory()->create();
        $this->cumple(
            $this->postJson('/api/v1/prestamos', ['id_socio' => $socio->id_socio, 'id_ejemplar' => $libre->id_ejemplar, 'tipo' => 'normal']),
            'POST /prestamos',
        );
        $this->cumple($this->postJson("/api/v1/solicitudes-renovacion/{$solicitud->id_solicitud}/aprobacion"), 'POST /solicitudes-renovacion/{solicitud}/aprobacion');
        $this->cumple($this->postJson("/api/v1/prestamos/{$prestamo->id_prestamo}/devolucion"), 'POST /prestamos/{prestamo}/devolucion');
        $this->cumple($this->postJson("/api/v1/reservas/{$reserva->id_reserva}/ejecucion"), 'POST /reservas/{reserva}/ejecucion');
        $this->cumple($this->patchJson('/api/v1/configuracion', ['novedad_dias' => 15]), 'PATCH /configuracion');
        $this->cumple($this->patchJson("/api/v1/usuarios/{$usuarioSocio->id_usuario}", ['nombre_usuario' => 'socio.documentado']), 'PATCH /usuarios/{usuario}');
        $this->cumple($this->deleteJson('/api/v1/sesiones/actual'), 'DELETE /sesiones/actual');
    }

    public function test_las_respuestas_del_socio_cumplen_el_documento(): void
    {
        ['socio' => $usuarioSocio] = $this->escenario();

        $this->cumple($this->postJson('/api/v1/sesiones', [
            'nombre_usuario' => $usuarioSocio->nombre_usuario,
            'password' => 'password',
            'cliente' => 'app',
            'dispositivo' => 'Prueba de la documentación',
        ]), 'POST /sesiones');

        $this->como($usuarioSocio);
        $this->cumple($this->getJson('/api/v1/cuenta'), 'GET /cuenta');
        $this->cumple($this->getJson('/api/v1/prestamos'), 'GET /prestamos');
        $this->cumple($this->getJson('/api/v1/solicitudes-renovacion'), 'GET /solicitudes-renovacion');
        $this->cumple($this->getJson('/api/v1/reservas?estado=todas'), 'GET /reservas');

        // Un segundo préstamo, sin pedido todavía, para pedir la renovación.
        $otro = Prestamo::factory()->create(['id_socio' => $usuarioSocio->id_socio]);
        $this->cumple($this->postJson("/api/v1/prestamos/{$otro->id_prestamo}/solicitudes-renovacion"), 'POST /prestamos/{prestamo}/solicitudes-renovacion');

        $libre = Ejemplar::factory()->create();
        $nueva = $this->postJson('/api/v1/reservas', ['id_ejemplar' => $libre->id_ejemplar, 'fecha_inicio' => today()->addDays(2)->toDateString()]);
        $this->cumple($nueva, 'POST /reservas');
        $this->cumple(
            $this->postJson("/api/v1/reservas/{$nueva->json('data.id_reserva')}/cancelacion"),
            'POST /reservas/{reserva}/cancelacion',
        );
    }

    public function test_los_errores_cumplen_el_documento(): void
    {
        ['socio' => $usuarioSocio] = $this->escenario();
        $socio = $usuarioSocio->socio;

        $this->cumple($this->getJson('/api/v1/socios'), 'GET /socios');
        $this->cumple($this->postJson('/api/v1/sesiones', [
            'nombre_usuario' => $usuarioSocio->nombre_usuario, 'password' => 'otra', 'cliente' => 'web', 'dispositivo' => 'Prueba',
        ]), 'POST /sesiones');

        $this->como($usuarioSocio);
        $this->cumple($this->getJson('/api/v1/socios'), 'GET /socios');

        $this->como(Usuario::factory()->operador()->create());
        $this->cumple($this->getJson('/api/v1/socios/999999'), 'GET /socios/{socio}');
        $this->cumple($this->postJson('/api/v1/prestamos', []), 'POST /prestamos');
        $this->cumple(
            $this->deleteJson("/api/v1/socios/{$socio->id_socio}", ['motivo' => 'Tiene préstamos sin devolver']),
            'DELETE /socios/{socio}',
        );
    }

    /**
     * Verifica que el código de la respuesta esté documentado y que el cuerpo cumpla su esquema.
     */
    private function cumple(TestResponse $respuesta, string $operacion): void
    {
        $estado = $respuesta->getStatusCode();
        $esquema = $this->openApi->esquemaDeRespuesta($operacion, $estado);

        if ($esquema === null) {
            $this->assertSame('', $respuesta->getContent(), "{$operacion} {$estado}: el documento no le da cuerpo");

            return;
        }

        $errores = $this->openApi->validar($respuesta->json(), $esquema);
        $this->assertSame([], $errores, "{$operacion} {$estado} no cumple el documento");
    }

    /**
     * Un socio con un préstamo que pidió renovar y una reserva pendiente.
     *
     * @return array{socio: Usuario, prestamo: Prestamo, reserva: Reserva, solicitud: SolicitudRenovacion}
     */
    private function escenario(): array
    {
        $usuario = Usuario::factory()->socio()->create()->fresh();
        $prestamo = Prestamo::factory()->create(['id_socio' => $usuario->id_socio]);
        $solicitud = app(SolicitudRenovacionService::class)->solicitar($prestamo);
        $reserva = Reserva::factory()->create([
            'id_socio' => $usuario->id_socio,
            'id_ejemplar' => Ejemplar::factory()->estado(Ejemplar::ESTADO_RESERVADO)->create([
                'id_libro' => Libro::factory()->create(['descripcion' => 'Libro de la documentación'])->id_libro,
            ])->id_ejemplar,
            'fecha_inicio' => today(),
            'fecha_fin' => today()->addDays(3),
        ]);

        return ['socio' => $usuario, 'prestamo' => $prestamo, 'reserva' => $reserva, 'solicitud' => $solicitud];
    }

    private function como(Usuario $usuario): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($usuario->createToken('web: prueba')->plainTextToken);
    }

    /**
     * Rutas de la API: "MÉTODO /ruta" => ruta, con la ruta como la escribe el documento.
     *
     * @return array<string, Ruta>
     */
    private function rutasDeLaApi(): array
    {
        $rutas = [];

        foreach (Route::getRoutes()->getRoutes() as $ruta) {
            if (! str_starts_with($ruta->uri(), 'api/v1/')) {
                continue;
            }
            foreach (array_diff($ruta->methods(), ['HEAD']) as $metodo) {
                $rutas[$metodo.' '.substr($ruta->uri(), strlen('api/v1'))] = $ruta;
            }
        }

        return $rutas;
    }
}
