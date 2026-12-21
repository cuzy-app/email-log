<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\widgets;

use humhub\modules\emailLog\components\table\EmailLogTable;
use humhub\modules\emailLog\models\EmailLog;
use humhub\widgets\DataTableRecordDetail;
use Yii;

/**
 * The detail of an email log in its expanded row of the email log table ({@see EmailLogTable}): what the columns
 * don't show. The message: the whole subject (cut off in the table, where its tooltip shows on hover only), a preview
 * of the content and which versions of it are stored (the content itself opens with "View email" in the row menu).
 * The sending: the status, the user and the date while their columns are hidden, and the error.
 *
 * Sections are keyed `'message'` and `'sending'`; facts `'subject'`, `'preview'`, `'content'`, `'status'`, `'user'`,
 * `'createdAt'` and `'error'`; modules change them on `EVENT_INIT`.
 */
class EmailLogDetail extends DataTableRecordDetail
{
    /**
     * The most characters of the content's preview
     */
    public const PREVIEW_LENGTH = 300;

    public EmailLog $log;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->sections = [
            'message' => Yii::t('EmailLogModule.admin', 'Message'),
            'sending' => Yii::t('EmailLogModule.admin', 'Sending'),
        ];
        $this->facts = [
            // The table's subtitle, which may be cut off there (hover only): the keyboard reads it in full here
            'subject' => [
                'label' => $this->log->getAttributeLabel('subject'),
                'value' => (string)$this->log->subject,
                'wide' => true,
            ],
            'preview' => [
                'label' => Yii::t('EmailLogModule.admin', 'Preview'),
                'value' => static::preview($this->log),
                'wide' => true,
            ],
            'content' => [
                'label' => Yii::t('EmailLogModule.admin', 'Content'),
                'value' => $this->contentValue(),
                // One line with the others, not cut off beside them
                'wide' => true,
            ],
            // Left out while their columns are shown; the status as the column's badge, setting its filter
            'status' => [
                'label' => Yii::t('EmailLogModule.base', 'Status'),
                'badge' => EmailLogTable::statusBadge($this->log) + ['filter' => 'status'],
                'section' => 'sending',
            ],
            'user' => [
                'label' => Yii::t('EmailLogModule.base', 'User'),
                'value' => (string)$this->log->user?->displayName,
            ],
            'createdAt' => [
                'label' => Yii::t('EmailLogModule.base', 'Date'),
                'value' => Yii::$app->formatter->asDatetime($this->log->created_at, 'short'),
            ],
            'error' => [
                'label' => $this->log->getAttributeLabel('error'),
                'value' => (string)$this->log->error,
                'wide' => true,
            ],
        ];

        // Last: it triggers `EVENT_INIT`, whose handlers change the facts
        parent::init();
    }

    /**
     * The beginning of the email's text, from its plain text version, else from its HTML version; plain text on
     * one line, at most {@see PREVIEW_LENGTH} characters
     */
    public static function preview(EmailLog $log): string
    {
        $text = (string)$log->text_body;
        if (trim($text) === '' && (string)$log->html_body !== '') {
            // The text of the HTML, without its head, styles and scripts
            $html = preg_replace('#<(head|style|script)\b[^>]*>.*?</\1>#is', ' ', (string)$log->html_body);
            $text = html_entity_decode(strip_tags(preg_replace('#<(br|/p|/div|/tr|/h[1-6]|/li)\b[^>]*>#i', ' $0', (string)$html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $text = trim((string)preg_replace('/\s+/u', ' ', $text));

        return mb_strlen($text) > static::PREVIEW_LENGTH
            ? rtrim(mb_substr($text, 0, static::PREVIEW_LENGTH)) . '…'
            : $text;
    }

    /**
     * Which versions of the content are stored ("HTML, Plain text"), and whether links were redacted
     */
    protected function contentValue(): string
    {
        $versions = [];
        if ((string)$this->log->html_body !== '') {
            $versions[] = Yii::t('EmailLogModule.admin', 'HTML');
        }
        if ((string)$this->log->text_body !== '') {
            $versions[] = Yii::t('EmailLogModule.admin', 'Plain text');
        }
        if ($versions === []) {
            return Yii::t('EmailLogModule.admin', 'Not stored');
        }

        $value = implode(', ', $versions);
        if ($this->log->isRedacted()) {
            $value .= ' (' . Yii::t('EmailLogModule.admin', 'links redacted') . ')';
        }

        return $value;
    }
}
