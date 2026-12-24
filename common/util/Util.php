<?php

namespace app\common\util;


class Util
{
    public static function gerarTokenConvite(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function gerarExpiracaoConvite(int $horas = 48): int
    {
        return time() + ($horas * 3600);
    }

    /**
     * Lê "12,50", "12.50" ou "1.250,50". Com $milhar, "1.000" é mil e não um.
     */
    public static function lerNumero($valor, bool $milhar = false): string
    {
        $texto = trim((string) $valor);
        if (str_contains($texto, ',')) {
            $texto = str_replace(['.', ','], ['', '.'], $texto);
        } elseif ($milhar && preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', $texto)) {
            $texto = str_replace('.', '', $texto);
        }

        return $texto;
    }

    /**
     * Valor como é digitado num campo de preço: "12,50".
     */
    public static function formatParaCampo(float $valor): string
    {
        return number_format($valor, 2, ',', '');
    }

    /** O mesmo, para o campo: o que não é número (digitado errado) volta como veio. */
    public static function paraCampo($valor)
    {
        return is_numeric($valor) ? self::formatParaCampo((float) $valor) : $valor;
    }

    /** (11) 98888-7777 ou (11) 3333-4444. */
    public static function formatTelefone($numero): string
    {
        $numero = (string) $numero;

        return preg_match('/^(\d{2})(\d{4,5})(\d{4})$/', $numero, $p) ? "({$p[1]}) {$p[2]}-{$p[3]}" : $numero;
    }

    public static function formatMoeda(float $valor): string
    {
        $sinal = round($valor, 2) < 0 ? '−' : '';

        return $sinal . 'R$ ' . number_format(abs($valor), 2, ',', '.');
    }

    public static function formatDecimalTrimmed(
        float $valor,
        int $casasDecimais = 3,
        string $separadorDecimal = ',',
        string $separadorMilhar = '.'
    ): string {
        return rtrim(
            rtrim(number_format($valor, $casasDecimais, $separadorDecimal, $separadorMilhar), '0'),
            $separadorDecimal
        );
    }

    public static function formatQuantidadeComUnidade(
        float $quantidade,
        ?string $sigla,
        int $casasDecimais = 3
    ): string {
        // A partir de mil, grama vira quilo e mililitro vira litro.
        if (abs($quantidade) >= 1000 && in_array($sigla, ['g', 'ml'], true)) {
            $quantidade /= 1000;
            $sigla = $sigla === 'g' ? 'kg' : 'L';
        }

        $valorFormatado = static::formatDecimalTrimmed($quantidade, $casasDecimais);

        if ($sigla === null || $sigla === '') {
            return $valorFormatado;
        }

        return $valorFormatado . ' ' . $sigla;
    }

    /** Regras do campo "data" dos lançamentos: hoje se vazio, e nunca no futuro. */
    public static function regrasData(): array
    {
        return [
            [['data'], 'default', 'value' => date('Y-m-d')],
            [['data'], 'date', 'format' => 'php:Y-m-d', 'message' => 'Escolha um dia válido.'],
            [['data'], 'compare', 'compareValue' => date('Y-m-d'), 'operator' => '<=', 'message' => 'A data não pode ser depois de hoje.'],
        ];
    }
}
