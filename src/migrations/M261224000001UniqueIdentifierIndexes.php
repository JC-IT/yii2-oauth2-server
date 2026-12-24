<?php
declare(strict_types=1);

namespace JCIT\oauth2\migrations;

/**
 * Identifiers must be unique, the League server relies on a unique constraint violation to retry
 * with a new identifier
 */
class M261224000001UniqueIdentifierIndexes extends Migration
{
    private const TABLES = ['client', 'auth_code', 'access_token', 'refresh_token'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->dropIndex("i-{$table}-identifier", "{{%{$table}}}");
            $this->createIndex("i-{$table}-identifier", "{{%{$table}}}", ['identifier'], true);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->dropIndex("i-{$table}-identifier", "{{%{$table}}}");
            $this->createIndex("i-{$table}-identifier", "{{%{$table}}}", ['identifier']);
        }
    }
}
