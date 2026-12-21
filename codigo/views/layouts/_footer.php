<?php

declare(strict_types=1);

/** @var yii\web\View $this */

use yii\helpers\Html;

?>
<footer id="footer" class="mt-auto py-3 bg-body-tertiary border-top">
    <div class="container">
        <div class="row align-items-center gy-2 text-body-secondary small">
            <div class="col-md-6 text-center text-md-start">
                &copy; <?= Html::encode(Yii::$app->name) ?> <?= date('Y') ?>
                &middot; Gestión de finanzas personales y compartidas
            </div>
            <div class="col-md-6 text-center text-md-end d-flex justify-content-center justify-content-md-end gap-3 flex-wrap">
                <?= Html::a('Inicio', ['/site/index'], ['class' => 'text-body-secondary text-decoration-none']) ?>
                <?= Html::a('Consejos', ['/consejo/publicos'], ['class' => 'text-body-secondary text-decoration-none']) ?>
                <?= Html::a('Simulador', ['/presupuesto/simulador'], ['class' => 'text-body-secondary text-decoration-none']) ?>
            </div>
        </div>
    </div>
</footer>
