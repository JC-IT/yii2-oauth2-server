<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use JCIT\oauth2\Module;
use yii\base\InvalidConfigException;
use yii\helpers\FileHelper;
use yii\i18n\PhpMessageSource;
use yii\log\Logger;

class TranslationTest extends TestCase
{
    protected function mockApplication(): void
    {
        \Yii::setLogger(new Logger());
        parent::mockApplication();
        \Yii::$app->language = 'nl-NL';
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        \Yii::setLogger(null);
    }

    public function testInitDoesNotLoadTranslations(): void
    {
        \Yii::$app->i18n->translations['JCIT.oauth2'] = $source = new class extends PhpMessageSource {
            public int $loads = 0;

            protected function loadMessages($category, $language)
            {
                $this->loads++;
                return [];
            }
        };

        new Module('other', \Yii::$app, ['identityClass' => $this->module()->identityClass, ...$this->keys()]);
        $this->assertSame(0, $source->loads);

        Module::grantOptions();
        $this->assertSame(1, $source->loads);
    }

    public function testUnknownGrantIsRejected(): void
    {
        $this->expectException(InvalidConfigException::class);
        new Module('other', \Yii::$app, ['enabledGrants' => ['unknown'], ...$this->keys()]);
    }

    public function testGrantOptionsCoverAllGrants(): void
    {
        $this->assertSame(Module::GRANTS, array_keys(Module::grantOptions()));
    }

    public function testDutchIsTranslatedWithoutErrors(): void
    {
        $this->assertSame('Autorisatiecode', Module::grantOptions()[Module::GRANT_AUTHORIZATION_CODE]);

        $errors = array_filter(
            \Yii::getLogger()->messages,
            static fn (array $message) => $message[1] === Logger::LEVEL_ERROR
        );
        $this->assertSame([], $errors);
    }

    public function testDutchTranslationsMatchSourceMessages(): void
    {
        $src = dirname(__DIR__) . '/src';
        $used = [];
        foreach (FileHelper::findFiles($src, ['only' => ['*.php']]) as $file) {
            preg_match_all("/::t\(\s*'JCIT\.oauth2',\s*'((?:[^'\\\\]|\\\\.)*)'/", file_get_contents($file), $matches);
            array_push($used, ...array_map(stripslashes(...), $matches[1]));
        }

        $messages = require $src . '/i18n/nl/JCIT.oauth2.php';
        $this->assertEqualsCanonicalizing(array_values(array_unique($used)), array_keys($messages));

        foreach ($messages as $source => $translation) {
            preg_match_all('/{\w+}/', $source, $expected);
            preg_match_all('/{\w+}/', $translation, $actual);
            $this->assertEqualsCanonicalizing($expected[0], $actual[0], $source);
        }
    }

    private function keys(): array
    {
        $module = $this->module();

        return [
            'privateKey' => $module->privateKey,
            'publicKey' => $module->publicKey,
            'encryptionKey' => $module->encryptionKey,
        ];
    }
}
