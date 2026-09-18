<?php

namespace App\Http\Controllers;

use App\Models\Libro;
use App\Models\Socio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Búsquedas dinámicas (JSON) de los formularios de préstamo y reserva.
 * Reemplaza buscar_socio.php, buscar_libro.php, obtener_ejemplar_disponible.php
 * y buscar_ejemplares_disponibles.php del legacy.
 */
class BusquedaController extends Controller
{
    private const MINIMO_CARACTERES = 3;

    private const LIMITE_RESULTADOS = 10;

    public function socios(Request $request): JsonResponse
    {
        $termino = trim((string) $request->query('q'));

        if (mb_strlen($termino) < self::MINIMO_CARACTERES) {
            return response()->json([]);
        }

        $socios = Socio::activos()
            ->buscar($termino)
            ->withCount(['prestamos as prestamos_activos' => fn ($q) => $q->activos()])
            ->orderBy('apellido')
            ->orderBy('nombres')
            ->limit(self::LIMITE_RESULTADOS)
            ->get()
            ->map(fn (Socio $socio) => [
                'id_socio' => $socio->id_socio,
                'apellido' => $socio->apellido,
                'nombres' => $socio->nombres,
                'dni' => $socio->dni,
                'sancionado' => $socio->sancionado,
                'prestamos_activos' => $socio->prestamos_activos,
            ]);

        return response()->json($socios);
    }

    /**
     * Libros activos con al menos un ejemplar disponible.
     */
    public function libros(Request $request): JsonResponse
    {
        $termino = trim((string) $request->query('q'));

        if (mb_strlen($termino) < self::MINIMO_CARACTERES) {
            return response()->json([]);
        }

        $libros = Libro::activos()
            ->buscar($termino)
            ->whereHas('ejemplares', fn ($q) => $q->disponibles())
            ->conDisponibles()
            ->orderBy('titulo')
            ->limit(self::LIMITE_RESULTADOS)
            ->get()
            ->map(fn (Libro $libro) => [
                'id_libro' => $libro->id_libro,
                'titulo' => $libro->titulo,
                'autor' => $libro->autor,
                'isbn' => $libro->isbn,
                'editorial' => $libro->editorial,
                'ejemplares_disponibles' => $libro->disponibles_count,
            ]);

        return response()->json($libros);
    }

    /**
     * Ejemplares disponibles de un libro, ordenados por código (el primero es el que se presta).
     */
    public function ejemplares(Libro $libro): JsonResponse
    {
        return response()->json(
            $libro->ejemplares()->disponibles()
                ->orderBy('codigo_ejemplar')
                ->get(['id_ejemplar', 'codigo_ejemplar', 'observacion'])
        );
    }
}
