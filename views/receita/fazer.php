<?php

use app\assets\AppAsset;
use app\common\util\EnvioUnico;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var app\models\FazerForm $model */

$receita = $model->receita;
$corrigindo = Yii::$app->controller->action->id === 'corrigir';
$this->title = ($corrigindo ? 'Corrigir: ' : '') . 'Fiz ' . $receita->nome;
$porReceita = (float) $receita->rendimento;

$itens = $model->getItensDaTela();
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>

    <?php $form = ActiveForm::begin([
        'id' => 'form-fazer',
        'enableClientValidation' => false,
        'options' => ['data-consumo' => Json::encode($itens), 'data-por-receita' => $porReceita],
    ]); ?>
    <?= $form->errorSummary($model, ['header' => '<p>Falta ajustar:</p>']) ?>
    <?= EnvioUnico::campo() ?>

    <?php if ($model->emFalta): ?>
        <div class="d-grid gap-2 mb-3">
            <?php foreach ($model->emFalta as $ingrediente): ?>
                <div class="btn-group">
                    <?= Html::a('Comprei ' . Html::encode($ingrediente->nome), ['/movimentacao-estoque/entrada', 'nome' => $ingrediente->nome], ['class' => 'btn btn-outline-primary']) ?>
                    <?= Html::a('Contei', ['/ingrediente/view', 'id' => $ingrediente->id], ['class' => 'btn btn-outline-primary flex-grow-0']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= $form->field($model, 'vezes')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'class' => 'form-control js-vezes'])
        ->hint('Meia receita é 0,5.') ?>
    <?= $form->field($model, 'sairam')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'class' => 'form-control js-sairam']) ?>
    <p class="item-conversao js-previsto" aria-live="polite" hidden></p>
    <?= $this->render('//movimentacao-estoque/_data', ['form' => $form, 'model' => $model]) ?>

    <section class="moldura mb-3">
        <h2>Vai sair do estoque</h2>
        <ul class="consumo js-consumo" aria-live="polite"></ul>
    </section>

    <div class="d-grid gap-2">
        <?= Html::submitButton('Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Cancelar', $corrigindo ? ['/lancamento/index'] : ['/receita/view', 'id' => $receita->id], ['class' => 'btn btn-link']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php AppAsset::script($this, 'receita/js/tela_fazer'); ?>
