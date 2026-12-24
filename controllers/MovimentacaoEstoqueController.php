<?php

namespace app\controllers;

use Yii;
use app\models\BaixaForm;
use app\models\CompraForm;
use app\models\ContagemForm;
use app\models\Ingrediente;
use app\models\MovimentoForm;
use app\models\TipoMovimentacao;
use app\models\MovimentacaoEstoque;
use yii\web\NotFoundHttpException;

class MovimentacaoEstoqueController extends BaseController
{
    protected function verbos(): array
    {
        return ['excluir' => ['post'], 'contar' => ['post']];
    }

    public function actionEntrada($nome = null, $data = null)
    {
        return $this->lancar(new CompraForm(['nome' => $nome, 'data' => $data]), 'entrada');
    }

    /**
     * Estragou.
     */
    public function actionSaida($nome = null)
    {
        return $this->lancar(new BaixaForm(['nome' => $nome]), 'saida');
    }

    public function actionContar($id)
    {
        $ingrediente = $this->buscar(Ingrediente::find(), $id, 'Ingrediente não encontrado.');
        $form = new ContagemForm(['ingrediente' => $ingrediente]);
        $ficha = ['/ingrediente/view', 'id' => $ingrediente->id];

        return $this->processar($form, '/ingrediente/view', function (ContagemForm $form) use ($ficha) {
            if ($form->movimento !== null) {
                $this->ofereceDesfazerDe($form->movimento);
            }

            return $ficha;
        }, $ficha, ['model' => $ingrediente, 'contagem' => $form]);
    }

    /**
     * Corrige uma compra ou o que estragou.
     */
    public function actionEditar($id)
    {
        $movimento = $this->findManual((int) $id);

        if (in_array((int) $movimento->id_tipo_movimentacao, [TipoMovimentacao::CONTAGEM_MAIS, TipoMovimentacao::CONTAGEM_MENOS], true)) {
            Yii::$app->session->setFlash('error', 'Contagem não se corrige: desfaça e conte de novo.');
            return $this->redirect(['/lancamento/index']);
        }

        return $movimento->isSaida()
            ? $this->lancar(BaixaForm::deMovimento($movimento), 'saida')
            : $this->lancar(CompraForm::deMovimento($movimento), 'entrada');
    }

    public function actionExcluir($id)
    {
        $movimento = $this->findManual((int) $id);
        $ingrediente = $movimento->ingredienteComExcluido;

        try {
            $movimento->desfazer();
            Yii::$app->session->setFlash('success', "Desfeito. {$ingrediente->nome} agora tem {$ingrediente->getEstoqueAtualComUnidadeFormatado()}.");
        } catch (\RuntimeException $e) {
            Yii::$app->session->setFlash('error', $e->getMessage());
        }

        return $this->redirect(Yii::$app->request->referrer ?: ['/lancamento/index']);
    }

    private function lancar(MovimentoForm $form, string $tela)
    {
        $novo = $form->movimento === null;

        return $this->processar($form, $tela, function (MovimentoForm $form) use ($novo, $tela) {
            if ($novo) {
                $this->ofereceDesfazerDe($form->movimento);
            }
            if (Yii::$app->request->post('outro')) {
                return [$tela, 'data' => $form->data];
            }

            return $novo ? ['/ingrediente/index'] : ['/lancamento/index'];
        }, ['/ingrediente/index']);
    }

    private function ofereceDesfazerDe(MovimentacaoEstoque $movimento): void
    {
        $this->oferecerDesfazer(['/movimentacao-estoque/excluir', 'id' => $movimento->id]);
    }

    /**
     * Só compras e baixas; o que veio de receita é tratado em "O que já foi feito".
     */
    private function findManual(int $id): MovimentacaoEstoque
    {
        $movimento = MovimentacaoEstoque::findOne($id);
        if ($movimento === null || !$movimento->isManual()) {
            throw new NotFoundHttpException('Lançamento não encontrado.');
        }

        return $movimento;
    }
}
