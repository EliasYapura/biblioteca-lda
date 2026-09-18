<?php

namespace Database\Seeders;

use App\Models\Libro;
use Illuminate\Database\Seeder;

/**
 * Catálogo de demostración. Usa Libro::registrarIngreso() para crear
 * también los ejemplares (ISBN-001, ISBN-002, ...), igual que el alta desde la aplicación.
 */
class LibroSeeder extends Seeder
{
    public function run(): void
    {
        $libros = [
            ['Introducción a la Programación', '978-3-16-148410-0', 'Juan Pérez', '3ra Edición', 'Editorial Tech', 'Informática', 4],
            ['Patrones de Diseño', '978-844-81-0644-7', 'Erich Gamma et al.', '1ra Edición', 'Addison-Wesley', 'Informática', 3],
            ['El Programador Pragmático', '978-841-20-3064-8', 'Andrew Hunt y David Thomas', '20 Aniversario', 'Ra-Ma', 'Informática', 3],
            ['Estructuras de Datos y Algoritmos', '978-847-82-9045-1', 'Alfred Aho et al.', '1ra Edición', 'Pearson', 'Informática', 1],
            ['Redes de Computadoras', '978-607-32-0815-4', 'Andrew S. Tanenbaum', '5ta Edición', 'Pearson', 'Informática', 3],
            ['Cálculo en una Variable', '978-607-48-1234-5', 'James Stewart', '8va Edición', 'Cengage', 'Matemática', 2],
            ['Administración de Proyectos', '978-987-61-5432-1', 'Clifford Gray', '6ta Edición', 'McGraw-Hill', 'Administración', 2],
        ];

        foreach ($libros as [$titulo, $isbn, $autor, $edicion, $editorial, $disciplina, $cantidad]) {
            Libro::registrarIngreso(compact('titulo', 'isbn', 'autor', 'edicion', 'editorial', 'disciplina'), $cantidad);
        }
    }
}
