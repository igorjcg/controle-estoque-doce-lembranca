<?php

use app\models\ContagemForm;
use app\models\MovimentoForm;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Ingrediente $model */
/** @var app\models\ContagemForm|null $contagem */

$this->title = $model->nome;
$contagem ??= new ContagemForm(['ingrediente' => $model]);
$sigla = $model->unidadeMedida->sigla;
// Só as medidas que servem para este ingrediente.
$medidas = array_filter(MovimentoForm::MEDIDAS, static fn($m) => MovimentoForm::medidas()[$m][0] === $sigla, ARRAY_FILTER_USE_KEY) ?: [$sigla => $sigla];
$saldo = round($model->getEstoqueAtual(), 3);
$minimo = (float) $model->estoque_minimo_alerta;
?>

<div class="tela-simples">
    <h1 class="mb-2"><?= Html::encode($this->title) ?></h1>

    <div class="custo-receita">
        <p class="custo-total">Tem <?= Html::encode($model->getEstoqueAtualComUnidadeFormatado()) ?></p>
        <?php if ($saldo < 0): ?>
            <p class="custo-falta">Abaixo de zero: faltou lançar compra? Toque em Comprei ou conte o que tem.</p>
        <?php elseif ($model->isEstoqueBaixo()): ?>
            <p class="custo-falta">Está acabando.</p>
        <?php endif; ?>
        <p>
            <?= (float) $model->custo_medio > 0 ? 'Custa ' . Html::encode($model->getCustoFormatado()) . '.' : 'Ainda sem preço: ele aparece quando você registrar uma compra.' ?>
            <?= $minimo > 0 ? 'Avisa quando tiver menos de ' . Html::encode($model->getEstoqueMinimoAlertaComUnidadeFormatado()) . '.' : '' ?>
        </p>
    </div>

    <section class="moldura mb-3">
        <?php $form = ActiveForm::begin(['action' => ['/movimentacao-estoque/contar', 'id' => $model->id], 'enableClientValidation' => false]); ?>
        <?= $form->errorSummary($contagem, ['header' => '<p>Falta ajustar:</p>']) ?>
        <?= \app\common\util\EnvioUnico::campo() ?>
        <div class="row g-2">
            <div class="col-7"><?= $form->field($contagem, 'quantidade')->textInput(['inputmode' => 'decimal', 'autocomplete' => 'off']) ?></div>
            <div class="col-5"><?= $form->field($contagem, 'unidade')->dropDownList($medidas) ?></div>
        </div>
        <?= $this->render('//movimentacao-estoque/_confirmar', ['form' => $form, 'model' => $contagem]) ?>
        <?= Html::submitButton('Guardar contagem', ['class' => 'btn btn-primary w-100']) ?>
        <?php ActiveForm::end(); ?>
    </section>

    <div class="d-grid gap-2">
        <?= Html::a('Comprei', ['/movimentacao-estoque/entrada', 'nome' => $model->nome], ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::a('Usei / Estragou', ['/movimentacao-estoque/saida', 'nome' => $model->nome], ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::a('Mudar nome ou aviso', ['/ingrediente/update', 'id' => $model->id], ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::a('Voltar', ['/ingrediente/index'], ['class' => 'btn btn-secondary']) ?>
        <?= $this->render('_botao_excluir', ['ingrediente' => $model]) ?>
    </div>
</div>
