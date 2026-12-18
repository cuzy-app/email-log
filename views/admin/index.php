<?php
/**
 * Email Log
 * @link [REDACTED:CUZY_SEO_SITE]
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\emailLog\widgets\EmailLogTable;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\bootstrap\Button;

/**
 * @var $this View
 */

$statusCounts = EmailLog::getStatusCounts();
$statusLabels = EmailLog::getStatusLabels();
$statusColors = EmailLog::getStatusColors();
?>

<div class="mb-3" role="group" aria-label="<?= Html::encode(Yii::t('EmailLogModule.admin', 'Filter by status')) ?>">
    <?= Button::light(Yii::t('EmailLogModule.admin', 'All') . ' ' . Badge::neutral((string)array_sum($statusCounts)))
        ->link(['index'])
        ->encodeLabel(false)
        ->sm() ?>
    <?php foreach ($statusCounts as $status => $count): ?>
        <?= Button::light(Html::encode($statusLabels[$status] ?? $status) . ' ' . Badge::instance((string)$count, $statusColors[$status] ?? 'neutral'))
            ->link(['index', 'status' => $status])
            ->encodeLabel(false)
            ->sm() ?>
    <?php endforeach; ?>
</div>

<?= EmailLogTable::widget([
    'title' => Yii::t('EmailLogModule.admin', 'Email logs'),
]) ?>
