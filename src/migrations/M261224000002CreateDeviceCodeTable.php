<?php
declare(strict_types=1);

namespace JCIT\oauth2\migrations;

class M261224000002CreateDeviceCodeTable extends Migration
{
    public function up(): void
    {
        $this->createTable(
            '{{%device_code}}',
            [
                'id' => $this->primaryKey(),
                'identifier' => $this->string(100)->notNull(),
                'userCode' => $this->string(20)->notNull(),
                'userId' => $this->userIdColumn()->null(),
                'userApproved' => $this->boolean()->notNull()->defaultValue(false),
                'clientId' => $this->integer()->notNull(),
                'scopes' => $this->json()->null(),
                'interval' => $this->integer()->notNull(),
                'lastPolledAt' => $this->timestamp()->null(),
                'createdAt' => $this->timestamp()->null(),
                'updatedAt' => $this->timestamp()->null(),
                'expiresAt' => $this->timestamp()->null(),
                'revokedAt' => $this->timestamp()->null(),
            ]
        );

        $this->createIndex('i-device_code-identifier', '{{%device_code}}', ['identifier'], true);
        $this->createIndex('i-device_code-userCode', '{{%device_code}}', ['userCode'], true);
        $this->createIndex('i-device_code-userId', '{{%device_code}}', ['userId']);
        $this->addForeignKey('fk-device_code-clientId-client-id', '{{%device_code}}', ['clientId'], '{{%client}}', ['id'], 'CASCADE', 'CASCADE');
    }

    public function down(): void
    {
        $this->dropTable('{{%device_code}}');
    }
}
