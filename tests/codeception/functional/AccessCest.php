<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

namespace emailLog\functional;

use emailLog\FunctionalTester;
use humhub\modules\emailLog\models\EmailLog;
use Yii;

/**
 * The logs contain personal data: every page is restricted to system administrators
 */
class AccessCest
{
    private int $logId;

    public function _before(FunctionalTester $I): void
    {
        Yii::$app->moduleManager->getModule('email-log')->enable();

        // The shared test database may have the twofa module enabled, which enforces 2FA on administrators by default
        Yii::$app->getModule('twofa')?->settings->set('enforcedGroups', '');

        $log = new EmailLog([
            'email' => 'someone@example.org',
            'recipient_type' => EmailLog::RECIPIENT_TYPE_TO,
            'subject' => 'Welcome to the network',
            'text_body' => 'Hello',
            'status' => EmailLog::STATUS_SUCCESS,
        ]);
        $log->save();
        $this->logId = $log->id;
    }

    public function _after(FunctionalTester $I): void
    {
        // Functional tests run without a transaction
        EmailLog::deleteAll(['id' => $this->logId]);
    }

    public function testAdministratorCanOpenThePages(FunctionalTester $I): void
    {
        $I->amAdmin();

        $I->amOnRoute('/email-log/admin/index');
        $I->seeResponseCodeIs(200);
        // The data table loads its rows from `api/v2/email-log/log` (EmailLogTableTest)
        $I->see('Email logs');

        $I->amOnRoute('/email-log/admin/view', ['id' => $this->logId]);
        $I->seeResponseCodeIs(200);
        // The dialog shows the content under the subject; the address is in the table's row
        $I->see('Welcome to the network');

        $I->amOnRoute('/email-log/config');
        $I->seeResponseCodeIs(200);
        $I->see('Delete logs older than (days)');
    }

    public function testUserCannotOpenThePages(FunctionalTester $I): void
    {
        $I->amUser1();

        foreach (['/email-log/admin/index' => [], '/email-log/admin/view' => ['id' => $this->logId], '/email-log/config' => []] as $route => $params) {
            $I->amOnRoute($route, $params);
            $I->seeResponseCodeIs(403);
            $I->dontSee('someone@example.org');
        }
    }

    public function testResendAcceptsPostOnly(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/email-log/admin/resend', ['id' => $this->logId]);
        $I->seeResponseCodeIs(405);
    }
}
