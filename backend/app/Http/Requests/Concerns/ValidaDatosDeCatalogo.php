<?php

namespace App\Http\Requests\Concerns;

/**
 * Campos del libro que sólo usa el catálogo de la aplicación móvil: descripción,
 * portada y destacado. Los comparten el alta y la edición.
 */
trait ValidaDatosDeCatalogo
{
    /**
     * Formatos de portada admitidos. Se excluye SVG a propósito: es un formato de texto
     * que puede llevar código, y la imagen se sirve al público.
     */
    private static array $formatosPortada = ['jpg', 'jpeg', 'png', 'webp'];

    protected function reglasDeCatalogo(): array
    {
        $formatos = implode(',', self::$formatosPortada);

        return [
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'destacado' => ['boolean'],
            // "dimensions" lee la imagen de verdad: un archivo de texto renombrado a .jpg
            // pasa la extensión, pero no tiene ancho ni alto.
            'portada' => ['nullable', 'file', "extensions:{$formatos}", "mimes:{$formatos}", 'max:2048',
                'dimensions:min_width=1,min_height=1'],
        ];
    }

    protected function mensajesDeCatalogo(): array
    {
        return [
            'descripcion.max' => 'La descripción no puede superar los 2000 caracteres.',
            'destacado.boolean' => 'El valor de "destacado" no es válido.',
            'portada.file' => 'La portada debe ser un archivo de imagen.',
            'portada.extensions' => 'La portada debe ser JPG, PNG o WEBP.',
            'portada.mimes' => 'La portada debe ser JPG, PNG o WEBP.',
            'portada.max' => 'La portada no puede superar los 2 MB.',
            'portada.dimensions' => 'El archivo de la portada no es una imagen válida.',
            'portada.uploaded' => 'No se pudo subir la portada. Verificar que no supere los 2 MB.',
        ];
    }

    /**
     * Una casilla sin marcar no se envía: se interpreta como "no destacado". Una
     * descripción en blanco se guarda como ausente.
     */
    protected function prepararDatosDeCatalogo(): void
    {
        $descripcion = trim((string) $this->input('descripcion'));

        $this->merge([
            'destacado' => $this->boolean('destacado'),
            'descripcion' => $descripcion === '' ? null : $descripcion,
        ]);
    }
}
