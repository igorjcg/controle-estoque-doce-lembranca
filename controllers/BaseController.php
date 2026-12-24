<?php

namespace app\controllers;

use app\common\util\EnvioUnico;
use Yii;
use yii\base\Model;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Url;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class BaseController extends Controller
{
    /**
     * Por padrão, tudo exige login.
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => $this->verbos(),
            ],
        ];
    }

    /**
     * Ações que só aceitam certos métodos.
     */
    protected function verbos(): array
    {
        return ['delete' => ['post']];
    }

    public function redirectAfterCreate(): Response
    {
        return $this->redirect(['index']);
    }

    /**
     * Registro da consulta pelo id, ou 404.
     */
    protected function buscar(ActiveQuery $query, $id, string $mensagem): ActiveRecord
    {
        $model = $query->andWhere(['id' => (int) $id])->one();
        if ($model === null) {
            throw new NotFoundHttpException($mensagem);
        }

        return $model;
    }

    /**
     * Cadastro simples: grava o que veio do POST ou mostra o formulário.
     */
    protected function salvarOuExibir(ActiveRecord $model, string $tela, string $sucesso)
    {
        if ($this->jaEnviado()) {
            return $this->redirectAfterCreate();
        }
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $this->marcarEnvio();
            Yii::$app->session->setFlash('success', $sucesso);
            return $this->redirectAfterCreate();
        }

        return $this->render($tela, ['model' => $model]);
    }

    /**
     * Formulário cujo salvar() devolve a mensagem de confirmação.
     *
     * @param array|\Closure $destino para onde ir; a closure recebe o formulário já salvo
     * @param array|null $repetido para onde ir no segundo toque, se não for o destino
     */
    protected function processar(Model $form, string $tela, $destino, ?array $repetido = null, array $dados = [])
    {
        if ($this->jaEnviado()) {
            return $this->redirect($repetido ?? $destino);
        }
        if ($form->load(Yii::$app->request->post()) && ($mensagem = $form->salvar()) !== null) {
            $this->marcarEnvio();
            Yii::$app->session->setFlash('success', $mensagem);

            return $this->redirect($destino instanceof \Closure ? $destino($form) : $destino);
        }

        return $this->render($tela, $dados + ['model' => $form]);
    }

    /** Botão "Desfazer" do que acabou de ser lançado. */
    protected function oferecerDesfazer(array $rota): void
    {
        Yii::$app->session->setFlash('desfazer', Url::to($rota));
    }

    /** Segundo toque no mesmo formulário: avisa e não grava de novo. */
    protected function jaEnviado(): bool
    {
        if (!EnvioUnico::jaFoi(Yii::$app->request->post('envio'))) {
            return false;
        }
        Yii::$app->session->setFlash('info', 'Isso já tinha sido guardado. Nada foi lançado de novo.');

        return true;
    }

    protected function marcarEnvio(): void
    {
        EnvioUnico::marcar(Yii::$app->request->post('envio'));
    }

    /**
     * Exclusão lógica com o aviso correspondente.
     */
    protected function arquivarEVoltar(ActiveRecord $model, string $sucesso, string $erro): Response
    {
        if ($model->arquivar()) {
            Yii::$app->session->setFlash('success', $sucesso);
        } else {
            Yii::$app->session->setFlash('error', $erro);
        }

        return $this->redirectAfterCreate();
    }
}
