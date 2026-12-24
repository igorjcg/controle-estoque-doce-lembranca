<?php

namespace app\commands;

use app\models\BaixaForm;
use app\models\Cliente;
use app\models\CompraForm;
use app\models\ContagemForm;
use app\models\ConviteUsuario;
use app\models\Encomenda;
use app\models\EncomendaForm;
use app\models\FazerForm;
use app\models\Gasto;
use app\models\Ingrediente;
use app\models\Receita;
use app\models\User;
use app\models\VenderForm;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Carga de demonstração, só para o banco local: php yii demo
 *
 * Só roda se existir o arquivo config/permite-demo.local (fora do git) e respondendo à pergunta.
 * O endereço "localhost" sozinho não basta: o banco de produção pode estar na mesma máquina.
 *
 * Preserva receitas, ingredientes das receitas, medidas e usuários. Apaga e recria o resto,
 * gravando pelos mesmos models das telas.
 *
 * Preços consultados em 22/12/2026 (podem mudar; "estimativa" = não achado):
 * - Manteiga sem sal 200 g, R$ 12,79: supermercadohigas6.instabuy.com.br
 * - Chocolate meio amargo 1,01 kg, R$ 80,45: mercadoce.com (Sicao profissional)
 * - Cacau em pó 1 kg, R$ 34,90: mundocerealista.com.br
 * - Farinha 1 kg R$ 4,19, açúcar 1 kg R$ 4,49, ovos R$ 12,59 a dúzia: custoporprato.com.br (07/2026)
 * - Saquinho/folha para brownie, 100 un, R$ 18,90: anúncios no Mercado Livre
 * - Chocolate amargo 1,01 kg R$ 82,00, fermento 100 g R$ 4,50, sal 1 kg R$ 3,00, gás R$ 125,00: estimativa
 * O preço de venda das receitas não é alterado (brownie R$ 6,00, petit gâteau R$ 8,50).
 */
class DemoController extends Controller
{
    /** Pacote de compra: quantidade na medida base, total pago, mínimo para avisar. */
    private const PACOTES = [
        'Manteiga sem sal' => [8, 200, 8 * 12.79, 400],
        'Chocolate meio amargo' => [1, 1010, 80.45, 200],
        'Chocolate amargo' => [1, 1010, 82.00, 200],
        'Ovo' => [1, 36, 37.77, 12],
        'Cacau em pó' => [1, 1000, 34.90, 200],
        'Açúcar' => [1, 1000, 4.49, 500],
        'Farinha de trigo' => [1, 1000, 4.19, 500],
        'Fermento em pó' => [1, 100, 4.50, 20],
        'Sal' => [1, 1000, 3.00, 100],
    ];

    private const CLIENTES = ['Ana (fictícia)', 'Bruno (fictício)', 'Carla (fictícia)', 'Davi (fictício)'];

    public static function bancoEhLocal(string $dsn): bool
    {
        return preg_match('/(?:^mysql:|;)host=(127\.0\.0\.1|localhost)(;|$)/', $dsn) === 1;
    }

    public static function podeRodar(string $dsn, bool $marcador, bool $interativo): bool
    {
        return $marcador && $interativo && self::bancoEhLocal($dsn);
    }

