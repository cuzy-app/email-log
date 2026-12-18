Changelog
=========

1.2.0 (Unreleased)
------------------
- Chg: Requires HumHub 1.20
- Chg: The "Email sending errors" notification uses the notification system of HumHub 1.20 (the users' settings are kept); it is shown to the users who can manage the settings, and the web notifications can now be switched off too
- Enh: Content card for the configuration
- Chg: The log list is a HumHub 1.20 data table, loaded from the new endpoint `api/v2/email-log/log`: search (email address, subject, user name or ID), status and period filters (a "From" / "To" date range, either end open; the per-status counter buttons are gone), sorting, paging, the error message as an optional column, rows expanding to the whole subject, a preview of the email, its stored versions and its error, "View email" in the row menu for its content; the filters are kept in the page URL (date range filter: humhub/humhub#8834)
- Enh: Tabler icons
- Fix: The "Email sending errors" notification class no longer depends on the logged-in user (it could be missing when the notification was delivered by a background job)
- Chg: Badge columns of the data tables use `ColumnDefinition::TYPE_BADGE`, the new name of `TYPE_CHIP` (humhub/humhub#8880)
- Enh: A cancelled email is a neutral badge, no longer a warning (humhub/humhub#8880)
- Enh: The daily purge deletes the expired logs in chunks of 5,000 rows, so that a large purge does not lock the table while emails are being logged
- Enh: Searching for an email address (or its beginning) uses the index on the email column instead of scanning every log, user and profile
- Enh: Automated code refactoring for HumHub 1.19 using Rector

1.1.0 (December 16, 2026)
-------------------------
- Enh: When a user is deleted, their logs are anonymized: the address and the content are removed, the date, subject and status are kept
- Enh: Faster search by email address, and the purge of old logs no longer slows down the sending of emails
- Enh: Accessibility of the filters of the email log and of the email preview
- Enh: The texts of the configuration page can be translated
- Chg: Email content is no longer stored (GDPR); storage and redaction options moved to the file configuration, for development only
- Fix: Wrong translations in German, French, Italian, Spanish, Dutch and Portuguese

1.0.0 (October 15, 2026)
--------------------
- Enh: Initial release
