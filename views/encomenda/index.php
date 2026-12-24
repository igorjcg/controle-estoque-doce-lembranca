<?php

use app\common\util\Util;
use app\models\PrevisaoEncomendas;
use yii\helpers\Html;
use yii\widgets\LinkPager;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $previsao */

$this->title = 'Encomendas';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?= Html::a('Nova encomenda', ['create'], ['class' => 'btn btn-primary btn-lg w-100 mb-3']) ?>

    <?php if ($previsao['comprar'] !== []): ?>
        <section class="moldura mb-3" role="alert">
            <h2>Para as encomendas, comprar</h2>
            <ul class="consumo">
                <?php foreach ($previsao['comprar'] as $item): ?>
                    <li>
                        <?= Html::a(Html::encode($item['ingrediente']->nome), ['/movimentacao-estoque/entrada', 'nome' => $item['ingrediente']->nome]) ?>
                        <span><?= Html::encode(Util::formatQuantidadeComUnidade($item['quantidade'], $item['ingrediente']->unidadeMedida->sigla)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>

    <?php foreach ($dataProvider->getModels() as $e): ?>
        <section class="moldura mb-3">
            <h2><?= Html::encode($e->cliente->nome ?? 'Sem nome') ?></h2>
            <p>
                <?= Util::formatDecimalTrimmed((float) $e->quantidade) ?> de <?= Html::encode($e->receita->nome ?? 'receita excluída') ?>
                para <?= date('d/m', strtotime($e->data_entrega)) ?>.
                <?= Util::formatMoeda((float) $e->valor) ?>
                <?= (float) $e->sinal > 0 ? '(sinal ' . Util::formatMoeda((float) $e->sinal) . ($e->sinal_data > date('Y-m-d') ? ' em ' : ' de ') . date('d/m', strtotime($e->sinal_data)) . ')' : '' ?>
            </p>
            <?php if ($e->entregue): ?>
                <p class="mb-0">Entregue.</p>
            <?php else: ?>
                <?php $situacao = $previsao['encomendas'][$e->id] ?? null; ?>
                <?php if ($situacao !== null): ?>
                    <p class="fw-semibold">
                        <?php if ($situacao['estado'] === PrevisaoEncomendas::PRONTO): ?>
                            Já tem pronto.
                        <?php elseif ($situacao['estado'] === PrevisaoEncomendas::TEM): ?>
                            Tem os ingredientes.
                        <?php elseif ($situacao['estado'] === PrevisaoEncomendas::FALTA): ?>
                            <span class="text-danger">Falta: <?= Html::encode(PrevisaoEncomendas::frase($situacao['falta'])) ?>.</span>
                        <?php else: ?>
                            Não dá para calcular o que falta:
                            <?= Html::a('diga quantas saem na receita', ['/receita/update', 'id' => $e->id_receita]) ?>.
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
                <div class="d-grid gap-2">
                    <?php if (($situacao['estado'] ?? '') === PrevisaoEncomendas::TEM): ?>
                        <?= Html::a('Fiz', ['/receita/fazer', 'id' => $e->id_receita], ['class' => 'btn btn-outline-primary']) ?>
                    <?php endif; ?>
                    <?= Html::a('Entreguei e recebi', ['entregar', 'id' => $e->id, 'recebido' => 1], ['class' => 'btn btn-primary', 'data-method' => 'post']) ?>
                    <?= Html::a('Entreguei, falta receber', ['entregar', 'id' => $e->id, 'recebido' => 0], ['class' => 'btn btn-outline-primary', 'data-method' => 'post']) ?>
                    <?= Html::a('Corrigir', ['update', 'id' => $e->id], ['class' => 'btn btn-link']) ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <?= LinkPager::widget(['pagination' => $dataProvider->getPagination()]) ?>
</div>
