<?php

use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Etiqueta $model */

$colorSeguro = $model->getColorSeguro();

$r = hexdec(substr($colorSeguro, 1, 2)) / 255;
$g = hexdec(substr($colorSeguro, 3, 2)) / 255;
$b = hexdec(substr($colorSeguro, 5, 2)) / 255;
$lin = static function (float $c): float {
    return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
};
$luminancia = 0.2126 * $lin($r) + 0.7152 * $lin($g) + 0.0722 * $lin($b);
$colorTextoPill = $luminancia > 0.225 ? '#172b25' : '#ffffff';

$this->registerCss(<<<'CSS'
#main .cf-etiqueta-ui .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: var(--cf-ui-surface);
    --bs-btn-border-color: #b7c6bf;
    --bs-btn-hover-color: var(--cf-ui-text);
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #8ea39a;
    --bs-btn-active-color: var(--cf-ui-text);
    --bs-btn-active-bg: #dfeae5;
    --bs-btn-active-border-color: #7c9489;
    --bs-btn-focus-shadow-rgb: 31, 111, 92;
}
[data-bs-theme="dark"] #main .cf-etiqueta-ui .btn-outline-secondary {
    --bs-btn-color: var(--cf-ui-text);
    --bs-btn-bg: rgba(255, 255, 255, .04);
    --bs-btn-border-color: #5b7268;
    --bs-btn-hover-color: #fff;
    --bs-btn-hover-bg: var(--cf-ui-hover);
    --bs-btn-hover-border-color: #7e9a8e;
    --bs-btn-active-color: #fff;
    --bs-btn-active-bg: #324a40;
    --bs-btn-active-border-color: #8fad9f;
}
#main .cf-etiqueta-ui .form-control-color {
    min-height: 42px;
    padding: .35rem;
}
#main .cf-etiqueta-ui .form-check-input:checked {
    background-color: var(--cf-ui-brand);
    border-color: var(--cf-ui-brand);
}
#main .cf-etiqueta-ui .cf-etiqueta-pill {
    font-weight: 600;
    box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .14);
}
[data-bs-theme="dark"] #main .cf-etiqueta-ui .cf-etiqueta-pill {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .18);
}
#main .cf-etiqueta-ui .cf-etiqueta-hex {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    padding: .2rem .55rem;
    border-radius: 999px;
    background-color: var(--cf-ui-surface);
    border: 1px solid var(--cf-ui-border);
    color: var(--cf-ui-text);
    font-size: .82rem;
}
#main .cf-etiqueta-ui .cf-etiqueta-hex code {
    color: inherit;
    font-size: inherit;
    font-weight: 600;
}
#main .cf-etiqueta-ui .cf-etiqueta-dot {
    display: inline-block;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    flex-shrink: 0;
    box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .2);
}
[data-bs-theme="dark"] #main .cf-etiqueta-ui .cf-etiqueta-dot {
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .28);
}
CSS, [], 'cf-etiqueta-ui-form');
?>
<div class="etiqueta-form cf-entity-form">

    <?php $form = ActiveForm::begin(); ?>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/>
                    <circle cx="7.5" cy="7.5" r="1.3"/>
                </svg>
            </span>
            <div>
                <h2 class="cf-form-section-title">Datos de la etiqueta</h2>
                <p class="cf-form-section-description">Define un nombre corto y una descripción opcional para orientar su uso.</p>
            </div>
        </div>

        <?= $form->field($model, 'nombre')->textInput([
            'maxlength' => true,
            'autofocus' => $model->isNewRecord,
            'placeholder' => 'Ej.: viaje, regalo, deducible…',
        ]) ?>

        <?= $form->field($model, 'descripcion')->textarea([
            'rows' => 3,
            'placeholder' => 'Descripción breve sobre cuándo utilizar esta etiqueta…',
        ]) ?>
    </section>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"/>
                    <circle cx="8" cy="10" r="1.2" fill="currentColor"/>
                    <circle cx="12" cy="7.5" r="1.2" fill="currentColor"/>
                    <circle cx="16" cy="10" r="1.2" fill="currentColor"/>
                    <path d="M12 21a3 3 0 0 1 0-6h2a3 3 0 0 0 3-3"/>
                </svg>
            </span>
            <div>
                <h2 class="cf-form-section-title">Apariencia</h2>
                <p class="cf-form-section-description">Color hexadecimal con el que se mostrará la etiqueta en listados y movimientos.</p>
            </div>
        </div>

        <div class="row g-3 align-items-start">
            <div class="col-sm-5 col-md-4 col-lg-3">
                <?= $form->field($model, 'color')->input('color', [
                    'class' => 'form-control form-control-color w-100',
                    'value' => $colorSeguro,
                    'title' => 'Elegir color de la etiqueta',
                ]) ?>
            </div>
            <div class="col-sm-7 col-md-8 col-lg-9">
                <div class="cf-form-state mt-sm-4">
                    <div class="small text-body-secondary mb-2">Vista previa de la insignia</div>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="cf-etiqueta-hex">
                            <span id="cf-etiqueta-preview-dot" class="cf-etiqueta-dot" style="background-color:<?= Html::encode($colorSeguro) ?>" aria-hidden="true"></span>
                            <code id="cf-etiqueta-preview-hex"><?= Html::encode($colorSeguro) ?></code>
                        </span>
                        <span id="cf-etiqueta-preview-pill" class="etiqueta-color cf-etiqueta-pill" style="background-color:<?= Html::encode($colorSeguro) ?>;color:<?= $colorTextoPill ?>;">
                            #<?= Html::encode($model->nombre ?: 'etiqueta') ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="cf-form-section">
        <div class="cf-form-section-header">
            <span class="cf-form-section-icon" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="7" width="20" height="10" rx="5"/>
                    <circle cx="16" cy="12" r="3" fill="currentColor"/>
                </svg>
            </span>
            <div>
                <h2 class="cf-form-section-title">Estado de revisión</h2>
                <p class="cf-form-section-description">Marca la etiqueta como revisada para que esté disponible por defecto al crear movimientos.</p>
            </div>
        </div>

        <div class="cf-form-state">
            <?= $form->field($model, 'revisada')->checkbox() ?>
        </div>
    </section>

    <div class="cf-form-actions">
        <?= Html::a(
            'Cancelar',
            $model->isNewRecord ? ['index'] : ['view', 'id' => $model->id],
            ['class' => 'btn btn-outline-secondary']
        ) ?>
        <?= Html::submitButton('Guardar', ['class' => 'btn btn-finanzas']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>
<?php
$idColor = Html::getInputId($model, 'color');
$idNombre = Html::getInputId($model, 'nombre');
$this->registerJs(<<<JS
(function () {
    const inputColor = document.getElementById('{$idColor}');
    const inputNombre = document.getElementById('{$idNombre}');
    const dot = document.getElementById('cf-etiqueta-preview-dot');
    const hexEl = document.getElementById('cf-etiqueta-preview-hex');
    const pill = document.getElementById('cf-etiqueta-preview-pill');
    if (!inputColor || !dot || !hexEl || !pill) {
        return;
    }
    const lin = (c) => (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
    const actualizar = () => {
        const hex = /^#[0-9a-f]{6}$/i.test(inputColor.value) ? inputColor.value.toLowerCase() : '#6c757d';
        const r = parseInt(hex.slice(1, 3), 16) / 255;
        const g = parseInt(hex.slice(3, 5), 16) / 255;
        const b = parseInt(hex.slice(5, 7), 16) / 255;
        const lum = 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
        dot.style.backgroundColor = hex;
        hexEl.textContent = hex;
        pill.style.backgroundColor = hex;
        pill.style.color = lum > 0.225 ? '#172b25' : '#ffffff';
        if (inputNombre) {
            const nombre = inputNombre.value.trim();
            pill.textContent = '#' + (nombre !== '' ? nombre : 'etiqueta');
        }
    };
    inputColor.addEventListener('input', actualizar);
    if (inputNombre) {
        inputNombre.addEventListener('input', actualizar);
    }
})();
JS);
?>
