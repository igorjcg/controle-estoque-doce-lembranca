<?php

use app\assets\AppAsset;
use app\common\util\Util;
use app\models\Ingrediente;
use app\models\ReceitaForm;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var app\models\ReceitaForm $model */

$receita = $model->receita;
$this->title = $receita->isNewRecord ? 'Nova receita' : 'Editar ' . $receita->getOldAttribute('nome');

$conhecidos = [];
foreach (Ingrediente::findParaLista()->all() as $i) {
    $conhecidos[] = [
        'nome' => $i->nome,
        'sigla' => $i->unidadeMedida->sigla,
        'custo' => (float) $i->custo_medio,
        'colher' => (float) ($i->gramas_colher ?? ReceitaForm::GRAMAS_COLHER),
    ];
}

$opcoes = array_column($conhecidos, 'nome', 'nome');
$porMinusculas = array_combine(array_map('mb_strtolower', $opcoes), $opcoes);
$linha = static function ($n, array $dados) use ($opcoes, $porMinusculas): string {
    $campo = static fn(string $nome) => "Item[$n][$nome]";
    $medidas = ['' => 'g', 'colher' => 'colher', 'xicara' => 'xícara', 'gosto' => 'a gosto'];

    $nome = (string) ($dados['nome'] ?? '');
    $nome = $porMinusculas[mb_strtolower($nome)] ?? $nome;
    // Nome que não está na lista é um ingrediente novo que ainda não foi salvo.
    $novo = $nome !== '' && !isset($opcoes[$nome]);

    return '<div class="item-receita">'
        . '<div class="item-topo">'
        . Html::dropDownList($campo('nome'), $novo ? ReceitaForm::NOVO : $nome, $opcoes + [ReceitaForm::NOVO => '+ Cadastrar novo'], [
            'class' => 'form-select js-nome', 'prompt' => 'Ingrediente', 'aria-label' => 'Ingrediente',
        ])
        . '<button type="button" class="btn btn-link text-danger js-tirar" aria-label="Tirar este ingrediente">&times;</button>'
        . '</div>'
        . Html::textInput($campo('nome_novo'), $novo ? $nome : '', [
            'class' => 'form-control mb-2 js-nome-novo', 'placeholder' => 'Nome do ingrediente novo',
            'aria-label' => 'Nome do ingrediente novo', 'autocomplete' => 'off', 'maxlength' => 150, 'hidden' => !$novo,
        ])
        . '<div class="item-quanto">'
        . Html::textInput($campo('quantidade'), $dados['quantidade'] ?? '', [
            'class' => 'form-control js-qtd', 'inputmode' => 'decimal', 'placeholder' => 'Quanto', 'aria-label' => 'Quantidade', 'autocomplete' => 'off',
        ])
        . Html::dropDownList($campo('medida'), $dados['medida'] ?? '', $medidas, ['class' => 'form-select js-medida', 'aria-label' => 'Medida'])
        . '</div>'
        . '<label class="item-extra js-novo" hidden>Ingrediente novo. Você compra em'
        . Html::dropDownList($campo('unidade_nova'), $dados['unidade_nova'] ?? 'g', ['g' => 'gramas ou kg', 'ml' => 'ml ou litros', 'un' => 'unidades'], ['class' => 'form-select js-unidade-nova'])
        . '</label>'
        . '<label class="item-extra js-colher" hidden>1 colher desse ingrediente tem'
        . '<span class="input-group">'
        . Html::textInput($campo('gramas_colher'), $dados['gramas_colher'] ?? '', ['class' => 'form-control js-gramas', 'inputmode' => 'decimal'])
        . '<span class="input-group-text js-sigla-colher">g</span></span></label>'
        . '<p class="item-conversao js-conversao" aria-live="polite" hidden></p>'
        . '<details class="item-nota"' . (($dados['anotacao'] ?? '') === '' ? '' : ' open') . '><summary>anotação</summary>'
        . Html::textInput($campo('anotacao'), $dados['anotacao'] ?? '', ['class' => 'form-control', 'maxlength' => 120, 'aria-label' => 'Anotação'])
        . '</details>'
        . '</div>';
};

$linhas = $model->itens === [] ? [[]] : $model->itens;
$rendimento = $receita->rendimento === null || !is_numeric($receita->rendimento)
    ? $receita->rendimento
    : Util::formatDecimalTrimmed((float) $receita->rendimento, 3, ',', '');
?>

<div class="tela-simples">
    <h1 class="mb-3"><?= Html::encode($this->title) ?></h1>

    <?php $form = ActiveForm::begin([
        'id' => 'form-receita',
        'enableClientValidation' => false,
        'options' => ['data-ingredientes' => Json::encode($conhecidos)],
    ]); ?>
    <?= $form->errorSummary([$receita, $model], ['header' => '<p>Falta ajustar:</p>']) ?>
    <?= \app\common\util\EnvioUnico::campo() ?>

    <?= $form->field($receita, 'nome')->textInput(['maxlength' => true, 'autocomplete' => 'off']) ?>

    <h2 class="mb-0">Ingredientes e embalagens</h2>
    <p class="text-muted">Quantidade para a receita toda.</p>
    <div id="itens">
        <?php foreach ($linhas as $n => $dados): ?>
            <?= $linha($n, $dados) ?>
        <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn-outline-primary w-100 mb-3" id="add-item">+ Outro ingrediente</button>

    <?= $form->field($receita, 'rendimento')->textInput(['inputmode' => 'numeric', 'value' => $rendimento, 'autocomplete' => 'off']) ?>
    <?= $form->field($receita, 'preco')->textInput([
        'inputmode' => 'decimal', 'autocomplete' => 'off',
        'value' => Util::paraCampo($receita->preco),
    ]) ?>

    <details class="mb-3"<?= $receita->descricao ? ' open' : '' ?>>
        <summary>Modo de preparo</summary>
        <?= $form->field($receita, 'descricao')->textarea(['rows' => 4])->label(false) ?>
    </details>

    <div class="custo-receita" id="custo-receita" aria-live="polite" hidden></div>

    <div class="d-grid gap-2">
        <?= Html::submitButton('Salvar receita', ['class' => 'btn btn-primary btn-lg']) ?>
        <?= Html::a('Cancelar', ['index'], ['class' => 'btn btn-link']) ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>

<template id="modelo-item"><?= $linha('__N__', []) ?></template>

<?php AppAsset::script($this, 'receita/js/form'); ?>
