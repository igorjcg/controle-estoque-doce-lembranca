<?php

use app\widgets\ListaFiltravel;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Estoque';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <div class="d-grid gap-2 mb-3">
        <?= Html::a('Comprei', ['/movimentacao-estoque/entrada'], ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Usei / Estragou', ['/movimentacao-estoque/saida'], ['class' => 'btn btn-outline-primary']) ?>
        <?= Html::a('Novo ingrediente', ['create'], ['class' => 'btn btn-outline-primary']) ?>
    </div>

    <?= ListaFiltravel::widget([
        'nome' => 'ingredientes',
        'dataProvider' => $dataProvider,
        'placeholder' => 'Nome do ingrediente',
        'linha' => 'view',
        'columns' => [
            ListaFiltravel::colunaNome('view'),
            ['label' => 'Tem', 'value' => 'estoqueAtualComUnidadeFormatado'],
            ['label' => 'Situação', 'format' => 'raw', 'value' => 'seloEstoque'],
        ],
    ]) ?>
</div>
