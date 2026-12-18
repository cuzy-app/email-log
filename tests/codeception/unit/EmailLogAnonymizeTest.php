<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

namespace tests\codeception\unit\modules\emailLog;

use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class EmailLogAnonymizeTest extends HumHubDbTestCase
{
    private function insertLog(?int $userId, string $email, ?string $error = null): int
    {
        $log = new EmailLog([
            'user_id' => $userId,
            'email' => $email,
            'recipient_type' => EmailLog::RECIPIENT_TYPE_TO,
            'subject' => 'New comment',
            'html_body' => '<p>Hello</p>',
            'text_body' => 'Hello',
            'status' => $error ? EmailLog::STATUS_FAILED : EmailLog::STATUS_SUCCESS,
            'error' => $error,
        ]);
        $this->assertTrue($log->save());
        return $log->id;
    }

    /**
     * @dataProvider deleteProvider
     */
    public function testLogsOfADeletedUserAreAnonymizedAndKept(bool $hardDelete): void
    {
        $user = User::findOne(['id' => 2]);
        $email = $user->email;
        $byUserId = $this->insertLog($user->id, $email);
        // Sent before the account existed, or after an email change: matched by address
        $byEmail = $this->insertLog(null, $email, 'Expected response code "250" but got "550" with message "550 ' . $email . ' unknown".');
        $other = $this->insertLog(3, 'other@example.org');

        $hardDelete ? $user->delete() : $user->softDelete();

        foreach ([$byUserId, $byEmail] as $id) {
            $log = EmailLog::findOne(['id' => $id]);
            $this->assertNotNull($log, 'The log is kept');
            $this->assertTrue($log->isAnonymized());
            $this->assertNull($log->user_id);
            $this->assertFalse($log->hasContent());
            $this->assertSame('New comment', $log->subject);
        }
        $this->assertSame('Expected response code "250" but got "550" with message "550 [ANONYMIZED] unknown".', EmailLog::findOne(['id' => $byEmail])->error);

        $log = EmailLog::findOne(['id' => $other]);
        $this->assertSame('other@example.org', $log->email);
        $this->assertSame(3, $log->user_id);
        $this->assertTrue($log->hasContent());
    }

    public static function deleteProvider(): array
    {
        return [
            'soft delete' => [false],
            'hard delete' => [true],
        ];
    }
}
