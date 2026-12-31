{{-- Foto de la landing: usa public/img/landing/{file} si existe; si no, un placeholder marcado. --}}
@if (is_file(public_path('img/landing/'.$file)))
    <img class="photo" src="{{ asset('img/landing/'.$file) }}" alt="{{ $label }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async" draggable="false">
@else
    <div class="photo photo-pending" role="img" aria-label="Foto pendiente: {{ $label }}">
        <strong>Foto pendiente</strong>
        <span>{{ $label }}</span>
        <small>img/landing/{{ $file }}</small>
    </div>
@endif
