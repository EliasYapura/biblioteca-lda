<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentación de la API - Biblioteca</title>
    @vite(['resources/js/paginas/documentacion-api.js'])
</head>

{{-- Documentación pública: describe la API, no trae datos. Probar un endpoint protegido
     exige ingresar con POST /sesiones y pegar el token en "Authorize". --}}
<body>
    <div id="documentacion-api" data-especificacion="{{ route('documentacion-api.especificacion') }}"></div>
</body>

</html>
