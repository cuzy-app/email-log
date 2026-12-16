<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\models;

use humhub\components\SettingsManager;
use Yii;
use yii\base\Model;

class Configuration extends Model
{
    public SettingsManager $settingsManager;

    /**
     * @var int|string Number of days after which logs are deleted (0 = never)
     */
    public int|string $purgePeriod = 30;
    public bool|string $logErrors = true;
    public bool|string $notifyAdmins = true;
    public bool|string $showInAdminMenu = true;

    /**
     * @inheritdoc
     */
    public function rules(): array
    {
        return [
            [['purgePeriod'], 'integer', 'min' => 0],
            [['logErrors', 'notifyAdmins', 'showInAdminMenu'], 'boolean'],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels(): array
    {
        return [
            'purgePeriod' => Yii::t('EmailLogModule.config', 'Delete logs older than (days)'),
            'logErrors' => Yii::t('EmailLogModule.config', 'Add an error in the HumHub log when an email cannot be sent'),
            'notifyAdmins' => Yii::t('EmailLogModule.config', 'Notify system administrators when an email cannot be sent'),
            'showInAdminMenu' => Yii::t('EmailLogModule.config', 'Add an "Email log" entry in the Administration menu'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeHints(): array
    {
        return [
            'purgePeriod' => Yii::t('EmailLogModule.config', '0 to never delete logs.'),
            'logErrors' => Yii::t('EmailLogModule.config', 'HumHub already logs the transport error, but without the recipient and the subject.'),
            'notifyAdmins' => Yii::t('EmailLogModule.config', 'At most one notification per hour.'),
        ];
    }

    public function loadBySettings(): void
    {
        $this->purgePeriod = (int)$this->settingsManager->get('purgePeriod', $this->purgePeriod);
        $this->logErrors = (bool)$this->settingsManager->get('logErrors', $this->logErrors);
        $this->notifyAdmins = (bool)$this->settingsManager->get('notifyAdmins', $this->notifyAdmins);
        $this->showInAdminMenu = (bool)$this->settingsManager->get('showInAdminMenu', $this->showInAdminMenu);
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $this->settingsManager->set('purgePeriod', (int)$this->purgePeriod);
        $this->settingsManager->set('logErrors', (bool)$this->logErrors);
        $this->settingsManager->set('notifyAdmins', (bool)$this->notifyAdmins);
        $this->settingsManager->set('showInAdminMenu', (bool)$this->showInAdminMenu);

        return true;
    }
}
