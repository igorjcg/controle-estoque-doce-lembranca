<?php

namespace app\controllers;

use app\models\Encomenda;
use app\models\EncomendaForm;
use app\models\PrevisaoEncomendas;
use Yii;
use yii\data\ActiveDataProvider;

/** Encomendas. */
class EncomendaController extends BaseController
{
    protected function verbos(): array
    {
        return ['delete' => ['post'], 'entregar' => ['post']];
    }

    public function actionIndex()
    {
        return $this->render('index', [
            'previsao' => PrevisaoEncomendas::calcular(),
            'dataProvider' => new ActiveDataProvider([
                'query' => Encomenda::find()->with('receita', 'cliente'),
                'sort' => ['defaultOrder' => ['entregue' => SORT_ASC, 'data_entrega' => SORT_ASC]],
                'pagination' => ['pageSize' => 30],
            ]),
        ]);
    }

    /** $id_cliente vem preenchido de quem acabou de cadastrar o cliente. */
    public function actionCreate($id_cliente = null)
    {
        $form = EncomendaForm::de(new Encomenda());
        $form->id_cliente = $id_cliente;

        return $this->processar($form, 'form', ['index']);
    }

    public function actionUpdate($id)
    {
        $encomenda = $this->findModel($id);
        if ($encomenda->entregue) {
            Yii::$app->session->setFlash('info', 'Essa encomenda já foi entregue. Corrija a venda em Últimos lançamentos.');

            return $this->redirect(['index']);
        }

        return $this->processar(EncomendaForm::de($encomenda), 'form', ['index']);
    }

    public function actionEntregar($id, $recebido = 1)
    {
        $erro = $this->findModel($id)->entregar((bool) $recebido);
        Yii::$app->session->setFlash($erro === null ? 'success' : 'error', $erro ?? 'Entregue. A venda está em Vendas.');

        return $this->redirect(['index']);
    }

    public function actionDelete($id)
    {
        $encomenda = $this->findModel($id);
        if (($motivo = $encomenda->motivoParaNaoExcluir()) !== null) {
            Yii::$app->session->setFlash('error', $motivo);
        } elseif ($encomenda->delete() === false) {
            throw new \RuntimeException('Não deu para excluir. Tente de novo.');
        } else {
            Yii::$app->session->setFlash('success', 'Encomenda excluída.');
        }

        return $this->redirect(['index']);
    }

    private function findModel($id): Encomenda
    {
        return $this->buscar(Encomenda::find(), $id, 'Encomenda não encontrada.');
    }
}
