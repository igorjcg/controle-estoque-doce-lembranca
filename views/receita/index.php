<?php

use app\common\util\Util;
use app\widgets\ListaFiltravel;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = 'Receitas';
?>

<div class="receita-index">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>
    <?= Html::a('+ Nova receita', ['create'], ['class' => 'btn btn-primary btn-lg w-100 mb-3']) ?>

    <?= ListaFiltravel::widget([
        'nome' => 'receitas',
        'dataProvider' => $dataProvider,
        'placeholder' => 'Nome da receita',
        'linha' => 'view',
        'columns' => [
            ListaFiltravel::colunaNome('view'),
            [
                'label' => 'Custo',
                'value' => static function ($receita) {
                    $custo = $receita->getCustoDetalhado();
                    if ($custo['faltam'] !== []) {
                        return 'Incompleto';
                    }
                    $saem = (float) $receita->rendimento;

                    return Util::formatMoeda($custo['total']) . ($saem > 0 ? ' · ' . Util::formatMoeda($custo['total'] / $saem) . ' cada' : '');
                },
            ],
        ],
    ]) ?>
</div>
