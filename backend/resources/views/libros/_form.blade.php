{{-- Formulario compartido entre alta (create) y edición (edit) de libros. --}}
@php($esEdicion = $libro->exists)

<h6 class="border-bottom pb-2 mb-3">Identificación</h6>
<div class="row mb-3">
    <div class="col-md-8">
        <label for="titulo" class="form-label">Título *</label>
        <input type="text" id="titulo" name="titulo" maxlength="200" required placeholder="Ingrese el título completo del libro"
            class="form-control @error('titulo') is-invalid @enderror" value="{{ old('titulo', $libro->titulo) }}">
        @error('titulo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="isbn" class="form-label">ISBN *</label>
        <input type="text" id="isbn" name="isbn" maxlength="20" required placeholder="978-3-16-148410-0"
            class="form-control @error('isbn') is-invalid @enderror" value="{{ old('isbn', $libro->isbn) }}">
        @error('isbn')
            <div class="invalid-feedback">{{ $message }}</div>
        @else
            <small class="text-muted">
                {{ $esEdicion ? 'Código único del libro' : 'Si el ISBN ya existe, se agregan los ejemplares al libro existente.' }}
            </small>
        @enderror
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Autoría y Publicación</h6>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="autor" class="form-label">Autor *</label>
        <input type="text" id="autor" name="autor" maxlength="150" required
            class="form-control @error('autor') is-invalid @enderror" value="{{ old('autor', $libro->autor) }}">
        @error('autor') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="editorial" class="form-label">Editorial *</label>
        <input type="text" id="editorial" name="editorial" maxlength="100" required
            class="form-control @error('editorial') is-invalid @enderror" value="{{ old('editorial', $libro->editorial) }}">
        @error('editorial') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="edicion" class="form-label">Edición *</label>
        <input type="text" id="edicion" name="edicion" maxlength="50" required placeholder="Ej: 1ra Edición, 2da Edición Revisada"
            class="form-control @error('edicion') is-invalid @enderror" value="{{ old('edicion', $libro->edicion) }}">
        @error('edicion') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="disciplina" class="form-label">Disciplina *</label>
        <select id="disciplina" name="disciplina" required class="form-select @error('disciplina') is-invalid @enderror">
            <option value="">Seleccione una disciplina...</option>
            @foreach (\App\Models\Libro::DISCIPLINAS as $disciplina)
                <option value="{{ $disciplina }}" @selected(old('disciplina', $libro->disciplina) === $disciplina)>{{ $disciplina }}</option>
            @endforeach
        </select>
        @error('disciplina') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Inventario</h6>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="cantidad_ejemplares" class="form-label">Cantidad de Ejemplares {{ $esEdicion ? '' : '*' }}</label>
        @if ($esEdicion)
            <input type="number" id="cantidad_ejemplares" class="form-control" value="{{ $libro->cantidad_ejemplares }}" readonly>
            <small class="text-muted">Se gestiona desde <a href="{{ route('libros.ejemplares.index', $libro) }}">Gestionar ejemplares</a>.</small>
        @else
            <input type="number" id="cantidad_ejemplares" name="cantidad_ejemplares" min="1" max="999" required
                class="form-control @error('cantidad_ejemplares') is-invalid @enderror"
                value="{{ old('cantidad_ejemplares', 1) }}">
            @error('cantidad_ejemplares')
                <div class="invalid-feedback">{{ $message }}</div>
            @else
                <small class="text-muted">¿Cuántos ejemplares físicos ingresan?</small>
            @enderror
        @endif
    </div>
</div>
