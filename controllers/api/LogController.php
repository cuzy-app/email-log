<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\controllers\api;

use humhub\components\api\DataTableController;
use humhub\components\table\DataTable;
use humhub\modules\emailLog\components\table\EmailLogTable;
use Yii;

/**
 * The email logs as rows of the module's administration table ({@see EmailLogTable}): `GET api/v2/email-log/log`
 * answers one page of them. The details dialog and the resending are the administration's pages, which the rows'
 * action names.
 *
 * For system administrators ({@see EmailLogTable::canAccess()}).
 */
class LogController extends DataTableController
{
    /**
     * @inheritdoc
     */
    protected bool $administration = true;

    /**
     * @inheritdoc
     */
    protected function createTable(): DataTable
    {
        return Yii::createObject(EmailLogTable::class);
    }
}
