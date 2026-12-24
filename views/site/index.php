<?php

use app\assets\AppAsset;
use app\common\util\Util;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Ingrediente[] $acabando */
/** @var bool $faltaEncomenda */
/** @var array<int, array{id: int, titulo: string, dia: string, situacao: string}> $chegando */
/** @var array{vendas: float, compras: float, sobrou: float} $mes */

$this->title = 'Início';
?>

<div class="tela-simples">
    <h1 class="mb-3">O que você quer anotar?</h1>
    <div class="d-grid gap-3 mb-4">
        <?= Html::a('Comprei', ['/movimentacao-estoque/entrada'], ['class' => 'btn btn-primary btn-lg py-3']) ?>
        <?= Html::a('Fiz', ['/receita/fazer'], ['class' => 'btn btn-primary btn-lg py-3']) ?>
        <?= Html::a('Vendi', ['/venda/create'], ['class' => 'btn btn-primary btn-lg py-3']) ?>
    </div>

    <?php if ($chegando !== []): ?>
        <section class="moldura mb-3 js-chegando" data-hoje="<?= date('Y-m-d') ?>">
            <h2>Encomendas chegando</h2>
            <ul class="consumo">
                <?php foreach ($chegando as $encomenda): ?>
                    <li class="align-items-center js-encomenda" data-id="<?= $encomenda['id'] ?>">
                        <div class="me-auto">
                            <?= Html::a(Html::encode($encomenda['titulo']), ['/encomenda/index']) ?>
                            <small class="d-block text-muted"><?= Html::encode($encomenda['situacao']) ?></small>
                        </div>
                        <span class="text-nowrap"><?= Html::encode($encomenda['dia']) ?></span>
                        <button type="button" class="btn-close p-3 js-fechar" aria-label="Fechar por hoje: <?= Html::encode($encomenda['titulo']) ?>"></button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php AppAsset::script($this, 'site/js/index'); ?>
    <?php endif; ?>

    <?php if ($faltaEncomenda): ?>
        <p class="alert alert-warning">
            <?= Html::a('Faltam ingredientes para as encomendas', ['/encomenda/index'], ['class' => 'alert-link']) ?>
        </p>
    <?php endif; ?>

    <?php if ($acabando !== []): ?>
        <section class="moldura mb-3" role="alert">
            <h2>Está acabando</h2>
            <ul class="consumo">
                <?php foreach ($acabando as $ingrediente): ?>
                    <li>
                        <?= Html::a(Html::encode($ingrediente->nome), ['/ingrediente/view', 'id' => $ingrediente->id]) ?>
                        <span>tem <?= Html::encode($ingrediente->getEstoqueAtualComUnidadeFormatado()) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <p class="text-center">
        Neste mês: vendeu <strong><?= Util::formatMoeda($mes['vendas']) ?></strong>,
        comprou <strong><?= Util::formatMoeda($mes['compras']) ?></strong>,
        sobrou <strong><?= Util::formatMoeda($mes['sobrou']) ?></strong>.
    </p>
</div>
