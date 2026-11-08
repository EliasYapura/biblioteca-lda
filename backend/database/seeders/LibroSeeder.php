<?php

namespace Database\Seeders;

use App\Models\Libro;
use Illuminate\Database\Seeder;

/**
 * Catálogo de demostración. Usa Libro::registrarIngreso() para crear
 * también los ejemplares (ISBN-001, ISBN-002, ...), igual que el alta desde la aplicación.
 *
 * Las fechas de alta se escalonan para que el catálogo de la aplicación muestre las
 * dos situaciones: libros que son novedad (dados de alta hace menos de 30 días, el
 * plazo por defecto) y libros que ya no lo son. Dos libros quedan destacados.
 */
class LibroSeeder extends Seeder
{
    public function run(): void
    {
        $libros = [
            // título, ISBN, autor, edición, editorial, disciplina, ejemplares, días desde el alta, destacado, descripción
            ['Introducción a la Programación', '978-3-16-148410-0', 'Juan Pérez', '3ra Edición', 'Editorial Tech', 'Informática', 4, 200, false,
                'Primeros pasos en la programación estructurada: variables, estructuras de control, funciones y arreglos, con ejercicios resueltos al final de cada capítulo.'],
            ['Patrones de Diseño', '978-844-81-0644-7', 'Erich Gamma et al.', '1ra Edición', 'Addison-Wesley', 'Informática', 3, 150, true,
                'Catálogo de soluciones reutilizables a problemas frecuentes del diseño orientado a objetos, organizadas en patrones de creación, de estructura y de comportamiento.'],
            ['El Programador Pragmático', '978-841-20-3064-8', 'Andrew Hunt y David Thomas', '20 Aniversario', 'Ra-Ma', 'Informática', 3, 120, false,
                'Consejos prácticos sobre el oficio de programar: responsabilidad sobre el código, automatización, pruebas y cómo evitar la duplicación.'],
            ['Estructuras de Datos y Algoritmos', '978-847-82-9045-1', 'Alfred Aho et al.', '1ra Edición', 'Pearson', 'Informática', 1, 90, false,
                'Listas, árboles, grafos y tablas de dispersión, junto con el análisis de la eficiencia de los algoritmos que operan sobre ellos.'],
            ['Redes de Computadoras', '978-607-32-0815-4', 'Andrew S. Tanenbaum', '5ta Edición', 'Pearson', 'Informática', 3, 60, true,
                'Recorrido por las capas de una red, desde el medio físico hasta las aplicaciones, con ejemplos tomados de Internet y de las redes inalámbricas.'],
            ['Cálculo en una Variable', '978-607-48-1234-5', 'James Stewart', '8va Edición', 'Cengage', 'Matemática', 2, 10, false,
                'Límites, derivadas e integrales de funciones de una variable, con aplicaciones a la física y a la economía.'],
            ['Administración de Proyectos', '978-987-61-5432-1', 'Clifford Gray', '6ta Edición', 'McGraw-Hill', 'Administración', 2, 3, false, null],
        ];

        foreach ($libros as [$titulo, $isbn, $autor, $edicion, $editorial, $disciplina, $cantidad, $dias, $destacado, $descripcion]) {
            [$libro] = Libro::registrarIngreso(
                compact('titulo', 'isbn', 'autor', 'edicion', 'editorial', 'disciplina', 'destacado', 'descripcion'),
                $cantidad,
            );

            $libro->forceFill(['fecha_alta' => now()->subDays($dias)])->save();
        }
    }
}
