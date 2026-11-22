{{--
    Formulario compartido entre alta (create) y edición (edit) de libros. No trae valores
    ni errores del servidor: resources/js/paginas/libros/formulario.js lo completa con
    GET /api/v1/libros/{id} al editar y marca los errores que devuelve la API.
    Parámetros: $esEdicion y, al editar, $idLibro.
--}}

<h6 class="border-bottom pb-2 mb-3">Identificación</h6>
<div class="row mb-3">
    <div class="col-md-8">
        <label for="titulo" class="form-label">Título *</label>
        <input type="text" id="titulo" name="titulo" maxlength="200" required placeholder="Título completo del libro" class="form-control">
    </div>
    <div class="col-md-4">
        <label for="isbn" class="form-label">ISBN *</label>
        <input type="text" id="isbn" name="isbn" maxlength="20" required placeholder="978-3-16-148410-0" class="form-control">
        <small class="text-muted">
            {{ $esEdicion ? 'Código único del libro' : 'Si el ISBN ya existe, se agregan los ejemplares al libro existente.' }}
        </small>
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Autoría y Publicación</h6>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="autor" class="form-label">Autor *</label>
        <input type="text" id="autor" name="autor" maxlength="150" required class="form-control">
    </div>
    <div class="col-md-6">
        <label for="editorial" class="form-label">Editorial *</label>
        <input type="text" id="editorial" name="editorial" maxlength="100" required class="form-control">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="edicion" class="form-label">Edición *</label>
        <input type="text" id="edicion" name="edicion" maxlength="50" required placeholder="Ej: 1ra Edición, 2da Edición Revisada" class="form-control">
    </div>
    <div class="col-md-6">
        <label for="disciplina" class="form-label">Disciplina *</label>
        <select id="disciplina" name="disciplina" required class="form-select">
            <option value="">Seleccionar una disciplina...</option>
            @foreach (\App\Models\Libro::DISCIPLINAS as $disciplina)
                <option value="{{ $disciplina }}">{{ $disciplina }}</option>
            @endforeach
        </select>
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Inventario</h6>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="cantidad_ejemplares" class="form-label">Cantidad de Ejemplares {{ $esEdicion ? '' : '*' }}</label>
        @if ($esEdicion)
            {{-- Sin name: no se envía. Muestra total_ejemplares. --}}
            <input type="number" id="cantidad_ejemplares" class="form-control" readonly data-total-ejemplares>
            <small class="text-muted">Se gestiona desde <a href="{{ route('libros.ejemplares.index', $idLibro) }}">Gestionar ejemplares</a>.</small>
        @else
            <input type="number" id="cantidad_ejemplares" name="cantidad_ejemplares" min="1" max="999" required value="1" class="form-control">
            <small class="text-muted">¿Cuántos ejemplares físicos ingresan?</small>
        @endif
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Catálogo de la aplicación móvil</h6>
@if (! $esEdicion)
    <p class="small text-muted">Si el ISBN ya existe, estos datos no se aplican: se conservan los del libro existente.</p>
@endif
<div class="mb-3">
    <label for="descripcion" class="form-label">Descripción</label>
    <textarea id="descripcion" name="descripcion" rows="4" maxlength="2000" class="form-control"
        placeholder="Reseña breve del contenido. Opcional."></textarea>
    <small class="text-muted">Se muestra completa en el detalle del libro y recortada en el listado. Máximo 2000 caracteres.</small>
</div>
<div class="row mb-3">
    <div class="col-md-8">
        <label for="portada" class="form-label">Portada</label>
        <input type="file" id="portada" name="portada" accept=".jpg,.jpeg,.png,.webp" class="form-control">
        <small class="text-muted">JPG, PNG o WEBP, hasta 2 MB. Opcional: sin portada, la aplicación muestra un ícono.</small>

        @if ($esEdicion)
            <div class="d-flex align-items-center gap-3 mt-2 d-none" id="portada-actual">
                <img alt="Portada actual" class="rounded border" style="height: 96px; width: auto;">
                <div class="form-check">
                    <input type="checkbox" id="quitar_portada" name="quitar_portada" value="1" class="form-check-input">
                    <label for="quitar_portada" class="form-check-label">Quitar la portada actual</label>
                </div>
            </div>
        @endif
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input type="checkbox" id="destacado" name="destacado" value="1" role="switch" class="form-check-input">
            <label for="destacado" class="form-check-label">Destacado en el catálogo</label>
        </div>
    </div>
</div>
