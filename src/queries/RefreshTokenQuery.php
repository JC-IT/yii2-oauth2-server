<?php
declare(strict_types=1);

namespace JCIT\oauth2\queries;

use JCIT\oauth2\traits\ExpirableQueryTrait;
use JCIT\oauth2\traits\QualifyColumnTrait;
use JCIT\oauth2\traits\RevokableQueryTrait;
use JCIT\oauth2\models\activeRecord\RefreshToken;
use yii\db\ActiveQuery;

/**
 * @template T of RefreshToken = RefreshToken
 * @extends ActiveQuery<T>
 */
class RefreshTokenQuery extends ActiveQuery
{
    use ExpirableQueryTrait;
    use QualifyColumnTrait;
    use RevokableQueryTrait;
}
