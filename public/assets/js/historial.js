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

    formulario.addEventListener('submit', function (evento) {
        const folio = campoFolio.value.trim();
        const desde = campoDesde.value;
        const hasta = campoHasta.value;
        let mensaje = '';

        if (folio !== '' && !/^(?:V-)?[0-9]{1,10}$/i.test(folio)) {
            mensaje = 'El folio debe tener el formato V-0000.';
        } else if (desde === '' || hasta === '') {
            mensaje = 'Selecciona las fechas Desde y Hasta.';
        } else if (desde > hasta) {
            mensaje = 'La fecha Desde no puede ser posterior a Hasta.';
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

        mensajeValidacion.textContent = '';
        mensajeValidacion.hidden = true;
        campoFolio.classList.remove('is-invalid');
        campoDesde.classList.remove('is-invalid');
        campoHasta.classList.remove('is-invalid');
    });
});
