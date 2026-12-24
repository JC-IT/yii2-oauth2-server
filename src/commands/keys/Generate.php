<?php
declare(strict_types=1);

namespace JCIT\oauth2\commands\keys;

use Defuse\Crypto\Key;
use JCIT\oauth2\Module;
use yii\base\Action;
use yii\console\ExitCode;

class Generate extends Action
{
    public array $sslConfig = [
        'default_md' => 'sha256',
        'private_key_bits' => 2048,
    ];

    public function run(
        bool $force = false
    ): int {
        $module = Module::getInstance();

        if (!isset($module->keyPath)) {
            $this->controller->stderr('The module keyPath must be configured to generate keys.' . PHP_EOL);
            return ExitCode::CONFIG;
        }

        $files = [
            'private' => $module->keyPath . DIRECTORY_SEPARATOR . 'oauth2-private.key',
            'public' => $module->keyPath . DIRECTORY_SEPARATOR . 'oauth2-public.key',
            'encryption' => $module->keyPath . DIRECTORY_SEPARATOR . 'oauth2-encryption.key',
        ];

        if (!$force && array_filter($files, 'file_exists')) {
            $this->controller->stderr('Encryption keys already exist. Use the --force option to overwrite them.' . PHP_EOL);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        $ssl = openssl_pkey_new($this->sslConfig);
        if ($ssl === false) {
            $this->controller->stderr('Unable to generate a private key: ' . openssl_error_string() . PHP_EOL);
            return ExitCode::SOFTWARE;
        }

        openssl_pkey_export($ssl, $private);

        $contents = [
            'private' => $private,
            'public' => openssl_pkey_get_details($ssl)['key'],
            'encryption' => Key::createNewRandomKey()->saveToAsciiSafeString(),
        ];

        foreach ($files as $type => $file) {
            // Create the file with restricted permissions before writing the secret into it
            touch($file);
            chmod($file, 0600);
            file_put_contents($file, $contents[$type]);
        }

        return ExitCode::OK;
    }
}
