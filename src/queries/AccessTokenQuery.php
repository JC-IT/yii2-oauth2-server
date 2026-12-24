<?php
declare(strict_types=1);

namespace JCIT\oauth2\queries;

use JCIT\oauth2\traits\ExpirableQueryTrait;
use JCIT\oauth2\traits\QualifyColumnTrait;
use JCIT\oauth2\traits\RevokableQueryTrait;
use JCIT\oauth2\models\activeRecord\AccessToken;
use yii\db\ActiveQuery;

/**
 * @template T of AccessToken = AccessToken
 * @extends ActiveQuery<T>
 */
class AccessTokenQuery extends ActiveQuery
{
    use ExpirableQueryTrait;
    use QualifyColumnTrait;
    use RevokableQueryTrait;
}
