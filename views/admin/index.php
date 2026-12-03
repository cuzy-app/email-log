<?php
/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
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
