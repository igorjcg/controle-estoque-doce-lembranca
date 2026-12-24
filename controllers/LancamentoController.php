<?php

namespace app\controllers;

use app\models\Lancamento;
use yii\data\ArrayDataProvider;

class LancamentoController extends BaseController
{
    public function actionIndex()
    {
        return $this->render('index', [
            'dataProvider' => new ArrayDataProvider([
                'allModels' => Lancamento::ultimos(),
                'pagination' => false,
            ]),
        ]);
    }
}
