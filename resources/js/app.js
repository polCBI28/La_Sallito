
// ---------------------------------------------------------------
// SweetAlert2: alertas bonitas para todo el sistema La Sallito
// ---------------------------------------------------------------
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.Swal = Swal;

const esOscuro = () => document.documentElement.classList.contains('dark');

const estilo = () => ({
    background: esOscuro() ? '#18181b' : '#ffffff',
    color: esOscuro() ? '#f4f4f5' : '#18181b',
    confirmButtonColor: '#2563eb',
});

// Muestra los mensajes que el controlador deja en sesión (->with('success', ...))
// y los errores de validación. Se ejecuta al cargar la página y al navegar con wire:navigate.
document.addEventListener('livewire:navigated', () => {
    const flash = document.getElementById('flash-mensajes');

    if (!flash) return;

    if (flash.dataset.success) {
        Swal.fire({ ...estilo(), icon: 'success', title: '¡Éxito!', text: flash.dataset.success });
    }

    const errores = JSON.parse(flash.dataset.errors || '[]');

    if (errores.length) {
        const lista = errores.map((e) => `<li>${e}</li>`).join('');
        Swal.fire({ ...estilo(), icon: 'error', title: 'Revisa los datos', html: `<ul style="text-align:left">${lista}</ul>` });
    }
});

// Pide confirmación antes de enviar un formulario (activar, desactivar, anular...)
window.confirmarAccion = (formId, titulo, textoBoton = 'Sí, continuar') => {
    Swal.fire({
        ...estilo(),
        title: titulo,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: textoBoton,
        cancelButtonText: 'Cancelar',
        cancelButtonColor: '#6b7280',
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            document.getElementById(formId).submit();
        }
    });
};

// Alertas lanzadas desde componentes Livewire: $this->dispatch('alerta', icon: 'success', title: '...')
window.addEventListener('alerta', (evento) => {
    const { icon = 'success', title = '', text = '' } = evento.detail;
    Swal.fire({ ...estilo(), icon, title, text, timer: icon === 'success' ? 2000 : undefined });
});

// Confirmación que devuelve true/false (para botones de Livewire)
// Uso en Blade: x-on:click="if (await confirmar('¿Anular venta?')) $wire.anular(5)"
window.confirmar = async (titulo, texto = '', textoBoton = 'Sí, continuar') => {
    const resultado = await Swal.fire({
        ...estilo(),
        title: titulo,
        text: texto,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: textoBoton,
        cancelButtonText: 'Cancelar',
        cancelButtonColor: '#6b7280',
    });

    return resultado.isConfirmed;
};

// Pide un texto obligatorio (por ejemplo, el motivo de una anulación). Devuelve el texto o null.
window.pedirTexto = async (titulo, placeholder = '') => {
    const resultado = await Swal.fire({
        ...estilo(),
        title: titulo,
        input: 'text',
        inputPlaceholder: placeholder,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Confirmar',
        cancelButtonText: 'Volver',
        cancelButtonColor: '#6b7280',
        inputValidator: (valor) => (!valor || !valor.trim() ? 'Este dato es obligatorio' : undefined),
    });

    return resultado.isConfirmed ? resultado.value.trim() : null;
};
