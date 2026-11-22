document.addEventListener('DOMContentLoaded', function () {
    const botonImprimir = document.getElementById('imprimirCorte');
    if (botonImprimir) {
        botonImprimir.addEventListener('click', function () {
            window.print();
        });
    }

    const formulario = document.getElementById('formularioCorte');
    if (!formulario) {
        return;
    }

    const campoContado = document.getElementById('efectivoContado');
    const errorContado = document.getElementById('efectivoContado-error');
    const resultado = document.getElementById('resultadoCorte');
    const salidaContado = document.getElementById('efectivoContadoResultado');
    const salidaDiferencia = document.getElementById('diferenciaResultado');
    const enlaceImprimir = document.getElementById('imprimirCorteEnlace');
    const clasesResultado = [
        'corte-resultado-faltante',
        'corte-resultado-sobrante',
        'corte-resultado-cuadrado'
    ];
    const formatoMoneda = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    });

    function limpiarResultado() {
        resultado.hidden = true;
        clasesResultado.forEach(function (clase) {
            resultado.classList.remove(clase);
        });
        salidaDiferencia.textContent = '';
        enlaceImprimir.hidden = true;
    }

    function limpiarImporteContado() {
        campoContado.value = window.Reglas.limpiarDecimal(campoContado.value);

        return campoContado.value.trim();
    }

    campoContado.addEventListener('input', function () {
        limpiarImporteContado();
        errorContado.hidden = true;
        campoContado.classList.remove('is-invalid');
        limpiarResultado();
    });

    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        const textoContado = limpiarImporteContado();
        if (!/^[0-9]+(?:\.[0-9]{1,2})?$/.test(textoContado)) {
            errorContado.hidden = false;
            campoContado.classList.add('is-invalid');
            campoContado.focus();
            limpiarResultado();
            return;
        }

        const contado = Number(textoContado);
        const esperado = Number(formulario.dataset.efectivoEsperado);
        if (!Number.isFinite(contado) || !Number.isFinite(esperado)
            || !Number.isSafeInteger(Math.round(contado * 100))
            || !Number.isSafeInteger(Math.round(esperado * 100))) {
            errorContado.hidden = false;
            campoContado.classList.add('is-invalid');
            campoContado.focus();
            limpiarResultado();
            return;
        }

        const diferencia = window.Reglas.diferenciaCorte(contado, esperado);
        errorContado.hidden = true;
        campoContado.classList.remove('is-invalid');
        salidaContado.textContent = formatoMoneda.format(contado);
        if (diferencia.tipo === 'Faltante') {
            salidaDiferencia.textContent = 'Faltante: −' + formatoMoneda.format(diferencia.monto);
        } else if (diferencia.tipo === 'Sobrante') {
            salidaDiferencia.textContent = 'Sobrante: +' + formatoMoneda.format(diferencia.monto);
        } else {
            salidaDiferencia.textContent = 'Cuadrado: ' + formatoMoneda.format(0);
        }

        clasesResultado.forEach(function (clase) {
            resultado.classList.remove(clase);
        });
        resultado.classList.add('corte-resultado-' + diferencia.tipo.toLowerCase());
        resultado.hidden = false;

        const urlImpresion = new URL(formulario.dataset.imprimirUrl, window.location.origin);
        urlImpresion.searchParams.set('contado', contado.toFixed(2));
        enlaceImprimir.href = urlImpresion.toString();
        enlaceImprimir.hidden = false;
    });
});
