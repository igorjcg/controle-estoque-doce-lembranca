<?php

namespace app\models;

use app\models\traits\Auditavel;
use app\models\traits\ComData;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Model da tabela "movimentacao_estoque".
 */
class MovimentacaoEstoque extends ActiveRecord
{
    use Auditavel, ComData;

    public static function tableName(): string
    {
        return '{{%movimentacao_estoque}}';
    }

    public function rules(): array
    {
        return [
            [['id_ingrediente', 'id_tipo_movimentacao', 'quantidade'], 'required'],
            [['id_ingrediente', 'id_producao', 'embalagens'], 'integer'],
            [['tamanho_embalagem'], 'number'],
            [['data'], 'safe'],
            [['quantidade', 'valor_total'], 'number'],
            [['id_tipo_movimentacao'], 'exist', 'skipOnError' => true, 'targetClass' => TipoMovimentacao::class, 'targetAttribute' => 'id'],
            // Vale o ingrediente escondido: é preciso poder corrigir os lançamentos dele.
            [['id_ingrediente'], 'exist', 'skipOnError' => true, 'targetRelation' => 'ingredienteComExcluido'],
            [['id_producao'], 'exist', 'skipOnError' => true, 'targetClass' => Producao::class, 'targetAttribute' => ['id_producao' => 'id']],
        ];
    }

    public function isSaida(): bool
    {
        return in_array((int) $this->id_tipo_movimentacao, TipoMovimentacao::SAIDAS, true);
    }

    /**
     * Compra ou baixa digitada: só essas podem ser corrigidas à mão.
     */
    public function isManual(): bool
    {
        return $this->id_producao === null;
    }

    /**
     * Apaga um lançamento, se isso não deixar o estoque abaixo de zero.
     *
     * @throws \RuntimeException com a mensagem para quem usa
     */
    public function desfazer(): void
    {
        static::getDb()->transaction(function () {
            $ingrediente = $this->ingredienteComExcluido;
            Ingrediente::travar([$ingrediente->id]);
            $antes = round($ingrediente->getEstoqueAtual(), 3);
            if ($this->delete() === false) {
                throw new \RuntimeException('Não deu para desfazer. Tente de novo.');
            }
            $depois = round($ingrediente->getEstoqueAtual(), 3);
            if ($depois < 0 && $depois < $antes) {
                throw new \RuntimeException("Parte do que entrou de {$ingrediente->nome} já foi usada. Desfaça antes o que usou, ou conte o que tem.");
            }
            $ingrediente->recalcularCustoMedio();
        });
    }

    /**
     * Preenche este lançamento como saída ao custo médio atual.
     */
    public function preencherSaida(Ingrediente $ingrediente, float $quantidade, float $total, int $tipo): self
    {
        $this->id_ingrediente = $ingrediente->id;
        $this->id_tipo_movimentacao = $tipo;
        $this->quantidade = $quantidade;
        $this->valor_total = $total;

        return $this;
    }

    /**
     * Quanto foi gasto em compras no período (datas Y-m-d).
     */
    public static function totalCompras(string $de, ?string $ate = null): float
    {
        return (float) static::find()->alias('m')
            ->innerJoin(['t' => TipoMovimentacao::tableName()], 't.id = m.id_tipo_movimentacao')
            ->andWhere(['t.gasto' => 1])
            ->andWhere(['>=', 'm.data', $de])
            ->andFilterWhere(['<=', 'm.data', $ate])
            ->sum('m.valor_total');
    }

    /**
     * Para o histórico: traz o ingrediente mesmo que tenha sido escondido.
     */
    public function getIngredienteComExcluido(): ActiveQuery
    {
        return $this->hasOne(Ingrediente::class, ['id' => 'id_ingrediente'])->where([]);
    }
}
