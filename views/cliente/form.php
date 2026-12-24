<?php

use app\assets\AppAsset;
use app\common\util\EnvioUnico;
use app\common\util\Util;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Cliente $model */
/** @var bool $paraEncomenda */

$novo = $model->isNewRecord;
$this->title = $novo ? 'Novo cliente' : 'Corrigir cliente';
$voltar = $paraEncomenda ? ['/encomenda/create'] : ($novo ? ['index'] : ['view', 'id' => $model->id]);
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?php $form = ActiveForm::begin(['enableClientValidation' => false]); ?>
    <?= $form->errorSummary($model, ['header' => '<p>Falta ajustar:</p>']) ?>
    <?= EnvioUnico::campo() ?>
    <?= $form->field($model, 'nome')->textInput(['maxlength' => true, 'autocomplete' => 'off']) ?>
    <?= $form->field($model, 'telefone')->input('tel', [
        'autocomplete' => 'off',
        'maxlength' => 15,
        'class' => 'form-control js-telefone',
        'placeholder' => '(11) 98888-7777',
        // Depois de um erro fica como foi digitado.
        'value' => $model->hasErrors('telefone') ? $model->telefone : Util::formatTelefone($model->telefone),
    ]) ?>
    <?= $form->field($model, 'endereco')->textInput(['maxlength' => true, 'autocomplete' => 'off']) ?>
    <?= $form->field($model, 'observacao')->textarea(['maxlength' => true, 'rows' => 3]) ?>
    <div class="d-grid gap-2">
        <?= Html::submitButton('Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Cancelar', $voltar, ['class' => 'btn btn-link']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php AppAsset::script($this, 'cliente/js/_telefone'); ?>
