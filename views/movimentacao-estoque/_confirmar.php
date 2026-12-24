<?php

/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\MovimentoForm $model */
?>
<?php if ($model->exagero !== null): ?>
    <?= $form->field($model, 'confirmado')->checkbox(['value' => $model->exagero, 'uncheck' => null, 'label' => 'Está certo, é isso mesmo']) ?>
<?php endif; ?>
