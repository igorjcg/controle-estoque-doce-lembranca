<?php

use app\assets\AppAsset;
use app\models\Cliente;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var app\models\VenderForm|app\models\EncomendaForm $model */
?>

<?= $form->field($model, 'cliente')->textInput(['list' => 'lista-clientes', 'autocomplete' => 'off', 'maxlength' => 120, 'class' => 'form-control js-cliente']) ?>
<datalist id="lista-clientes">
    <?php foreach (Cliente::find()->select('nome')->orderBy(['nome' => SORT_ASC])->column() as $nome): ?>
        <option value="<?= Html::encode($nome) ?>"></option>
    <?php endforeach; ?>
</datalist>
<p class="item-conversao js-cliente-novo" aria-live="polite" hidden>Cliente novo: será cadastrado ao salvar.</p>
<?php if ($model->excluido): ?>
    <?= $form->field($model, 'mesma_pessoa')->checkbox() ?>
<?php endif; ?>

<?php AppAsset::script($this, 'cliente/js/_campo'); ?>
