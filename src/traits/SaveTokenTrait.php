<?php
declare(strict_types=1);

namespace JCIT\oauth2\traits;

use JCIT\oauth2\exceptions\FailedSaveException;
use League\OAuth2\Server\Exception\UniqueTokenIdentifierConstraintViolationException;
use yii\db\ActiveRecord;
use yii\db\IntegrityException;

trait SaveTokenTrait
{
    /**
     * Saves the token, when the identifier is already taken the League exception is thrown so the
     * authorization server generates a new identifier and retries
     */
    protected function saveToken(ActiveRecord $model): void
    {
        try {
            $saved = $model->save();
        } catch (IntegrityException) {
            throw UniqueTokenIdentifierConstraintViolationException::create();
        }

        if (!$saved) {
            if ($model->hasErrors('identifier')) {
                throw UniqueTokenIdentifierConstraintViolationException::create();
            }

            throw new FailedSaveException($model->errors);
        }
    }
}
