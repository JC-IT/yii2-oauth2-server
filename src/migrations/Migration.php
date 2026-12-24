<?php
declare(strict_types=1);

namespace JCIT\oauth2\migrations;

use JCIT\oauth2\Module;
use yii\base\InvalidConfigException;
use yii\db\ColumnSchemaBuilder;

class Migration extends \yii\db\Migration
{
    public function init()
    {
        $module = Module::getInstance();

        if (!is_null($module)) {
            $this->db = $module->db;
        }

        parent::init();
    }

    /**
     * Column for user identifiers, the type is configured via Module::$userIdColumnType
     */
    protected function userIdColumn(): ColumnSchemaBuilder
    {
        $type = Module::getInstance()?->userIdColumnType ?? 'integer';

        if (!preg_match('/^(\w+)(?:\((\d+)\))?$/', $type, $matches)) {
            throw new InvalidConfigException('Invalid userIdColumnType: ' . $type);
        }

        return $this->getDb()->getSchema()->createColumnSchemaBuilder(
            $matches[1],
            isset($matches[2]) ? (int) $matches[2] : null
        );
    }
}
