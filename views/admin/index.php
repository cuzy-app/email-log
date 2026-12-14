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
use humhub\modules\emailLog\models\EmailLogSearch;
use humhub\modules\emailLog\Module;
use humhub\widgets\bootstrap\Badge;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\GridView;
use humhub\widgets\modal\ModalButton;
use yii\data\ActiveDataProvider;
use yii\helpers\Url;

/**
 * @var $this View
 * @var $searchModel EmailLogSearch
 * @var $dataProvider ActiveDataProvider
 * @var $statusCounts array
 */

$module = Module::getInstance();
$statusLabels = EmailLog::getStatusLabels();
$statusColors = EmailLog::getStatusColors();
$searchParams = Yii::$app->request->get('EmailLogSearch', []);
?>

<div class="panel panel-default">
    <div class="panel-heading">
        <?= Button::light(Yii::t('EmailLogModule.admin', 'Settings'))
            ->link($module->getConfigUrl())
            ->icon('gears')
            ->right()
            ->sm() ?>

        <strong><?= Yii::t('EmailLogModule.admin', 'Email logs') ?></strong>
    </div>

    <div class="panel-body">
        <div class="mb-3" role="group" aria-label="<?= Html::encode(Yii::t('EmailLogModule.admin', 'Filter by status')) ?>">
            <?= Button::instance(Yii::t('EmailLogModule.admin', 'All') . ' ' . Badge::light((string)array_sum($statusCounts)), $searchModel->status ? 'light' : 'primary')
                ->link(['index', 'EmailLogSearch' => array_merge($searchParams, ['status' => null])])
                ->options($searchModel->status ? [] : ['aria-current' => 'true'])
                ->encodeLabel(false)
                ->sm() ?>
            <?php foreach ($statusCounts as $status => $count): ?>
                <?= Button::instance(Html::encode($statusLabels[$status] ?? $status) . ' ' . Badge::instance((string)$count, $statusColors[$status] ?? 'light'), $searchModel->status === $status ? 'primary' : 'light')
                    ->link(['index', 'EmailLogSearch' => array_merge($searchParams, ['status' => $status])])
                    ->options($searchModel->status === $status ? ['aria-current' => 'true'] : [])
                    ->encodeLabel(false)
                    ->sm() ?>
            <?php endforeach; ?>
        </div>

        <?php $form = ActiveForm::begin(['method' => 'get', 'action' => Url::to(['index']), 'options' => ['role' => 'search']]); ?>
        <div class="container gx-0 overflow-x-hidden">
            <div class="row gy-2">
                <div class="col-12 col-xxl-4">
                    <?= Html::activeLabel($searchModel, 'freeText', ['class' => 'visually-hidden']) ?>
                    <div class="input-group">
                        <?= Html::activeTextInput($searchModel, 'freeText', [
                            'class' => 'form-control',
                            'placeholder' => Yii::t('EmailLogModule.admin', 'Search by email address, subject, user name or ID'),
                        ]) ?>
                        <?= Button::light()
                            ->icon('search')
                            ->submit()
                            ->options(['aria-label' => Yii::t('EmailLogModule.admin', 'Search')])
                            ->loader(false) ?>
                    </div>
                </div>
                <div class="col-md-4 col-xxl-2">
                    <?= Html::activeLabel($searchModel, 'status', ['class' => 'visually-hidden']) ?>
                    <?= Html::activeDropDownList($searchModel, 'status', $statusLabels, [
                        'class' => 'form-select',
                        'prompt' => Yii::t('EmailLogModule.admin', 'All statuses'),
                        'data-action-change' => 'ui.form.submit',
                    ]) ?>
                </div>
                <div class="col-md-4 col-xxl-3">
                    <div class="input-group">
                        <?= Html::activeLabel($searchModel, 'dateFrom', ['class' => 'input-group-text']) ?>
                        <?= Html::activeInput('date', $searchModel, 'dateFrom', [
                            'class' => 'form-control',
                            'data-action-change' => 'ui.form.submit',
                        ]) ?>
                    </div>
                </div>
                <div class="col-md-4 col-xxl-3">
                    <div class="input-group">
                        <?= Html::activeLabel($searchModel, 'dateTo', ['class' => 'input-group-text']) ?>
                        <?= Html::activeInput('date', $searchModel, 'dateTo', [
                            'class' => 'form-control',
                            'data-action-change' => 'ui.form.submit',
                        ]) ?>
                    </div>
                </div>
            </div>
        </div>
        <?php ActiveForm::end(); ?>
        <br>

        <div class="table-responsive">
            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'columns' => [
                    [
                        'attribute' => 'created_at',
                        'format' => 'datetime',
                        'contentOptions' => ['class' => 'text-nowrap'],
                    ],
                    [
                        'attribute' => 'email',
                        'format' => 'raw',
                        'value' => static fn(EmailLog $model) => ($model->isAnonymized()
                                ? Html::tag('em', Yii::t('EmailLogModule.base', 'Anonymized (deleted user)'), ['class' => 'text-body-secondary'])
                                : Html::encode($model->email))
                            . ($model->recipient_type !== EmailLog::RECIPIENT_TYPE_TO
                                ? ' ' . Badge::light(strtoupper($model->recipient_type))
                                : ''),
                    ],
                    [
                        'attribute' => 'user_id',
                        'format' => 'raw',
                        'value' => static fn(EmailLog $model) => $model->user
                            ? Html::containerLink($model->user)
                            : '',
                    ],
                    [
                        'attribute' => 'subject',
                    ],
                    [
                        'attribute' => 'status',
                        'format' => 'raw',
                        'value' => static fn(EmailLog $model) => Badge::instance($model->getStatusLabel(), $statusColors[$model->status] ?? 'light')
                            ->tooltip($model->error ?: null),
                    ],
                    [
                        'class' => 'yii\grid\ActionColumn',
                        'template' => '{view}',
                        'contentOptions' => ['class' => 'text-nowrap'],
                        'buttons' => [
                            'view' => static fn($url, EmailLog $model) => ModalButton::light()
                                ->load(['view', 'id' => $model->id])
                                ->icon('eye')
                                ->options(['aria-label' => Yii::t('EmailLogModule.admin', 'View')])
                                ->sm(),
                        ],
                    ],
                ],
            ]) ?>
        </div>
    </div>
</div>
