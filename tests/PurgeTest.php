<?php
declare(strict_types=1);

namespace JCIT\oauth2\tests;

use JCIT\oauth2\commands\tokens\Purge;
use JCIT\oauth2\commands\TokensController;
use JCIT\oauth2\models\activeRecord\AccessToken;
use JCIT\oauth2\models\activeRecord\RefreshToken;

class PurgeTest extends TestCase
{
    public function testPurgeKeepsAccessTokensWithUsableRefreshTokens(): void
    {
        $this->createClient();
        $this->createUser();

        $this->passwordGrant(); // access token expired, refresh token still valid -> keep both
        $this->passwordGrant(); // both expired -> purge both
        $this->passwordGrant(); // valid -> keep

        [$kept, $purged] = AccessToken::find()->orderBy('id')->limit(2)->all();
        $kept->updateAttributes(['expiresAt' => '2020-01-01 00:00:00']);
        $purged->updateAttributes(['expiresAt' => '2020-01-01 00:00:00']);
        $purged->refreshTokens[0]->updateAttributes(['expiresAt' => '2020-01-01 00:00:00']);

        $controller = new TokensController('tokens', $this->module());
        $action = \Yii::createObject(Purge::class, ['purge', $controller]);
        ob_start();
        $action->run();
        ob_end_clean();

        $this->assertEqualsCanonicalizing(
            [$kept->id, AccessToken::find()->max('id')],
            AccessToken::find()->select('id')->column()
        );
        $this->assertSame(2, (int) RefreshToken::find()->count());
    }
}
