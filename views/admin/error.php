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
use humhub\widgets\modal\Modal;
use humhub\widgets\modal\ModalButton;

/**
 * @var $this View
 * @var $model EmailLog
 */
?>

<?php Modal::beginDialog([
    'title' => Yii::t('EmailLogModule.base', 'Error'),
    'footer' => ModalButton::cancel(Yii::t('base', 'Close')),
]) ?>

<p class="text-body-secondary"><?= Html::encode($model->subject) ?></p>
<pre style="white-space: pre-wrap; max-height: 60vh;"><?= Html::encode($model->error) ?></pre>

<?php Modal::endDialog() ?>
