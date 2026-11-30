/**
 * Valida los filtros GET del historial antes de enviarlos.
 */
document.addEventListener('DOMContentLoaded', function () {
    const formulario = document.getElementById('formularioHistorial');
    if (!formulario) {
        return;
    }

    const campoFolio = document.getElementById('filtroFolio');
    const campoDesde = document.getElementById('filtroDesde');
    const campoHasta = document.getElementById('filtroHasta');
    const mensajeValidacion = document.getElementById('historialValidacion');
    const mensajeRangoFechas = '⚠ La fecha Desde no puede ser mayor que la fecha Hasta.';
    const mensajeFechaFutura = '⚠ Las fechas no pueden ser posteriores a hoy.';

    function normalizarFolio(valor) {
        return valor.trim().replace(/^V-?/i, '').replace(/^0+/, '');
    }

    function obtenerFechaHoy() {
        const hoy = new Date();
        return [
            String(hoy.getFullYear()),
            String(hoy.getMonth() + 1).padStart(2, '0'),
            String(hoy.getDate()).padStart(2, '0')
        ].join('-');
    }

    function obtenerMensajeFechas(desde, hasta) {
        if (desde > obtenerFechaHoy() || hasta > obtenerFechaHoy()) {
            return mensajeFechaFutura;
        }
        if (desde > hasta) {
            return mensajeRangoFechas;
        }
        return '';
    }

    function actualizarAvisoFechas() {
        const mensajeActual = mensajeValidacion.textContent;
        if (mensajeActual !== mensajeRangoFechas && mensajeActual !== mensajeFechaFutura) {
            return;
        }
        if (campoDesde.value === '' || campoHasta.value === '') {
            return;
        }

        const mensajeFechas = obtenerMensajeFechas(campoDesde.value, campoHasta.value);
        if (mensajeFechas !== '') {
            mensajeValidacion.textContent = mensajeFechas;
            return;
        }

        mensajeValidacion.textContent = '';
        mensajeValidacion.hidden = true;
        campoDesde.classList.remove('is-invalid');
        campoHasta.classList.remove('is-invalid');
    }

    campoFolio.addEventListener('input', function () {
        const folio = normalizarFolio(campoFolio.value);
        if (/^[0-9]+$/.test(folio)) {
            campoFolio.value = folio;
        }
    });

    campoDesde.addEventListener('input', actualizarAvisoFechas);
    campoHasta.addEventListener('input', actualizarAvisoFechas);

    formulario.addEventListener('submit', function (evento) {
        const folioOriginal = campoFolio.value.trim();
        const folio = normalizarFolio(folioOriginal);
        const desde = campoDesde.value;
        const hasta = campoHasta.value;
        let mensaje = '';

        if (folioOriginal !== ''
            && (!/^[0-9]+$/.test(folio) || !Number.isSafeInteger(Number(folio)) || Number(folio) <= 0)) {
            mensaje = 'El folio debe ser un número entero mayor a 0.';
        } else if (desde === '' || hasta === '') {
            mensaje = 'Selecciona las fechas Desde y Hasta.';
        } else {
            mensaje = obtenerMensajeFechas(desde, hasta);
        }

        if (mensaje !== '') {
            evento.preventDefault();
            mensajeValidacion.textContent = mensaje;
            mensajeValidacion.hidden = false;
            campoFolio.classList.toggle('is-invalid', mensaje.indexOf('folio') !== -1);
            campoDesde.classList.toggle('is-invalid', mensaje.indexOf('fecha') !== -1);
            campoHasta.classList.toggle('is-invalid', mensaje.indexOf('fecha') !== -1);
            if (mensaje.indexOf('folio') !== -1) {
                campoFolio.focus();
            } else {
                campoDesde.focus();
            }
            return;
        }

        campoFolio.value = folio;
        mensajeValidacion.textContent = '';
        mensajeValidacion.hidden = true;
        campoFolio.classList.remove('is-invalid');
        campoDesde.classList.remove('is-invalid');
        campoHasta.classList.remove('is-invalid');
    });
});
