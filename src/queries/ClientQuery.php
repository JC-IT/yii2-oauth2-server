<?php
declare(strict_types=1);

namespace JCIT\oauth2\queries;

use JCIT\oauth2\traits\QualifyColumnTrait;
use JCIT\oauth2\traits\RevokableQueryTrait;
use yii\db\ActiveQuery;

class ClientQuery extends ActiveQuery
{
    use QualifyColumnTrait;
    use RevokableQueryTrait;
}
