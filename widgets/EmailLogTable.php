<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\widgets;

use humhub\components\table\DataTable;
use humhub\modules\emailLog\components\table\EmailLogTable as EmailLogTableDefinition;
use humhub\widgets\DataTableWidget;
use humhub\widgets\menu\CardHeaderActions;
use Yii;

/**
 * The email logs (Administration › Email log) as a `<data-table>` island ({@see EmailLogTableDefinition}), with
 * the rows' endpoint `GET /api/v2/email-log/log` and the module's settings in its header. The filters are in the
 * page URL (e.g. `?status=failed`, the link of the "Email sending errors" notification).
 */
class EmailLogTable extends DataTableWidget
{
    public const TABLE_ID = 'email-log';

    /**
     * @inheritdoc
     */
    public string $tableId = self::TABLE_ID;

    /**
     * @inheritdoc
     */
    protected function createTable(): DataTable
    {
        return Yii::createObject(EmailLogTableDefinition::class);
    }

    /**
     * @inheritdoc
     */
    protected function getUrl(): string|array
    {
        return ['/email-log/api/log/index'];
    }

    /**
     * @inheritdoc
     */
    protected function getLabel(): string
    {
        return Yii::t('EmailLogModule.admin', 'Email logs');
    }

    /**
     * @inheritdoc
     */
    protected function getCountLabels(): array
    {
        return [
            'one' => Yii::t('EmailLogModule.admin', '{count} email'),
            'other' => Yii::t('EmailLogModule.admin', '{count} emails'),
            'range' => Yii::t('EmailLogModule.admin', '{from}–{to} of {total} emails'),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function getHeaderActions(): ?CardHeaderActions
    {
        return new EmailLogTableActions();
    }
}
