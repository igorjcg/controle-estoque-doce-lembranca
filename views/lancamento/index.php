<?php

use app\widgets\ListaFiltravel;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ArrayDataProvider $dataProvider */

$this->title = 'Últimos lançamentos';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>

    <?= ListaFiltravel::widget([
        'nome' => 'lancamentos',
        'dataProvider' => $dataProvider,
        'placeholder' => 'Nome do ingrediente ou receita',
        'linha' => static fn() => [],
        'columns' => [
            ['label' => 'Quando', 'value' => static fn(array $l) => date('d/m', strtotime($l['data']))],
            ['label' => 'O quê', 'value' => 'texto'],
            [
                'label' => '',
                'format' => 'raw',
                'value' => static fn(array $l) => ($l['corrigir'] ? Html::a('Corrigir', $l['corrigir'], ['class' => 'btn btn-outline-primary btn-sm']) . ' ' : '')
                    . Html::a('Desfazer', $l['desfazer'], [
                        'class' => 'btn btn-outline-danger btn-sm',
                        'data' => ['method' => 'post', 'confirm' => $l['confirmar']],
                    ]),
            ],
        ],
    ]) ?>
</div>
