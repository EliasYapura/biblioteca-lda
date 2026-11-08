<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    /**
     * PNG real de 1×1 píxel. Las validaciones de formato miran el contenido del
     * archivo, no sólo la extensión, así que hace falta una imagen de verdad.
     */
    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        // Los tests no dependen de que se hayan compilado los assets con Vite.
        $this->withoutVite();
    }

    /**
     * Imagen subida de prueba.
     *
     * No usa UploadedFile::fake()->image() porque requiere la extensión GD, que no
     * viene habilitada en el PHP de XAMPP.
     */
    protected function imagenDePrueba(string $nombre = 'portada.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nombre, base64_decode(self::PNG_1X1));
    }
}
