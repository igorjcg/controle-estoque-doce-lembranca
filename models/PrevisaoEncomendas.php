<?php

namespace app\models;

use app\common\util\Util;

/**
 * As encomendas abertas cabem no que há? Só lê: nada é reservado nem baixado.
 * Quem entrega primeiro usa primeiro o que está pronto e o estoque.
 */
class PrevisaoEncomendas
{
    public const PRONTO = 'pronto';
    public const TEM = 'tem';
    public const FALTA = 'falta';
    public const SEM_RENDIMENTO = 'sem_rendimento';

    /**
     * @return array{
     *     encomendas: array<int, array{estado: string, falta: array<int, array{ingrediente: Ingrediente, quantidade: float}>}>,
     *     comprar: array<int, array{ingrediente: Ingrediente, quantidade: float}>
     * }
     */
    public static function calcular(): array
    {
        $prontos = [];
        // O que vai sobrar de receitas ainda não feitas, e o que falta para fazê-las.
        $sobra = [];
        $faltaDaSobra = [];
        $estoque = [];
        $encomendas = [];
        $comprar = [];

        $abertas = Encomenda::find()->with('receita')->andWhere(['entregue' => 0])
            ->orderBy(['data_entrega' => SORT_ASC, 'id' => SORT_ASC])->all();
        foreach ($abertas as $e) {
            $receita = $e->receita;
            $prontos[$receita->id] ??= max($receita->getProntos(), 0);
            $usa = min($prontos[$receita->id], (float) $e->quantidade);
            $prontos[$receita->id] -= $usa;
            $precisa = round((float) $e->quantidade - $usa, 3);

            if ($precisa <= 0) {
                $encomendas[$e->id] = ['estado' => self::PRONTO, 'falta' => []];
                continue;
            }
            $daSobra = min($sobra[$receita->id] ?? 0, $precisa);
            $sobra[$receita->id] = ($sobra[$receita->id] ?? 0) - $daSobra;
            $precisa = round($precisa - $daSobra, 3);
            $herdada = $daSobra > 0 ? $faltaDaSobra[$receita->id] : [];
            if ($precisa <= 0) {
                $encomendas[$e->id] = ['estado' => $herdada === [] ? self::TEM : self::FALTA, 'falta' => $herdada];
                continue;
            }
            $rende = (float) $receita->rendimento;
            if ($rende <= 0) {
                $encomendas[$e->id] = ['estado' => self::SEM_RENDIMENTO, 'falta' => []];
                continue;
            }

            // Só se faz receita inteira; o que sobra fica para a próxima encomenda dela.
            $vezes = ceil(round($precisa / $rende, 6));
            $sobra[$receita->id] += $vezes * $rende - $precisa;

            $falta = [];
            foreach ($receita->getConsumoPorIngrediente($vezes) as $id => $item) {
                $estoque[$id] ??= max($item['ingrediente']->getEstoqueAtual(), 0);
                $sem = round($item['quantidade'] - $estoque[$id], 3);
                $estoque[$id] = max($estoque[$id] - $item['quantidade'], 0);
                if ($sem <= 0) {
                    continue;
                }
                $falta[$id] = ['ingrediente' => $item['ingrediente'], 'quantidade' => $sem];
                $comprar[$id] ??= ['ingrediente' => $item['ingrediente'], 'quantidade' => 0.0];
                $comprar[$id]['quantidade'] += $sem;
            }
            $faltaDaSobra[$receita->id] = $falta;
            $falta += $herdada;
            $encomendas[$e->id] = ['estado' => $falta === [] ? self::TEM : self::FALTA, 'falta' => $falta];
        }

        return ['encomendas' => $encomendas, 'comprar' => $comprar];
    }

    /**
     * As que se entregam em até $dias dias, atrasadas inclusive, para o Início.
     *
     * @return array<int, array{id: int, titulo: string, dia: string, situacao: string}>
     */
    public static function chegando(int $dias = 5, ?array $previsao = null): array
    {
        $proximas = Encomenda::find()->with('receita', 'cliente')
            ->andWhere(['entregue' => 0])
            ->andWhere(['<=', 'data_entrega', date('Y-m-d', strtotime("+$dias days"))])
            ->orderBy(['data_entrega' => SORT_ASC, 'id' => SORT_ASC])->all();
        if ($proximas === []) {
            return [];
        }
        $previsao = ($previsao ?? self::calcular())['encomendas'];

        return array_map(static fn(Encomenda $e) => [
            'id' => (int) $e->id,
            'titulo' => ($e->cliente->nome ?? 'Sem nome') . ' · ' . Util::formatDecimalTrimmed((float) $e->quantidade) . " {$e->receita->nome}",
            'dia' => self::textoDoDia($e->data_entrega, date('Y-m-d')),
            'situacao' => match ($previsao[$e->id]['estado']) {
                self::PRONTO => 'Já tem pronto',
                self::FALTA => 'Falta ingrediente',
                default => 'Falta fazer',
            },
        ], $proximas);
    }

    public static function textoDoDia(string $data, string $hoje): string
    {
        if ($data < $hoje) {
            return 'atrasada';
        }
        if ($data === $hoje) {
            return 'hoje';
        }
        if ($data === date('Y-m-d', strtotime("$hoje +1 day"))) {
            return 'amanhã';
        }
        $semana = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];

        return $semana[(int) date('w', strtotime($data))] . ' ' . date('d/m', strtotime($data));
    }

    /**
     * "200 g de Chocolate e 3 un de Ovo".
     *
     * @param array<int, array{ingrediente: Ingrediente, quantidade: float}> $itens
     */
    public static function frase(array $itens): string
    {
        $partes = array_values(array_map(static fn(array $item) => Util::formatQuantidadeComUnidade(
            $item['quantidade'],
            $item['ingrediente']->unidadeMedida->sigla
        ) . " de {$item['ingrediente']->nome}", $itens));
        if ($partes === []) {
            return '';
        }
        $ultima = array_pop($partes);

        return $partes === [] ? $ultima : implode(', ', $partes) . " e $ultima";
    }
}
