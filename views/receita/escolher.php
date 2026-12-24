<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var app\models\Receita[] $receitas */

$this->title = 'O que você fez?';
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <div class="d-grid gap-2">
        <?php foreach ($receitas as $receita): ?>
            <?= Html::a(Html::encode($receita->nome), ['fazer', 'id' => $receita->id], ['class' => 'btn btn-outline-primary btn-lg']) ?>
        <?php endforeach; ?>
        <?= Html::a($receitas === [] ? 'Cadastrar a primeira receita' : '+ Nova receita', ['create'], ['class' => 'btn btn-link']) ?>
        <?= Html::a('Voltar', ['/site/index'], ['class' => 'btn btn-secondary']) ?>
    </div>
</div>
