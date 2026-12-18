<?php
/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

use humhub\components\View;
use humhub\modules\emailLog\widgets\EmailLogTable;

/**
 * @var $this View
 */
?>

<?= EmailLogTable::widget([
    'title' => Yii::t('EmailLogModule.admin', 'Email logs'),
]) ?>
