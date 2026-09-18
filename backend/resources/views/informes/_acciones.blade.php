{{-- Acciones comunes de los informes. La exportación a PDF real queda para la Etapa 2. --}}
<button type="button" onclick="window.print()" class="btn btn-primary">
    <i class="bi bi-printer"></i> Imprimir / Guardar PDF
</button>
<a href="{{ route('informes.index') }}" class="btn btn-secondary">
    <i class="bi bi-arrow-left"></i> Volver a informes
</a>
