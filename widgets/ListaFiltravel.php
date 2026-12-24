<?php

namespace app\widgets;

use Closure;
use yii\base\Widget;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * Filtro rápido + grade que vira cartões no celular.
 */
class ListaFiltravel extends Widget
{
    /** Usado nos ids "filtro-..." e "tabela-...". */
    public string $nome;
    public $dataProvider;
    public array $columns;
    public string $placeholder = '';
    /** Ação aberta ao tocar no cartão, ou Closure de rowOptions. */
    public string|Closure $linha = 'update';

    /**
     * Coluna "nome" com link para a ação informada.
     */
    public static function colunaNome(string $acao = 'update'): array
    {
        return [
            'attribute' => 'nome',
            'format' => 'raw',
            'value' => static fn($model) => Html::a(Html::encode($model->nome), [$acao, 'id' => $model->id]),
        ];
    }

    public function run()
    {
        $filtro = 'filtro-' . $this->nome;
        $tabela = 'tabela-' . $this->nome;

        echo '<div class="card border-0 shadow-sm mb-3"><div class="card-body">'
            . Html::label('Filtro rápido', $filtro, ['class' => 'form-label fw-semibold mb-1'])
            . Html::textInput(null, null, [
                'id' => $filtro,
                'class' => 'form-control',
                'placeholder' => $this->placeholder,
                'data-filtra' => "#$tabela",
            ])
            . '</div></div>';

        echo '<div class="table-responsive">';
        $acao = $this->linha;
        echo GridView::widget([
            'dataProvider' => $this->dataProvider,
            'tableOptions' => ['class' => 'table table-striped table-bordered tabela-cartoes', 'id' => $tabela],
            'rowOptions' => $acao instanceof Closure
                ? $acao
                : static fn($model) => ['data-editar' => Url::to([$acao, 'id' => $model->id])],
            'columns' => $this->columns,
        ]);
        echo '</div>';
    }
}
