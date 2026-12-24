<?php

namespace app\models\traits;

use yii\behaviors\BlameableBehavior;
use yii\behaviors\TimestampBehavior;

/**
 * Preenche quem e quando.
 */
trait Auditavel
{
    public function behaviors(): array
    {
        return [
            TimestampBehavior::class,
            BlameableBehavior::class,
        ];
    }

    /**
     * Grava sem validar; se não der, lança exceção para a transação desfazer tudo.
     *
     * @param string[]|null $colunas só estas (quem e quando vão junto)
     */
    public function salvarOuFalhar(string $mensagem, ?array $colunas = null): void
    {
        if (!$this->save(false, $colunas === null ? null : array_merge($colunas, ['updated_at', 'updated_by']))) {
            throw new \RuntimeException($mensagem);
        }
    }
}
