<?php

use app\common\util\Util;
use app\widgets\ListaFiltravel;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Outros gastos';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?= Html::a('Anotar gasto', ['create'], ['class' => 'btn btn-primary btn-lg w-100 mb-3']) ?>

    <?= ListaFiltravel::widget([
        'nome' => 'gastos',
        'dataProvider' => $dataProvider,
        'placeholder' => 'Com o que gastou',
        'linha' => 'update',
        'columns' => [
            ['label' => 'Quando', 'value' => static fn($g) => date('d/m', strtotime($g->data))],
            ['label' => 'Com o quê', 'format' => 'raw', 'value' => static fn($g) => Html::a(Html::encode($g->descricao), ['update', 'id' => $g->id])],
            ['label' => 'Quanto', 'value' => static fn($g) => Util::formatMoeda((float) $g->valor)],
        ],
    ]) ?>
</div>