    public function actionIndex(): int
    {
        $marcador = is_file(Yii::getAlias('@app/config/permite-demo.local'));
        if (!self::podeRodar((string) Yii::$app->db->dsn, $marcador, $this->interactive)) {
            $this->stderr("Recusado. A carga apaga lançamentos: só roda no computador de desenvolvimento,\n"
                . "com o arquivo config/permite-demo.local criado e sem --interactive=0.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        if (!$this->confirm('Apagar compras, produções, vendas e gastos deste banco LOCAL e criar dados de exemplo?')) {
            return ExitCode::OK;
        }

        $user = User::find()->orderBy(['id' => SORT_ASC])->one();
        if ($user === null) {
            $this->stderr("Recusado: não há usuário cadastrado.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }
        // Quem consta como autor dos registros.
        Yii::$app->set('user', ['class' => \yii\web\User::class, 'identityClass' => User::class, 'enableSession' => false]);
        Yii::$app->user->setIdentity($user);

        $brownie = Receita::findOne(['nome' => 'Brownie']);
        $petit = Receita::findOne(['nome' => 'Petit gâteau']);
        if ($brownie === null || $petit === null) {
            $this->stderr("Recusado: cadastre antes as receitas Brownie e Petit gâteau.\n");
            return ExitCode::UNSPECIFIED_ERROR;
        }

        Yii::$app->db->transaction(function () use ($brownie, $petit, $user) {
            $this->limpar();
            $this->gerar($brownie, $petit);
            $this->extras($brownie, $petit, $user);
        });
        $this->stdout("Dados de exemplo criados.\n");

        return ExitCode::OK;
    }

    private function limpar(): void
    {
        $db = Yii::$app->db;
        foreach (['encomenda', 'movimentacao_estoque', 'venda', 'cliente', 'producao', 'gasto', 'convite_usuario'] as $tabela) {
            $db->createCommand()->delete("{{%$tabela}}")->execute();
        }
        $db->createCommand('DELETE FROM {{%ingrediente}} WHERE id NOT IN
            (SELECT id_ingrediente FROM {{%receita_ingrediente}} WHERE id_ingrediente IS NOT NULL)')->execute();
    }

    /** Nove semanas de compras, produção e vendas, em ordem de data. */
    private function gerar(Receita $brownie, Receita $petit): void
    {
        for ($semana = 8; $semana >= 0; $semana--) {
            $inicio = $semana * 7 + 6;
            $this->repor([$brownie, $petit], $this->dia($inicio));
            if ($semana === 8) {
                $this->comprar('Saquinho para brownie', 1, 100, 18.90, $this->dia($inicio), 'un');
            }

            $this->fazer($brownie, '2', $this->dia($inicio - 1));
            $this->vender($brownie, 12, $this->dia($inicio - 1), self::CLIENTES[$semana % 4]);
            $this->vender($brownie, 16, $this->dia($inicio - 3));
            $this->fazer($petit, '2', $this->dia($inicio - 4));
            $this->vender($petit, 8, $this->dia($inicio - 4));
            // As duas últimas vendas a cliente ainda não foram pagas.
            $this->vender($petit, 6, $this->dia($inicio - 5), self::CLIENTES[($semana + 1) % 4], $semana > 1);

            if ($semana % 3 === 1) {
                $this->vender($brownie, 2, $this->dia($inicio - 6), '', true, true);
            }
        }
    }

    private function extras(Receita $brownie, Receita $petit, User $user): void
    {
        $baixa = new BaixaForm();
        $baixa->load(['nome' => 'Ovo', 'quantidade' => '2', 'unidade' => 'un', 'data' => $this->dia(9)], '');
        $this->exigir($baixa->salvar(), $baixa);

        foreach (Ingrediente::findParaLista()->all() as $ingrediente) {
            $ingrediente->estoque_minimo_alerta = self::PACOTES[$ingrediente->nome][3] ?? 30;
            if (!$ingrediente->save()) {
                $this->exigir(null, $ingrediente);
            }
        }
        // Uma contagem, que deixa um item "acabando".
        $contagem = new ContagemForm(['ingrediente' => Ingrediente::findParaLista()->andWhere(['nome' => 'Saquinho para brownie'])->one()]);
        $contagem->load(['quantidade' => '20', 'data' => $this->dia(1)], '');
        $this->exigir($contagem->salvar(), $contagem);

        foreach ([[41, 'Gás', '125,00'], [20, 'Entregas', '32,00'], [6, 'Gás', '125,00']] as [$dias, $descricao, $valor]) {
            $gasto = new Gasto();
            $gasto->load(['descricao' => $descricao, 'valor' => $valor, 'data' => $this->dia($dias)], '');
            if (!$gasto->save()) {
                $this->exigir(null, $gasto);
            }
        }

        $encomendas = [
            [self::CLIENTES[0], $brownie, 4, 0, '24,00', '10', true],
            [self::CLIENTES[1], $brownie, 16, 2, '90,00', '30', false],
            [self::CLIENTES[2], $petit, 8, 9, '68,00', '0', false],
        ];
        foreach ($encomendas as [$cliente, $receita, $quantas, $emDias, $valor, $sinal, $entregue]) {
            $form = EncomendaForm::de(new Encomenda());
            $form->load([
                'id_cliente' => Cliente::achar($cliente)->id,
                'id_receita' => $receita->id,
                'quantidade' => (string) $quantas,
                'data_entrega' => date('Y-m-d', strtotime("+$emDias days")),
                'valor' => $valor,
                'tem_sinal' => $sinal > 0 ? 1 : 0,
                'sinal' => $sinal,
                'sinal_data' => $sinal > 0 ? $this->dia(2) : '',
            ], '');
            $this->exigir($form->salvar(), $form);
            if ($entregue && ($erro = $form->encomenda->entregar(true)) !== null) {
                throw new \RuntimeException($erro);
            }
        }

        // Convite já vencido: mostra a tabela preenchida sem abrir porta para ninguém.
        $convite = new ConviteUsuario([
            'token' => bin2hex(random_bytes(32)),
            'criado_por' => $user->id,
            'criado_em' => time() - 40 * 86400,
            'expira_em' => time() - 33 * 86400,
        ]);
        if (!$convite->save()) {
            $this->exigir(null, $convite);
        }
    }

    /** Compra um pacote do que não dá para as duas fornadas da semana. */
    private function repor(array $receitas, string $data): void
    {
        $preciso = [];
        foreach ($receitas as $receita) {
            foreach ($receita->getConsumoPorIngrediente(2) as $id => $item) {
                $preciso[$id] = ($preciso[$id] ?? 0) + $item['quantidade'];
            }
        }
        foreach ($preciso as $id => $quantidade) {
            $ingrediente = Ingrediente::findParaLista()->andWhere(['id' => $id])->one();
            [$pacotes, $cada, $total] = self::PACOTES[$ingrediente->nome];
            if ($ingrediente->getEstoqueAtual() < $quantidade) {
                $this->comprar($ingrediente->nome, $pacotes, $cada, $total, $data, $ingrediente->unidadeMedida->sigla);
            }
        }
    }

    private function comprar(string $nome, int $pacotes, int $cada, float $total, string $data, string $unidade): void
    {
        $compra = new CompraForm();
        $compra->load([
            'nome' => $nome,
            'unidade' => $unidade,
            'pacotes' => $pacotes > 1 ? (string) $pacotes : '',
            'cada' => $pacotes > 1 ? (string) $cada : '',
            'quantidade' => $pacotes > 1 ? '' : (string) $cada,
            'total' => number_format($total, 2, ',', ''),
            'data' => $data,
        ], '');
        $this->exigir($compra->salvar(), $compra);
    }

    private function fazer(Receita $receita, string $vezes, string $data): void
    {
        $form = new FazerForm(['receita' => Receita::findOne($receita->id)]);
        $form->load(['vezes' => $vezes, 'data' => $data], '');
        $this->exigir($form->salvar(), $form);
    }

    private function vender(Receita $receita, int $quantas, string $data, string $para = '', bool $recebido = true, bool $perda = false): void
    {
        $form = new VenderForm(['perda' => $perda]);
        $form->load([
            'id_receita' => $receita->id,
            'quantidade' => (string) $quantas,
            'recebido' => $recebido ? 1 : 0,
            'cliente' => $para,
            'data' => $data,
        ], '');
        $this->exigir($form->salvar(), $form);
    }

    private function dia(int $atras): string
    {
        return date('Y-m-d', strtotime("-$atras days"));
    }

    private function exigir($resultado, \yii\base\Model $form): void
    {
        if ($resultado === null) {
            throw new \RuntimeException(get_class($form) . ': ' . implode(' ', $form->getFirstErrors()));
        }
    }
}
