<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use JCIT\oauth2\bridges\Client as ClientEntity;
use JCIT\oauth2\events\ServerEvent;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\Module;
use JCIT\oauth2\repositories\AccessTokenRepository;
use yii\base\Event;

class StringUserIdTest extends TestCase
{
    private const USER_ID = '0193f5a2-7c1e-7b3a-9d4e-2f6a8b1c3d5e';

    protected function moduleConfig(): array
    {
        return ['userIdColumnType' => 'char(36)'];
    }

    protected function tearDown(): void
    {
        Event::offAll();
        parent::tearDown();
    }

    public function testTokensAreStoredAndFoundForStringUserIds(): void
    {
        $this->createClient();
        $this->createUser(self::USER_ID);

        $events = [];
        Event::on(Module::class, ServerEvent::ACCESS_TOKEN_ISSUED, function (ServerEvent $event) use (&$events) {
            $events[] = $event;
        });

        $this->passwordGrant();

        $token = AccessToken::find()->one();
        $this->assertSame(self::USER_ID, $token->userId);
        $this->assertSame(self::USER_ID, $token->user->id);
        $this->assertSame(self::USER_ID, $events[0]->getAccessToken()->getUserIdentifier());

        $client = new ClientEntity(self::CLIENT_IDENTIFIER, 'Test client', [self::REDIRECT_URI]);
        $found = \Yii::createObject(AccessTokenRepository::class)->fetchValidForUser($token->user, $client);
        $this->assertSame($token->id, $found?->id);
    }
}
