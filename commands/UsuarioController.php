<?php

namespace app\commands;

use app\models\User;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/** Manutenção de usuários. */
class UsuarioController extends Controller
{
    /**
     * Troca a senha de um usuário: php yii usuario/trocar-senha <usuario>
     */
    public function actionTrocarSenha(string $usuario): int
    {
        $model = User::findByUsername($usuario);
        if ($model === null) {
            $this->stderr("Usuário não encontrado.\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        // Neste cenário a senha e a repetição são obrigatórias.
        $model->scenario = 'create';
        $model->password = $this->lerSenha('Nova senha');
        $model->confirmar_password = $this->lerSenha('Repita a senha');
        if (!$model->validate(['password', 'confirmar_password'])) {
            $this->stderr(implode("\n", $model->getFirstErrors()) . "\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        // Sem usuário logado no console: quem e quando ficam como estão.
        $model->detachBehaviors();
        $model->save(false);
        $this->stdout("Senha trocada.\n", Console::FG_GREEN);

        return ExitCode::OK;
    }

    /** No Linux o que se digita não aparece; no Windows, aparece. */
    private function lerSenha(string $pergunta): string
    {
        $esconder = DIRECTORY_SEPARATOR === '/';
        $this->stdout("$pergunta: ");
        if ($esconder) {
            shell_exec('stty -echo');
        }
        $senha = rtrim((string) fgets(STDIN), "\r\n");
        if ($esconder) {
            shell_exec('stty echo');
            $this->stdout("\n");
        }

        return $senha;
    }
}
