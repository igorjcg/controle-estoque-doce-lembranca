<?php

namespace app\controllers;

use app\models\Producao;
use Yii;

/**
 * Desfazer o que foi feito. Anotar e corrigir ficam em ReceitaController.
 */
class ProducaoController extends BaseController
{
    public function actionDelete($id)
    {
        $model = $this->buscar(Producao::find(), (int) $id, 'Não encontrado.');

        if ($model->excluirComMovimentacoes()) {
            Yii::$app->session->setFlash('success', 'Desfeito. Os ingredientes voltaram para o estoque.');
        } else {
            Yii::$app->session->setFlash('error', $model->erro ?? 'Não deu para desfazer. Tente de novo.');
        }

        // Fica onde estava.
        return $this->redirect(Yii::$app->request->referrer ?: ['/lancamento/index']);
    }
}
