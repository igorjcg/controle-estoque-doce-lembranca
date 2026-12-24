<?php

namespace app\models;

use app\models\traits\Auditavel;
use app\models\traits\ExclusaoLogica;
use yii\base\Model;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * Quem compra e encomenda. O nome é único, para "Para quem?" não ter dúvida.
 */
class Cliente extends ActiveRecord
{
    use Auditavel, ExclusaoLogica;

    public static function tableName(): string
    {
        return '{{%cliente}}';
    }

    public function rules(): array
    {
        return [
            [['nome', 'endereco', 'observacao'], 'trim'],
            [['nome'], 'required', 'message' => 'Diga o nome.'],
            [['nome'], 'string', 'max' => 120],
            [['nome'], 'validarNome'],
            [['telefone'], 'validarTelefone', 'skipOnEmpty' => false],
            [['endereco', 'observacao'], 'string', 'max' => 255],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'nome' => 'Nome',
            'telefone' => 'Telefone (opcional)',
            'endereco' => 'Endereço (opcional)',
            'observacao' => 'Anotações (opcional)',
        ];
    }

    /** Aceita a máscara, mas guarda só o número: DDD e 8 ou 9 dígitos. */
    public function validarTelefone(): void
    {
        $texto = trim((string) $this->telefone);
        $numero = preg_replace('/\D+/', '', $texto);
        if ($texto === '') {
            $this->telefone = null;
        } elseif (preg_match('/[^\d\s()\-.]/', $texto) || !preg_match('/^[1-9]\d{9,10}$/', $numero)) {
            $this->addError('telefone', 'Escreva o telefone com DDD, só números, como (11) 98888-7777.');
        } else {
            $this->telefone = (int) $numero;
        }
    }

    public function validarNome(): void
    {
        $outro = self::achar($this->nome);
        if ($outro === null || (int) $outro->id === (int) $this->id) {
            return;
        }
        $this->addError('nome', $outro->flag_del
            ? "Já existiu um cadastro com o nome {$outro->nome}. Para usar o mesmo, escreva o nome em Vendi ou na encomenda. Se for outra pessoa, escreva algo que diferencie."
            : "Já existe {$outro->nome}. Escreva algo que diferencie, como \"{$outro->nome} do 302\".");
    }

    /** Inclui os excluídos; maiúsculas e acentos não diferenciam. */
    public static function achar(string $nome): ?self
    {
        return self::findComExcluidos()->andWhere(['nome' => trim($nome)])->one();
    }

    /**
     * Cliente do nome digitado em uma venda ou encomenda: usa o que existe ou cria.
     * Excluído só volta se a pessoa confirmar ($form->mesma_pessoa); senão o erro vai para o formulário.
     * Quem já está no lançamento que se corrige ($atual) fica como está, sem pergunta.
     * Chamar dentro da transação que grava o lançamento, depois das outras conferências.
     */
    public static function doFormulario(Model $form, ?int $atual = null): ?self
    {
        $cliente = self::achar($form->cliente);
        if ($cliente === null) {
            $cliente = new self(['nome' => trim($form->cliente)]);
            if (!$cliente->save()) {
                $form->addError('cliente', implode(' ', $cliente->getFirstErrors()));
                return null;
            }
        } elseif ($cliente->flag_del && (int) $cliente->id !== $atual) {
            if (!$form->mesma_pessoa) {
                $form->excluido = true;
                $form->addError('cliente', "Já existiu {$cliente->nome}. É a mesma? Se for, marque abaixo. Se não, escreva algo que diferencie, como \"{$cliente->nome} do 302\".");
                return null;
            }
            $cliente->flag_del = 0;
            $cliente->salvarOuFalhar('Não deu para guardar o cliente. Tente de novo.');
        }

        return $cliente;
    }

    public function getVendas(): ActiveQuery
    {
        return $this->hasMany(Venda::class, ['id_cliente' => 'id']);
    }

    public function getEncomendas(): ActiveQuery
    {
        return $this->hasMany(Encomenda::class, ['id_cliente' => 'id']);
    }

    /** O que falta receber, já sem os sinais. */
    public function getDivida(): float
    {
        $total = 0.0;
        foreach ($this->getVendas()->with('encomenda')->andWhere(['recebido' => 0])->all() as $venda) {
            $total += $venda->getValorSemSinal();
        }

        return round($total, 2);
    }

    public function getComMesmoTelefone(): ?self
    {
        if (!$this->telefone) {
            return null;
        }

        return self::find()->andWhere(['telefone' => $this->telefone])->andWhere(['<>', 'id', (int) $this->id])->one();
    }

    public function motivoParaNaoExcluir(): ?string
    {
        if ($this->getDivida() > 0) {
            return "{$this->nome} ainda deve. Marque como recebido antes de excluir.";
        }
        if ($this->getEncomendas()->andWhere(['entregue' => 0])->exists()) {
            return "{$this->nome} tem encomenda para entregar. Entregue ou exclua a encomenda antes.";
        }

        return null;
    }
}
