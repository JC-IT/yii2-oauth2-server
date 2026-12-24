<?php
declare(strict_types=1);

defined('YII_DEBUG') || define('YII_DEBUG', true);
defined('YII_ENV') || define('YII_ENV', 'test');
defined('YII_ENABLE_ERROR_HANDLER') || define('YII_ENABLE_ERROR_HANDLER', false);

// Standalone checkout or installed as a dependency
$autoload = file_exists(__DIR__ . '/../vendor/autoload.php')
    ? __DIR__ . '/../vendor/autoload.php'
    : __DIR__ . '/../../../autoload.php';

$loader = require $autoload;
$loader->addPsr4('JCIT\\oauth2\\tests\\', __DIR__);
require dirname($autoload) . '/yiisoft/yii2/Yii.php';

Yii::setAlias('@vendor', dirname($autoload));
