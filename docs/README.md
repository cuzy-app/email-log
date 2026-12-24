# Email Log

Logs all emails sent by HumHub (recipient, subject, content, status and error), with a searchable administration list, failure alerts and auto-purge.

## Features

- **Log of every email:** each email sent by HumHub is logged, one row per recipient (To, Cc and Bcc), with the date, the recipient user if registered, the address, the subject, the content, the status and the error message.
- **Clear statuses:** success, failed, suppressed (demo addresses ignored by HumHub) and cancelled (sending stopped by another module).
- **Searchable list:** an administration list for system administrators only, with free text search, status and date range filters, sorting, and counters per status that filter the list. Each row expands to the details of the email (whole subject, error), and the error opens in a dialog.
- **Preview and resend (development and testing):** when email content storage is enabled in the file configuration, open the HTML and plain text versions of an email and send it again.
- **Failure alerts:** an error in the HumHub log with the recipient and the subject, and a notification to the system administrators when an email cannot be sent (at most once per hour).
- **Privacy by default:** no email content is stored (developers can enable it in the file configuration for testing), security tokens such as password recovery or registration links are hidden before storage, and logs are deleted after a configurable period (30 days by default).

With [the "Analytics" module](https://marketplace.humhub.com/module/analytics/description), you also get statistics about the emails sent: a chart of emails sent and emails that could not be sent, per day, and the total numbers.

## Personal data

The logs contain the recipients' email addresses and, if enabled, the content of the emails. Only system administrators can see them. When a user is deleted, their logs are anonymized: the address and the content are removed, while the date, the subject and the status are kept, so the log of sent emails stays complete.

## Pricing

This module is free, but the result of a lot of work for design and maintenance over time.

If it's useful to you, please consider [making a donation](https://www.cuzy.app/checkout/donate/) or [participating in the code](https://github.com/cuzy-app/email-log). Thanks!

## Repository

https://github.com/cuzy-app/email-log

## Publisher

[CUZY.app](https://www.cuzy.app)

## Licence

[GNU AGPL](https://github.com/cuzy-app/email-log/blob/master/docs/LICENCE.md)

## Hosting

This module is installed and updated for you on [CUZY Hosting](https://www.cuzy.app/hosting), managed HumHub hosting with every CUZY module included.
