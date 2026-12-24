<?php

namespace app\controllers;

use app\models\Caixa;
use app\models\Receita;
use app\models\Venda;
use app\models\VenderForm;
use Yii;

class VendaController extends BaseController
{
    protected function verbos(): array
    {
        return ['receber' => ['post'], 'delete' => ['post']];
    }

    /** O mês em Vendas: quanto vendeu, o que falta receber, o que está pronto. */
    public function actionIndex($mes = null)
    {
        $inicio = \DateTime::createFromFormat('!Y-m', (string) $mes) ?: new \DateTime('first day of this month');
        $de = $inicio->format('Y-m-01');
        $ate = $inicio->format('Y-m-t');

        return $this->render('index', [
            'mes' => $inicio,
            'totais' => Caixa::resumo($de, $ate),
            'prontos' => Receita::findComProntos(),
            'aReceber' => Venda::find()->with('receita', 'cliente', 'encomenda')->andWhere(['recebido' => 0])->orderBy(['data' => SORT_ASC, 'id' => SORT_ASC])->all(),
            'vendas' => Venda::find()->with('receita', 'cliente', 'encomenda')
                ->andWhere(['between', 'data', $de, $ate])
                ->orderBy(['data' => SORT_DESC, 'id' => SORT_DESC])
                ->all(),
        ]);
    }

    public function actionCreate($id_receita = null)
    {
        return $this->lancar(new VenderForm(['id_receita' => $id_receita]));
    }

    /** "Não vendeu". */
    public function actionPerda($id_receita = null)
    {
        return $this->lancar(new VenderForm(['id_receita' => $id_receita, 'perda' => true]));
    }

    public function actionUpdate($id)
    {
        return $this->lancar(VenderForm::deVenda($this->findModel($id)));
    }

    public function actionReceber($id)
    {
        $venda = $this->findModel($id);
        $venda->marcarRecebida();
        Yii::$app->session->setFlash('success', 'Marcado como recebido.');

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    public function actionDelete($id)
    {
        $this->findModel($id)->excluir();
        Yii::$app->session->setFlash('success', 'Desfeito. Voltou a ficar pronto.');

        return $this->redirect(Yii::$app->request->referrer ?: ['index']);
    }

    private function lancar(VenderForm $form)
    {
        $nova = $form->venda === null;

        return $this->processar($form, 'create', function (VenderForm $form) use ($nova) {
            if (!$nova) {
                return ['/lancamento/index'];
            }
            $this->oferecerDesfazer(['/venda/delete', 'id' => $form->venda->id]);

            return ['index'];
        }, ['index']);
    }

    private function findModel($id): Venda
    {
        return $this->buscar(Venda::find(), $id, 'Venda não encontrada.');
    }
}
