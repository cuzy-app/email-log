<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog;

use humhub\modules\emailLog\models\Configuration;
use humhub\modules\emailLog\notifications\EmailSendingFailed;
use Yii;
use yii\helpers\Url;
use yii\web\NotFoundHttpException;

/**
 *
 * @property-read string $configUrl
 * @property-read Configuration $configuration
 * @property-read string[] $notifications
 */
class Module extends \humhub\components\Module
{
    public const CONTENT_STORAGE_FULL = 'full';
    public const CONTENT_STORAGE_TEXT = 'text';
    public const CONTENT_STORAGE_NONE = 'none';

    /**
     * @var string defines the icon
     */
    public $icon = 'envelope';

    /**
     * @var string Email content stored in the logs: self::CONTENT_STORAGE_FULL (HTML and plain text),
     * self::CONTENT_STORAGE_TEXT (plain text only) or self::CONTENT_STORAGE_NONE (no content, the default).
     * Change it in the file configuration (protected/config/common.php) only for developing or testing,
     * never in production: emails contain personal data, and storing them is not GDPR compliant.
     */
    public string $contentStorage = self::CONTENT_STORAGE_NONE;

    /**
     * @var bool Whether the values of the URL parameters of $redactedUrlParameters are replaced with
     * EmailLog::REDACTED in the stored content, so that the secret tokens of emails such as password recovery,
     * registration invitation or email change cannot be used to take over an account.
     * Only used when $contentStorage stores content.
     */
    public bool $redactTokens = true;

    /**
     * @var string[] Names of the URL query parameters whose values are redacted when $redactTokens is true
     */
    public array $redactedUrlParameters = ['token', 'key', 'secret', 'password', 'hash', 'code', 'signature', 'sig', 'auth', 'access_token'];

    private ?Configuration $_configuration = null;

    /**
     * @throws NotFoundHttpException
     */
    public static function getInstance(): static
    {
        /** @var ?static $module */
        $module = Yii::$app->getModule('email-log');
        if (!$module?->isEnabled) {
            throw new NotFoundHttpException('Email Log module not enabled');
        }
        return $module;
    }

    public function getConfiguration(): Configuration
    {
        if ($this->_configuration === null) {
            $this->_configuration = new Configuration(['settingsManager' => $this->settings]);
            $this->_configuration->loadBySettings();
        }
        return $this->_configuration;
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl()
    {
        return Url::to(['/email-log/config']);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return Yii::t('EmailLogModule.base', 'Email Log');
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        return Yii::t('EmailLogModule.base', 'Logs all emails sent by HumHub (recipient, subject, content, status and error), with a searchable administration list, failure alerts and auto-purge.');
    }

    /**
     * @inheritdoc
     */
    public function getNotifications()
    {
        if (Yii::$app->user->isAdmin()) {
            return [
                EmailSendingFailed::class,
            ];
        }
        return [];
    }
}
