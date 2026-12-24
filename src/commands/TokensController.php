<?php
declare(strict_types=1);

namespace JCIT\oauth2\commands;

use JCIT\oauth2\commands\tokens\Purge;
use yii\console\Controller;

class TokensController extends Controller
{
    public $defaultAction = 'purge';

    public function actions(): array
    {
        return [
            'purge' => Purge::class,
        ];
    }
}
