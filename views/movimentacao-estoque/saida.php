<?php

use app\assets\AppAsset;
use app\models\MovimentoForm;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var app\models\BaixaForm $model */

$corrigindo = $model->movimento !== null;
$this->title = $corrigindo ? 'Corrigir saída' : 'Usei / Estragou';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>

    <?php $form = ActiveForm::begin([
        'id' => 'form-movimento',
        'enableClientValidation' => false,
        'options' => ['data-ingredientes' => Json::encode(MovimentoForm::getIngredientesDaTela())],
    ]); ?>
    <?= $form->errorSummary($model, ['header' => '<p>Falta ajustar:</p>']) ?>
    <?= \app\common\util\EnvioUnico::campo() ?>
    <?= $this->render('_campos', ['form' => $form, 'model' => $model]) ?>

    <?= $form->field($model, 'motivo')->radioList(\app\models\BaixaForm::MOTIVOS) ?>

    <div class="row g-2">
        <div class="col-7">
            <?= $form->field($model, 'quantidade')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'class' => 'form-control js-quantidade'])->label('Quanto saiu?') ?>
        </div>
        <div class="col-5">
            <?= $form->field($model, 'unidade')->dropDownList(MovimentoForm::MEDIDAS, ['class' => 'form-select js-unidade']) ?>
        </div>
    </div>
    <p class="item-conversao js-conversao" aria-live="polite" hidden></p>
    <?= $this->render('_data', ['form' => $form, 'model' => $model]) ?>

    <div class="d-grid gap-2">
        <?= Html::submitButton('Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Cancelar', $corrigindo ? ['/lancamento/index'] : ['/ingrediente/index'], ['class' => 'btn btn-link']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php AppAsset::script($this, 'movimentacao-estoque/js/movimento'); ?>
