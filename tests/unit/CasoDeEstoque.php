<?php

namespace tests\unit;

use app\models\Caixa;
use app\models\CompraForm;
use app\models\Ingrediente;
use app\models\Producao;
use app\models\Receita;
use app\models\ReceitaForm;
use app\models\UnidadeMedida;
use app\models\User;
use Yii;

/** Base dos testes de estoque: cada teste roda em uma transação com usuário e unidades. */
abstract class CasoDeEstoque extends \Codeception\Test\Unit
{
    /** @var array<string, int> id da unidade pela sigla */
    protected array $unidades = [];

    protected function _before()
    {
        $user = new User();
        $nome = 'teste' . uniqid();
        $user->setAttributes(['username' => $nome, 'email' => $nome . '@example.com', 'password_hash' => 'x', 'auth_key' => 'x'], false);
        $user->save(false);
        Yii::$app->user->setIdentity($user);

        foreach (['g' => ['Grama', 'peso'], 'ml' => ['Mililitro', 'volume'], 'un' => ['Unidade', 'unidade']] as $sigla => [$nome, $categoria]) {
            $unidade = UnidadeMedida::find()->andWhere(['sigla' => $sigla])->one();
            if ($unidade === null) {
                $unidade = new UnidadeMedida(['nome' => $nome, 'sigla' => $sigla, 'categoria' => $categoria, 'fator_base' => 1]);
                $unidade->save(false);
            }
            $this->unidades[$sigla] = $unidade->id;
        }
    }

    protected function ingrediente(string $nome, string $sigla = 'g', array $extra = []): Ingrediente
    {
        $i = new Ingrediente($extra + ['nome' => $nome, 'id_unidade_medida' => $this->unidades[$sigla], 'estoque_minimo_alerta' => 0]);
        $i->save(false);

        return $i;
    }

    protected function ache(string $nome): Ingrediente
    {
        return Ingrediente::find()->andWhere(['nome' => $nome])->one();
    }

    /** Envia a tela Comprei; quem chama confere os erros. */
    protected function comprar(array $dados, ?CompraForm $form = null): CompraForm
    {
        $form ??= new CompraForm();
        $form->load($dados, '');
        $form->salvar();

        return $form;
    }

    /** Envia a tela da receita, nova ou a corrigir. */
    protected function salvarReceita(array $post, ?Receita $receita = null): ReceitaForm
    {
        $form = ReceitaForm::de($receita ?? new Receita());
        verify($form->carregar($post))->true();
        $form->salvar();

        return $form;
    }

    protected function receitaComProntos(float $prontos, float $custo): Receita
    {
        $receita = new Receita(['nome' => 'Bolo de teste', 'rendimento' => 8]);
        verify($receita->save())->true();
        if ($prontos > 0) {
            $producao = new Producao(['id_receita' => $receita->id, 'quantidade' => 1, 'rendimento' => $prontos, 'data' => date('Y-m-d'), 'custo_total' => $custo]);
            verify($producao->save(false))->true();
        }

        return $receita;
    }

    /** As contas do mês corrente. */
    protected function mes(): array
    {
        return Caixa::resumo(date('Y-m-01'), date('Y-m-t'));
    }
}
