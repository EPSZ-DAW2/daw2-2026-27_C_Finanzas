/**
 * C1 - Unificación visual.
 * Control de Finanzas - EPSZ / Universidad de Salamanca.
 *
 * Componente corporativo de confirmación.
 *
 * Conserva el mecanismo original de Yii2 para ejecutar las acciones.
 * No genera peticiones HTTP ni modifica rutas, parámetros o tokens CSRF.
 *
 * Primera fase: confirmación de desactivación de cuentas.
 */

(function () {
    'use strict';

    function inicializarConfirmaciones() {

        // Si las dependencias no están disponibles,
        // se mantiene la confirmación original de Yii2.
        if (
            !window.yii ||
            typeof window.yii.confirm !== 'function' ||
            !window.bootstrap ||
            typeof window.bootstrap.Modal !== 'function'
        ) {
            return;
        }

        const elementoModal = document.getElementById('cf-confirm-modal');
        const titulo = document.getElementById('cf-confirm-title');
        const mensaje = document.getElementById('cf-confirm-message');
        const botonAceptar = document.getElementById('cf-confirm-accept');
        const botonCancelar = document.getElementById('cf-confirm-cancel');

        if (
            !elementoModal ||
            !titulo ||
            !mensaje ||
            !botonAceptar ||
            !botonCancelar
        ) {
            return;
        }

        // Evita registrar el componente más de una vez.
        if (elementoModal.dataset.cfInicializado === 'true') {
            return;
        }

        elementoModal.dataset.cfInicializado = 'true';

        // Conserva el mecanismo original como alternativa.
        const confirmacionOriginal = window.yii.confirm;

        const modal = window.bootstrap.Modal.getOrCreateInstance(
            elementoModal,
            {
                backdrop: true,
                keyboard: true,
                focus: true
            }
        );

        let confirmacionPendiente = null;
        let cancelacionPendiente = null;
        let elementoOrigen = null;
        let accionConfirmada = false;
        let modalOcupado = false;

        /**
         * Ejecuta la acción original únicamente después
         * de que el usuario haya confirmado.
         */
        botonAceptar.addEventListener('click', function () {

            if (!modalOcupado || accionConfirmada) {
                return;
            }

            accionConfirmada = true;
            botonAceptar.disabled = true;

            modal.hide();
        });

        /**
         * Sitúa el foco inicialmente en Cancelar.
         * Evita confirmar accidentalmente una acción destructiva.
         */
        elementoModal.addEventListener(
            'shown.bs.modal',
            function () {
                botonCancelar.focus();
            }
        );

        /**
         * Finaliza la confirmación después de cerrar el modal.
         *
         * Cancelar, cerrar, pulsar Escape o hacer clic fuera
         * no ejecutan la acción solicitada.
         */
        elementoModal.addEventListener(
            'hidden.bs.modal',
            function () {

                const aceptada = accionConfirmada;
                const confirmar = confirmacionPendiente;
                const cancelar = cancelacionPendiente;
                const origen = elementoOrigen;

                // Limpia el estado antes de ejecutar callbacks.
                confirmacionPendiente = null;
                cancelacionPendiente = null;
                elementoOrigen = null;
                accionConfirmada = false;
                modalOcupado = false;
                botonAceptar.disabled = false;

                // Devuelve el foco al elemento original.
                if (origen && origen.isConnected) {
                    origen.focus();
                }

                if (aceptada) {
                    if (typeof confirmar === 'function') {
                        confirmar();
                    }
                } else {
                    if (typeof cancelar === 'function') {
                        cancelar();
                    }
                }
            }
        );

        /**
         * Sustituye únicamente las confirmaciones seleccionadas.
         * El resto conserva el comportamiento original de Yii2.
         */
        window.yii.confirm = function (texto, aceptar, cancelar) {

            const textoConfirmacion = String(texto ?? '');

            // Primera fase: solo desactivación de cuentas.
            const esDesactivacionCuenta =
                /desactivar/i.test(textoConfirmacion) &&
                /cuenta/i.test(textoConfirmacion);

            if (!esDesactivacionCuenta) {
                return confirmacionOriginal.apply(this, arguments);
            }

            // Impide superponer confirmaciones.
            if (modalOcupado) {
                return;
            }

            modalOcupado = true;
            accionConfirmada = false;

            confirmacionPendiente = aceptar;
            cancelacionPendiente = cancelar;
            elementoOrigen = document.activeElement;

            // textContent evita interpretar el mensaje como HTML.
            titulo.textContent = '¿Desactivar cuenta?';
            mensaje.textContent = textoConfirmacion;
            botonAceptar.textContent = 'Desactivar cuenta';
            botonAceptar.disabled = false;

            modal.show();
        };
    }

    // Espera a que el documento y sus componentes estén disponibles.
    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            inicializarConfirmaciones,
            { once: true }
        );
    } else {
        inicializarConfirmaciones();
    }

})();