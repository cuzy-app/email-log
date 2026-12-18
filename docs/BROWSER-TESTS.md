# Browser tests

Run with the skill `humhub-browser-tests` (how to run them, setup, rules, emails, cleanup, report); this file holds
only what is specific to the "Email Log" module.

Duration: about 10 minutes for the full run; about 4 minutes for the **quick run**, which is made of the tests marked `[quick]` and is enough after a core upgrade.

## Parameters

- `ADMIN` = `cuzyapp@proton.me`, member of the "Administrator" group
- `TEST1` = `test1.oven017@passinbox.com`, standard user

## Tests

**T1. Searching the log** [quick] — as `ADMIN`, Administration > Email Log (`HUMHUB/email-log/admin/index`)
- Covers: a search for an email address (or its beginning) now uses the index on the email column; other searches
  still look at the subject, the username and the name.
- Display (high risk: Vue `DataTable` island, `api/v2/email-log/log`): the table shows under the title "Email logs"
  with a settings icon button in its header; each row has the recipient (with "(CC)" / "(BCC)") and the subject under
  it, the user, a coloured status chip and the date; no console error. At 390 px the columns fold into the row
  details, no horizontal scroll. Dark mode follows.
- Interaction: search `TEST1`'s full email: only the emails sent to it are listed. Search the beginning of it
  (`test1.`): the same emails are listed. Search a word of a subject (no `@`): the emails with that subject are listed.
  Search `TEST1`'s last name: their emails are listed.
- Interaction: the Status filter and the Period filter (a From and a To date, either one left empty for an open end) narrow
  the list and appear in the page URL; reloading the page keeps them; clicking a status chip sets the Status filter;
  sorting by recipient, status and date works; the columns chooser offers the "Error" column.
- Link: `HUMHUB/email-log/admin/index?status=failed` (the link of the "Email sending errors" notification) opens the
  table filtered on the failed emails.
- Note: a search containing `@` now matches the beginning of the address only: searching `@passinbox.com` alone lists
  nothing. Report it as a question, not a bug.

**T2. Email detail** — as `ADMIN`, one email of the list
- Display: the chevron (first column) expands the row: the whole subject, a preview of the text (one paragraph, no CSS or HTML code),
  the stored versions ("HTML, Plain text", "(links redacted)" when links were removed) and, for a failed email,
  its error on the whole width; nothing else of the columns (address, user, status, date) is repeated.
  A subject cut off in the table shows in full in its tooltip on hover; Tab does not stop on it (the detail
  shows it in full).
  Expanding another row collapses it.
- Interaction: "View email" in the row's ⋮ menu: the HTML and plain-text versions open and display correctly;
  "Resend" asks for confirmation. An email whose content was not stored has no "View email" and its detail says
  "Not stored".

**T3. Configuration** [quick] — as `ADMIN`, Administration > Modules > Email Log > Configure (`HUMHUB/email-log/config`)
- Display: the page opens and every field is displayed correctly, with its hint.
- Data: saving shows the success message and the new values are kept after a reload. Restore the original values.

**T4. Purge** (human only: needs the daily cron)
- Covers: the daily purge now deletes the expired logs in chunks.
- Data: after the daily cron, no log older than the configured retention is left, and emails sent during the purge
  are still logged.
