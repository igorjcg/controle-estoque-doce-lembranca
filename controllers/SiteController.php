<?php

namespace app\controllers;

use app\models\Caixa;
use app\models\Ingrediente;
use app\models\PrevisaoEncomendas;
use Yii;
use yii\web\Response;
use app\models\LoginForm;

class SiteController extends BaseController
{
    public function behaviors(): array
    {
        // Só estas ações exigem login; as outras são abertas.
        $behaviors = parent::behaviors();
        $behaviors['access']['only'] = ['index', 'logout'];

        return $behaviors;
    }

    protected function verbos(): array
    {
        return ['logout' => ['post']];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    /**
     * Início: receitas para fazer, o que comprar e quanto vendeu.
     */
    public function actionIndex()
    {
        $previsao = PrevisaoEncomendas::calcular();

        return $this->render('index', [
            'acabando' => Ingrediente::comEstoqueBaixo(),
            'mes' => Caixa::resumo(date('Y-m-01')),
            'chegando' => PrevisaoEncomendas::chegando(previsao: $previsao),
            'faltaEncomenda' => $previsao['comprar'] !== [],
        ]);
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }
}