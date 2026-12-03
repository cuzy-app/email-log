<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\widgets;

use humhub\modules\emailLog\Module;
use humhub\widgets\menu\CardHeaderActions;
use humhub\widgets\menu\MenuLink;
use Yii;

/**
 * The header actions of the email log table ({@see EmailLogTable}): the module's settings.
 */
class EmailLogTableActions extends CardHeaderActions
{
    /**
     * @inheritdoc
     */
    public $id = 'email-log-table-actions';

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->addEntry(new MenuLink([
            'id' => 'settings',
            'label' => Yii::t('EmailLogModule.admin', 'Settings'),
            'url' => Module::getInstance()->getConfigUrl(),
            'icon' => 'settings',
            'sortOrder' => 100,
        ]));

        parent::init();
    }
}
