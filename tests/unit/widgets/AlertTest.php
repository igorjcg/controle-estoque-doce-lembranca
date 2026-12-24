<?php

namespace tests\unit\widgets;

use app\widgets\Alert;
use Codeception\Attribute\DataProvider;
use Yii;

class AlertTest extends \Codeception\Test\Unit
{
    public static function tipos(): array
    {
        return [
            ['error', 'alert-danger'],
            ['danger', 'alert-danger'],
            ['success', 'alert-success'],
            ['info', 'alert-info'],
            ['warning', 'alert-warning'],
        ];
    }

    #[DataProvider('tipos')]
    public function testMostraCadaMensagemNaClasseDoTipo(string $tipo, string $classe)
    {
        Yii::$app->session->setFlash($tipo, ['Primeira <b>', 'Segunda']);

        $html = Alert::widget();

        // Mensagens levam nomes digitados: sempre como texto.
        verify($html)->stringContainsString('Primeira &lt;b&gt;');
        verify($html)->stringContainsString('Segunda');
        verify($html)->stringContainsString($classe);
        foreach (array_diff(array_column(self::tipos(), 1), [$classe]) as $outra) {
            verify($html)->stringNotContainsString($outra);
        }
    }

    public function testSoApagaOQueMostrou()
    {
        Yii::$app->session->setFlash('error', 'Erro');
        Yii::$app->session->setFlash('outro', 'Fica');

        Alert::widget();

        // Como em um redirecionamento.
        Yii::$app->session->close();
        Yii::$app->session->open();

        verify(Yii::$app->session->getFlash('error'))->empty();
        verify(Yii::$app->session->getFlash('outro'))->equals('Fica');
    }
}
