<?php

namespace app\controllers;

use app\models\FazerForm;
use app\models\Producao;
use app\models\Receita;
use app\models\ReceitaForm;
use Yii;
use yii\helpers\Url;
use yii\data\ActiveDataProvider;

class ReceitaController extends BaseController
{
    public function actionIndex()
    {
        $dataProvider = new ActiveDataProvider([
            'query' => Receita::find()->with(Receita::COMPLETA),
            // Sem páginas: o filtro da tela precisa enxergar todas as receitas.
            'pagination' => false,
            'sort' => [
                'defaultOrder' => ['nome' => SORT_ASC],
            ],
        ]);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionFazer($id = null)
    {
        if ($id === null) {
            return $this->render('escolher', ['receitas' => Receita::find()->orderBy(['nome' => SORT_ASC])->all()]);
        }
        $form = new FazerForm(['receita' => $this->findModel((int) $id)]);
        $resposta = $this->processar($form, 'fazer', ['/site/index']);
        if ($form->producao !== null) {
            Yii::$app->session->setFlash('desfazer', Url::to(['/producao/delete', 'id' => $form->producao->id]));
        }

        return $resposta;
    }

    /** Corrige o que já foi anotado como feito. */
    public function actionCorrigir($id)
    {
        $form = FazerForm::deProducao($this->buscar(Producao::find(), $id, 'Não encontrado.'));

        return $this->processar($form, 'fazer', ['/lancamento/index']);
    }

    public function actionView($id)
    {
        return $this->render('view', ['model' => $this->findModel((int) $id)]);
    }

    public function actionCreate()
    {
        return $this->formulario(new Receita(), 'Receita cadastrada.');
    }

    public function actionUpdate($id)
    {
        return $this->formulario($this->findModel((int) $id), 'Receita atualizada.');
    }

    public function actionDelete($id)
    {
        $model = $this->findModel((int) $id);

        return $this->arquivarEVoltar($model, 'Receita removida.', 'Não foi possível remover a receita.');
    }

    private function formulario(Receita $receita, string $sucesso)
    {
        if ($this->jaEnviado()) {
            return $this->redirectAfterCreate();
        }
        $form = ReceitaForm::de($receita);

        if ($form->carregar(Yii::$app->request->post())) {
            try {
                if ($form->salvar()) {
                    $this->marcarEnvio();
                    Yii::$app->session->setFlash('success', $sucesso);
                    return $this->redirect(['view', 'id' => $receita->id]);
                }
            } catch (\Throwable $e) {
                Yii::error($e);
                $form->addError('itens', 'Não deu para salvar a receita. Confira os ingredientes e tente de novo.');
            }
        }

        return $this->render('form', ['model' => $form]);
    }

    protected function findModel(int $id): Receita
    {
        return $this->buscar(Receita::find()->with(Receita::COMPLETA), $id, 'Receita não encontrada.');
    }
}
