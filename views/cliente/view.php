<?php

use app\common\util\Util;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Cliente $model */
/** @var app\models\Encomenda[] $encomendas */
/** @var app\models\Venda[] $vendas */

$this->title = $model->nome;
$divida = $model->getDivida();
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>

    <section class="moldura mb-3">
        <h2><?= $divida > 0 ? 'Deve ' . Util::formatMoeda($divida) : 'Não deve nada' ?></h2>
        <?php foreach (['Telefone' => Util::formatTelefone($model->telefone), 'Endereço' => $model->endereco, 'Anotações' => $model->observacao] as $rotulo => $valor): ?>
            <?php if ((string) $valor !== ''): ?>
                <p class="mb-1"><strong><?= $rotulo ?>:</strong> <?= Html::encode($valor) ?></p>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>

    <?php if ($encomendas !== []): ?>
        <section class="moldura mb-3">
            <h2>Para entregar</h2>
            <ul class="consumo">
                <?php foreach ($encomendas as $e): ?>
                    <li>
                        <span><?= date('d/m', strtotime($e->data_entrega)) ?> · <?= Util::formatDecimalTrimmed((float) $e->quantidade) ?> de <?= Html::encode($e->receita->nome ?? 'receita excluída') ?></span>
                        <span><?= Util::formatMoeda((float) $e->valor) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?= Html::a('Ver encomendas', ['/encomenda/index'], ['class' => 'btn btn-link']) ?>
        </section>
    <?php endif; ?>

    <?php if ($vendas !== []): ?>
        <section class="moldura mb-3">
            <h2>Últimas compras</h2>
            <?php foreach ($vendas as $v): ?>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span><?= date('d/m', strtotime($v->data)) ?> · <?= Util::formatDecimalTrimmed((float) $v->quantidade) ?> de <?= Html::encode($v->getNomeReceita()) ?>: <?= Util::formatMoeda((float) $v->valor) ?><?= $v->recebido ? '' : ' · falta ' . Util::formatMoeda($v->getValorSemSinal()) ?></span>
                    <?php if (!$v->recebido): ?>
                        <?= Html::a('Recebi', ['/venda/receber', 'id' => $v->id], ['class' => 'btn btn-outline-primary', 'data-method' => 'post']) ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <div class="d-grid gap-2">
        <?= Html::a('Corrigir', ['update', 'id' => $model->id], ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::a('Voltar', ['index'], ['class' => 'btn btn-link']) ?>
        <?= Html::a('Excluir', ['delete', 'id' => $model->id], [
            'class' => 'btn btn-link text-danger',
            'data' => ['method' => 'post', 'confirm' => "Excluir {$model->nome}? As vendas continuam guardadas."],
        ]) ?>
    </div>
</div>
