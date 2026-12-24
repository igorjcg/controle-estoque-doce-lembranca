<?php

namespace app\models;

/**
 * Dinheiro do período: vendas, custo, lucro e compras.
 */
class Caixa
{
    /**
     * @param string $de data Y-m-d
     * @return array{vendas: float, aReceber: float, lucro: float, semCusto: int, compras: float, gastos: float, sobrou: float}
     */
    public static function resumo(string $de, ?string $ate = null): array
    {
        // O sinal sai do valor da venda: ele é contado no dia dele, logo abaixo.
        $semSinal = 'v.valor - COALESCE(e.sinal, 0)';
        $linha = self::vendas($de, $ate)
            ->select([
                'vendas' => "SUM(CASE WHEN v.recebido = 1 THEN $semSinal ELSE 0 END)",
                'aReceber' => "SUM(CASE WHEN v.recebido = 0 THEN $semSinal ELSE 0 END)",
                'lucro' => 'SUM(CASE WHEN v.custo IS NULL THEN 0 ELSE v.valor - v.custo END)',
                'semCusto' => 'SUM(CASE WHEN v.custo IS NULL THEN 1 ELSE 0 END)',
            ])
            ->asArray()
            ->one();

        $vendas = (float) ($linha['vendas'] ?? 0) + self::sinais($de, $ate);
        $compras = MovimentacaoEstoque::totalCompras($de, $ate);
        $gastos = Gasto::total($de, $ate);

        return [
            'vendas' => $vendas,
            'aReceber' => (float) ($linha['aReceber'] ?? 0),
            'lucro' => (float) ($linha['lucro'] ?? 0),
            'semCusto' => (int) ($linha['semCusto'] ?? 0),
            'compras' => $compras,
            'gastos' => $gastos,
            'sobrou' => $vendas - $compras - $gastos,
        ];
    }

    private static function vendas(string $de, ?string $ate): \yii\db\ActiveQuery
    {
        return Venda::find()->alias('v')
            ->leftJoin(['e' => Encomenda::tableName()], 'e.id_venda = v.id')
            ->andWhere(['>=', 'v.data', $de])->andFilterWhere(['<=', 'v.data', $ate]);
    }

    /** Sinais cujo dia já chegou. */
    private static function sinais(string $de, ?string $ate): float
    {
        return (float) Encomenda::find()
            ->andWhere(['between', 'sinal_data', $de, min($ate ?? date('Y-m-d'), date('Y-m-d'))])
            ->sum('sinal');
    }
}
