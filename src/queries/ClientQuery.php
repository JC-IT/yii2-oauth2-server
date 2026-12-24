<?php
declare(strict_types=1);

namespace JCIT\oauth2\queries;

use JCIT\oauth2\traits\QualifyColumnTrait;
use JCIT\oauth2\traits\RevokableQueryTrait;
use JCIT\oauth2\models\activeRecord\Client;
use yii\db\ActiveQuery;

/**
 * @template T of Client = Client
 * @extends ActiveQuery<T>
 */
class ClientQuery extends ActiveQuery
{
    use QualifyColumnTrait;
    use RevokableQueryTrait;
}
