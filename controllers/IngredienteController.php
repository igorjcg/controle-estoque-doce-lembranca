<?php

namespace app\controllers;

use Yii;
use app\models\Ingrediente;
use yii\data\ActiveDataProvider;

class IngredienteController extends BaseController
{
    /**
     * Lista ingredientes ativos.
     */
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Ingrediente::find()->with('unidadeMedida'),
            'pagination' => false,
            'sort' => [
                'defaultOrder' => ['nome' => SORT_ASC],
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Exibe detalhes de um ingrediente.
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel((int)$id),
        ]);
    }

    /**
     * Cria um novo ingrediente.
     */
    public function actionCreate($voltar = null)
    {
        $model = new Ingrediente();
        if ($voltar !== 'comprei') {
            return $this->salvarOuExibir($model, 'form', 'Ingrediente cadastrado com sucesso.');
        }

        // Veio do "Comprei": volta para a compra com ele escolhido.
        if ($this->jaEnviado()) {
            return $this->redirect(['/movimentacao-estoque/entrada']);
        }
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $this->marcarEnvio();
            return $this->redirect(['/movimentacao-estoque/entrada', 'nome' => $model->nome]);
        }

        return $this->render('form', ['model' => $model]);
    }

    /**
     * Atualiza um ingrediente existente.
     */
    public function actionUpdate($id)
    {
        return $this->salvarOuExibir($this->findModel((int)$id), 'form', 'Ingrediente atualizado com sucesso.');
    }

    /**
     * "engano" apaga o ingrediente e os lançamentos; "arquivar" só esconde.
     */
    public function actionDelete($id)
    {
        $model = $this->findModel((int)$id);
        $modo = Yii::$app->request->post('modo');

        $forma = $model->getFormaDeExcluir();

        if ($forma === 'bloqueado') {
            Yii::$app->session->setFlash('error', 'Este ingrediente está em uma receita. Tire-o da receita antes de excluir.');
            return $this->redirectAfterCreate();
        }

        try {
            if ($forma === 'apagar' || $modo === 'engano') {
                $model->apagarDeVez();
                Yii::$app->session->setFlash('success', 'Ingrediente apagado.');
            } elseif ($modo === 'arquivar') {
                if (!$model->arquivar()) {
                    throw new \RuntimeException('Não foi possível remover o ingrediente.');
                }
                Yii::$app->session->setFlash('success', 'Ingrediente escondido. O histórico continua.');
            } else {
                Yii::$app->session->setFlash('error', 'Escolha como excluir o ingrediente.');
            }
        } catch (\Throwable $e) {
            Yii::error($e, __METHOD__);
            Yii::$app->session->setFlash('error', 'Não deu para excluir. Tente de novo.');
        }

        return $this->redirectAfterCreate();
    }

    /**
     * Busca o ingrediente ativo pelo ID.
     */
    protected function findModel(int $id): Ingrediente
    {
        return $this->buscar(Ingrediente::find(), $id, 'Ingrediente não encontrado.');
    }
}