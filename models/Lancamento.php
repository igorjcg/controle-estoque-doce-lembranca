<?php

namespace app\models;

use app\common\util\Util;

/**
 * "Últimos lançamentos": compras, o que foi feito, vendas e perdas, juntos e do mais novo ao mais velho.
 */
class Lancamento
{
    /**
     * @return array<int, array{data: string, criado: int, texto: string, corrigir: ?array, desfazer: array, confirmar: string}>
     */
    public static function ultimos(int $limite = 100): array
    {
        $ordem = ['data' => SORT_DESC, 'id' => SORT_DESC];
        $linhas = [];

        // O que a receita ou a venda baixaram já aparece na própria linha delas.
        $movimentos = MovimentacaoEstoque::find()
            ->with('ingredienteComExcluido.unidadeMedida')
            ->andWhere(['id_producao' => null])
            ->orderBy($ordem)->limit($limite)->all();
        foreach ($movimentos as $m) {
            $nome = $m->ingredienteComExcluido->nome ?? 'ingrediente excluído';
            $quanto = Util::formatQuantidadeComUnidade((float) $m->quantidade, $m->ingredienteComExcluido->unidadeMedida->sigla ?? null);
            $tipo = (int) $m->id_tipo_movimentacao;
            $contagem = $tipo === TipoMovimentacao::CONTAGEM_MAIS || $tipo === TipoMovimentacao::CONTAGEM_MENOS;
            $texto = match ($tipo) {
                TipoMovimentacao::CONTAGEM_MAIS => "Contou $nome: $quanto a mais",
                TipoMovimentacao::CONTAGEM_MENOS => "Contou $nome: $quanto a menos",
                TipoMovimentacao::ESTRAGOU => "Estragou $quanto de $nome",
                TipoMovimentacao::USEI => "Usou $quanto de $nome",
                TipoMovimentacao::COMPRA => "Comprou $quanto de $nome por " . Util::formatMoeda((float) $m->valor_total),
                default => "Já tinha $quanto de $nome",
            };
            $linhas[] = self::linha($m, $texto, $contagem ? null : ['/movimentacao-estoque/editar', 'id' => $m->id],
                ['/movimentacao-estoque/excluir', 'id' => $m->id], 'O estoque volta a ser como era antes.');
        }

        foreach (Producao::find()->with('receita')->orderBy($ordem)->limit($limite)->all() as $p) {
            $saiu = (float) $p->rendimento > 0 ? ': saíram ' . Util::formatDecimalTrimmed((float) $p->rendimento) : '';
            $linhas[] = self::linha($p, "Fez {$p->getNomeReceita()}$saiu", ['/receita/corrigir', 'id' => $p->id],
                ['/producao/delete', 'id' => $p->id], 'Os ingredientes voltam para o estoque.');
        }

        foreach (Venda::find()->with('receita', 'encomenda')->orderBy($ordem)->limit($limite)->all() as $v) {
            $quantas = Util::formatDecimalTrimmed((float) $v->quantidade);
            $texto = $v->perda
                ? "Não vendeu $quantas de {$v->getNomeReceita()}"
                : "Vendeu $quantas de {$v->getNomeReceita()} por " . Util::formatMoeda((float) $v->valor)
                    . ($v->recebido ? '' : ' (falta receber' . ($v->getValorSemSinal() < (float) $v->valor ? ' ' . Util::formatMoeda($v->getValorSemSinal()) : '') . ')');
            $linhas[] = self::linha($v, $texto, ['/venda/update', 'id' => $v->id],
                ['/venda/delete', 'id' => $v->id], 'Eles voltam a ficar prontos' . ($v->perda ? '.' : ' e o valor sai do caixa.'));
        }

        usort($linhas, static fn(array $a, array $b) => [$b['data'], $b['criado']] <=> [$a['data'], $a['criado']]);

        return array_slice($linhas, 0, $limite);
    }

    private static function linha(\yii\db\ActiveRecord $registro, string $texto, ?array $corrigir, array $desfazer, string $efeito): array
    {
        return [
            'data' => (string) $registro->data,
            'criado' => (int) $registro->created_at,
            'texto' => $texto,
            'corrigir' => $corrigir,
            'desfazer' => $desfazer,
            'confirmar' => "Desfazer \"$texto\"? $efeito",
        ];
    }
}
