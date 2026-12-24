<?php

use app\assets\AppAsset;
use app\models\MovimentoForm;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Json;

/** @var yii\web\View $this */
/** @var app\models\CompraForm $model */

$corrigindo = $model->movimento !== null;
$this->title = $corrigindo ? 'Corrigir compra' : 'Comprei';
// Pacotes é o padrão; o total direto só quando foi assim que se digitou ou gravou.
$emPacotes = (string) $model->cada !== '' || ((string) $model->quantidade === '' && $model->pacotes !== '');
if ($emPacotes && (string) $model->pacotes === '') {
    $model->pacotes = 1;
}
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

    <?php if (!$corrigindo): ?>
        <p><?= Html::a('Cadastrar ingrediente novo', ['/ingrediente/create', 'voltar' => 'comprei']) ?></p>
    <?php endif; ?>

    <p class="js-ultima" hidden><button type="button" class="btn btn-outline-primary w-100 js-repetir"></button></p>

    <div class="row g-2">
        <div class="col-7 js-direto"<?= $emPacotes ? ' hidden' : '' ?>>
            <?= $form->field($model, 'quantidade')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'class' => 'form-control js-quantidade']) ?>
        </div>
        <div class="col-6 js-pacotes"<?= $emPacotes ? '' : ' hidden' ?>>
            <?= $form->field($model, 'pacotes')->textInput(['inputmode' => 'numeric', 'autocomplete' => 'off', 'class' => 'form-control js-n']) ?>
        </div>
        <div class="col-6 js-pacotes"<?= $emPacotes ? '' : ' hidden' ?>>
            <?= $form->field($model, 'cada')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'class' => 'form-control js-cada']) ?>
        </div>
        <div class="col-5">
            <?= $form->field($model, 'unidade')->dropDownList(MovimentoForm::MEDIDAS, ['class' => 'form-select js-unidade']) ?>
        </div>
    </div>
    <p class="item-conversao js-conversao" aria-live="polite" hidden></p>
    <button type="button" class="btn btn-link p-0 mb-3 js-alternar"><?= $emPacotes ? 'Digitar o total de uma vez' : 'Comprei em pacotes' ?></button>

    <?= $this->render('_confirmar', ['form' => $form, 'model' => $model]) ?>

    <?php // Depois de um erro o total volta com vírgula, como foi digitado. ?>
    <?= $form->field($model, 'total')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off', 'value' => \app\common\util\Util::paraCampo($model->total)]) ?>
    <?= $form->field($model, 'ja_tinha')->checkbox() ?>
    <?= $this->render('_data', ['form' => $form, 'model' => $model]) ?>

    <div class="d-grid gap-2">
        <?= Html::submitButton($corrigindo ? 'Salvar correção' : 'Salvar', ['class' => 'btn btn-primary btn-lg']) ?>
        <?php if (!$corrigindo): ?>
            <?= Html::submitButton('Salvar e lançar outro', ['class' => 'btn btn-outline-primary', 'name' => 'outro', 'value' => 1]) ?>
        <?php endif; ?>
        <?= Html::a('Cancelar', $corrigindo ? ['/lancamento/index'] : ['/ingrediente/index'], ['class' => 'btn btn-link']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<?php AppAsset::script($this, 'movimentacao-estoque/js/movimento'); ?>
