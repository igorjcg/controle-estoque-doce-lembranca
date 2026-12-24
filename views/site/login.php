<?php

/** @var yii\web\View $this */
/** @var app\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Entrar';
?>

<div class="moldura cartao-login">
    <h1 class="m-0">
        <?= Html::img('@web/img/logo.png', ['alt' => Yii::$app->name, 'width' => 400, 'height' => 310]) ?>
    </h1>

    <?php $form = ActiveForm::begin([
        'id' => 'login-form',
        'enableClientValidation' => true,
    ]); ?>

    <?= $form->field($model, 'username')->textInput([
        'autofocus' => true,
        'autocomplete' => 'username',
        'autocapitalize' => 'none',
    ])->label('Usuário') ?>

    <?= $form->field($model, 'password')->passwordInput([
        'autocomplete' => 'current-password',
    ])->label('Senha') ?>

    <?= $form->field($model, 'rememberMe')->checkbox(['label' => 'Lembrar de mim']) ?>

    <div class="d-grid mt-3">
        <?= Html::submitButton('Entrar', ['class' => 'btn btn-primary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
