<?php

namespace app\models;

use app\common\util\Util;
use yii\base\Model;

/**
 * Fiz: quantas vezes a receita, quantas saíram e quando.
 */
class FazerForm extends Model
{
    public $vezes = '1';
    public $sairam = '';
    public $data;

    public Receita $receita;

    /** @var Ingrediente[] o que faltou, para a tela levar ao Comprei e ao Contei */
    public array $emFalta = [];

    /** A que foi gravada ou a que está sendo corrigida. */
    public ?Producao $producao = null;

    public static function deProducao(Producao $producao): self
    {
        return new self([
            'receita' => $producao->receita,
            'producao' => $producao,
            'vezes' => Util::formatDecimalTrimmed((float) $producao->quantidade, 3, ',', ''),
            'sairam' => (float) $producao->rendimento > 0 ? Util::formatDecimalTrimmed((float) $producao->rendimento, 3, ',', '') : '',
            'data' => $producao->data,
        ]);
    }

    public function rules(): array
    {
        return [
            [['vezes', 'sairam'], 'trim'],
            [['vezes'], 'required', 'message' => 'Diga quantas vezes fez a receita.'],
            [['vezes'], 'validarVezes'],
            [['sairam'], 'validarSairam'],
            ...Util::regrasData(),
        ];
    }

    public function attributeLabels(): array
    {
        return ['vezes' => 'Quantas receitas fez?', 'sairam' => 'Quantas saíram?', 'data' => 'Quando?'];
    }

    public function validarVezes(): void
    {
        $vezes = $this->getVezes();
        if ($vezes <= 0 || $vezes > 100) {
            $this->addError('vezes', 'Escreva quantas receitas fez, como 1, 0,5 ou 2.');
        }
    }

    public function validarSairam(): void
    {
        if (!preg_match('/^[\d.,]+$/', (string) $this->sairam) || (float) Util::lerNumero($this->sairam, true) <= 0) {
            $this->addError('sairam', 'Em "Quantas saíram?", escreva um número maior que zero.');
        }
    }

    private function getVezes(): float
    {
        $texto = (string) $this->vezes;

        return preg_match('#^[\d.,/ ]+$#', $texto) ? (float) ReceitaForm::lerQuantidade($texto) : 0.0;
    }

    /**
     * @return string|null mensagem de confirmação, ou null se algo impediu
     */
    public function salvar(): ?string
    {
        if (!$this->validate()) {
            return null;
        }

        $vezes = round($this->getVezes(), 3);
        $consumo = array_filter(
            $this->getConsumo($vezes),
            static fn(array $item) => round($item['quantidade'], 3) > 0
        );
        if ($consumo === []) {
            $this->addError('vezes', 'Esta receita não tem ingrediente com quantidade. Edite a receita.');
            return null;
        }

        $porReceita = (float) $this->receita->rendimento;
        $sairam = $this->sairam !== '' ? (float) Util::lerNumero($this->sairam, true) : round($porReceita * $vezes, 3);
        // Mudou as vezes e não mexeu em "saíram": acompanha na proporção.
        $anterior = $this->producao;
        if ($anterior !== null && abs($vezes - (float) $anterior->quantidade) > 0.0005
            && abs($sairam - (float) $anterior->rendimento) < 0.0005) {
            $sairam = round((float) $anterior->rendimento * $vezes / (float) $anterior->quantidade, 3);
        }
        if ($sairam <= 0) {
            $this->addError('sairam', 'Diga quantas saíram.');
            return null;
        }

        try {
            return Producao::getDb()->transaction(fn() => $this->gravar($consumo, $vezes, $sairam, $porReceita));
        } catch (\DomainException $e) {
            // Erro já anotado no campo; a transação foi desfeita.
            return null;
        }
    }

