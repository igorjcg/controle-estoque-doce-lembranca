<?php

use app\common\util\Util;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Gasto $model */

$this->title = $model->isNewRecord ? 'Anotar gasto' : 'Corrigir gasto';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?php $form = ActiveForm::begin(['enableClientValidation' => false]); ?>
    <?= $form->errorSummary($model, ['header' => '<p>Falta ajustar:</p>']) ?>
    <?= \app\common\util\EnvioUnico::campo() ?>
    <?= $form->field($model, 'descricao')->textInput(['maxlength' => true, 'autocomplete' => 'off']) ?>
    <?= $form->field($model, 'valor')->textInput(['inputmode' => 'decimal', 'value' => Util::paraCampo($model->valor)]) ?>
    <?= $form->field($model, 'data')->input('date', ['value' => $model->data ?: date('Y-m-d'), 'max' => date('Y-m-d')]) ?>
    <div class="d-grid gap-2">
        <?= Html::submitButton('Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>
        <?php if (!$model->isNewRecord): ?>
            <?= Html::a('Excluir', ['delete', 'id' => $model->id], [
                'class' => 'btn btn-link text-danger',
                'data' => ['method' => 'post', 'confirm' => 'Excluir este gasto? O valor sai das contas do mês.'],
            ]) ?>
        <?php endif; ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
