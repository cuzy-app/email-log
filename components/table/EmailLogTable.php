<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\components\table;

use humhub\components\listing\FilterableList;
use humhub\components\table\ColumnDefinition;
use humhub\components\table\DataTable;
use humhub\components\table\RowAction;
use humhub\modules\emailLog\models\EmailLog;
use Yii;

/**
 * The email logs (Administration › Email log, `widgets\EmailLogTable`, rows from `GET /api/v2/email-log/log`):
 * the recipient with the subject, the user, the status and when sent. A
 * row expands to its detail (`widgets\EmailLogDetail`: a preview of the content, the stored versions, the error);
 * "View email" opens the stored content in a dialog, from which the email can be resent; "Show error" opens the error of a log that has one.
 *
 * Created through the DI container, so a module may replace it or change columns and actions on
 * {@see self::EVENT_INIT}.
 */
class EmailLogTable extends DataTable
{
    /**
     * @inheritdoc
     */
    protected function createList(): FilterableList
    {
        return new EmailLogList();
    }

    /**
     * @inheritdoc
     */
    protected function columns(): array
    {
        return [
            new ColumnDefinition('email', ColumnDefinition::TYPE_MAIN, Yii::t('EmailLogModule.base', 'Email'), sort: 'email', sortOrder: 100),
            new ColumnDefinition('user', ColumnDefinition::TYPE_TEXT, Yii::t('EmailLogModule.base', 'User'), priority: 3, sortOrder: 200),
            new ColumnDefinition('status', ColumnDefinition::TYPE_BADGE, Yii::t('EmailLogModule.base', 'Status'), priority: 1, sort: 'status', filter: 'status', sortOrder: 300, narrow: true),
            new ColumnDefinition('createdAt', ColumnDefinition::TYPE_DATE, Yii::t('EmailLogModule.base', 'Date'), priority: 2, sort: 'createdAt', sortOrder: 500),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function actions(): array
    {
        return [
            new RowAction(
                'view',
                Yii::t('EmailLogModule.admin', 'View email'),
                RowAction::KIND_MODAL,
                static fn(EmailLog $log) => ['/email-log/admin/view', 'id' => $log->id],
                icon: 'eye',
                visible: static fn(EmailLog $log): bool => $log->hasContent(),
                sortOrder: 100,
            ),
            new RowAction(
                'error',
                Yii::t('EmailLogModule.admin', 'Show error'),
                RowAction::KIND_MODAL,
                static fn(EmailLog $log) => ['/email-log/admin/error', 'id' => $log->id],
                icon: 'alert-triangle',
                visible: static fn(EmailLog $log): bool => (string)$log->error !== '',
                sortOrder: 200,
            ),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function rowDetailUrl($model): array|string|null
    {
        return ['/email-log/admin/detail', 'id' => $model->id];
    }

    /**
     * @inheritdoc
     */
    protected function cells($model): array
    {
        /** @var EmailLog $model */
        $email = $model->isAnonymized()
            ? Yii::t('EmailLogModule.base', 'Anonymized (deleted user)')
            : $model->email;
        $recipient = $model->recipient_type !== EmailLog::RECIPIENT_TYPE_TO
            ? $email . ' (' . strtoupper($model->recipient_type) . ')'
            : $email;

        return [
            'email' => [
                'text' => $recipient,
                'subtitle' => (string)$model->subject,
                'icon' => 'mail',
            ],
            'user' => $model->user ? ['text' => $model->user->displayName, 'title' => $model->user->username] : null,
            'status' => [self::statusBadge($model)],
            'createdAt' => [
                'value' => Yii::$app->formatter->asDatetime($model->created_at, 'php:c'),
                'text' => Yii::$app->formatter->asDatetime($model->created_at, 'short'),
                'title' => Yii::$app->formatter->asDatetime($model->created_at),
            ],
        ];
    }

    /**
     * The status of a log as a badge setting the table's `status` filter
     *
     * @internal also the badge of the status in the row detail ({@see \humhub\modules\emailLog\widgets\EmailLogDetail})
     */
    public static function statusBadge(EmailLog $log): array
    {
        return [
            'text' => $log->getStatusLabel(),
            'value' => $log->status,
            'tone' => EmailLog::getStatusColors()[$log->status] ?? null,
        ];
    }

    /**
     * Whether the viewer may see the logs: system administrators only, as the logs contain personal data (as the
     * module's administration page, `controllers\AdminController`).
     */
    public function canAccess(): bool
    {
        return Yii::$app->user->isAdmin();
    }
}
