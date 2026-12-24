<?php

namespace app\controllers;

use app\models\Gasto;
use Yii;
use yii\data\ActiveDataProvider;

/** Outros gastos. */
class GastoController extends BaseController
{
    public function actionIndex()
    {
        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => Gasto::find(),
                'sort' => ['defaultOrder' => ['data' => SORT_DESC, 'id' => SORT_DESC]],
                'pagination' => false,
            ]),
        ]);
    }

    public function actionCreate()
    {
        return $this->salvarOuExibir(new Gasto(), 'form', 'Gasto anotado.');
    }

    public function actionUpdate($id)
    {
        return $this->salvarOuExibir($this->findModel($id), 'form', 'Gasto corrigido.');
    }

    public function actionDelete($id)
    {
        if ($this->findModel($id)->delete() === false) {
            throw new \RuntimeException('Não deu para excluir. Tente de novo.');
        }
        Yii::$app->session->setFlash('success', 'Gasto excluído.');

        return $this->redirect(['index']);
    }

    private function findModel($id): Gasto
    {
        return $this->buscar(Gasto::find(), $id, 'Gasto não encontrado.');
    }
}
