<?php
/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\emailLog\models\EmailLog;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\bootstrap\Tabs;
use humhub\widgets\modal\Modal;
use humhub\widgets\modal\ModalButton;

/**
 * @var $this View
 * @var $model EmailLog
 */

$resendButton = '';
if ($model->hasContent()) {
    $resendButton = Button::primary(Yii::t('EmailLogModule.admin', 'Resend'))
        ->action('client.post', ['resend', 'id' => $model->id])
        ->icon('send')
        ->confirm(
            Yii::t('EmailLogModule.admin', 'Resend this email?'),
            $model->isRedacted()
                ? Yii::t('EmailLogModule.admin', 'This email contains redacted links ({redacted}) that will not work anymore.', ['redacted' => EmailLog::REDACTED])
                : null,
        );
}

$tabs = [];
if ($model->html_body) {
    $tabs[] = [
        'label' => Yii::t('EmailLogModule.admin', 'HTML'),
        // Sandboxed iframe: no script execution and isolated from the HumHub page
        'content' => Html::tag('iframe', '', [
            'srcdoc' => $model->html_body,
            'sandbox' => '',
            'referrerpolicy' => 'no-referrer',
            'title' => Yii::t('EmailLogModule.admin', 'HTML content of the email'),
            'style' => 'width: 100%; height: 60vh; border: 1px solid var(--bs-border-color);',
        ]),
    ];
}
if ($model->text_body) {
    $tabs[] = [
        'label' => Yii::t('EmailLogModule.admin', 'Plain text'),
        'content' => Html::tag('pre', Html::encode($model->text_body), ['style' => 'white-space: pre-wrap; max-height: 60vh;']),
    ];
}
?>

<?php Modal::beginDialog([
    'title' => Html::encode($model->subject),
    'size' => Modal::SIZE_LARGE,
    'footer' => ModalButton::cancel(Yii::t('base', 'Close')) . ' ' . $resendButton,
]) ?>

<?php if ($tabs): ?>
    <?= Tabs::widget(['items' => $tabs]) ?>
<?php else: ?>
    <p class="text-body-secondary"><?= Yii::t('EmailLogModule.admin', 'The content of this email has not been stored.') ?></p>
<?php endif; ?>

<?php Modal::endDialog() ?>
