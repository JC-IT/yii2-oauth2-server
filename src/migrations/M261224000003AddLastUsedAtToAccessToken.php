<?php
declare(strict_types=1);

namespace JCIT\oauth2\migrations;

class M261224000003AddLastUsedAtToAccessToken extends Migration
{
    public function up(): void
    {
        $this->addColumn('{{%access_token}}', 'lastUsedAt', $this->timestamp()->null()->after('revokedAt'));
    }

    public function down(): void
    {
        $this->dropColumn('{{%access_token}}', 'lastUsedAt');
    }
}
