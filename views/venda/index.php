<?php

use app\common\util\Util;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var \DateTime $mes */
/** @var array $totais */
/** @var app\models\Receita[] $prontos */
/** @var app\models\Venda[] $aReceber */
/** @var app\models\Venda[] $vendas */

$this->title = 'Vendas';
$meses = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$anterior = (clone $mes)->modify('-1 month')->format('Y-m');
$seguinte = (clone $mes)->modify('+1 month')->format('Y-m');
$texto = static function ($venda): string {
    $quantas = Util::formatDecimalTrimmed((float) $venda->quantidade);
    $nome = $venda->getNomeReceita();
    $para = $venda->cliente !== null ? " ({$venda->cliente->nome})" : '';

    return $venda->perda ? "Não vendeu: $quantas de $nome" : "$quantas de $nome: " . Util::formatMoeda((float) $venda->valor) . $para;
};
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <div class="d-grid gap-2 mb-3">
        <?= Html::a('Vendi', ['create'], ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Não vendeu', ['perda'], ['class' => 'btn btn-outline-primary']) ?>
    </div>

    <?php if ($prontos !== []): ?>
        <section class="moldura mb-3">
            <h2>Prontos para vender</h2>
            <ul class="consumo">
                <?php foreach ($prontos as $receita): ?>
                    <li>
                        <span><?= Html::encode($receita->nome) ?></span>
                        <span><?= Util::formatDecimalTrimmed($receita->getProntos()) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php if ($aReceber !== []): ?>
        <section class="moldura mb-3">
            <h2>Falta receber</h2>
            <?php foreach ($aReceber as $venda): ?>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span><?= date('d/m', strtotime($venda->data)) ?> · <?= Html::encode($texto($venda)) ?><?= $venda->getValorSemSinal() < (float) $venda->valor ? ' · falta ' . Util::formatMoeda($venda->getValorSemSinal()) : '' ?></span>
                    <?= Html::a('Recebi', ['receber', 'id' => $venda->id], ['class' => 'btn btn-outline-primary', 'data-method' => 'post']) ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="moldura mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <?= Html::a('‹', ['index', 'mes' => $anterior], ['class' => 'btn btn-outline-primary', 'aria-label' => 'Mês anterior']) ?>
            <h2 class="mb-0"><?= ucfirst($meses[(int) $mes->format('n')]) . ' de ' . $mes->format('Y') ?></h2>
            <?= $seguinte > date('Y-m')
                ? '<span class="btn invisible">›</span>'
                : Html::a('›', ['index', 'mes' => $seguinte], ['class' => 'btn btn-outline-primary', 'aria-label' => 'Mês seguinte']) ?>
        </div>
        <table class="caixa">
            <tbody>
            <tr><th scope="row">Recebeu de vendas</th><td><?= Util::formatMoeda($totais['vendas']) ?></td></tr>
            <tr><th scope="row">Comprou</th><td><?= Util::formatMoeda($totais['compras']) ?></td></tr>
                <tr><th scope="row">Outros gastos</th><td><?= Util::formatMoeda($totais['gastos']) ?></td></tr>
            <tr class="sobrou"><th scope="row">Sobrou no caixa</th><td class="<?= round($totais['sobrou'], 2) < 0 ? 'negativo' : '' ?>"><?= Util::formatMoeda($totais['sobrou']) ?></td></tr>
            <tr><th scope="row">Lucro das vendas</th><td class="<?= round($totais['lucro'], 2) < 0 ? 'negativo' : 'lucro' ?>"><?= Util::formatMoeda($totais['lucro']) ?></td></tr>
            </tbody>
        </table>
        <?php if ($totais['semCusto'] > 0): ?>
            <p class="custo-falta mb-0">Lucro incompleto: <?= $totais['semCusto'] === 1 ? '1 venda ficou' : $totais['semCusto'] . ' vendas ficaram' ?> fora por falta do preço de algum ingrediente.</p>
        <?php endif; ?>
    </section>

    <?php if ($vendas === []): ?>
        <p>Nada vendido neste mês.</p>
    <?php else: ?>
        <ul class="consumo">
            <?php foreach ($vendas as $venda): ?>
                <li>
                    <span><?= date('d/m', strtotime($venda->data)) ?> · <?= Html::encode($texto($venda)) ?><?= $venda->recebido ? '' : ' · falta receber' ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?= Html::a('Corrigir ou desfazer', ['/lancamento/index'], ['class' => 'btn btn-link w-100']) ?>
</div>
