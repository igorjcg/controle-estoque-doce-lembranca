<?php

use app\assets\AppAsset;
use app\common\util\Util;
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var app\models\Ingrediente $ingrediente */

AppAsset::script($this, 'ingrediente/js/excluir');

$forma = $ingrediente->getFormaDeExcluir();
$dados = ['data-url' => Url::to(['/ingrediente/delete', 'id' => $ingrediente->id]), 'data-nome' => $ingrediente->nome, 'data-forma' => $forma];
if ($forma === 'arquivar' || $forma === 'perguntar') {
    $compras = $ingrediente->getTotalCompras();
    $dados['data-lancamentos'] = $ingrediente->getTotalLancamentos();
    $dados['data-compras'] = $compras > 0 ? Util::formatMoeda($compras) : '';
}

echo Html::button('Excluir', [
    'type' => 'button',
    'class' => 'js-excluir-ingrediente btn btn-danger btn-responsive',
    'title' => 'Excluir',
    'aria-label' => 'Excluir ' . $ingrediente->nome,
] + $dados);
