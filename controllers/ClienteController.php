<?php

namespace app\controllers;

use app\models\Cliente;
use Yii;
use yii\data\ActiveDataProvider;

class ClienteController extends BaseController
{
    public function actionIndex()
    {
        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => Cliente::find()->orderBy(['nome' => SORT_ASC]),
                // Sem páginas: o filtro rápido procura na lista inteira.
                'pagination' => false,
                'sort' => false,
            ]),
        ]);
    }

    /** O que a pessoa deve, o que encomendou e o que já levou. */
    public function actionView($id)
    {
        $cliente = $this->findModel($id);

        return $this->render('view', [
            'model' => $cliente,
            'encomendas' => $cliente->getEncomendas()->with('receita')->andWhere(['entregue' => 0])->orderBy(['data_entrega' => SORT_ASC])->all(),
            'vendas' => $cliente->getVendas()->with('receita', 'encomenda')->orderBy(['data' => SORT_DESC, 'id' => SORT_DESC])->limit(20)->all(),
        ]);
    }

    /** Vindo da encomenda, volta para ela já com o cliente escolhido. */
    public function actionCreate($voltar = null)
    {
        return $this->gravar(new Cliente(), 'Cliente guardado.', $voltar === 'encomenda');
    }

    public function actionUpdate($id)
    {
        return $this->gravar($this->findModel($id), 'Cliente corrigido.');
    }

    public function actionDelete($id)
    {
        $cliente = $this->findModel($id);
        if (($motivo = $cliente->motivoParaNaoExcluir()) !== null) {
            Yii::$app->session->setFlash('error', $motivo);

            return $this->redirect(['view', 'id' => $cliente->id]);
        }

        return $this->arquivarEVoltar($cliente, 'Cliente excluído.', 'Não deu para excluir. Tente de novo.');
    }

    private function gravar(Cliente $cliente, string $sucesso, bool $paraEncomenda = false)
    {
        if ($this->jaEnviado()) {
            return $this->redirect(['index']);
        }
        if ($cliente->load(Yii::$app->request->post()) && $cliente->save()) {
            $this->marcarEnvio();
            Yii::$app->session->setFlash('success', $sucesso);
            if (($outro = $cliente->getComMesmoTelefone()) !== null) {
                Yii::$app->session->setFlash('info', "Atenção: esse telefone também é de {$outro->nome}.");
            }

            return $this->redirect($paraEncomenda
                ? ['/encomenda/create', 'id_cliente' => $cliente->id]
                : ['view', 'id' => $cliente->id]);
        }

        return $this->render('form', ['model' => $cliente, 'paraEncomenda' => $paraEncomenda]);
    }

    private function findModel($id): Cliente
    {
        return $this->buscar(Cliente::find(), $id, 'Cliente não encontrado.');
    }
}
