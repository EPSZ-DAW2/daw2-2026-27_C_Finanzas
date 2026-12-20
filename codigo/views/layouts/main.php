<?php

declare(strict_types=1);

/** @var yii\web\View $this */
/** @var string $content */

use app\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\helpers\Html;

$esInvitado = Yii::$app->user->isGuest;

$this->render('_head');
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>" data-bs-theme="light">
<head>
    <?php $this->head() ?>
    <title><?= Html::encode($this->title) ?></title>
</head>

<body class="d-flex flex-column min-vh-100 <?= $esInvitado ? 'cf-public' : 'cf-private' ?>">
<?php $this->beginBody() ?>

<?= $this->render('_header') ?>

<div class="cf-shell flex-grow-1">

    <?php if (!$esInvitado): ?>
        <?= $this->render('_sidebar') ?>
    <?php endif ?>

    <div class="cf-workspace d-flex flex-column">

        <main id="main" class="flex-grow-1 d-flex flex-column" role="main">

            <div class="container">

                <?php if (!empty($this->params['breadcrumbs'])): ?>
                    <?= Breadcrumbs::widget([
                        'links' => $this->params['breadcrumbs'],
                    ]) ?>
                <?php endif ?>

                <?php // C1: aviso cuando el sysadmin actúa como otro usuario ?>
                <?= \app\widgets\ActuarComoAviso::widget() ?>

                <?= Alert::widget() ?>

                <?= $content ?>

            </div>

        </main>

        <?= $this->render('_footer') ?>

    </div>

</div>

<?php
// C1 - Unificación visual: componente común de confirmación.
// Se sitúa fuera del layout para evitar conflictos de superposición.
?>
<?= $this->render('_confirm') ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage() ?>