    private function gravar(array $consumo, float $vezes, float $sairam, float $porReceita): string
    {
        Receita::travar($this->receita->id);
        $anterior = $this->producao;
        $antigos = [];
        if ($anterior !== null) {
            $sobra = $this->receita->getProntos() - (float) $anterior->rendimento + $sairam;
            if ($sobra < -0.0005) {
                $minimo = Util::formatDecimalTrimmed($sairam - $sobra);
                $this->addError('sairam', "Parte do que saiu já foi vendida: não dá para ficar com menos de $minimo.");
                throw new \DomainException();
            }
            $antigos = $anterior->getMovimentacoesEstoque()->select('id_ingrediente')->column();
        }

        Ingrediente::travar(array_merge(array_keys($consumo), $antigos));
        // Só data ou quantas saíram: o que foi baixado na época continua valendo.
        if ($anterior !== null && abs($vezes - (float) $anterior->quantidade) < 0.0005) {
            return $this->ajustarSemBaixar($anterior, $sairam);
        }
        if ($anterior !== null) {
            MovimentacaoEstoque::deleteAll(['id_producao' => $anterior->id]);
        }
        if (!$this->temTudo($consumo)) {
            throw new \DomainException();
        }

        $this->producao = Producao::fazer($this->receita, $consumo, $vezes, $sairam, $this->data, $anterior);
        Ingrediente::recalcularCustos(array_diff($antigos, array_keys($consumo)));
        if ($porReceita <= 0) {
            $this->receita->rendimento = round($sairam / $vezes, 3);
            $this->receita->salvarOuFalhar('Não deu para guardar. Tente de novo.', ['rendimento']);
        }

        return "Anotado: você fez {$this->receita->nome} e saíram " . Util::formatDecimalTrimmed($sairam) . '.';
    }

    private function ajustarSemBaixar(Producao $producao, float $sairam): string
    {
        $producao->rendimento = $sairam;
        $producao->data = $this->data;
        $producao->salvarOuFalhar('Não deu para guardar. Tente de novo.', ['rendimento', 'data']);
        MovimentacaoEstoque::updateAll(['data' => $this->data], ['id_producao' => $producao->id]);
        Ingrediente::recalcularCustos($producao->getMovimentacoesEstoque()->select('id_ingrediente')->column());

        return "Anotado: você fez {$this->receita->nome} e saíram " . Util::formatDecimalTrimmed($sairam) . '.';
    }

    /**
     * O que sai do estoque. Corrigindo, parte do que foi baixado na época, não da receita de hoje.
     *
     * @return array<int, array{ingrediente: Ingrediente, quantidade: float}>
     */
    public function getConsumo(float $vezes, bool $arredondar = true): array
    {
        if ($this->producao === null || (float) $this->producao->quantidade <= 0) {
            return $this->receita->getConsumoPorIngrediente($vezes, $arredondar);
        }

        $fator = $vezes / (float) $this->producao->quantidade;
        $consumo = [];
        foreach ($this->producao->getMovimentacoesEstoque()->with('ingredienteComExcluido.unidadeMedida')->all() as $m) {
            $ingrediente = $m->ingredienteComExcluido;
            $consumo[$ingrediente->id] ??= ['ingrediente' => $ingrediente, 'quantidade' => 0.0];
            $consumo[$ingrediente->id]['quantidade'] += (float) $m->quantidade * $fator;
        }
        return $arredondar ? Receita::arredondarContados($consumo) : $consumo;
    }

    /**
     * Consumo de uma receita, para a tela multiplicar pelas vezes.
     * Corrigindo, o que esta vez já tinha baixado conta como disponível.
     */
    public function getItensDaTela(): array
    {
        $devolve = $this->producao === null ? [] : $this->producao->getMovimentacoesEstoque()
            ->select(['quantidade', 'id_ingrediente'])->indexBy('id_ingrediente')->column();
        $itens = [];
        foreach ($this->getConsumo(1.0, false) as $item) {
            $ingrediente = $item['ingrediente'];
            $itens[] = [
                'nome' => $ingrediente->nome,
                'sigla' => $ingrediente->unidadeMedida->sigla,
                'contado' => $ingrediente->unidadeMedida->isContada(),
                'qtd' => $item['quantidade'],
                'estoque' => $ingrediente->getEstoqueAtual() + (float) ($devolve[$ingrediente->id] ?? 0),
            ];
        }

        return $itens;
    }

    private function temTudo(array $consumo): bool
    {
        $faltas = [];
        foreach ($consumo as $item) {
            $ingrediente = $item['ingrediente'];
            $falta = round($item['quantidade'] - $ingrediente->getEstoqueAtual(), 3);
            if ($falta > 0) {
                $this->emFalta[] = $ingrediente;
                $faltas[] = ['ingrediente' => $ingrediente, 'quantidade' => $falta];
            }
        }
        if ($faltas === []) {
            return true;
        }
        $this->addError('vezes', 'Falta ingrediente: ' . PrevisaoEncomendas::frase($faltas) . '. Lance a compra ou conte o que tem.');

        return false;
    }
}
