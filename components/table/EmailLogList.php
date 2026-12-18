<?php

/**
 * Email Log
 * @link https://www.cuzy.app
 * @license https://www.cuzy.app/cuzy-license
 * @author [Marc FARRE](https://marc.fun)
 */

namespace humhub\modules\emailLog\components\table;

use humhub\components\listing\FilterableList;
use humhub\components\listing\filters\DateRangeFilter;
use humhub\components\listing\filters\EnumFilter;
use humhub\components\listing\filters\SearchFilter;
use humhub\components\listing\ListBuilder;
use humhub\components\listing\ListContext;
use humhub\components\listing\QueryListBuilder;
use humhub\modules\emailLog\models\EmailLog;
use Yii;
use yii\db\ActiveQuery;
use yii\db\Expression;

/**
 * The email logs of the administration's table ({@see EmailLogTable}, `GET /api/v2/email-log/log`), narrowed by a
 * search (`q`: an email address or its beginning — prefix match on the indexed email column only —, else the email,
 * subject, user name or log ID), the `status` and the `period` (`from..to`, ISO dates in the viewer's days, either
 * end open: {@see DateRangeFilter}), in the order of a column (`sort`: `email`, `status`, `createdAt`, each also
 * descending with a leading `-`; without, the newest first).
 */
class EmailLogList extends FilterableList
{
    private const SORT_COLUMNS = [
        'email' => ['email_log.email'],
        'status' => ['email_log.status'],
        'createdAt' => ['email_log.id'], // in insertion order, by the primary key
    ];

    /**
     * @inheritdoc
     */
    protected function filters(): array
    {
        return [
            new SearchFilter(
                'q',
                apply: static fn(QueryListBuilder $list, string $keywords) => self::applySearch($list->query(), $keywords),
                definition: [
                    'label' => Yii::t('EmailLogModule.admin', 'Search'),
                    'placeholder' => Yii::t('EmailLogModule.admin', 'Search by email address, subject, user name or ID'),
                    'sortOrder' => 100,
                ],
                maxLength: 255,
            ),
            new EnumFilter(
                'status',
                values: EmailLog::getStatusLabels(),
                apply: static fn(QueryListBuilder $list, string $status) => $list->query()->andWhere(['email_log.status' => $status]),
                definition: [
                    'label' => Yii::t('EmailLogModule.base', 'Status'),
                    'sortOrder' => 200,
                ],
            ),
            new DateRangeFilter(
                'period',
                column: 'email_log.created_at',
                definition: [
                    'label' => Yii::t('EmailLogModule.admin', 'Period'),
                    'sortOrder' => 300,
                ],
            ),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function sorts(): array
    {
        // Accepted, not offered in a sort select: the table's column headers sort.
        $sorts = [];
        foreach (array_keys(self::SORT_COLUMNS) as $key) {
            $sorts[$key] = null;
            $sorts['-' . $key] = null;
        }

        return $sorts;
    }

    /**
     * @inheritdoc
     */
    protected function createBuilder(ListContext $context): ListBuilder
    {
        // Without the bodies: the table only shows the header fields, and whether a content is stored ("View email")
        return new QueryListBuilder(EmailLog::find()
            ->select(['email_log.id', 'email_log.created_at', 'email_log.user_id', 'email_log.email', 'email_log.recipient_type', 'email_log.subject', 'email_log.status', 'email_log.error',
                'hasStoredContent' => new Expression("COALESCE(email_log.html_body, '') <> '' OR COALESCE(email_log.text_body, '') <> ''")])
            ->with('user.profile'));
    }

    /**
     * @inheritdoc
     */
    protected function finalize(ListBuilder $builder, array $values, ListContext $context): void
    {
        /** @var QueryListBuilder $builder */
        $sort = $this->value($values, self::SORT_PARAM);
        if ($sort !== null && $this->applySortCallback($builder, $sort, $context)) {
            return;
        }

        $columns = self::SORT_COLUMNS[ltrim((string)$sort, '-')] ?? null;
        if ($columns === null) {
            $builder->query()->orderBy(['email_log.id' => SORT_DESC]);
            return;
        }

        $builder->sortBy($columns, str_starts_with((string)$sort, '-'), 'email_log.id');
    }

    /**
     * An email address (or its beginning): prefix match on the indexed email column only, without the user/profile
     * join. Other terms: the log ID, the email, the subject, the user name or the user's full name.
     */
    public static function applySearch(ActiveQuery $query, string $keywords): void
    {
        if (self::looksLikeEmail($keywords)) {
            // Escaped by hand, as the `%` suffix must stay a wildcard (`_` is common in email addresses)
            $escaped = strtr($keywords, ['%' => '\%', '_' => '\_', '\\' => '\\\\']);
            $query->andWhere(['like', 'email_log.email', $escaped . '%', false]);
            return;
        }

        $query
            ->joinWith('user.profile', false) // No eager loading: the list query already has with('user.profile')
            ->andWhere(['or',
                ['email_log.id' => ctype_digit($keywords) ? (int)$keywords : null],
                ['like', 'email_log.email', $keywords],
                ['like', 'email_log.subject', $keywords],
                ['like', 'user.username', $keywords],
                ['like', "CONCAT(profile.firstname, ' ', profile.lastname)", $keywords],
            ]);
    }

    /**
     * Whether the search term is an email address or the beginning of one (`john@`, `john@example.com`):
     * contains `@` after at least one character and no space
     */
    public static function looksLikeEmail(string $term): bool
    {
        return strpos($term, '@') > 0 && !preg_match('/\s/', $term);
    }
}
