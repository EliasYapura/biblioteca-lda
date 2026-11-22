<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inicio') - Biblioteca</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/paginas/marco.js'])
</head>

{{-- data-permiso: el permiso que pide la página. Sin él, resources/js/paginas/marco.js vuelve al inicio. --}}
<body @hasSection('permiso') data-permiso="@yield('permiso')" @endif>
    <div class="container-fluid">
        <div class="row">
            @include('partials.sidebar')

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 pb-5">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">@yield('title', 'Inicio')</h1>
                    <div class="btn-toolbar gap-2 mb-2 mb-md-0">
                        @yield('actions')
                    </div>
                </div>

                <div id="avisos"></div>
                @include('partials.alertas')

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
