Changelog
=========

1.2.0 (Unreleased)
------------------
- Chg: Requires HumHub 1.20
- Enh: Restyled for HumHub 1.20 (configuration, icons, status badges: a cancelled email is no longer a warning)
- Enh: The email log is a table with search, status and date range filters, sorting and paging, kept in the URL
- Enh: The number of emails per status is shown above the log, each a link to the status filter
- Enh: A row expands to show the details of the email: its whole subject, its error and the hidden columns
- Enh: The error of an email (and its content, when stored) opens in a dialog from the row menu
- Chg: The web notifications about email sending errors can now be switched off too
- Fix: Email sending error notifications could be missing when sent by a background job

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
