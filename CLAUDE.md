# Mountaineer IT build of ITFlow

PHP/MySQL MSP PSA, forked from https://github.com/itflow-org/itflow. Deployment and branch
model: see DEPLOYMENT.md.

## Branches
- `MountaineerIT-ITFLOW` – production, default branch. **Never push to or merge into it without
  asking the user first.** Changes reach it only via a PR from `develop`.
  (Renamed from `MountaineerIT` on Oct 27 2026 - the old branch can be deleted; nothing was set to follow it yet.)
- `develop` – staging; beta server tracks it. All work goes here first, committed directly.
- `master` – untouched copy of upstream master, comparison only.
- Other branches are leftover upstream copies; ignore them.

## Rules
- Commit directly to `develop` (no feature branches or PRs into `develop`) – after the user
  confirms the push. PRs are only for `develop` → `MountaineerIT-ITFLOW`.
- **Ask the user to confirm before every `git push`** (any branch) and before merging any PR.
- **Version (Oct 2026):** our build is ITFlow's release + an iteration - `MIT_VERSION` in `includes/mit_version.php`
  (26.10.1, 26.10.2 ...). Every push to `develop` goes up by one: bump it in the last commit before the push and add a
  "## <version> - <date>" entry with "- " lines at the top of `MIT_CHANGELOG.md` (ours - ITFlow's own is `CHANGELOG.md`,
  never edit that). After merging an ITFlow release (APP_VERSION changes), start again at <new>.1. Tell the user the new
  version when asking to push. Shown in the admin footer and on Admin > Update with the release notes.
  The user's choice (Nov 22, 26.12.1): after an ITFlow release merge, everything stays under <new>.1 until it is promoted to production -
  no bump per push; add its lines to the <new>.1 entry of MIT_CHANGELOG.md. Number again (<new>.2 ...) only after that promotion.
- Explain the plan before big changes or anything touching the schema.
- **Our database changes go in `admin/database_updates/mountaineerit/` as M001.php, M002.php …**
  (agreed scheme). Never add files to ITFlow's numbered `admin/database_updates/*.php` and
  never edit `db.sql`. Our updates are tracked by name in `mit_database_updates`, run by
  `admin/database_updates_mountaineerit.php` after ITFlow's (update_cli) and at the end of
  both installers and restores. Each file must be safe to run twice (use `mitColumnExists()`,
  `mitIndexExists()` etc.).
- **Stay portable to stock ITFlow** (the user may want to move back to itflow-org's `master`): DB
  changes only add – `mit_` tables, or columns on ITFlow tables that are NULL-able/defaulted; never
  rename/drop/alter ITFlow columns, change ITFlow data's meaning, add unique keys or triggers to
  ITFlow tables, or FK ITFlow tables into ours. Our tables may FK ITFlow's (tickets, users) only with
  ON DELETE CASCADE / SET NULL, so ITFlow's deletes carry on. Our columns on ITFlow tables are named
  like theirs (`ticket_schedule_end`, `item_cost`, `product_vendor_id`) rather than with a `mit_`
  prefix - the portability check and this file are how they are told apart.
  After every feature that touches the DB or settings, and after every upstream merge, run
  `php scripts/mit_portability_check.php` on the test install and report the result to the user.
  Before every "Promote to production", also do the full test: backup on the test install ->
  restore into a stock checkout of the latest release (`git archive vYY.MM`; install schema first,
  then `scripts/restore_cli.php`) -> click through the main pages and save a client/ticket/reply.
  Keep DEPLOYMENT.md "Moving to stock ITFlow" (what stops working after a move) up to date.
- **Functional pass after every upstream merge (the user's rule, Oct 26):** a code review, a page crawl and the smoke tests are not
  enough - after a merge (and before "Promote to production") every feature set of ours is used end to end and its data checked
  (stock ledger, payments, hours / pay, emails queued, ITFlow's own records), not just loaded. Do it on separate copies of the test
  install so several areas can run at once: database `itflow_tN` + files `/var/www/itflow_tN` + vhost `zz-itflow-tN.conf`
  (`itflow-tN.test`, config.php's `$database` / `$config_base_url` changed), a copy of tests/smoke with its own `.env` (ITFLOW_URL,
  ITFLOW_PHP_LOG, ITFLOW_ROOT). What it finds becomes smoke tests / scenarios in the repo. Any new feature is checked the same way
  before it is offered for a push.
- **AI helper password wall (the user's hard rule, Oct 26):** the AI helper (every file named `mit_ai*`) must never reach a password or
  any other secret. It reads only ticket subjects / details, ticket replies and document text (`MIT_AI_READS` in
  `functions/mit_ai_helper.php`) - never the password vault (ITFlow's Credentials and anything hanging off them), logins' passwords /
  tokens / 2FA, API keys, integration secrets or config.php. It never gets tools or database access - the model only sees passages we
  hand it. Text is cleaned before it is kept or sent (`mitAiScrub`: ITFlow's aiRedact with values dropped, never restored; sentences
  about a secret; password-like strings), questions too. `scripts/mit_ai_wall_check.php` (in mit_verify.sh) fails when a helper file
  names the vault or another secret store, uses `SELECT *`, or touches a table not on its list - a new table is a deliberate, reviewed
  change there. `tests/scenarios/scenario-ai-wall.php` plants canary secrets (vault row, ticket notes, a document) and proves none reach
  the library, a search or the AI provider. Never weaken any of this to make a feature work; ask the user instead.
  The one exception the user chose (Nov 17, 26.11.8.5): pictures an agent adds to an Ask AI question go to the provider as they are (a picture
  can't be scrubbed) - with a warning beside them, never stored, never in the library; the question's text is still cleaned.
  The same exception for Draw with AI (Nov 19, 26.11.8.11 - the user's choice): a floor plan / fire map / photo given to it goes to the provider as it
  is, with the warning beside it; it is kept only when the agent ticks "Use the first picture as the background" (it is then part of the diagram).
- Scenario checks (26.10.150): `php tests/scenarios/run.php [install]` - PHP stories run against ITFlow's own functions on the TEST
  install (they write rows and remove them; `bootstrap.php` refuses an install that is not *.test / development mode); run by mit_verify.sh
  before the smoke tests. A seam with money or stock in it (stock moves, payments, payroll) gets a scenario there.
- Cross-checks (Oct 26, 26.10.144): `sh scripts/mit_verify.sh` runs everything - PHP syntax, `php scripts/mit_hook_check.php` (each of our
  names in ITFlow's files against the manifest `scripts/mit_hooks.txt`; a dropped hook fails - after a deliberate hook change run it with
  `--update` and commit the manifest; never update it to silence a merge without finding out why a hook went), `php scripts/mit_consistency_check.php`
  (read only, safe on production: our data against ITFlow's - payroll payments vs their timesheets and expenses, QuickBooks batches vs
  ITFlow payments, billed parts, usage-billed lines, archived boards, Outlook links, our and ITFlow's database updates, collations, our
  rows pointing at deleted ITFlow records; checks in `functions/mit_consistency.php`, daily cron job `mit_consistency` fails on a FAIL so
  Cron Watch emails), the portability check and the smoke tests (`MIT_VERIFY_SKIP_SMOKE=1` for the read-only part). Run it after every
  upstream merge and before every "Promote to production", and report the result. A new seam between our data and ITFlow's gets a check
  in mit_consistency.php; a new hook in an ITFlow file means `--update`.
  Our cron jobs (`cron/mit_*.php`, all but mit_consistency) stop quietly while `mitDbReady()` (mit_common: mit_settings and
  mit_database_updates exist) is false - the minutes after an install or a restore before our updates run - instead of failing
  ("Table mit_settings doesn't exist"); the consistency check FAILs if that lasts. A new cron job of ours gets the same guard.
- **Feature map and early warning (Oct 27, 26.10.166 - after the Oct 25 merge cost 30 fix versions):** `scripts/mit_features.php` lists every
  feature of ours - its files, tests, what it takes for granted about ITFlow (`assumes`), ITFlow strings it depends on (`watch`), hook names
  no file of ours mentions (`claims`) and words for "ITFlow does this too" (`overlap`). `php scripts/mit_feature_map.php` works out the rest
  from the code (`scripts/mit_feature_lib.php`: ITFlow functions each feature calls, tables / columns it names, ITFlow files carrying its hooks,
  page ids / itflow- / app- classes its scripts and styles use) and writes `MIT_FEATURES.md` - commit it with the change; `--check` (in
  mit_verify.sh) fails when a file of ours is in no feature, a test glob finds nothing, a watched string left ITFlow or the file is stale. A
  new file of ours goes into the map in the same change. `php scripts/mit_upstream_impact.php [--fetch] [--to=<tag|upstream/develop>]
  [--out=file.md]` (read only; trial merge by `git merge-tree`) says per feature what an ITFlow update touches: functions it calls removed /
  re-signed / changed, its tables / columns changed, its hooked files changed or conflicting, watched strings / page ids gone, ITFlow's new
  names that overlap it (ours-or-theirs decision) and **name clashes** - a new ITFlow column / table named like one our database updates use
  (`mfOurSchemaNames`, as 2.9.4's product_cost). Run it weekly on upstream/develop (early warning - report to the user, merge nothing) and
  before every merge; `tests/scenarios/scenario-impact-report.php` proves it still catches the Oct 25 problems.
- **Hook proof (Oct 27, 26.10.167):** `php scripts/mit_hook_proof.php --list [--feature=k]` lists every hook site of ours in ITFlow's files
  (from the feature map) and how it is switched off - `guard` (function_exists('mitX') -> false), `call` (our statement commented out),
  `output` (<?= mitX() ?> -> ''), `include` (our card / nav / fields require left out), `manual` (JS / CSS, loaders, values used further on -
  review by hand). `--copy=N [--feature=..] [--out=f.jsonl]` runs it on a copy of the test install (`sh scripts/mit_test_copy.sh N` makes /
  refreshes itflow_tN, /var/www/itflow_tN, itflow-tN.test; config follows the copy's address): baseline tests first, then per site switch
  off (php -l checked), run the owning features' scenarios + smoke specs from `tests/.smoke_tN` (its own .auth - git ignores it), put the
  line back (also on Ctrl-C / kill). NOT NOTICED = a hook no test covers - write a test that fails without it. Never on production (.test only).
  `--baseline-from=<earlier.jsonl>` (Nov 23) reuses an earlier run's passing baselines on the same code - the container restarted every
  20-30 min and each start spent ~10 min on baselines. Tests skip only when the feature is off (`featureOn('mitX')` in smoke helpers.js),
  never because our element is missing - that hid lost hooks (the 06 quote step skipped from 26.12 until Nov 23).
- Rebuilding the test install (Nov 17, 26.11.8.5 - the container lost it): `scripts/setup_cli.php` (admin admin@mountaineerit.test,
  base URL itflow-beta.test, America/Los_Angeles), then `php scripts/mit_test_fixture.php` (ours - every row / setting the tests take for
  granted; refuses a non-.test install), the server clock + PHP / MariaDB on the company zone and PHP limits as `scripts/install.sh` sets them,
  `tests/smoke/.env`. Run scenarios / smoke with `TZ=America/Los_Angeles` and the local hosts in `NO_PROXY`.
- Test stand-ins (Nov 18, 26.11.8.6 - rebuilt after the Nov 17 loss, now in the repo): `tests/mocks/<name>/` - qbo, ninja, usage (Bitwarden +
  Ingram), ct, align, ai, ollama (shares ai's embed.php), ms (Microsoft Graph: its own `php -S 127.0.0.1:8765` server, state in
  /srv/mockms/state.json). `php tests/mocks/install.php [--code-only] [install]` (refuses non-.test) copies each to `<install>/<name>-mock/`
  (http://127.0.0.1/<name>-mock/index.php - the main install is Apache's default site), writes its constants (`constants.php`) between
  markers in config.php and runs its `start.sh` (ninja / ms also set the integration up on the install - `setup.php`). Every stand-in
  requires `guard.php` (loopback only) and `tests/mocks/.htaccess` is `Require local`, as production keeps tests/ in its checkout. State in
  /var/tmp/itflow_mocks/. `scripts/mit_verify.sh` runs the fixture then the installer before the scenarios / smoke (with ITFLOW_SMOKE_REMIND=1).
  Test copies (`scripts/mit_test_copy.sh`) get HTTPS-only off (plain-http sites) and reach the main install's stand-ins at 127.0.0.1. A new
  integration gets its stand-in there in the same change; a stand-in kept only on a server is lost with it.
- Smoke tests: `cd tests/smoke && ITFLOW_PHP_LOG=/var/log/apache2/itflow-error.log npx playwright test` against the test install
  (never production; the log variable switches on 99-php-log, which otherwise skips) - after
  every upstream merge, before every "Promote to production", and after changing a page or hook in ITFlow's files.
  Report the result. New features get a test there (it must fail when the feature is broken).
- Don't modify `libs/` unless asked.
- Keep diffs against upstream minimal so release merges stay clean.

## Our deviations from upstream (re-check after every upstream merge)
- Default/release branch is `MountaineerIT-ITFLOW` instead of `master`: `functions/app.php`
  (`getRepoBranch`), `admin/update.php` (release-branch badge), `setup/index.php` and
  `scripts/setup_cli.php` (default `$repo_branch`).
- `scripts/mit_ai_wall_check.php` (the AI helper's password wall - see Rules) - ours.
- `mit_drawio/` - draw.io's web app (third-party, Apache 2.0, its LICENSE inside), vendored for the diagrams feature; change it only with
  `scripts/mit_drawio_update.sh` (never edit its files - unchanged keeps the license simple). draw.io is a registered trademark: name it only to say
  which editor is included ("built on the open-source draw.io editor"), never its logo in our materials or anything suggesting affiliation. Credits:
  README "Third-party software included in this build" (draw.io, Inter) and the editor bar's `[data-mit-drawio-credit]` link to its LICENSE.
- `scripts/mit_features.php`, `scripts/mit_feature_lib.php`, `scripts/mit_feature_map.php`, `scripts/mit_upstream_impact.php`, `MIT_FEATURES.md`
  (feature map and early warning - see Rules) - ours; `.htaccess`'s 404 line also covers MIT_FEATURES.md.
- `scripts/mit_hook_check.php` + `scripts/mit_hooks.txt`, `scripts/mit_consistency_check.php` + `functions/mit_consistency.php` +
  `cron/mit_consistency.php` (one entry in `includes/cron_jobs.php`), `scripts/mit_verify.sh` - ours (see Rules, Cross-checks).
- `DEPLOYMENT.md`, `CLAUDE.md`, `scripts/install.sh` (Debian one-line installer), `tests/smoke/` (Playwright smoke
  tests, see its README) – ours.
- `README.md`, `SECURITY.md`, `.github/ISSUE_TEMPLATE/bug_report.md` / `feature_request.md` (Oct 27, 26.10.180) - ours: this build, an
  unofficial fork (AGPL-3.0 since ITFlow 26.11.2 - was GPL-3.0; credit to ITFlow kept, source = this public repository), private reporting on our repository; ITFlow's `support.md` (forum) removed. On an
  upstream merge keep ours (take any useful change of theirs by hand); delete `support.md` again if it comes back.
  Images (26.10.181): `.github/images/` - banner.svg and webp screenshots taken on a demo install (`/var/www/itflow_demo`, database
  itflow_demo, `itflow-demo.test`, sign-in jordan@summitridge.example - fictional company, clients and techs; never screenshot real data).
- `.htaccess`: one extra line (404 for `CLAUDE.md` / `DEPLOYMENT.md` / `MIT_CHANGELOG.md`, which map our code). Keep it if upstream changes the file.
  Caching (26.12.1.3 - the user found pages slow on phones after an update): an `<IfModule mod_headers.c>` block after the security headers -
  a `?v=<digits>` .js / .css gets `public, max-age=31536000, immutable` (every tag is versioned by staticFileUrl / mitAsset), other static
  files `max-age=604800`; `/uploads/` and `/mit_drawio/` (unversioned) left out, pages untouched (PHP's no-store). Without it browsers
  guessed freshness from Last-Modified, which an update resets. Smoke: second test of `90-asset-stamps.spec.js`.
- Version stamps on scripts / styles: ITFlow does it itself since 26.11.5 (`staticFileUrl()` in functions/app.php on every tag). Our output
  filter for it (26.10.197, `mitAssetStamp` / `mitAssetStampStart`, one line in each header) was retired in 26.11.5.1 - the user's choice. Our
  own tags keep `mitAsset()`; a hook line of ours in ITFlow's files that links a file uses `staticFileUrl()` like theirs. Smoke `90-asset-stamps.spec.js`
  checks no local script / stylesheet goes without a version.
- Version and release notes: `includes/mit_version.php` + `MIT_CHANGELOG.md` (ours; `mitVersion()` / `mitChangelog()` in
  `functions/mit_common.php`). Hooks: `includes/footer.php` (admin footer shows `mitVersion()`), `admin/update.php` (since 26.11.4.1 - ITFlow's
  rebuilt page: This install's Version row shows it with "ITFlow <APP_VERSION>" under it, the branch checks name `MountaineerIT-ITFLOW`, and
  `admin/includes/mit_changelog_card.php` is required at the end of the main column).
  `includes/app_version.php` stays ITFlow's.
- Removed `.github/workflows/first-interaction.yml` (upstream's welcome bot – it points people
  to ITFlow's forum). If an upstream merge brings it back, delete it again.
- Bug and security fixes made here ahead of upstream (Oct 2026, "Phase 1" – see `git log`):
  portal contacts, saved-card charging, income/transactions XSS, API client checks, recurring
  invoices/expenses, payments, autopay, contract templates, ticket time rounding, time
  reports, quote due date (`agent/post/quote.php` add_quote_to_invoice due from the invoice date),
  invoice stock, task rows, Admin > Modules, setup_cli/restore_cli. Oct 18: `js/itflow_select.js` ties a moved select to its form
  (quote / invoice add-item rows lost the Tax choice - upstream develop), `agent/post/quote_model.php` quote_discount default. Also removed
  `agent/client_autopay.php` (unlinked, broken queries) and the `agent/custom/post.php` require of a
  missing `post/ai.php` (commit 2985b652) - if an upstream merge brings them back, check they work first.
  Oct 20 (full-program audit, 26.10.72): `js/ajax_modal.js` loads same-origin URLs only, and the ticket / mail-queue purifiers
  (`agent/ticket.php`, `agent/modals/ticket/ticket.php`, `admin/modals/mail_queue/mail_queue_message_view.php`) forbid the
  `ajax-modal` class (an emailed link could load and run another site's page); "mail is set up" also accepts
  `config_smtp_provider` (OAuth leaves the host empty: `client/login_reset.php`, `client/post.php`, `functions/user.php`
  userNotifyChange, `admin/post/users.php`, `admin/modals/user/user_form.php`, `agent/ajax.php`, `guest/guest_post.php`,
  `guest/guest_pay_invoice_stripe.php`); portal: only the primary contact changes logins (`client/post.php` edit_contact),
  `client/ticket_attachment.php` refuses internal / archived replies' files, `verifyContactTicketAccess` "Any";
  `cron/cron.php` records a job stopped with a non-zero code as Failed (parser connect error passed on);
  autopay includes Partial invoices (`cron/nightly_tasks.php`); `api/v1/clients/delete.php` uploads path.
  Audit B (Oct 20, 26.10.73): `.htaccess` security headers (nosniff, Referrer-Policy same-origin, CSP frame-ancestors 'self',
  HSTS on HTTPS); `api/v1/validate_api_key.php` also takes the key from `X-API-Key` / `Authorization: Bearer` (getallheaders
  fallback); `?api_key=` refused until 26.11.1.4, accepted again (stock ITFlow and MSP Align read that way - scenario-api-key-ways.php) (var_dump gone; a body that is not JSON = no fields, `?: []` - 26.10.191, was a 500 in the *_output.php files); trips need Financial edit and an active agent
  (`agent/post/trip.php`, `trip_model.php`); `bulk_edit_expense_client` checks each expense's current client; portal
  `client/includes/check_login.php` ends sessions of archived clients / contacts and when the portal is off;
  `client/login_microsoft.php` (portal on, contact not archived, curl timeouts, tenant hook); saved-card payment
  (`client/post.php`) under `mitLock("invoice_pay_<id>")` with the status re-read and a Stripe idempotency key; AI summary /
  document template output through `mitPurifyHtml` (`agent/ajax.php`); API asset / contact models keep only the client's own
  location / contact / network / vendor ids; `admin/post/roles.php` refuses removing admin from the last admin role;
  `cron/ticket_email_parser.php` addReply: strangers (not contact / watcher / agent) give an internal note only - no reopen,
  no attachments, text-only tech mail - and the tech mail is escaped once; `functions/security.php`
  `user_encryption_session_ciphertext ?? ''`.
  Audit C/D (26.10.73): no "ticket closed" auto-reply to a bounce (parser); `api/v1/ticket_replies/create.php` refuses closed
  tickets and statuses outside `ticketReplyStatuses`, and Resolved -> working clears ticket_resolved_at; `index.php` sends a
  portal session to /client first; `includes/filter_header.php` page >= 1 and `sort` only when the column exists
  (information_schema); API limit 1-1000 / offset >= 0, `software/read.php` ORDER BY software_id; `agent/ajax.php`
  client_duplicate_check scoped + LIKE-escaped, item reorders check the record's client; guest feedback Good/Bad only and its
  custom action before the redirect, quote notice links `/agent/quote.php`; `login.php` `$code_given` (000000 is a code);
  `uploads/.htaccess` nosniff + `script-src 'none'` (same in `backupAssertUploadsGuards`, which also removes sub-folder
  .htaccess / .user.ini after a restore and rewrites backups / tmp / mit_receipts guards); portal add_ticket keeps only the
  client's asset and a Ticket category, portal document upload takes the MIME type from finfo; root `.htaccess` 404s top-level
  `*.pdf`. `css/itflow_custom.css`: the Preferences Light / Dark swatch rules are scoped to `.itflow-theme-pick` (they also
  shrank Admin > Settings > Theme's colour cards, `label.itflow-theme-swatch`; `css/mit_theme.css` repeats the correction
  because browsers keep itflow_custom.css - it has no version in its address). Not changed (noted): logout by GET, the unlinked `admin/settings_custom_fields.php`, setup's telemetry step,
  tag / category creation rights, `Auto-Submitted` on queued mail, installer passwords in `ps`.
  Code review stage 2 (Oct 21, 26.10.95): tickets - a reply / bulk reply taking a Resolved ticket back to work clears
  ticket_resolved_at and resets the resolution SLA, edit_ticket re-applies the SLA only when the priority changed,
  `ticketMergeInto` moves the moved replies' attachments (rows + files) (all `agent/post/ticket.php`); `agent/post/task.php`
  leaves tasks with a pending / declined approval open; `ticket_export.php` client list scoped; `api/v1/tickets/update.php`
  re-applies the SLA on a priority change; `functions/logging.php` cuts text with mb_strcut; parser addTicket cuts the subject
  to 500 and attachment names to 255 (escaped once). Billing - agent saved-card payment (`agent/post/payment.php`) under
  `mitLock("invoice_pay_<id>")`, re-read, charges the balance, Stripe idempotency key; bulk payment in cents, skips
  Non-Billable / nothing owed; Paid / Partial follow total changes (`agent/post/invoice.php`, dead link_invoice_to_ticket
  removed); add_quote_to_invoice claims the quote first; force_recurring and the nightly job mark an auto-send invoice Sent
  even without email (email only with global auto-send + email_notify); nightly recurring query without the recurring_payments
  join, autopay re-reads before charging; revenue needs Financial; edit_transfer takes ids from the transfer; expense refund
  keeps the client, no unlink of an empty receipt. Clients - `agent/ajax.php` share_generate_link: types Document / File /
  Credential exactly, expiries 1/24/168/730 h, item must be the client's; `guest/guest_ajax.php` TOTP needs BINARY
  'Credential' and stops 10 min after the last logged view once the view limit is used, Stripe intent needs Stripe active and
  under its threshold, balance in cents, JSON errors (same check in `guest_pay_invoice_stripe.php`); `functions/security.php`
  apiEncryptCredentialEntry refuses an empty key (API credential create / update say so); `agent/post/contact.php`
  link_contact_to_asset same-client check, bulk mail needs client edit and a configured From address (also
  `agent/post/client.php`), bulk archive leaves a primary contact's login, anonymize redacts the raw values;
  `agent/post/asset.php` transfer log name; client overview hides credential share names without credential access. Sign-in -
  `includes/load_user_session.php` enforces "Require MFA" on every agent / admin page (only `agent/user/mfa_enforcement.php`,
  enable_mfa and logout get through); enable_mfa won't replace an existing secret; `cron/mail_queue.php` refreshes an OAuth
  token once per run; `admin/post/api_keys.php` log names; `includes/filter_header.php` custom range without dtt = open end.
  Portal / guest - expired quotes can't be accepted (`guest_view_quote.php` precedence, `guest_post.php` claim); guest
  reopen / close sync the SLA clock; `client/login_reset.php` refuses empty / unknown tokens (hash_equals), USER_PASSWORD_MIN,
  per-IP limit 10 per 10 min (logs type 'Portal Reset', GET_LOCK like login.php); `client/post.php` new-ticket mail details via
  mitPurifyHtml, close needs resolved / resolve needs unresolved with tasks done / a comment on a resolved ticket reopens it
  properly, saved card allows Partial and charges the balance, stripe_save_card only takes this login's checkout session for the
  client's own customer, portal documents / files record the portal user id; `guest_view_ticket.php` avatar path;
  `guest_download_file.php` checks the item first, quoted filename. Stage 3 (26.10.96): `agent/invoice.php` / `quote.php` /
  `recurring_invoice.php` draw the logo only when one is set (an empty name asked for the uploads/settings/ folder - 403);
  `client/login_reset.php` reads the user row with `?? 0`; `agent/user/post.php` HTTP_REFERER `?? ''`. 26.10.98: `agent/post/invoice_model.php` discounts `?? 0` (add_invoice posts no recurring_discount). 26.10.120: `admin/post/settings_company.php` deletes the old logo only when there is one (the first upload unlinked the folder). 26.10.136: `cron/update_check.php` stores at most the newest 100 pending commits, subjects cut to 200 characters, under 60 KB (ITFlow's TEXT column overflowed - "Data too long for column 'config_update_pending_commits'"). 26.10.128: `guest/guest_view_quote.php` / `guest_view_invoice.php` draw the logo only when one is set (same as the agent pages); `guest_view_invoice.php`, `client/recurring_invoices.php`, `client/unpaid_invoices.php` read the Stripe row with `?? 0` (no provider = warnings). 26.10.173: `includes/filter_footer.php` has a page step for more than 10,000 pages (production's 578,870-row audit log at 50 a page stopped with "Division by zero" - in v26.10 and upstream develop too; `scenario-pager-many-pages.php`).
  26.11.5.3: `functions/sla.php` applyTicketSla keeps a milestone's alert stage when re-stamping leaves it in place (still past due = stays 2
  and missed; a warning while the deadline is unchanged) - ITFlow reset both stages to 0, so every SLA / SLA settings / closure-day save
  (restampOpenSlaTickets) or priority change made cron/ticket_sla.php email each open breach again (beta, Nov 10). In ITFlow's master too.
  `scenario-sla-restamp.php`.
  26.11.8.6: `api/v1/read_output.php` no longer logs "Read query failed" (App Logs Error) for an empty page past the first (the query ran, offset > 0)
  - the normal end of paging: MSP Align's hourly ticket read always ends on one (production had 3,500+ such Errors). An empty first page or a missing
  id is still logged; the answer is unchanged. In ITFlow's master too. `scenario-api-paging-end.php`.
  M046 (26.10.174): installs made from ITFlow's November 2025 db.sql (production among them) have a leftover `contract_templates.company_id` int NOT NULL with no default (in that db.sql a few days, never in ITFlow's updates) - ITFlow's own Add contract template failed. M046 gives it DEFAULT 0 when it is there without one (column and values kept; other installs untouched). Smoke `83-contracts.spec.js` uses ITFlow's contracts end to end (template, contract, recurring invoice, prepaid hours).
  26.12.1 (full test, Nov 22): `agent/post/ticket.php` edit_ticket works the SLA out again only when the priority or the project changed, and keeps an
  SLA picked by hand (not the one getTicketSlaId gives) - ITFlow 26.12 re-applied it on every edit, so any edit dropped a hand-picked SLA (our
  26.10.95 fix, lost when ITFlow's file was taken); smoke: the edit step of 15. `functions/trips.php` tripDrivers and `functions/expenses.php` expensePayers
  leave disabled agents out (user_status 1; the record's own driver / payer kept). Both also in ITFlow's master.
  26.12.1.5 (Nov 25, the user found $0.00 tickets stuck in To Bill): `functions/contract_hours.php` contractHoursDraw covers a billable done ticket with
  no time to bill (none logged / rounds to 0 h) when a block of the client's covers its day - a use of 0 h with `contract_block_use_full = 1` (ITFlow skipped
  it, so it waited in Unbilled Time for good). A 0 h use not full is still ITFlow's "put back" marker (kept out of draws); contractHoursTicketUses /
  contractHoursUses count the covered ones, contractHoursRecheck sends one back (marker deleted) when time is added. In ITFlow's master too.
  `scenario-contract-zero-time.php`.
  Role crawl (Nov 22): `agent/includes/inc_all_client.php` answers a missing / 0 client_id with ITFlow's own "Nothing to see here" (as for a
  client that isn't there) - client_overview, files, document, document_edit, rack were PHP fatals; smoke: last test of 01. In ITFlow's master too.
  Client delete (Nov 23, the user's go-ahead): `clientDeleteForGood($client_id)` (functions/client.php) is the one delete behind Clients > Delete
  (`agent/post/client.php`) and `api/v1/clients/delete.php` - each carried its own shorter list and left rows behind (ticket watchers / history /
  attachments / tasks / SLA history, invoice / quote / recurring lines' history, recurring payments, document versions, DNS records, links between
  records, rack places, credits, SLA choices, access rules, portal announcements, texts ...). Tickets go through ticketDeleteForGood; every table of
  clientMergeTables() is deleted, except the company's own records that only named the client (expenses, recurring expenses, purchasing lines, import
  rules, RMM, managed instances, AI usage), which keep their row with client 0; stock is not put back (what was invoiced went out). Scenario
  `scenario-client-delete.php`. Receipts: a payment receipt's history line records the invoice's status after the payment (Paid / Partial), not
  "Sent" (`billingPaymentReceiptSend`, Add Payment's bulk receipt, invoiceBulkRun Mark Paid); `scenario-receipt-history.php`. Left as ITFlow's on
  purpose: saving Microsoft 365 / Google mail empties the SMTP / IMAP server fields - those providers always use their own fixed servers
  (cron/mail_queue.php), and old values left there once sent the token to the old server.
  26.12.12.1 (Dec 17, the user's report - a client's emailed reply showed only its "Email from" line, the rest behind •••): `agent/ticket.php`
  foldQuotes climbs from a quote's start only while nothing readable comes before it (`shownBefore`), and folds nothing when no text / picture
  precedes the quote but the parser's "Email from: ... :-" line (`writtenBefore`) - the parser wraps the whole email in one block, so climbing to
  a child of the body put the reply itself away. In ITFlow's master too. Smoke: "email replies" test of 43.
  26.12.12.4 (Dec 18, the user's report - an email's black text unreadable in Dispatch's ticket quick look in dark mode): `agent/modals/ticket/ticket.php`
  marks its two `.itflow-ticket-glance-text` boxes `prettyContent` and loads `js/pretty_content.js` (as ITFlow's other ajax modals do), so ITFlow's
  prettyContentColors runs there too. In ITFlow's master too. Smoke: dark-mode test of 94.
  These fixes carry no "Mountaineer IT" marker (they are plain bug fixes, meant to match upstream's
  eventual fix) - find them with `git log`.
  When an upstream release fixes the same thing, resolve conflicts in favour of upstream.
- Calendar (Oct 2026): `functions/mit_calendar.php` (ours) - agent colors, booking end
  times (`tickets.ticket_schedule_end`, M001), overlap conflicts. Hooks in
  `functions/ticket.php` (ticketSetSchedule/ticketCancelSchedule), `functions/app.php`
  (createiCalStr `$end`), `functions/calendar.php` (ticket items + feeds), `agent/ajax.php`
  (calendar_move), `agent/calendar.php` + `agent/js/calendar.js` (color dots in Whose, opens on me),
  `agent/modals/ticket/ticket_edit_schedule.php` + `agent/js/ticket_schedule_modal.js`
  (Tech + How long), `agent/post/ticket.php` (edit_ticket_schedule), `agent/ticket.php`
  (start - end wording), `functions.php` (require), `scripts/update_cli.php`, `setup/index.php`,
  `scripts/setup_cli.php` (run our DB updates). Re-apply them if an upstream merge drops them.
  Calendar settings (view, whose, ticked) are also saved per user in `mit_user_preferences`
  (M002) via `ajax.php?mit_calendar_state` and loaded by `agent/calendar.php` (data-saved-state).
  Each tech picks their calendar color under Account > Preferences (`agent/user/user_preferences.php`
  + `agent/user/post/profile.php`); admins can set anyone's in Admin > Users > Edit
  (`admin/modals/user/user_form.php` + `admin/post/users.php` edit_user) - one-line hooks,
  `mitCalendarColorField()` / `mitSaveAgentColor()`, saved as the `calendar.color` preference;
  `mitAgentColor()` falls back to the automatic color.
  Left behind (Oct 2026): `functions/mit_left_behind.php` + `agent/js/mit_left_behind.js` (ours, required from mit_calendar.php) -
  a sidebar list under To schedule of open tickets whose booking ended before today (`mitLeftBehindSql`), following the Whose
  picker (Everyone = everyone's) and the client; drag a row onto the calendar to book it again (calendar.js's own `drop` /
  `booked()` - rows carry the To schedule data attributes; the move keeps the booking's length), click for the quick look. Their
  old bookings get class `mit-left-behind` (dashed red) and "Left behind" in the detail (`mitLeftBehindMark`). Hooks: one line in
  `agent/calendar.php` under the calendar's card in the main column (`mitLeftBehindCard` - 26.10.147: moved from the left column;
  26.10.148: one row of tickets shows - the script sets the list's max-height to its first row, the rest scroll inside it - and the
  calendar takes the rest of the screen: `fit()` in `agent/js/mit_left_behind.js` sets `--mit-cal-h` on `#itflowCalendar` from where
  the calendar and the card sit (min 416 px, from 992 px wide, again on resize), used by the card's CSS; the hint is in the header;
  one header line when empty - `.mit-empty`, set by the script), `agent/ajax.php?mit_left_behind`, and
  `functions/calendar.php`'s tickets-source hook now calls `mitCalendarTicketItems` (left behind, then `mitProjectCalendarItems`).
  Dispatch has it as a third queue tab, "Left behind" (`mitDispatchQueue` tab `left_behind` = `mitLeftBehindSql()`, oldest booking
  first, the card shows the booked day; every agent's, following the board / client / priority filters).
  To schedule on Everyone lists every agent's unscheduled tickets with the agent named (`agent/ajax.php` calendar_unscheduled:
  user_id 0 = all assigned, `user_name`; `agent/js/calendar.js` loadUnscheduled sends `agentId()`), and `agent/calendar.php` loads
  calendar.js through `mitAsset` so browsers fetch our changes.
  "7 days" view (26.10.147): `timeGridMit7` in `agent/js/calendar.js` (views: timeGrid, duration 7 days, dateIncrement 1 day; label
  in the top-level `buttons` option - FullCalendar v7 ignores a view's buttonText; added to headerToolbar after Week; its lines carry
  a `MountaineerIT` comment for the hook check) - seven days from any day, the arrows move one day, so a booking can be dragged
  across a weekend; allowed in the saved state's view list (`functions/mit_calendar.php`, which maps its first name `mitTimeGrid7`).
  Bookings side by side (26.11.2.5, the user's choice after two tries in 26.11.2.4 - completed ones as background blocks, then open ones on
  top): `slotEventOverlap: false` in `agent/js/calendar.js` and Dispatch's day calendars (`agent/js/mit_dispatch.js`) - bookings at the same
  time, open or completed, share the column side by side, none drawn over another. No other special handling of completed bookings (ITFlow's
  own faded `itflow-cal-done`). Smoke: "side by side" test in 08.
  Own time zone (26.11.2.5, the user's choice - a tech works from Japan): `functions/mit_zones.php` (ours, required from mit_common.php). The zone
  is the timesheet one (`mit_timesheet_people.time_zone`, Account > Preferences "My time zone" - `mitUserZone` / `mitViewZone`; none = the
  company's `config_timezone`). Stored times stay company clock times; only the edges move: out - `mitZoneItems` (calendar_items, calendar_day,
  `mitDispatchItems(..., true)` from Dispatch's own request only), `mitScheduleShortText` (ticket line, Dispatch queue, helpers), quick looks
  (`mitZoneWhen` / `mitZoneWhenText`), event form + schedule window values, the move / book messages; in - `mitZoneRange` (the days asked for),
  `mitZoneMovePost` (calendar_move, every Dispatch POST), `mitZoneEventPost` (agent/post/event.php add / edit), `mitFromView` (edit_ticket_schedule,
  calendar_event_add's picked times). JS: `data-mit-zone` on #itflowCalendar / #mitDispatch -> FullCalendar `now` from Intl on that zone; Dispatch
  shows 00:00-24:00 for a shifted viewer with Admin > SLA working hours moved onto their clock (`mitZoneBusinessHours`, split at midnight), scrolled
  to the earliest. Note `mitZoneNote` (`[data-mit-zone-note]`), form hint `mitZoneFormHint` (`[data-mit-zone-hint]`). The tech's booking email:
  `mitScheduleWhenText` remembers its start / end (`$GLOBALS['mit_zone_when']`), `mitZoneAgentOpts` (one line in `functions/ticket.php`
  ticketMailSchedule's agent branch) and `mitZoneWhenFor` (helpers' mail) say it on their clock + the company's. Customer emails, invites (.ics
  carry their own zone), Outlook sync, clashes, Left behind and the week stats stay on company time. Known gap: a weekday repeat (`repeat_on`)
  picked for an event whose Tokyo day differs from the company day follows the company day. Smoke `95-time-zones.spec.js`, scenario
  `scenario-zones.php`.
  Onsite strip (26.11.8.5, the user's pick of mock-ups - "C2"): a booking whose icon is fa-car (ticket or helper, onsite) gets `data-mit-onsite`
  (eventDidMount in `agent/js/calendar.js` - blocks only, `mitStriped` - and `agent/js/mit_dispatch.js`, plus its week chips) - CSS in the style blocks of
  `agent/calendar.php` / `agent/mit_dispatch.php`: a 15 px orange (#ff9f1a) `::before` strip with Font Awesome 5's car glyph, the content pushed down.
  Smoke `68-onsite-strip.spec.js`.
  Short bookings (26.10.181): FullCalendar v7 centres a time-grid event's content, so a 30-minute block's text ran out above and below it -
  one rule in `agent/calendar.php`'s style block (`:has(> .itflow-cal-event.is-timegrid)`: top-aligned, overflow hidden); smoke: last test of 08.
  The name must start with `timeGrid`: calendar.js's eventContent / mitStriped check `view.indexOf('timeGrid') === 0` to draw
  bookings as time-grid blocks (26.10.148 - as `mitTimeGrid7` they were drawn as month's one-line items). Smoke: `08-calendar.spec.js`.
  Entries assigned to agents (26.10.115): `functions/mit_event_agents.php` (ours, required from mit_calendar.php) - ITFlow's own
  attendee agents (`calendar_event_attendees.attendee_user_id`) are the assignment; no tables. New Event from an agent's calendar
  starts with them (`mitEventDefaultAgents` - one line in `agent/modals/calendar/calendar_event_add.php`, `agent_id` sent by
  `newEvent` in `agent/js/calendar.js`); "Assigned to" beside the title in place of ITFlow's Calendar column (26.10.118 -
  `mitEventAssignField($form_attendees, $form_calendars, $form_calendar_id)`, one `if / else` around ITFlow's Calendar column in
  `agent/modals/calendar/calendar_event_form.php`; one calendar = hidden `calendar` input, several = our Calendar picker
  `[data-mit-event-calendar]`; the form then skips its own Agents box (`$mit_assign`) and labels the rest "Invite"); the quick look
  shows agents only under Assigned to and the rest as "Invited" (one block around ITFlow's Who list in
  `agent/modals/calendar/calendar_event.php`, `$mit_who`); `mitEventItemsAgents($items, $opts)` at the end of `calendarEventItems` in `functions/calendar.php` (agents, tech_color
  dot, names in the detail; on one agent's calendar an entry assigned to others is left out even for its maker - also in
  conflicts); quick look "Assigned to" (`mitEventQuickAssign` - one line in `agent/modals/calendar/calendar_event.php`, handler
  `agent/post/mit_event_agents.php` `mit_event_assign`, `mitEventSetAgents` keeps contacts / emails, cancels taken-off invited
  agents, invites newcomers when others were invited); Dispatch day view moves one-off entries in time and between agents
  (`mitDispatchItems` makes kind `event` editable, `moveEntry` in `agent/js/mit_dispatch.js`, POST `event_move` ->
  `mitDispatchEventMove`). Smoke `20-event-agents.spec.js`. Entries with agents are filled with the shown (or first) agent's color
  (26.10.116); the calendar's color only for entries with nobody on them.
  Service ticket color (26.10.116): `mitServiceCalendarItems` (functions/mit_calendar.php, last step of `mitCalendarTicketItems`) fills
  booked service tickets / helper bookings (not project ones) with `mit_settings` service_ticket_color (`mitServiceTicketColor`, default
  #0d6efd = ITFlow's Scheduled tickets source color) and puts the agent's color in `extendedProps.tech_color` (none when unassigned).
  tech_color (service and project bookings) is drawn as a bar down the left (inset box-shadow, 26.10.117 - stripes before): `data-mit-agent` + `--mit-agent` set in eventDidMount
  (`agent/js/calendar.js` - only on blocks, `mitStriped`: time grids and all-day; month view's timed items and the list keep the dot -
  and `agent/js/mit_dispatch.js`, also its week chips), CSS `[data-mit-agent]` in `agent/calendar.php` / `agent/mit_dispatch.php`. Card `admin/includes/mit_calendar_card.php` - one require at the end of `admin/settings_ticket.php`, handler
  `admin/post/mit_calendar_settings.php`. Smoke: `08-calendar.spec.js` dispatch test.
  Agent beside the time (26.10.117): `extendedProps.agent_name` (first name - `mitFirstName`; events "Bob +1") / `agent_full` (tooltip)
  from `mitServiceCalendarItems` (lead or helper; the lead's name is taken out of ITFlow's ticket detail) and `mitEventItemsAgents`
  (no longer in the event detail); `agent/js/calendar.js` eventContent puts it with the time in `.mit-cal-when` (flex, wraps under the
  time in a narrow column - CSS in `agent/calendar.php`; not on month view's one-line dayGrid items - 26.10.119), or at the front of the detail when no time is shown; in the list the dot comes before it. Dispatch shows the
  agent by column, not on the booking.
- Microsoft 365 app (Oct 2026): `functions/mit_m365.php` (ours) creates ITFlow's own app in the
  tenant (device-code sign-in as Global Admin, Graph CLI client) or takes a hand-made one, with a
  certificate instead of a secret, renewed 30 days before expiry via Graph `addKey`. Settings in
  `mit_settings` (M003). The mail OAuth secret holds the marker `mit-m365-certificate`; one-line
  hooks swap it for a signed client assertion: `functions/request.php` (httpFormPost),
  `admin/post/settings_mail.php` (token test; Connect `prompt` via `mitM365ConnectPrompt` so a
  non-admin mailbox is not sent to the consent screen), `admin/oauth_microsoft_mail_callback.php`. UI:
  `admin/includes/mit_m365_card.php` required at the top of `admin/settings_mail.php`;
  in ITFlow's tabbed settings page (26.10.177) the card's script (after DOMContentLoaded - it is printed above the tabs) moves its body
  into a section built like ITFlow's ("The app", `#section-mit-m365`) at the top of `#tab-oauth` whenever Sending or Receiving is set to
  Microsoft 365 (follows the pickers before saving and `settings:reset`), hiding ITFlow's `#section-oauth-app` (client ID / secret / tenant)
  and the redirect address in `#ms_connect_group` - "Use your own app with a client secret instead" / "Use a different app instead"
  (`[data-mit-m365-own]`) brings them back, and they show anyway for an app registered by hand ITFlow's way (`data-mit-other`). Google or
  no OAuth: the card stays on top while our app exists (Outlook calendars), hidden when there is none. Smoke: second test of `82-m365-mail-settings.spec.js`;
  handlers in `admin/post/mit_m365.php`. Re-apply the hooks if an upstream merge drops them.
  Mail goes through Microsoft Graph (not SMTP/IMAP) once the app has the Mail permissions
  (`MIT_M365_PERMISSIONS_VERSION` 2; older apps get "Update permissions" on the card). Hooks:
  `cron/mail_queue.php` (`$mit_graph = ...mitM365GraphSendReady()` skips the XOAUTH2 block,
  `mitM365GraphSendMail($mail)` before `$mail->send()`; >3 MB goes as draft + upload session),
  `cron/ticket_email_parser.php` (microsoft_oauth `$pass` skips the IMAP token when
  `mitM365GraphMailboxReady()`; `mitM365GraphMailbox(...) ?? new Mailbox(...)`), and
  `admin/post/settings_mail.php` (Test IMAP via `mitM365GraphMailboxTest`; both OAuth saves keep
  the marker via `mitM365KeepCertificateSecret`). Graph stand-ins for ImapEngine are in
  `functions/mit_m365_mailbox.php`. Also `(string)$config_smtp_host` in mail_queue's two
  sendQueueEmail calls (crashed when the SMTP host was never set). Secrets at rest (cert key,
  Outlook tokens) use `mitEncryptSecret()` (v2 key `$config_mit_secret_key` - see Review fixes).
- Outlook calendar per tech (Oct 2026, Phase 4 step 1): `functions/mit_outlook.php` (ours, required
  from mit_m365.php) - Account > Outlook calendar (`agent/user/mit_outlook.php`, handlers
  `agent/user/post/mit_outlook.php`, Microsoft returns to `agent/user/mit_outlook_callback.php`).
  Tables `mit_outlook_links` / `mit_outlook_events` (M004); refresh tokens AES-GCM encrypted with
  a key from config.php. Cron job `mit_outlook_sync` (`cron/mit_outlook_sync.php`, one entry
  added to `includes/cron_jobs.php`) pushes changed bookings every minute and checks Outlook
  for edits every 15 min (ITFlow wins). Side-nav entry in `agent/user/includes/user_side_nav.php`.
  Step 2 (26.11.3.3: all-day events come over whatever they show as - Outlook makes them Free -, kept with their show_as; only
  `MIT_OUTLOOK_BUSY_KINDS` busy / tentative / oof are clashes; all-day dates = nearest midnight, `mitOutlookAllDayDate`):
  Outlook busy times copied every 5 min into `mit_outlook_busy` (M005; also
  `mit_outlook_links.busy_refreshed_at`) by the same job. Shown as the `outlook_busy` calendar
  source - hooks in `functions/calendar.php` (calendarSources `+=`, calendarSourceItems early
  return), striped via `[data-kind="outlook_busy"]` CSS in `agent/calendar.php`; counted in
  `mitScheduleConflicts()`. Titles only for the owner; others see Busy/Tentative/Out of office.
  Techs with Outlook synced get booking emails without the .ics (`functions/ticket.php`
  ticketMailSchedule hook, `mitOutlookSyncsEmail`); busy copy skips ITFlow invites
  (iCalUId `ticket-<id>@`). Disabled users (user_status 0) are paused, archived ones removed.
  Reads of our tables fall back quietly when the database update has not run yet.
  Invite clean-up (26.12.2.2, the user's report - a moved booking left a copy at the old time): `mitOutlookRefreshBusy($token, $user_id, $tidy, &$tidied)`
  deletes ITFlow's emailed invites (`mitOutlookInviteTicket` - ticket-<id>@, ticket-<id>-helper|tech-<user>@ of this person) for bookings the sync keeps,
  and for tickets no longer booked for the person unless they are its contact / a watcher (`mitOutlookInviteWanted`); summary "N duplicates removed".
  Such invites came before Outlook was connected, while the link had an error (the invite is sent then on purpose) or as contact / watcher. ITFlow's
  `ticketHelperLeadInvite` (functions/ticket_helpers.php) got the mitOutlookSyncsEmail line too. Scenario: part 9b of `scenario-sched-outlook.php`.
  Calendar entries (Dec 9, 26.12.8.2, M072 - the user's report: an ITFlow calendar entry never reached Outlook; the user chose: entries
  assigned to the person, plus ones they made with nobody assigned; each repeat its own Outlook event): `mitOutlookEntries` (occurrences
  via ITFlow's expandRecurringEvent, MIT_OUTLOOK_ENTRY_PAST_DAYS 7 to MIT_OUTLOOK_ENTRY_AHEAD_DAYS 56, key "<event_id>-<YmdHi>") ->
  `mitOutlookEntryEvent` (UTC times; all-day = isAllDay, Free) -> `mitOutlookSyncEntries` inside mitOutlookSyncLocked (in the signature;
  add / change / put back like bookings; a copy whose occurrence is still in the window and no longer wanted is deleted, one past the window
  is only forgotten). Table `mit_outlook_entries` (user FK CASCADE, no FK to calendar_events - the row outlives the entry). Busy copy skips
  our copies and deletes ITFlow's emailed invitation (UID itflow-event-<id>@, `mitOutlookInviteEntry`) for an entry they have a copy of.
  Disconnect / forgetting the app remove them too; Account > Outlook calendar counts them (`[data-mit-outlook-entries]`). Scenario
  `scenario-outlook-entries.php`, smoke: last test of 79.
  Calendar-only app (26.10.73): Outlook sign-ins go through a second app with only User.Read + Calendars.ReadWrite
  (`mitM365ProvisionCalendar`, settings m365_cal_client_id / m365_cal_object_id, `mitM365CalendarApp`, `mitOutlookClientId`), so
  a stored tech refresh token cannot reach mail. Same tenant, same certificate (`mitMicrosoftTokenFields` signs for both client
  ids; `mitM365RenewCertificate` addKeys the calendar app first). Made from the Microsoft 365 card (purpose `calendar` in
  `admin/post/mit_m365.php` - which also refuses `create` while an app exists); making it empties every link's tokens with a
  Reconnect message. The callback warns when the Outlook account is not the agent's ITFlow email. Its grant also covers
  offline_access / openid / profile / email (`MIT_M365_CAL_SCOPES`); older calendar apps (`m365_cal_permissions_version` below
  `MIT_M365_CAL_PERMISSIONS_VERSION`) get "Update permissions" on the card (purpose `calendar_update`,
  `mitM365UpdateCalendarPermissions`). `mitUpgradeSecrets` (also ninja_*) runs daily from `cron/mit_cron_watch.php`
  (`secrets_upgraded_on`). NinjaOne live status: `agent/mit_ninjaone_ajax.php` closes the session and calls with a 5 s timeout
  (`$GLOBALS['mit_ninja_timeout']`); a failed asset create is not recorded, so the next run tries again.
  Sign in with Microsoft set up for you (Dec 6, 26.12.5.2 - the user's request): `functions/mit_m365_signin.php` (ours, required from
  mit_m365.php). Card `admin/includes/mit_m365_signin_card.php` (one require at the top of ITFlow's `admin/identity_providers.php`;
  `#mitM365SignIn[data-mit-m365-signin=offer|ready|no-app]`) runs the device-code sign-in with purpose `signin` (admin/post/mit_m365.php; Remove
  = GET `mit_m365_signin_remove`). `mitM365ProvisionSignIn` makes app MIT_M365_SIGNIN_APP_NAME (single tenant, redirects
  /login_provider.php + /client/login_microsoft.php, Graph openid / profile / email / User.Read with organization-wide consent, the main
  app's certificate - needs the main app), then `mitM365SignInProviderSave`: the first Microsoft 365 provider is taken over (keeps name /
  who / domains / required), else one is added (on, agents, the tenant's verified domains from GET /organization, not required); its secret
  = MIT_M365_CERT_SECRET sealed with identityProviderSecretSeal. One line in ITFlow's `identityProviderIdentity` passes the token request
  through `mitMicrosoftTokenFields` (which now also knows m365_signin_client_id). `mitM365RenewCertificate` puts the new certificate on the
  calendar and sign-in apps first (loop `$others`), old keys removed (m365_signin_cert_key_id). `mitM365SignInForget` (Remove, and from
  mitM365Forget) turns the provider off and not required. Portability check warns about such a provider. Scenario `scenario-m365-signin.php`
  (also proves renewal), smoke: last test of 82.
- Ticket timers in the top bar (Oct 2026): `includes/mit_timers_nav.php` + `js/mit_timers.js` (ours)
  list the browser's ticket timers (ITFlow's localStorage keys `<id>-startTime`/`-pausedTime`
  from `agent/js/ticket_time_tracking.js` - re-check if upstream changes them) with pause /
  resume / discard. Hooks: one require in `includes/top_nav.php` before the bell, and
  `agent/ajax.php?mit_timer_tickets` (ticket names, client-scoped).
- Repeats by weekday (Oct 2026): `functions/mit_recurring.php` (ours, required from mit_calendar.php)
  + `js/mit_repeat_on.js` - "the third Wednesday" / "the last Friday" (RFC 5545 BYDAY, e.g. `3WE`,
  `-1FR`) in `recurring_tickets.recurring_ticket_by_day` and `calendar_events.event_repeat_by_day`
  (M006). Hooks: `functions/ticket.php` (recurringTicketNextRun `$by_day` param + its 4 callers,
  CadenceText), `cron/nightly_tasks.php` (recurring SELECT *), `agent/post/recurring_ticket.php`
  (save / bulk next run), both recurring ticket modals and `calendar_event_form.php` (one-line
  `mitRepeatOnField`), `functions/calendar.php` (event SET, expandRecurringEvent, RepeatText,
  icsRepeatToRrule BYDAY/BYMONTH), event SELECTs with explicit columns in calendar.php,
  dashboard.php, client_overview.php (`mitEventByDayColumn()`).
- Quote pricing and images (Oct 2026): `functions/mit_quotes.php` + `js/mit_quote_pricing.js` (ours) -
  our cost, Markup / Margin % or Set price, and one image per quote line and per product (upload or
  a link - an image or a product page's og:image, fetched public-only; GD re-encodes into
  `uploads/mit_images/`). Columns `quote_items.item_cost/_price_method/_price_percent/_image` and
  `products.product_cost/...` (M007); defaults in `mit_settings` `quote_price_*` / `quote_show_images`
  (card `admin/includes/mit_quote_card.php` required at the end of `admin/settings_quote.php`,
  handler `admin/post/mit_quote_settings.php`). Hooks: `agent/quote.php` (Image / Our cost cells, add
  row multipart, profit box - a card in the side column under the Quote card since 26.11.1.8, `mitQuoteProfitBox`), `agent/modals/quote/quote_item_edit.php`, `agent/post/quote.php`
  (add/edit/copy/delete items, PDF image), `guest/guest_view_quote.php` + `guest/guest_post.php` (PDF),
  `agent/modals/product/product_add.php` / `product_edit.php`, `agent/post/product.php`,
  `agent/post/client.php` (client delete). Invoices are untouched (customer price only).
- Additional techs on tickets (Oct 2026): `functions/mit_ticket_techs.php` (ours, required from
  mit_calendar.php), table `mit_ticket_techs` (M008) - helpers beside the lead (`ticket_assigned_to`
  unchanged), each booked with the lead (follows_lead), at their own time, or not booked. UI: modal
  `agent/modals/ticket/mit_ticket_tech.php`, handlers `agent/post/mit_ticket_techs.php`, one-line
  `mitTicketTechsProp` in `agent/ticket.php` (under Assigned to). Hooks: `functions/ticket.php`
  (ticketSetSchedule `mitTicketTechsLeadMoved`, ticketCancelSchedule `mitTicketTechsLeadCancelled`),
  `functions/calendar.php` (tickets source + user feeds), `agent/ajax.php` (calendar_move kind
  `helper`, calendar_day skips `helper-<ticket>-`), `agent/js/calendar.js` (moved: helper branch),
  `agent/calendar.php` (dashed `[data-kind="helper"]` CSS), `agent/tickets.php` (Mine + assigned
  filter via `mitAssignedSql`), `functions/dashboard.php` (dashboardMyTickets), `agent/ticket_list.php`
  + `agent/ticket_kanban.php` (`mitTicketTechsListBadge`), `cron/ticket_email_parser.php` +
  `client/post.php` (`mitTicketTechsCopyMail` after the lead's reply email). Ours: helper clashes
  in `mitScheduleConflicts`, helper bookings in `mitOutlookBookings`, busy-copy skips
  `ticket-<id>-tech-<user>@` invites. A helper who becomes the lead is cleared by `mitTicketTechsTidy()`
  on read (no hooks in ITFlow's four reassign paths) and, on a booked ticket, sent the ticket's own invite (`mitTicketLeadInvite`,
  not twice within 10 min). Helpers who can't see the client get no copies or booking mails, and a client change removes them
  (`mitTicketClientMoved` -> `mitTicketTechRemove`). Customer emails stay about the lead's booking only.
- Ticket page layout (Oct 2026): `functions/mit_ticket_layout.php` + `agent/js/mit_ticket_layout.js` (ours) -
  columns (main wide / even / side wider / one / three - an extra `.mit-layout-left` column the
  script adds), box order / column / half width / start collapsed, company default (`mit_settings` ticket_layout, admins) and
  per tech (`mit_user_preferences` ticket.layout). The script moves ITFlow's own boxes in the browser,
  found by their title icon (fa-align-left, fa-sliders-h, fa-user, fa-layer-group, fa-map-marker-alt,
  fa-tasks, fa-link, fa-history), the reply form by `#replyComposer`, the rest of the main column
  wrapped as "conversation" - re-check those if upstream reworks `agent/ticket.php`. Hooks: one line
  after the layout in `agent/ticket.php` (`mitTicketLayoutHtml`), `agent/ajax.php?mit_ticket_layout`,
  `functions.php` (require). "Customize layout" is added to the ticket's ⋮ menu by the script.
  Three columns (26.11.2.2): while editing, an empty column shows "Drag boxes here" (`.mit-layout-editing .ticket-layout > :is(...):empty::before`
  - the editing class is on <body>, the column classes on .ticket-layout; the old selector wanted both on one element, so the new left
  column was invisible); widths `1fr 1.6fr 1fr` (were fixed 300 / 340 px). Smoke: the three-columns drag test in `43-layout-timers.spec.js`.
  The same script opens the reply box on "Public note" at page load (ITFlow starts it shut with nothing
  picked) - it relies on ITFlow's ids `#replyComposer`, `public_reply_type_opt1`, `#replyAudience`, `#replySubmitLabel`.
  It also adds a "Read" tick to the Description box's header: ticked, the description starts folded away for that tech
  on that ticket (`mit_user_preferences` ticket.read - ticket id -> hash of the description, newest 500; an edited
  description shows as unread again). Saved through `ajax.php?mit_ticket_layout` scope read / unread (`mitTicketReadSet`,
  client-scoped); `mitTicketLayoutHtml` passes `read` from ITFlow's `$ticket_id` / `$ticket`. A box folded by Read is not
  saved as "Start collapsed" in a layout.
  The same script stops the ticket timer when the reply form is really sent (a `submit` listener, not cancelled): it clears
  ITFlow's `<id>-startTime` / `-pausedTime` / `ticket-timer-running-<id>` keys at once - ITFlow's own reset runs 100 ms after the
  Add button's click (`agent/js/ticket_time_tracking.js`) and was lost when the page moved on sooner. A sessionStorage marker
  keeps the reloaded ticket at 0 with auto-start on (removed after ITFlow's timer script has run). The email-reply checks in
  `agent/js/mit_reply_recipients.js` run on the Add button's click in the capture phase, before ITFlow's reset, so a reply
  that is not sent keeps its time. Re-check if upstream changes the timer script or its keys.
- Procurement (Oct 2026, part 1 of 3): `functions/mit_procurement.php` (ours) - items to order
  (`mit_procurement_items`), purchase orders (`mit_purchase_orders`, `mit_po_lines`, `mit_po_tracking`,
  `mit_po_receipts`, `mit_po_history`; M009), approval when over `procurement_approval_over`
  (`mit_settings`, 0 = always), tracking links, receiving (partial, serials), PO PDF (TCPDF) and email
  (attachment in `uploads/mit_po/`). Permission: ITFlow module row `module_procurement` (M009) -
  View 1 / Edit 2 / Full 3 approves + cancels; admins Full. Pages `agent/mit_procurement.php`,
  `mit_purchase_orders.php`, `mit_purchase_order.php`, `mit_receiving.php`; modals
  `agent/modals/mit_procurement/`; handlers `agent/post/mit_procurement.php`. Hooks: one require of
  `agent/includes/mit_procurement_nav.php` in `agent/includes/side_nav.php` (before FINANCE),
  Admin > Settings > Procurement page `admin/mit_procurement_settings.php` (card
  `admin/includes/mit_procurement_card.php`, handler `admin/post/mit_procurement_settings.php`; on ITFlow's Settings
  menu / overview through `mitSettingsPages()` - see "Settings overview"), `functions.php` (require). Side-menu counts (`agent/includes/mit_procurement_nav.php`): To Order
  = waiting items, Purchase Orders = waiting for approval, Receiving = PO lines still to arrive (not POs). PO numbers are unique (M015); a PO
  needs approval when over the limit or when a line has no cost - unless approval is switched off (`procurement_approval_on`) -
  approvers are Full Procurement access + admins (roles - `mitPoApprovers`); nobody approves their own PO unless
  they are an admin (logged as self-approved) or the only approver (`mitPoMayApprove`). "Their own" = made or shaped it
  (`mitPoShapers`: created, added items, changed quantities / costs, submitted - from `mit_po_history`), and Approve carries the
  total the approver saw (refused if the PO changed since). Receiving and billing parts run under a DB lock (`mitProcLock`).
  A part's client is its ticket's client now (`MIT_PART_CLIENT_SQL`), so a ticket moved to another client takes its parts along. Draft POs can be deleted at Edit (level 2) on purpose -
  nothing was ordered yet. Daily cron job `mit_procurement_tidy` (`cron/mit_procurement_tidy.php`,
  `mitProcTidy`) cancels waiting items of deleted tickets/clients and frees parts whose invoice line went;
  a deleted ticket's unbilled stock parts go back on the shelf through `mitTicketPartsDeleting` (one line in
  `functions/ticket.php` ticketDeleteForGood, which a client delete now uses for each ticket) before the
  `mit_ticket_parts` FK cascade removes them.
  Part 2: `functions/mit_procurement_parts.php` (ours, required from mit_procurement.php), M010
  (`mit_ticket_parts`, `products.product_vendor_id`). Quote -> invoice ticks: `mitProcQuoteConvertFields` (26.12.1: a stock-tracked product starts ticked only when productOnHand is short, `[data-mit-proc-on-hand]` column; smoke 60)
  in `agent/modals/quote/quote_to_invoice.php` (+ data-modal-size="lg" on the Invoice button in
  `agent/quote.php`), `mitProcFromQuoteLine` in `agent/post/quote.php` add_quote_to_invoice loop.
  Invoice: `mitProcInvoiceMenuItem` in the `agent/invoice.php` ⋮ menu -> modal
  `agent/modals/mit_procurement/from_invoice.php`. Ticket Parts box: `mitTicketPartsCard` in
  `agent/ticket.php` (side column, above Linked; icon fa-microchip = layout box `parts`), modals
  `part.php` / `parts_bill.php`, handlers `agent/post/mit_procurement_parts.php`. From-stock parts take
  product_stock at once (billed lines have no item_product_id, so ITFlow does not take it again);
  to-order parts become procurement items (source ticket). Procurement's pages, POs and receiving follow the role's
  Procurement permission; the ticket Parts box does not - everyone on the ticket sees it, ticket edit adds parts (to order too),
  billing needs Sales edit, and PO numbers in it are links only with Procurement View. The product "Order from" field needs
  Procurement Edit. Billing > Unbilled Parts (`agent/mit_unbilled_parts.php`, Sales permission;
  side-menu link with a count in `agent/includes/mit_billing_nav.php`, one require in `agent/includes/side_nav.php` BILLING after
  Products): every part not on an invoice, by client and ticket, with Bill parts (`mitUnbilledParts` / `mitUnbilledPartsCount`, sharing `mitTicketPartsWhere` with `mitTicketParts`). Project pickers (item modal, from-invoice, quote convert) use `mitProcProjectField` - the client's open
  projects (client 0 = projects without a client), with a note when there are none; the item modal's list follows its client.
  To Bill (26.10.182, the user's choice - one menu entry, fully merged): Billing > Unbilled Parts is gone; parts not billed yet are on
  ITFlow's Unbilled Time page, called "To Bill" in both menus (`agent/includes/side_nav.php`, `client_side_nav.php` - label + badge with
  `$num_unbilled_parts` from `get_side_nav_counts.php` / `mitToBillPartsCount`) and in its two card titles. `functions/mit_to_bill.php` (ours,
  required from mit_procurement.php) + `js/mit_to_bill.js`: `mitToBillMerge` adds `mit_parts` / `mit_part_value` to ITFlow's clients (and
  parts-only clients, built like expenseUnbilledMerge's); hooks in `agent/unbilled_time.php` (merge, `$mit_to_bill` totals, To bill stat +
  Waiting longest, Parts column / cell / row attrs, Amount, `mitToBillCard` before Travel, script), `js/unbilled_time.js` update()
  (`window.mitToBillParts` - amount, "N parts" in the summary, button), `agent/post/billing.php` (`mitToBillAfter` after expenseBillWithTime in
  unbilled_invoice / unbilled_invoice_clients - the parts go on the same invoice, or alone on the draft picked / a new one; `mitToBillMerge` on
  `$by_client`; `mitToBillFlash` after the flash). Parts are billed by `mitPartsBill` (functions/mit_procurement_parts.php - the core the
  ticket's Bill parts window shares through mitTicketPartsBill): the form's tax (Each line's usual = the part's own), the ticket in each
  line's description, a note per ticket. Billing parts still needs Sales edit + Support edit (`mitToBillCanBill`); the part boxes carry
  ITFlow's data-unbilled-expense-pick / -price too, so ITFlow's script recounts on them. `agent/mit_unbilled_parts.php` redirects (?client=
  -> ?client_id=). Other ITFlow pages still say "Unbilled Time" in passing. Smoke `85-to-bill.spec.js`.
  Product vendor: `mitProductVendorField`
  appended to the product modals' pricing hook line, saved from `mitProductSave`.
  Part 3: `functions/mit_procurement_extras.php` (ours, required from mit_procurement.php), M011
  (`mit_po_receipts.asset_ids`). Receiving (`mitPoReceive` options -> `mitProcAfterReceive`): client
  lines become assets (one per unit, serial, type picked per line on `agent/mit_receiving.php`, linked
  to the ticket for ticket parts; several units named "<line> #n"), stock lines add product_stock, ticket parts get an internal note
  (never stock). An invoice line's ordered product put back on the shelf has its `item_product_id` cleared, so ITFlow's line
  delete / quantity edit can't return the stock a second time (`mitProcInvoiceLineProducts` keeps a partly received line's
  product for the rest). Quote lines keep their product (`quote_items.item_product_id`, from `mitQuoteItemSave` / copy). Billing
  parts checks every line first and writes in one transaction; part names are at most 200 characters (invoice_items.item_name).
  Bill parts needs Sales edit and Support edit.
  "Fill in each asset's details" (options[review]) sends Receiving back with `?mit_review_assets=ids&mit_review_total=n`, and
  `agent/mit_receiving.php` opens ITFlow's own `modals/asset/asset_edit.php` for each in turn (the address drops each id as its
  window opens, so ITFlow's save-and-redirect carries on with the rest; Cancel skips one).
  "Record vendor bill" on the PO (`po_action.php?action=bill`, needs Financial edit) inserts an ITFlow
  expense (`mitPoRecordBill`, PO `expense_id`). Hooks: `mitProcInvoiceSummary` + `mitProcInvoiceLineStatus`
  in `agent/invoice.php` (above the items / under each line name), `mitProcProjectCard` in
  `agent/project.php` (left column, under the tabs card).
  PO lines on a project afterwards (26.11.3.5 - the user found no way to): `mitPoSetProject` / `mitPoProjectChoices` (functions/mit_procurement_extras.php)
  - "Link to a project" on `agent/mit_purchase_order.php` (`[data-mit-po-project-btn]`, any status but cancelled) and a link per line's For cell
  (`[data-mit-po-line-project]`, `&line_id=`) open `po_action.php?action=project` (open projects the agent can reach; tick lines), handler
  `mit_po_set_project`. The line and its procurement item take the project (0 = off); another client's line refused; a line for nobody takes a
  client project's client only while nothing of it was received; a client's line can't go on a project with no client. PO history + audit.
  Scenario `scenario-procurement-project.php`, smoke `37-po-project.spec.js`.
  Undo a receipt (26.11.8.3, M062 - the user found a wrong receive could not be taken back): mit_po_receipts keeps what each receipt did (`tracked`,
  stock_product_id / stock_qty, return_product_id / return_qty / return_invoice_id / return_item_id, cleared_item_id, note_reply_id - written by a
  `$remember` closure in mitProcAfterReceive). `mitPoUndoReceipt($receipt_id)` (functions/mit_procurement_extras.php, under the receive lock, one
  transaction): assets it made deleted as ITFlow's delete_asset does (rack units, ticket_assets, credentialsForget; needs Support 3), stock taken off
  (a negative 'received' move), an invoice line's returned stock taken again (negative 'returned' with the invoice / line) and its item_product_id put
  back, ticket parts' asset_id cleared, an internal note on the ticket, received_qty down, the receipt deleted, mitPoRecalc (PO and items back to
  ordered / partial). Refused on cancelled POs; stock changes need Sales edit. Receipts before M062 (tracked 0) don't know their stock - undone with a
  reminder. UI: Receipts card on `agent/mit_purchase_order.php` (`[data-mit-po-receipts]`, Undo `[data-mit-receipt-undo]`, Procurement Edit), handler
  GET `mit_po_undo_receipt` in `agent/post/mit_procurement.php`. Scenario `scenario-procurement-undo-receipt.php`, smoke: last test of 37.
  Products API: `api/v1/products/read.php` selects `mitProductApiColumns()` (every column but our cost /
  markup) instead of `*` - two lines.
- Timesheets (Oct 2026): `functions/mit_timesheets.php` (ours) - per pay period (semi-monthly default;
  `mit_settings` timesheet_period / timesheet_anchor; weekly follows the week start), ticket time auto from ticket replies (billable by
  `ticket_billable`), hours on charge codes (`mit_charge_codes`: work / lost / leave, paid or not),
  `mit_time_entries`, `mit_timesheets` (open / submitted / returned / approved; approving copies ticket
  time and unaccounted time in as source ticket_billable/ticket_other/auto_lost, code 0 - a 0 auto_lost row on
  the first day marks a period stored this way) - M012, plus module row `module_timesheets`
  (everyone keeps their own; View 1 sees all + report, Edit 2 corrects, Full 3 approves - their own sheet too: the user chose
  (Oct 21) to keep self-approval for Full, unlike POs, so don't flag it in reviews). Pages
  `agent/mit_timesheet.php`, `agent/mit_timesheets.php`, modals `agent/modals/mit_timesheet/`, handlers
  `agent/post/mit_timesheets.php`, report `agent/reports/mit_payroll.php` (CSV summary + detail).
  Admin > Timesheets `admin/mit_timesheets.php` (tabs Settings / Charge codes / People), modals
  `admin/modals/mit_timesheets/`, handlers `admin/post/mit_timesheets.php`. Options (M013): company settings
  `mit_settings` ts_* (`mitTsSettings` - week start, approval on/off, future days, auto-lock, reminders, h:mm,
  rounding, ticket time / internal notes / billable rule (`ts_billable` all - the default - | flag | client, timesheets only, `mitTsBillableSql`), normal week, overtime day/week (weekly overtime
  falls on the day it is worked), auto lost time - unpaid unless ts_auto_lost_paid, never before the hire
  date or the login's creation);
  codes `code_roles` / `code_note_required` / `code_daily_max` / `code_closure_fill`; `mit_timesheet_people`
  (schedule, approver - who can then see, correct and approve them -, employee_id, pay_type: salaried = no
  overtime, keeps_timesheet - M015); personal `mit_user_preferences` timesheet.format / .view / .hidden_codes / .reminders.
  Closure days fill in the closure code on save / submit / approve / cron; a filled day cleared by hand keeps a
  0 row so it is not filled again. The page (Oct 2026 redesign): a week at a time, a row a day, drawn by `agent/js/mit_timesheet.js`
  from JSON built by `functions/mit_timesheet_view.php` (`mitTsViewDays`, `mitTsViewCodes`, `mitTsViewSummary`); clicking a day
  opens a side panel (times, meal answers, hours by code, notes) that saves as it is typed through `agent/mit_timesheet_ajax.php`
  (`save_day` - `mitTsCaSave` + `mitTsSaveCells` for that date, returns the day, summary, leave box, sign problems); a fixed bar
  holds the save state and Submit / Approve. The old form handler (`mit_ts_save`) is kept for submitting and signing.
  Lunch and breaks (M016): charge-code kind `break` (Lunch seeded, unpaid) - logged by people, accounted for (not
  lost) but not worked; automatic paid short breaks were added on top until 26.10.151 (now inside the logged hours - see Deep dive);
  days approved with them keep them (source `break_paid`).
  Reimbursements (M017): `functions/mit_reimbursements.php` (ours, required from mit_timesheets.php) - mileage
  (makes an ITFlow trip, rate `ts_mileage_rate` kept on the entry) and purchases (receipt in `uploads/mit_receipts/`,
  served by `agent/mit_receipt.php`; optional ticket part via `mitTicketPartSave`, which now also returns the part id)
  in `mit_reimbursements`; by date in the pay period, locked with the timesheet; approving records purchases as ITFlow
  expenses (`mitReimbRecordExpenses`, `ts_reimb_category` / `ts_reimb_account`). Box `mitReimbTicketCard` - one line in
  `agent/ticket.php` under Parts (layout box `reimburse`, fa-receipt) - modal `agent/modals/mit_reimburse/reimburse.php`,
  handlers `agent/post/mit_reimbursements.php`; payroll report columns Miles / Mileage / Purchases / Reimburse.
  Receipts open for the person, their timesheet viewers, or Financial access to the client (`mitReimbMaySeeReceipt`).
  Reply time is locked once its timesheet is submitted / approved: one guarded line in `agent/post/ticket.php` edit_ticket_reply
  (`mitTsReplyTimeGuard`), one in archive_ticket_reply, and `mitTsDeleteGuard` (one line each in `functions/ticket.php`
  ticketDeleteForGood and `agent/post/client.php` delete_client - refuses while a timed note is on a submitted sheet). Note times
  also follow `mitTsDayLock` (submitted / approved / closed = auto-locked for someone who can't correct them) and no future days.
  Days held by another submitted / approved sheet (after a pay-period change) stay locked everywhere - saves, closure fills,
  reimbursements, holidays, approve / reopen copies (`mitTsLockedDates`, `mitTsWhyDayLocked`); approving waits while an
  overlapping older sheet is submitted. A California sheet is not approved while the person has changes to acknowledge, and any
  change after signing sets the attestation aside (`mitTsCaChangedAfterSigning` - a submitted sheet goes back to the person).
  Approval stores each day's pay figures (`MIT_TS_STORED_SOURCES`: pay_rules - 1 California day / 0 not, marks a stored day -,
  overtime, double, meal_premium, rest_premium, code_id 0) and `mitTsStoredRules` reads them back in `mitTsTotals` /
  `mitTsCaDays`, so later setting / pay-type changes don't alter paid periods (days approved before 26.10.94 work out live).
  Per request `mitTsMemo` / `mitTsForget` (forgotten after every write) keep reply rows, days, ticket minutes; M029 indexes
  ticket_replies (`mit_ticket_replies_by_created`, `mit_ticket_replies_created`) for `mitTsReplyWorkRows`. Times typed past
  midnight roll by calendar day (DST-safe) in `mitTsCaParseBlocks` / `mitReplyTimesParse`.
  Pay types (`MIT_TS_PAY_TYPES` / `MIT_TS_PAY_TYPE_SHORT`): hourly, salary (no overtime, California off unless set On), contractor
  (no overtime, never California - `mitTsCaOn` returns false whatever `ca_rules` says; still keeps a timesheet, leave and auto lost
  time as set). The pay type is set in Admin > Users > New / Edit ("Employment": `mitTsPayTypeField` - one line in
  `admin/modals/user/user_form.php` after Role; `mitTsSavePayType` - one line each in `admin/post/users.php` add_user / edit_user);
  the People modal only shows it and its save leaves it alone. ITFlow's Admin > Users won't edit your own account, so an admin sets
  their own in Account > Preferences (Timesheet section, admins only - `mitTsPreferenceFields` / `mitTsSavePreferences`, audit-logged;
  smoke `19-own-employment.spec.js`, the technician side in 04). The People list shows a California badge (`mitTsCaOn`). The day panel lists auto lost time as a row with the codes
  (`[data-auto-lost]`, goes down live as codes are typed; "Lost time (auto)" chip on the day row).
  Team list totals (26.10.149): `mitTsTotals` also gives `not_clocked` (California days: ticket / code time past the typed times or on a
  day with none) and `accounted` (= worked + not_clocked, the Billable % base - `mitTsBillableShare`); `agent/mit_timesheets.php` columns
  add up to Total (Admin & work = work + unallocated + paid breaks, a "Not clocked" column taken off when anyone has some); payroll report
  "Not on a code" / "Not clocked" columns. Smoke: last test in `05-california.spec.js`.
  Times on ticket notes (M028, `functions/mit_reply_times.php` + `agent/js/mit_reply_times.js`, required from mit_timesheets.php):
  `mit_reply_times` (reply_id FK ticket_replies CASCADE, work_start / work_end as the person's clock read them). The reply box
  (`mitReplyTimesField`, one line in `agent/ticket.php` after the send buttons) asks for Date worked / Start / End whenever time is
  logged - they follow ITFlow's timer (#hours / #minutes / #seconds; end = now) until typed, typed times pause the timer and set
  the length, a missing / bad time stops the send (capture-phase click on `#ticket_add_reply`). The script also lays the footer out:
  ITFlow's timer input-group (`#hours`'s `.input-group`) moves into our time strip beside the times, its old column is removed, and
  the row gets `mit-reply-foot` (strip first, then Status `mit-status-col` and the send buttons `mit-send-col`, right, one line). Hooks in `agent/post/ticket.php`:
  add_ticket_reply `mitReplyTimesFromPost` (after the time is built; typed times win unless within a minute; a submitted /
  approved day drops the times with a warning) + `mitReplyTimesSavePending` after the INSERT; edit_ticket_reply
  `mitReplyTimesFromEdit` (only the length changed -> the start moves; moving onto / off a locked day refused) +
  `mitReplyTimesSavePending` after the UPDATE. Edit modal `mitReplyTimesEditField` (one line in
  `agent/modals/ticket/ticket_reply_edit.php`), note header `mitReplyTimesText` (one line in `agent/ticket.php`). Notes without a
  row (older, API, bulk resolve, email) end when posted. Timesheets: `mitTsReplyWorkRows` (the day worked - work_start's date,
  else mitTsLocalDate of the posting) feeds `mitTsTicketMinutesLive`, `mitTsDayTickets` and the day panel's entry list
  (`mitTsViewDays` 'entries', `mitTsDayEntryFlags`: overlap between timed entries, outside = not within a California day's clocked
  work periods); `mitTsReplyTimeGuard` uses the work date.
  Quick fix from the day panel (26.10.114): an entry's times are clickable (`entryForm` / `saveEntry` in `agent/js/mit_timesheet.js`,
  "after the one before" fills start = the previous entry's end, same length) -> `mit_timesheet_ajax.php` save_entry ->
  `mitReplyTimesQuickSet` (Support edit, the ticket's client, stays on its day, `mitReplyTimesEntryLock` = `mitTsWhyDayLocked` +
  `mitReplyTimesLocked`; writes ticket_reply_time_worked + mit_reply_times, audit log, notifies the person when someone else did it).
  Entries carry `reply_id` / `editable`. No hook in ITFlow's files.
  California non-exempt (M018): `functions/mit_ts_california.php` (ours, required from mit_timesheets.php) - per person
  `mit_timesheet_people.ca_rules` (NULL = on for hourly; People modal), from `mit_settings` ts_ca_start on (set to the day M018
  ran - earlier days and periods keep their old hours; `mitTsCaOn($user_id, $date)`). Typed start / meal / end times per day
  (`mit_ts_work_periods`, gaps = meal periods, never rounded) are the hours worked - codes and ticket time only allocate them
  (`unallocated` = paid work on no code); no auto lost time, no unpaid work codes, no auto paid breaks, break-kind codes hidden.
  Meal rules (`mitTsCaAnalyze`: 30 min by end of hour 5 / 10), the person's answer per missed/late/short meal and
  "could not take a rest break" (`mit_ts_days`) -> meal / rest premium hours (unanswered = owed); CA overtime
  (`mitTsCaOvertime`: >8/day, >12 double, >40 regular/week, 7th consecutive day). Changes to times (`mit_ts_changes`) need a
  reason from anyone but the person, who acknowledges them (`?mit_ca_acknowledge=`). Submit = signed attestation
  (`mit_ts_attestations`: statement text + version, typed name, IP, UA, breaks answer / exceptions, JSON snapshot) via the
  window `mitTsCaSignModal`; `mitTsSubmit` / approve refuse without one; withdraw / send back / reopen set it aside
  (`mitTsCaSupersede`). Hooks in mit_timesheets.php: mitTsDays, mitTsDayWorked, mitTsTotals (double, premiums), mitTsSubmit,
  mitTsWithdraw, mitTsDecide, mitTsReopen. UI: the day panel of `agent/js/mit_timesheet.js` (Work times section, same meal rules
  in JS), `agent/mit_timesheet.php` (sign window, changes box), decide modal (`mitTsCaApproverNote`), payroll report (Double time, Meal / Rest premium
  columns; detail "Work times" rows). No FKs on the M018 tables: records outlive deleted logins (keep 3 years).
  Split shifts (M022): `mit_ts_work_periods.gap_before` (NULL = meal break, 'off' = off between shifts). The day panel enters
  blocks (Start / End, any number - `blockRow` / `blocks()` in the script, posted as `times[blocks][i][start|end|gap]`, read by
  `mitTsCaParseBlocks` - same rules in the script's `read()`: in time order, a block ending before it starts runs past midnight,
  a later block before the previous end only as after midnight within 12 h, start = end refused, 24 h max, MIT_TS_CA_MAX_BLOCKS 12;
  a save without `blocks` is refused, not read as empty). An off gap of 30 min+ still counts as a meal
  period in `mitTsCaAnalyze` (off duty); `mitTsCaPeriodsText` writes " / off / " between split shifts (change history, snapshot).
  Default code for time not on a code: `mit_settings` ts_unallocated_code (`mitTsUnallocatedCode` - paid work / lost codes,
  `mitTsUnallocatedCodes`); mitTsDays moves a California day's `unallocated` onto it (`filled` code_id => minutes, also in
  `codes`, work / lost); stored on approval as source `unallocated` (code_id = the code) by `mitTsSnapshotTickets`, read back
  for approved days in `mitTsTicketMinutes`, removed with the other copies on reopen. Day row chip and payroll detail row.
  Live fills stop at the code's daily max; its note / role settings don't apply.
  Time zones (M023): `mit_timesheet_people.time_zone` (NULL = the company's `config_timezone`, which ITFlow sets for the whole
  request). `mitTsOwnZone` / `mitTsZone` / `mitTsToday` / `mitTsLocalDate` in mit_timesheets.php: a person's
  today (mitTsDays auto lost, future block, closure fill, auto-lock, reminders, CA save, view, page, default period) and the day
  their ticket replies fall on (`mitTsReplyWorkRows` reads a range 2 days wider and dates each reply, `mitTsDayTickets`,
  `mitTsReplyTimeGuard`). Set in the People modal and Account > Preferences (`mitTsZoneSelect`, `mitTsSaveZone`). Typed times are
  stored as typed (parsed in the company zone - an overnight shift on a night only one zone changes clocks is an hour off).
  Changes (M024 `mit_ts_zone_changes`, also the record of who changed it + logAudit): `mitTsSaveZone` makes a change count from now,
  or from the day after their last submitted / approved period (in the old zone); `mitTsZoneAt` gives the zone in force when a reply
  was logged, and `mitTsLocalDate` never dates a reply before the day its zone started counting (in the zone before it), so a change
  can't move ticket time into or out of a period already handed in. M024 seeds existing zones from 1970.
  Behind on timesheets (team page `agent/mit_timesheets.php`): `mitTsBehind` (ended periods not submitted in the last
  MIT_TS_BEHIND_PERIODS, from the start date, approval on) with Remind / Remind all (`mit_ts_remind` -> `mitTsRemind`:
  notification + email, sets reminded_late_at, not again within an hour); Late badge and Send back on the rows. Send back emails too.
  Cron job `mit_timesheets` (`cron/mit_timesheets.php`, entry in `includes/cron_jobs.php`, hourly: closure days
  of the period just ended, reminders - `mit_timesheets.reminded_due_at` / `reminded_late_at` -, leave earned
  when approval is off (once the period has settled: auto-lock days, else 7), leave year ends - carry-over
  worked out again for the first 60 days). A charge code belongs to one leave bank at most.
  Holidays (Oct 2026): `functions/mit_ts_holidays.php` (ours, required from mit_timesheets.php) - Admin > Timesheets > Holidays tab
  (year at a time; modal `admin/modals/mit_timesheets/holiday.php`, handlers `mit_ts_holiday_save` / `_delete` / `mit_ts_holidays_us`
  in `admin/post/mit_timesheets.php`) edits ITFlow's own `business_holidays` (Admin > SLA closure days - ITFlow there has add /
  delete / US year only). After a change: `getBusinessHolidays(true)` + ITFlow's `restampOpenSlaTickets()`, and `mitTsHolidayChanged`
  puts open timesheets right - entries on the old date with a closure-fill code and the holiday's name as the note are deleted
  (moved / removed) or renamed, and `mitTsFillClosures` fills the new date for days already gone; submitted / approved sheets
  (`mitTsHolidayLocked`) are left and counted in the message. No tables of its own.
  On the calendar as the `holidays` source (all-day, red): `mitHolidayCalendarSources` / `mitHolidayCalendarItems` in
  `functions/mit_calendar.php`, hooks in `functions/calendar.php` calendarSources (`+=`) and calendarSourceItems (early return).
  Leave balances (M014): `functions/mit_leave.php` (ours, required from mit_timesheets.php) - banks
  (`mit_leave_banks`: codes that use it up, earned per period / per hour worked / yearly / not, max, carry-over
  keep all / cap / lose, year from 1 Jan or hire anniversary, waiting days, below 0 allowed), ledger
  (`mit_leave_ledger`, unique person+bank+kind+ref for automatic rows), per-person rate / left out
  (`mit_leave_rates`), `mit_timesheet_people.hire_date`. Balance = ledger - hours on its codes. Period earnings
  added in `mitTsDecide` approve (`mitLeaveAccruePeriod`), removed in `mitTsReopen`; save checks
  `mitLeaveCheckSave`. UI: balances box on the timesheet (`mitLeaveTimesheetBox`, history modal
  `agent/modals/mit_timesheet/leave.php`), Admin > Timesheets > Leave tab (`admin/modals/mit_timesheets/leave_bank.php`)
  and People tab (`person_leave.php`: rates, adjustments, history); "<bank> left" columns in the payroll report. Hooks: one line in `functions/reports.php`
  reportCatalog (`'mit_payroll' => mitTsReportEntry()` after time_by_tech), require of
  `agent/includes/mit_timesheet_nav.php` in `agent/includes/side_nav.php` (its own TIME section, before TOOLS),
  Admin > Timesheets on ITFlow's Settings menu / overview (`mitSettingsPages()` - see "Settings overview"), Account > Preferences
  (`mitTsPreferenceFields` in `agent/user/user_preferences.php`, `mitTsSavePreferences` in
  `agent/user/post/profile.php`), `functions.php` (require).
- Dispatch (Oct 2026): `functions/mit_dispatch.php` (ours) - page `agent/mit_dispatch.php`, script
  `agent/js/mit_dispatch.js` (Day: one FullCalendar v7 timeGridDay per tech - v7 options, e.g. `slotHeaderContent`,
  and hashed class names, so style by data- attributes; Week: techs x days table with SortableJS), requests
  `agent/mit_dispatch_ajax.php` (queue, items, book, unbook, state). Queue: open tickets with no tech / with a tech
  and nothing booked. Book = `ticketChangeAssignee` + `ticketSetSchedule`; unbook = `ticketCancelSchedule`.
  The Schedule dialog also shows the ticket's title (editable), client, contact, priority, status, category and SLA (`?details=` /
  `?contacts=`); changes are saved first by `mitDispatchSaveDetails` - the same rules as ITFlow's Edit ticket,
  Change client (`change_client_ticket`, public replies become internal) and SLA forms; re-check it if those change.
  Under Contact it lists the contact's other open tickets (`?contact_tickets=`) with "Keep this one, close T-x" / "Keep T-x, close
  this one" (26.11.1.8 - were "Merge into this" / "Merge this into it"; the form opens under the row picked, its problems shown
  there - not Swal's validation line at the foot of the dialog -, Enter in the reason merges; smoke `92-dispatch-dialog.spec.js`).
  Dialog order (26.11.1.8): Title, Booking (agent, date / start / length, onsite / remote), Ticket details (client, contact, Asset +
  Other assets - ITFlow's ticket_asset_id / ticket_assets, saved by `mitDispatchSaveDetails` with `detail_assets_present` as its
  Asset form does: the client's own only, history lines; list from `mitDispatchAssets` - the contact's first -, `?assets=`; Other assets
  is ITFlow's select2 picker inside the Swal dialog), Email about this booking, then the contact's other open tickets. With the details it is one fixed size that fits the screen
  (`customClass.popup` `mit-md-schedule`, CSS in `agent/mit_dispatch.php`: min(52rem, 100dvh - 2rem), the fields scroll between the title
  and the buttons)
  (`mitDispatchMerge`: ITFlow's Merge form checks, a scheduled ticket being merged has its schedule cancelled, then ITFlow's
  own `ticketMergeInto()`, which lives in `agent/post/ticket.php` and is loaded from there - re-check if upstream moves it).
  Permission (M035, 26.10.105): ITFlow module row `module_dispatch` (Admin > Roles "Dispatch") - `mitDispatchLevel`: View 1 sees the
  board / queue / Workload / This week (`mitDispatchCan`; menu, page, GETs), Edit 2 books, moves, assigns, merges (`mitDispatchCanEdit`
  = Dispatch Edit + Support edit; every POST but `state`, item `editable`, `data-can-edit` -> the script's `canEdit` turns off dragging,
  Sortable and Move to; "View only" badge). M035 gave Dispatch Edit to every role that had Support edit; before it runs the old rule
  (Support edit) applies. Suggested: Technician View, a Dispatcher role (Client View, Support Edit, Dispatch Edit). Smoke
  `14-dispatch-role.spec.js`. Settings per agent in `mit_user_preferences` dispatch.state.
  Hooks: require of `agent/includes/mit_dispatch_nav.php` in `agent/includes/side_nav.php` (SUPPORT, after
  Recurring Tickets), `functions.php` (require), and one condition in `functions/ticket.php` ticketMailSchedule
  (`empty($GLOBALS['mit_schedule_skip_contact'])` - the "Email the contact" tick; a global rather than a new
  parameter so ITFlow's function signature stays as it is). Working hours on the board come from Admin > SLA
  (`mitDispatchBusinessHours`). Needs ticketing on and the Dispatch switch on.
  Workload view (Oct 2026): `functions/mit_dispatch_workload.php` (ours, required from mit_dispatch.php) - third view button;
  `?workload=` / POST `assign=` in `agent/mit_dispatch_ajax.php`, `renderWorkload` in the script. Per tech their open tickets as
  lead or helper, ITFlow's `ticketSlaState` counts, overdue, not scheduled, quiet (no reply of ours in 3 days, not paused), booked
  hours today / this week vs Admin > SLA working hours; flags Falling behind (breached / past due), Watch, Overloaded / Has room
  vs the team average (`mitDispatchWorkloadFlags`). Move to: unbooked = `mitDispatchAssign`, booked = the Schedule dialog.
  No tables or hooks of its own (who assigned a ticket is in ITFlow's ticket history).
  The board also shows what else is on each agent's day (`mitDispatchItems`): calendar events they organise or are invited to
  (ITFlow's `calendarEventItems` with their user_id - not movable there, click opens the event), closure days (holidays source)
  and Outlook busy times; items are drawn like the calendar page (`eventContent` with the itflow-cal-* classes: time, project
  tech dot, `extendedProps.icon` - fa-car onsite / fa-headset remote / meeting icons -, title, detail; the week chips carry the
  icon too). Clashes (`mitScheduleConflicts`) count those events as well (`mitEventConflicts`, all-day ones left out).
  Week view: the Agent column is sticky (left: 0) with solid header / name cells (`.table.mit-dispatch-week > thead|tbody > tr > th`
  beats the modern look's transparent table headings), and a day is at most 200px wide (chips cut short, full title on hover).
  "This week" card under the board (all views; `mitDispatchWeekStats`, `?week_stats=`, `renderStats` + Chart.js from ITFlow's footer):
  inbound vs closed per day (closed = COALESCE(resolved, closed)), vs last week / 4-week average, SLA met / missed for targets due
  this week (resolution also when closed this week), breached / close now, and per shown agent: assigned this week (created for
  them, or ITFlow's ticket_history "assigned the ticket to <name>") vs closed, open now, SLA missed. Week from the agent's calendar first day.
- NinjaOne RMM (Oct 2026): `functions/mit_ninjaone.php` (ours, required from `functions.php`) - replaces the user's n8n
  "NinjaOne -> ITFlow asset sync" with its rules: device -> asset by link (`mit_ninja_devices.asset_id`) or the n8n notes block
  (`[NinjaOne Sync]` / `NinjaOne Device ID:` / `UID:`), then serial in the mapped client - never by name (a same-name asset is
  kept and reported); misplaced (report | create), archived left, placeholder serials -> UID, safety brake, only sync-owned fields
  changed (`mitNinjaChanges`), orphans reported. API: client credentials, scope monitoring, `/v2/organizations`,
  `/v2/devices-detailed`, `/v2/device/{id}?expand=warranty` (warranty at most 150 a run, weekly per device). Tables M019:
  `mit_ninja_orgs` (mapping), `mit_ninja_devices` (link, status, warranty; FK assets SET NULL), `mit_ninja_runs` (report JSON).
  Settings `mit_settings` ninja_* (secret + token via `mitEncryptSecret`; `ninja_web_url` = the user's own NinjaOne address for
  buttons, `mitNinjaCleanWebUrl`). Admin > Integrations > NinjaOne `admin/mit_ninjaone.php` (tabs Settings / Mapping with n8n import
  `mitNinjaImportN8n` / Sync runs), handlers `admin/post/mit_ninjaone.php`, menu `admin/includes/mit_integrations_nav.php` (one require in
  `admin/includes/side_nav.php` INTEGRATIONS after AI Providers). Cron job
  `mit_ninjaone_sync` hourly (`cron/mit_ninjaone_sync.php`, entry in `includes/cron_jobs.php`). Buttons + live status:
  `agent/js/mit_ninjaone.js` finds asset links (`modals/asset/asset.php?...id=`) and `[data-mit-ninja-asset]`, asks
  `agent/mit_ninjaone_ajax.php?status=` (`mitNinjaAssetDevices`: Support view + client scope, status re-asked after 5 min). Hooks:
  the ticket page gets the script through `mitTicketLayoutHtml` (no extra line in agent/ticket.php); one line each in
  `agent/asset.php` and `agent/modals/asset/asset.php` (`mitNinjaAssetButton`). A test install may set `MIT_NINJA_API_BASE` in
  config.php to point at a stand-in API (never on a real one).
  26.10.121: "Run sync now" (`admin/post/mit_ninjaone.php`) does `session_write_close()` before `mitNinjaSync` and `session_start()` after
  (a long run used to hold the session lock - every other page of that person waited); the same around QuickBooks Sync now, usage
  connector Run now and Customer Thermometer Run now. Warranty lookups only for devices of mapped organizations. Unmapped
  organizations go in the report's `notes` (shown as `[data-mit-ninja-note]` with the list in a <details>), not `errors`. The
  test install's stand-in (`ninja-mock/index.php`) has `/_slow?seconds=`, `/_calls`, `/_clear`, `/_extra?on=1` (two devices with no asset);
  smoke `22-ninjaone-sync.spec.js`.
  26.10.122: the safety brake no longer throws - `mitNinjaSyncRun($preview)` plans, then writes nothing (links, remembered devices
  included) when braked or previewing, and the report keeps `new` (each would-be asset with why: client, NinjaOne ID / UID / serial
  looked for, and up to 3 same-named assets with their serial / NinjaOne ID) plus `per_org` (org + client labels, shown as "By
  organization"). "Preview" button (`mit_ninja_preview` -> `mitNinjaSync('manual', true)`, run kept as trigger_kind 'preview', which
  `mitUsageNinjaFreshSync` skips). Devices are de-duplicated by id.
  Under ITFlow's RMM Providers (Dec 12, 26.12.10.3 - the user's choice: shown there, not rebuilt as an ITFlow provider kind): no Integrations tab of its
  own (left out of `mitIntegrationPages`); `mitRmmAlsoPages()` lights the RMM Providers tab on `admin/mit_ninjaone.php` (one guarded `array_merge` in
  adminNavGroups' rmm_providers 'also', functions/settings.php); `mitNinjaRmmRow()` - one line above the table of ITFlow's `admin/rmm_providers.php`
  (rmm family only) - a "Built in" row `[data-mit-ninja-rmm]` (none / on / off): organizations mapped, assets, last sync, Open / Set up; the Integrations
  overview's RMM Providers card names NinjaOne when it is set up (`mitIntegrationCards($cards)` - ITFlow's line now passes its cards in). Smoke: last
  test of 22, 88.
- QuickBooks Online (Oct 2026, first release - steps 1-3 of the billing plan; later: usage billing on agreement lines with an
  inbound API, monthly snapshot and review, then source connectors NinjaOne / Bitwarden / Ingram Micro / Parallels / M365):
  Audit fixes (26.10.101): payments refused for any live batch entry (`mitQboTakesPayments`; hooks also in `cron/nightly_tasks.php` autopay +
  reminders loop, `client/post.php` add_payment_by_provider, `guest/guest_ajax.php` intent), `mark_invoice_sent` guarded, client delete refused
  (`mitQboGuardClientDelete` in `agent/post/client.php`, `mitQboClientLock` in `api/v1/clients/delete.php`), send re-checks status / payments and
  adopts a QuickBooks invoice a timed-out try made (DocNumber + customer + marker), voids seen by the sync (TotalAmt 0), unlink keeps payments,
  locks `qbo_sync` / `qbo_batch_<id>` on sync, remove, delete; `qbo_mapped_realm` guards a change of company; fingerprint without item_product_id.
  `functions/mit_qbo.php` (connection - Intuit OAuth 2.0 code flow, tokens via `mitEncryptSecret`, refresh under
  `mitLock('qbo_token')`; API v3 JSON, minorversion 75, `mitQboApi` / `mitQboQueryAll`; mappings; `mitQboInvoicePayload` - number
  = prefix + number (QuickBooks needs "Custom transaction numbers" on), US tax = TAX / NON lines + one TxnTaxCodeRef, discount +
  credit as one discount line) and `functions/mit_qbo_billing.php` (required from it: approvals = sha256 fingerprint of the
  invoice + lines in `mit_invoice_approvals`, "changed" when it differs - no hooks in ITFlow's edit paths for that; batches;
  locks; send; take out = void (refused while paid there) or unlink -> Draft + unapproved, the sync's payment deleted; payments
  back = one ITFlow payment per sent entry, method 'QuickBooks Online', = paid there (all of ITFlow's amount when the balance
  there is 0) less other ITFlow payments, then `updateInvoiceStatusFromPayments`). Tables M031 `mit_qbo_customers` / `_items` /
  `_tax_codes` (CASCADE), `mit_invoice_approvals`, `mit_qbo_batches`, `mit_qbo_batch_invoices` (payment_id SET NULL); settings
  `mit_settings` qbo_*. Permission: pages Sales view, approve / batch / send / take out Financial edit (`mitQboCan`). Pages
  Admin > Integrations > QuickBooks Online `admin/mit_qbo.php` (handlers `admin/post/mit_qbo.php`, Intuit returns to
  `admin/mit_qbo_callback.php` - the redirect URI), Billing > Invoice Approvals `agent/mit_invoice_approvals.php`, Billing >
  QuickBooks Batches `agent/mit_qbo_batches.php` + `agent/mit_qbo_batch.php` (handlers `agent/post/mit_qbo.php`; GET
  `mit_invoice_approve` / `mit_invoice_unapprove` with the token from the invoice strip). Menus: `admin/includes/mit_integrations_nav.php`,
  `agent/includes/mit_billing_nav.php` (shown once a client ID is saved; counts awaiting / ready). Hooks (one guarded line each):
  `agent/post/invoice.php` `mitQboGuardInvoice` in edit_invoice, mark non-billable, cancel, delete, add / edit / delete item,
  add / remove ticket, `mitQboGuardEmail` in email_invoice (quick send too); `agent/ajax.php` invoice_set_notes and item
  reorder (409 when locked); `agent/post/payment.php` `mitQboGuardPayment` add_payment / add_payment_stripe, `mitQboGuardInvoice`
  apply_credit, `mitQboGuardPaymentEdit` edit / delete / refund, bulk payment skips invoices in QuickBooks; `agent/post/ticket.php`
  add_invoice_from_ticket onto an existing invoice; `api/v1/invoice_items/create.php` (refused as not found); our
  `mitTicketPartsBill`; `cron/nightly_tasks.php` reminders + late fees skipped and recurring auto-send off while connected
  (`mitQboHandlesInvoiceMail`), same auto-send line in `agent/post/recurring_invoice.php` force; `agent/invoice.php`
  `mitQboInvoiceBar` (strip above the items; its `<style>` hides email / edit / payment buttons - the handlers refuse anyway);
  `agent/invoices.php` `mitQboResultIds($sql)` before the loop + `mitQboListBadge` by the number. Cron job `mit_qbo_sync` hourly
  (`cron/mit_qbo_sync.php`, entry in `includes/cron_jobs.php`; fails when no payment account is set). The test install has a
  stand-in at `qbo-mock/index.php` (tests/mocks/qbo; `MIT_QBO_AUTH_URL` / `_TOKEN_URL` / `_REVOKE_URL` / `_API_BASE` in its
  config.php - never on a real one); smoke `10-qbo.spec.js`. Not yet: portal / guest Stripe pay is not blocked for invoices in
  QuickBooks (turn ITFlow's Stripe off), statements still come from ITFlow.
  Already in QuickBooks (26.10.130, M038 `mit_qbo_manual`: invoice_id PK FK invoices CASCADE, marked_by / marked_at): invoices entered in
  QuickBooks by hand - the user chose "just mark it", no lookup or link, so their payments are recorded in ITFlow as usual (not locked, not
  synced). `mitQboMarkManual` (open, in scope, not in a live batch entry) / `mitQboUnmarkManual` (history + audit), `mitQboNotManualSql()`
  on the approvals page, `mitQboReadyInvoices`, `mitQboNavCounts`; approve and batch add refuse them. Buttons: invoice strip ("Already in
  QuickBooks" / Undo, `[data-mit-qbo-mark-manual]` / `[data-mit-qbo-manual]`), Invoice Approvals bulk + tab `?show=manual` (put back =
  `mit_qbo_unmark_manual_bulk`), Batches page under Add to batch (`[data-mit-qbo-mark-bulk]`); handlers at the end of `agent/post/mit_qbo.php`;
  list badge "QBO (by hand)". Smoke: last test in `10-qbo.spec.js`.
  Income accounts by category (Nov 1, 26.11.1.5, M051 - the user's request: GL per line, items made from ITFlow): `functions/mit_qbo_accounts.php`
  (ours, required from mit_qbo.php). Each invoice line's ITFlow Income category (`mitQboLineCategories`): its product's, a ticket part's product's
  (`mit_ticket_parts.invoice_item_id` - parts lines carry no product), its own (`mit_invoice_item_categories`: Edit Line picker or ticket time), else the
  invoice's. Category -> QuickBooks income account in `mit_qbo_category_accounts` (else `mit_settings` qbo_default_account). The line's item
  (`mitQboLineItem`, called from `mitQboInvoicePayload` once M051 ran): mapped product item; unmapped product -> the item with its name (inactive one
  reactivated) or one made (NonInventory for product_type 'product', else Service - never Inventory) on its category's account and mapped; no product ->
  item with the line's name, else the category's own "<category> (ITFlow)" item (made once, id kept in mit_qbo_category_accounts; changing the category's
  account moves it), else the fallback item, else "Sales (ITFlow)" on the default account (qbo_default_item). Items are made only while `qbo_create_items`
  is on (default), at send; the batch page lists them first (`mitQboBatchItemPlan`, `[data-mit-qbo-item-plan]`). A product's item follows its category (26.11.8.5, the user's request - a product's category changed in ITFlow left its item, and so the GL, on the old account): at send `mitQboLineItem`'s `$follow` moves a mapped / linked product item whose QuickBooks income account (`mitQboList` items keep `account`) differs from its category's own account (`mitQboItemSetAccount`, audit-logged); the batch page lists it first (plan type 'Move', `[data-mit-qbo-plan-move]`). Not for a category without its own account (the default) or an item two products share. Invoices already in QuickBooks keep the account they were booked to.
  QuickBooks' invoice email (26.11.8.5, the user's choice - ITFlow's own invoice emails left as they are, primary + billing): `mitQboClientEmails` = the client's billing contacts (ITFlow's Billing tick) only, else the primary contact. Scenario `scenario-qbo-billing-email.php`. Lines with no product (typed, older recurring lines) take the product of the same name (`mitQboLineProductsByName` - one unarchived product, case / spaces ignored; never written onto the line - ITFlow would move stock): `mitQboLineCategories` how 'name' (after part, before the line's own category - the user's request: changing a product's category moves every draft / unbatched line live), badge "from the product of that name", and `mitQboLinesForItems` sends them as that product (its item, `$follow`) in the payload and the batch plan.
  Expense accounts too (Nov 18, 26.11.8.6 - the user's request: a "Nonprofit discount" product with a negative price, its own category, posted to
  "Discounts given"): `mitQboIncomeAccounts()` = `mitQboLineAccountsFrom` over `MIT_QBO_LINE_ACCOUNT_TYPES` (Income, Other Income, Cost of Goods Sold,
  Expense, Other Expense - never bank / asset / liability / equity), grouped `<optgroup>`s in the tab's pickers (`[data-mit-qbo-account-group]`);
  "Discounts go to" (`mit_settings` qbo_discount_account / _name, `[data-mit-qbo-discount-account]`) -> `mitQboDiscountLine` sets DiscountAccountRef on
  the invoice's discount line (ITFlow's Discount + credit), empty = QuickBooks' default. ITFlow already allows negative product / line prices.
  Scenario `scenario-qbo-discount-account.php`.
  Settings on Admin > Integrations > QuickBooks Online > Income accounts tab (`[data-mit-qbo-accounts]`, handler `mit_qbo_save_accounts` ->
  `mitQboAccountsSave`; qbo_time_category = ticket time's category). Hooks, one line each: `mitQboLineCategoryField` in
  `agent/modals/billing/billing_item.php` (invoices, after our quote line fields), `mitQboLineCategorySave` in `agent/post/billing.php` billing_item_save,
  `mitQboTagTimeLines($invoice_id, $item_name)` after billingRecalc in `functions/billing.php` billingTimeInvoice (tags its new lines by name). The
  staff invoice page shows each line's category under it (`mitQboLineCategoryTag` from our `mitPaperLineExtras`). The stand-in (qbo-mock) now keeps
  items (POST /item, GET /item/{id}, Name / Active filters, an inactive "Old router") and income accounts (79-82, bank 90). Scenario
  `scenario-qbo-accounts.php` (every kind of line; fails without the time hook), smoke `91-qbo-accounts.spec.js`.
  26.11.1.6: a stored "(ITFlow)" / "Sales (ITFlow)" item no longer active in QuickBooks (deleted / made inactive there) is made or made active
  again by name (`active_ids` in the line context; batch send and the batch page read QuickBooks' items fresh - `mitQboList($kind, true)`).
  Invoice terms (Nov 1, 26.11.1.6, M052 - the user's request; only new invoices, the user's choice): `functions/mit_qbo_terms.php` (ours, required
  from mit_qbo.php). Every invoice sent gets a SalesTermRef (`mitQboApplyTerms`, called at the end of `mitQboInvoicePayload`): a client's own term
  (`mit_qbo_client_terms`: client_id PK FK clients CASCADE - "Terms" column of the Customers tab, `[data-mit-qbo-client-term]`, saved with
  mit_qbo_save_map; any QuickBooks term, date-driven ones too) is sent without a DueDate - QuickBooks works it out and `mitQboTermsAfterSend` (in
  `mitQboSendEntry` after the invoice is made) gives ITFlow's invoice that due date (history line, approval + batch fingerprints re-stored so it
  is not "changed since approval"; the user's choice: QuickBooks' due date wins); else the QuickBooks STANDARD term with the invoice's days (due -
  date; 0 = "Due on receipt", else "Net N" - an inactive one reactivated, a missing one made, `mitQboTermForDays`), ITFlow's DueDate sent as is.
  Stand-in: Terms 1-5 (5 = inactive Net 45, 4 = date-driven "Due on the 1st"), POST /term, invoices work DueDate out from a term. Scenario
  `scenario-qbo-terms.php`, smoke: third test of `91-qbo-accounts.spec.js`.
  Per-invoice terms (Nov 1, 26.11.1.7, M053 - the user's request: clients keep a default, an invoice can differ): `mit_qbo_invoice_terms`
  (invoice_id PK FK invoices CASCADE) over the client's term in `mitQboApplyTerms`. Picker `mitQboInvoiceTermField` in the invoice's QuickBooks
  strip (`mitQboInvoiceBar` - `[data-mit-qbo-invoice-term]`, default option "Client's: X" / "By due date: Net N", saves on change; text only
  while in a batch or without Financial edit), handler `mit_qbo_invoice_term` at the end of `agent/post/mit_qbo.php` -> `mitQboSetInvoiceTerm`
  (refused while batched; a STANDARD term moves invoice_due to date + days at once, history line; date-driven ones follow QuickBooks after the
  send). QuickBooks' terms kept a day in `mit_settings` qbo_terms_cache (`mitQboTermsCached`; every live `mitQboTerms()` refreshes it).
  Scenario: last part of `scenario-qbo-terms.php`; smoke: last test of `91-qbo-accounts.spec.js`.
  Sending a batch in steps (Dec 17, 26.12.12.1 - the user's report: about 25 invoices at once timed out - each invoice is two or three calls
  to QuickBooks of about a second, all in one request, past the proxy's limit): `mitQboBatchSend($batch_id, $after = 0, $budget = 0)` starts no
  new invoice once $budget seconds passed and returns [sent, failed, left, last entry id]; entries after `$after` only, so a failed one is not
  tried again in the same run. The batch page's form (`form[data-mit-qbo-send]`) is sent by `agent/js/mit_qbo_batch.js` a step at a time
  (POST `mit_qbo_batch_send_step` in agent/post/mit_qbo.php - JSON, 20 s, session closed, ignore_user_abort; a busy batch answers 409 and the
  page waits; a dropped answer is sent again from the last cursor - an invoice already in QuickBooks is never made twice), with a progress bar
  (`[data-mit-qbo-send-progress]`), and the last step flashes the whole run's totals before the page reloads. Without the script the button
  sends what fits in 40 s and says how many are left. The stand-in's `/_slow?ms=` delays its API answers. Scenario `scenario-qbo-batch-steps.php`,
  smoke: "a big batch" test of 10.
- Usage billing (Oct 2026, step 4 of the billing plan; step 5 = source connectors reporting through its API): `functions/mit_usage.php`
  (ours, required from `functions.php`). Tables M032: `mit_usage_lines` (a recurring invoice line billed by a count - source
  manual / api / tag, usage name `line_metric` - tag lines "tag:<id>" -, optional minimum; FK recurring_invoice_items /
  recurring_invoices CASCADE), `mit_usage_counts` (client + metric + as_of, source, note; FK clients CASCADE), `mit_usage_applied`
  (per generated invoice line: snapshot, count used, base / previous / applied qty, flags, override + reason; FK invoices,
  invoice_items CASCADE, line SET NULL). Settings `mit_settings` usage_snapshot_day (1-28) / usage_change_pct / usage_stale_days
  (card `admin/includes/mit_usage_card.php` - one require at the end of `admin/settings_invoice.php`, handler
  `admin/post/mit_usage_settings.php`). `mitUsageApply($new_invoice_id, $recurring_invoice_id)` - one guarded line each in
  `cron/nightly_tasks.php` (after "Invoice Generated from Recurring!") and `agent/post/recurring_invoice.php` force_recurring (after
  the amount update): matches the new invoice's lines to the recurring lines by item_id order (how ITFlow copies them), sets
  qty from the last count on or before `mitUsageSnapshotDate()`, recalculates, writes history, and returning true turns
  auto-send off (stays a Draft). UI: (the recurring invoice's Usage billing card is gone since 26.11.3.7 - see "Quantity from" below), `mitUsageClientCard` (one line at the end of the billing section in `agent/client_overview.php`), Billing > Usage Review
  `agent/mit_usage_review.php` (override = `mitUsageOverride`; Approve = the QuickBooks approval link), nav entry in
  `agent/includes/mit_billing_nav.php`, handlers `agent/post/mit_usage.php`. API `api/v1/mit_usage/create.php` / `read.php` - one
  line in `api/v1/enforce_api_rbac.php` (`'mit_usage' => 'module_sales'`). Cron job `mit_usage` daily 00:30 (`cron/mit_usage.php`,
  `mitUsageRecordTagCounts`; apply also counts tags when the snapshot is today). Smoke `11-usage.spec.js`.
  Connectors (step 5, 26.10.100): `functions/mit_usage_connectors.php` (required from mit_usage.php), table M033 `mit_usage_links`
  (connector bitwarden | ingram, client FK CASCADE, external id unique per connector, encrypted secret, last run). `mitUsageRunConnectors`
  runs from cron `mit_usage` (throws when any connector had a problem) and "Run now"; counts via `mitUsageRecordDaily` (one per day
  per client + metric + source; count_source ninjaone | bitwarden | ingram - `MIT_USAGE_COUNT_SOURCES`). NinjaOne: from
  `mit_ninja_devices` seen in 7 days by `mit_ninja_orgs` mapped client, `usage_ninjaone_on`. Bitwarden: per client org API key
  (`organization.<uuid>` + secret, scope api.organization, `/public/members`, status >= 0 = users, 2 = confirmed), region
  `usage_bitwarden_region`. Ingram Micro Cloud Marketplace: `usage_ingram_*` (marketplace, login, password + subscription key
  encrypted, optional base; token POST {base}/token with X-Subscription-Key, cached `usage_ingram_token`), GET /customers and
  /subscriptions?customerId=&status=active (products[].mpn / name / quantity, summed per mpn) - the real API was not reachable
  when built: confirm on the first live run. Page Admin > Integrations > Usage connectors `admin/mit_usage_connectors.php`
  (handlers `admin/post/mit_usage_connectors.php`, menu `admin/includes/mit_integrations_nav.php`). The usage card's metric box has
  a datalist from `mitUsageKnownMetrics` (Ingram names from the count note). Test install stand-in `usage-mock/index.php` (not in
  the repo; `MIT_BITWARDEN_IDENTITY_URL` / `MIT_BITWARDEN_API_URL` / `MIT_INGRAM_API_BASE` in its config.php); smoke `12-connectors.spec.js`.
  Audit fixes (26.10.101): NinjaOne counts need a sync run in 2 days (`mitUsageNinjaFreshSync`), classes `MIT_NINJA_WORKSTATION_CLASSES` /
  `MIT_NINJA_SERVER_CLASSES`, metrics workstations / servers / devices (= both) / all; `mitUsageRecordDaily` cleans the name and returns a
  problem; Ingram products keyed by the cleaned metric, rows de-duplicated by id, other customers' subscriptions skipped,
  `mitUsageIngramBaseOk` (public https, re-checked before the token call), new address needs the secrets again; `mitUsageRunConnectors`
  under `mitLock('usage_connectors')`, each connector in its own try. Usage: tag lines skip deleted / archived tags, `tag:` names refused for
  other sources, previous_qty from the live line of a still-billable invoice, `mitUsageApply` never lets a failure send the invoice.
  Counted in ITFlow's "Quantity from" (Nov 6, 26.11.3.7 - the user's choice: no review hold, the old card retired): a recurring line's quantity
  can come from a usage count - ITFlow's seat line with `item_seat_source` 'usage', filter {"metric": name}, minimum in item_seat_minimum.
  Hooks (one guarded line each): `functions/billing.php` recurringSeatSources (`+ mitUsageSeatSources()` - "Counted by an integration"),
  recurringSeatFilter (`mitUsageSeatFilter`), recurringSeatCount (`mitUsageSeatCount` = the client's latest count of that name today, null =
  none -> ITFlow keeps the quantity), recurringSeatDescribe (`mitUsageSeatDescribe` - "Bitwarden users", "Ingram Micro - <product>" via
  `mitUsageMetricLabel`), billingItemSave's filter (`seat_metric`); `agent/ajax.php` recurring_seat_count (metric + its own "none reported"
  message); `agent/modals/billing/billing_item.php` (`mitUsageSeatOption` after License seats, `mitUsageSeatField` - `[data-seat-for="usage"]
  [data-mit-usage-seat]`, a picker of the client's counts "Name (N now)" - before At least). ITFlow then refreshes, shows drift on its Seats
  card, keeps history and bills the count when the invoice is made, following the recurring invoice's own send setting. M058 moved the old
  card's lines (`mit_usage_lines`: usage names -> 'usage', contact tags -> ITFlow's 'contacts' {"tag": id}) and removed them; the old engine
  (`mitUsageApply`, Usage Review) stays for lines still there and past invoices. `api/v1/mit_usage/read.php` lists both (source 'usage'); the
  client's Usage card lists seat lines too (`mitUsageClientLines`). Scenario `scenario-usage-seats.php`; smoke 11 / 12 set lines in the Edit
  Line window.
  "Not tagged ..." (Nov 6, 26.11.3.8 - the user's request: placeholder contacts tagged so they are not billed as users): ITFlow's Users / Devices
  tag pickers in the Edit Line window also offer "Not tagged X" (`mitSeatNotTagOptions`, one line in each picker of billing_item.php - value = the
  tag id negated, `[data-mit-seat-not-tag]` optgroup); the filter keeps {"not_tag": id} (`mitSeatNotTagFilter` - one line before
  recurringSeatFilter's return), the count leaves those out (`mitSeatNotTagSql` - one line after each `$tag_sql` in recurringSeatCount),
  `mitSeatNotTagDescribe` ("Contacts not tagged X", one line in recurringSeatDescribe). Functions in functions/mit_usage.php. Scenario: part 4b of
  `scenario-usage-seats.php`; smoke 11 checks the choice.
  "Not tagged at all" (26.11.3.8 - the user's follow-up: any tag leaves a contact out): option value 'untagged' first in the same optgroup, kept as
  {"untagged": 1}; counts only contacts / devices with no unarchived tag (same three functions). Scenario and smoke 11 cover it.
- Project tickets kept apart (Oct 2026): `functions/mit_projects.php` (ours) - a ticket in a project (ITFlow's
  `ticket_project_id`) is off the Tickets board / client tab (`mitProjectTicketsShows` adds `ticket_project_id = 0` to each
  view of `agent/tickets.php` plus a "Projects" view, unless the Project filter is set), the Dispatch queue + its menu count
  and the dashboard's attention counts (`mitServiceTicketsAnd`); still in My tickets, Workload and the calendar. No SLA (open tickets only - resolved / closed tickets' SLA data is never changed):
  `mitProjectSlaOff` forces SLA 0 in `functions/sla.php` applyTicketSla, and `mitProjectSlaStart` starts a ticket's SLA from
  when it left a project (`mit_project_ticket_sla`, M020). Moves call `mitProjectTicketMoved` (one line each in
  `agent/post/ticket.php` edit_ticket_project + bulk project, `functions/project.php` projectAddTicket / projectRemoveTicket);
  cron job `mit_project_tickets` (`cron/mit_project_tickets.php`, every minute, `mitProjectTicketsSweep`) catches the API and
  project delete. Calendar: `mitProjectCalendarItems($items, $opts)` (one line in `functions/calendar.php` tickets source) - project
  color, `extendedProps.tech_color` drawn as a dot by `agent/js/calendar.js` (eventContent, 4 lines) and `agent/js/mit_dispatch.js`.
  On the calendar page project bookings belong to the Projects tick box: `agent/ajax.php` calendar_items passes
  `mit_split_projects` in `$opts` (one line), the tickets source then leaves them out and the projects source adds them
  (`mitProjectBookingItems`, one line in `functions/calendar.php` projects branch); Dispatch and calendar_day still get all.
  Settings card `admin/includes/mit_project_card.php` (one require at the end of `admin/settings_project.php`), handler
  `admin/post/mit_project_settings.php`; `mit_settings` project_tickets_apart / project_ticket_color.
- Email reply recipients (Oct 2026): `functions/mit_reply_recipients.php` + `agent/js/mit_reply_recipients.js` (ours) - the reply
  box's "Email reply" has one "To" line (ITFlow's own picker, `js/itflow_select.js`: a multi-select with data-tags, names as chips,
  group + email as search words): the contact and watchers start in it; the lead agent and helpers, the client's other
  contacts and typed addresses can be added; only those in it are emailed (contact: ITFlow's email, the rest with the
  collaborator line), logged in the ticket history. The choice is remembered per ticket where it differs from that default
  (`mit_ticket_mail_choices`, M021). Hooks: one line in `agent/ticket.php` after `#replyAudience` (`mitReplyRecipientsField`),
  and in `agent/post/ticket.php` add_ticket_reply `mitReplyRecipientsMail` replaces `ticketMailContactAndWatchers` only when
  the form posted `mit_send_to_present` (API and other senders unchanged). "Email reply" still needs a contact with an address
  (ITFlow's `$can_email_reply`). `functions.php` (require).
  Internal notes tell agents with ITFlow's own @mentions (3.5.3, `functions/ticket_mention.php`) - our "Notify" line
  (`mitInternalNotifyField` / `mitInternalNoteNotify` and its add_ticket_reply block) was removed in 26.10.196 (the user's choice).
  Kept: a reply from an active agent's own address is filed by the parser as an internal note by them, without the mismatch banner,
  reopening or "ticket updated" mails (one branch in `cron/ticket_email_parser.php` addReply). The `agent/ticket.php` hook calls
  `mitReplyRecipientsField($ticket_id, $can_email_reply)`. The script closes the To picker when focus moves into a frame (TinyMCE).
- Remembered list views (Oct 2026): `functions/mit_list_views.php` (ours) - the Tickets list keeps each agent's
  pill, filters, sort and List / Board in `mit_user_preferences` `listview.tickets` (like the calendar) and puts
  them back when Tickets is opened with none; saved only when picked on the page itself (Referer), never q / page /
  open, not in a client's ticket list. Hooks in `agent/tickets.php`: one line after `enforceUserPermission`
  (`mitListViewRestore('tickets')`, then filter_header.php runs again so sort / order / dates follow) and
  `mitListViewResetButton('tickets')` before the List / Board group (`?mit_reset_view=<csrf token>`). `functions.php` (require).
  The Reset button also carries a <style> (26.10.125) for the toolbar while ITFlow's `#bulkActionButton` shows: no wrapping / shrinking,
  Reset / List / Kanban labels hidden, and from 992 px its column takes its own width (`margin-left: auto`) with the filter before it
  giving way (`flex: 1 1 12rem`), so a narrow screen puts the toolbar on its own line. Smoke `23-bulk-toolbar.spec.js`.
- Service boards (Oct 2026, part 1): `functions/mit_boards.php` (ours) - who works a ticket (Service Desk, Tier 1, Tier 2, Sysadmin,
  Sales), apart from its category. Tables M026: `mit_boards` (one `board_is_default`, archived kept), `mit_board_members` (notify
  per member), `mit_ticket_boards` (no row = the default board - `mitBoardSql($alias)`), `mit_board_rules` (mailbox / client /
  category -> board; first match in that order, else the default). Organise only - no visibility limits. New tickets: New Ticket's
  Board picker (`mitBoardNewTicketField` beside Category in `agent/modals/ticket/ticket_add.php`; `mitBoardAfterCreate` in
  `agent/post/ticket.php` add_ticket, `mitBoardRoute` for per-asset tickets), the parser by the To / Cc / Delivered-To /
  X-Original-To addresses (`$GLOBALS['mit_board_addresses'] = mitBoardMessageAddresses($message)` in the message loop,
  `mitBoardRoute` in addTicket after applyTicketSla), and cron job `mit_boards` (`cron/mit_boards.php`, every minute,
  `mitBoardSweep`: tickets since `mit_settings` boards_since with no row - portal, API, recurring, projects). Members with notify
  on (and access to the client, never the one who moved it) get a bell + email (`mitBoardNotify`). Ticket page: Board line
  (`mitBoardTicketProp` after `mitTicketTechsProp` in `agent/ticket.php`) and "Escalate to another board" in the ⋮ menu
  (`mitBoardEscalateMenuItem`, after Move to another client) - modal `agent/modals/mit_board/board_move.php` (escalate: reason
  required -> internal note, unassign ticked), handler `agent/post/mit_boards.php` (`mitBoardMove`). Tickets list: board switcher
  with open counts (`mitBoardSwitcher` after the h3, `mitBoardTicketsFilter` after the Project filter, `mitBoardHiddenInput` in the
  form of `agent/tickets.php`; `board` remembered by `mit_list_views.php`), a board tag per row (`mitBoardListTag($id, $page_ids)` - one query per page - in
  `agent/ticket_list.php` / `ticket_kanban.php`). Admin > Settings > Boards `admin/mit_boards.php` (tabs Boards / Routing, "Place
  open tickets by category"), modal `admin/modals/mit_boards/board.php`, handlers `admin/post/mit_boards.php` (archiving moves
  its tickets to the default and drops its rules); on ITFlow's Settings menu / overview through `mitSettingsPages()`. Dispatch: board picker (All / My
  boards - the default when the agent is on one - / each; `mitDispatchBoardChoice`, saved in dispatch.state with `board_techs`),
  queue / Workload / This week filtered (`mitDispatchBoardWhere`), board tag on queue cards, Board field in the Schedule dialog
  (`detail_board` -> `mitBoardMove`), "Only the board's members" in the Agents list (a board with nobody on it shows everyone),
  side-menu count on the agent's own boards.
  Part 2 (M027): `mit_board_moves` (every landing / move - routed, created, moved, escalated, placed, archived - by
  `mitBoardLogMove`; seeded from mit_ticket_boards). Round-robin per board (`mit_boards.board_assign` / `_max` / `_hours` /
  `_last` / `_since`, `mit_board_members.member_rotation`; Auto-assign section of the board modal): `mitBoardAutoAssign` after
  `mitBoardRoute` / `mitBoardMove` when the ticket is unassigned, and `mitBoardAssignSweep` in cron `mit_boards` (tickets placed
  since it was turned on - never the backlog; ones that waited for Admin > SLA working hours). Next member in turn after
  `board_assign_last`, skipping: out of the turn, can't see the client, holding the max open on the board, leave today
  (`mit_time_entries` code_kind leave), Outlook `oof` now (`mit_outlook_busy`); board read fresh under `mitLock`. Uses ITFlow's
  `ticketChangeAssignee` with `$session_name` = "Auto-assign (<board>)" and `$session_user_id` 0 for the call (cron loads
  `load_global_settings.php` for its email). Dashboard: `mitBoardDashChoice` (?board=, saved as `mit_user_preferences`
  dashboard.board), hooks - one line each - in `agent/dashboard.php` (`mitBoardDashLinks` after $attention, `mitBoardDashPicker`
  before Period, `mitBoardDashCard` "Your boards" before Your day) and `functions/dashboard.php` (`mitBoardDashAnd()` on
  dashboardAttention's $ticket_scope, dashboardTeamWorkload and dashboardTicketTrend's $scope). Report Board Performance
  `agent/reports/mit_boards.php` (catalog line `'mit_boards' => mitBoardReportEntry()` in `functions/reports.php` reportCatalog
  before sla_by_client): per board new / moved in / escalated on / resolved / median first reply and resolve / SLA / open now;
  escalation flows; agents for one board; CSV.
  Quiet boards (Nov 25, 26.12.1.4 - the user's request: an Alerts board's automatic tickets swamped Dispatch): M071 `mit_boards.board_quiet`; switch
  "Keep off Dispatch and the dashboard counts" in `admin/modals/mit_boards/board.php` (`[data-mit-board-quiet]`, disabled on the default board - saving
  and making a board the default clear it), "Quiet" badge in the list (`[data-mit-board-quiet-badge]`). `mitBoardQuietIds` (active, never the default)
  / `mitBoardQuietSql($choice, $alias)` - " AND not on a quiet board" unless the choice is one board's id. Used by `mitDispatchBoardSql($alias, $quiet = true)`
  (dispatchQueue - all three tabs - and dispatchWeekStats; ITFlow's dispatchWorkload line passes `false`: assigned work stays), `mitDispatchNavCount`,
  `mitBoardDashAnd($alias, $quiet = true)` (dashboardAttention, dashboardTicketTrend; dashboardTeamWorkload passes `false` and its Unassigned count adds
  `mitBoardDashQuietSql()`). Not the Tickets list, bookings / calendar, Workload, reports or the API. Scenario `scenario-board-quiet.php`, smoke `49-board-quiet.spec.js`.
  Details box pickers (26.10.106): `functions/mit_ticket_picks.php` (ours, required from mit_boards.php) - Board, SLA and Category on
  the ticket page change in place with ITFlow's own quick picker (`js/quick_pick.js`) instead of a window: fields `mit_board`
  (`mitBoardMove`), `mit_sla` (as edit_ticket_sla: applyTicketSla pinned, history, audit, custom action), `mit_category` (as
  bulk_edit_ticket_category for one ticket). `mitTicketPickButton` copies quickPick()'s 'detail' markup. Hooks: one line each in
  `agent/ajax.php` quick_pick_options (`mitTicketPickOptions`, after the Support edit check) and quick_pick_set (`mitTicketPickSet`,
  after `$ticket_ids`), `agent/ticket.php` SLA and Category (`function_exists` branch before ITFlow's ajax-modal links, kept as the
  fallback), `mitBoardTicketProp`, and `js/quick_pick.js` reloads the page on `result.reload` (SLA change, board move that
  auto-assigned). Escalate (with a reason) stays in the ⋮ menu. Smoke `15-ticket-picks.spec.js`.
  Wording: ITFlow's kanban toggle on `agent/tickets.php` says "Kanban" (was "Board") and its first pill there "Active" (was "On the
  board"), so "board" on that page only means a service board - two strings; keep them if an upstream merge brings the old ones back.
  Boards by role (M034, 26.10.102): `functions/mit_board_roles.php` (ours, required from mit_boards.php) - each ITFlow role sees every
  board (no row / `limited` 0) or only the ones ticked (`mit_role_board_access`, `mit_role_boards`; FK user_roles / mit_boards
  CASCADE); admin roles and sessions without a role (cron, API) see all. Hidden from lists only, not blocked (a link still opens
  the ticket); still shown: assigned to them, helping on (mit_ticket_techs), escalated by them (mit_board_moves). `mitBoardVisibleSql`
  is appended by `mitBoardWhere` (Tickets list / kanban / client tab, Dispatch queue / Workload / week stats, menu counts), the
  switcher, dashboard (`mitBoardDashAnd`, picker, Your boards card), and one guarded line each in `functions/search.php` (tickets
  and ticket_replies groups) and `functions/client_overview.php` clientOverviewOpenTickets; calendar via `mitBoardVisibleCalendarItems`
  in `mitCalendarTicketItems`. New Ticket and the board pickers offer `mitBoardsVisible()`; Escalate / Move offer every board.
  UI: "Service boards" section (`mitBoardRoleField`) - one line in `admin/modals/role/role_add.php` / `role_edit.php` before the footer,
  saved by `mitBoardRoleSave` (one line each in `admin/post/roles.php` add_role / edit_role, only when `mit_boards_present` is
  posted); Admin > Settings > Boards shows "Seen by" (`mitBoardSeenBy`). Smoke `13-board-roles.spec.js`.
- Modern look (Oct 2026): `functions/mit_theme.php`, `css/mit_theme.css`, `js/mit_theme.js`, `css/fonts/inter/` (Inter,
  OFL - from @fontsource-variable/inter, latin + latin-ext) - ours. Colours, type and spacing over ITFlow's own styles, no markup
  changes: slate sidebar with a blue active pill, white top bar (the script switches ITFlow's `.app-header` `data-bs-theme="dark"`
  to light), grey rounded `.card` panels with white boxes inside, table rows striped (`--mit-row-alt`) with a line between them (`--mit-row-line`, 26.10.123), tick boxes / radios with a darker border (`--mit-check-border`, 26.10.124), `.itflow-dash-rail` counts as pastel icon tiles, small-caps
  table headings, tinted badges (inline-coloured statuses / tags get `--mit-tone` + `.mit-tone` from the script), charts redrawn
  in Inter. Agent / admin / account / report pages only (not the portal, guest pages or login), light and dark (every colour
  is a `--mit-*` variable, set again under `[data-bs-theme="dark"]`; ITFlow's `--itflow-accent` / `--bs-success` ... are set
  from them, which is also how its charts - js/dashboard.js, client_overview.js, reports.js - get the palette). The accent
  follows the company theme (`config_theme` -> ITFlow's `body.theme-<colour>`): one generated line per colour (and per colour in
  dark mode) sets `--mit-accent`, `--mit-on-accent` (dark on yellow), `--mit-link` + `--bs-link-color-rgb` / `--bs-primary-rgb`
  (Bootstrap colours links from the -rgb triple); blue keeps #2f6fde. Keep that list in step with ITFlow's theme colours
  (`admin/settings_theme.php`). Per agent:
  `mit_user_preferences` ui.look (modern - the default - | classic). Hooks: one line in `includes/header.php` after
  itflow_custom.css (`mitThemeHead()` - which also loads `js/mit_time_inputs.js` for every look: a time field's clock icon puts in
  the time now - the icon gets `pointer-events: none`, a click near the right edge is ours; rounded to the field's step -, and typing
  a time into an empty time / datetime-local field fills AM / PM from now once the minutes are in (keys followed per segment the way
  Chrome takes them, date segments in the Intl order, nothing on a 24-hour clock); a click alone fills nothing; smoke tests empty
  time fields with helpers.js `clearTime`), `mitThemePreferenceField` in `agent/user/user_preferences.php`, `mitThemeSavePreference`
  in `agent/user/post/profile.php`, `functions.php` (require). Selectors to re-check after an upstream restyle: `.app-header`,
  `.app-sidebar .nav-link.active`, `.card-header.bg-dark`, `.itflow-dash-rail*` (items with `.itflow-dash-rail-label` get the
  one-line tile; others, like the client overview's Financial strip `.itflow-ov-stats`, stay stacked), `.itflow-client-switcher`, `btn-outline-dark`
  / `-info` reply-type toggles.
  Logo on its own (26.10.120, every look): `mitBrandLogoOnly` / `mitBrandLogoField` / `mitBrandLogoSave` in `functions/mit_theme.php`,
  `mit_settings` brand_logo_only - one line after ITFlow's Logo section in `admin/settings_company.php` (26.10.184: two sections of
  ITFlow's settings page of their own, built with its settingsSectionStart / settingsInput / settingsSwitch - "Logo on ITFlow's screens" `#section-mit-app-logo`
  with a dark preview tile, "In the side menu" `#section-mit-side-menu-logo`; inside ITFlow's Logo row they pushed its preview off centre), one in `admin/post/settings_company.php`
  edit_company, and in `agent/includes/side_nav.php` `$mit_logo_only` (the logo tile gets `data-mit-logo-only` + an inline style to take
  the width, the name span is left out). Smoke `21-brand-logo.spec.js`.
  26.10.134: `mitBrandLogoAttrs()` now writes those attributes (the side_nav line calls it) and adds `data-mit-logo-plain` + an inline
  style with no tile when `mit_settings` brand_logo_plain is on ("No light tile behind the logo"; on the sign-in page via
  `css/mit_login_plain.css`, loaded by `mitLoginHead` - login.php's CSP refuses inline styles). A second logo for ITFlow's screens
  (`mitBrandAppLogo`, `mit_settings` brand_app_logo = a random-named JPG / PNG in uploads/settings/, checked with getimagesize; uploaded /
  removed in `mitBrandLogoField` / `mitBrandAppLogoSave`): `mitBrandScreenLogo($company_logo)` - one guarded line each in
  `agent/includes/side_nav.php` ($brand_logo) and `login.php` (after $company_logo). The company logo stays ITFlow's for quotes,
  invoices, POs, PDFs, guest pages and the light pages - client portal, MFA set-up (`agent/user/mfa_enforcement.php` has no dark style).
  A login's copy buttons (every look; the user chose 1em for all three - first pushed with the password one at 1.6em, kept as 26.11.1.8): one `<style>` in
  `mitThemeHead()` sets ITFlow's username (`.itflow-credential-user + .itflow-copy`), password (`.itflow-credential-pw .itflow-credential-copy`)
  and link (`.itflow-copy.clipboardjs[title="Copy link"]`) copy buttons from functions/credential.php to 1em (its copy buttons are .8em);
  smoke `93-credential-copy.spec.js`.
  Quick looks fit the screen (26.11.2.3, every look - the user's request): the ticket (`.modal-body.itflow-ticket-glance`, agent/modals/ticket/ticket.php)
  and calendar-entry (`.modal-header .itflow-cal-tile`, calendar_event.php) quick looks get Bootstrap's scrollable-dialog rules from `mitThemeHead()`
  (dialog height = screen less margins, content max-height 100%, body scrolls) - keyed with :has on ITFlow's markup, as ajax_modal.js builds the
  dialog without a scrollable class. Other ajax modals untouched (a <form> around the body, or dropdowns, would break). Smoke `94-quick-look-fit.spec.js`.
  Emails' own colours in dark mode (26.12.7.2, every look - the user's report: Outlook mail black on the dark card): `js/mit_dark_content.js`
  (loaded by `mitThemeHead()`) - inside `div.prettyContent`, an element with an inline / `<font>` colour whose contrast with the background behind
  it is under 3 gets `var(--bs-body-color)` (links `--bs-link-color`), old value kept in `data-mit-dark-color` and put back in light mode; a background
  the content set itself (a white signature table) is left. Re-run on theme change and `shown.bs.modal`; `window.mitDarkContent(root)`. Smoke `59-dark-email.spec.js`.
  Folding menu sections (26.10.187, every look): `js/mit_nav_sections.js` (loaded by `mitThemeHead()` in the head, not deferred - 26.10.188: a
  MutationObserver folds items as the menu is parsed, so they never flash open; smoke checks every frame; no new line in ITFlow's files) turns
  each `.app-sidebar li.nav-header` into a button that hides the `li` items after it up to the next heading; folds kept in localStorage
  `mit.nav.folded` per menu (agent / admin / client); the section holding `.nav-link.active` always shows. Enter / Space toggle (the keydown
  stops propagating - ITFlow turns Enter on a focused element into a click further up, which folded it straight back). Smoke `87-nav-sections.spec.js`.
  Sign-in screens (for everyone, not per agent): `css/mit_login.css` + `css/mit_login_nodes.svg` (a file - login.php sends
  `Content-Security-Policy: default-src 'self'`, which refuses data: images), loaded by `mitLoginHead()` - one line after
  itflow_custom.css in `login.php` and `client/login_reset.php`. Only `.login-box` / the "Powered by" line are lifted over the
  backdrop - AdminLTE's `.skip-links` must stay as they are (hidden until tabbed to).
  Quotes / invoices / recurring invoices as a document: CSS only, keyed on the card around ITFlow's `table#items`
  (`.card:has(> .card-body table#items)`, `#items`, the `.row.bg-light` To / Bill To block, the totals `.table:has(tr.h5)`) -
  re-check if upstream reworks those pages (upstream develop rebuilds them as one shared page). `js/mit_theme.js` hides an
  `img[alt="Company logo"]` that failed to load (ITFlow's `file_exists` there is true for the folder when no logo is set).
  Client tiles and header line (`functions/mit_client_tiles.php`, modern look only): `mitClientTiles('assets'|'licenses'|'tickets',
  $client_id)` - one line each before the main card in `agent/assets.php`, `agent/software.php`, `agent/tickets.php` (only with
  `$client_url`); tiles link to ITFlow's own filters (expire_days, show=overdue / unassigned / closed). `mitClientHeadMeta()` -
  one line after `tagPills` in `agent/includes/inc_client_top_head.php` (primary contact, phone, email, website from
  inc_all_client.php's variables).
- Cron health (Oct 2026): `functions/mit_cron_health.php` (ours) reads ITFlow's own `cron_jobs` / `config_cron_last_dispatch_at`
  (`mitCronProblems`: not running > 5 min, switched off, a job Failed, stuck Running > 2 h, or late - interval jobs past two
  intervals (min +10 min), daily ones past 26 h). Shown as a warning next to the bell for admins (`includes/mit_cron_nav.php`,
  one require in `includes/top_nav.php` after the timers); emailed by cron job `mit_cron_watch` (`cron/mit_cron_watch.php`,
  entry in `includes/cron_jobs.php`, every 5 min: new / daily reminder / fixed, state in `mit_settings` cron_alert_state;
  cron_alert_email, cron_alert_to - empty = active admins); `/mit_health.php?key=` (ours, web root, `cron_health_key`) answers
  200 OK / 503 PROBLEM for an outside uptime monitor - the only alert when cron itself stops. Settings card
  `admin/includes/mit_cron_card.php` (one require at the end of `admin/cron.php`), handlers `admin/post/mit_cron_health.php`.
- Audit fixes (Oct 20, 26.10.72) in our code: Graph mail listing pages on past flagged mail and fails the job on errors
  other than throttling (`functions/mit_m365_mailbox.php`); `api/v1/clients/delete.php` puts ticket parts back (now through
  clientDeleteForGood -> ticketDeleteForGood); reimbursed purchases keep their expense in step
  (`mitReimbSyncExpense`, delete removes it) and become expenses from cron when approval is off (`mitReimbRecordEnded`);
  `mitLock` / `mitUnlock` (mit_common) around timesheet decide / reopen, PO create / add items, vendor bill, receiving and
  billing parts (`mitProcLock` now refuses when busy); NinjaOne: an asset deleted in ITFlow is reported, not re-created
  (`deleted`), misplaced devices keep their link, unknown offline = NULL; Outlook keeps events of bookings older than the
  window; cron health reports never-run jobs (`cron_never_ran_<job>` in mit_settings) and the M365 certificate (renew error /
  < 14 days); M025 renumbers duplicate PO numbers and adds the unique key M015 skipped; restores run ITFlow's database
  updates before ours (`mitRestoreItflowUpdates`); the schedule modal checks the new lead first and cancels the old lead's
  invite only after the reassign; our cron mails use `mitMailFrom()` (globals are escaped by nightly_tasks);
  `scripts/install.sh` runs setup before enabling the site, keeps `https_only` with `--ssl none` (mod_remoteip for private
  proxies, `SetEnvIf X-Forwarded-Proto`).
  Audit B (26.10.73), ours: sign-ins end when the password or MFA changes (MFA only since 26.11.3.1 - ITFlow does passwords) - `mitSessionStamp` / `mitSessionCheck` /
  `mitSessionRestamp` (mit_common; a fingerprint of `user_password` + `user_token` in `$_SESSION['mit_session_stamp']`, owner
  user id + agent / portal in `mit_session_stamp_owner` - another account signing in re-stamps, no table), hooks in `includes/load_user_session.php`, `client/includes/check_login.php`, `functions/user.php` userSetPassword /
  userResetMfa, `agent/user/post/profile.php` (MFA on), `client/post.php` (own password). Portal Entra sign-in is tied to the
  client's Microsoft 365 organization (`mitPortalEntraTenant` / `mitPortalEntraTenantOk`, `mit_settings`
  portal_entra_tenant_<client>, first sign-in records it - delete the row to change it). Moving a ticket to another client
  (`change_client_ticket`, `mitDispatchSaveDetails`) calls `mitTicketClientMoved` (remembered recipients go, watchers who are
  not agents or the new client's contacts go). Schedule conflicts show "Another booking (a client you can't see)"
  (`mitConflictWhat`); the schedule modal lists only agents who can see the client. `mitReimbTripLocked` stops trips made by
  reimbursements being changed in Trips.
  Audit D (26.10.73), ours: reimbursement amounts are plain money up to 1,000,000 and receipts up to 20 MB, the receipts
  folder's deny file is written whenever missing; Receiving lists only POs whose every client the agent can see
  (`mitPoScopeSql`); the list-view Reset link has its own token (`mitListViewResetToken`); Outlook busy copy keeps the old
  copy when there are more than 20 pages; certificate renewal removes the old key from both apps (`m365_cert_key_id` /
  `m365_cal_cert_key_id`, best effort). Smoke: the Remind step needs `ITFLOW_SMOKE_REMIND=1`.
- Roles audit (Oct 21, 26.10.103): every feature checked against ITFlow roles (module levels, client limits, menus, API) by
  review and a sign-in crawl as admin / Technician / Accountant / no-access / view-only / full non-admin / client-limited users.
  Other agents are picked, handed or told about tickets only when their role can: `mitAgentSupportLevel` / `mitAgentCanWorkTicket`
  (functions/mit_ticket_techs.php - Support edit to work, view to be told) in round-robin and board notices, the Notify list,
  helpers, Dispatch's agents, and the parser (an agent who can't work the client's tickets mails in as a stranger). Boards by role
  also on the calendar's To schedule / Left behind lists, client tiles, client overview counts (two lines in
  `functions/client_overview.php`, one in `agent/ajax.php` calendar_unscheduled) and Dispatch's contact list; New Ticket refuses a
  hidden board; Dispatch's dialog keeps a ticket's hidden board as its choice (it moved them before). Receiving's assets / notes
  need Support edit and its stock Sales edit (`mitProcReceiveOptions`); a ticket moved to another client takes its waiting parts
  and unreceived PO lines (`mitProcTicketClientMoved`, from `mitTicketClientMoved`); PO approval notices / names only to approvers
  who can see every client on the PO (`mitPoApproversFor`); Send to procurement needs Sales; invoice links need Sales;
  QuickBooks batch totals count visible clients only; portal pay checks QuickBooks after the invoice's owner. Timesheets: the
  person picker lists only people who may be opened; a per-person approver can be any active agent; changing a reimbursement no
  longer needs Support (same rule as removing); hours changed by someone else notify the person (once an hour). Reports and the
  API are not filtered by board (documented in mit_board_roles.php). Smoke: picker test in `04-permissions.spec.js`.
- Customer Thermometer (Oct 22, 26.10.112): `functions/mit_ct.php` (ours, required from `functions.php`) - a survey per resolved ticket.
  Table M036 `mit_ct_surveys` (one per ticket - UNIQUE ticket_id, FK tickets SET NULL so a deleted ticket keeps its review -,
  blast id, temperature 1 Gold / 2 Green / 3 Yellow / 4 Red, comment, responded_at, raw response); settings `mit_settings` ct_* (API
  key via mitEncryptSecret, thermometer, recipient list, boards, start, enabled, ct_choices cache, ct_last_sample). API
  `https://app.customerthermometer.com/api.php?getMethod=...&apiKey=...` (GET): getThermometers / getRecipientLists (pickers),
  sendEmail (thermometerID, listID, emailAddress, names, companyName, custom1 tech, custom2 ticket number, custom3 subject; no
  blastID = a one-person blast whose id is returned and kept), getBlastResults / getComments (XML whose element names are not
  published - read generically by `mitCtXmlRecords` / `mitCtField`; responses matched by blast id, else custom2). Cron job
  `mit_customer_thermometer` every 5 min (`cron/mit_customer_thermometer.php`, `mitCtRun`: up to 25 sends, responses every 15 min):
  tickets resolved (or closed unresolved) on / after ct_start, on a ticked board (`mitBoardSql`), contact with email, no survey yet
  - every ticket (no per-contact limit, user's choice). Score = Happiness (Gold + Green share). UI: Admin > Integrations > Customer
  Thermometer `admin/mit_customer_thermometer.php` (handlers `admin/post/mit_customer_thermometer.php`, menu
  `admin/includes/mit_integrations_nav.php`), reviews list `agent/mit_ct_reviews.php` (Support view, client-scoped), hooks - one line
  each - `mitCtDashCard` in `agent/dashboard.php` (after mitBoardDashCard, last 90 days) and `mitCtClientCard` in
  `agent/client_overview.php` (before Technical, last 12 months + the newest `MIT_CT_CLIENT_COMMENTS` comments, then an "All N comments" link
  `[data-mit-ct-more]` - 26.10.129). The reviews page has a client picker (`[data-mit-ct-client-pick]`, clients with responses, 26.10.129). Ticket history gets "survey sent" / "rated".
  Development mode: surveys go to the test inbox (sendEmail is a GET - the read-only gate would let it by).
  26.10.194: getBlastResults / getComments return at most 200 (the newest) - `mitCtFetchRange` reads fromDate / toDate a week at a time,
  a full week again a day at a time (`MIT_CT_API_LIMIT`). A sendEmail answer of 0 (credits, limit, unsubscribed) keeps that survey as
  failed and stops the run; `mitCtRetryFailed` ("Send the refused ones again", `[data-mit-ct-refused]`, handler `mit_ct_retry`) deletes
  failed rows so they are due again. The stand-in has `/_credits?on=0|1`, `date=` on /_respond and the 200 / date window; scenario
  `scenario-ct-responses.php`. Test install stand-in
  `ct-mock/index.php` (tests/mocks/ct; `MIT_CT_API_BASE` in its config.php); smoke `18-customer-thermometer.spec.js`.
- MSP Align, read only (Oct 25, 26.10.131): `functions/mit_align.php` (ours, required from `functions.php`) - the user's own self-hosted
  vCIO toolkit (github.com/MSP-ALIGN/MSP-ALIGN, API docs `docs/API.md` there, read at 2.25.0). MSP Align keeps ITFlow's ids on what it
  pulls from ITFlow (`psa_id` on clients / licenses, `psa_asset_id` on devices - text, the old `itflow_*` aliases are numbers), so no mapping
  screen. GET only on `<address>/api/v1` with `Authorization: Bearer msa_...` (`mitAlignCall` via `mitHttp`; 403 = scope missing ->
  that part skipped and its rows left; 429 waits). Hourly cron job `mit_align_sync` (`cron/mit_align_sync.php`, entry in
  `includes/cron_jobs.php`) / "Sync now" -> `mitAlignSync` under `mitLock('align_sync')`: GET /clients (all pages, include_excluded) then per
  matched client /clients/{id} (summary: devices total / healthy, alignment, next_meeting) and /clients/{id}/health (score, band); /devices
  (lifecycle status / label / health tone, warranty end, end of life, replace by, planned quarter, OS support end); /licenses (expiry,
  contract end, renegotiate by, auto renew, annual). Read in full every time (MSP Align works lifecycle out from today - updated_since
  would miss status changes); rows it no longer has are pruned. Tables M039 `mit_align_clients` / `_devices` / `_licenses` (FK clients /
  assets / software CASCADE); settings `mit_settings` align_* (url, key via mitEncryptSecret, enabled, scopes / key_name from GET /api/v1,
  last_run / last_result, report - linked clients whose names differ, shown on the admin page as a "different ITFlow?" warning). Admin >
  Integrations > MSP Align `admin/mit_align.php` (handlers `admin/post/mit_align.php`: save tests the key first; menu
  `admin/includes/mit_integrations_nav.php`). Hooks, one line each: `mitAlignClientCard` in `agent/client_overview.php` (after the Customer
  Thermometer card: health / alignment / devices to act on / next meeting tiles + quick links to the client's Overview, Roadmap, Budget,
  Devices, Licenses, Compliance, Backups (26.10.132), Alignment, Meetings, Reports - `MIT_ALIGN_CLIENT_PAGES`; a Past SLA tile -
  `mitAlignSlaTile`, ITFlow's rule and list - 26.10.133). In place of Needs attention (26.10.133, `mitAlignReplacesAttention` = on + `mit_settings`
  align_replace_attention, default on, switch on the admin page): `agent/client_overview.php` builds `$mit_align_card` before ITFlow's Needs
  attention block (one line + one condition on its `if`; the card is echoed where it was), and `agent/dashboard.php` echoes `mitAlignDashCard($attention, $access)`
  (portfolio: past SLA from ITFlow's own `$attention` stopwatch item, clients at risk / average health, devices to act on, meetings in 7 days;
  clientScopeSql) and skips Needs attention when it returned something (one line + one condition), `mitAlignClientButton` after tagPills in
  `agent/includes/inc_client_top_head.php` (not on the overview, which has its own header), `mitAlignAssetBadge($asset_id, array_keys($assets))`
  in `agent/assets.php`'s name cell, `mitAlignAssetPanel` beside the NinjaOne button in `agent/asset.php` / `agent/modals/asset/asset.php`,
  `mitAlignLicenseLine` in `agent/software.php`'s name cell (links to the client's licenses page - MSP Align has none per license).
  Shown to anyone on those pages (they already see the client). Development mode: reads allowed. Test stand-in `align-mock/index.php` (not in the
  repo; the address is typed in the admin page, no constant); smoke `27-align.spec.js`.
- Resolve - no response (Oct 24, 26.10.126): `functions/mit_no_response.php` (ours, required from `functions.php`) - a split arrow
  joined onto Resolve (`mitNoResponseButton` - one line after ITFlow's Resolve link in `agent/ticket.php`; menu item "Resolve - no
  response..." - a separate button wrapped the ⋮ menu onto a second line; `agent/js/mit_ticket_layout.js` skips `.mit-no-response` when it
  adds Customize layout to the ⋮ menu; from 768 px its <style> keeps ITFlow's `.ticket-actions` from shrinking / wrapping, so a long subject
  wraps instead of pushing the arrow and ⋮ under Resolve - 26.10.138) opens
  `agent/modals/mit_no_response/no_response.php` with `mit_settings` no_response_message filled in (`mitNoResponseFill`: [First Name]
  [Contact] [Client] [Ticket] [Subject] [Agent] [Date]); handler `agent/post/mit_no_response.php` (Support edit, open, tasks done like
  resolve_ticket) -> `mitNoResponseResolve`: public note, email to contact + watchers instead of ITFlow's ticketMailResolved, ITFlow's
  `ticketResolve` (history "... - no response from the client"), and a row in `mit_ticket_no_response` (M037: ticket_id PK, FK tickets
  CASCADE, the `ticket_resolved_at` of that resolution). Resolved, not closed (the user's choice): ITFlow's nightly auto-close closes it
  (sends nothing), a client reply reopens it. Customer Thermometer skips it: `mitNoResponseNotSql('t')` in `mitCtDueTickets`
  (`resolved_at <=> ticket_resolved_at`, so a later normal resolution is surveyed). Card `admin/includes/mit_no_response_card.php` (one
  require at the end of `admin/settings_ticket.php`, "Messages to clients" since 26.11.5.2 - was "Messages when resolving"), handler `admin/post/mit_no_response_settings.php`.
  The "Ticket resolved" email is ITFlow's own (26.10.195, the user's choice): our wording for it (`mit_settings` resolved_message,
  `mitResolvedMailContent` in ticketMailResolved) is gone - it only reached the Resolve button, not a reply resolving the ticket. A saved
  resolved_message row is left unused. Smoke `24-no-response.spec.js`.
- Statuses that meet the SLA response target (Nov 10, 26.11.5.2 - the user's request: assigning out a ticket and emailing the client counts as the
  response): `functions/mit_status_response.php` (ours, required from mit_no_response.php), M059 `mit_ticket_status_response` (ticket_status_id PK FK
  ticket_statuses CASCADE, send_email) and `mit_ticket_status_seen` (ticket_id PK FK tickets CASCADE, status_id - each ticket's last status seen, kept only
  while some status has the setting; every open ticket seeded when the first status is switched on, so tickets already in it are not emailed; `mit_settings`
  status_response_since). Admin > Ticket Statuses: "SLA response target" - No / Yes after emailing the client / Yes without an email - on Open, On Hold and
  our own statuses (never New / Resolved / Closed): `mitStatusResponseField($s_id)` (one line in `admin/modals/ticket_status/ticket_status_form.php` after
  the resolution clock), `mitStatusResponseSave` (one line each in `admin/post/ticket_status.php` add / edit; `mit_status_response_present`). A ticket moved
  INTO such a status with no first response yet: the "ticket assigned" message (`mit_settings` status_response_message, placeholders incl. [Tech] / [Status]
  / [Company]; edited in the "Messages to clients" card beside Resolve - no response) as a public note + ITFlow's ticketMailSend to contact / watchers
  (client notifications must be on), then ITFlow's `setTicketFirstResponse` - nobody emailed = not counted (note removed, history says why). Hook: one
  guarded line at the start of ITFlow's `syncTicketSlaClock` in `functions/sla.php` (`mitStatusResponseCheck` - claims the move on the seen row first, so
  it can't email twice); paths that skip the sync (API replies, texts, parser reopen, direct updates) are swept every minute by cron `mit_boards`
  (`mitStatusResponseSweep`). Scenario `scenario-status-response.php`, smoke `38-status-response.spec.js`.
- Where a client's reply moves a ticket (Nov 14, 26.11.8.4 - the user's request: a "Client responded" status): `functions/mit_reply_status.php` (ours,
  required from mit_no_response.php), M063 `mit_ticket_status_reply` (ticket_status_id PK + reply_status_id, both FK ticket_statuses CASCADE - a
  deleted status drops the row and ITFlow's answer applies again). ITFlow's "When the client replies" picker gains "Move it to <status>" for any
  active working status (Open, On Hold, own - never New / Resolved / Closed) on every status but Closed, built-ins included (`mitReplyStatusField` -
  one if / else around ITFlow's picker in `admin/modals/ticket_status/ticket_status_form.php`; posts ITFlow's `client_reply` as "1", "0" or "1:<id>",
  which ITFlow's intval reads as 1 = back to Open, so stock ITFlow falls back to that). Saved by `mitReplyStatusSave` (one line each in
  `admin/post/ticket_status.php` add / edit - edit adds it to ITFlow's `$changes`), shown in the list's column (`mitReplyStatusListText`, one line in
  `admin/ticket_statuses.php`). Applied by one guarded line at the start of ITFlow's `ticketStatusAfterClientReply` (functions/ticket_status.php),
  which the email parser, portal and texts all call (`mitReplyStatusFor`). Scenario `scenario-reply-status.php` (a real email through the parser),
  smoke `39-reply-status.spec.js`.
- Notification switches (Oct 24, 26.10.127): `functions/mit_notifications.php` (ours, required from `functions.php`) - on ITFlow's
  Admin > Settings > Notifications (26.10.189: sections of its settings page - `mitNotificationSections`, one line after its "Emails to clients"
  section in `admin/settings_notification.php`: "Ticket scheduled, moved or cancelled" with the remote / onsite table (`mitScheduleDefaultsTable`),
  then Assigning / Ticket replies / Procurement / Timesheets with "In the bell" / "By email" switches; the old table rows are gone; saved by
  `mitNotificationsSave($_POST)` - one line in `admin/post/settings_notification.php`, only when `mit_notify_present` is posted). `mit_settings`
  notify_<key> ('0' off, no row = on); `mitNotifyOn($key)`. Scheduling: defaults per visit kind (`mitScheduleNotifyRows` - a Remote / Onsite table
  at the top of our rows; `mit_settings` notify_schedule_{remote|onsite}_{tech|contact|watchers|site|primary} '0'/'1' - tech, contact, watchers on by
  default - and _extra, typed addresses), `mitScheduleDefaults($onsite)`; per booking `$GLOBALS['mit_schedule_notify']` from
  `mitScheduleNotifyFromPost($_POST)` (one line before ticketSetSchedule in `agent/post/ticket.php` edit_ticket_schedule, and in
  `agent/mit_dispatch_ajax.php` book), the ticks from `mitScheduleNotifyField($row)` (one line in `agent/modals/ticket/ticket_edit_schedule.php`
  after Visit, `agent/js/mit_schedule_notify.js` switches them with the Visit until touched) and Dispatch's dialog (`notifyHtml` in
  `agent/js/mit_dispatch.js`, defaults in `data-schedule-notify` on `agent/mit_dispatch.php`). `mitScheduleChoice` (the booking's choice, else the
  ticket's `ticket_onsite` defaults; `mit_schedule_skip_contact` still means tech only). Hooks in `functions/ticket.php` ticketMailSchedule: tech
  (`mitScheduleNotify($row, 'tech')`), contact, watchers (' AND 0' on the watcher query), and `mitScheduleExtraMail` after the watchers (site
  contact = the ticket's location's `location_contact_id`, primary contact, extra addresses; anyone already emailed left out). Client-side ones
  still need ITFlow's general client notifications. `mitTicketTechMail` / `mitScheduleLeadChanging` follow the tech tick. Other keys: assign_app / assign_email (guarded lines in
  `functions/ticket_fields.php` - ticket and recurring ticket assignment), board_app / board_email (`mitBoardNotify`), helper_copy
  (`mitTicketTechsCopyMail`), po_app / po_email (`mitPoNotifyApprovers`), timesheet_app / timesheet_email (`mitTsNotify`). Re-check the two
  ITFlow files' hooks if upstream changes ticketMailSchedule or the assignment notices (26.11 rebuilds the Notifications page on its settings
  frame - move the rows there). Smoke `25-notifications.spec.js`.
- Portal tables on a phone (26.10.128): `js/mit_portal_tables.js` (ours) wraps each portal `table.table` not already in one in
  Bootstrap's `.table-responsive` - one script line in `client/includes/footer.php` after http.js (before DataTables). ITFlow's portal
  pages send `Content-Security-Policy: default-src 'self'`, so it must stay a file. (Their footer's inline TinyMCE init is refused by
  that CSP on those pages - ITFlow's, harmless there, moved to a file in upstream develop.) Smoke `26-portal-phone.spec.js`.
- Restore on a running install (Oct 22, 26.10.108): `functions/mit_backup_restore.php` (ours, required from mit_common.php) -
  Admin > Backup: Restore on a stored backup (`mitRestoreRowButton`, one line in the row actions of `admin/backup.php`) or upload a
  .zip (`admin/includes/mit_restore_card.php`, one require in ITFlow's "Restoring" card, whose "cannot be done from here" sentence
  went; the upload is stored with the backups, source "Uploaded", and `?mit_restore=<id>` opens its window). Window
  `admin/modals/mit_backup/restore.php` (contents via ITFlow's backupInspectArchive; newer database version refused; key field for
  another install's backups), handlers `admin/post/mit_backup_restore.php` (own password + typing RESTORE): `mitRestoreRun` = a Full
  backup source "Before restore" first, ITFlow's `backupRestoreArchive` (dumps the database and puts it back if the import fails),
  then the restored-from and safety rows written back into the restored `backups` table; the handler then runs
  `mitRestoreItflowUpdates` + our runner (`MIT_FROM_RESTORE` lets `admin/database_updates_mountaineerit.php` run outside the CLI),
  logs it, destroys the session and shows a result page. Under `mitLock('backup_restore')`, `ignore_user_abort`. The action name is a
  hidden input (the button is disabled while it runs - a disabled button's name is not sent). Smoke `16-backup-restore.spec.js`
  (the real round trip only with `ITFLOW_SMOKE_RESTORE=1`).
  26.10.108: in a web request ITFlow's `load_global_settings.php` has already fixed `CURRENT_DATABASE_VERSION` at the pre-restore
  version, so `mitRestoreItflowUpdates` then walks `admin/database_updates/*.php` itself (same order and version bump as ITFlow's
  runner; the CLI paths still use ITFlow's file) - a stock v26.10 backup (DB 2.7.9) restored from Admin > Backup was left at 2.7.9.
  Rows that came with the backup still Running / Pending with no file here are marked Failed. Checked with a stock v26.10 install's
  backup (its key typed in the window): updated to 2.8.9, all our updates ran, main pages clean.
  Big backups (26.10.110): up to `MIT_RESTORE_MAX_BYTES` (5 GB), sent by the card's script in pieces of `mitRestoreChunkBytes()`
  (32 MB, less under a smaller PHP limit - under Cloudflare's 100 MB request cap) - handlers `mit_backup_chunk_start` / `mit_backup_chunk` /
  `mit_backup_chunk_finish` (JSON) -> `mitRestoreChunkStart` / `Append` / `Finish` (session `mit_restore_upload`, file
  `<backups>/mit_upload_<id>.part`, pieces in order only, leftovers older than a day removed) -> `mitRestoreAdopt` (also used by the
  one-go `mitRestoreUpload`, the no-JavaScript fallback). `mitRestoreDiskProblem`: the upload needs its size + 512 MB free, a restore
  3 x the archive. Each restore writes `<backups>/mit_last_restore.json` (running / done / failed - `mitRestoreSetStatus`), shown on
  Admin > Backup (`[data-mit-last-restore]`) - a restore carries on when the browser or a proxy stops waiting (ignore_user_abort).
  Tested with a 1.2 GB backup: upload 29 s, restore about 3 min (2.5 of it the "Before restore" copy).
  26.11.1.2: the card's script reads a refused piece's answer (`refused()`): ITFlow's CSRF page (sign-in no longer matching - reload), a
  Cloudflare block page, 413, else the page's title / first line - with the piece's offset. A 403 is never a size problem (that is 413 / an
  empty $_POST, which ITFlow also answers with its CSRF 403). Smoke: "a refused piece says why" in `16-backup-restore.spec.js`.
  26.11.1.3 (beta sits behind BunkerWeb - nginx + ModSecurity - which answered nginx's bare 403 to a 32 MB piece): a 403 / 413 that is not our
  JSON shrinks the piece size by 4 (32 -> 8 -> 2 -> 1 MB) and resends from the same offset (the proxy refused it before PHP saw it); the message
  carries the Server header. Smoke: "pieces a proxy refuses ... are sent again smaller".
  Temporary folder (26.10.111): ITFlow unpacks into sys_get_temp_dir() (/tmp) - on Debian 13 a RAM disk of half the memory, so a
  1.1 GB backup failed with "Could not extract the archive: No error" (or, a little smaller, "database restored but uploads.zip could
  not be opened"). `mitRestoreUseTempDir` (start of `mitRestoreRun`) sets TMPDIR to `<backups>/mit_tmp` before PHP picks its folder
  (a php.ini `sys_temp_dir` still wins; that folder's free space is then checked too); leftovers there older than a day go. The backup
  list is put right after a failed restore too, and the handler runs the database updates after a failure (ITFlow may have restored
  the database before the uploads failed). `scripts/install.sh` sets `sys_temp_dir = /var/lib/itflow-tmp` (apache2 + cli) so ITFlow's
  own backups and restore_cli don't use /tmp either. Reproduced with Apache's TMPDIR on a 300 MB tmpfs (old code failed, new restored).
- Development mode (Oct 22, 26.10.108): `functions/mit_dev_mode.php` (ours, required from mit_common.php) - for a copy of production
  restored onto a test server. `config.php` `$config_mit_dev_mode` / `$config_mit_dev_mail_to` (not the database, so restoring
  production's backup can't switch it off; written by `mitConfigSet`, which also clears opcache). Switched in Admin > Backup's
  Development mode card (`admin/includes/mit_restore_card.php`, handler `mit_dev_mode_save` in `admin/post/mit_backup_restore.php`;
  a test inbox is required). While on: every queued mail goes to the test inbox, subject "[DEV to <real recipients>]"
  (`mitDevMailRedirect` - one guarded line in `cron/mail_queue.php` before the send; no inbox = marked sent, not sent); the mail
  parser stops (`cronJobStop` in `cron/ticket_email_parser.php`); Stripe calls throw (`mitDevBlockStripe` sets the library's HTTP
  client - one line in `includes/stripe_init.php`); custom actions do nothing (`functions/logging.php` triggerCustomAction);
  QuickBooks works only with an Intuit sandbox company connected on this server (`mitQboDevProblem`: `qbo_env` sandbox and
  `mit_settings` qbo_dev_realm = the realm, set by `mitQboConnect` in development mode - production's restored connection is refused,
  Disconnect forgets it without revoking; connecting there clears the copied batches / mappings; `mitQboHttp` passes the gate; invoice
  BillEmail and `/send?sendTo=` = the test inbox; Connect handler and `cron/mit_qbo_sync.php` check it; notice `[data-mit-qbo-dev]` on
  `admin/mit_qbo.php`); Outlook reads busy times only (dev branch in `mitOutlookSyncLocked`, archived users' events not removed in
  `cron/mit_outlook_sync.php`); the Microsoft 365 certificate is not renewed (`mitM365RenewCertificate` throws,
  `mitM365MaybeRenewCertificate` returns - a renewal would add a key to production's app). NinjaOne / Bitwarden / Ingram keep
  reading (user's choice). 26.10.109: every integration is read-only - `mitDevAllows($method, $url)` at the top of `mitHttp`
  (Microsoft 365 / Outlook / QuickBooks / Bitwarden / Ingram) and `mitNinjaHttp` refuses all but GET / HEAD and POSTs to a sign-in
  token address (`MIT_DEV_TOKEN_URL`), answering `MIT_DEV_READ_ONLY` (so hand-pressed buttons - M365 card, Outlook disconnect,
  QuickBooks disconnect's revoke - change nothing there); the one write let through is Graph sending a message already redirected
  to the test inbox (`mitDevSendingRedirected`, set around `mitM365GraphSendMail`), plus QuickBooks once `mitQboDevProblem` allows it.
  NinjaOne / Bitwarden / Ingram still sync into this server (reads); nothing done here goes back. A new integration must use one of those two
  helpers. ITFlow's own AI providers and domain checks are not ours and not gated (the user confirmed Oct 27: keep AI working on a restored copy, for testing - it uses production's provider and key there). A red DEVELOPMENT badge in the top bar (`mitDevBadge` from `includes/mit_timers_nav.php`). Smoke
  `17-dev-mode.spec.js`.
- Review fixes (Oct 2026): `functions/mit_common.php` (ours, required first in `functions.php`) - shared
  helpers: `mitMailBody` / `mitSqlHtml` (HTML for SQL without escapeSql's strip_tags), `mitProductIsTangible`,
  module switches (`mitModuleOn`, `mitModuleRequire` for pages/modals, `mitModuleGuard` for handler files,
  `mitModulesSave`), `mitNavCachedCount` (side-menu counts kept a minute in the session, fresh on
  their own page - `agent/includes/mit_dispatch_nav.php`, `mit_billing_nav.php`, `mit_procurement_nav.php`), `mitAsset` (our script tags get `?v=<file time>` so browsers
  fetch them again after an update). Module switches on Admin > Settings > Modules: require of
  `admin/includes/mit_modules_fields.php` in `admin/settings_module.php` (inside ITFlow's form) and
  `mitModulesSave($_POST)` in `admin/post/settings_module.php`; saved as `mit_settings` module_procurement /
  module_timesheets / module_dispatch (default on). Procurement also needs invoicing on, Dispatch ticketing.
  Secrets: `$config_mit_secret_key` (appended to config.php on first use, like the backup key) - `mitEncryptSecret`
  writes v2 (AES-256-GCM), v1 values (key from `$installation_id`) still read and upgraded by `mitUpgradeSecrets`.
  Calendar: when the schedule modal or Dispatch gives a scheduled ticket a new lead, `mitScheduleLeadChanging`
  (one line in `agent/post/ticket.php` edit_ticket_schedule) cancels the old lead's invite; `dashboardSchedule`
  in `functions/dashboard.php` adds `mitTicketTechDashboardItems` (tickets you help on); helpers must have access
  to the ticket's client (`mitAgentCanSeeClient`). `cron/nightly_tasks.php` keeps upstream's column list plus
  `mitRecurringTicketByDayColumn()`. Restores (`setup/index.php` restore, `scripts/restore_cli.php`) run our
  database updates afterwards, so a stock ITFlow backup gets `ticket_schedule_end` etc.; setup shows a failed
  update. Our runner (`admin/database_updates_mountaineerit.php`) has `mitColumnExists` / `mitIndexExists`.
  Our features check their own update with a `...Ready()` function (one cached query per request) and fall back
  quietly; `function_exists()` guards in ITFlow files are kept on purpose so a half-merged checkout still loads.
- Performance (Oct 21, 26.10.97): measured on a copy grown to 50,000 tickets / 300,000 replies / 300,000 log rows (the
  test install keeps it as database `itflow_perf` - point config.php's `$database` at it to time pages; grant the itflow user).
  M030 adds plain `mit_*` indexes on ITFlow's tables: tickets (closed+resolved+archived for the open counts, created,
  resolved, schedule, number), ticket_attachments (ticket), ticket_history (created), logs (client+id, user+type+action+id
  for Admin > Users' last sign-in), invoices (status+archived). Admin > Users 807 -> 10 ms, dashboard 535 -> 275 ms, Dispatch
  queues 125 -> 20 ms. Our "closed in range" is `mitDispatchDoneIn()` (functions/mit_dispatch_workload.php) - written so those
  indexes are used, not COALESCE(resolved, closed). Left as ITFlow has them: the Tickets list's tab counts and
  SQL_CALC_FOUND_ROWS paging (about 0.4 s on the closed list at 50,000), Ticket Summary's reply-time sum over its range,
  and global search's LIKE over every reply (about 1 s at 300,000 replies).
  Post-merge pass (Oct 25, 26.10.140): the copy (`itflow_perf`) updated to 3.4.7; the test install serves it as `itflow-perf.test`
  (`/var/www/itflow_perf`, site `zz-itflow-perf` - named to sort after the main site, which must stay Apache's default for the 127.0.0.1
  stand-ins). M041 adds tickets (invoice + billable + archived for ITFlow's every-page unbilled count; category), logs (type; action).
  Left as ITFlow has them: global search (1.5 s), Audit logs' SQL_CALC_FOUND_ROWS list (0.8 s), Ticket Summary (1.1 s), the kanban
  (7 MB of card markup for 1,570 open tickets), the closed list (0.4 s).
  Review after the 3.5.1 merge (Oct 28, 26.10.191): M050 `mit_ticket_replies_worked` (created + time worked + author - mitTsUsersWithActivity
  10 -> 1.4 ms; payroll report 121 -> 84 ms). Everything else in line once two test-server effects are taken out: opcache was full (seven
  copies of the app under Apache - pages about 90 ms slower until `apache2ctl` restart; production runs one) and the container was slower
  per query than on Oct 25 (ITFlow's unchanged Ticket Summary sum 462 -> 820 ms). Compare with ITFlow's own unchanged pages, not old numbers.
- Upstream develop merged again (Oct 25, 26.10.135 - 98 commits, ITFlow DB 2.8.9 -> 3.4.7; APP_VERSION still 26.10). Where things
  moved - this supersedes the file names above where they differ:
  - Product columns: ITFlow 2.9.4 adds `products.product_cost` / `product_vendor_id` (ours from M007 / M010, same meaning). Two lines in
    `admin/database_updates.php` (and `mitRestoreItflowUpdates`) load `functions/mit_db_upgrade.php` and call `mitBeforeItflowUpdate($version)`
    - a file of its own because update_cli loads functions.php before it pulls (26.10.137: a function added to mit_common in the same pull
    was missing, 2.9.4 failed with "Duplicate column", beta stuck at 2.9.3 - `update_cli.php --update_db` puts it right);
    which renames ours to `mit_old_*` just before 2.9.4; M040 copies them into ITFlow's and drops ours.
    Collations (26.10.139): some ITFlow updates create tables without a collation, so on MariaDB 11.8 (Debian 13 - server default
    utf8mb4_uca1400_ai_ci) they differ from ITFlow's utf8mb4_general_ci and joins / unions with them fail ("Illegal mix of collations" -
    `productRepriceCount` blanked beta's dashboard, Products, quotes). `mitCollationRepair` at the end of our runner
    (`admin/database_updates_mountaineerit.php`, defined there, runs every time) converts any table whose default isn't general_ci
    (skips and logs tables with a *_bin column - calendars / user_calendar_feeds keys are deliberate). The test install is MariaDB 10.11
    (general_ci default) - to reproduce, CONVERT a table TO ... COLLATE utf8mb4_uca1400_ai_ci. ITFlow owns cost / vendor / stock
    now (0 = none): our product form adds only the image (`mitProductImageField` - one line in `agent/modals/product/product_form.php`),
    `mitProductSave` saves only the image, the product's own price method / % is no longer asked for, `mitProductVendorField` /
    `mitProductVendorSave` stand down (`mitProductItflowFields`), procurement reads cost with `NULLIF(product_cost, 0)`.
  - Invoices / quotes / recurring invoices are one shared page: lines are saved by `agent/post/billing.php` (billing_item_save /
    billing_ai_lines / billing_item_delete / billing_remove_tax - one guarded `mitQboGuardInvoice` line each for invoices, and
    `mitQuoteItemSave` / `mitQuoteItemDelete` for quotes), reordered in `agent/ajax.php` billing_items_order (409 when locked), drawn by
    `includes/billing_paper.php` (three lines: `mitPaperLineImage` before a line's name, `mitPaperLineExtras` - staff only: a quote line's
    cost badge, an invoice line's procurement status - after it; agent pages pass `'mit_staff' => true` in `$paper`; and
    `mitPaperAddFields` before the add-a-line row's Price on quotes - Our cost / Price by / % on the `billingAddLine` form, filled from a
    picked product). Quote line cost / markup / image: `mitQuoteLineFields` in the Edit Line window (`agent/modals/billing/billing_item.php`,
    multipart). Both post `mit_pricing_present` - without it a save leaves our pricing alone; a new line from a product with no cost
    typed takes the product's cost. PDF image:
    one inline call in `functions/billing_pdf.php`. Quote -> invoice procurement: `mitProcAfterQuoteConvert` after `quoteConvert()`
    in `agent/post/quote.php` (matches lines by name + quantity). Recurring invoices: `recurringInvoiceGenerate()` in
    `functions/billing.php` (nightly and Invoice Now) - one line after billingRecalc sets `$mit_hold` (`mitUsageApply`,
    `mitQboHandlesInvoiceMail`) and the auto-send condition starts `!$mit_hold &&`; usage matches lines in item_order (ITFlow's copy
    order). `mitQboInvoiceBar` hides the new page's controls (`#add-line`, `.itflow-paper-actions`, `[data-billing-ai]`, billing_item.php,
    invoice_add_*). Our old quote add-row cells (`mitQuoteAddCell*`, `mitQuoteHead*`) and the "document look" CSS are unused.
  - Ticket emails are built by ITFlow (`ticketEmailContent` / `emailQueue`): the no-response email goes through `ticketMailSend`,
    `mitScheduleExtraRecipients` (replaces mitScheduleExtraMail), `mitTicketTechsCopyReply` (replaces mitTicketTechsCopyMail - one
    guarded line after ITFlow's `ticketMailAssigneeReplied` in the parser and `client/post.php`), the assign_email switch is one line
    in `ticketMailAssigned` (not for previews). `mitReplyRecipientsMail` gets ITFlow's built email.
  - Reimbursements are paid back through ITFlow (`mitReimbItflowPaysBack`): our mileage trips are `trip_own_vehicle = 1` (Trips > To pay
    back, at ITFlow's mileage rate, which our timesheet then shows), approved purchases become expenses `expense_paid_by` the person on no
    account (vendor matched by name, else "Staff purchases") for Expenses > Reimburse; settled entries lock (`mitReimbPaidBack`). Bulk
    trip edits / deletes skip our trips (agent/post/trip.php). 26.10.140 (user's choice - pay back through ITFlow only): the payroll report's
    money column is "Paid back in ITFlow" (not payroll) and its detail rows say "In ITFlow"; `mitReimbState` puts where each entry is (Waiting
    in Trips / Expenses > Reimburse / Paid back <date>) on the timesheet and ticket lists; the ticket box drops "Log mileage" on tickets with a
    client (ITFlow's Trips box "Log a trip") and `mitReimbItflowTrips` counts own-vehicle trips logged in ITFlow (not ours) on the timesheet
    box, in `mitReimbTotals` and the payroll detail. Development mode also stops `cron/ai_triage.php` (one guarded line) - the user's choice.
    26.10.141 (user's choice - mileage and purchases go on payroll; they type the dollar amounts into their payroll provider): `mit_settings`
    ts_payback 'payroll' (default) | 'itflow' (Admin > Timesheets > Reimbursements, `mitReimbViaPayroll`). In payroll mode approving a
    timesheet (`mitTsDecideNow`, after mitReimbRecordExpenses) runs `mitReimbPayrollClose`: the period's own-vehicle trips claimed with
    ITFlow's `tripClaim` (at `mitReimbSettings()` rate, dated the period end), then every paid-personally expense of theirs in the period
    reimbursed with ITFlow's `expenseReimburse` from ts_reimb_account, reference "Payroll - timesheet <id> (<period>)"
    (`mitReimbPayrollReference`; sheet 0 when approval is off - `mitReimbRecordEnded`). `mitTsReopenNow` -> `mitReimbPayrollUndo`
    (reimbursementDelete, the mileage expenses deleted and their trips waiting again). States "Goes to payroll" / "Paid through payroll <date>";
    payroll report labels Reimburse / Payroll. Ticket ⋮ menu "Add a purchase" (`mitReimbMenuItem`, one line in `agent/ticket.php` after
    ITFlow's Log a trip). Admin save fix: category / account saved even while the rate field is read-only.
    26.10.142: one box for driving and purchases - `mitReimbTicketCard` marks its card `[data-mit-reimb-card]` and its list
    `[data-mit-reimb-body]`; `agent/js/mit_ticket_layout.js` (before naming boxes) moves the list into ITFlow's `.itflow-ticket-trips`
    above its footer (`[data-mit-reimb-in-trips]`, title "Trips & purchases") and the Add a purchase button (`[data-mit-reimb-add]`)
    beside Log a trip, then removes our card; without a Trips box our card stays (layout 'reimburse'). Nothing logged on a client ticket
    = no card, only a hidden carrier for the button. Our mileage lines carry `data-mit-reimb-trip`; the script removes ITFlow's line for
    the same trip (ours has Change) and sets the title badge to every line in the box.
    26.10.143 (deep dive - one list for everything, user's choice: expenses entered in ITFlow as paid personally go on payroll too):
    `mitReimbItems($user_ids, $from, $to)` is the single list behind the timesheet box (`mitReimbItemHtml`), `mitReimbTotals`, the payroll
    report (columns + detail export), `mitReimbState` and approval - own-vehicle trips (claimed = their share of the mileage expense, else
    miles x `mitReimbSettings()` rate), paid-personally expenses with a vendor (ours via expense_id, or entered in Expenses), our purchases
    not recorded yet, and pre-26.11 mileage entries (no own-vehicle trip - paid with payroll as before). States via `mitReimbItemFinish`;
    anything paid back in ITFlow outside payroll is `owed` false (not in Reimburse; report column "Paid in ITFlow", struck through on the
    timesheet). Approval: `mitReimbPayrollProblem` (one guarded line at the start of `mitTsDecideNow` approve - no account / no rate =
    refused before anything is written), then `mitReimbPayrollClose` pays exactly the list under `mitReimbAsAdmin` (the approver's client /
    Financial scope lifted; cron has no session) and remembers the mileage expenses it made (`mit_settings` ts_payroll_made_<reimbursement>);
    reopen: `mitReimbPayrollUndoProblem` (reconciled = refused, guarded line in `mitTsReopenNow`), `mitReimbPayrollUndo` removes every
    payroll reimbursement of the sheet and only the mileage expenses it made (`expenseDelete`). Approval off: `mitReimbRecordEnded` closes each
    settled period once (`ts_payroll_closed_<user>_<start>`, problems logged once a day). Guards, one guarded line each in ITFlow's files:
    `functions/expenses.php` expenseSave / expenseDelete (`mitReimbExpenseWhyLocked` - paid through payroll) and reimbursementDelete
    (`mitReimbReimbursementWhyLocked`; `$GLOBALS['mit_reimb_undoing']` lets our reopen through); `agent/post/trip.php` add_trip / edit_trip /
    delete_trip / bulk edit (driver, vehicle) / bulk delete (`mitReimbTripWhyLocked` - an own-vehicle trip paid through payroll, or on a
    submitted / approved day of the driver's timesheet). Purchases always become expenses while ITFlow pays back (category optional -
    "- None -"; Accounting switch not needed), described "Paid by <name>: ...", reference "Ticket purchase <id>". One mileage rate: Admin >
    Timesheets saves ours and ITFlow's `config_mileage_rate` (ITFlow's Log a trip offers "In their own vehicle" only while that is set;
    warning `[data-mit-rate-missing]`, and `[data-mit-account-missing]` for payroll). No mileage rate (26.11.8.5 - production ran without one after 26.11, so ITFlow hid Log a trip's own-vehicle switch and nothing reached timesheets): `mitReimbRateMissing` / `mitReimbTripRateNote` (one line in `agent/modals/trip/trip_form.php` before the bill box - `[data-mit-trip-rate-missing]`) and the timesheet box's `[data-mit-ts-rate-missing]`; with a rate, the box still counts the period's company-vehicle trips (`mitReimbCompanyTrips`, `[data-mit-ts-company-trips]`). Scenario `scenario-ts-rate-missing.php`. Labels follow ITFlow: "Trips > To pay back", "Expenses >
    To reimburse"; boxes "Mileage and purchases" (timesheet), "Mileage & purchases" (ticket, standalone). Smoke `29-payroll-payback.spec.js`.
  - Settings pages are ITFlow's settings frame: our notification rows count as changes (`mitNotificationsSave` returns lines for
    `settingsSave`'s `$also_changed` - one line in `admin/post/settings_notification.php`); company logo field `company_logo`; Theme saves
    with Save. ITFlow's statuses colour through `--itflow-status-bg` (js/mit_theme.js tints those too). The portal has almost no tables now.
  - Post-merge review (Oct 25, 26.10.140 - 5 reviewers + a sign-in crawl as 9 users / the portal, ~3,900 pages, 0 errors). Hooks added in
    ITFlow files: `client/includes/check_login.php` our archived / session check skipped for ITFlow's "View portal as" (`$portal_view_as` -
    it signed the agent out); `functions/log_forward.php` logForwardOn / logForwardSend off in development mode; `functions/files.php`
    documentHtmlPurify forbids class `ajax-modal` (stored / AI HTML - our old `mitPurifyHtml` fix, upstream replaced those handlers);
    `functions/roles.php` roleModuleInfo `+ mitRoleModuleInfo()` (our modules' level texts, Dispatch max 2); `guest/guest_post.php`
    ticket_calendar passes `ticket_schedule_end`; `functions/income_import.php` (bank import skips invoices in a QuickBooks batch, 2 lines);
    `agent/post/billing.php` unbilled_invoice / unbilled_invoice_clients QuickBooks lock; `functions/products.php` productRepriceApply
    refuses locked invoices; `functions/dashboard.php` "Resolved, not invoiced" counts every ticket (as Unbilled Time lists them);
    `functions/ticket.php` recurringTicketMailAssigned follows assign_email. add_ticket_reply's hook passes ITFlow's email content (not
    built HTML): `mitReplyRecipientsMail` sends through `emailQueue` (per-person greeting and why-you-get-this line) and offers ITFlow's
    "every update" contacts (`ticketColleagueRecipients`, group colleague, ticked). Ours: event Assigned-to / Dispatch moves need
    `calendarEventCan(..,'edit')`; Dispatch's client change moves the ticket's trips; schedule extras skip ITFlow's colleagues, previews show
    every recipient; the layout script knows fill_ins / trips / ai_triage; stock goes through ITFlow's tracking (`mitProductTracksStock`,
    `mitStockMove` -> productStockMove; quote-sourced lines put back on receipt too; received assets carry asset_invoice_id / _item_id /
    _product_id); usage and parts invoices use billingLineTax / billingRecalc / billingInvoiceCreate; the quote profit box is per billing
    frequency; the convert window lists one-time lines only; module / company settings report our changes to settingsSaid; mileage rate
    read-only when ITFlow's is set; client tile seats = softwareSeatsUsedSql. Smoke `28-post-merge.spec.js`.
  - Settings overview (26.10.189): `functions/mit_settings_index.php` (ours, required from mit_common.php) - `mitSettingsPages()` (Procurement /
    Timesheets / Boards, group "work", left out while their module of ours is off) joins ITFlow's `settingsPages()` (one `+` at its end in
    `functions/settings.php`), so they are overview tiles, Settings menu entries (the old `admin/includes/mit_admin_nav.php` and the
    `mitAdminSettingsPages` menu-open line are gone) and Find a setting results; `mitSettingsSummaries()` gives their "set now" line (one line
    after `$summaries` in `admin/settings.php`); `mitSettingsFields()` adds the settings on our cards inside ITFlow's pages (quote pricing, usage,
    project tickets, resolving messages, calendar colour, logo / offices, notifications, our modules) to `settingsFields()` (one line before its
    return) for Find a setting - a result opens the page at the field (js/settings.js finds `[data-setting]` or the field's name). Roles:
    `mitBoardRoleSave` returns what changed and `admin/post/roles.php` edit_role adds it to ITFlow's `$changes`, so a change to a role's boards
    alone says "saved" (and is in the audit log); Company Details already counted ours (`mitBrandLogoSave` lines). Smoke `88-settings-overview.spec.js`,
    and the flash check in `13-board-roles.spec.js`.
  - Left for later: ITFlow 26.11 also bills per user / device seats on
    recurring lines (close to our usage by tag) and has its own product margin (beside our quote profit box).
- Deep dive (Oct 26, 26.10.150 - timesheets / payroll, projects / procurement, invoices / QuickBooks; 3 reviewers, findings verified):
  Procurement: `mitProcQuoteConvertGroups` (one guarded line at the start of ITFlow's `quoteConvert` in `functions/billing.php`, after
  quoteLineGroups) drops the product from one-time lines ticked "Send to procurement" (`$_POST['mit_proc_lines']`) when it tracks stock -
  ITFlow's productStockShortfall refused the whole conversion; nothing is taken, so nothing goes back. `mitProcAfterReceive` puts back only
  min(received, what ITFlow's product_stock still shows taken by that invoice line and by the invoice for that product) - a cancelled invoice
  (productStockReturnInvoice) is not returned twice; qty to 2 decimals. `MIT_PART_BILLABLE_SQL` / `mitTicketPartBillable`: a "to order" part
  whose item was cancelled is not billable; received parts can be removed. `mitProcTidy` cancels waiting items of cancelled / deleted invoices
  or lines and clears deleted clients from PO lines still to come. `mitProcTicketClientMoved` clears other clients' project / asset ids.
  Vendor bill through ITFlow's `expenseSave` (account required) + stock_expense_id on the PO's "Received on <PO>" stock moves.
  Projects: `mitProjectTicketsShows` leaves Mine / Closed / All unfiltered. QuickBooks: unlink = stays sent + `mit_qbo_manual` row; the
  adopt lookup (DocNumber + customer + marker) runs before every POST (refuses one left in QuickBooks on purpose); `mitQboApplyPaid` adds a
  payment per increase, takes decreases off the newest of ours (`mitQboOwnPayments` - method 'QuickBooks Online' + reference "QuickBooks
  invoice <doc>", or entry.payment_id), never a reconciled / deposited one (`mitQboPaymentHeld` -> entry warning), skips an entry no longer
  sent; `mitQboRemoveEntry` also takes `qbo_sync`; `mitQboCardPaymentBooked` (one line each in `functions/billing_pay.php` billingStripeBook
  and `guest/guest_pay_invoice_stripe.php`) warns; `client/pay.php` refuses batched invoices (one line); `mitQboSendsReminders` (batched or
  manual) in `cron/nightly_tasks.php`; `mitQboGuardEmail($invoice_id)` also after Disconnect; the payload refuses another currency than the
  company's and sends ApplyTaxAfterDiscount = taxSettings discount_before (US, with a discount); the sync keeps unpaid entries past a year.
  Usage: refuses a line with ITFlow's item_seat_source. Timesheets: `mitReplyTimesFromPost` drops reply time (warning) when today is on the
  author's approved sheet; `mitTsUsersWithActivity` adds reply authors / own-vehicle drivers / paid-personally (keeps-timesheet people only);
  `mitTsEndDate` (archived date, or last activity when disabled) ends auto lost time; leavers in `mitReimbRecordEnded` / `mitLeaveAccrueEnded`;
  a code's kind / paid locked once on approved sheets; pay period change refused while sheets are submitted (old sheets are still matched by
  period_start only - change it at a period boundary); `mitReimbExpenseWhyLocked($existing, $in)` day locks for paid-personally expenses
  (payroll mode; the `functions/expenses.php` expenseSave hook passes `$in` and runs for new expenses too); payroll close retried on failure;
  `mitTsHolidaySweep` (cron, `mit_settings` ts_holidays_seen) follows Admin > SLA closure-day changes through `mitTsHolidayChanged`;
  save_day under the `ts_sheet_` lock; `mitTsDeleteBlocked` (API client delete, one line); `mitTsReplyTimeGuard(..., $new_type)`;
  `mitReimbItemFinish` hides other clients' ticket subjects; break_code_paid in the day total and 0 on California days; payroll detail
  "Not clocked" row. Scenarios: `tests/scenarios/scenario-procurement-stock.php`, `-qbo-payments.php`, `-ts-holidays.php`.
  Rest breaks (26.10.151, the user's choice - "breaks are assumed in their logged hours, as long as they can say they couldn't take one"):
  `mitTsDaysRead` no longer adds automatic paid breaks (break_paid = the stored value of approved days only; `mitTsBreakRule` /
  `mitTsBreakFor` removed; the settings / person fields gone - `[data-mit-rest-breaks]` note on Admin > Timesheets, saves keep the old
  numbers). Every day asks "I could not take a rest break this day": California days as before (rest premium); other days via
  `mitTsRestMissedSave` (functions/mit_ts_california.php, mit_ts_days rest_missed, own day only, from `mit_timesheet_ajax.php` save_day)
  - a record: `rest_missed` in `mitTsViewDays`, chip "Rest break missed", payroll detail row "Rest break". Smoke `31-rest-breaks.spec.js`.
- Full functional test (Oct 26, 26.10.152 - 4 testers, one area each on its own copy of the test install, data checked). Hooks added in
  ITFlow files: `agent/post/ticket.php` - `mitReplyTimesFlash()` after add_ticket_reply's "Reply added" flash (flashAlert keeps one message,
  so `mitReplyTimesWarn` keeps the time warning in `$GLOBALS['mit_reply_times_warning']` and adds it back), `mitNotifyOn('assign_app')` guards
  on add_ticket / edit_ticket ticketNotifyAgent and bulk_assign's notification INSERT, `mitTsKeepPublicNotes($ticket_id)` before
  change_client_ticket turns public replies Internal (M043 `mit_reply_was_public`: reply_id PK FK ticket_replies CASCADE - such notes still
  count as public for timesheets: `mitTsPublicNotesSql()` in mitTsReplyWorkRowsRead / mitTsDeleteBlocked, `mitTsReplyTimeGuard`; also called
  by mitDispatchSaveDetails), `mitScheduleNotifyFromPost` moved before the lead change in edit_ticket_schedule; `functions/calendar.php`
  tickets source WHERE = `mitScheduleOverlapSql($from, $to)` (functions/mit_calendar.php - a booking from the day before the range that
  runs into it; also helper bookings with MIT_HELPER_END_SQL). Ours: a booking's email ticks kept per ticket (M042
  `mit_ticket_schedule_notify`: ticket_id PK FK tickets CASCADE, choice JSON - `mitScheduleChoice` stores the posted choice and reads it
  back for later moves / cancels, `mitScheduleKeptReady`); Dispatch's book = `mitDispatchBookFromDialog` (`mitDispatchBookProblem` before
  `mitDispatchSaveDetails`, so a refused booking changes nothing); lead-invite duplicate check matches the ticket's own UID; booking
  addresses fall back to the contact's location (mit_ticket_techs, mit_outlook); `stripslashes($session_name)` wherever ours writes the
  name into text that is escaped again (no-response [Agent], internal-note notices, admin handlers' logs); no-response mails watchers
  without a contact address (`to_contact`); Customer Thermometer skips merged tickets (ticket_history "merged this ticket into");
  the SLA picker refuses project tickets; `mitTsLocalDate` moves a reply forward to the zone's start only onto a submitted / approved day;
  `mitReimbClosedDay` (approval off, payroll mode: a trip / paid-personally expense can't be dated into a period already closed);
  `mitModuleRequire` sets the footer's titles; `mitProcAfterQuoteConvert` lets every one-time quote line take its invoice line in order
  (only ticked ones go to procurement); ticket-part stock returns (`mitTicketPartRemove`, a part changed off a product,
  `mitTicketPartsDeleting`) go through `mitTicketPartStockReturn` - at most what the ledger shows taken for the ticket
  (`mitTicketPartStockTaken`: our "Used on ticket <ref>" / "Returned from ticket <ref>[ (part changed)]" moves). Tests from it: smoke
  40, 42-48 (`db.js`), 50-53 (`t2db.js`), 60-64 (`mitdb.js`), 70-75; scenarios scenario-boards / -helpers / -no-response / -parser-boards /
  -picks-project / -sched-* / -ts-* / -cron-watch / -dev-mode-mail / -procurement-flow / -qbo-flow / -quote-* / -usage (+ fixture-hourly.php).
- AI helper, round 1 - the library (Oct 26, 26.10.153): `functions/mit_ai_helper.php` (ours, required from `functions.php`). Tables M044
  `mit_ai_sources` (one per resolved / closed, unarchived ticket - FK tickets CASCADE - or unarchived document - FK documents CASCADE;
  client, title, signature of what was read, `scrubbed` = how many things were taken out) and `mit_ai_chunks` (passages of about 1,500
  characters, each starting with what it is from; client, FULLTEXT, optional `embedding` = packed float32 unit vector + `embed_model`).
  Cron job `mit_ai_index` every 5 min (`cron/mit_ai_index.php`, entry in `includes/cron_jobs.php`; `mitAiIndexRun`): a pass looks at
  tickets whose row or replies changed and documents changed since the last pass started (`mit_settings` ai_helper_since /
  _pass_started / _cursor_ticket / _cursor_document, 300 a run), puts each in (`mitAiIndexSource`, skipped when its signature is the
  same) or takes it out (reopened, archived, documents off); then `mitAiEmbedPending`. Internal notes / documents switches change
  `mitAiIndexVersion`, which rebuilds. Search `mitAiSearch($query, ['client_id', 'limit', 'per_source'])`: `mitAiHelperCan` (on, M044,
  ITFlow's Use AI = `aiCan`, Support view), `clientScopeSql` on every query, keyword (MATCH) + meaning (cosine in PHP over the agent's
  passages with the current model) merged by reciprocal rank, at most 2 passages a source. Embeddings: one of ITFlow's AI providers
  (`aiProviderRow`, its address with /chat/completions -> /embeddings, `aiProviderHeaders`) + our model name (`mit_settings`
  ai_helper_embed_provider / _model), recorded in AI Usage as feature `mit_ai_embed`. Settings `mit_settings` ai_helper_enabled
  (default off) / _internal / _documents. Admin > Integrations > AI helper `admin/mit_ai_helper.php` (handlers `admin/post/mit_ai_helper.php`;
  first entry of `admin/includes/mit_integrations_nav.php`): switches, embeddings model + Test, library numbers + Rebuild, a test search
  (`[data-mit-ai-hit]`), "Passwords taken out" (`mitAiScrubbedSources` - to move into the vault). The scrub keeps harmless talk about
  passwords (`MIT_AI_SAFE_PHRASES`: "forgot their password", "password expired", "credential manager") unless the sentence also holds a
  value-like word or "password is / to / :". Consistency check `mitConsistencyAiHelper` (library left behind > 1 h); portability line.
  26.10.154 (beta: 539 of 1,789 tickets lost text, the user checked 5 - no passwords): `mitAiSecretSentence` only takes a sentence that
  gives a value - "password is / was / : / =" (value not in `MIT_AI_PLAIN_VALUES`), "set / change / reset ... password to X", "X is the
  new password", the word right after a secret word not in `MIT_AI_PLAIN_FOLLOWERS` ("NAS password purplemonkey"), or a value-like word
  (digits + letters, a symbol, quoted text) within six words after it; talk ("the user needs a password") stays. `mitAiTechWord($token,
  $strict)` = shapes that only look like passwords (addresses, e-mail, paths, files, versions, KB / error / hex numbers, sizes, model
  names; hyphenated names except near a secret word; only address / e-mail / path / file right after one). `mitAiScrub($text, &$log)`
  logs each removal (rule labelled / sentence / word) - "What?" on the admin page (`mitAiExplainSource`, `[data-mit-ai-explain]`) shows
  an admin what was taken and why (never sent anywhere). `mitAiIndexVersion` v2: each source's signature carries the version, so a filter
  change re-reads every source on the next runs, and passages whose text comes out the same keep their embeddings (not paid twice).
  `tests/scenarios/scenario-ai-scrub.php` holds both lists - leaks that must go, ordinary notes that must stay word for word.
  The test install has an AI stand-in `ai-mock/index.php` (tests/mocks/ai: OpenAI-style /v1/embeddings with synonym groups, /v1/chat/completions
  echoing the question, `/_calls` / `/_clear`). Tests: scenarios `scenario-ai-wall.php` (canaries), `scenario-ai-library.php` (lifecycle,
  switches, client limits, roles), `scenario-ai-scrub.php` (the filter's leak / keep lists); smoke `32-ai-helper.spec.js`.
  Round 2 - the Ask AI panel (26.10.155): `functions/mit_ai_ask.php` (ours, required from mit_ai_helper.php). Tables M045
  `mit_ai_conversations` (user FK users CASCADE, ticket FK tickets SET NULL, title) / `mit_ai_messages` (conversation FK CASCADE, role,
  content - stored cleaned -, `sources` JSON of the passages sent, feedback 1 / -1). `mitAiPanelNav()` - the top bar's Ask AI button and a
  Bootstrap offcanvas, echoed from our `includes/mit_timers_nav.php` (no new line in ITFlow's files); on an agent's ticket page
  (`agent/ticket.php?ticket_id=`) it carries data-ticket-id / -label for "About this ticket". Script `agent/js/mit_ai_helper.js` (moves the
  panel to <body>; draws only HTML the server made safe; Enter sends; thumbs; earlier conversations with delete); requests
  `agent/mit_ai_ajax.php` (GET list / conversation, POST ask / feedback / delete with the CSRF token; ask closes the session first).
  `mitAiAsk($conversation_id, $question, $ticket_id)`: `mitAiAskCan` (helper on, M045, Use AI, Support view, `aiReady('Tickets')`), the
  monthly limit (`mit_settings` ai_helper_monthly_tokens vs `mitAiTokensThisMonth` = ITFlow's ai_usage for mit_ai_helper + mit_ai_embed),
  the question through `mitAiScrub`, the agent's own conversation only, the ticket only when `mitAiAskTicket` (Support view + its
  client), the current ticket via `mitAiTicketSource($id, true)` (open too, internal notes) cut to `MIT_AI_TICKET_CHARS`, `mitAiSearch` (the
  current ticket left out of its own sources), the last `MIT_AI_HISTORY_TURNS` messages, `mitAiSystemPrompt()` (cite [n], say when the
  passages don't cover it, never write a password - "kept in ITFlow's password vault"), ITFlow's `callAiApi` with `getAiModel('Tickets')`,
  feature `mit_ai_helper`, `secrets => remove`; the answer through `mitAiScrub` again, then `mitAiAnswerHtml` (escaped, then a little
  Markdown and [n] links). `mitAiMessageOut` hides sources of clients the agent can no longer open and marks `cited` ones (the rest fold
  under "Also looked at"). Admin page: monthly token limit, this month's tokens, 30-day questions / thumbs (`mitAiAskStats`). Test
  install: the stand-in's /v1/chat/completions echoes "MOCK ANSWER for: <question...>" and cites the first three [n]; a scenario / smoke
  provider is saved with the full /v1/chat/completions address (as ITFlow's form saves it) and its model on the Tickets use case.
  Tests: scenario `scenario-ai-ask.php` (ticket + passages sent, no canary sent or stored, follow-up history, owner only, client-limited
  technician, thumbs, monthly limit, off, delete); smoke `33-ai-panel.spec.js`.
  Look (26.11.2.7, the user's choice - like Quick ticket): a floating window - `.mit-ai-panel.offcanvas-end` inset .75rem, 16px corners, dark title
  bar `.mit-ai-head` (`--mit-side`, else #212529) with `.mit-ai-head-btn` buttons - in the style block of `agent/js/mit_ai_helper.js`; smoke: first test of 33.
  Pictures (26.11.8.5, the user's choice - sent as they are with a warning, not kept): up to `MIT_AI_IMAGES_MAX` 3 a question - the panel's picture
  button (`[data-mit-ai-attach]` / `[data-mit-ai-file]`), paste in the question box or a drop on the form; thumbnails `[data-mit-ai-pic]` with
  `[data-mit-ai-pic-remove]` and the warning `[data-mit-ai-pic-warning]`; posted as `images[]` with ask. `mitAiImagesFromUpload` -> `mitAiImageData`
  (GD re-draw - pixels only, at most 1600 a side, PNG / JPEG data: address, 10 MB upload max, JPG / PNG / GIF / WebP); `mitAiAsk(..., $images)` sends
  the last user message in OpenAI parts (text + image_url); an empty question with a picture = `MIT_AI_IMAGE_QUESTION`; kept question gets "(A picture
  was sent with this question - not kept.)"; a refused request says a model that reads pictures is needed. Hook: one branch in ITFlow's `callAiApi`
  redaction loop (`functions/ai.php`) - a message in parts has its text parts redacted. Scenario `scenario-ai-pictures.php` (a throw-away stand-in
  file in the install records what is sent), smoke `69-ai-pictures.spec.js` (same, `ITFLOW_ROOT`).
  The panel's markup is `hidden` until the script has moved it to <body> (26.10.158 - Bootstrap draws an `.offcanvas` inside an expanded navbar
  as part of the bar, so it flashed in the top bar on every page load); smoke: first test of `33-ai-panel.spec.js`.
  Name (26.10.158): `mit_settings` ai_helper_name -> `mitAiName()` (letters / digits / space / . - ' only, 30 max, "AI" when empty) - the
  button and panel title "Ask <name>", `data-name` for the panel script and the write-up window, "Your name is <name>." at the start of
  `mitAiSystemPrompt()`; field on the admin page (`[data-mit-ai-name]`, audit-logged). Smoke: "with a name" test in `33-ai-panel.spec.js`.
  Local embeddings (26.10.159): `functions/mit_ai_local.php` (ours, required from mit_ai_helper.php; no tables) - Ollama on the ITFlow
  server, installed once as root by `scripts/install_local_ai.sh` (ours; also from `install.sh`, which asks - default no, `--local-ai` /
  `--no-local-ai`, not asked without a terminal - 26.10.163; never from cron or the web page, which run as www-data: Ollama's own installer with
  `--version` / `--upgrade`, a systemd drop-in `ollama.service.d/mountaineerit.conf` - 127.0.0.1 only, one model, keep-alive 30m -, `ollama
  pull nomic-embed-text`, an embeddings check; its `OLLAMA_PIN` must not be called VERSION - /etc/os-release, sourced, sets that). The web
  server never installs anything. Card "Local embeddings (this server)" on the admin page (`[data-mit-ai-local]` data-running / -model /
  -on, buttons `mit_ai_local_on` / `_off` in `admin/post/mit_ai_helper.php`, session closed while it runs): `mitAiLocalStatus` (GET
  /api/version, /api/tags), `mitAiLocalTurnOn` (POST /api/pull when missing, provider "This server (Ollama)" kind ollama -
  `mit_settings` ai_local_provider -, an embeddings test, then the helper's embed provider / model; the ones before kept in
  ai_local_prev_provider / _model), `mitAiLocalTurnOff` (back to those, or keyword only). Address fixed: `mitAiLocalBase()` =
  127.0.0.1:11434, or `MIT_OLLAMA_BASE` in a test install's config.php (its stand-in `ollama-mock/index.php`, tests/mocks/ollama:
  /api/version, /api/tags, /api/pull, /v1/embeddings, `/_state?running=&model=&reset=1`, `/_calls`). Not gated by development mode
  (it stays on the server). Admin stats `embedded_current` (passages done with the current model). Tests: scenario
  `scenario-ai-local.php`, smoke `35-ai-local.spec.js`; the install script was only dry-run with stand-in `ollama` / `systemctl` - its first
  real run (beta, Ollama 0.40.11) worked. Labels (26.10.161): `mitAiEmbedPrefixes($model)` - nomic-embed-text gets "search_document: " /
  "search_query: " (`mitAiEmbed($texts, $config, $purpose)`, 'query' from `mitAiSearch`), and its passages are stored as
  `mitAiEmbedTag()` = "<model> [labelled]" in embed_model, so ones done without the labels are re-done; other models unchanged.
  Slow local models (26.10.162 - beta's 4-core CPU did about a passage a second, so every 64-passage request hit the 60 s timeout and
  nothing was ever stored): `mitAiEmbedConfig` 'local' (kind ollama or a 127.0.0.1 / localhost address) -> `MIT_AI_EMBED_BATCH_LOCAL` 4 a
  request, 180 s timeout (questions 10 s local / 20 s cloud, then keyword only); ITFlow's cron runs jobs one after another, so for a local
  model `mitAiIndexRun` calls `mitAiEmbedInBackground` - `nohup nice php scripts/mit_ai_embed_worker.php &` (ours; MIT_AI_EMBED_WORKER_SECONDS
  270), one at a time through the 'ai_embed' lock that `mitAiEmbedPending` takes; no exec / not CLI -> in the job as before. The last
  failure is kept in `mit_settings` ai_helper_embed_error (cleared on success) and shown on the admin page (`[data-mit-ai-embed-error]`);
  the Local box shows the time left (`mitAiLocalTimeLeft`). install_local_ai.sh's drop-in has `Nice=10`.
  Documents in answers (26.10.157): `mitAiSearch` takes a separate keyword pool of document passages and, by meaning, documents within
  `MIT_AI_DOCUMENT_NEAR` of the best match; matching documents get `MIT_AI_DOCUMENT_SLOTS` kept places and `MIT_AI_DOCUMENT_WEIGHT`
  (thousands of ticket passages pushed them out); the system prompt prefers documents. `mitAiIndexRun` removes sources of archived
  documents / tickets every run (ITFlow archives with `updated_at = updated_at`, so the pass never saw it) and, every run (26.10.159 - hourly
  before), `mitAiKeywordIndexOk` (5 random passages found by their own longest word) - `ALTER TABLE mit_ai_chunks FORCE` when not: after
  MariaDB stops uncleanly the FULLTEXT index finds nothing, new rows included, until rebuilt (seen twice on the test install; rebuild fixes it). Admin page "Documents N of M". Scenario `scenario-ai-documents.php`.
  Round 3 - Write up (26.10.156): `functions/mit_ai_docs.php` (ours, required from mit_ai_helper.php; no tables). "Write up" in the panel
  header (`[data-mit-ai-writeup]`, Support edit, shown once there is a conversation) opens `agent/modals/mit_ai/document.php` through
  ITFlow's ajax-modal (xl) - ITFlow's `modals/document/document_form.php` inside our form (posts to `/agent/post.php` add_document, ITFlow's
  own handler; `from_ticket_id` when the conversation is about a ticket, so its history says it was written up), a "Keep it with" client
  picker (`mitAiDocumentClients` - the agent's clients, the company's own first; default `mitAiDocumentDefaultClient`: the ticket's, else
  the most-cited client, else `config_internal_client_id`; changing it reopens the window for that client's folders and keeps the draft -
  sessionStorage `mitAiDraft:<conversation>` - with "Redraft for this client"). The draft comes from agent/mit_ai_ajax.php POST draft ->
  `mitAiDocumentDraft($conversation_id, $client_id)`: the agent's own conversation, Support edit, the client in scope, the monthly limit;
  the conversation as kept plus the full text of the conversation's ticket (open too) and of every source its answers cited (`[n]` in the
  answer, read again now, `clientScopeSql`), each through `mitAiScrub`, cut to MIT_AI_DOC_SOURCE_CHARS / MIT_AI_DOC_TOTAL_CHARS; ITFlow's
  `getAiModel('Documentation')` with redact forced, feature `mit_ai_document` (counted in the monthly limit), secrets removed; the HTML
  back gets a newline after each block, `mitAiScrub`, ITFlow's `aiCleanHtml` (purifier) and `aiDocumentSplit` (title / summary). The
  company's own client = a general article without client names. The test install's stand-in answers a "knowledge base articles" request
  with HTML holding a <script> and a password on purpose. Tests: scenario `scenario-ai-document.php`, smoke `34-ai-document.spec.js`.
- Upstream develop merged again (Oct 26, 26.10.164 - 4 commits, ITFlow DB 3.4.7 -> 3.4.8: replies keep whether they were emailed and who to -
  `ticket_replies.ticket_reply_emailed` / `_emailed_to`, `email_queue.email_ticket_reply_id`, ITFlow's `ticketReplyEmailed($reply_id, $sent)`
  and `emailQueue(..., ['ticket_reply_id' => ...])`). Ours follows: `mitReplyRecipientsMail(..., $reply_id)` passes the reply id and records it
  (its return = `$emailed_to` for ITFlow's "emailed to N people" flash in add_ticket_reply; nobody picked -> "nobody was picked in To"),
  `mitNoResponseResolve` the same for its note. ITFlow's own
  pickers now close on a click into an iframe (`itflowDismissPopups`) - our To / Notify script's frame-focus close is kept (harmless).
  Security sweep conflicts (API asset / contact models, link_contact_to_asset) taken as ITFlow's (`assetClientOwnedId` - a vendor must be
  the client's own now, as in the asset form). Smoke: 40-reply-recipients checks the emailed record; scenario-no-response too.
- Upstream develop merged again (Oct 27, 26.10.178 - 2 commits, ITFlow DB 3.4.8 -> 3.4.9: `asset_specs` + `functions/asset_type.php` asset
  types registry, Get started skip buttons). Impact report: 0 to act on, no clash; clean merge, all hooks kept, mit_verify.sh passed.
- Upstream develop merged again (Oct 28, 26.10.190 - 5 commits, ITFlow DB 3.4.9 -> 3.5.1; APP_VERSION still 26.10). 3.5.0: a client's hourly rate,
  net terms and SLAs come from its contract in force, else the defaults (`functions/contract_billing.php` - `contractTicketRate`,
  `contractClientRate`, `contractNetTerms`); `clients.client_rate` / `client_net_terms` are dropped (clients that differed got a "Standard terms"
  contract). Ours: `mitPartsBill`'s fallback invoice uses `contractNetTerms()` (To Bill already used contractClientRate); tests no longer insert
  those columns, and `85-to-bill.spec.js` reads the hour's rate from `contractTicketRate`. 3.5.1: agent invites (`functions/user_invite.php`,
  `user_invites`, `join.php`) - New User invites by default and the login is made only when the link is accepted, so our New User fields ride on the
  invite: `functions/mit_invites.php` (ours, required from functions.php), M049 `mit_invite_extras` (invite_id PK FK user_invites CASCADE, extras JSON
  of `mit_pay_type` / `mit_office_id`): `mitInviteExtrasSave($invite_id, $_POST)` - one line in `admin/post/users.php` add_user's invite branch -
  and `mitInviteExtrasApply($invite_id, $user_id)` - one line in `userInviteAccept` before the audit line. The user form's conflict: ITFlow removed
  the "Email them their sign in details" block (ours had the smtp_provider fix in it) - taken as theirs. Smoke: invite test in `86-offices.spec.js`.
- Upstream develop merged again (Oct 29, 26.10.196 - 2 commits, ITFlow DB 3.5.1 -> 3.5.3): 3.5.2 client onboarding (`client_onboardings`,
  Onboard a client, a "Finish onboarding" card on the client overview - placed before our MSP Align card / Needs attention in
  `agent/client_overview.php`, the one conflict); 3.5.3 @mentions in internal notes (`ticket_reply_mentions`, "Mentioned me" view) - they
  replace our Notify line (see Email reply recipients). Impact report's "board" / "started_at" overlaps were onboarding's names (false).
  Smoke: 02 and 40 mention an agent through ITFlow's @ list beside our reply box.
- ITFlow 26.11 released (Oct 29, 26.11.1 - tag `v26.11`, 3 commits past the develop we had, no database update): contracts refuse
  impossible dates, keep month-end terms, leave archived clients' contracts alone (signing withdrawn), refuse deleting used / signed ones;
  bulk client email needs Client view. Clean merge, impact report 0 to act on. Our version starts again at 26.11.1.
- ITFlow 26.11.1 (Oct 30, 26.11.1.1 - the user's choice of numbering: ITFlow's version + our iteration, so our next pushes are
  26.11.1.2 ...): ITFlow's 3.0.3 / 3.1.1 / 3.5.0 database updates no longer stop on junk values (trip miles >= 1e9, tax >= 100,000 %,
  client rate >= 1e8) and 3.5.0 resumes after a run that stopped part way - matters for production's first update to 26.11. README.md kept
  as ours (the one conflict); ITFlow's new `.github/readme/` screenshots left out.
- ITFlow 26.11.2 (Nov 3, 26.11.2.1 - on ITFlow's master, no tag; 8 commits): Transactions / Transfers / Reconcile speed-up, database 3.5.3 ->
  3.5.4 (index transfers.transfer_expense_id - nothing of ours on that table). **ITFlow relicensed GPL-3.0 -> AGPL-3.0**; the user accepted
  it for this build (Nov 3): README's license section + badge say AGPL-3.0 and point to this public repository as the source (the AGPL's
  network clause - portal / guest users). Conflicts: README.md (ours kept) and .github/workflows/first-interaction.yml (kept deleted).
- ITFlow 26.11.3 (Nov 5, 26.11.3.1 - master, 13 commits; database 3.5.4 -> 3.5.5, index on expenses.expense_refund_of_id): Stripe fees by a new
  cron job, Transactions transfer totals, API key expiry notice, Products API update (`productSave` - our columns not in its model). Overlaps
  taken as ITFlow's (the user agreed): a password change ends other sessions (`userSessionStamp` / `user_session_stamp`, checked in
  `includes/load_user_session.php` and `client/includes/check_login.php`) - ours, `mitSessionStamp`, is now MFA only (session keys
  `mit_session_mfa_stamp[_owner]`; restamped by profile.php MFA on, `userResetMfa`, portal MFA on / off); MFA set-up held on every request
  (`requestIsMfaSetup` replaces our 26.10.95 check); restore guards for backups / canned_responses / expenses / tmp (`BACKUP_UPLOADS_DENY_GUARD`) -
  `backupAssertUploadsGuards` keeps our sub-folder sweep and writes only mit_receipts / mit_feedback. The service-account block sits before ITFlow's
  password check in load_user_session.php. Conflicts: README.md (ours), client/post.php, functions/user.php, includes/load_user_session.php.
- ITFlow 26.11.4 (Nov 8, 26.11.4.1 - master, 18 commits; database 3.5.5 -> 3.6.2): card fee paid by clients (Stripe, `billingCardFeeCents` /
  `billingCardFeeAdd` - a "Card Fee" line added when the payment is booked), Skyetel texting (`functions/sms.php`, Texts to clients section on
  Notifications, text log, Text Messages cron job), API tickets from templates / recurring_invoices / portal_invites, lead -> client on payment
  (`invoicePaidFollowUp`), shared IT documentation PDF links, a rebuilt Maintenance > Update page (`updateCheckDetails`, release notes from the
  changelog), cron on by default for new installs, phone formats (`functions/phone_formats.php`), dropdowns with Popper's fixed strategy
  (`js/bootstrap_defaults.js`), managed mode (`functions/managed.php`) and demo mode (`functions/demo.php`) - both off unless config.php turns them on.
  No name clashes; the report's "overlaps" (managed seats / health, sms acknowledge) were false matches. Conflicts: README.md (ours), functions.php
  (theirs' requires, then ours), admin/settings_notification.php (their Texts to clients section, then `mitNotificationSections`),
  agent/post/payment.php (Charge Saved Card: our balance left + lock + `updateInvoiceStatusFromPayments` + idempotency key over their fee cents /
  metadata), cron/nightly_tasks.php (theirs), agent/post/ticket.php (our To-line branch, then their `smsTicketReplyNotify` when emailed),
  admin/update.php (theirs, re-hooked: `MountaineerIT-ITFLOW` as the release branch in its three branch checks, `mitVersion()` with "ITFlow
  <APP_VERSION>" under it in This install's Version row, `mit_changelog_card.php` at the end of the main column). The user's choices: card fee and
  QuickBooks left as they come (a card payment on an approved, unbatched invoice shows "changed since approval"); ITFlow's texts stay apart from
  our booking-email ticks.
- ITFlow 26.11.5 (Nov 9, 26.11.5.1 - master, 3 commits, no database update): every script / stylesheet tag through `staticFileUrl()` (and
  `js/tinymce_defaults.js` for TinyMCE's own files); ticket collision detection only on a shown ticket. Overlap: our asset-stamp filter -
  retired (see Version stamps above). Conflicts, all a hook of ours beside a re-tagged line: agent/calendar.php (theirs - calendar.js now versioned
  by staticFileUrl, our mitAsset line dropped), agent/unbilled_time.php (theirs + mitToBillScript), client/includes/footer.php (theirs + our
  portal tables script through staticFileUrl), client/login_reset.php / login.php (theirs + mitLoginHead), includes/header.php (theirs + mitThemeHead).
- ITFlow 26.11.7 (Nov 12, 26.11.7.1 - master, 21 commits; database 3.6.2 -> 3.6.5): 3.6.3 drops `contract_templates.company_id` (our M046 skips
  when it is gone), 3.6.4 adds ticket / reply / invoice / expense indexes, 3.6.5 + `databaseCollationRepair` (functions/database_collation.php, run
  around every update; Admin > Debug "Repair collations") put ITFlow's tables on utf8mb4_general_ci, `databaseConnectionCollation()` at the end of
  functions.php; logSqlText in the log / history writers; Admin > Users "Client portal" view. Overlaps decided by the user: our `mitCollationRepair`
  only for `mit_` tables now (ITFlow's looks at db.sql's tables only); M060 drops our mit_tickets_created / _resolved / _unbilled where ITFlow's
  ticket_created_at / ticket_resolved_at / ticket_billable exist. Taken as ITFlow's: the pager past 10,000 pages (ours of 26.10.173), the mail
  queue's string host and Throwable catch, the saved-card client check. Conflicts: README.md (ours), admin/users.php and contract_form.php (theirs +
  our service-account filter), agent/post/payment.php, functions.php (our requires, then theirs), functions/logging.php (theirs + our two hooks).
  Functional pass (26.11.7.2, 4 testers on t1-t4): logSqlText reads text as escaped - raw text loses backslashes, so every logAudit / history text
  of ours goes through escapeSql (offices fixed; `stripslashes($session_name)` inside escapeSql, not escapeSql of the escaped name - QuickBooks
  callback fixed; ITFlow's own settingsSave logs O\'Admin, theirs). `mitCollationRepair` also MODIFYs single text columns not on general_ci in any
  table (ours on ITFlow's tables, a column of a mit_ table whose default is right - from SHOW CREATE TABLE, collation only;
  `scenario-collation-columns.php`), `mitConsistencyDatabase` warns about such columns, and `mitRestoreItflowUpdates`' web loop runs
  databaseCollationRepair before each update and after, logged to App Logs like ITFlow's runner. Service accounts: `mitServiceUserListSql` on
  Admin > Users (archived ones stay on the Archived view), our section only beside the agent views, filter added to
  `admin/modals/ticket_template/ticket_template_form.php` and `admin/getting_started/team.php`. Test copies: each `tests/.smoke_tN/.env` must
  point at its own copy (two pointed at itflow-beta.test), and the stand-ins at 127.0.0.1 are the main install's - shared between copies.
- ITFlow 26.11.8 (Nov 13, 26.11.8.1 - master, 11 commits; database 3.6.5 -> 3.6.6, audit log / ticket / invoice / income indexes): lines added
  and changed on the billing page itself (`agent/ajax.php` billing_item_add / billing_item_set -> `billingItemSave` / `billingItemSetField`,
  `js/billing_items.js` rewritten, one add field `[data-billing-add]`); Maintenance > Backup / Cron and Admin > SLAs rebuilt. The user's choices:
  our add-row fields (`mitPaperAddFields`, form `billingAddLine`) retired - a quote line added from a product takes its cost / pricing / picture
  through `mitQuoteItemSave($item_id, $_POST, $_FILES, true)` (one guarded line in billing_item_add); M061 drops `mit_logs_user_type` / `mit_logs_type`
  where ITFlow's `log_user_type` / `log_type` exist. The new add / set path refuses invoices in a QuickBooks batch (`mitQboInvoiceLock`, JSON with
  reload - one line before it). Conflicts: admin/backup.php (theirs; `mitRestoreRowButton` before Download in each row's actions, and the Restoring
  box shows our `mit_restore_card.php` instead of ITFlow's "not from this page" sentence), admin/cron.php (our card, then their auto_reload
  script), includes/billing_paper.php (theirs + `mitPaperLineImage` before the editable name). Smoke 60 adds a line through the new field.
  Functional pass (26.11.8.1): a line billed from ticket parts keeps the parts' quantity - `mitPartLineQtyProblem` (functions/mit_procurement_parts.php; its message says to delete the line - since 26.12.1 `mitTicketPartsLineGone`, one line in ITFlow's billingItemDelete, frees the line's parts at once, not at the daily tidy)
  refuses another one in `agent/ajax.php` billing_item_set (field qty) and `agent/post/billing.php` billing_item_save (one line each), and
  `mitConsistencyParts` warns about lines that already differ (`scenario-part-line-qty.php`); the QuickBooks strip + procurement summary in
  `agent/invoice.php` sit in `<div data-billing-live="mit-invoice">` so ITFlow's refetch redraws them; `mitQboInvoiceBar` sets
  `#items [data-line-field] { pointer-events: none }` on a batched invoice (smoke 10 checks both).
  `admin/includes/mit_restore_card.php` now sits in ITFlow's narrow Restoring column: fields stacked (col-12); while its upload runs it adds a
  hidden `.swal2-container[data-mit-upload-busy]` so ITFlow's `js/auto_reload.js` (10 s reload while a backup is Pending / Running) waits
  (smoke 16 "not cut off by ITFlow's auto reload").
  Dispatch: `mitDispatchAroundTheClock()` (no business days / unusable hours - ITFlow's addBusinessMinutes test) -> `mitDispatchBusinessHours`
  gives all week 00:00-24:00 and `mitDispatchWorkingDay` an 8-hour weekday for capacity (`scenario-dispatch-hours.php`).
  Add row as in 26.11.7 (26.11.8.3, the user's choice - not a fan of ITFlow 26.11.8's one "type a product" box; a one-line full row was tried and
  turned down): `mitPaperAddRow($paper)` (functions/mit_quotes.php) replaces the add field in `includes/billing_paper.php` (one if / else around
  ITFlow's `.itflow-paper-add-field`; Write it with AI stays under it) with `form[data-mit-add-row]` built as ITFlow 26.11.7's row was - its
  `itflow-paper-add-*` classes (their CSS went in 26.11.8, so the function prints it): Item + Description under it, Qty, Billed (quote, quoteFrequencies)
  / Counted (recurring: As typed / Per user / Per device), on quotes our Our cost / Price by / % (as 26.11.7's mitPaperAddFields), Price, Tax, the line
  total, Add. Item searches the products (itflowAutocomplete with ITFlow's itflowBillingProductMatch / Row); a pick fills the row and adds nothing
  (js/mit_quote_pricing.js fills a quote's cost through window.mitProductPricing). `js/mit_billing_add.js` posts to ITFlow's ajax.php billing_item_add
  (our hook there passes `$_FILES` to mitQuoteItemSave) and redraws through `window.mitBillingRefresh` - one line in `js/billing_items.js` exposing its
  refresh() - no reload. Pictures stay in the Edit Line window. Smoke: first and last tests of 60, the quote step of 06.
- ITFlow 26.12 (Nov 22, 26.12.1 - tag `v26.12`, 163 commits; database 3.6.6 -> 4.1.1): ITFlow took in about 35 features of ours as
  its own code (credited "From Mountaineer IT's build"). The user chose ITFlow's versions (Nov 22) - our extras stay as hooks on
  theirs, our duplicate code is retired. THIS SUPERSEDES the per-feature notes above wherever they differ. Data moved by M067 (helpers,
  To-line choices, note work times - converted from the person's clock to the company's -, no-response, status rules, service
  accounts, offices, labor costs, recurring plans, project SLA starts, calendar colour / state / zone, settings incl. the cron
  health key and config_api_key_in_address = 1 for MSP Align, retired cron rows, the dev-mode config) and M068 (procurement, same
  ids; our links in `mit_order_item_links` / `mit_po_item_projects` / `mit_po_receipt_extras`); M069 indexes
  ticket_replies(by, work_start). Our old tables stay one release, unread. The user's choices: service bookings keep one colour with
  the agent's bar; helpers need Support edit; config_ticket_reply_assigns stays on (ITFlow's default); Profitability opens on Invoiced.
  What is ITFlow's now and what of ours sits on it:
  - Calendar (functions/calendar.php, ticket.php ticketSchedule*, by_day.php, user_timezone.php): ours in `functions/mit_calendar.php`
    - `mitCalendarTicketItems` (one line at the end of ITFlow's tickets source: boards by role, the project split, service colour +
    `tech_color` -> `data-mit-agent` bar in agent/js/calendar.js eventDidMount, CSS in agent/calendar.php), Outlook busy source (+= in
    calendarSources, early return in calendarSourceItems) and clashes (one line in ticketScheduleConflicts), `mitUserPreference`.
    Gone: mit_zones, mit_left_behind, mit_event_agents, mit_recurring, our colour / zone fields.
  - Helpers (functions/ticket_helpers.php): ours in `functions/mit_ticket_techs.php` - Support-edit guard (ticketHelperSave),
    `mitTicketHelperUid` (ticketHelperUid keeps "-tech-" UIDs of helpers migrated from mit_ticket_techs), no .ics for Outlook-synced
    agents (ticketHelperMail), helpers in the reply To line (ticketReplyRecipients -> `mitReplyRecipientsHelpers`), `mitTicketClientMoved`
    (change_client_ticket: helpers who can't see the client off, procurement follows), `mitAgentCanSeeClient` / `SupportLevel` /
    `CanWorkTicket`, Outlook helper bookings.
  - Dispatch (functions/dispatch.php, agent/dispatch.php, agent/js/dispatch.js): ours in `functions/mit_dispatch.php`,
    `agent/includes/mit_dispatch_extras.php` (board picker; one require in the toolbar), `agent/js/mit_dispatch.js`,
    `agent/mit_dispatch_ajax.php` (details / contacts / assets / board_state). Hooks: dispatchCan / CanEdit (`mitDispatchLevel`, M035
    permission), dispatchQueue (board WHERE + `mitDispatchQueueBoards`), dispatchItems (`mitDispatchOutlookItems` - given ITFlow's company-clock `$q_from` / `$q_to`, not the bare dates, which lost the last day; scenario-sched-sources), View only badge + refusal text (`mitDispatchEditNeeds`), dispatchWorkload /
    dispatchWeekStats (board), agent/dispatch.php (data-business-hours via `mitDispatchViewerHours`, `mitDispatchScheduleFields` in the
    Schedule window), agent/ajax.php dispatch_book (`mitDispatchBeforeBook`: check, then `mitDispatchSaveDetails`, then the email
    ticks), dispatch.js (request() -> window.itflowDispatchExtra, shownAgents() -> window.itflowDispatchAgents, queue card ->
    window.itflowDispatchCardExtra, schedule() fires "dispatch:schedule"), side_nav Dispatch entry (our permission + `mitDispatchNavCount`).
    Week view magnifier (Dec 9, 26.12.8.3 - the user's request; time strips were tried first and turned down: ITFlow's look with the magnifier
    kept): one guarded line at the start of ITFlow's renderWeek hands the week to `window.itflowDispatchWeek(ctx)` (`agent/js/mit_dispatch_week.js`, loaded
    from mit_dispatch_extras.php; ctx = ITFlow's board, queue, schedule / moveEvent / unbook / refreshBoard / loadItems and helpers), which draws ITFlow's
    own table and chips (same classes; `[data-mit-week]`, cells `[data-mit-week-strip]`) with Sortable forceFallback. While dragging, the day under the
    pointer is outlined (`.mit-wk-over`); resting 300 ms on it opens the magnifier `[data-mit-week-mag]` beside it (a time grid of that agent-day, the
    working hours widened to the week's items) where `[data-mit-week-mark]` shows the time (15-minute steps). The drop is read from the pointer (`finish`):
    in the magnifier = that time; on the day itself = ITFlow's rule (queue ticket at the working day's start, a booking keeps its time; same day and agent
    = nothing). Through ITFlow's schedule() / moveEvent(); the queue keeps unbook. No server change. Smoke `47-dispatch-week.spec.js`.
    The Schedule window laid out to fit (Nov 22, the user's choice - a hybrid of ITFlow's window and ours): `layout()` in agent/js/mit_dispatch.js moves
    ITFlow's own elements (no hook) - modal-xl + modal-dialog-scrollable, `[data-mit-ds]`; Booking column (`.col-lg-5`: ITFlow's agent / date / how long /
    visit, our email ticks `[data-mit-dispatch-notify]`) and Ticket column (`.mit-ds-right`: our fields); ITFlow's `[data-dispatch-schedule-ticket]` line in
    the title bar (`.mit-ds-ticket`); `[data-dispatch-schedule-others]` a slim strip (explanation hidden; several = `.mit-many`, Show / Hide); Other assets is
    ITFlow's chip picker (class select2). Smoke 92 checks columns, fit at 1366 x 768 and the strip. Full test (Nov 22): Enter in `[data-merge-reason]` clicks `[data-merge-go]` (the merge form sits inside
    the Schedule form, which would book); the title-bar line drops the reference; the strip's count follows merges; `mitDispatchKeptNotify` ->
    details `notify_kept` (a booked ticket's `mit_ticket_schedule_notify` choice) starts a move's ticks; smoke: second test of 92.
  - Quick ticket (functions/quick_ticket.php): the board it lands on - `mitQuickTicketBoardInput` / `Field` / `Save` (functions/mit_boards.php;
    hooks in agent/modals/ticket/ticket_quick.php, admin/settings_ticket.php, admin/post/settings_ticket.php) - used even when the maker's role can't see that board
    (the user's choice, Nov 22: `mitBoardAfterCreate` accepts exactly the quick_ticket_board when `quick_ticket` is posted). Boards by role, also
    Nov 22: ITFlow's side-menu Tickets count (`agent/includes/get_side_nav_counts.php`) and the client pages' count (`agent/includes/inc_all_client.php`)
    append `mitBoardVisibleSql('tickets')` (one guarded line each); `mitBoardVisibleSql` reads ITFlow's `ticket_helpers` (was our old table).
    Helper picker (`agent/modals/ticket/ticket_helper.php`): only `mitAgentCanWorkTicket` agents offered (one condition). Smoke: 13 (count, quick
    board), 42 (picker).
  - Project tickets apart (functions/project_tickets.php): ours `functions/mit_projects.php` - the calendar split only, `mitServiceTicketsAnd`.
  - Reply To line, Resolve - no response, status first response / reply status, timers, New Ticket status / schedule, recurring made
    ahead, offices, invoice bulk, service accounts, labor costs: ITFlow's. Ours left: invoice bulk's QuickBooks rules (invoiceBulkCan
    'email', invoiceBulkWhyNot), Customer Thermometer skips `ticket_no_response_at`, `mitServiceUserSql` shim (functions/mit_service_users.php)
    for our lists, `mitProfitDefaultBasis` / `mitProfitPartsAdd` (functions/mit_profit.php - laborProfitBasis, laborProfitAdd).
  - Note work times (ticket_replies.ticket_reply_work_*): `functions/mit_reply_times.php` - timesheets read them on the person's own
    clock (`mitReplyPersonClock`) - one zone per entry, the one in force at its start (end converted with the start as anchor); the quick fix stores with that zone (`mitReplyCompanyClock(..., $anchor)`) - scenario-ts-zone-entry; the reply box itself on the agent's own clock (the user's choice, Nov 22 - ITFlow takes company time): `mitReplyViewNow` (#workTimes data-now), `mitReplyWorkFromView` (add / edit_ticket_reply after ticketWorkRange), `mitReplyWorkToView` (note header, edit window), `mitReplyViewZoneHint` (`[data-mit-reply-zone]`) - ITFlow's viewer zone (timezoneToView / FromView); smoke: last test of 95, `mitReplyWorkGuardAdd` / `Edit` (one line each in add / edit_ticket_reply), quick fix from the day panel.
  - Time zone: ITFlow's Preferences field (the user confirmed Nov 23: ticket time lands on a timesheet in the zone in force when the work was
    done, not the zone it was typed in later); timezoneSave calls `mitTsSaveZone` (history in mit_ts_zone_changes) and mitTsSaveZone writes
    ITFlow's user_config_timezone - kept in step both ways.
  - Microsoft 365 mail: ITFlow's Graph send / mailbox (functions/mail_graph.php); mailGraphToken's token request is signed with our
    certificate (`mitMicrosoftTokenFields`, one line); `mitM365MailGraphScopes` reads config_mail_graph_scopes. Our app, certificate,
    calendar app and Outlook stay. Test stand-in: MAIL_MICROSOFT_LOGIN_URL / MAIL_GRAPH_URL in tests/mocks/ms/constants.php.
  - Cron health (functions/cron_health.php, Cron Watch, /health.php): `mitCronExtraProblems` (the Microsoft 365 certificate - one line at
    the end of cronHealthProblems), `mitCronNavHtml` (top-bar warning), `/mit_health.php` = require of health.php. mitUpgradeSecrets
    runs daily from cron/mit_consistency.php.
  - Dev mode (functions/dev_mode.php): `functions/mit_dev_mode.php` bridges `$config_mit_dev_mode` -> `$config_dev_mode` at load - on if either says so; ITFlow's devModeConfigSet sets ours off (`mitDevRetireOldLines`, one line), so after the first switch in Admin > Backup ITFlow's lines alone decide (M067
    writes ITFlow's names), keeps `mitDevAllows` for our integrations and the custom-action hook.
  - Restore (functions/backup_restore.php, queued, cron): `mitRestoreUseTempDir` at the start of backupRestoreRunQueued; setup /
    restore_cli keep `mitRestoreItflowUpdates`.
  - Quotes (functions/quote_pricing.php, quote_images.php): ours `mitPaperAddRow` (posts pricing / cost / price_method / price_percent to
    billing_item_add), `mitQuoteProfitBox`, `mitPaperLineExtras`, `mitApiHideCost` (one line in api/v1/read_output.php - no cost in any
    API read), `mitProductApiColumns`. API keys: `Authorization: Bearer` again (one line in apiKeyFromRequest).
  - Module switches: Purchasing and Dispatch are ITFlow's (moduleOn); ours keeps Timesheets. AI wall: password_history, the Graph token
    and RMM keys are forbidden names.
  - Purchasing (functions/purchase_orders.php, agent/to_order.php / purchase_orders.php / purchase_order.php / receiving.php, settings
    config_po_*, switch moduleOn('purchasing'); "Procurement" above is superseded where it names our pages - those are gone). Ours:
    `functions/mit_procurement.php` (helpers, `mitProcAddItem` = order_items + `mit_order_item_links`, approval and notice hooks),
    `mit_procurement_parts.php` (ticket Parts box, billing parts / To Bill, quote and invoice ordering, `MIT_PART_PROC_STATUS_SQL` - an
    order item ITFlow deleted counts as cancelled, tidy), `mit_procurement_extras.php` (client move, receiving / undo extras, invoice and
    project status, PO line projects - `COALESCE(mit_po_item_projects, the item's own)`), `agent/modals/mit_procurement/po_project.php`
    (Link to a project; handler `mit_po_set_project` in agent/post/mit_procurement_parts.php). Hooks, one guarded line each:
    poMayApprove (`mitPoMayApproveOwn` - whoever shaped it, from ITFlow's audit log), poTell (`mitPoTellSwitches` - po_app / po_email),
    poDecide approve (`mitPoSeenTotalProblem`) + agent/modals/purchasing/po_decide.php (`mitPoSeenTotalField`), poReceive
    (`!mitProcReceiveNoShelf($line)` on the stock condition - ticket parts never go on the shelf; `mitProcAfterReceive` after the
    po_receipts INSERT, inside its transaction: ticket note, ticket_assets, invoice line stock given back, recorded in
    mit_po_receipt_extras), poUndoReceipt (`mitProcUndoReceiptExtras` at the start - throws to refuse), agent/post/purchase_order.php
    po_receive (`mitProcLock('receive')`, `mitProcReceiveReview`), agent/purchase_order.php (`mitPoProjectMenuItem`, `mitPoItemFor` under
    each line), agent/receiving.php (`mitProcReceivingExtras`). Now ITFlow's rules: receiving always shelves own stock and makes assets
    where a type is picked; undoing a receipt needs Full Procurement; draft POs are cancelled, not deleted.
- ITFlow 26.12.1 (Nov 23, 26.12.1.1 - master, 18 commits; database 4.1.1 -> 4.1.7): phone systems (functions/phone.php - FusionPBX, desk phones,
  screen pops, `phone_*` tables), network platforms (functions/rmm_unifi.php, rmm_network.php - UniFi, `rmm_networks` / `rmm_seen`, interface
  links from the platform), rack holders (4.1.3 rack_units slot / holder / position), P&L by quarter, RMM fixes. No name clashes; the report's
  overlaps were word matches (ITFlow's RMM is Tactical + UniFi - our NinjaOne stays). The user chose 26.12.1.1 (ITFlow's version + ours) for it.
  Conflicts: admin/includes/side_nav.php (our Integrations line, then theirs), agent/user/user_preferences.php (our Timesheet section, then
  their My desk phone), agent/post/client.php (our clientDeleteForGood kept - their new phone step moved into it: clientMergeTables now lists
  the phone / rmm tables, and clientDeleteForGood keeps phone_domains, rmm_networks, rmm_seen with client 0, deletes calls / phones / events).
- ITFlow 26.12.2 (Nov 28, 26.12.2.1 - master, 15 commits; database 4.1.7 -> 4.2.1): credential vault key copies sealed with AES-256-GCM / full PBKDF2 key,
  credential_otp_secret encrypted, Logs settings a tab of Admin > Logs, managed-instance history / usage / problem tickets, rack / interface fixes, and late
  invoices reminded together (one statement email a client on the oldest late one's days - cron/nightly_tasks.php). Clean merge; the impact report's one
  "act on" (managed_stat_seat_limit "seat") was a word match. Overlap, the user's choice: invoices QuickBooks chases stay out of the shared reminder -
  `mitQboStatementOwn($statement)` (functions/mit_qbo_billing.php, one guarded line after the statement in nightly_tasks; totals / aging redone) and
  `mitQboNotRemindedSql` on billingReminderClientOldestDue (functions/billing_email.php - the invoice page's next-reminder line). Monthly statements keep
  every invoice. Scenario: second half of `scenario-qbo-nightly.php`.
- ITFlow 26.12.3 + 26.12.4 (Dec 2, 26.12.4.1 - master, 57 commits; database 4.2.1 -> 4.4.1): mail review (one conversation per ticket -
  ticket_mail_threads, [TCK-1] subjects, ticketMailSend($ticket_id, $email, $opts) with no subject; one email to the contact with CCs copied in;
  ticketMailDecide; routing rules, ignored senders, Unprocessed Email; bounces; sender checks; undo send), watchers renamed CCs (4.2.8: `ticket_ccs`,
  ticket_cc_id / _name / _email / _ticket_id, ticketCcEmails / ticketAddCcs), mail secrets sealed (4.3.1, functions/mail_secret.php - mailSecretSeal /
  mailSecretOpen with the backup key), identity providers (functions/identity_provider.php, login_provider.php - client/login_microsoft.php now only
  requires it), passkeys, Markdown documents, ticket pictures as files, work orders / spec sheets, autopay offers, card expiry, contact alternate email.
  The user's choices: our portal Microsoft 365 organization check kept on ITFlow's providers - `$GLOBALS['mit_entra_tenant']` (one line in
  identityProviderIdentity's microsoft branch) + `mitPortalEntraCheckAccounts($row, $accounts)` (functions/mit_common.php, one line in login_provider.php
  after identityProviderAccounts; takes the portal account off, logs; agents untouched; scenario-portal-entra-tenant.php); ITFlow's timer fix (ours was
  already retired in 26.12). Followed: booking emails (ticketMailSend 'to_ccs', the client's under the ticket's subject with CCs in email_cc), Outlook's
  invite clean-up and our notification rows read ticket_ccs; the M365 certificate marker is written sealed and mitMicrosoftTokenFields opens a sealed
  one; the portability check opens it too; the parser's agent check (mitAgentCanWorkTicket) sits on ITFlow's new `$who = 'agent'` branch of addReply.
  ITFlow now cuts the email subject itself (our 500-character fix taken as theirs) and re-applies the SLA on an API priority change. Conflicts:
  agent/asset.php, files.php, tickets.php, ticket.php (ours + theirs), inc_all_client.php / api tickets update / login_microsoft.php (theirs),
  agent/post/client.php (our clientDeleteForGood), client footer, mail_queue (our inline images line on theirs), the parser, functions/ticket.php.
- 26.12.4.1 functional pass (Dec 3, 4 testers on t1-t4) - fixes: ITFlow's REST API keeps our QuickBooks rules - `mitQboApiCheck($kind, $id)`
  (functions/mit_qbo_billing.php: 'invoice' = mitQboInvoiceLock, 'email', 'payment', 'payment_edit' = `mitQboPaymentFromQbo`; a 400 JSON answer), one
  guarded line each in api/v1/invoices/update / cancel / delete / mark_sent / send, payments/create / update / delete, `api/v1/billing_lines.php` (invoice
  lines' update / delete) and invoice_items/create.php (replaces its old mitQboInvoiceLock line); scenario `scenario-qbo-api.php`. ITFlow's autopay offer
  is off while QuickBooks is connected (the user's choice) - `mitQboAutopayBlocked`, one line in autopayOfferBlocked (functions/billing_pay.php). The
  Schedule window opens on a booked ticket's kept email choice (`mitScheduleKeptChoice`, `data-mit-kept`; a visit change still brings that kind's
  defaults until a tick is touched). Helpers in the To line: their own name, "Helping on this ticket" as the picker's description (first data-description wins over ITFlow's),
  footnote "you are helping" (`mitReplyRecipientsHelperFootnotes`, one line at the end of ticketReplyRecipientsPick). Diagrams: also found by alt text
  "draw.io diagram" / "Diagram" (`MIT_DIAGRAM_ALTS`, ITFlow's Markdown keeps no class; new ones inserted with alt "draw.io diagram"), and
  `mitDiagramDocumentSave` on a Markdown document changes `document_markdown` (markdownSaveImages + markdownToHtml) and keeps the version's Markdown.
  Scrub: a closing quote isn't part of the word after "password". Portal tenant refusal logged once: `$GLOBALS['mit_entra_refused']` is the reason in
  ITFlow's failed sign-in line (one line in login_provider.php). `scripts/mit_test_copy.sh` drops the copy's database first (old tables stayed).
  Booking emails to site / primary / extra addresses go through ticketMailSend 'recipients' (the ticket's conversation) - the hook line in ticketMailSchedule.
  Contract hours on renewal (Dec 3 - the user's month-to-month unlimited contracts, renewing on the 2nd, sent every ticket after Dec 1 to To Bill):
  ITFlow's `contractHoursEnsureMonthly` made the month's block once, ending at the term's last day, and the next night's renewal never stretched it -
  it now UPDATEs the month's block to the month's end / new last day when it already exists (plain fix in functions/contract_hours.php, no marker);
  `agent/contract.php` says "Month over" for a past unlimited block (`mitContractHoursUnlimited`). Scenario `scenario-contract-renew-midmonth.php`.
  Calendar move dialog (the user's request, Dec 3): `mitWhat` in ITFlow's `agent/js/calendar.js` moved() (lines marked MountaineerIT) puts the ticket's
  client: title (`[data-mit-move-what]`, from the event title) above the text of the ticket / helper move and resize questions; smoke: last test of 08.
- ITFlow 26.12.5 (Dec 4, 26.12.5.1 - master, 9 commits; database 4.4.1 -> 4.4.3): Knowledge Base in Markdown (`kb_article_markdown` - kb_article_content
  stays the HTML, so the AI helper's library reads it unchanged) and a KB API, passkeys opening the vault, cron jobs "not in use" (`not_in_use` in
  includes/cron_jobs.php) and stray crontab lines, API / service accounts off the agent seats. Clean merge; the impact report's three "act on" were a
  word match (cron's dispatch beat), ITFlow's own service accounts and markdownSaveImages' new optional `$folder` (ours passes the default). 26.12.4.1 was
  never promoted, so its notes go out under 26.12.5.1.
- ITFlow 26.12.6 + 26.12.7 (Dec 7, 26.12.7.1 - master, 29 commits; database 4.4.3 -> 4.5.2): a shorter admin (Settings 6 entries, Users / Lists /
  Integrations / Update hold their pages as tabs - `adminNavGroups()` / `adminNavGroupTabsHtml()` in functions/settings.php; Settings > Tickets has
  Ticket Statuses / SLAs / Email Rules as tabs, Billing has Quotes / Purchase Orders / Taxes / Payment Methods; one tile grid on the overview), about 40
  settings dropped or folded (4.4.8, 4.5.0), several made each agent's own (4.5.0 start page / timer; 4.5.1 user_config_notify_assigned_email,
  _notify_helper_replies, _board_by_hand; 4.5.2 the weekly summary), the login key gone (4.4.9), API keys only in the X-API-Key header (a key in the
  address refused - apiKeyInAddressAccepted(); the user chose to move MSP Align to the header rather than keep accepting it), booking fields renamed for
  web application firewalls (book_at / book_minutes / book_onsite / book_agent - the old names still accepted; tests use the new), linked assets,
  warranty lookup, a Vendors permission, every post packed past WAFs (js/http.js). The user's choices: ITFlow's per-agent assignment / helper emails
  (ours were already retired in 26.12); our notice rows by topic. What of ours moved:
  - Notifications page removed: `mitNotificationSections($group)` (functions/mit_notifications.php) - 'tickets' (booking email defaults
    `#section-mit-scheduling` + board notices `#section-mit-tickets-service-boards`, one line after ITFlow's "Emails about a ticket" section in
    `admin/settings_ticket.php`, saved by `mitNotificationsSave($_POST)` merged into `$mit_changed` in admin/post/settings_ticket.php) and
    'purchase_order' (one line before the save bar in `admin/settings_purchase_order.php`; `$mit_lines` passed to its settingsSave); timesheets through
    `mitNotificationSwitchesHtml('timesheets')` on Admin > Timesheets' Settings tab (`[data-mit-ts-notices]`, saved by mit_ts_settings_save). Each form
    posts `mit_notify_present` = its group; a save touches only that group (switch tuples carry the group as their 5th item).
  - Integrations: `mitIntegrationPages()` / `mitIntegrationCards()` (functions/mit_settings_index.php) - one `array_merge` in adminNavGroups'
    integrations pages and one line at the end of `integrationsOverview()`; each of our six admin pages prints `adminNavGroupTabsHtml('integrations')`
    above its card. `admin/includes/mit_integrations_nav.php` deleted. Our settings pages lost their 'group' key.
  - Quick ticket settings gone (a quick ticket starts as New Ticket does): our board field (`mitQuickTicketBoardField`, "Board quick tickets land on")
    sits at the end of Settings > Tickets' New tickets section.
  - Microsoft 365 mail: Connect asks for the account (`prompt=select_account`, ITFlow's - our mitM365ConnectPrompt removed); Test OAuth for Microsoft
    is ITFlow's mailMicrosoftCheck; its new `mailMicrosoftExchangeToken` (functions/mail_graph.php) passes its fields through mitMicrosoftTokenFields
    (one line), and admin/oauth_microsoft_mail_callback.php builds `$mit_token_fields` for ITFlow's mailGraphHttp.
  - calendarSources needs a 'part' (moduleOn) - our Outlook busy source has 'calendar'. Project bookings are ITFlow's PROJECT_TICKET_COLOR (#8e44ad).
  - Tests: PO approval is `config_po_approval_over` alone (NULL = none, 0 = every one), reminders are `config_invoice_reminder_days` alone, the quotes'
    From address went into the Billing one; scenario-api-key-ways expects a key in the address refused and flagged (`api_key_address_at`).
  - Functional pass (Dec 7, 4 testers): the Tickets toolbar's buttons column always takes its own width at 992 px+ (`mitListViewResetButton`'s
    <style>, keyed on our Reset link - ITFlow's Kanban Sort menu let the client filter cover Reset); a refused "Logo on ITFlow's screens"
    upload says why (`$GLOBALS['mit_brand_logo_problem']` -> `mitBrandLogoProblem()`, one line after settingsSaid in admin/post/settings_company.php);
    MSP Align's card says Off when set up but switched off; a bad "Also email" address is reported in the save message. Tests: smoke 03 (Theme
    in Company Details, Reset), 79 / 87 (the new admin menu), the integrations' specs look for their tab; scenario-board-quiet runs on a copy.
- ITFlow 26.12.8 (Dec 7, 26.12.8.1 - master, 20 commits; database 4.5.2 -> 4.5.6): menus into tab groups (`functions/agent_nav.php` agentNavGroups -
  Recurring Tickets a tab of Tickets, Recurring Invoices / Unbilled Time / a client's Income tabs of Invoices, Dispatch a tab of Calendar, Racks of Assets,
  Certificates of Domains, Texts of Calls ...), one Bulk Action Edit window per list (functions/bulk_edit.php), Edit Ticket sets contact / vendor / project
  / assets and the SLA (Planning tab - its Change SLA window is gone; a hand-picked plan is kept on later edits - our 26.12.1 fix taken as theirs),
  Reports 35 -> 24, project phases (4.5.4), ticket attachments to Files (4.5.5), Internal tickets with no client (4.5.6 `tickets.ticket_internal`),
  projects across clients again, portal / help center light or dark (`js/portal_theme.js`), user_config_calendar_first_day and the two dashboard
  columns dropped (4.5.3). The user's choices: Dispatch's "This week" card goes with ITFlow (our board line on dispatchWeekStats went with it); our
  in-place SLA picker stays in the Details box (fallback = ITFlow's Edit Ticket Planning tab); our dark-email fix also in the portal (one line in
  `client/includes/footer.php`). What moved: the menu's To Bill label / parts count and Dispatch's count are one guarded line at the end of
  agentNavGroups (`mitAgentNavGroups` in functions/mit_to_bill.php - Unbilled Time named "To Bill" with parts added to its count; Dispatch taken
  out of the calendar group into a 'dispatch' group of its own - the user's choice, Dec 7: Dispatch under SUPPORT, not a tab of Calendar - shown by one
  block after Tickets in agent/includes/side_nav.php (`[data-mit-nav-dispatch]`, count mitDispatchNavCount; smoke 14 / 51)) - the client_side_nav lines are gone; Dispatch's permission stays in dispatchCan; client delete keeps
  clientDeleteForGood with ITFlow's new steps folded in (other clients' tickets off this client's projects, project_phases); the trips bulk Edit keeps
  our timesheet locks per field (`$mit_value` in agent/post/trip.php); dashboard / client overview "To bill" tile counts keep our every-ticket / boards
  lines. Our features take client 0 already (helpers, parts not billed without a client). Smoke 59 (portal test).
  Functional pass (Dec 7, 4 testers): parts on tickets with no client are left out of the To Bill count (`mitUnbilledPartsCount`; scenario-parts-internal);
  our Billing menu entries (Usage Review, Invoice Approvals, QuickBooks Batches) need Sales, not Purchasing (`side_nav.php` - they sat inside ITFlow's
  poLevel block; smoke 79); Bill Phase (`agent/post/project_phase.php` bill_project_phase) refuses an invoice in a QuickBooks batch (`mitQboGuardInvoice`,
  smoke 66 door), Income's bulk Edit leaves payments that follow QuickBooks (`mitQboPaymentFromQbo`, `$mit_qbo` in agent/post/income.php; smoke 66), the
  QuickBooks strip hides ITFlow's Add Unbilled Work (`invoice_add_unbilled`); a client's PO line may go on an internal project and our project pickers offer
  internal projects (`mitPoSetProject`, `mitProcProjectOptions` - ITFlow's rule now; scenario-procurement-project); Dispatch's details clear
  ticket_internal when giving an Internal ticket a client (`ticketInternalSql`; scenario-dispatch-internal); the trips bulk Edit holds every field of a
  timesheet-locked trip with its own message (smoke 76); ITFlow's `ticketMergeInto` cancels a merged ticket's booking (plain fix in functions/ticket.php -
  Dispatch's merge did it, the Merge window didn't; scenario-merge-booking); an Internal ticket's reply box opens on Internal note (smoke 43).
  The user's choices after the pass: time on an Internal ticket is never billable on timesheets and always counted, Internal notes included
  (`mitTsInternalTicketSql` in functions/mit_reply_times.php, used by `mitTsBillableSql` and `mitTsPublicNotesSql`, and mitTsReplyTimeGuard;
  scenario-ts-internal-tickets); a project ticket never takes an SLA, not even one picked on Edit Ticket's Planning tab (plain fix in ITFlow's
  applyTicketSla - the forced id goes through projectTicketsSlaOff too; edit_ticket logs the SLA change only when it was set; scenario-picks-project);
  the dashboard's and client overview's "To bill" tiles count parts on tickets (one guarded line each in functions/dashboard.php dashboardAttention
  and functions/client_overview.php - `mitToBillPartsCount`; smoke 85).
- ITFlow 26.12.9 (Dec 11, 26.12.9.1 - master, 24 commits; database 4.5.6 -> 4.6.7). Like 26.12, ITFlow took in features of ours, its updates
  copying our data: timesheets and payroll (4.5.9 - functions/timesheets.php, timesheet_california.php, timesheet_leave.php; charge_codes, timesheets,
  timesheet_entries, timesheet_people, leave_*, timesheet_* tables; module switch config_module_enable_timesheets), percentage discounts / minimum
  commits / unlimited contract hours (4.5.8 - *_discount_percent, products.product_never_discounted, item_minimum, contract_unlimited_hours /
  contract_block_unlimited), Calendar Sync (4.6.6 - functions/calendar_sync*.php, calendar_connections / calendar_sync_items / calendar_busy, Account >
  Calendar, Admin > Integrations > Calendar Sync; people Reconnect once), the Dispatch Week magnifier, invoice bulk windows, dark-mode email colours
  (js/pretty_content.js) and our contract / client delete / API fixes. Also 4.6.0-4.6.4: credentials / assets / contacts / certificates linked many to
  many (asset_contact_id, contact_location_id, credential_asset_id / _contact_id, certificate_domain_id, contact_vendor_id, vendors' contact columns
  dropped - contact_assets, contact_locations, asset_credentials, contact_credentials, certificate_domains, vendor_contacts; contactOnlyLocationSql).
  The user's choice (Dec 11): ITFlow's versions, our extras as hooks. THIS SUPERSEDES the per-feature notes above (Timesheets, Outlook calendar per tech,
  Percentage discounts, Minimum commits, Unlimited support hours, Dispatch Week view magnifier, Emails' own colours in dark mode) wherever they differ.
  Retired: functions/mit_timesheets.php, mit_ts_california.php, mit_ts_holidays.php, mit_leave.php, mit_timesheet_view.php, mit_invites.php,
  mit_outlook.php, mit_discount.php, mit_minimum.php, mit_contract_unlimited.php, our timesheet pages / admin page / report / Modules switch
  (mitModuleOn('timesheets') = ITFlow's moduleOn), agent/js/mit_dispatch_week.js, js/mit_dark_content.js, cron mit_outlook_sync (M073 removes its row
  and our module_timesheets / notify_timesheet_* settings). Our old tables stay one release, unread. Kept on ITFlow's code:
  - Mileage and purchases paid with payroll (functions/mit_reimbursements.php): one guarded line each in ITFlow's timesheetDecide approve
    (`mitReimbPayrollProblem` first, then `mitReimbOnApprove` = mitReimbRecordExpenses + mitReimbPayrollClose, its words added to the message) and
    timesheetReopen (`mitReimbPayrollUndoProblem`, `mitReimbPayrollUndo`); timesheetPayBackState (`mitReimbPayBackLabel` - "Goes to payroll") and
    timesheetPayBackBox (`mitReimbPayBackWarning` - no rate / company-vehicle trips `[data-mit-ts-rate-missing]`, `mitReimbPayBackFooter`). Settings:
    "Mileage and purchases" `#section-mit-payback` on ITFlow's Admin > Settings > Timesheets (`mitReimbSettingsSection` - one line before its save bar;
    `mitReimbSettingsSave` lines into its settingsSave); the rate is ITFlow's config_mileage_rate (Settings > Billing). cron/mit_timesheets.php ("Timesheet
    Pay-back") only runs mitReimbRecordEnded (approval off). The ticket's Add a purchase / receipts and our trip / expense locks are unchanged.
  - Time zone history (functions/mit_ts_zones.php): `mitTsZoneLocalDate` (one line at the start of timesheetLocalDate), `mitTsZoneOf` (timesheetReplyRows'
    zone), `mitTsSaveZone` from ITFlow's timezoneSave (mit_ts_zone_changes, from after the last submitted / approved timesheet). Scenario
    `scenario-ts-zone-history.php`.
  - Calendar Sync on our calendar-only app with the certificate: one line in calendarSyncMicrosoftTokenCall (mitMicrosoftTokenFields) and one in
    calendarSyncHttp (`mitMicrosoftTestUrl` - a test install's stand-in); MIT_M365_CAL_PERMISSIONS_VERSION 3 adds agent/user/calendar_sync_return.php to
    the app ("Update permissions" on the Microsoft 365 card), then `mitM365CalendarSyncAdopt` sets Calendar Sync's tenant / client id / the marker sealed
    by calendarSyncSeal (never over an app typed in there); `mitM365Forget` empties it when ours. Scenario `scenario-calendar-sync-cert.php`.
    Set up from Calendar Sync's own page too (Dec 18, 26.12.12.2 - the user's report: the page showed ITFlow's empty fields, the setup was only on
    Settings > Mail's card): `admin/includes/mit_calendar_sync_card.php` (one require after settingsPageStart in ITFlow's `admin/settings_calendar_sync.php`;
    `#mitCalendarSyncSetup[data-mit-calendar-sync-setup=ours|update|make|other|no-app]`) runs the device-code sign-in with purpose `calendar` (no
    calendar app - our main app made automatically) or `calendar_update` (permissions below 3), then reloads onto the page. An app typed in there is
    left alone ('other'). Smoke: last test of 82.
  - Round-robin skips leave on ITFlow's timesheet_entries (charge_code_kind leave) and out-of-office in calendar_busy; Dispatch's asset list marks the
    contact's assets through contact_assets; booking site contacts use contactOnlyLocationSql. API: mit_timesheets / mit_payroll / mit_charge_codes /
    mit_leave read ITFlow's functions (field names as before); mit_discount_percent / mit_minimum_lines / mit_unlimited_hours read ITFlow's columns
    (mit_discount_product_id always null - QuickBooks discounts go to "Discounts go to"). .htaccess: ITFlow's caching block, draw.io left out of it.
  Tests removed with the features (smoke 05, 19, 31, 41, 45, 47, 55-57, 59, 70, 71, 74, 75; their scenarios).
  Speed pass (Dec 11, the user's request - every page fast on a computer and a phone): a copy grown to 60,000 tickets / 360,000 replies /
  611,000 logs / 15,000 invoices / 1,500 clients (copy 9, `itflow_t9`, made-up rows by INSERT ... SELECT from seq_1_to_N), every reachable
  agent / admin page crawled as admin and as a technician (server time, HTML size, page elements, phone width 390 px for sideways scroll).
  Profiled with php-excimer (installed for it, then switched off). Found: `mitTsZoneClean` built PHP's zone list for every ticket note and
  `mitTsZoneAt` re-worked each change's first day per call - timesheet pages 7-14 s; now `mitTsZoneKnown` (list once a request), changes worked
  out once a person (`mitTsZoneChanges` keeps 'from'), the lock check in mitTsZoneLocalDate once a person and day. Guard: last check of
  `scenario-ts-zone-history.php` (60 changes, 20,000 lookups < 0.5 s - 2.6 s before). Our code adds about 5-10 ms to an ordinary page. Left as
  ITFlow's: the Kanban draws every open ticket (6.7 MB of HTML at 1,500 open), the Tickets tab counts (0.15 s), Client Profitability and Audit
  activity (about 0.9 s), My activity's log count (1.5 s with 600,000 rows on one person). No page scrolled sideways at phone width.
  Put back on ITFlow's code after the merge (the user's choice, Dec 11 - they had dropped out):
  - Note times from the day panel: `functions/mit_ts_entries.php` (mitTsEntryExtras - one line on each entry in ITFlow's timesheetViewDays: reply_id,
    editable; mitTsEntrySet - Support edit, client in reach, not a day to come, timesheetWhyLocked / timesheetDayLock / timesheetReplyTimeLock, stays on its
    day, person's clock -> company via mitTsZoneOf, audit line, timesheetNotifyChanged), `agent/mit_ts_entries_ajax.php` (answers as timesheet_save_day),
    `agent/js/mit_ts_entries.js` (Start / End form, "After the one before" `[data-mit-entry-after]`); hooks in ITFlow's `agent/js/timesheet.js` (entriesHtml's
    times through window.mitTsEntryWhen, `data-mit-entry` on the row, window.mitTsDayApply before openDay) and `agent/timesheet.php` (our script). Scenario
    `scenario-ts-entry-times.php`, smoke: second test of 09.
  - Timesheet notice switches: three lines in ITFlow's timesheetNotify (mitNotifyOn timesheet_app / timesheet_email); the switches on Admin > Settings >
    Timesheets (`mitNotificationSections('timesheets')`, saved with mitNotificationsSave in its settingsSave). Scenario `scenario-ts-notices.php`, smoke 88.
  - Closure days changed on Admin > SLAs: `functions/mit_holidays.php` (mitHolidaySave - date clash refused, restampOpenSlaTickets on a move, a moved day's
    fills through timesheetClosuresChanged, a renamed day's notes renamed - open timesheets only), pencil `mitHolidayEditButton` (one line in the closure
    days' rows of `admin/sla.php`), `admin/modals/mit_holidays/holiday_edit.php`, `admin/post/mit_holidays.php`. Scenario `scenario-holiday-edit.php`, smoke 39.
  - The QuickBooks discount's own account on ITFlow's percentage discount: `functions/mit_discount_account.php` (the document's discount product in
    mit_billing_discounts - percent 0; an invoice falls back to its recurring invoice's, then the quote's) - picker `mitDiscountAccountField` under the
    Discount box in billing_form.php while QuickBooks is connected, saved / copied by one line each in agent/post/invoice.php, quote.php,
    recurring_invoice.php; `mitQboDiscountLine` posts to its category's account, else "Discounts go to". Scenario `scenario-qbo-discount-account.php`, smoke 91.
  - Employment on the user's account (Dec 15, 26.12.10.4 - the user's report: after the update no pay type in user accounts and techs couldn't find their
    timesheet): `functions/mit_ts_employment.php` - `mitTsEmploymentField` (Employment select `mit_pay_type` + "Keeps a timesheet" `mit_ts_keeps`,
    `[data-mit-ts-employment]`, a red note `[data-mit-ts-module-off]` while ITFlow's Timesheets module is off) - one line after officeUserField in
    `admin/modals/user/user_form.php`, and for an admin's own account in `agent/user/user_preferences.php` (saved in `agent/user/post/profile.php`, audit line);
    `mitTsEmploymentSave` - one line each in `admin/post/users.php` add_user / edit_user (edit adds its words to `$changes`); an invite keeps the choice in
    mit_settings invite_employment_<id> (`mitTsEmploymentInviteSave` after userInviteSave, `mitTsEmploymentInviteApply` - one line in ITFlow's userInviteAccept).
    Writes ITFlow's timesheet_people (contractor clears california_from). M075 switches config_module_enable_timesheets on once where it is off but
    timesheets / timesheet_entries / our old mit_timesheets / mit_time_entries have rows; `mitConsistencySettings` warns when it is off with timesheets kept in
    60 days. California rules (the user's report - a tech's Monday had no Work times, Tuesday did: their "from" date was the day it was switched on in
    ITFlow's People window, which fills in today): M076 gives everyone on the rules under our build (mit_timesheet_people ca_rules 1, or NULL / no row and
    hourly), not a contractor now, california_from = mit_settings ts_ca_start (else 2000-01-01) where missing or later - 4.5.9 copied only people with a row.
    `mitTsCaDefaultFrom` (the person's pay period's first day) prefills ITFlow's `admin/modals/timesheet/timesheet_person_edit.php` date (one line) and is the
    date `mitTsEmploymentSet` gives a new hourly person / one changed to hourly with no rules (as our build's "on for hourly"). Time zone: `mitTsZoneUserField`
    / `mitTsZoneUserSave` (ITFlow's timezoneField / timezoneSave on Admin > Users > Edit - one line each), `mitTsZoneNotice` (one line in `agent/timesheet.php`:
    `[data-mit-ts-zone-check]`, `agent/js/mit_ts_zone.js` shows it when the browser's clock differs, "Use <zone>" posts `agent/mit_ts_zone_ajax.php`).
    Scenario `scenario-ts-employment.php`, smoke `05-ts-employment.spec.js`.
- ITFlow 26.12.10 (Dec 11, 26.12.10.1 - master, 27 commits; database 4.6.7 -> 4.7.2; merged with 26.12.9.1's unpushed work as one update - the
  user's choice): Finance > Income renamed Payments (agent/payments.php; handlers still agent/post/income.php - our QuickBooks lines there unchanged),
  client local time, credentials in an external vault (4.7.2), autopay pays what is past due (`autopayPastDue` / `autopayPayPastDue`), Managed
  Instances under Support (4.7.0 / 4.7.1), list layout, unlimited hours with an after-hours rate, and 4.6.9: every invoice a recurring invoice makes
  is emailed (recurring_invoice_auto_send / _email_notify dropped). The user's choice: keep "Kept as a draft" per recurring invoice -
  `functions/mit_recurring_drafts.php`, M074 `mit_recurring_invoice_drafts` (recurring_invoice_id PK FK CASCADE; a row = draft), copied before 4.6.9 by
  `mitBeforeItflow469` (functions/mit_db_upgrade.php - draft where auto_send 0 or email_notify 0; M074 makes the table and copies again if the
  columns are still there); `mitRecurringDraftField` (one line in billing_form.php's recurring block, `[data-mit-recurring-draft]`),
  `mitRecurringDraftSave` (one line each in agent/post/recurring_invoice.php add / edit, history line), `mitRecurringKeptDraft` on recurringInvoiceGenerate's
  `$mit_hold` (now also the email condition: `!$mit_hold && config_smtp_provider`), `mitRecurringDraftWhy` (agent/recurring_invoice.php: `$send_to`
  emptied, Sending line `[data-mit-recurring-draft-why]`). QuickBooks: `autopayPastDue` returns nothing while `mitQboAutopayBlocked` and skips invoices
  `mitQboTakesPayments` (two lines in functions/billing_pay.php). Scenarios `scenario-recurring-drafts.php`, `scenario-qbo-past-due.php`, smoke 48.
  Promoted to production Dec 12 (PR MountaineerIT/ITFLOW#57, practice update skipped - the user's choice); numbering goes on at 26.12.10.2.
  Side menu (Dec 11, the user's choice): ITFlow's Timesheets entry moved out of TOOLS under a TIME heading of our own (`[data-mit-nav-time]`) just
  before it - in agent/includes/side_nav.php the Timesheets block now comes before the TOOLS heading, whose condition no longer counts Timesheets. Smoke:
  last test of 87.
- ITFlow 26.12.11 + 26.12.12 (Dec 17, 26.12.12.1 - master, 89 commits; database 4.7.2 -> 4.8.6; promoted to production Dec 18 - PR MountaineerIT/ITFLOW#59, practice run on a production backup skipped; numbering goes on at 26.12.12.2): a rebuilt ticket page (a thread with tabs
  All / Public / Internal / Parts / Trips / History, `.ticket-msg-request` for the request; forms posting to post.php go without a reload -
  agent/js/ticket_live.js, `window.itflowLive`; SLA / Category / contact / site / vendor picked in place - ticketQuickSet), ITFlow's own ticket
  parts (4.8.5, functions/ticket_parts.php - stock comes off the shelf when a part is billed; Unbilled Time lists them), vendor CCs / waiting on the
  vendor, ticket people, quote signing, logos (4.7.9 company_logo_dark / square logos, companyLogos()), Company Details in tabs. The user's choices
  (Dec 17) - THIS SUPERSEDES the notes above wherever they differ:
  - Parts: ITFlow's, ours as add-ons - `functions/mit_ticket_parts.php` (required from mit_procurement.php), M077 `mit_ticket_part_extras`
    (ticket_part_id PK FK ticket_parts CASCADE: source stock | order | other, order_item_id, unit_cost, old_part_id UNIQUE) - M077 copied every
    `mit_ticket_parts` row into ticket_parts (a cancelled order not billed = not billable; unbilled stock parts' stock put back with a 'returned' move,
    as ITFlow takes it when billed; mit_reimbursements.part_id remapped). Hooks, one guarded line each: `mitPartOrderField` in ITFlow's
    `agent/modals/ticket/ticket_part.php` ("Comes from" `[data-mit-part-source]` - radios `mitPartSource{Stock,Order,Other}`; our cost
    `[data-mit-part-cost]` for ticketPartCanPrice(2) only), `mitPartAfterSave` after ticket_part_save in agent/post/ticket.php (order item made / kept
    in step / cancelled via mitProcAddItem; a part on a PO stays to order), in functions/ticket_parts.php `mitPartBillProductId` (to order / on hand
    billed without the product), `mitPartWritesOffStock` (ticketPartWriteOff), `mitPartDeleteProblem` (refuses a part ordered and not received;
    cancels a waiting item), `mitQboInvoiceLock` in ticketPartsBillInvoice (an invoice in a QuickBooks batch - covers the ticket's Invoice window,
    Add Unbilled Work, Unbilled Time); `mitPartOrderBadge` beside the part name in the Parts tab (`[data-mit-part-badge]` waiting / ordered /
    received / cancelled / other). Retired: mitTicketParts*, the Parts box, our part / Bill parts windows, our To Bill merge (functions/mit_to_bill.php
    keeps only mitAgentNavGroups - the "To Bill" label and Dispatch's group), js/mit_to_bill.js, mitPartLineQtyProblem, mitTicketPartsDeleting /
    LineGone. Receiving / undo, client move, profit (`COALESCE(unit_cost, product_cost)`), QuickBooks line categories, consistency, API
    (`mitApiPartSave`) and payroll purchases (an ITFlow part, source other) read ticket_parts + extras. `mit_ticket_parts` stays one release, unread.
    Scenario `scenario-ticket-part-extras.php` (add-ons + M077), smoke 06 / 63.
    Functional pass (Dec 17): M077 puts back only what the ledger shows our old parts took for that ticket and product ("Used on ticket <ref>" /
    "Returned from ticket <ref>..." moves - a part added while its product kept no stock count took nothing), records what a billed part took in
    ITFlow's `ticket_part_stock_taken` (its line has no product - `mitPartBillProductId` / `mitPartWritesOffStock` then never take it again), treats a
    part "billed" on a line that no longer exists as to bill, and never copies a part twice (`mit_settings` ticket_parts_moved_through). `mitProcTidy`
    clears `mit_order_item_links` ticket ids of deleted tickets. A payroll purchase put on Parts by someone without Sales edit is billed at its cost
    (ticketPartSave drops their typed price) - the user's choice. Beta ran the first M077 before these fixes: M079 takes off what it put back beyond
    what the old ledger shows taken ('adjusted' move "Ticket <ref> - M079: put back in M077 but never taken") and fills ticket_part_stock_taken for
    migrated billed stock parts still at 0 (nothing to do where the fixed M077 ran; scenario `scenario-m079.php`). Production (Dec 18, 26.12.12.3 - the user's report: some parts gone
    after the update): ITFlow's ticket_part_name is NOT NULL and M077 turned an empty old name into NULL, so the first part with no name threw, M077
    stopped there (not recorded - M078 / M079 not run either) and every later part stayed in mit_ticket_parts. M077 now names it after its product
    (else "Part" / "Purchase"), fills a missing created time, catches a failed INSERT (App Logs Error) and holds the cursor
    (ticket_parts_moved_through) behind it so the next run tries it again; the next `update_cli.php --update_db` copies the rest. Read-only
    `scripts/mit_parts_check.php [TCK-n | --all]` lists each old part's new part, or why it isn't shown (not copied, ticket with no client,
    Accounting off). Scenario: the no-name part in scenario-ticket-part-extras. To Bill (ITFlow's Unbilled Time) lists a part only once its
    ticket is resolved / closed, as ticket time - our old To Bill listed every part not billed; the user chose (Dec 18) to keep ITFlow's rule. The user's choices after the pass
    (Dec 17): a part on a purchase order keeps its quantity and product - `mitPartEditProblem` (one guarded line in ITFlow's ticketPartSave after the
    quantity is read; the window makes them read-only); someone changed to Salaried comes off the California rules (`mitTsEmploymentSet` - our old
    rule, switched on again in Timesheets > People; ITFlow's timesheetCaOn looks only at contractors); work done before a zone change stays dated by
    the zone in force then (the Nov 23 rule).
  - Ticket layout retired (agent/js/mit_ticket_layout.js gone); kept in `agent/js/mit_ticket_read.js` (from mitTicketLayoutHtml): the Read tick in
    `.ticket-msg-request .ticket-msg-head` (`[data-mit-ticket-read]`, `#mitTicketRead`, mit_user_preferences ticket.read "t<id>"), and the reply box
    opening on Public note / Internal note for an Internal ticket (`internal` in window.mitTicketRead; clicked on `load`, after ITFlow's script -
    ITFlow's own comment says no public default - the user confirmed Dec 17: keep ours, "smoother"). Both are applied again on ITFlow's `ticket:refreshed` (the live page redraws the request) and the box reopens after `ticket:reply-sent`; `agent/js/mit_ninjaone.js` re-runs on `ticket:refreshed` too. mitAjax scope only read / unread. Our Mileage & purchases card is
    its own card again (`[data-mit-reimb-card]`, nothing when empty - ITFlow's Trips are a tab). Smoke 43.
  - The Linked box (ITFlow's `#ticketLinked` - eight labelled tabs crowded the side column; the user's choice, Dec 17) shows only its filled tabs:
    `agent/js/mit_ticket_linked.js` + a few CSS lines, both from mitTicketLayoutHtml (no line in ITFlow's file) - a tab without ITFlow's
    `.ticket-linked-tab-count` is hidden, the strip becomes flex (`data-mit-linked-shown`), nothing linked = only the + and `[data-mit-linked-none]`;
    a kind picked from the + menu opens its tab after the live redraw (ticket:refreshed). Smoke: "linked box" test of 43.
  - The ⋮ menu (ITFlow's `.ticket-actions .dropdown-menu`, 22 entries - the user's choice, Dec 17) in groups with a search box: `agent/js/mit_ticket_menu.js`
    (+ CSS, from mitTicketLayoutHtml) moves ITFlow's own items - never rebuilt - under headings Ticket / Add / AI / Move & copy / Billing (placed by
    marker: data attribute, link or icon - GROUPS in the script; one it doesn't know goes under "More", `[data-mit-menu-in="other"]`), Print / Copy
    number / Copy link / Shortcuts as an icon row (`[data-mit-menu-row]`), Delete last. "Find an action" (`[data-mit-menu-find]`, focused on open
    except on touch screens) filters label + title, Enter runs the first left, Escape clears first (capture-phase keydown, before Bootstrap's).
    Re-check GROUPS when ITFlow changes the menu's icons. Smoke: "ticket menu" test of 43.
  - Pictures from other sites in ticket messages show straight away (the user's choice, Dec 17): one guarded line at the start of ITFlow's
    ticketRemoteImagesHold (functions/ticket_pictures.php) returns the HTML as it is while `mitRemoteImagesShown()` (functions/mit_ticket_layout.php)
    is true - no "Show Pictures" note (ITFlow held them back so a sender's tracking pixel can't tell when an agent read it). Smoke: "email pictures" test of 43.
  - Pickers: SLA and Category are ITFlow's (`quickPick('sla'|'category')`, ticketQuickSet - which refuses an SLA on a project ticket itself);
    functions/mit_ticket_picks.php keeps only `mit_board`. Smoke 15.
  - Logos: ITFlow's - M078 copies mit_settings brand_app_logo into companies.company_logo_dark when that is empty; mitBrand* functions,
    css/mit_login_plain.css and smoke 21 removed.
  - Files: New Diagram is a button beside Upload (`mitDiagramNewButton`, `[data-mit-diagram-new]`) - ITFlow's Upload menu went.
  - Taken as ITFlow's: "That page needs a client" (our inc_all_client.php fix), API reads log only failed queries (a missing id no longer logged - our
    26.11.8.6 rule superseded).
  - ITFlow renamed dashboardSlaBreachedSql() to ticketSlaBreachedSql() (the dashboard's "Your boards" card was a fatal error, MSP Align's
    Past SLA tile quietly went, the Board Performance report broke) - fixed; `scripts/mit_function_check.php` (in mit_verify.sh) now fails on any
    call or function_exists guard in our files naming a function defined nowhere. The impact report did not flag it.
  - Scenarios run against `ITFLOW_ROOT` (or the install path given as the argument) - else the MAIN test install (/var/www/itflow), whatever folder they
    are started from; a tester on a copy must pass it.
  - Tests: helpers.js `submit()` waits for the live POST's answer on the ticket page; the fixture switches Purchasing and project tickets apart on
    (a new install has them off); tests/mocks/install.php opens /var/tmp/itflow_mocks to Apache. `scenario-billing-chain.php` has skipped since
    26.12.9 (mitDiscountReady / mitMinimumReady went with ITFlow's discounts) - to rewrite on ITFlow's.
- ITFlow 26.12.13 (Dec 18, 26.12.13.1 - master, 14 commits; database 4.8.6 -> 4.8.7: asset label settings; promoted to production Dec 22 - PR MountaineerIT/ITFLOW#62, practice run skipped; numbering goes on at 26.12.13.2): one reply bar under the reply box
  (time, when it was worked, Send), after-hours time billed by each note's start / end on its own line (contract_billing / contractHoursDraw split a
  ticket's business and after-hours time - our zero-time and renewal fixes untouched), asset labels (functions/asset_label.php), pictures copied from a web
  page kept with the ticket (ticket_pictures - our mitRemoteImagesShown line still first in ticketRemoteImagesHold), port VLANs, forwarded subjects,
  Twilio. Impact report: no clash; its "logo" overlap was the asset labels' setting. One conflict, agent/ticket.php: ITFlow's new #workTimes markup with
  our `mitReplyViewNow` data-now kept. Test fix: smoke 10's big-batch invoices are now removed in its afterAll (they stayed "sent", and the reset
  stand-in hands their QuickBooks ids out again - scenario-qbo-flow's payment check then read the wrong entry; never possible against real QuickBooks).
- ITFlow 26.12.14 (Dec 22, 26.12.14.1 - master, 24 commits; database 4.8.7 -> 4.9.1): your own company's client record (config_internal_client_id, `ownClientId()` /
  `clientIsOwn()`, functions/auth.php) is never billed (4.8.8 makes its uninvoiced / recurring tickets not billable - the user confirmed they never bill it), its
  vendors are ours (4.9.1), offices are its locations (4.9.0 drops the `offices` table; users.user_office_id etc. hold a location_id), agents linked to contacts
  (4.8.9), logApp takes plain text. Conflicts (all kept both): admin/post/users.php, agent/ajax.php, inc_all_client.php, client_overview.php (ITFlow's
  `ticketClientSql()` + our mitBoardVisibleSql), api clients/delete.php. Ours: `mitBeforeItflow490()` (functions/mit_db_upgrade.php) copies mit_offices, agents'
  and invites' offices into ITFlow's table before 4.9.0 drops it where M067 has not run (an old backup), M068 finds a PO's office as a location by name + address
  (`scenario-offices-upgrade.php`, in a throw-away database). `mitDispatchSaveDetails`' client change follows change_client_ticket step for step (CCs, guest
  keys, Client replies, linked people / files, part assets, billable on the own record - it had missed ITFlow's since 26.12.4; `scenario-dispatch-client-move.php`):
  compare the two after every merge. mitClientTiles / MSP Align's Past SLA use ticketClientSql.
  Same version: agent/js/mit_ticket_read.js - the reply box it opens at load takes the cursor only when nobody has clicked or typed since (ITFlow's
  shown.bs.collapse handler focuses the editor, which shut a menu just opened; ours stops it and re-measures with skip_focus). Smoke: "stays open" test of 43.
- More kinds of file (Dec 18, 26.12.12.4 - the user's report: a .m4a couldn't go into Files): `functions/mit_upload_types.php` (ours) - `MIT_UPLOAD_EXTENSIONS`
  (audio, video, pictures, documents, device settings / certificates, archives, and what each of ITFlow's lists only had on the other), required at the top
  of ITFlow's `functions/files.php` and spread into both TICKET_ATTACHMENT_EXTENSIONS and fileUploadExtensions() (one line each) - so the reply box,
  Upload Files, the parser, canned responses, KB files, texts and the API all take them. Never web pages, scripts or programs (html / js / php / sh / exe /
  msi ...). `agent/modals/file/file_upload.php`'s picker now reads fileUploadExtensions() (its own copy of the list - plain fix). Smoke `41-upload-types.spec.js`.
- 3CX phone system (Dec 12, 26.12.10.2 - the user's office 3CX, latest version; the user chose: work as ITFlow's phone systems do, each feature
  switchable): `functions/mit_phone_3cx.php` (ours, required from functions.php), no tables. A kind `mit3cx` added to ITFlow's phoneSystemKinds()
  (one `+ mitPhoneSystemKinds()` line in functions/phone.php). 3CX can't send FreeSWITCH call records, so it uses its server-side CRM template:
  `mitPhone3cxTemplate($system)` (downloaded from the Setup window - GET `mit_3cx_template` in `admin/post/mit_phone_3cx.php`, audit-logged; uploaded
  in 3CX's Integrations > CRM) has 3CX POST JSON to `api/phone/mit_3cx.php` (ITFlow's phone_system.php key check; 3CX keys only, POST only):
  ?action=lookup {number} as a call rings / is dialled -> `mitPhone3cxLookup` (phoneWho / phoneCallerName; JSON {contact: {id, first_name, last_name,
  company, email, url}}), ?action=call at the end (reserved scenario ReportCall - "Enable Call Journaling" must be declared and ticked) {number,
  type Inbound | Outbound | Missed | Notanswered, agent = extension, duration, talk_seconds, start_utc, end_utc} -> `mitPhone3cxCdr` builds a call
  record like phoneCdrParse()'s (uuid "3cx-" + hash of system / number / extension / type / start, so a resent journal updates) -> ITFlow's phoneCallSave,
  and `mitPhone3cxPop` writes phone_events (ringing / outgoing, answered, ended / missed at their own times) for agents whose desk line is
  extension@`mitPhone3cxDomain` (the address's host, else "3cx") so ITFlow's pop-up shows it after the call with Add to Ticket. 3CX journals only calls
  whose lookup matched, so the lookup "matches" an unknown number as itself while call records are on. A variable 3CX leaves unfilled ("[Name]") reads
  as empty. Switches per system (`mitPhone3cxOn` - mit_settings phone3cx_<id>_<feature>): calls, names, app_pop (ContactUrl -> `agent/mit_phone_3cx_pop.php`,
  phonePopCall's card on a page), itflow_pop, phones (default off; one guarded line at the top of ITFlow's api/phone/hook.php turns the system's desk
  phones away). Hooks, one line each: phone_system_setup.php (`mitPhone3cxSetupFile` -> our `admin/modals/mit_phone_3cx/setup.php`, then exit),
  phone_system_edit.php (`mitPhone3cxEditFields` - `[data-mit-phone-3cx-switch]`), admin/post/phone.php save_phone_system (`mitPhone3cxEditSave` lines
  into the audit log). Not built: recordings (not in the journal). 3cx.com was not reachable when built - the template follows published V20
  templates; the first real call confirms it. Scenario `scenario-phone-3cx.php`, smoke `38-phone-3cx.spec.js`.
  Pop while ringing (Dec 12, same version - the user has 3CX Enterprise; polling chosen over the websocket, which would need a library in libs/):
  3CX's Call Control API (from github.com/3cx/call-control-examples - Integrations > API in 3CX, Call Control Access, the agents' extensions added).
  Switch `live_pop`; the key in the Edit window (`mit_3cx_api_client`, `mit_3cx_api_secret` - mitEncryptSecret, blank keeps it, `mit_3cx_api_forget`).
  `mitPhone3cxToken` (POST <address>/connect/token client_credentials, kept encrypted until a minute before expiry; signed in again on a 401),
  `mitPhone3cxLiveCalls` (GET /callcontrol: per dn its participants - party_caller_id, status Ringing / Dialing / Connected, callid),
  `mitPhone3cxWatchOnce` (the change since the last look -> phone_events ringing / outgoing / answered / ended / missed, call "3cxcc-<callid>", for
  agents whose desk line is the dn@domain - `mitPhone3cxLiveEvent`; calls seen kept in mit_settings phone3cx_<id>_live, live_at, live_error).
  `mitPhone3cxWatchRun($seconds)` polls every MIT_PHONE_3CX_POLL_SECONDS (2) under the 'phone3cx_watch' lock (re-reads settings every 30 s, a failing
  system rests 30 s); started in the background by cron job `mit_3cx_watch` (every minute, `cron/mit_3cx_watch.php` -> `mitPhone3cxWatchInBackground`
  -> `scripts/mit_3cx_watch_worker.php`, MIT_PHONE_3CX_WATCH_SECONDS 285; not_in_use without a live system). While live reading is fresh
  (`mitPhone3cxLiveFresh`, 120 s) the call journal's after-the-call pop stands down. Setup window: state `[data-mit-phone-3cx-live]`
  (off / no_key / waiting / working / failing), Test (`mit_3cx_test` -> `mitPhone3cxApiTest`). Development mode lets it read (GET + the token POST).
  Stand-in `tests/mocks/3cx` (no constant - the system's address is http://127.0.0.1/3cx-mock/index.php; /_call, /_hangup, /_expire, /_dns).
  Scenario `scenario-phone-3cx-live.php`, smoke: last test of 38 (a ringing call pops up on the dashboard).
- AI helper and ITFlow's Knowledge Base (Nov 22, 26.12.1 - the user's request: Ask Bob reads the new Knowledge Base; Write up can save to it,
  published or draft). Library: M070 `mit_ai_sources.kb_article_id` (UNIQUE, FK kb_articles CASCADE); `mitAiKbColumn` / `mitAiKbReady` (kbOn() + the
  column), `mitAiKbSource` - published (`kb_article_published_at` set), unarchived articles only (the user's choice), client 0 (any agent with Support view
  reads every article in ITFlow), head "Knowledge Base article ..."; `mitAiSourceKind` / `mitAiReadSource` read any kind (ticket | document | kb) for the
  index, explain, the write-up's cited sources; the index pass has a third cursor (`ai_helper_cursor_kb`), and every run drops sources of articles archived or
  back to drafts (bulk actions can keep the updated time) or all of them with the Knowledge Base off (only when ITFlow's settings are loaded - `cron/mit_ai_index.php` requires load_global_settings.php, else kbOn() read false and every run dropped the articles; scenario-ai-kb runs the real job); search treats articles like documents (kept places,
  weight), kind 'kb', link `/agent/kb_article.php?kb_article_id=`; `mitAiIndexVersion` carries 'k'; admin page "Knowledge Base N of M published";
  consistency check covers them; `kb_articles` is on the wall check's table list (MIT_AI_READS). Write up: a second panel button `[data-mit-ai-writeup-kb]`
  (only when `kbClosedText(2) === ''`) opens `agent/modals/mit_ai/kb_article.php` - ITFlow's `modals/kb/kb_article_form.php` posting ITFlow's
  `add_kb_article` (`from_ticket_id` for the ticket's history), filled by `mitAiDocumentDraft($conversation_id, 0, true)` (general: no client, people or
  system names; ajax `draft` with `kb=1`); footer Save as draft / Publish (`[data-mit-ai-kb-save]`) set ITFlow's Published switch; who reads it stays ITFlow's
  field (agents only to start). The AI stand-in answers a write-up for "You write knowledge base articles". Scenario `scenario-ai-kb.php`, smoke: last two
  tests of `34-ai-document.spec.js`.
- Logo in emails (26.10.165): ITFlow's `emailHtml` links the logo as https://<base url>/uploads/settings/<file> - broken wherever the reader can't
  reach the server. `mitMailInlineImages($mail)` (functions/mit_common.php, one guarded line in `cron/mail_queue.php` before the development-mode
  redirect) swaps any `<img src>` of uploads/settings (real images only, inside the folder) for `cid:mit-img-<n>@itflow` + `addEmbeddedImage`
  (the Graph path already sends inline parts); skipped when `$mail->Ical` is set (PHPMailer's alt_inline leaves the calendar part out). PO PDF
  logo by file path (TCPDF puts DOCUMENT_ROOT in front of a web path, none from cron). No-response wording: `mitTextParagraphs` keeps
  single line breaks and drops a first paragraph that is only a greeting (`mitIsGreeting` - ITFlow greets each recipient itself);
  `mitNoResponseResolve` resolves before it builds the email. Scenario `scenario-mail-logo.php` (also end to end through the mail queue and the
  Microsoft 365 stand-in); scenario-no-response checks one greeting and Resolved.
- Bugs & ideas (Oct 27, 26.10.176): `functions/mit_feedback.php` (ours, required from mit_common.php) - bug reports and feature requests
  from the top bar: `mitFeedbackNav()` echoed from our `includes/mit_timers_nav.php` (no new line in ITFlow's files) - a bug button with the
  open count (admins) and an offcanvas panel (`agent/js/mit_feedback.js`, moved to <body> like the Ask AI panel; requests to
  `agent/mit_feedback_ajax.php`). Table M047 `mit_feedback` (kind bug | feature, title, details, page = path + query it was sent from,
  version = mitVersion() / ITFlow APP_VERSION, browser, image, status open | done, created_by / done_by FK users SET NULL, done_at, done_note).
  The user's choices: every agent sends, every agent sees every report, only admins mark done / reopen / delete (the sender may delete
  their own while open); screenshots pasted (Ctrl+V) or picked, re-drawn by GD through `mitImageStore($bytes, MIT_FEEDBACK_DIR, 2400)`
  into `uploads/mit_feedback/` (Require all denied - also in `backupAssertUploadsGuards`' list in `functions/backup.php`), served by the
  handler to signed-in agents only. Text is kept as typed (`mitFeedbackSql`, not escapeSql) and drawn as text by the script. A new report
  rings the admins' bell, a closed one the sender's (`notification_type` 'Feedback', link `dashboard.php?mit_feedback=<id>` opens the panel
  on it). Smoke `84-feedback.spec.js`.
  Off by default (26.10.185, the user's choice): `mit_settings` feedback_enabled ('1' = on, `mitFeedbackOn`, part of `mitFeedbackCan`), switched in
  Admin > Debug - card `admin/includes/mit_feedback_card.php` (one require in `admin/debug.php` before its script), handler
  `admin/post/mit_feedback_settings.php`. Off: no button, the handler answers 403; reports are kept.
- Offices (Oct 28, 26.10.186 - contact details only, the user's choice; everyone is in one time zone, so no per-office hours / zones):
  `functions/mit_offices.php` (ours, required from `functions.php`). Tables M048 `mit_offices` (name, address, city, state, zip, country,
  phone + country code, email, archived) and `mit_user_offices` (user_id PK FK users CASCADE, office_id FK mit_offices CASCADE). The main office
  is ITFlow's companies row (office 0 - `mitOfficeMain` from billingCompany); agents with no row belong to it. UI: "Offices" section on
  Admin > Settings > Company Details (`mitOfficesSection` - one line after ITFlow's Contact section in `admin/settings_company.php`), window
  `admin/modals/mit_offices/office.php` (people picker moves agents in / back to the main office; Remove archives), handlers
  `admin/post/mit_offices.php`; Office picker in Admin > Users (`mitOfficeUserField` - one line in `admin/modals/user/user_form.php` after
  Employment; `mitOfficeUserSave` - one line each in `admin/post/users.php` add_user / edit_user; shown only once another office exists).
  Trips: `agent/modals/trip/trip_form.php` - the default From is `mitOfficeTripStart($form_driver)` (the driver's office when not the main
  one, then ITFlow's last start / company), and `mitOfficeTripScript` after the From box adds every office to its datalist and, on a new trip,
  moves an untouched From to the new driver's office. Ticket emails: the four `'contact' => ticketEmailContactLine()` lines in
  `functions/ticket.php` also carry `'mit_office' => mitOfficeForTicket($row)` (assigned agent, else the agent sending; null = main), and one
  line in `functions/email.php` emailHtml (`mitOfficeEmailCompany`) swaps that office's address and contact line (phone, office email or the
  ticket From address, company website) into the foot. Invoices, quotes, contracts, PDFs, the portal and auto-replies keep the main company
  (the user's choice). Purchase orders: `ship_to` = 'office' (main) / 'office:<id>' / 'other'; `mitPoCreateNow` ships to the maker's office
  (`mitOfficeShipTo` - the main one is Procurement's Ship to setting); po_action.php details has an office picker that fills the address;
  the PO page names the office. Smoke `86-offices.spec.js`.
- Quick ticket (Oct 28, 26.10.192 - the user's request): `functions/mit_quick_ticket.php` (ours, required from `functions.php`), no tables. A +
  button in the top bar (`mitQuickTicketNav`, echoed from our `includes/mit_timers_nav.php`) opens a Bootstrap modal (`#mitQuickTicket`, moved to
  <body> by `agent/js/mit_quick_ticket.js`, hidden until then): client (starts on the page's `client_id`), contact (the client's primary, unless
  switched off; phone / email as search words), "What is the issue?" (subject), More detail (sent as escaped HTML with <br>), priority, an
  "Assign it to ..." switch. Picking the contact lists their tickets not resolved / closed (`mitQuickTicketOpenTickets` via ITFlow's ticketRows)
  with "Work on this one" (goes there, its timer started). Requests: `agent/mit_quick_ticket_ajax.php` (clients / contacts as <option>s with
  ITFlow's selectOption* markup, open tickets JSON; Support edit). Make ticket posts ITFlow's own add_ticket (`agent/post.php`) with
  `mit_quick_ticket` - two lines there: `mitQuickTicketAfterCreate($ticket_id, $_POST)` after the board line (status via ticketChangeStatus,
  history "raised it with Quick ticket", the timer start in `$_SESSION['mit_quick_timer']`) and `mitQuickTicketMailsClient($_POST)` on ITFlow's
  "Ticket created" email condition. The timer: the posted start (this browser's ms - Make ticket pressed, or the window opened) is written to
  ITFlow's `<id>-startTime` / `ticket-timer-running-<id>` by `mitQuickTicketTimerScript` (printed with `mitTicketLayoutHtml`, before
  `agent/js/ticket_time_tracking.js` reads them; once - never over a timer already there). Defaults: "Quick tickets" section on Admin > Settings >
  Tickets (`mitQuickTicketSection` - one line before the save bar in `admin/settings_ticket.php`; `mitQuickTicketSettingsSave` - one line in
  `admin/post/settings_ticket.php`, its lines passed to settingsSave as `$also_changed`), `mit_settings` quick_ticket_on / _board / _assign
  (me | nobody | user id) / _status (0 = ITFlow's) / _priority / _category / _billable ('' = ITFlow's default) / _timer (make | open | off) /
  _primary / _open_tickets / _email_client; in Find a setting (`mitSettingsFields`). Smoke `89-quick-ticket.spec.js`.
  The <form> is the `.modal-content` itself (26.10.193): `modal-dialog-scrollable` needs header / body / footer straight inside it - wrapped in a
  form the body never scrolled and a contact with several open tickets pushed Make ticket off the screen (smoke: short-screen test in 89).
- API / service accounts (Nov 4, 26.11.2.6 - the user's request; the user chose: no browser sign-in, own section on Admin > Users):
  `functions/mit_service_users.php` (ours, required from mit_common.php), M054 `mit_service_users` (user_id PK FK users CASCADE). ITFlow's API
  keys act as an active agent with a role, so such a login stays one - marked with the switch `mitServiceUserField` (one line in
  `admin/modals/user/user_form.php` after Office) / `mitServiceUserSave` (one line each in `admin/post/users.php` add_user / edit_user;
  `mit_service_present` / `mit_service_user` also ride on invites - `MIT_INVITE_EXTRA_FIELDS`). Left out of agent lists by one guarded
  `mitServiceUserSql('users.user_id')` right after `user_type = 1` in each ITFlow picker / list query (34 sites: ticket add / edit / bulk /
  export / schedule / quick picker `quickPickAgents`, recurring tickets, projects, contracts, onboarding, calendar Whose + event agents,
  reports, trips / expenses drivers, @mentions `ticketMentionAgents`, `get_internal_users`, logging's all-agent notices, `signInAdmins`,
  getting started's team count) and in ours (Dispatch techs, boards members / round-robin, offices, quick ticket, timesheets people / approvers,
  procurement approvers, helpers, feedback / cron-health admins). Not filtered on purpose: single-user lookups, roles (`roleAgents`), API keys
  (`apiKeyAgents`), the parser's agent email match, api/v1/technicians. Sign-in: login.php skips the row (one line in its user loop),
  `includes/load_user_session.php` ends an existing session. Admin > Users: main list filtered, `mitServiceUsersSection` (one line after the
  list's card in `admin/users.php`). Scenario `scenario-service-users.php` (lists, notices, API key still works), smoke `96-service-users.spec.js`.
- New Ticket: Status and Schedule (Nov 4, 26.11.2.6 - the user's request): `functions/mit_ticket_add.php` (ours, required from `functions.php`), no
  tables. `mitTicketAddFields()` (one line in `agent/modals/ticket/ticket_add.php` before the tags) - Status (`mit_status`: 0 = ITFlow's New / Open, else
  `ticketPickableStatuses`) and a Schedule fieldset (`mit_schedule` on the viewer's clock, `mit_schedule_minutes`, `mit_schedule_onsite`; GET
  `mit_schedule_start` / `_end` / `_onsite` fill it). In add_ticket (`agent/post/ticket.php`) three lines: `mitTicketAddAfterCreate` after the Quick ticket
  line (ticketChangeStatus, then `mitFromView` + ticketSetSchedule - skipped for Quick ticket posts), `mitTicketAddFlash` after ITFlow's "created" flash
  (adds the booking / clash to it), `mitTicketAddRedirect` before the redirect (`mit_return=dispatch` -> `mit_dispatch.php?date=`). The Assign to list
  starts on `mitTicketAddAssignee()` (?assigned_to=, else the agent - one condition). Dispatch day view: `selectable: canEdit`, `selectMinDistance: 5`
  and `select` in `agent/js/mit_dispatch.js` renderDay open the window for the column's agent and the dragged time (and the client filter). Smoke
  `97-ticket-add.spec.js`.
- Recurring tickets / invoices made ahead (Nov 5, 26.11.3.2 - the user's request): `functions/mit_recurring_lead.php` (ours, required from `functions.php`),
  M055 `mit_recurring_ticket_plan` (recurring_ticket_id PK FK CASCADE: schedule_time, schedule_minutes, schedule_onsite, lead_days; M056 lead_mode) and
  `mit_recurring_invoice_plan` (recurring_invoice_id PK FK CASCADE: lead_days, due_mode terms | next). Tickets: "Book the work" on the Schedule tab
  (`mitRecurringTicketPlanField` - one line in each recurring ticket window after the Repeats on line; `mitRecurringTicketPlanSave` - one line each in
  `agent/post/recurring_ticket.php` add / edit); Next run stays the work date (the user's choice) - the nightly query's condition is
  `mitRecurringTicketDueSql()` (next_run <= today + lead days) and `recurringTicketRunNow` books the raised ticket (`mitRecurringTicketBook`: ITFlow's
  ticketSetSchedule for the run day at the time - today when missed -, session name "Recurring ticket" under cron; no time = no booking).
  "Before the 1st of its month" (M056 `lead_mode` 'month', the user's request for site visits - month-based repeats only, `mitRecurringMonthBased`,
  0-27 days): the make day is the 1st of the run's month less the days (`mitRecurringTicketCreateOn`); `mitRecurringTicketDueSql` counts from there; the
  edit window shows "Next one is made <date> for <run>" (`[data-mit-recurring-made-on]`).
  Invoices: "Make it N days before" + "Due" in `agent/modals/billing/billing_form.php` (`mitRecurringInvoicePlanField`; saved by `mitRecurringInvoicePlanSave`
  in `agent/post/recurring_invoice.php` add / edit); the nightly query uses `mitRecurringInvoiceDueSql()` and calls recurringInvoiceGenerate with
  `$early` = next date > today (so the invoice is dated today), and one line after `$mit_hold` in recurringInvoiceGenerate (`mitRecurringInvoiceDue`)
  sets invoice_due = the run date (next) or the run date + contractNetTerms (terms - the user's "hybrid"), only when made early under a plan with lead
  days. The field's own script widens its window to modal-lg (ajax-modal opens it at the default width, where the choices were cut off). Lead days stay under one repeat (`mitRecurringLeadClamp`: weekly 6, monthly 27, max 90). A client's own QuickBooks term (mitQboApplyTerms) still
  wins in QuickBooks. Scenario `scenario-recurring-lead.php` (the real nightly job), smoke `98-recurring-lead.spec.js`.
- Client profitability (Nov 6, 26.11.3.4 - the user's request and choices: in ITFlow's report, per-agent cost with history, invoiced by default):
  `functions/mit_profit.php` (ours, required from `functions.php`), M057 `mit_agent_cost_rates` (user_id FK users CASCADE, effective_from - unique
  per agent and day -, hourly_cost; a new rate is a new row, the first one also covers earlier time) + `mit_settings` profit_default_cost (agents
  with no rate; empty = uncosted, said on the report). Admin > Settings > Labor costs `admin/mit_labor_costs.php` (handlers
  `admin/post/mit_labor_costs.php` - audit lines name the agent, never the amount; on ITFlow's Settings menu / overview through `mitSettingsPages()`).
  Hooks in ITFlow's `agent/reports/client_profitability.php`, one line each: `mitProfitAdd($clients, $client, $period, $with_tickets)` before net
  is worked out (invoiced income = lines before tax less the invoice discount on Sent / Viewed / Partial / Paid invoices dated in the period, plus
  revenues - `?basis=paid` keeps ITFlow's payments; labor = each agent's hours by reply date at `mitProfitRateOn`; parts = a billed ticket part's
  unit_cost, else product_cost, x quantity on those invoices), `mitProfitColumns` (Labor cost, Parts cost, Profit = net - labor - parts, Margin -
  after Net), `mitProfitTotals`, `mitProfitControls` (Invoiced / Paid, appended to `$target_control`), `mitProfitSummary` (our figures under ITFlow's,
  `[data-mit-profit-summary]`, warnings for uncosted hours). Break-even hours (the user bills flat monthly agreements, unlimited hours):
  `mitProfitBreakEven` - Hours / month (period hours / months) and Break-even h / month = (ITFlow's Recurring / month - (direct costs + parts) a
  month) / the cost per hour of the agents who worked for the client (their labor / costed hours; none = the report's blended rate, else the
  default), "Over" badge + "Over break-even" count; columns after Recurring / month. Still Financial-only, as ITFlow has it. Scenario `scenario-client-profit.php`,
  smoke `36-client-profit.spec.js`.
- Invoice bulk actions (Nov 17, 26.11.8.5 - the user's request: ITFlow's Bulk Action menu only set a category): `functions/mit_invoice_bulk.php` (ours,
  required from mit_common.php), no tables. `mitInvoiceBulkMenu()` - one line after Set Category in `agent/invoices.php`'s Bulk Action menu - adds Mark
  Sent / Send by Email / Mark Paid / Cancel / Delete (`[data-mit-invoice-bulk]`, ITFlow's data-bulk links) opening `agent/modals/mit_invoice/bulk.php`
  (the invoices it changes, the ones left alone with why - `mitInvoiceBulkPlan` / `mitInvoiceBulkWhyNot`; only the changed ones are posted), handler
  `agent/post/mit_invoice_bulk.php` -> `mitInvoiceBulkRun` (each invoice re-checked; done as ITFlow's own handler: mark_invoice_sent, email_invoice quick
  send, add_payment for the balance under `mitLock("invoice_pay_<id>")` with one receipt per client, cancel_invoice, delete_invoice - copies, re-check
  them after a merge). The ticked ids never ride in the window's address (500 gave Apache's 414 - "Error loading modal content"): the menu's script
  POSTs them to `agent/mit_invoice_bulk_ajax.php` (`mitInvoiceBulkRemember` - session, newest 5 sets), the window opens with `?set=<token>`
  (`mitInvoiceBulkRecall`) and its form posts `mit_bulk_set` (the ones to change) - no 500 hidden fields near max_input_vars. Permissions as the invoice page (`mitInvoiceBulkCan`: Sales 2, Mark Paid + billingMoneyCan('take'), Delete Sales 3, Email hidden
  while QuickBooks is connected); QuickBooks-batched invoices and clients out of reach are left alone. Scenario `scenario-invoice-bulk.php`, smoke
  `67-invoice-bulk.spec.js` (second test: 520 ticked at once).
- Unlimited support hours on contracts (Nov 19, 26.11.8.8 - the user's request: IT services as unlimited time under monthly agreements; the
  user chose: after-hours work covered too, the client sees "Unlimited support hours" in the portal and the signed contract):
  `functions/mit_contract_unlimited.php` (ours, required from `functions.php`), no tables. Built on ITFlow's prepaid hours
  (functions/contract_hours.php): the Unlimited switch stores `MIT_CONTRACT_UNLIMITED_HOURS` (99,999) in ITFlow's `contract_monthly_hours` /
  `contract_template_monthly_hours` and the alert off, so each month's block covers every billable done ticket in full (ITFlow's draw, history
  line, out of Unbilled Time; never over, never "running low"); hours at or over `MIT_CONTRACT_UNLIMITED_FLOOR` (50,000) read "Unlimited". Hooks,
  one line each: `mitContractHoursLabel` at the top of contractHoursText / contractHoursWords and `mitContractBlocksUnlimited` at the end of
  contractBlocks (a past month's unlimited block keeps nothing left - none "ran out unused") in `functions/contract_hours.php`;
  `mitContractUnlimitedInput` after contractFromInput's hours check (`functions/contract.php` - posted `mit_unlimited_present` /
  `mit_unlimited_hours`); `mitContractUnlimitedField` under Hours included each month in `agent/modals/contract/contract_form.php` and
  `admin/modals/contract_template/contract_template_form.php` (Cover tab; `[data-mit-unlimited]` empties and locks the hours / alert boxes, an
  unlimited template picked on New Contract ticks it); an if / else around the hours card's figures in `agent/contract.php`
  (`mitContractUnlimitedAgentFigures` - used this month / last month, `[data-mit-contract-unlimited]`, `[data-mit-unlimited-used]`) and in
  `client/contract.php` (`mitContractUnlimitedPortalFigures`); the "Included hours" line of `functions/contract_signature.php`
  (`mitContractUnlimitedTermsLine` - "Unlimited support hours each month"). Scenario `scenario-contract-unlimited.php`, smoke `55-contract-unlimited.spec.js`.
- Percentage discounts (Nov 19, 26.11.8.9 - the user's request: a nonprofit discount on managed services but not on licensing, kept up on recurring
  invoices by itself): `functions/mit_discount.php` (ours, required from `functions.php`), M064 `mit_billing_discounts` (doc_type invoice | quote |
  recurring + doc_id PK, percent, product_id - no FK, three tables) and `mit_product_no_discount` (product_id PK FK products CASCADE - "Never
  discounted"). ITFlow's Discount stays a dollar amount in its own `*_discount_amount`; a document with a percentage gets the dollars worked out
  from its discountable lines (every line but "Never discounted" products and the discount's own product; a typed line counts as the one
  unarchived product of its name, a ticket-parts line as the part's product) by `mitDiscountBeforeRecalc` - one guarded line at the start of
  ITFlow's billingRecalc, only while billingLinesOpen (a paid invoice / accepted quote keeps its dollars). So line edits, seat refreshes, invoices made
  from a recurring invoice and quote conversions all follow it. `mitDiscountCopy` (one line each): recurringInvoiceGenerate, quoteConvert (invoice and
  new recurring invoice - an existing recurring invoice keeps its own setting) in `functions/billing.php`, Copy Invoice (`agent/post/invoice.php`), Copy
  Quote (`agent/post/quote.php`), Make Recurring (`agent/post/recurring_invoice.php`). Edit / New window: `mitDiscountField` under ITFlow's Discount box
  in `agent/modals/billing/billing_form.php` (`[data-mit-discount]` - "$ amount" / "% of lines"; % hides ITFlow's box and posts it empty, shows the
  percent, "Comes to X now" `[data-mit-discount-now]` and a Discount product picker); saved by `mitDiscountSave` (one line each in the six add / edit
  handlers: agent/post/invoice.php, quote.php, recurring_invoice.php - `mit_discount_present`; 0-100, else refused). Totals label "Discount (20%)"
  (`mitDiscountLabel` - two lines in `includes/billing_paper.php`, two in `functions/billing_pdf.php`). Product window: `mitDiscountProductField` (one
  line in `agent/modals/product/product_form.php`), saved from our mitProductSave (`mitDiscountProductSave`). QuickBooks: `mitQboDiscountLine($amount,
  $invoice_id)` posts the discount to the discount product's category account (`mitDiscountQboAccount`), else the "Discounts go to" setting.
  Scenario `scenario-discount-percent.php` (ITFlow's recurring run and quote conversion), smoke `56-discount-percent.spec.js`.
- Minimum commits (Nov 19, 26.11.8.9 - the user's request: a $300 minimum topped up by one line until the seats pass it; the user chose: measured before
  the discount, every other line counts, the line stays at $0.00): `functions/mit_minimum.php` (ours, required from `functions.php`), M065
  `mit_billing_minimums` (doc_type + item_id PK, minimum - no FK, three line tables). A minimum line is quantity 1 at max(0, minimum - the other
  lines' subtotals; on a quote the lines of its frequency) - `mitMinimumApply`, called first from our `mitDiscountBeforeRecalc` (so no new line in
  billingRecalc), only while billingLinesOpen; a percentage discount's base leaves minimum lines out. Carried by `mitMinimumCopy` (from
  `mitDiscountCopy`; lines matched by product - Copy Quote / Make Recurring copy none -, then name, then item_order): recurring runs, quoteConvert,
  Copy Invoice / Quote, Make Recurring (our mitDiscountCopy lines in `agent/post/quote.php` copy and `agent/post/recurring_invoice.php` make-recurring
  moved after their line loops), plus one line in quoteConvert for lines added to an existing recurring invoice. Edit Line window: `mitMinimumField`
  (one line in `agent/modals/billing/billing_item.php` - `[data-mit-minimum]`, locks qty / price), `mitMinimumSave` (one line in
  `agent/post/billing.php` billing_item_save; refuses <= 0 and counted seat lines). Staff note `[data-mit-minimum-note]` via `mitPaperLineExtras`
  (now `mitPaperLineExtrasOwn` + `mitMinimumLineNote`). Known gap: a quote invoiced with "first period" copies a monthly minimum onto the invoice,
  measured against all its lines. Same version: ITFlow's quoteConvert `empty($groups['']['items'])` (a quote with only recurring lines warned).
  Scenario `scenario-minimum-commit.php`, smoke `57-minimum-commit.spec.js`.
- Diagrams with draw.io (Nov 19, 26.11.8.10 - the user's request: network / site maps edited inside ITFlow's documentation; the user chose: Files and
  documents, draw.io served from our server, earlier versions kept, the portal shows them as any file / document; MSP Align's portal reads ITFlow's
  documents itself - "evidence" publishing waits for the user's Align side): `functions/mit_diagrams.php` (ours, required from `functions.php`), M066
  `mit_diagram_versions` (file_id FK files CASCADE, stored_name in `uploads/mit_diagrams/<file_id>/` - Require all denied, also in `functions/backup.php`'s
  guard list -, saved_by / saved_at, replaced_by / replaced_at; newest `MIT_DIAGRAM_VERSIONS_KEPT` 30). The editor: draw.io's own web app (Apache 2.0)
  vendored in `mit_drawio/` at `MIT_DRAWIO_VERSION` (32.7.4; `sh scripts/mit_drawio_update.sh <version>` rebuilds the folder from the release tag's
  offline precache list - English only, no PlantUML / OneDrive / service worker; third-party, so `mit_feature_lib.php` doesn't read it for ITFlow
  names), opened by `agent/js/mit_diagrams.js` in a full-screen frame (`[data-mit-drawio-editor]`, our bar: Save `[data-mit-drawio-save]`, Save & close,
  Close - draw.io's own embed buttons hide in its compact layout) with embed=1 proto=json stealth=1 offline=1 lang=en libs=general;basic;arrows2;
  network2;network;rack;office;floorplan (`mitDiagramEditorUrl`). Saves export draw.io's xmlpng (a PNG with the diagram in a tEXt "mxfile" chunk -
  `mitDiagramDecode` refuses anything else; a .drawio file saves XML). Note: draw.io skips an `export` while its spinner shows - send no spinner first.
  Files: "New diagram" (`mitDiagramNewMenuItem` - one line in `agent/files.php`'s Upload menu after Document from template) -> `mitDiagramFileCreate`
  ("<name>.drawio.png", ext png); a diagram file's ⋮ (`mitDiagramFileMenu` - one line in filesItemMenu): Edit diagram (`[data-mit-diagram-edit]`,
  `mitDiagramFileSave` keeps the old bytes first - `mitDiagramKeepVersion`) and Earlier versions (`agent/modals/mit_diagram/versions.php`,
  `[data-mit-diagram-restore]` -> `mitDiagramRestore`). Documents: the `.tinymce` toolbar names a `mitdiagram` button when `#mitDiagrams` is on the page
  (one line in ITFlow's `js/app.js`; TinyMCE 8 registers the toolbar option inside its theme, too late to add from outside); `hookEditor` registers it
  only for editors in a form with add_document / edit_document (elsewhere TinyMCE leaves the unknown name out) - it inserts / edits
  `<img class="mit-drawio">` as a data: address that ITFlow's own save turns into `uploads/documents/<id>/img_*.png` (saveBase64Images); double-click
  edits. The document page: "Edit diagram" under each `.itflow-document-body img.mit-drawio` (`[data-mit-diagram-doc-edit]`) -> `mitDiagramDocumentSave`
  (the n-th diagram must still show the page's src - else "changed since", ITFlow's document version kept like documentKeepVersion, saveBase64Images,
  returns the new src for the next save). Requests: `agent/mit_diagrams_ajax.php` (Support edit + client scope - `mitDiagramsCan` / `mitDiagramClientOk`).
  Script + settings from `mitDiagramsNav` (our `includes/mit_timers_nav.php`). Scenario `scenario-diagrams.php`, smoke `58-diagrams.spec.js` (also checks
  nothing loads from another site).
  Reopening (Dec 15, 26.12.10.4 - the user couldn't edit a saved diagram: clicking a file's name opens ITFlow's Details window, which had no edit):
  a capture-phase click listener in agent/js/mit_diagrams.js sends a click on a diagram file's name (`a.ajax-modal[data-modal-url^="modals/file/file.php?id="]`,
  not inside a dropdown - ⋮ > Details still opens Details) to its row's `[data-mit-diagram-edit]`; `mitDiagramDetailsButton($row, $archived)` - one line
  first in the footer of ITFlow's `agent/modals/file/file.php` (the edit handler hides the window first); `mitDiagramFileKind` also takes a PNG whose
  description is "draw.io diagram" (renamed without ".drawio"). Smoke: last test of 58.
  New diagrams built for the agent (26.11.8.11 - the user's request: maps from current assets, and AI from a fire map / floor plan or an earlier document):
  New diagram (Files) and the document editor's Diagram button (new ones; the form's client_id, or the edited document's via `?start_document=`) open a
  "start from" window (`chooseStart` in agent/js/mit_diagrams.js, `[data-mit-diagram-start-form]`, `GET ?start=` in agent/mit_diagrams_ajax.php): Blank,
  From this client's assets, Draw with AI. Both builders return draw.io XML the editor opens unsaved (`openEditor` opts.xml) - nothing is saved until Save.
  From assets (no AI): `functions/mit_diagram_assets.php` (required from mit_diagrams.php) `mitDiagramFromAssets($client_id, opts locations / workstations /
  ips / racks)` - a swimlane per location (`loc<id>`; "No location" = 0, a choice of its own), a dashed zone per network (`net<loc>_<net>`, title name -
  VLAN - subnet, gateway; "Not on a network"), the zone with a Modem/ONT first; devices (`a<asset_id>`, draw.io `mxgraph.networks.*` by ITFlow asset type -
  `mitDiagramAssetShape`, label name / make model / IP from the primary interface) in three rows - internet edge, switches, the rest (`mitDiagramAssetTier`),
  workstations / phones left out unless asked; a cable per `asset_interface_links` row between two drawn assets (ports as its label); a page per rack
  (`mitDiagramRackPage`: units by U, front and rear). POST `build_assets`. Draw with AI: `functions/mit_ai_diagram.php` (ours, required from
  mit_ai_helper.php - the wall check covers it; tables documents / clients only) `mitAiDiagramDraft` - `mitAiDiagramCan` (diagrams + Use AI + a Documentation
  model), the monthly limit, the request and one of the client's documents through `mitAiScrub`, up to 3 pictures (`mitAiImagesFromUpload`) as image parts,
  the first as a locked background cell `mitbg` (style image=data:image/png,<base64>, its own pixel size; the model is told its coordinates); ITFlow's
  callAiApi, feature `mit_ai_diagram` (in MIT_AI_FEATURES); the answer rebuilt by `mitAiDiagramClean` (only mxGraphModel / mxCell / mxGeometry / mxPoint;
  labels plain text, scrubbed; `mitAiDiagramStyle` drops image / link / tooltip / html and any address, adds html=0; ids checked, MIT_AI_DIAGRAM_CELLS).
  POST `build_ai` (multipart; the session is closed before the call). The AI stand-in answers "draw.io diagrams" with an outside image, a link, HTML and a
  password on purpose. Scenario `scenario-diagram-build.php`, second test of smoke 58.
- API for our features (Nov 23, 26.12.1.1 - the user's request; the user chose boards, timesheets / payroll, ticket parts + billing extras, writes
  with the pages' rules): `functions/mit_api.php` (ours, required from mit_common.php) - `mitApiFail` / `mitApiList` (page by limit / offset, empty =
  success True, count 0, `total`) / `mitApiDone`, `mitApiTicket` (client limits via the enforcer's apiUserCanAccessClient). Endpoints: `api/v1/mit_boards/`
  read (boards + members + open counts; `?ticket_id=` its board + mit_board_moves) / move (`mitBoardMove`, open tickets, escalate needs a reason);
  `mit_timesheets/` (per person per pay period: sheet + `mitApiTsHours` of mitTsTotals), `mit_payroll/` (the report's summary + leave balances +
  mitReimbTotals; module_timesheets View), `mit_charge_codes/`, `mit_leave/` (mitLeaveBalancesAt), `mit_reimbursements/` (mitReimbItems) - read only,
  people via `mitApiTsPeople` (own, reports, everyone with Timesheets view - as mitTsVisibleUsers); `mit_ticket_parts/` read / create / update /
  remove (mitTicketPartSave / mitTicketPartRemove; `remove.php` because the enforcer holds delete.php to level 3 and the Parts box needs Support
  edit; never unit_cost - `mitApiPart`). Our fields on ITFlow's reads: `mitApiExtras($rows, $resource)` - one line in `api/v1/read_output.php`
  (enforcer's `$resource`) and in the four reads that echo their own JSON (`invoices`, `quotes`, `recurring_invoices`, `contracts` read.php):
  tickets mit_board_id / _name, billing mit_discount_percent / _product_id / mit_minimum_lines, invoices mit_quickbooks, contracts mit_unlimited_hours.
  Enforcer (`api/v1/enforce_api_rbac.php`): the resource map lines and `move.php` / `remove.php` at level 2. Never in the API: costs, the AI helper,
  integration secrets, per-agent look / layout. Docs `MIT_API.md` (the reference), README. Scenario `scenario-api-features.php` (real HTTP, an admin
  key and a client-limited Support-edit key).
- Phase 2 recheck - done (Nov 6, on ITFlow 26.11.3): every finding left for after the release is fixed upstream or by us. Ticket move
  (`change_client_ticket` - `ticketForRequest` checks the current client), merge / bulk merge (`ticketMergeTarget` + `ticketsForBulk`, and a
  merge refuses another client's ticket), project links (`projectAddTicket`: reachable + same client), AI summary / document template
  (`aiCleanHtml` -> `documentHtmlPurify`), kanban CSRF, rack unit / archive, service links (`linkAdd` same-client), trips (`tripCanEdit` /
  `tripCanManage`), quote -> invoice on a missing quote - all ITFlow's own now. Tag links: rebuilt upstream (`tagPills` / `tagFilterBase`) -
  every kind's pill was followed on the test install and opens its list filtered to the tag. Performance: our indexes M030 / M041 / M050.
  Left as ITFlow's design: the certificate check connects to any host and port typed (internal names like fw01 on purpose - checking a
  client's internal certificates), Support edit only.

## "Pull in ITFlow's updates"
1. `git remote add upstream https://github.com/itflow-org/itflow.git` (if missing);
   `git fetch upstream master --tags`.
2. Merge only official releases: `upstream/master` / the newest `vYY.MM` tag – not
   upstream `develop`. Exception (Oct 2026): upstream `develop` (unreleased 26.11 work, DB
   2.8.9) was merged into our `develop` at the user's request to get the new ticket page
   early. **26.11 was released on Oct 29 2026 and its tag merged (26.11.1)** - `develop` is on a release again, so the
   "not before 26.11" hold on promoting is over. From here on merge release tags only, unless the user asks for develop again.
   Checked Oct 18 (user chose to wait for the release): upstream develop then had 47 more commits, DB 2.9.0 -> 3.2.2.
   Merged again Oct 25 at the user's request (public beta): DB 3.4.7; the product column clash is handled (mitBeforeItflowUpdate + M040,
   see "Upstream develop merged again" above). Later upstream develop commits merge on top the same way; when 26.11 is tagged, merge the tag.
   **Upstream 2.9.4 adds `products.product_cost` and `product_vendor_id` - the same names as our M007 / M010 columns
   (same meaning).** Its single ALTER would fail with "Duplicate column" on our databases, so the merge needs a step
   that renames ours aside before 2.9.4 runs and copies the values into theirs after (then our code uses theirs).
   Also expect to redo, not just merge: quote pricing / image and invoice procurement hooks (upstream rebuilt invoices,
   quotes and recurring invoices as one shared page), and to decide ours-vs-theirs for product cost / stock / vendors
   (procurement), mileage pay-back (reimbursements) and Unbilled Time (next to Unbilled Parts). A trial merge then
   had 24 conflicting files. Upstream also rebuilt parts of its API (roles, API keys): re-apply `mitProductApiColumns()` in
   `api/v1/products/read.php` and recheck the API against our features (our cost never in it).
3. `php scripts/mit_upstream_impact.php --to=<tag> --out=<scratchpad>/impact.md` and summarise for the user: version, notable
   features/fixes, new files in `admin/database_updates/` (DB version change), every name clash (plan the move before merging), every
   overlap (agree ours or theirs with the user before merging), and per feature what it touches. Each "Act on" line gets a decision
   or a fix; each feature it names gets its tests run and is used end to end after the merge (the functional pass).
4. On `develop`, `git merge <tag>`, resolve conflicts keeping our deviations, run `php scripts/mit_hook_check.php` (put back any
   hook it reports gone), update the test install's database, then `sh scripts/mit_verify.sh` (syntax, hooks, feature map,
   consistency, portability, scenarios, smoke tests), then the functional pass for the features the report named, then ask the
   user before pushing to `develop`.

## "Promote to production"
ITFlow 26.11 is released and merged (Oct 29, 26.11.1), so `develop` can be promoted once it has been on beta a few working days.
Before the PR, a practice run on a fresh production backup (the user makes a Database Only backup and shares it + its key; first
done Oct 27, 26.10.173-174): restore it into a copy (`sh scripts/mit_test_copy.sh 9`, database recreated with
`COLLATE utf8mb4_uca1400_ai_ci` - production is MariaDB 11.x -, dump imported, `$config_mit_dev_mode = 1` + a test inbox), run
`sudo -u www-data php scripts/update_cli.php --update_db` as production will, then consistency + portability, 01-pages + 99-php-log
(test logins copied in: admin@mountaineerit.test / tech@test.test rows from the test install), time the main pages, and use the
features. The full smoke suite on that copy mostly fails on test-data assumptions (user ids, theme, settings) - check suspects on
the test install with production's settings (time zone America/Los_Angeles) instead. Delete the copy and the backup afterwards.
Then open a PR `develop` → `MountaineerIT-ITFLOW` listing what's included and any DB updates, plus the results of the practice run,
the stock-ITFlow portability test (see Rules), `sh scripts/mit_verify.sh` and the smoke tests. Ask the user before merging.
The day itself and the first promotion's switch of production to this repository are in DEPLOYMENT.md "Releasing to production".
