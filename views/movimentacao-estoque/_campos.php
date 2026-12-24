<?php

use yii\helpers\Html;

/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\MovimentoForm $model */

$nomes = \app\models\Ingrediente::findParaLista()->select('nome')->asArray()->column();
// Ao corrigir, o ingrediente do lançamento aparece mesmo se foi escondido.
if ($model->movimento !== null && $model->nome !== '' && !in_array($model->nome, $nomes, true)) {
    $nomes[] = $model->nome;
}
?>
<?= $form->field($model, 'nome')->dropDownList(array_combine($nomes, $nomes), ['prompt' => 'Escolha', 'class' => 'form-select js-nome']) ?>
