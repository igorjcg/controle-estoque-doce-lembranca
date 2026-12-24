<?php

use app\assets\AppAsset;
use app\common\util\EnvioUnico;
use app\common\util\Util;
use app\models\Cliente;
use app\models\Receita;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\EncomendaForm $model */

$nova = $model->encomenda->isNewRecord;
$this->title = $nova ? 'Nova encomenda' : 'Corrigir encomenda';
$clientes = Cliente::find()->select(['nome', 'id'])->orderBy(['nome' => SORT_ASC])->indexBy('id')->column();
$receitas = Receita::find()->select(['nome', 'id'])->orderBy(['nome' => SORT_ASC])->indexBy('id')->column();
$excluir = 'Excluir esta encomenda?' . ((float) $model->encomenda->sinal > 0 ? ' O sinal sai do caixa.' : '');
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?php $form = ActiveForm::begin(['id' => 'form-encomenda', 'enableClientValidation' => false]); ?>
    <?= $form->errorSummary($model, ['header' => '<p>Falta ajustar:</p>']) ?>
    <?= EnvioUnico::campo() ?>
    <?= $form->field($model, 'id_cliente')->dropDownList($clientes, ['prompt' => 'Escolha']) ?>
    <?php if ($nova): ?>
        <p><?= Html::a('Cadastrar cliente novo', ['/cliente/create', 'voltar' => 'encomenda']) ?></p>
    <?php endif; ?>
    <?= $form->field($model, 'id_receita')->dropDownList($receitas, ['prompt' => 'Escolha']) ?>
    <?= $form->field($model, 'quantidade')->textInput(['inputmode' => 'numeric', 'autocomplete' => 'off']) ?>
    <?= $form->field($model, 'data_entrega')->input('date') ?>
    <?= $form->field($model, 'valor')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'value' => Util::paraCampo($model->valor)]) ?>
    <?= $form->field($model, 'tem_sinal')->checkbox(['class' => 'form-check-input js-tem-sinal']) ?>
    <div class="js-sinal">
        <?= $form->field($model, 'sinal')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'value' => Util::paraCampo($model->sinal)]) ?>
        <?= $form->field($model, 'sinal_data')->input('date') ?>
    </div>
    <div class="d-grid gap-2">
        <?= Html::submitButton('Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>
        <?php if (!$nova): ?>
            <?= Html::a('Excluir', ['delete', 'id' => $model->encomenda->id], [
                'class' => 'btn btn-link text-danger',
                'data' => ['method' => 'post', 'confirm' => $excluir],
            ]) ?>
        <?php endif; ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php AppAsset::script($this, 'encomenda/js/form'); ?>
