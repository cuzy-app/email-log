<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace tests\codeception\unit\modules\emailLog;

use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\emailLog\components\table\EmailLogList;
use humhub\modules\emailLog\components\table\EmailLogTable;
use humhub\modules\emailLog\controllers\api\LogController;
use humhub\modules\emailLog\widgets\EmailLogTable as EmailLogTableWidget;
use humhub\components\listing\ListContext;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

/**
 * The email log table (`GET api/v2/email-log/log`): search, filters, rows
 */
class EmailLogTableTest extends HumHubDbTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The module logs the emails sent by any test while it is enabled, and fixtures don't reset its table
        EmailLog::deleteAll();
        Yii::$app->db->createCommand()->batchInsert(
            'email_log',
            ['created_at', 'user_id', 'email', 'recipient_type', 'subject', 'status'],
            [
                [date('Y-m-d H:i:s'), 2, 'john@example.com', EmailLog::RECIPIENT_TYPE_TO, 'Hello John', EmailLog::STATUS_SUCCESS],
                [date('Y-m-d H:i:s'), 3, 'mary@example.com', EmailLog::RECIPIENT_TYPE_TO, 'Hello Mary', EmailLog::STATUS_FAILED],
                [date('Y-m-d H:i:s'), null, 'external@other.org', EmailLog::RECIPIENT_TYPE_TO, 'Write to john', EmailLog::STATUS_SUCCESS],
                [date('Y-m-d H:i:s', strtotime('-40 days')), null, 'old@other.org', EmailLog::RECIPIENT_TYPE_CC, 'Old one', EmailLog::STATUS_FAILED],
            ],
        )->execute();
    }

    /**
     * @dataProvider looksLikeEmailProvider
     */
    public function testLooksLikeEmail(string $term, bool $expected): void
    {
        $this->assertSame($expected, EmailLogList::looksLikeEmail($term));
    }

    public static function looksLikeEmailProvider(): array
    {
        return [
            ['john@', true],
            ['john@example.com', true],
            ['@example.com', false],
            ['john', false],
            ['john @example.com', false],
            ['12', false],
        ];
    }

    protected function tearDown(): void
    {
        Yii::$app->request->setQueryParams([]);
        parent::tearDown();
    }

    private function index(array $params): array
    {
        Yii::$app->request->setQueryParams($params);

        return (new LogController('log', Yii::$app->getModule('email-log')))->actionIndex();
    }

    private function search(string $freeText): array
    {
        $query = (new EmailLogTable())->getList()->build(['q' => $freeText], ListContext::forCurrentUser())->query();
        $sql = $query->createCommand()->getRawSql();
        $emails = array_map(static fn(EmailLog $log) => $log->email, $query->all());
        sort($emails);

        return [$sql, $emails];
    }

    public function testEmailTermUsesPrefixMatchOnTheEmailColumnWithoutJoiningTheUser(): void
    {
        $this->becomeUser('Admin');
        [$sql, $emails] = $this->search('john@');

        $this->assertStringContainsString("LIKE 'john@%'", $sql);
        $this->assertStringNotContainsString('profile', $sql, 'No user/profile join for an email term');
        $this->assertStringNotContainsString('subject', substr($sql, strpos($sql, 'WHERE')), 'Email terms do not scan the subject');
        $this->assertSame(['john@example.com'], $emails);
    }

    public function testOtherTermsStillSearchSubjectUsernameAndName(): void
    {
        $this->becomeUser('Admin');
        [$sql, $emails] = $this->search('john');

        $this->assertStringContainsString('profile', $sql);
        $this->assertStringContainsString("LIKE '%john%'", $sql);
        $this->assertSame(['external@other.org', 'john@example.com'], $emails, 'Matched by email and by subject');

        [, $emails] = $this->search('User2');
        $this->assertSame(['mary@example.com'], $emails, 'Matched by username');
    }

    public function testAnAnonymizedLogShowsNoAddress(): void
    {
        EmailLog::updateAll(['email' => EmailLog::ANONYMIZED, 'user_id' => null], ['email' => 'old@other.org']);
        $this->becomeUser('Admin');

        $response = $this->index(['status' => EmailLog::STATUS_FAILED, 'q' => 'Old one']);
        $this->assertSame(1, $response['total']);
        $this->assertSame('Anonymized (deleted user) (CC)', $response['results'][0]['cells']->email['text']);
    }

    public function testWildcardsInAnEmailTermAreMatchedLiterally(): void
    {
        Yii::$app->db->createCommand()->batchInsert(
            'email_log',
            ['created_at', 'email', 'recipient_type', 'subject', 'status'],
            [
                [date('Y-m-d H:i:s'), 'john_doe@example.com', EmailLog::RECIPIENT_TYPE_TO, 'Hello', EmailLog::STATUS_SUCCESS],
                [date('Y-m-d H:i:s'), 'johnxdoe@example.com', EmailLog::RECIPIENT_TYPE_TO, 'Hello', EmailLog::STATUS_SUCCESS],
            ],
        )->execute();

        $this->becomeUser('Admin');
        [, $emails] = $this->search('john_doe@');
        $this->assertSame(['john_doe@example.com'], $emails);

        [, $emails] = $this->search('j%@');
        $this->assertSame([], $emails);
    }

    public function testStatusAndPeriodFiltersAndRows(): void
    {
        $this->becomeUser('Admin');

        $response = $this->index(['status' => EmailLog::STATUS_FAILED, 'q' => 'other.org']);
        $this->assertSame(1, $response['total']);
        $row = $response['results'][0];
        $this->assertSame('old@other.org (CC)', $row['cells']->email['text']);
        $this->assertSame('Old one', $row['cells']->email['subtitle']);
        $this->assertSame(EmailLog::STATUS_FAILED, $row['cells']->status[0]['value']);
        $this->assertSame([], array_column($row['actions'], 'id'), '"View email" only for a stored content, "Show error" only with an error');
        $this->assertArrayNotHasKey('error', (array)$row['cells'], 'no error column');

        EmailLog::updateAll(['error' => 'Connection refused'], ['email' => 'old@other.org']);
        $row = $this->index(['status' => EmailLog::STATUS_FAILED, 'q' => 'other.org'])['results'][0];
        $this->assertSame(['error'], array_column($row['actions'], 'id'));
        $this->assertStringContainsString('email-log%2Fadmin%2Fdetail', $row['detailUrl']);

        $recent = $this->index(['period' => date('Y-m-d', strtotime('-7 days')) . '..', 'q' => 'other.org']);
        $this->assertSame(1, $recent['total'], 'the 40 days old log is not in the last 7 days');
        $older = $this->index(['period' => '..' . date('Y-m-d', strtotime('-30 days')), 'q' => 'other.org']);
        $this->assertSame(1, $older['total']);
        $this->assertSame('Old one', $older['results'][0]['cells']->email['subtitle']);
    }

    public function testOnlyForSystemAdministrators(): void
    {
        $this->becomeUser('User1');
        $this->assertFalse((new EmailLogTable())->canAccess());
    }

    public function testThePageIsADataTableIsland(): void
    {
        $this->becomeUser('Admin');

        $html = EmailLogTableWidget::widget(['title' => 'Email logs']);

        $this->assertStringContainsString('data-table', $html);
        $this->assertStringContainsString('email-log%2Fapi%2Flog%2Findex', $html, 'the rows endpoint');
        $this->assertStringContainsString('daterange', $html, 'the period filter');
    }
}
