<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

namespace tests\codeception\unit\modules\emailLog;

use humhub\components\mail\Mailer;
use humhub\modules\emailLog\components\EmailLogger;
use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\emailLog\Module;
use humhub\modules\emailLog\notifications\EmailSendingFailed;
use humhub\modules\notification\components\NotificationManager;
use humhub\modules\notification\models\Notification;
use RuntimeException;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use tests\codeception\_support\HumHubDbTestCase;
use yii\mail\BaseMailer;
use yii\mail\MailEvent;

class EmailLoggerTest extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The module logs the emails sent by any test while it is enabled, and fixtures don't reset its table
        EmailLog::deleteAll();

        $module = Module::getInstance();
        $module->contentStorage = Module::CONTENT_STORAGE_FULL;
        $module->settings->set('lastAdminNotificationTime', 0);
        $this->resetConfiguration();
    }

    private function resetConfiguration(): void
    {
        $module = Module::getInstance();
        (fn() => $this->_configuration = null)->call($module);
    }

    private function createMailer(?TransportInterface $transport = null): Mailer
    {
        $mailer = new Mailer(['transport' => ['dsn' => 'null://null']]);
        if ($transport !== null) {
            $mailer->setTransport($transport);
        }
        return $mailer;
    }

    private function send(Mailer $mailer, array $to, array $cc = [], array $bcc = []): bool
    {
        return $mailer->compose()
            ->setFrom('humhub@example.com')
            ->setTo($to)
            ->setCc($cc)
            ->setBcc($bcc)
            ->setSubject('Reset your password')
            ->setTextBody('Open https://example.com/user/password-recovery/reset?token=secret123&guid=abc')
            ->setHtmlBody('<a href="https://example.com/user/password-recovery/reset?token=secret123&amp;guid=abc">Reset</a>')
            ->send();
    }

    public function testRedactReplacesTheValuesOfTheGivenUrlParameters(): void
    {
        $this->assertSame(
            'https://example.com/?token=[REDACTED]&amp;guid=abc&key=[REDACTED]',
            EmailLogger::redact('https://example.com/?token=secret&amp;guid=abc&key=other', ['token', 'key']),
        );
        $this->assertSame('?TOKEN=[REDACTED]', EmailLogger::redact('?TOKEN=secret', ['token']));
        $this->assertSame('?tokenizer=keep', EmailLogger::redact('?tokenizer=keep', ['token']));
        $this->assertNull(EmailLogger::redact(null, ['token']));
    }

    public function testSuccessfulSendingLogsOneRowPerRecipientWithRedactedContent(): void
    {
        $this->assertTrue($this->send($this->createMailer(), ['to@example.org' => 'To'], ['cc@example.org'], ['bcc@example.org']));

        $logs = EmailLog::find()->indexBy('email')->all();
        $this->assertSame(['to@example.org', 'cc@example.org', 'bcc@example.org'], array_keys($logs));
        $this->assertSame(EmailLog::RECIPIENT_TYPE_TO, $logs['to@example.org']->recipient_type);
        $this->assertSame(EmailLog::RECIPIENT_TYPE_CC, $logs['cc@example.org']->recipient_type);
        $this->assertSame(EmailLog::RECIPIENT_TYPE_BCC, $logs['bcc@example.org']->recipient_type);

        $log = $logs['to@example.org'];
        $this->assertSame(EmailLog::STATUS_SUCCESS, $log->status);
        $this->assertSame('Reset your password', $log->subject);
        $this->assertStringNotContainsString('secret123', $log->text_body);
        $this->assertStringNotContainsString('secret123', $log->html_body);
        $this->assertStringContainsString('token=[REDACTED]&guid=abc', $log->text_body);
        $this->assertTrue($log->isRedacted());
    }

    public function testRegisteredRecipientIsLinkedToTheUser(): void
    {
        $this->send($this->createMailer(), ['User1@Example.com']);

        $this->assertSame(2, EmailLog::findOne(['email' => 'User1@Example.com'])->user_id);
    }

    public function testContentStorageSetting(): void
    {
        Module::getInstance()->contentStorage = Module::CONTENT_STORAGE_TEXT;
        $this->send($this->createMailer(), ['text@example.org']);
        $log = EmailLog::findOne(['email' => 'text@example.org']);
        $this->assertNull($log->html_body);
        $this->assertNotNull($log->text_body);

        Module::getInstance()->contentStorage = Module::CONTENT_STORAGE_NONE;
        $this->send($this->createMailer(), ['none@example.org']);
        $this->assertFalse(EmailLog::findOne(['email' => 'none@example.org'])->hasContent());
    }

    public function testSuppressedRecipientsAreLoggedAsSuppressed(): void
    {
        $this->send($this->createMailer(), ['david.roberts@example.com', 'real@example.org']);

        $this->assertSame(EmailLog::STATUS_SUPPRESSED, EmailLog::findOne(['email' => 'david.roberts@example.com'])->status);
        $this->assertSame(EmailLog::STATUS_SUCCESS, EmailLog::findOne(['email' => 'real@example.org'])->status);
    }

    public function testSendingCancelledByAnotherHandlerIsLoggedAsCancelled(): void
    {
        $mailer = $this->createMailer();
        // Attached before the module's class-level handler runs: instance handlers run first
        $mailer->on(BaseMailer::EVENT_BEFORE_SEND, static function (MailEvent $event) {
            $event->isValid = false;
        });

        $this->assertFalse($this->send($mailer, ['cancelled@example.org']));
        $this->assertSame(EmailLog::STATUS_CANCELLED, EmailLog::findOne(['email' => 'cancelled@example.org'])->status);
    }

    public function testFailedSendingLogsTheTransportErrorAndNotifiesTheAdministratorsOncePerHour(): void
    {
        $transport = new class implements TransportInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new RuntimeException('Connection refused');
            }

            public function __toString(): string
            {
                return 'failing://';
            }
        };
        $mailer = $this->createMailer($transport);

        $this->assertFalse($this->send($mailer, ['failed@example.org']));
        $this->assertFalse($this->send($mailer, ['failed-again@example.org']));

        $log = EmailLog::findOne(['email' => 'failed@example.org']);
        $this->assertSame(EmailLog::STATUS_FAILED, $log->status);
        $this->assertSame('RuntimeException: Connection refused', $log->error);
        $this->assertSame(EmailLog::STATUS_FAILED, EmailLog::findOne(['email' => 'failed-again@example.org'])->status);

        // The notification has no source: tell the notified failure by its text
        $records = Notification::findAll(['class' => EmailSendingFailed::class, 'user_id' => 1]);
        $this->assertCount(1, $records, 'Only the first failure of the hour is notified');
        $web = NotificationManager::load($records[0])->asWeb();
        $this->assertStringContainsString('failed@example.org', $web);
        $this->assertStringNotContainsString('failed-again@example.org', $web);
    }
}
