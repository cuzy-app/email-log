<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\notifications;

use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\notification\components\MessageParam;
use humhub\modules\notification\components\NotificationCategory;
use humhub\modules\notification\components\NotificationPriority;
use Yii;
use yii\helpers\Url;

/**
 * Sent to system administrators when an email cannot be sent. Payload: `email`, `subject`.
 *
 * Without source: the daily purge deletes the logs, and the notification links to the list of failed emails anyway.
 */
class EmailSendingFailed extends BaseNotification
{
    /**
     * The id of 1.19, so that the users' settings are kept
     */
    public static function category(): NotificationCategory
    {
        return new NotificationCategory(
            'email-log',
            Yii::t('EmailLogModule.notification', 'Email sending errors'),
            Yii::t('EmailLogModule.notification', 'Receive notifications when an email cannot be sent.'),
            priority: NotificationPriority::High,
            icon: 'ti-mail-off',
            permissions: [ManageSettings::class],
        );
    }

    /**
     * Tells the recipients that the email of the log could not be sent
     */
    public static function notify(mixed $recipients, EmailLog $log): void
    {
        static::send($recipients, payload: [
            'email' => (string)$log->email,
            'subject' => (string)$log->subject,
        ]);
    }

    public function getUrl(bool $scheme = false): ?string
    {
        return Url::to(['/email-log/admin/index', 'status' => EmailLog::STATUS_FAILED], $scheme);
    }

    protected function getMessage(array $params): string
    {
        return Yii::t('EmailLogModule.notification', 'The email "{subject}" could not be sent to {email}.', $params);
    }

    protected function getMessageParams(): array
    {
        return [
            'subject' => MessageParam::emphasis((string)($this->payload['subject'] ?? '')),
            'email' => MessageParam::emphasis((string)($this->payload['email'] ?? '')),
        ];
    }

    protected function getRedactedMessage(array $params): ?string
    {
        return Yii::t('EmailLogModule.notification', 'An email could not be sent.');
    }
}
