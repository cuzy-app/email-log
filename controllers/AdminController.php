<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\controllers;

use humhub\components\access\ControllerAccess;
use humhub\modules\admin\components\Controller;
use humhub\modules\emailLog\models\EmailLog;
use humhub\modules\emailLog\widgets\EmailLogDetail;
use Yii;
use yii\web\NotFoundHttpException;

class AdminController extends Controller
{
    /**
     * Restricted to system administrators, as logs contain personal data
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_ADMIN_ONLY]];
    }

    /**
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * The detail of a log in its expanded row of the table (`EmailLogTable::rowDetailUrl()`)
     *
     * @throws NotFoundHttpException
     */
    public function actionDetail($id)
    {
        return $this->renderAjaxContent(EmailLogDetail::widget(['log' => $this->findModel($id)]));
    }

    /**
     * The stored content of an email (its HTML and plain text versions), from which it can be resent
     *
     * @throws NotFoundHttpException
     */
    public function actionView($id)
    {
        return $this->renderAjax('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * The error of a log, in a dialog ("Show error" in the row menu of the table)
     *
     * @throws NotFoundHttpException
     */
    public function actionError($id)
    {
        return $this->renderAjax('error', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * @throws NotFoundHttpException
     */
    public function actionResend($id)
    {
        $this->forcePostRequest();
        $model = $this->findModel($id);

        if (!$model->hasContent()) {
            $this->view->error(Yii::t('EmailLogModule.base', 'This email cannot be resent as its content has not been stored.'));
            return $this->redirect(['index']);
        }

        $mail = Yii::$app->mailer->compose();
        if ($model->html_body) {
            $mail->setHtmlBody($model->html_body);
        }
        if ($model->text_body) {
            $mail->setTextBody($model->text_body);
        }
        $mail->setTo($model->email);
        $mail->setSubject((string)$model->subject);

        if ($mail->send()) {
            $this->view->success(Yii::t('EmailLogModule.base', 'The email has been resent.'));
        } else {
            $this->view->error(Yii::t('EmailLogModule.base', 'The email could not be resent. See the log for details.'));
        }

        return $this->redirect(['index']);
    }

    /**
     * @throws NotFoundHttpException
     */
    protected function findModel($id): EmailLog
    {
        $model = EmailLog::findOne(['id' => (int)$id]);
        if ($model === null) {
            throw new NotFoundHttpException();
        }
        return $model;
    }
}
