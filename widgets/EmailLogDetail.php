<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\widgets;

use humhub\modules\emailLog\models\EmailLog;
use humhub\widgets\DataTableRecordDetail;
use Yii;

/**
 * The detail of an email log in its expanded row of the email log table
 * ({@see \humhub\modules\emailLog\components\table\EmailLogTable}): what the columns don't show. The whole
 * subject (cut off in the table, where its tooltip shows on hover only), a preview of the content, which versions
 * of the content are stored, and the error. The content itself opens with
 * "View email" in the row menu.
 *
 * Facts are keyed `'subject'`, `'preview'`, `'content'` and `'error'`; modules change them on `EVENT_INIT`.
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
