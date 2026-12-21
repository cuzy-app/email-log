<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace tests\codeception\unit\modules\emailLog;

use humhub\components\listing\ListContext;
use humhub\modules\emailLog\components\table\EmailLogTable;
use humhub\modules\emailLog\controllers\api\LogController;
use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\emailLog\widgets\EmailLogDetail;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\web\HttpException;

/**
 * The detail of an email log in its expanded row (`widgets\EmailLogDetail`, `admin/detail`)
 */
class EmailLogDetailTest extends HumHubDbTestCase
{
    private function log(array $attributes): EmailLog
    {
        $log = new EmailLog($attributes + [
            'email' => 'john@example.com',
            'recipient_type' => EmailLog::RECIPIENT_TYPE_TO,
            'subject' => 'Sample subject',
            'status' => EmailLog::STATUS_SUCCESS,
        ]);
        $this->assertTrue($log->save(), json_encode($log->getErrors()));

        return $log;
    }

    public function testFactsShowWhatTheColumnsDoNot(): void
    {
        $this->becomeUser('Admin');
        $log = $this->log([
            'html_body' => '<p>Sample html</p>',
            'text_body' => "Sample   plain\n\ntext with a link " . EmailLog::REDACTED,
            'status' => EmailLog::STATUS_FAILED,
            'error' => 'Sample SMTP error',
        ]);

        $detail = new EmailLogDetail(['log' => $log]);

        $this->assertSame(['subject', 'preview', 'content', 'status', 'user', 'createdAt', 'error'], array_keys($detail->facts));
        $this->assertSame('Sample subject', $detail->facts['subject']['value'], 'Whole: the table may cut it off');
        $this->assertTrue($detail->facts['subject']['wide']);
        $this->assertSame('Sample plain text with a link ' . EmailLog::REDACTED, $detail->facts['preview']['value'], 'The plain text, on one line');
        $this->assertTrue($detail->facts['preview']['wide']);
        $this->assertSame('HTML, Plain text (links redacted)', $detail->facts['content']['value']);
        $this->assertSame('Sample SMTP error', $detail->facts['error']['value']);
        $this->assertTrue($detail->facts['error']['wide']);
        // Nothing else of the columns
        $this->assertStringNotContainsString('john@example.com', $detail->run());
    }

    public function testShowsTheStatusUserAndDateWhileTheirColumnsAreHidden(): void
    {
        $this->becomeUser('Admin');
        $log = $this->log(['status' => EmailLog::STATUS_FAILED, 'user_id' => 1, 'error' => 'Sample SMTP error']);

        // Their columns hidden: in a box "Sending" beside "Message", the status as a button setting the table's filter
        $html = EmailLogDetail::widget(['log' => $log, 'columns' => ['email']]);
        $this->assertMatchesRegularExpression('/>Message<\/h4>.*>Sending<\/h4>.*<dt>Status<\/dt>.*<dt>User<\/dt>.*<dt>Date<\/dt>.*<dt>Error<\/dt>/sU', $html);
        $this->assertMatchesRegularExpression('/<button type="button" class="badge[^"]*" data-table-filter="status" data-table-filter-value="' . EmailLog::STATUS_FAILED . '"[^>]*aria-label="Filter by [^"]+"/', $html);

        // Shown in the row: not repeated
        $html = EmailLogDetail::widget(['log' => $log, 'columns' => ['email', 'user', 'status', 'createdAt']]);
        $this->assertStringNotContainsString('<dt>Status</dt>', $html);
        $this->assertStringNotContainsString('<dt>User</dt>', $html);
        $this->assertStringNotContainsString('<dt>Date</dt>', $html);
        $this->assertStringContainsString('<dt>Error</dt>', $html);
    }

    public function testPreviewFromTheHtmlWithoutItsStylesAndCut(): void
    {
        $log = $this->log(['html_body' => '<html><head><style>p { color: red }</style></head><body><p>Hello</p><p>World &amp; more</p>'
            . str_repeat('x', 400) . '</body></html>']);

        $preview = EmailLogDetail::preview($log);

        $this->assertStringStartsWith('Hello World & more', $preview);
        $this->assertStringNotContainsString('color', $preview);
        $this->assertSame(EmailLogDetail::PREVIEW_LENGTH + 1, mb_strlen($preview));
        $this->assertStringEndsWith('…', $preview);
    }

    public function testWithoutContentOnlySaysSo(): void
    {
        $this->becomeUser('Admin');
        $detail = new EmailLogDetail(['log' => $this->log([])]);

        $this->assertSame('', $detail->facts['preview']['value']);
        $this->assertSame('Not stored', $detail->facts['content']['value']);
        $this->assertStringNotContainsString('Preview', $detail->run(), 'An empty fact is left out');
    }

    public function testEncodesTheTexts(): void
    {
        $this->becomeUser('Admin');
        $script = '<script>alert(1)</script>';
        $log = $this->log(['subject' => 'Subject ' . $script, 'text_body' => 'Text ' . $script, 'error' => 'Error ' . $script]);

        $html = EmailLogDetail::widget(['log' => $log]);

        $this->assertStringNotContainsString($script, $html);
        $this->assertStringContainsString('Error &lt;script&gt;', $html);
        $this->assertStringContainsString('Text &lt;script&gt;', $html);
        $this->assertStringContainsString('Subject &lt;script&gt;', $html);
    }

    public function testTheTableOffersTheDetailAndViewEmailOnlyForAStoredContent(): void
    {
        $this->becomeUser('Admin');
        $table = new EmailLogTable();
        $withContentLog = $this->log(['text_body' => 'Sample text']);
        $withoutContentLog = $this->log([]);
        $withContent = $table->row($withContentLog);
        $withoutContent = $table->row($withoutContentLog);

        $this->assertArrayHasKey('detailUrl', $withContent);
        $this->assertArrayHasKey('detailUrl', $withoutContent);
        $this->assertSame(['view'], array_column($withContent['actions'], 'id'));
        $this->assertSame([], $withoutContent['actions']);
        $this->assertTrue($table->definitions(ListContext::forCurrentUser())['rowDetail']);

        // The endpoint loads no bodies, only whether there is one
        Yii::$app->request->setQueryParams(['q' => 'john@example.com']);
        $response = (new LogController('log', Yii::$app->getModule('email-log')))->actionIndex();
        Yii::$app->request->setQueryParams([]);
        $actions = array_column($response['results'], 'actions', 'id');
        $this->assertSame(['view'], array_column($actions[$withContentLog->id], 'id'));
        $this->assertSame([], $actions[$withoutContentLog->id]);
    }

    public function testTheDetailActionIsForSystemAdministratorsOnly(): void
    {
        $log = $this->log(['text_body' => 'Sample text']);
        Yii::$app->request->setUrl('/email-log/admin/detail?id=' . $log->id);

        $this->becomeUser('Admin');
        $html = Yii::$app->runAction('email-log/admin/detail', ['id' => $log->id]);
        $this->assertStringContainsString('data-table-record-detail', $html);
        $this->assertStringContainsString('Sample text', $html);

        $this->becomeUser('User1');
        try {
            Yii::$app->runAction('email-log/admin/detail', ['id' => $log->id]);
            $this->fail('A user who is no system administrator gets the detail');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->statusCode);
        }
    }
}
