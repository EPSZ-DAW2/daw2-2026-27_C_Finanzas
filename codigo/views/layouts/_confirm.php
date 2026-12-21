<?php

declare(strict_types=1);

/** @var yii\web\View $this */

/**
 * C1 - Unificación visual.
 *
 * Componente común de confirmación de acciones.
 * Utiliza Bootstrap 5 y la identidad visual de Control de Finanzas.
 *
 * Este componente únicamente proporciona la interfaz visual.
 * La ejecución de las acciones seguirá gestionada por Yii2.
 */
?>

<div
    class="modal fade cf-confirm-modal"
    id="cf-confirm-modal"
    tabindex="-1"
    aria-labelledby="cf-confirm-title"
    aria-describedby="cf-confirm-message"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <!-- Cabecera del modal -->
            <div class="modal-header border-0">

                <div class="cf-confirm-icon" aria-hidden="true">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="26"
                        height="26"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>

                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Cerrar"
                ></button>

            </div>

            <!-- Contenido de la confirmación -->
            <div class="modal-body">

                <h2
                    class="cf-confirm-title"
                    id="cf-confirm-title"
                >
                    Confirmar acción
                </h2>

                <p
                    class="cf-confirm-message"
                    id="cf-confirm-message"
                >
                    ¿Seguro que quieres realizar esta acción?
                </p>

            </div>

            <!-- Acciones del modal -->
            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-outline-secondary cf-confirm-cancel"
                    id="cf-confirm-cancel"
                    data-bs-dismiss="modal"
                >
                    Cancelar
                </button>

                <button
                    type="button"
                    class="btn btn-danger cf-confirm-accept"
                    id="cf-confirm-accept"
                >
                    Confirmar
                </button>

            </div>

        </div>

    </div>
</div>