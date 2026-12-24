<?php

use app\common\util\Util;
use app\widgets\ListaFiltravel;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Clientes';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?= Html::a('Novo cliente', ['create'], ['class' => 'btn btn-primary btn-lg w-100 mb-3']) ?>

    <?= ListaFiltravel::widget([
        'nome' => 'clientes',
        'dataProvider' => $dataProvider,
        'placeholder' => 'Nome ou telefone',
        'linha' => 'view',
        'columns' => [
            ListaFiltravel::colunaNome('view'),
            ['label' => 'Telefone', 'value' => static fn($c) => Util::formatTelefone($c->telefone)],
            ['label' => 'Deve', 'value' => static fn($c) => ($d = $c->getDivida()) > 0 ? Util::formatMoeda($d) : 'nada'],
        ],
    ]) ?>
</div>
