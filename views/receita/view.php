<?php

use app\common\util\Util;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Receita $model */

$this->title = $model->nome;

$custo = $model->getCustoDetalhado();
$saem = (float) $model->rendimento;
?>

<div class="receita-view">
    <h1 class="mb-2"><?= Html::encode($this->title) ?></h1>

    <div class="custo-receita">
        <?php if ($custo['total'] > 0 && $custo['faltam'] === []): ?>
            <p class="custo-total">Custa <?= Util::formatMoeda($custo['total']) ?><?= $saem > 0 ? ' · ' . Util::formatMoeda($custo['total'] / $saem) . ' cada' : '' ?></p>
        <?php endif; ?>
        <?php if ($custo['faltam'] !== []): ?>
            <p class="custo-falta">Custo incompleto: falta o preço de <?= Html::encode(implode(', ', $custo['faltam'])) ?>.<?= $custo['total'] > 0 ? ' O resto soma ' . Util::formatMoeda($custo['total']) . '.' : '' ?></p>
        <?php endif; ?>
        <?php if ($saem > 0): ?>
            <p>Saem <?= Util::formatDecimalTrimmed($saem) ?><?= $model->preco === null ? '' : ', vendidos a ' . Util::formatMoeda((float) $model->preco) . ' cada' ?>.</p>
        <?php endif; ?>
    </div>

    <section class="moldura mb-3">
        <h2>Ingredientes</h2>
        <ul class="consumo">
            <?php foreach ($model->receitaIngredientes as $item): ?>
                <li>
                    <span>
                        <?= Html::encode($item->ingrediente->nome ?? '-') ?>
                        <?php if ($item->anotacao): ?><small class="d-block text-muted"><?= Html::encode($item->anotacao) ?></small><?php endif; ?>
                    </span>
                    <span><?= $item->quantidade === null ? 'a gosto' : Html::encode(Util::formatQuantidadeComUnidade((float) $item->quantidade, $item->unidadeMedida->sigla ?? null)) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <?php if ($model->descricao): ?>
        <section class="moldura mb-3">
            <h2>Modo de preparo</h2>
            <p class="mb-0"><?= nl2br(Html::encode($model->descricao)) ?></p>
        </section>
    <?php endif; ?>

    <div class="d-grid gap-2">
        <?= Html::a('Fiz essa receita', ['fazer', 'id' => $model->id], ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Editar', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::a('Voltar', ['index'], ['class' => 'btn btn-secondary']) ?>
        <?= Html::a('Excluir receita', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-link text-danger',
            'data' => ['confirm' => 'Excluir a receita ' . $model->nome . '? Ela some das listas. O que já foi feito e vendido com ela continua no caixa.', 'method' => 'post'],
        ]) ?>
    </div>
</div>
