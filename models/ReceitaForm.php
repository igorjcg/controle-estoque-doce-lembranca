<?php

namespace app\models;

use app\common\util\Util;
use yii\base\Model;

/**
 * Cadastro da receita: nome, ingredientes, quantas saem e modo de preparo.
 */
class ReceitaForm extends Model
{
    /** Medidas de cozinha e quantas colheres cada uma tem. */
    public const COLHERES = ['colher' => 1, 'xicara' => 16];
    private const NOMES_MEDIDA = ['colher' => ['colher', 'colheres'], 'xicara' => ['xícara', 'xícaras']];
    public const GRAMAS_COLHER = 15;
    /** Opção da lista que abre o campo do nome. */
    public const NOVO = '__novo__';

    public Receita $receita;
    /** @var array<int, array<string, mixed>> linhas como digitadas: nome, quantidade, medida, gramas_colher, unidade_nova, anotacao */
    public array $itens = [];

    public static function de(Receita $receita): self
    {
        $form = new self(['receita' => $receita]);

        foreach ($receita->isNewRecord ? [] : $receita->receitaIngredientes as $linha) {
            $form->itens[] = [
                'nome' => $linha->ingrediente->nome ?? '',
                'quantidade' => $linha->quantidade === null ? '' : Util::formatDecimalTrimmed((float) $linha->quantidade, 3, ',', ''),
                'medida' => $linha->quantidade === null ? 'gosto' : '',
                'anotacao' => (string) $linha->anotacao,
            ];
        }

        return $form;
    }

    public function carregar(array $post): bool
    {
        if (!isset($post['Receita'])) {
            return false;
        }

        $dados = $post['Receita'];
        $this->receita->nome = trim($dados['nome'] ?? '');
        $this->receita->descricao = trim($dados['descricao'] ?? $this->receita->descricao ?? '') ?: null;
        $rendimento = trim($dados['rendimento'] ?? '');
        $this->receita->rendimento = $rendimento === '' ? null : Util::lerNumero($rendimento, true);
        if (array_key_exists('preco', $dados)) {
            $preco = trim($dados['preco']);
            $this->receita->preco = $preco === '' ? null : Util::lerNumero($preco, true);
        }

        $this->itens = array_values(array_filter(
            array_map(static function ($i) {
                if (($i['nome'] ?? '') === self::NOVO) {
                    $i['nome'] = $i['nome_novo'] ?? '';
                }

                return $i;
            }, $post['Item'] ?? []),
            static fn($i) => trim($i['nome'] ?? '') !== '' || trim($i['quantidade'] ?? '') !== ''
        ));

        return true;
    }

    public function salvar(): bool
    {
        $itens = $this->lerItens();
        if (!$this->receita->validate() || $this->hasErrors()) {
            return false;
        }

        Receita::getDb()->transaction(function () use ($itens) {
            if (!$this->receita->save(false)) {
                throw new \RuntimeException('Não deu para salvar a receita. Tente de novo.');
            }

            ReceitaIngrediente::deleteAll(['id_receita' => $this->receita->id]);
            foreach ($itens as $item) {
                $ingrediente = $this->gravarIngrediente($item);
                $linha = new ReceitaIngrediente([
                    'id_receita' => $this->receita->id,
                    'id_ingrediente' => $ingrediente->id,
                    'id_unidade_medida' => $ingrediente->id_unidade_medida,
                    'quantidade' => $item['quantidade'],
                    'anotacao' => $item['anotacao'],
                ]);
                if (!$linha->save()) {
                    throw new \RuntimeException('Não deu para guardar os ingredientes. Confira as quantidades e toque em Salvar de novo.');
                }
            }
        });
        unset($this->receita->receitaIngredientes);

        return true;
    }

    /**
     * Confere as linhas e converte as quantidades para a unidade do ingrediente.
     */
    private function lerItens(): array
    {
        $saida = [];

        foreach ($this->itens as $linha) {
            $nome = trim($linha['nome'] ?? '');
            $texto = trim($linha['quantidade'] ?? '');
            $medida = $linha['medida'] ?? '';

            if ($nome === '') {
                $this->addError('itens', "Falta dizer qual é o ingrediente da quantidade \"$texto\".");
                continue;
            }

            $ingrediente = Ingrediente::find()->with('unidadeMedida')->andWhere(['nome' => $nome])->one();
            $sigla = $ingrediente->unidadeMedida->sigla ?? ($linha['unidade_nova'] ?? 'g');
            $item = [
                'nome' => $nome,
                'ingrediente' => $ingrediente,
                'sigla' => $sigla,
                'quantidade' => null,
                'gramas_colher' => null,
                'anotacao' => mb_substr(trim($linha['anotacao'] ?? ''), 0, 120) ?: null,
            ];

            if ($medida !== 'gosto') {
                $valor = self::lerQuantidade($texto);
                if ($valor <= 0) {
                    $this->addError('itens', "Informe a quantidade de $nome, ou escolha \"a gosto\" na medida.");
                    continue;
                }

                if (isset(self::COLHERES[$medida]) && $sigla !== 'un') {
                    $gramas = (float) Util::lerNumero($linha['gramas_colher'] ?? '')
                        ?: (float) ($ingrediente->gramas_colher ?? self::GRAMAS_COLHER);
                    $item['gramas_colher'] = $gramas;
                    $item['anotacao'] ??= "$texto " . self::NOMES_MEDIDA[$medida][$valor > 1 ? 1 : 0];
                    $valor *= $gramas * self::COLHERES[$medida];
                }
                $item['quantidade'] = round($valor, 3);
            }

            $saida[] = $item;
        }

        if ($saida === [] && !$this->hasErrors('itens')) {
            $this->addError('itens', 'Adicione pelo menos um ingrediente.');
        }

        return $saida;
    }

    /**
     * Cria o ingrediente que ainda não existe e guarda o peso da colher informado.
     */
    private function gravarIngrediente(array $item): Ingrediente
    {
        // Procura de novo: o mesmo ingrediente novo pode aparecer em duas linhas.
        $ingrediente = $item['ingrediente'] ?? Ingrediente::find()->andWhere(['nome' => $item['nome']])->one();

        if ($ingrediente === null) {
            $unidade = UnidadeMedida::find()->andWhere(['sigla' => $item['sigla']])->one();
            if ($unidade === null) {
                throw new \RuntimeException('A medida "' . $item['sigla'] . '" não está cadastrada. Escolha outra.');
            }
            $ingrediente = new Ingrediente([
                'nome' => $item['nome'],
                'id_unidade_medida' => $unidade->id,
                'estoque_minimo_alerta' => 0,
            ]);
        }

        if ($item['gramas_colher'] !== null) {
            $ingrediente->gramas_colher = $item['gramas_colher'];
        }
        if (($ingrediente->isNewRecord || $ingrediente->getDirtyAttributes(['gramas_colher'])) && !$ingrediente->save()) {
            throw new \RuntimeException('Não deu para guardar o ingrediente ' . $item['nome'] . '. Confira o nome e tente de novo.');
        }

        return $ingrediente;
    }

    /**
     * Aceita "1.000", "1,5", "3/4" e "1 1/2".
     */
    public static function lerQuantidade(string $texto): float
    {
        if (preg_match('#^(?:(\d+)\s+)?(\d+)\s*/\s*([1-9]\d*)$#', trim($texto), $m)) {
            return (float) $m[1] + (float) $m[2] / (float) $m[3];
        }

        return (float) Util::lerNumero($texto, true);
    }
}
