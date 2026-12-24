<?php

use app\assets\AppAsset;
use app\common\util\EnvioUnico;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\VenderForm $model */

$corrigindo = $model->venda !== null;
$this->title = ($corrigindo ? 'Corrigir: ' : '') . ($model->perda ? 'Não vendeu' : 'Vendi');

[$opcoes, $atributos] = $model->getOpcoesDeReceita();
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>

    <?php if ($opcoes === []): ?>
        <p>Não há nada pronto. Registre antes o que fez.</p>
        <div class="d-grid gap-2">
            <?= Html::a('Fiz', ['/receita/fazer'], ['class' => 'btn btn-primary btn-lg']) ?>
            <?= Html::a('Voltar', ['/venda/index'], ['class' => 'btn btn-link']) ?>
        </div>
    <?php else: ?>
        <?php $form = ActiveForm::begin(['id' => 'form-vender', 'enableClientValidation' => false]); ?>
        <?= $form->errorSummary($model, ['header' => '<p>Falta ajustar:</p>']) ?>
        <?= EnvioUnico::campo() ?>
        <?php if ($model->hasErrors('quantidade')): ?>
            <?= Html::a('Registrar o que fiz', ['/receita/fazer', 'id' => $model->id_receita], ['class' => 'btn btn-outline-primary w-100 mb-3']) ?>
        <?php endif; ?>

        <?= $form->field($model, 'id_receita')->dropDownList($opcoes, ['options' => $atributos, 'class' => 'form-select js-receita']) ?>
        <?= $form->field($model, 'quantidade')->textInput(['inputmode' => 'numeric', 'autocomplete' => 'off', 'class' => 'form-control js-quantidade']) ?>

        <?php if (!$model->perda): ?>
            <?= $form->field($model, 'total')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'class' => 'form-control js-total']) ?>
            <p class="item-conversao js-sugestao" aria-live="polite" hidden></p>
            <?= $form->field($model, 'recebido')->checkbox() ?>
            <?= $this->render('//cliente/_campo', ['form' => $form, 'model' => $model]) ?>
        <?php endif; ?>
        <?= $this->render('//movimentacao-estoque/_data', ['form' => $form, 'model' => $model]) ?>

        <div class="d-grid gap-2">
            <?= Html::submitButton('Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
            <?= Html::a('Cancelar', $corrigindo ? ['/lancamento/index'] : ['/venda/index'], ['class' => 'btn btn-link']) ?>
        </div>
        <?php ActiveForm::end(); ?>
    <?php endif; ?>
</div>

<?php AppAsset::script($this, 'venda/js/create'); ?>
