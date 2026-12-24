<?php

/** @var yii\bootstrap5\ActiveForm $form */
/** @var yii\base\Model $model */

$hoje = date('Y-m-d');
$outroDia = $model->data && $model->data !== $hoje;
$rotulo = $outroDia ? date('d/m/Y', strtotime($model->data)) : 'hoje';
?>

<details class="mb-3"<?= $outroDia || $model->hasErrors('data') ? ' open' : '' ?>>
    <summary>Data: <?= $rotulo ?> (mudar)</summary>
    <?= $form->field($model, 'data')->input('date', ['value' => $model->data ?: $hoje, 'max' => $hoje])->label(false) ?>
</details>
