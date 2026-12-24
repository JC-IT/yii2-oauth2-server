<?php
declare(strict_types=1);

namespace JCIT\oauth2\commands\tokens;

use DateInterval;
use DateTimeImmutable;
use JCIT\oauth2\helpers\DateTime;
use JCIT\oauth2\repositories\AccessTokenRepository;
use JCIT\oauth2\repositories\AuthCodeRepository;
use JCIT\oauth2\repositories\DeviceCodeRepository;
use JCIT\oauth2\repositories\RefreshTokenRepository;
use yii\base\Action;
use yii\console\ExitCode;

/**
 * Deletes auth codes, device codes and tokens that expired or were revoked longer than the retention period ago.
 * Access tokens are only deleted when no usable refresh token references them anymore.
 */
class Purge extends Action
{
    public function __construct(
        $id,
        $controller,
        protected AccessTokenRepository $accessTokenRepository,
        protected AuthCodeRepository $authCodeRepository,
        protected DeviceCodeRepository $deviceCodeRepository,
        protected RefreshTokenRepository $refreshTokenRepository,
        $config = []
    ) {
        parent::__construct($id, $controller, $config);
    }

    /**
     * @param string $retention Interval (ISO 8601) expired/revoked records are kept, i.e. P7D
     */
    public function run(string $retention = 'P7D'): int
    {
        $before = DateTime::format((new DateTimeImmutable())->sub(new DateInterval($retention)));
        $purgeable = static fn (string $alias) => [
            'OR',
            ['<', $alias . '.expiresAt', $before],
            ['<', $alias . '.revokedAt', $before],
        ];

        $authCodeClass = $this->authCodeRepository->authCodeClass;
        $authCodes = $authCodeClass::deleteAll($purgeable($authCodeClass::tableName()));

        $deviceCodeClass = $this->deviceCodeRepository->deviceCodeClass;
        $deviceCodes = $deviceCodeClass::deleteAll($purgeable($deviceCodeClass::tableName()));

        $refreshTokenClass = $this->refreshTokenRepository->refreshTokenClass;
        $refreshTokens = $refreshTokenClass::deleteAll($purgeable($refreshTokenClass::tableName()));

        $accessTokenClass = $this->accessTokenRepository->accessTokenClass;
        $accessTokenTable = $accessTokenClass::tableName();
        $accessTokenIds = $accessTokenClass::find()
            ->select($accessTokenTable . '.id')
            ->andWhere($purgeable($accessTokenTable))
            ->andWhere([
                'not exists',
                $refreshTokenClass::find()
                    ->select('id')
                    ->andWhere($refreshTokenClass::tableName() . '.accessTokenId = ' . $accessTokenTable . '.id')
            ])
            ->column();
        $accessTokens = 0;
        foreach (array_chunk($accessTokenIds, 1000) as $ids) {
            $accessTokens += $accessTokenClass::deleteAll(['id' => $ids]);
        }

        $this->controller->stdout(sprintf(
            'Purged %d auth code(s), %d device code(s), %d access token(s) and %d refresh token(s).' . PHP_EOL,
            $authCodes,
            $deviceCodes,
            $accessTokens,
            $refreshTokens
        ));

        return ExitCode::OK;
    }
}
