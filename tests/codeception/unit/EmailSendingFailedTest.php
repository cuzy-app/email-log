<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace tests\codeception\unit\modules\emailLog;

use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\emailLog\notifications\EmailSendingFailed;
use humhub\modules\notification\components\NotificationManager;
use humhub\modules\notification\models\Notification;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class EmailSendingFailedTest extends HumHubDbTestCase
{
    public function testTheAdministratorIsToldWhichEmailFailedEvenOnceTheLogIsPurged(): void
    {
        Notification::deleteAll(['class' => EmailSendingFailed::class]);
        $log = new EmailLog([
            'created_at' => date('Y-m-d H:i:s'),
            'email' => 'someone@example.com',
            'recipient_type' => EmailLog::RECIPIENT_TYPE_TO,
            'subject' => 'Welcome <b>aboard</b>',
            'status' => EmailLog::STATUS_FAILED,
        ]);
        $this->assertTrue($log->save(false));

        EmailSendingFailed::notify(User::findOne(1), $log);
        $log->delete();

        $record = Notification::findOne(['class' => EmailSendingFailed::class, 'user_id' => 1]);
        $this->assertNotNull($record);
        $web = NotificationManager::load($record)->asWeb();
        $this->assertStringContainsString('Welcome &lt;b&gt;aboard&lt;/b&gt;', $web);
        $this->assertStringContainsString('someone@example.com', $web);
        $this->assertStringContainsString('email-log', (string)NotificationManager::load($record)->getUrl());
    }

    public function testTheNotificationIsFoundWithoutLoggedInUser(): void
    {
        // A delivery job runs without user: the class must not depend on who is logged in
        Yii::$app->user->logout();

        $this->assertContains(EmailSendingFailed::class, Yii::$app->getModule('email-log')->getNotifications());
    }

    public function testTheCategoryIsOnlyVisibleToWhoManagesTheSettings(): void
    {
        $category = EmailSendingFailed::category();

        $this->assertTrue($category->isVisible(User::findOne(['username' => 'Admin'])));
        $this->assertFalse($category->isVisible(User::findOne(['username' => 'User1'])));
    }
}
