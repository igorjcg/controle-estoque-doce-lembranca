<?php

namespace app\models;

use app\common\util\Util;
use yii\base\Model;

/**
 * Base de Comprei, Estragou e Contei: o que, quanto, em que medida e quando.
 */
abstract class MovimentoForm extends Model
{
    /** Medidas do campo "Medida", com o nome que aparece na tela. */
    public const MEDIDAS = ['g' => 'g', 'kg' => 'kg', 'ml' => 'ml', 'L' => 'litros', 'un' => 'unidades'];

    /** Unidade em que o ingrediente é guardado, por categoria de medida. */
    private const BASES = ['peso' => 'g', 'volume' => 'ml', 'unidade' => 'un'];

    public $nome;
    public $quantidade;
    public $unidade;
    public $data;
    /** Quantidade (na unidade base) que a pessoa confirmou, quando foi perguntada. */
    public $confirmado = '';

    /** A quantidade que está pedindo confirmação, ou null. */
    public ?float $exagero = null;

    /** Lançamento sendo corrigido; null quando é um novo. */
    public ?MovimentacaoEstoque $movimento = null;

    private ?Ingrediente $ingrediente = null;

    public function rules(): array
    {
        return [
            [['confirmado'], 'safe'],
            [['nome'], 'trim'],
            [['nome'], 'required', 'message' => 'Diga qual é o ingrediente.'],
            [['nome'], 'string', 'max' => 150],
            [['unidade'], 'required', 'message' => 'Escolha a medida.'],
            [['unidade'], 'in', 'range' => array_keys(self::medidas()), 'message' => 'Escolha a medida.'],
            [['unidade'], 'validarMedida'],
            ...Util::regrasData(),
        ];
    }

    /**
     * Medidas aceitas: unidade base do ingrediente e quanto cada uma vale nela.
     *
     * @return array<string, array{0: string, 1: int}>
     */
    public static function medidas(): array
    {
        $saida = [];
        foreach (UnidadeMedida::UNIDADES as $categoria => $unidades) {
            foreach ($unidades as $medida => $vale) {
                $saida[$medida] = [self::BASES[$categoria], $vale];
            }
        }

        return $saida;
    }

    public function attributeLabels(): array
    {
        return ['nome' => 'O quê?', 'quantidade' => 'Quanto?', 'unidade' => 'Medida', 'data' => 'Quando?'];
    }

    public function validarMedida(): void
    {
        $sigla = $this->getIngrediente()?->unidadeMedida->sigla;
        if ($sigla !== null && isset(self::medidas()[$this->unidade]) && self::medidas()[$this->unidade][0] !== $sigla) {
            $nomes = ['g' => 'gramas ou kg', 'ml' => 'ml ou litros', 'un' => 'unidades'];
            $this->addError('unidade', "{$this->nome} é contado em {$nomes[$sigla]}. Troque a medida.");
        }
    }

    public function getIngrediente(): ?Ingrediente
    {
        if ($this->ingrediente === null) {
            // Ao corrigir, o ingrediente do próprio lançamento vale mesmo se foi escondido.
            $proprio = $this->movimento?->ingredienteComExcluido;
            if ($proprio !== null && mb_strtolower($proprio->nome) === mb_strtolower(trim((string) $this->nome))) {
                $this->ingrediente = $proprio;
            } elseif (trim((string) $this->nome) !== '') {
                $this->ingrediente = Ingrediente::find()->with('unidadeMedida')->andWhere(['nome' => trim($this->nome)])->one();
            }
        }

        return $this->ingrediente;
    }

    /**
     * Lê o número digitado; em g, ml e unidades, "1.000" é mil.
     */
    protected function ler($valor): float
    {
        return (float) Util::lerNumero($valor, in_array($this->unidade, ['g', 'ml', 'un'], true));
    }

    protected function paraBase(float $quantidade): float
    {
        return round($quantidade * self::medidas()[$this->unidade][1], 3);
    }

    protected function formatar(float $quantidade): string
    {
        return Util::formatQuantidadeComUnidade($quantidade, $this->getIngrediente()->unidadeMedida->sigla);
    }

    /** Sem histórico, só pergunta a partir de 50 kg, 50 litros ou 1.000 unidades. */
    private const ENORME = ['g' => 50000, 'ml' => 50000, 'un' => 1000];

    /**
     * Mais de 10 vezes o normal costuma ser medida trocada (kg no lugar de g): pede confirmação.
     * A confirmação vale só para a quantidade mostrada.
     */
    protected function quantidadeConfirmada(float $quantidade, float $saldo = 0.0): bool
    {
        $ingrediente = $this->getIngrediente();
        $sigla = $ingrediente?->unidadeMedida->sigla ?? self::medidas()[$this->unidade][0];
        $maior = $ingrediente === null ? 0.0 : (float) MovimentacaoEstoque::find()
            ->andWhere(['id_ingrediente' => $ingrediente->id, 'id_tipo_movimentacao' => [TipoMovimentacao::COMPRA, TipoMovimentacao::JA_TINHA]])
            ->andFilterWhere(['<>', 'id', $this->movimento?->id])
            ->max('quantidade');
        $normal = max($maior, $saldo);
        $limite = $normal > 0 ? 10 * $normal : self::ENORME[$sigla];
        if ($quantidade <= $limite || abs((float) $this->confirmado - $quantidade) < 0.0005) {
            return true;
        }

        $this->exagero = $quantidade;
        $this->addError('quantidade', Util::formatQuantidadeComUnidade($quantidade, $sigla) . ' de ' . trim((string) $this->nome)
            . ' é muito mais que o normal. Confira a medida; se está certo, marque abaixo.');

        return false;
    }

