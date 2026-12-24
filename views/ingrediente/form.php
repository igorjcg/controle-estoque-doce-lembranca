<?php

use app\common\util\Util;
use app\models\UnidadeMedida;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Ingrediente $model */

$this->title = $model->isNewRecord ? 'Novo ingrediente' : 'Editar ' . $model->getOldAttribute('nome');
$rotulos = ['g' => 'Gramas ou kg', 'ml' => 'Ml ou litros', 'un' => 'Unidades'];
$unidades = [];
foreach (UnidadeMedida::find()->orderBy(['id' => SORT_ASC])->all() as $u) {
    $unidades[$u->id] = $rotulos[$u->sigla] ?? $u->nome;
}
$minimo = $model->estoque_minimo_alerta;
if (is_numeric($minimo)) {
    $minimo = (float) $minimo > 0 ? Util::formatDecimalTrimmed((float) $minimo, 3, ',', '') : '';
}
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?php $form = ActiveForm::begin(['enableClientValidation' => false]); ?>
    <?= $form->errorSummary($model, ['header' => '<p>Falta ajustar:</p>']) ?>
    <?= \app\common\util\EnvioUnico::campo() ?>
    <?= $form->field($model, 'nome')->textInput(['maxlength' => true, 'autocomplete' => 'off']) ?>
    <?= $form->field($model, 'id_unidade_medida')->dropDownList($unidades) ?>
    <?= $form->field($model, 'estoque_minimo_alerta')->textInput(['inputmode' => 'decimal', 'value' => $minimo])
        ->hint('Em gramas, ml ou unidades. Deixe vazio para não avisar.') ?>

    <div class="d-grid gap-2">
        <?= Html::submitButton('Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Cancelar', Yii::$app->request->get('voltar') === 'comprei'
            ? ['/movimentacao-estoque/entrada']
            : ($model->isNewRecord ? ['index'] : ['view', 'id' => $model->id]), ['class' => 'btn btn-link']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
