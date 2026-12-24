<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use JCIT\oauth2\events\ServerEvent;
use JCIT\oauth2\Module;
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;
use yii\base\Event;

class ServerTest extends TestCase
{
    protected function moduleConfig(): array
    {
        return [
            'tokenResponseParams' => static fn (AccessTokenEntityInterface $accessToken) => [
                'user_id' => $accessToken->getUserIdentifier(),
            ],
        ];
    }

    protected function tearDown(): void
    {
        Event::offAll();
        parent::tearDown();
    }

    public function testServerEventsAreForwarded(): void
    {
        $this->createClient();
        $this->createUser();

        $events = [];
        foreach (ServerEvent::EVENTS as $name) {
            Event::on(Module::class, $name, function (ServerEvent $event) use (&$events) {
                $events[] = $event;
            });
        }

        $this->passwordGrant();
        $this->assertSame([ServerEvent::ACCESS_TOKEN_ISSUED, ServerEvent::REFRESH_TOKEN_ISSUED], array_map(fn ($e) => $e->name, $events));
        $this->assertNotNull($events[0]->getAccessToken());
        $this->assertNotNull($events[1]->getRefreshToken());

        $events = [];
        $this->assertOAuthError('invalid_client', fn () => $this->passwordGrant(extra: ['client_secret' => 'wrong']));
        $this->assertSame([ServerEvent::CLIENT_AUTHENTICATION_FAILED], array_map(fn ($e) => $e->name, $events));

        $events = [];
        $this->assertOAuthError('invalid_grant', fn () => $this->passwordGrant('unknown'));
        $this->assertSame([ServerEvent::USER_AUTHENTICATION_FAILED], array_map(fn ($e) => $e->name, $events));
    }

    public function testTokenResponseParams(): void
    {
        $this->createClient();
        $user = $this->createUser();

        $response = $this->passwordGrant();

        $this->assertSame((string) $user->id, $response['user_id']);
    }
}