    /** Campo e mensagem quando o lançamento tiraria mais do que há. */
    protected function recusaPorFalta(Ingrediente $ingrediente, float $antes): array
    {
        return ['quantidade', 'Parte disso já foi usada. Confira a quantidade ou conte o que tem.'];
    }

    /**
     * Grava o lançamento (criando o ingrediente novo) e refaz o custo de quem foi afetado.
     * Nada é gravado se o estoque ficar abaixo de zero.
     */
    protected function gravar(MovimentacaoEstoque $movimentacao): bool
    {
        $anterior = $movimentacao->isNewRecord ? null : (int) $movimentacao->getOldAttribute('id_ingrediente');
        // O que este lançamento já tirava volta a valer enquanto ele é corrigido.
        $jaSaia = !$movimentacao->isNewRecord && in_array((int) $movimentacao->getOldAttribute('id_tipo_movimentacao'), TipoMovimentacao::SAIDAS, true)
            ? (float) $movimentacao->getOldAttribute('quantidade') : 0.0;
        $erro = null;

        try {
            MovimentacaoEstoque::getDb()->transaction(function () use ($movimentacao, $anterior, $jaSaia, &$erro) {
                $ingrediente = $this->getIngrediente() ?? $this->criarIngrediente();
                $afetados = [$ingrediente->id => $ingrediente];
                if ($anterior !== null && $anterior !== (int) $ingrediente->id) {
                    $afetados[$anterior] = Ingrediente::findComExcluidos()->andWhere(['id' => $anterior])->one();
                }
                Ingrediente::travar(array_keys($afetados));
                $antes = array_map(static fn(Ingrediente $i) => round($i->getEstoqueAtual(), 3), $afetados);

                $movimentacao->id_ingrediente = $ingrediente->id;
                $movimentacao->data = $this->data;
                if (!$movimentacao->save()) {
                    throw new \RuntimeException('Não deu para guardar. Confira os campos e tente de novo.');
                }
                foreach ($afetados as $id => $afetado) {
                    $depois = round($afetado->getEstoqueAtual(), 3);
                    if ($depois < 0 && $depois < $antes[$id]) {
                        $erro = $this->recusaPorFalta($afetado, $antes[$id] + ($id === $anterior ? $jaSaia : 0));
                        throw new \RuntimeException($erro[1]);
                    }
                }
                foreach ($afetados as $afetado) {
                    $afetado->recalcularCustoMedio();
                }
            });
        } catch (\RuntimeException $e) {
            $this->addError($erro[0] ?? 'nome', $e->getMessage());
            return false;
        }
        $this->movimento = $movimentacao;

        return true;
    }

    private function criarIngrediente(): Ingrediente
    {
        $sigla = self::medidas()[$this->unidade][0];
        $unidade = UnidadeMedida::find()->andWhere(['sigla' => $sigla])->one();
        $ingrediente = new Ingrediente([
            'nome' => trim($this->nome),
            'id_unidade_medida' => $unidade?->id,
            'estoque_minimo_alerta' => 0,
        ]);
        if (!$ingrediente->save()) {
            throw new \RuntimeException('Não deu para criar o ingrediente. Confira o nome e a medida.');
        }
        unset($ingrediente->unidadeMedida);

        return $this->ingrediente = $ingrediente;
    }

    /**
     * O que as telas precisam saber de cada ingrediente.
     */
    public static function getIngredientesDaTela(): array
    {
        $saida = [];
        foreach (Ingrediente::findParaLista()->all() as $i) {
            $ultima = MovimentacaoEstoque::find()
                ->andWhere(['id_ingrediente' => $i->id, 'id_tipo_movimentacao' => TipoMovimentacao::COMPRA])
                ->orderBy(['data' => SORT_DESC, 'id' => SORT_DESC])
                ->one();
            $item = ['nome' => $i->nome, 'sigla' => $i->unidadeMedida->sigla];
            if ($ultima !== null) {
                $pacotes = (int) $ultima->embalagens;
                [$quanto, $medida] = self::paraTela((float) ($pacotes ? $ultima->tamanho_embalagem : $ultima->quantidade), $i->unidadeMedida->sigla);
                $item += ['pacotes' => $pacotes, 'quanto' => $quanto, 'medida' => $medida];
            }
            $saida[] = $item;
        }

        return $saida;
    }

    /**
     * Quantidade na unidade base para a medida mais legível.
     *
     * @return array{0: string, 1: string} número com vírgula e a medida
     */
    public static function paraTela(float $quantidade, string $sigla): array
    {
        if (abs($quantidade) >= 1000 && $sigla !== 'un') {
            return [Util::formatDecimalTrimmed($quantidade / 1000, 3, ',', ''), $sigla === 'g' ? 'kg' : 'L'];
        }

        return [Util::formatDecimalTrimmed($quantidade, 3, ',', ''), $sigla];
    }
}
