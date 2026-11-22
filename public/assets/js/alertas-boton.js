document.addEventListener('DOMContentLoaded', function () {
    const boton = document.querySelector('.header-alertas-stock[data-url]');
    if (!boton) {
        return;
    }

    const contador = boton.querySelector('[data-total-alertas]');
    let solicitudEnCurso = false;

    async function actualizarContador() {
        if (solicitudEnCurso) {
            return;
        }
        solicitudEnCurso = true;

        try {
            const respuesta = await fetch(boton.dataset.url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            const datos = await respuesta.json();
            if (!respuesta.ok || !Number.isSafeInteger(datos.total) || datos.total < 0) {
                throw new Error(datos.error || 'La respuesta del contador de alertas no es válida.');
            }

            contador.textContent = String(datos.total);
            boton.classList.toggle('hay-alertas', datos.total > 0);
            boton.classList.toggle('sin-alertas', datos.total === 0);
            boton.setAttribute('aria-label', 'Ver alertas de stock bajo, ' + datos.total);
        } catch (error) {
            console.error('No se pudo actualizar el contador de alertas de stock:', error);
        } finally {
            solicitudEnCurso = false;
        }
    }

    actualizarContador();
    window.setInterval(actualizarContador, 60000);
});
