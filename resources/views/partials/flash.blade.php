{{-- Mensajes para SweetAlert2 (los lee resources/js/app.js) --}}
{{-- Junta los errores de registro (bolsa por defecto) y de edición (bolsa "editar") --}}
<div id="flash-mensajes" class="hidden"
    data-success="{{ session('success') }}"
    data-errors="{{ json_encode([...$errors->all(), ...$errors->editar->all()]) }}"></div>
