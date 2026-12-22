# Mountaineer IT - feature map

Written by `php scripts/mit_feature_map.php` from `scripts/mit_features.php` and the code - don't edit by hand.
Each feature of ours, the tests that prove it, what it takes for granted about ITFlow, and what it uses of ITFlow's code
(functions called, tables and columns named, ITFlow files that carry its hooks, page ids / ITFlow classes its scripts look for).
`php scripts/mit_upstream_impact.php` reads this to say which features an ITFlow update touches.

| Feature | Our files | Tests | ITFlow functions | Tables | Columns | ITFlow files hooked |
|---|---|---|---|---|---|---|
| [Shared base (helpers, database updates, version, menus, module switches)](#platform) | 87 | 16 | 12 | 51 | 244 | 47 |
| [Our checks (hooks, consistency, portability, AI wall, verify, feature map)](#checks) | 205 | 2 | 3 | 19 | 54 | 7 |
| [Development mode (a production copy on a test server)](#dev_mode) | 1 | 2 | 2 | 0 | 0 | 6 |
| [Restore from Admin > Backup](#backup_restore) | 1 | 1 | 2 | 0 | 0 | 4 |
| [Cron health (warning, emails, /mit_health.php)](#cron_health) | 3 | 2 | 2 | 0 | 0 | 8 |
| [Modern look, logo options, sign-in screen, client tiles, time fields, portal tables](#theme) | 12 | 6 | 5 | 12 | 22 | 13 |
| [Email look: logo inside the message, resolved wording, notification switches](#emails) | 2 | 4 | 9 | 7 | 18 | 12 |
| [Calendar (agent colours, booking ends, conflicts, Left behind, 7 days, weekday repeats, event agents, holidays, own time zone)](#calendar) | 4 | 10 | 12 | 2 | 3 | 9 |
| [Microsoft 365 app (certificate), Graph mail, sign-in, the calendar-only app ITFlow's Calendar Sync signs in with](#outlook_m365) | 10 | 8 | 20 | 6 | 24 | 12 |
| [Additional techs (helpers) on tickets](#ticket_techs) | 1 | 3 | 8 | 5 | 13 | 5 |
| [Dispatch board, Workload, This week](#dispatch) | 4 | 8 | 39 | 16 | 59 | 12 |
| [Service boards (routing, escalation, round-robin, by role, pickers, report)](#boards) | 10 | 10 | 48 | 15 | 56 | 29 |
| [Project tickets kept apart](#projects) | 1 | 2 | 3 | 1 | 1 | 3 |
| [Ticket page: Read tick, timers, list views, Resolve - no response (the layout retired in 26.12.12 - ITFlow's thread page)](#ticket_page) | 7 | 5 | 6 | 7 | 6 | 9 |
| [Email reply "To" line (internal notes use ITFlow's @mentions)](#reply_recipients) | 0 | 1 | 0 | 0 | 0 | 0 |
| [Times on ticket notes on the agent's own clock](#reply_times) | 1 | 2 | 6 | 0 | 0 | 6 |
| [Quote pricing (cost, markup / margin) and line images](#quotes) | 3 | 4 | 9 | 8 | 20 | 9 |
| [Procurement on ITFlow's Purchasing, and our add-ons to ITFlow's ticket parts (to order / on hand, our cost)](#procurement) | 11 | 11 | 33 | 19 | 104 | 19 |
| [Quick ticket (top-bar window: client, contact, issue; the contact's open tickets; timer started)](#quick_ticket) | 0 | 1 | 0 | 0 | 0 | 0 |
| [More bulk actions on the invoices list (mark sent / paid, send by email, cancel, delete)](#invoice_bulk) | 0 | 1 | 0 | 0 | 0 | 0 |
| [On ITFlow's timesheets: mileage and purchases paid with payroll, purchases on tickets, time zone history](#timesheets) | 15 | 13 | 79 | 18 | 90 | 22 |
| [QuickBooks Online (approvals, batches, locks, payments back)](#qbo) | 17 | 18 | 17 | 18 | 79 | 46 |
| [3CX phone system (CRM template: caller names, call records, pop-ups; Call Control API: pop while ringing; switches)](#phone_3cx) | 8 | 3 | 25 | 8 | 26 | 9 |
| [Usage billing (counts on recurring lines, connectors, API)](#usage) | 13 | 4 | 19 | 15 | 53 | 9 |
| [NinjaOne RMM sync and live status](#ninjaone) | 10 | 1 | 12 | 8 | 26 | 7 |
| [Customer Thermometer surveys](#customer_thermometer) | 7 | 2 | 17 | 7 | 25 | 5 |
| [MSP Align (read only)](#align) | 5 | 1 | 12 | 7 | 10 | 10 |
| [AI helper (library, Ask panel, write-up, local embeddings) - behind the password wall](#ai_helper) | 16 | 14 | 27 | 14 | 53 | 4 |
| [Bugs & ideas (bug reports and feature requests in the top bar)](#feedback) | 5 | 1 | 5 | 4 | 12 | 7 |
| [API / service accounts (logins API keys act as - out of every agent list, no browser sign-in)](#service_users) | 1 | 2 | 2 | 1 | 2 | 0 |
| [More kinds of file for ticket attachments and a client's Files (audio such as .m4a, video, pictures, documents, device settings, archives) - never web pages, scripts or programs](#upload_types) | 1 | 1 | 0 | 0 | 0 | 1 |
| [Diagrams with draw.io: network and site maps edited inside ITFlow - in Files (editable PNGs, earlier versions kept) and in documents; new ones from the client's assets or drawn by AI](#diagrams) | 61 | 3 | 20 | 14 | 84 | 8 |
| [Our features through the REST API: service boards, timesheets / payroll, ticket parts, and our fields on ITFlow's ticket / invoice / quote / recurring / contract reads](#api) | 13 | 1 | 25 | 10 | 60 | 12 |
| [Client profitability: labor cost per agent (with history), parts cost, profit and margin, invoiced / paid basis in ITFlow's report](#client_profit) | 1 | 2 | 2 | 5 | 17 | 3 |

<a id="platform"></a>
## Shared base (helpers, database updates, version, menus, module switches) (`platform`)

**Takes for granted**

- ITFlow runs admin/database_updates.php in version order and our runner after it (update_cli, setup, restores).
- functions.php requires ours; mit_common.php first.
- Module rows (module_*) and roleModuleInfo() are how permissions work; Admin > Settings > Modules form posts to settings_module.php.
- Our menus hang off ITFlow's side_nav.php sections (INTEGRATIONS, BILLING, SUPPORT); our settings pages join settingsPages() / settingsFields() / the overview's $summaries (functions/settings.php, admin/settings.php), which feed the Settings menu, overview and Find a setting.

**Tests** `tests/scenarios/scenario-offices-upgrade.php`, `tests/scenarios/scenario-collation-columns.php`, `tests/smoke/01-pages.spec.js`, `tests/smoke/90-asset-stamps.spec.js`, `tests/smoke/72-module-switches.spec.js`, `tests/smoke/30-checks.spec.js`, `tests/smoke/77-sign-in-security.spec.js`, `tests/smoke/78-portal-sessions.spec.js`, `tests/smoke/79-platform-pages.spec.js`, `tests/smoke/88-settings-overview.spec.js`, `tests/scenarios/scenario-mail-logo.php`, `tests/scenarios/scenario-api-key-ways.php`, `tests/scenarios/scenario-api-paging-end.php`, `tests/scenarios/scenario-portal-entra-tenant.php`, `tests/smoke/83-contracts.spec.js`, `tests/smoke/99-php-log.spec.js`

**Hooks in ITFlow's files**

- `.htaccess`: MIT_CHANGELOG
- `admin/database_updates.php`: mitBeforeItflowUpdate, mit_db_upgrade
- `admin/database_updates/4.5.9.php`: mit_settings, mit_leave_banks, mit_ts_attestations, mit_ts_changes, mit_ts_days, mit_ts_work_periods
- `admin/settings.php`: mitSettingsSummaries
- `admin/update.php`: MIT_CHANGELOG, mitVersion, mit_changelog_card, data-mit-itflow-version, data-mit-version, MountaineerIT
- `agent/includes/side_nav.php`: mit_billing_nav, mit_to_bill, data-mit-nav-dispatch, data-mit-nav-time, mit_dispatch_count, mit_nav_dispatch
- `agent/post/income.php`: mit_qbo
- `agent/recurring_invoice.php`: mit_recurring_drafts, data-mit-recurring-draft-why
- `agent/user/post/profile.php`: mitSessionRestamp
- `api/v1/contracts/read.php`: mit_api
- `api/v1/enforce_api_rbac.php`: mit_api, mit_boards, mit_usage
- `api/v1/invoices/read.php`: mit_api
- `api/v1/quotes/read.php`: mit_api
- `api/v1/read_output.php`: mit_api
- `api/v1/recurring_invoices/read.php`: mit_api
- `client/includes/check_login.php`: mitSessionCheck
- `client/post.php`: mitSessionRestamp
- `cron/mail_queue.php`: mitMailInlineImages, mit_common
- `functions.php`: mit_ai_helper, mit_align, mit_boards, mit_common, mit_ninjaone, mit_qbo, mit_recurring_drafts, mit_usage
- `functions/agent_nav.php`: mit_to_bill
- `functions/backup.php`: mit_feedback
- `functions/backup_restore.php`: mit_backup_restore
- `functions/billing.php`: mit_recurring_drafts
- `functions/identity_provider.php`: mitPortalEntraTenant, mit_common, mit_entra_tenant
- `functions/invoice_actions.php`: mit_qbo, mit_qbo_billing
- `functions/reports.php`: mit_boards
- `functions/roles.php`: mitRoleModuleInfo
- `functions/settings.php`: mitIntegrationCards, mitIntegrationPages, mitSettingsFields, mitSettingsPages, mit_settings_index
- `functions/timesheets.php`: mit_item
- `functions/user.php`: mitSessionRestamp
- `includes/cron_jobs.php`: mitDbReady, mit_ai_helper, mit_align, mit_boards, mit_customer_thermometer, mit_ninjaone, mit_qbo_billing, mit_usage
- `includes/footer.php`: mitVersion
- `includes/load_user_session.php`: mitSessionCheck
- `login_provider.php`: mitPortalEntraCheckAccounts, mit_entra_refused
- `scripts/restore_cli.php`: mitRestoreItflowUpdates, mit_itflow_error, mit_updates_applied, mit_updates_error
- `setup/index.php`: mitRestoreItflowUpdates, mit_itflow_error, MountaineerIT, mit_message, mit_updates_error
- `admin/database_updates/3.8.7.php`: MountaineerIT
- `admin/database_updates/3.8.8.php`: MountaineerIT
- `admin/database_updates/4.5.8.php`: mit_billing_minimums, mit_product_no_discount
- `admin/database_updates/4.6.6.php`: mit_outlook_busy, mit_outlook_entries, mit_outlook_events, mit_outlook_links
- `agent/js/calendar.js`: data-mit-move-what, mitAgent, mitWhat
- `agent/js/timesheet.js`: MountaineerIT
- `functions/app.php`: MountaineerIT
- `functions/quote_images.php`: MountaineerIT
- `functions/quote_pricing.php`: MountaineerIT
- `scripts/setup_cli.php`: MountaineerIT, mit_updates_error
- `scripts/update_cli.php`: mit_updates_applied, mit_updates_error

**ITFlow functions it calls**

- `functions/app.php`: getFieldById
- `functions/auth.php`: clientScopeSql
- `functions/database_collation.php`: databaseCollationRepair
- `functions/dev_mode.php`: devModeConfigSet
- `functions/logging.php`: logApp
- `functions/offices.php`: offices
- `functions/products.php`: productStockMove
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/settings.php`: moduleOn

**ITFlow tables** assets, calendar_events, categories, clients, companies, contacts, contract_templates, cron_jobs, documents, files, history, invoice_items, invoices, kb_articles, locations, logs, modules, networks, order_items, payments, po_items, po_receipts, po_tracking, product_stock, products, purchase_orders, quote_items, recurring_invoice_items, recurring_invoices, recurring_tickets, rmm_providers, settings, software, taxes, ticket_attachments, ticket_helpers, ticket_history, ticket_mail_choices, ticket_parts, ticket_replies, ticket_statuses, tickets, timesheet_entries, timesheet_people, timesheets, user_cost_rates, user_invites, user_role_permissions, user_roles, user_settings, users

**ITFlow columns** account_name, added_at, added_by, asset_id, busy_id, category_id, client_id, company_currency, company_id, company_logo_dark, config_cron_alert_state, config_cron_alert_to, config_cron_health_key, config_current_database_version, config_internal_client_id, config_labor_cost_default, config_mail_from_email, config_mail_from_name, config_module_enable_dispatch, config_module_enable_purchasing, config_module_enable_timesheets, config_po_approval_over, config_po_next_number, config_po_prefix, config_project_tickets_apart, config_quote_price_method, config_quote_price_percent, config_timezone, contact_archived_at, contact_client_id, contact_id, contact_user_id, cron_job_name, document_id, event_id, event_repeat_by_day, event_repeat_interval, expense_id, file_id, file_name, file_size, follows_lead, history_id, identity_provider_kind, invite_id, invite_office_id, invoice_archived_at, invoice_client_id, invoice_id, invoice_status, item_cost, item_id, item_image, item_invoice_id, item_price, item_price_method, item_price_percent, item_seat_filter, item_seat_minimum, item_seat_source, kb_article_id, location_address, location_client_id, location_id, location_name, log_action, log_client_id, log_created_at, log_description, log_entity_id, log_id, log_ip, log_type, log_user_agent, log_user_id, mail_choice_by, mail_choice_email, mail_choice_send, mail_choice_ticket_id, mail_choice_updated_at, module_description, module_id, module_name, order_item_client_id, order_item_cost, order_item_created_at, order_item_created_by, order_item_description, order_item_id, order_item_name, order_item_note, order_item_product_id, order_item_quantity, order_item_source, order_item_status, order_item_updated_at, order_item_vendor_id, payment_id, po_approval_note, po_approved_at, po_approved_by, po_cancelled_at, po_created_at, po_created_by, po_currency_code, po_expense_id, po_id, po_item_client_id, po_item_cost, po_item_description, po_item_id, po_item_name, po_item_order, po_item_order_item_id, po_item_po_id, po_item_product_id, po_item_quantity, po_item_received, po_note, po_number, po_order_date, po_ordered_at, po_ordered_by, po_prefix, po_receipt_asset_ids, po_receipt_at, po_receipt_by, po_receipt_id, po_receipt_item_id, po_receipt_po_id, po_receipt_quantity, po_receipt_serials, po_receipt_stock_id, po_received_at, po_ship_to, po_ship_to_office_id, po_shipping, po_status, po_submitted_at, po_total, po_tracking_carrier, po_tracking_created_at, po_tracking_eta, po_tracking_id, po_tracking_number, po_tracking_po_id, po_updated_at, po_vendor_id, po_vendor_reference, product_cost, product_id, product_image, product_name, product_price, product_track_stock, product_type, product_vendor_id, project_id, recurring_invoice_due_mode, recurring_invoice_id, recurring_invoice_lead_days, recurring_ticket_by_day, recurring_ticket_frequency, recurring_ticket_id, recurring_ticket_lead_days, recurring_ticket_lead_mode, recurring_ticket_schedule_minutes, recurring_ticket_schedule_onsite, recurring_ticket_schedule_time, role_id, round_trip, schedule_end, schedule_start, software_id, stock_created_at, stock_id, stock_note, stock_product_id, stock_qty, stock_type, tax_id, ticket_archived_at, ticket_attachment_ticket_id, ticket_billable, ticket_category, ticket_closed_at, ticket_created_at, ticket_history_created_at, ticket_id, ticket_invoice_id, ticket_no_response_at, ticket_number, ticket_part_asset_id, ticket_part_billable, ticket_part_created_at, ticket_part_created_by, ticket_part_description, ticket_part_id, ticket_part_invoice_id, ticket_part_invoice_item_id, ticket_part_name, ticket_part_price, ticket_part_product_id, ticket_part_quantity, ticket_part_stock_taken, ticket_part_ticket_id, ticket_prefix, ticket_project_id, ticket_reply_by, ticket_reply_created_at, ticket_reply_id, ticket_reply_time_worked, ticket_reply_work_end, ticket_reply_work_start, ticket_resolved_at, ticket_schedule, ticket_schedule_end, ticket_sla_from, ticket_status_first_response, ticket_status_id, ticket_status_reply_status_id, timesheet_person_california_from, timesheet_person_keeps, timesheet_person_pay_type, timesheet_person_user_id, trip_id, user_archived_at, user_config_calendar_color, user_config_calendar_state, user_config_timezone, user_cost_rate_created_at, user_cost_rate_created_by, user_cost_rate_from, user_cost_rate_hourly, user_cost_rate_user_id, user_id, user_name, user_office_id, user_role_id, user_role_permission_level, user_service_account, user_token, user_type, vendor_id

**Watched in ITFlow's code** `FROM_DB_UPDATER` `CURRENT_DATABASE_VERSION` `roleModuleInfo` `settingsSave` `settingsPages` `settingsFields` `settingsSearchIndex` `data-settings-tile`

**"ITFlow does this too" words** module_

**Our files** `functions/mit_common.php`, `functions/mit_db_upgrade.php`, `admin/database_updates_mountaineerit.php`, `includes/mit_version.php`, `MIT_CHANGELOG.md`, `admin/includes/mit_changelog_card.php`, `functions/mit_settings_index.php`, `agent/includes/mit_billing_nav.php`

<a id="checks"></a>
## Our checks (hooks, consistency, portability, AI wall, verify, feature map) (`checks`)

**Takes for granted**

- ITFlow's cron dispatcher (includes/cron_jobs.php) runs our jobs.

**Tests** `tests/smoke/30-checks.spec.js`, `tests/scenarios/scenario-cron-registry.php`

**Hooks in ITFlow's files**

- `.htaccess`: MIT_API, MIT_FEATURES
- `admin/database_updates/4.5.9.php`: mit_leave_ledger, mit_leave_rates, mit_settings, mit_time_entries, mit_timesheet_people, mit_timesheets
- `api/v1/enforce_api_rbac.php`: mit_boards, mit_reimbursements, mit_ticket_parts, mit_timesheets
- `functions.php`: mit_boards, mit_reimbursements
- `functions/reports.php`: mit_boards
- `functions/timesheets.php`: mit_reimbursements
- `includes/cron_jobs.php`: mit_boards, mit_consistency, mit_reimbursements, mit_timesheets

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/app.php`: getFieldById
- `functions/settings.php`: moduleOn

**ITFlow tables** assets, clients, contacts, documents, expenses, invoice_items, invoices, kb_articles, order_items, payments, products, records, reimbursements, settings, ticket_parts, tickets, timesheets, trips, users

**ITFlow columns** account_id, added_at, asset_id, client_id, company_id, config_enable_cron, config_module_enable_timesheets, contact_id, document_archived_at, document_client_id, document_id, expense_amount, expense_reimbursement_id, invoice_id, invoice_number, invoice_prefix, invoice_status, item_id, item_name, item_quantity, kb_article_archived_at, kb_article_id, kb_article_published_at, order_item_id, payment_amount, payment_created_at, payment_date, payment_id, payment_invoice_id, payment_method, product_id, reimbursement_amount, reimbursement_id, reimbursement_reference, reimbursement_user_id, ticket_archived_at, ticket_client_id, ticket_closed_at, ticket_id, ticket_number, ticket_part_billable, ticket_part_id, ticket_part_invoice_id, ticket_part_name, ticket_prefix, ticket_resolved_at, timesheet_id, timesheet_period_end, timesheet_period_start, timesheet_status, timesheet_user_id, trip_id, user_id, user_name

**Our files** `scripts/mit_3cx_watch_worker.php`, `scripts/mit_ai_embed_worker.php`, `scripts/mit_ai_wall_check.php`, `scripts/mit_consistency_check.php`, `scripts/mit_feature_lib.php`, `scripts/mit_feature_map.php`, `scripts/mit_features.php`, `scripts/mit_function_check.php`, `scripts/mit_hook_check.php`, `scripts/mit_hook_proof.php`, `scripts/mit_parts_check.php`, `scripts/mit_portability_check.php`, `scripts/mit_test_fixture.php`, `scripts/mit_upstream_impact.php`, `scripts/mit_drawio_update.sh`, `scripts/mit_test_copy.sh`, `scripts/mit_verify.sh`, `scripts/mit_hooks.txt`, `scripts/mit_hook_proof_accepted.txt`, `scripts/mit_hook_proof_switch.txt`, `functions/mit_consistency.php`, `cron/mit_consistency.php`, `MIT_FEATURES.md`, `MIT_API.md`

<a id="dev_mode"></a>
## Development mode (a production copy on a test server) (`dev_mode`)

**Takes for granted**

- All mail goes through cron/mail_queue.php (PHPMailer) - the redirect sits just before the send.
- Stripe is set up in includes/stripe_init.php; custom actions go through triggerCustomAction; log forwarding through functions/log_forward.php.
- cron/ticket_email_parser.php and cron/ai_triage.php can be stopped with cronJobStop.

**Tests** `tests/smoke/17-dev-mode.spec.js`, `tests/scenarios/scenario-dev-mode-mail.php`

**Hooks in ITFlow's files**

- `cron/mail_queue.php`: mit_common
- `functions.php`: mit_common, mit_ct
- `functions/dev_mode.php`: mitDevRetireOldLines
- `functions/identity_provider.php`: mit_common
- `functions/logging.php`: mitDevMode
- `includes/cron_jobs.php`: mit_ct

**ITFlow functions it calls**

- `functions/dev_mode.php`: devModeMailTo, devModeOn

**Watched in ITFlow's code** `cronJobStop` `triggerCustomAction` `logForwardSend`

**"ITFlow does this too" words** dev_mode, sandbox, test_mode

**Our files** `functions/mit_dev_mode.php`

<a id="backup_restore"></a>
## Restore from Admin > Backup (`backup_restore`)

**Takes for granted**

- ITFlow's backupInspectArchive / backupRestoreArchive / backupAssertUploadsGuards and the backups table.
- load_global_settings.php fixes CURRENT_DATABASE_VERSION for the request (so a restore walks the updates itself).

**Tests** `tests/scenarios/scenario-restore-tempdir.php`

**Hooks in ITFlow's files**

- `cron/mail_queue.php`: mit_common
- `functions.php`: mit_common
- `functions/backup_restore.php`: mitRestoreUseTempDir, mit_backup_restore
- `functions/identity_provider.php`: mit_common

**ITFlow functions it calls**

- `functions/backup.php`: backupDeleteDirectory, backupStorageDir

**Watched in ITFlow's code** `backupRestoreArchive` `backupInspectArchive` `backupAssertUploadsGuards`

**"ITFlow does this too" words** backupRestore, restore_archive, restoreArchive, steps/restore, restore_upload

**Our files** `functions/mit_backup_restore.php`

<a id="cron_health"></a>
## Cron health (warning, emails, /mit_health.php) (`cron_health`)

**Takes for granted**

- ITFlow's cron_jobs table (status, last run, interval) and settings.config_cron_last_dispatch_at.

**Tests** `tests/scenarios/scenario-cron-watch.php`, `tests/smoke/81-cron-health.spec.js`

**Hooks in ITFlow's files**

- `admin/oauth_microsoft_mail_callback.php`: mit_m365
- `admin/post/settings_mail.php`: mit_m365
- `functions.php`: mit_cron_health, mit_m365
- `functions/calendar_sync_microsoft.php`: mit_m365
- `functions/cron_health.php`: mitCronExtraProblems, mit_cron_health
- `functions/mail_graph.php`: mit_m365
- `functions/request.php`: mit_m365
- `includes/top_nav.php`: mit_cron_nav

**ITFlow functions it calls**

- `functions/cron_health.php`: cronHealthProblems
- `functions/sanitize.php`: escapeHtml

**Watched in ITFlow's code** `config_cron_last_dispatch_at`

**"ITFlow does this too" words** cron_alert, health, heartbeat, cron_fail, cronWatch

**Our files** `functions/mit_cron_health.php`, `includes/mit_cron_nav.php`, `mit_health.php`

<a id="theme"></a>
## Modern look, logo options, sign-in screen, client tiles, time fields, portal tables (`theme`)

**Takes for granted**

- A login's copy buttons (functions/credential.php): username .itflow-credential-user + .itflow-copy, password .itflow-credential-pw .itflow-credential-copy, link .itflow-copy[title="Copy link"] - set to 1em.
- The side menu: li.nav-header headings with the section's li items after them in the same list (folded by js/mit_nav_sections.js).
- ITFlow's markup classes: .app-header, .app-sidebar .nav-link.active, .card-header.bg-dark, .itflow-dash-rail*, .itflow-client-switcher.
- Company theme colours as body.theme-<colour> (admin/settings_theme.php); statuses coloured through --itflow-status-bg.
- login.php / client pages send CSP default-src 'self' - our files there must be files, not inline.

**Tests** `tests/smoke/26-portal-phone.spec.js`, `tests/smoke/46-client-tiles.spec.js`, `tests/smoke/80-theme-look.spec.js`, `tests/smoke/87-nav-sections.spec.js`, `tests/smoke/93-credential-copy.spec.js`, `tests/smoke/94-quick-look-fit.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_user_preferences
- `agent/assets.php`: mitClientTiles
- `agent/includes/inc_client_top_head.php`: mitClientHeadMeta
- `agent/software.php`: mitClientTiles
- `agent/tickets.php`: mitClientTiles
- `agent/user/post/profile.php`: mitThemeSavePreference
- `agent/user/user_preferences.php`: mitThemePreferenceField
- `client/includes/footer.php`: mit_portal_tables
- `client/login_reset.php`: mitLoginHead
- `functions.php`: mit_ninjaone, mit_theme
- `includes/cron_jobs.php`: mit_ninjaone
- `includes/header.php`: mitThemeHead
- `login.php`: mitLoginHead

**ITFlow functions it calls**

- `functions/dashboard.php`: dashboardDuration
- `functions/sanitize.php`: escapeHtml
- `functions/software.php`: softwareSeatsUsedSql
- `functions/ticket.php`: ticketOverdueSql
- `functions/ticket_internal.php`: ticketClientSql

**ITFlow tables** assets, categories, invoices, quotes, records, software, software_assets, software_contacts, tags, ticket_replies, tickets, users

**ITFlow columns** asset_archived_at, asset_client_id, asset_id, asset_install_date, asset_purchase_date, asset_warranty_expire, client_id, contact_id, software_archived_at, software_client_id, software_expire, software_id, software_seats, ticket_assigned_to, ticket_closed_at, ticket_id, ticket_project_id, ticket_reply_archived_at, ticket_reply_created_at, ticket_reply_ticket_id, ticket_reply_time_worked, ticket_resolved_at

**ITFlow page ids / classes its scripts and styles use** `#items` `.app-header` `.app-main` `.app-sidebar` `.app-wrapper` `.itflow-client-avatar` `.itflow-client-head` `.itflow-client-head-name` `.itflow-client-switcher` `.itflow-dash-money-value` `.itflow-dash-rail` `.itflow-dash-rail-clear` `.itflow-dash-rail-count` `.itflow-dash-rail-detail` `.itflow-dash-rail-item` `.itflow-dash-rail-label` `.itflow-theme-swatch`

**Watched in ITFlow's code** `app-header` `app-sidebar` `itflow-dash-rail` `itflow-client-switcher` `--itflow-accent` `--itflow-status-bg` `login-box` `itflow-credential-copy` `itflow-credential-user` `itflow-ticket-glance` `itflow-cal-tile` `title="Copy link"`

**"ITFlow does this too" words** theme, dark_mode, logo

**Our files** `functions/mit_theme.php`, `css/mit_login.css`, `css/mit_theme.css`, `css/mit_login_nodes.svg`, `css/fonts/inter/OFL.txt`, `css/fonts/inter/inter-latin-ext-wght-normal.woff2`, `css/fonts/inter/inter-latin-wght-normal.woff2`, `js/mit_theme.js`, `js/mit_time_inputs.js`, `js/mit_nav_sections.js`, `js/mit_portal_tables.js`, `functions/mit_client_tiles.php`

<a id="emails"></a>
## Email look: logo inside the message, resolved wording, notification switches (`emails`)

**Takes for granted**

- Every email is built by ITFlow's emailHtml / emailQueue / ticketMailSend and sent by cron/mail_queue.php.
- emailHtml links the logo as https://<base url>/uploads/settings/<file> (mitMailInlineImages embeds it).
- Each recipient is greeted by emailQueue ("Hello <name>,") - our wording must not greet again.
- ticketMailSchedule / ticketMailAssigned / recurringTicketMailAssigned are where schedule and assignment mail is built.

**Tests** `tests/scenarios/scenario-mail-logo.php`, `tests/smoke/25-notifications.spec.js`, `tests/scenarios/scenario-sched-booking.php`, `tests/scenarios/scenario-sched-gaps.php`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `admin/post/settings_purchase_order.php`: mitNotificationsSave, mit_lines
- `admin/post/settings_ticket.php`: mitNotificationsSave, mit_changed
- `admin/post/settings_timesheet.php`: mitNotificationsSave
- `admin/settings_purchase_order.php`: mitNotificationSections
- `admin/settings_ticket.php`: mitNotificationSections
- `admin/settings_timesheet.php`: mitNotificationSections
- `agent/modals/ticket/ticket_edit_schedule.php`: mitScheduleNotifyField
- `agent/post/ticket.php`: mitScheduleNotifyFromPost
- `functions.php`: mit_notifications
- `functions/ticket.php`: mitScheduleExtraRecipients, mitScheduleNotify, mit_notifications, mit_contact, mit_extra, mit_watchers
- `functions/timesheets.php`: mitNotifyOn, mit_notifications

**ITFlow functions it calls**

- `functions/billing.php`: billingCompany
- `functions/contact.php`: contactOnlyLocationSql
- `functions/email.php`: emailCapturing
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/settings.php`: settingsSectionEnd, settingsSectionStart
- `functions/ticket.php`: ticketCcEmails, ticketColleagueRecipients

**ITFlow tables** clients, contacts, locations, settings, ticket_ccs, tickets, timesheets

**ITFlow columns** company_name, contact_archived_at, contact_client_id, contact_email, contact_id, contact_name, contact_primary, location_contact_id, location_id, ticket_cc_email, ticket_cc_ticket_id, ticket_client_id, ticket_contact_id, ticket_id, ticket_location_id, ticket_onsite, ticket_schedule, user_name

**Watched in ITFlow's code** `/uploads/settings/` `addToMailQueue` `ticketMailSchedule` `ticketMailAssigned` `ticketEmailContent`

**"ITFlow does this too" words** notify_schedule, schedule_notify, inline_image, email_logo, resolved_message

**Our files** `functions/mit_notifications.php`, `agent/js/mit_schedule_notify.js`

<a id="calendar"></a>
## Calendar (agent colours, booking ends, conflicts, Left behind, 7 days, weekday repeats, event agents, holidays, own time zone) (`calendar`)

**Takes for granted**

- Stored booking / event times are clock times in the company zone (includes/inc_set_timezone.php); mit_zones.php moves them onto the viewer's clock at the edges.
- Bookings are tickets.ticket_schedule (+ our ticket_schedule_end); ticketSetSchedule / ticketCancelSchedule change them.
- functions/calendar.php builds the sources (calendarSources / calendarSourceItems / calendarEventItems); agent/js/calendar.js draws them with FullCalendar v7.
- Attendee agents (calendar_event_attendees.attendee_user_id) are an entry's assignment.
- Holidays are business_holidays (Admin > SLA closure days).

**Tests** `tests/smoke/08-calendar.spec.js`, `tests/smoke/50-sched-window.spec.js`, `tests/smoke/52-calendar-state-moves.spec.js`, `tests/smoke/53-event-repeat-weekday.spec.js`, `tests/smoke/54-recurring-ticket-weekday.spec.js`, `tests/scenarios/scenario-sched-booking.php`, `tests/scenarios/scenario-sched-gaps.php`, `tests/scenarios/scenario-sched-sources.php`, `tests/scenarios/scenario-sched-workload.php`, `tests/smoke/95-time-zones.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings, mit_user_preferences
- `admin/settings_ticket.php`: mitServiceTicketColor, mit_calendar_card
- `agent/calendar.php`: data-mit-agent, mit_calendar
- `agent/js/calendar.js`: MountaineerIT, data-mit-agent, mitStriped
- `cron/ticket_email_parser.php`: mit_ticket_techs
- `functions.php`: mit_calendar, mit_projects
- `functions/calendar.php`: mitCalendarTicketItems, mit_calendar
- `functions/ticket_helpers.php`: mit_ticket_techs
- `functions/ticket_reply_recipients.php`: mit_ticket_techs

**ITFlow functions it calls**

- `functions/auth.php`: hasClientAccess
- `functions/calendar.php`: calendarAgentColor, calendarColor
- `functions/logging.php`: logAudit
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/ticket.php`: ticketReference, ticketScheduleConflicts, ticketScheduleEnd

**ITFlow tables** settings, tickets

**ITFlow columns** ticket_client_id, ticket_subject, user_id

**Watched in ITFlow's code** `ticket_schedule` `calendarSourceItems` `calendarEventItems` `eventContent` `eventDidMount` `headerToolbar` `business_holidays`

**"ITFlow does this too" words** schedule_end, calendar_color, agent_color, by_day, byday

**Our files** `functions/mit_calendar.php`, `js/mit_repeat_on.js`, `admin/includes/mit_calendar_card.php`, `admin/post/mit_calendar_settings.php`

<a id="outlook_m365"></a>
## Microsoft 365 app (certificate), Graph mail, sign-in, the calendar-only app ITFlow's Calendar Sync signs in with (`outlook_m365`)

**Takes for granted**

- Mail OAuth settings (config_mail_oauth_*) and the token flow in functions/request.php httpFormPost / admin/post/settings_mail.php.
- cron/mail_queue.php sends one PHPMailer message per email; cron/ticket_email_parser.php reads mail through ImapEngine's Mailbox.
- Ticket invites are iCal with UID ticket-<id>@ (createiCalStr).
- ITFlow's Calendar Sync (functions/calendar_sync*.php, 26.12.9) reads its Microsoft app from config_calendar_sync_microsoft_* (secret sealed by calendarSyncSeal) and asks for tokens in calendarSyncMicrosoftTokenCall; calls go through calendarSyncHttp; people return to agent/user/calendar_sync_return.php.

**Tests** `tests/scenarios/scenario-calendar-sync-cert.php`, `tests/scenarios/scenario-dev-mode-mail.php`, `tests/scenarios/scenario-m365-hooks.php`, `tests/scenarios/scenario-m365-signin.php`, `tests/scenarios/scenario-parser-boards.php`, `tests/smoke/82-m365-mail-settings.spec.js`, `tests/smoke/79-platform-pages.spec.js`, `tests/scenarios/scenario-sched-booking.php`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `admin/identity_providers.php`: mit_m365_signin_card
- `admin/oauth_microsoft_mail_callback.php`: mitMicrosoftTokenFields, mit_m365, mit_token_fields, mit_token_url
- `admin/post/settings_mail.php`: mitM365KeepCertificateSecret, mitMicrosoftTokenFields, mit_m365
- `admin/settings_calendar_sync.php`: mit_calendar_sync_card
- `admin/settings_mail.php`: mit_m365_card
- `functions.php`: mit_m365
- `functions/calendar_sync.php`: mitMicrosoftTestUrl
- `functions/calendar_sync_microsoft.php`: mitMicrosoftTestUrl, mitMicrosoftTokenFields, mit_m365
- `functions/identity_provider.php`: mitMicrosoftTokenFields, mit_m365_signin
- `functions/mail_graph.php`: mitMicrosoftTokenFields, mit_m365
- `functions/request.php`: mitMicrosoftTokenFields, mit_m365

**ITFlow functions it calls**

- `functions/calendar_sync.php`: calendarSyncSeal, calendarSyncSecret
- `functions/identity_provider.php`: identityProviderDomainValid, identityProviderRedirectUri, identityProviderSecretSeal, identityProviderWrite, identityProvidersReady
- `functions/logging.php`: logApp, logAudit
- `functions/mail_graph.php`: mailGraphForget, mailGraphScopesOf
- `functions/mail_secret.php`: mailSecretOpen, mailSecretSeal, mailSecretSealed
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: randomString, validateCSRFToken

**ITFlow tables** calendars, contacts, credentials, domains, identity_providers, settings

**ITFlow columns** client_id, company_id, config_calendar_sync_microsoft_client_id, config_calendar_sync_microsoft_client_secret, config_calendar_sync_microsoft_tenant, config_mail_graph_scopes, config_mail_oauth_access_token, config_mail_oauth_access_token_expires_at, config_mail_oauth_client_id, config_mail_oauth_client_secret, config_mail_oauth_refresh_token, config_mail_oauth_tenant_id, identity_provider_agents, identity_provider_client_id, identity_provider_client_secret, identity_provider_contacts, identity_provider_domains, identity_provider_enabled, identity_provider_id, identity_provider_kind, identity_provider_name, identity_provider_redirect_path, identity_provider_required, identity_provider_tenant

**Watched in ITFlow's code** `httpFormPost` `XOAUTH2` `new Mailbox(` `createiCalStr` `config_mail_oauth_client_secret` `'oauth-app'` `ms_connect_group` `mailOauthRedirect` `tab-oauth` `oauth_connect_microsoft_mail` `settings:reset` `function calendarSyncMicrosoftTokenCall(` `function calendarSyncHttp(` `config_calendar_sync_microsoft_client_secret` `calendar_sync_return.php` `function calendarSyncSeal(`

**"ITFlow does this too" words** graph, outlook, m365, microsoft

**Our files** `functions/mit_m365.php`, `functions/mit_m365_signin.php`, `admin/includes/mit_m365_card.php`, `admin/includes/mit_m365_signin_card.php`, `admin/includes/mit_calendar_sync_card.php`, `admin/post/mit_m365.php`

<a id="ticket_techs"></a>
## Additional techs (helpers) on tickets (`ticket_techs`)

**Takes for granted**

- tickets.ticket_assigned_to is the one lead; ticketChangeAssignee changes it (four paths, none hooked - mitTicketTechsTidy on read).
- Assignee reply copies hang off ticketMailAssigneeReplied (parser, client/post.php).

**Tests** `tests/smoke/42-helpers.spec.js`, `tests/scenarios/scenario-helpers.php`, `tests/scenarios/scenario-parser-boards.php`

**Hooks in ITFlow's files**

- `agent/modals/ticket/ticket_helper.php`: mitAgentCanWorkTicket
- `agent/post/ticket.php`: mitTicketClientMoved
- `cron/ticket_email_parser.php`: mitAgentCanWorkTicket, mit_ticket_techs
- `functions/ticket_helpers.php`: mitAgentCanWorkTicket, mitTicketHelperUid, mit_ticket_techs, mit_uid
- `functions/ticket_reply_recipients.php`: mitReplyRecipientsHelperFootnotes, mitReplyRecipientsHelpers, mit_ticket_techs

**ITFlow functions it calls**

- `functions/format.php`: selectOptionData, selectOptionUser
- `functions/ticket.php`: ticketRow
- `functions/ticket_helpers.php`: ticketAssignedSql, ticketHelperRemove, ticketHelpers, ticketHelpersReady
- `functions/user.php`: userClientAccess

**ITFlow tables** modules, tickets, user_role_permissions, user_roles, users

**ITFlow columns** module_id, module_name, role_archived_at, role_id, role_is_admin, ticket_assigned_to, ticket_id, user_avatar, user_email, user_id, user_name, user_role_id, user_role_permission_level

**Watched in ITFlow's code** `ticket_assigned_to` `ticketMailAssigneeReplied` `ticketChangeAssignee`

**"ITFlow does this too" words** collaborator, additional_tech, helper, ticket_users, ticket_assignees

**Our files** `functions/mit_ticket_techs.php`

<a id="dispatch"></a>
## Dispatch board, Workload, This week (`dispatch`)

**Takes for granted**

- Booking = ticketChangeAssignee + ticketSetSchedule; the Schedule dialog repeats Edit ticket / Change client / SLA rules (change_client_ticket, ticketMergeInto in agent/post/ticket.php).
- ticketSlaState for SLA counts; Admin > SLA working hours.

**Tests** `tests/scenarios/scenario-dispatch-client-move.php`, `tests/smoke/14-dispatch-role.spec.js`, `tests/smoke/51-dispatch-flow.spec.js`, `tests/smoke/92-dispatch-dialog.spec.js`, `tests/scenarios/scenario-sched-workload.php`, `tests/scenarios/scenario-dispatch-hours.php`, `tests/scenarios/scenario-sched-sources.php`, `tests/smoke/95-time-zones.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_user_preferences
- `agent/ajax.php`: mitDispatchBeforeBook, mitDispatchEditNeeds, mit_dispatch, mit_dispatch_details_message, mit_why
- `agent/dispatch.php`: mitDispatchEditNeeds, mitDispatchLevel, mitDispatchScheduleFields, mitDispatchViewerHours, mit_dispatch, mit_dispatch_extras
- `agent/js/dispatch.js`: mit_dispatch
- `agent/post/ticket.php`: mit_board
- `api/v1/enforce_api_rbac.php`: mit_boards
- `functions.php`: mit_boards, mit_dispatch, mit_notifications, mit_projects
- `functions/dispatch.php`: mitDispatchBoardSql, mitDispatchLevel, mitDispatchQueueBoards, mit_dispatch
- `functions/reports.php`: mit_boards
- `functions/ticket.php`: mit_notifications
- `functions/timesheets.php`: mit_notifications
- `includes/cron_jobs.php`: mit_boards

**ITFlow functions it calls**

- `functions/app.php`: getFieldById
- `functions/auth.php`: clientIsOwn, clientScopeSql, hasClientAccess, lookupUserPermission
- `functions/calendar.php`: calendarCanScheduleTickets
- `functions/dispatch.php`: dispatchAgents, dispatchCan
- `functions/logging.php`: logAudit, logTicketHistory, triggerCustomAction
- `functions/project_phase.php`: projectPhaseResetSql
- `functions/project_tickets.php`: projectTicketsServiceSql
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: moduleOn
- `functions/sla.php`: applyTicketSla
- `functions/ticket.php`: ticketCategoryId, ticketClientOwnedAssetIds, ticketClientOwnedId, ticketIsOpen, ticketNewGuestKeys, ticketProjectId, ticketReference, ticketRow, ticketScheduleValue, ticketSetOtherAssets
- `functions/ticket_fields.php`: ticketChangePriority, ticketChangeStatus, ticketPickableStatuses
- `functions/ticket_internal.php`: ticketInternalSql, ticketIsInternal
- `functions/ticket_link.php`: ticketLinkedKeepOwnClient
- `functions/ticket_parts.php`: ticketPartsReady
- `functions/ticket_reply_recipients.php`: ticketReplyRecipientsForget
- `functions/ticket_vendor.php`: ticketCcClientSql
- `functions/user_timezone.php`: timezoneShifted, timezoneView

**ITFlow tables** assets, categories, clients, contact_assets, contacts, credentials, modules, notifications, slas, ticket_assets, ticket_ccs, ticket_parts, ticket_replies, tickets, trips, users

**ITFlow columns** asset_archived_at, asset_client_id, asset_id, asset_name, asset_type, category_archived_at, category_id, category_name, category_type, client_archived_at, client_id, client_name, contact_archived_at, contact_client_id, contact_email, contact_id, contact_name, contact_primary, contact_title, module_name, sla_archived_at, sla_id, sla_name, ticket_archived_at, ticket_asset_id, ticket_assigned_to, ticket_billable, ticket_category, ticket_cc_email, ticket_cc_ticket_id, ticket_client_id, ticket_closed_at, ticket_contact_id, ticket_id, ticket_location_id, ticket_part_asset_id, ticket_part_invoice_id, ticket_part_ticket_id, ticket_priority, ticket_project_id, ticket_reply_by, ticket_reply_from_email, ticket_reply_from_name, ticket_reply_ticket_id, ticket_reply_type, ticket_schedule, ticket_sla_id, ticket_status, ticket_status_id, ticket_status_name, ticket_subject, ticket_vendor_id, trip_client_id, trip_location_id, trip_ticket_id, user_archived_at, user_email, user_id, user_type

**ITFlow page ids / classes its scripts and styles use** `#dispatchScheduleModal`

**Watched in ITFlow's code** `ticketMergeInto` `ticketSlaState` `change_client_ticket` `dispatchScheduleModal` `data-dispatch-schedule-ticket` `data-dispatch-schedule-others` `data-dispatch-schedule-error` `data-other`

**"ITFlow does this too" words** dispatch, workload

**Our files** `agent/includes/mit_dispatch_extras.php`, `functions/mit_dispatch.php`, `agent/mit_dispatch_ajax.php`, `agent/js/mit_dispatch.js`

<a id="boards"></a>
## Service boards (routing, escalation, round-robin, by role, pickers, report) (`boards`)

**Takes for granted**

- New tickets come from add_ticket, the parser's addTicket, the portal, the API, recurring and projects (a sweep catches the rest).
- quickPick() / js/quick_pick.js markup and quick_pick_options / quick_pick_set in agent/ajax.php.
- Ticket lists are agent/tickets.php + ticket_list.php / ticket_kanban.php; dashboard counts in functions/dashboard.php.

**Tests** `tests/smoke/07-boards.spec.js`, `tests/smoke/13-board-roles.spec.js`, `tests/smoke/15-ticket-picks.spec.js`, `tests/smoke/48-boards-ui.spec.js`, `tests/scenarios/scenario-boards.php`, `tests/scenarios/scenario-parser-boards.php`, `tests/scenarios/scenario-picks-project.php`, `tests/scenarios/scenario-board-scope.php`, `tests/scenarios/scenario-board-quiet.php`, `tests/smoke/49-board-quiet.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings, mit_user_preferences
- `admin/modals/role/role_add.php`: mitBoardRoleField
- `admin/modals/role/role_edit.php`: mitBoardRoleField
- `admin/post/roles.php`: mitBoardRoleSave, mit_boards_changed
- `admin/post/settings_ticket.php`: mitQuickTicketBoardSave, mit_changed
- `admin/settings_ticket.php`: mitQuickTicketBoardField
- `agent/ajax.php`: mitBoardVisibleSql, mitTicketPickOptions, mitTicketPickSet, mit_dispatch, mit_options, mit_set
- `agent/dashboard.php`: mitBoardDashCard, mitBoardDashLinks, mitBoardDashPicker
- `agent/dispatch.php`: mit_dispatch
- `agent/includes/get_side_nav_counts.php`: mitBoardVisibleSql
- `agent/includes/inc_all_client.php`: mitBoardVisibleSql
- `agent/js/dispatch.js`: mit_dispatch
- `agent/modals/ticket/ticket_add.php`: mitBoardNewTicketField
- `agent/modals/ticket/ticket_quick.php`: mitQuickTicketBoardInput
- `agent/post/ticket.php`: mitBoardAfterCreate, mitBoardRoute, mit_board
- `agent/ticket.php`: mitBoardEscalateMenuItem, mitBoardTicketProp
- `agent/ticket_kanban.php`: mitBoardListTag
- `agent/ticket_list.php`: mitBoardListTag
- `agent/tickets.php`: mitBoardHiddenInput, mitBoardSwitcher, mitBoardTicketsFilter
- `api/v1/enforce_api_rbac.php`: mit_boards
- `cron/ticket_email_parser.php`: mitBoardMessageAddresses, mitBoardRoute, mit_board_addresses
- `functions.php`: mit_boards, mit_dispatch
- `functions/client_overview.php`: mitBoardVisibleSql
- `functions/dashboard.php`: mitBoardDashAnd, mitBoardDashQuietSql
- `functions/dispatch.php`: mit_dispatch
- `functions/reports.php`: mitBoardReportEntry, mit_boards
- `functions/search.php`: mitBoardVisibleSql
- `includes/cron_jobs.php`: mit_boards
- `js/quick_pick.js`: mit_ticket_picks

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/app.php`: addToMailQueue
- `functions/auth.php`: clientScopeSql, enforceUserPermission, hasClientAccess, lookupUserPermission
- `functions/format.php`: formatAssignee
- `functions/logging.php`: logAudit, logTicketHistory
- `functions/reports.php`: reportChart, reportClientId, reportCount, reportCsv, reportEmpty, reportEnforce, reportExporting, reportHeader, reportLateHtml, reportMedian, reportPastYears, reportPeriod, reportRangeSql, reportRateHtml, reportSectionOpen, reportSelectControl, reportShare, reportSlaFigures, reportStats, reportTable, reportTicketSql, reportUrl
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: moduleOn, settingsSelect
- `functions/sla.php`: getBusinessHolidays, getSlaSettings
- `functions/ticket.php`: ticketForModal, ticketForRequest, ticketIsOpen, ticketReference, ticketSlaBreachedSql, ticketUrl
- `functions/ticket_fields.php`: ticketChangeAssignee
- `functions/timesheets.php`: timesheetToday

**ITFlow tables** calendar_busy, categories, charge_codes, clients, notifications, projects, records, settings, ticket_helpers, ticket_replies, tickets, timesheet_entries, timesheets, user_roles, users

**ITFlow columns** busy_end, busy_show_as, busy_start, busy_user_id, category_archived_at, category_id, category_name, category_type, charge_code_id, charge_code_kind, client_archived_at, client_id, client_name, company_id, config_enable_cron, config_smtp_host, config_smtp_provider, notification_action, notification_client_id, notification_entity_id, notification_type, notification_user_id, role_archived_at, role_id, role_is_admin, role_name, ticket_assigned_to, ticket_category, ticket_client_id, ticket_closed_at, ticket_created_at, ticket_first_response_at, ticket_id, ticket_number, ticket_prefix, ticket_project_id, ticket_reply, ticket_reply_by, ticket_reply_ticket_id, ticket_reply_time_worked, ticket_reply_type, ticket_resolution_sla_met, ticket_resolved_at, ticket_sla_id, ticket_subject, timesheet_entry_charge_code_id, timesheet_entry_date, timesheet_entry_minutes, timesheet_entry_user_id, user_archived_at, user_avatar, user_email, user_id, user_name, user_status, user_type

**Watched in ITFlow's code** `quick_pick_options` `quick_pick_set` `applyTicketSla` `dashboardAttention`

**"ITFlow does this too" words** board, tier, escalat, round_robin, auto_assign

**Our files** `functions/mit_boards.php`, `functions/mit_board_roles.php`, `functions/mit_ticket_picks.php`, `admin/mit_boards.php`, `admin/modals/mit_boards/board.php`, `admin/post/mit_boards.php`, `agent/modals/mit_board/board_move.php`, `agent/post/mit_boards.php`, `agent/reports/mit_boards.php`, `cron/mit_boards.php`

<a id="projects"></a>
## Project tickets kept apart (`projects`)

**Takes for granted**

- tickets.ticket_project_id; projectAddTicket / projectRemoveTicket; applyTicketSla.

**Tests** `tests/smoke/44-project-tickets.spec.js`, `tests/scenarios/scenario-picks-project.php`

**Hooks in ITFlow's files**

- `agent/ajax.php`: mit_split_projects
- `functions.php`: mit_projects
- `functions/calendar.php`: mitProjectBookingItems

**ITFlow functions it calls**

- `functions/calendar.php`: calendarSourceItems
- `functions/project_tickets.php`: projectTicketsApart, projectTicketsServiceSql

**ITFlow tables** tickets

**ITFlow columns** ticket_project_id

**Watched in ITFlow's code** `ticket_project_id` `projectAddTicket` `projectRemoveTicket`

**"ITFlow does this too" words** project_ticket

**Our files** `functions/mit_projects.php`

<a id="ticket_page"></a>
## Ticket page: Read tick, timers, list views, Resolve - no response (the layout retired in 26.12.12 - ITFlow's thread page) (`ticket_page`)

**Takes for granted**

- ITFlow 26.12.12's ticket page shows the request as the first message of a thread: .ticket-msg-request with .ticket-msg-head / .ticket-msg-body / .ticket-msg-files.
- Timer keys in localStorage: <id>-startTime / <id>-pausedTime / ticket-timer-running-<id> (agent/js/ticket_time_tracking.js).
- ticketResolve sends no mail itself; ticketMailResolved builds the resolved email.

**Tests** `tests/smoke/43-layout-timers.spec.js`, `tests/smoke/23-bulk-toolbar.spec.js`, `tests/smoke/24-no-response.spec.js`, `tests/smoke/03-our-features.spec.js`, `tests/scenarios/scenario-no-response.php`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings, mit_user_preferences
- `agent/ajax.php`: mitTicketLayoutAjax, mit_ticket_layout
- `agent/ticket.php`: mitTicketLayoutHtml, mit_ticket_layout
- `agent/tickets.php`: mitListViewResetButton, mitListViewRestore
- `functions.php`: mit_diagrams, mit_list_views, mit_ticket_layout
- `functions/backup.php`: mit_diagrams, mit_feedback
- `functions/ticket_pictures.php`: mitRemoteImagesShown, mit_ticket_layout
- `includes/top_nav.php`: mit_timers_nav
- `js/app.js`: mit_diagrams

**ITFlow functions it calls**

- `functions/auth.php`: hasClientAccess, lookupUserPermission
- `functions/logging.php`: logAudit
- `functions/request.php`: flashAlert, redirect
- `functions/security.php`: validateCSRFToken

**ITFlow tables** assets, credentials, documents, files, history, tags, tickets

**ITFlow columns** client_id, ticket_client_id, ticket_details, ticket_id, ticket_internal, ticket_reply

**ITFlow page ids / classes its scripts and styles use** `#replyComposer` `#ticketLinked` `#ticketReplyForm` `#ticketShortcuts`

**Watched in ITFlow's code** `ticket-msg-request` `ticket-msg-head` `ticket-msg-body` `return ticketID + "-" + suffix` `getLocalStorageKey("startTime")` `getLocalStorageKey("pausedTime")` `ticket-timer-running-` `bulkActionButton`

**"ITFlow does this too" words** no_response, ticket_timer, time_tracking, list_view, saved_view, ticket_read

**Our files** `functions/mit_ticket_layout.php`, `agent/js/mit_ticket_read.js`, `agent/js/mit_ticket_linked.js`, `agent/js/mit_ticket_menu.js`, `includes/mit_timers_nav.php`, `functions/mit_list_views.php`, `admin/post/mit_no_response_settings.php`

<a id="reply_recipients"></a>
## Email reply "To" line (internal notes use ITFlow's @mentions) (`reply_recipients`)

**Takes for granted**

- add_ticket_reply emails through ticketMailReply; ours replaces it when mit_send_to_present is posted and records ticketReplyEmailed.
- js/itflow_select.js is the picker (multi-select, data-tags); itflowDismissPopups closes pickers on an editor click.
- The parser files mail from an agent's own address in addReply.

**Tests** `tests/smoke/40-reply-recipients.spec.js`

**Watched in ITFlow's code** `ticketMailReply` `ticketReplyEmailed` `ticketColleagueRecipients` `itflowDismissPopups` `data-tags`

**"ITFlow does this too" words** reply_recipient, ticket_recipient, collaborator, ticket_cc, reply_to, internal_notify

**Our files** 

<a id="reply_times"></a>
## Times on ticket notes on the agent's own clock (`reply_times`)

**Takes for granted**

- ITFlow keeps a note's work times on the company's clock (ticket_replies.ticket_reply_work_start / _end, ticketWorkRange); timezoneToView / timezoneFromView move them onto the viewer's clock.

**Tests** `tests/smoke/09-note-times.spec.js`, `tests/smoke/95-time-zones.spec.js`

**Hooks in ITFlow's files**

- `agent/modals/ticket/ticket_reply_edit.php`: mitReplyViewZoneHint, mitReplyWorkToView
- `agent/post/ticket.php`: mitReplyWorkFromView
- `agent/ticket.php`: mitReplyViewNow, mitReplyViewZoneHint, mitReplyWorkToView
- `functions.php`: mit_reply_times, mit_ts_zones
- `functions/timesheets.php`: mit_ts_zones
- `functions/user_timezone.php`: mit_ts_zones

**ITFlow functions it calls**

- `functions/sanitize.php`: escapeHtml
- `functions/ticket.php`: ticketWorkTimesReady
- `functions/user_timezone.php`: timezoneFromView, timezoneShifted, timezoneToView, timezoneView

**Watched in ITFlow's code** `ticket_reply_work_start` `ticketWorkRange` `function timezoneToView(` `function timezoneFromView(`

**"ITFlow does this too" words** work_start, work_end, time_start, started_at

**Our files** `functions/mit_reply_times.php`

<a id="quotes"></a>
## Quote pricing (cost, markup / margin) and line images (`quotes`)

**Takes for granted**

- Quotes / invoices / recurring are one page: lines saved by agent/post/billing.php (billing_item_save ...), drawn by includes/billing_paper.php.
- products.product_cost / product_vendor_id are ITFlow's (0 = none); quote_items keep our item_cost / price method / image.
- PDFs by functions/billing_pdf.php.

**Tests** `tests/smoke/60-quote-pricing.spec.js`, `tests/smoke/65-quote-images.spec.js`, `tests/scenarios/scenario-quote-convert-same-name.php`, `tests/scenarios/scenario-quote-pricing.php`

**Hooks in ITFlow's files**

- `agent/invoice.php`: mitPaperLineExtras, mit_quotes, mit_staff
- `agent/quote.php`: mitPaperLineExtras, mitQuoteProfitBox, mit_quotes, mit_staff
- `api/v1/products/read.php`: mitProductApiColumns
- `api/v1/read_output.php`: mitApiHideCost, mit_quotes
- `functions.php`: mit_quotes
- `functions/backup.php`: mit_feedback
- `functions/quote_images.php`: mit_images
- `includes/billing_paper.php`: mitPaperAddRow, mitPaperLineExtras, mit_quotes, mit_add_row
- `js/billing_items.js`: mitBillingRefresh, mit_billing_add

**ITFlow functions it calls**

- `functions/billing.php`: billingMoney, billingType, quoteFrequencies, quoteFrequency
- `functions/quote_images.php`: quoteImagesShown
- `functions/quote_pricing.php`: quotePricingSettings
- `functions/sanitize.php`: escapeHtml
- `functions/tax.php`: taxDefaultFor, taxOptionsHtml

**ITFlow tables** assets, contacts, credentials, files, products, quote_items, quotes, taxes

**ITFlow columns** client_id, invoice_id, item_cost, item_frequency, item_id, item_image, item_price, item_price_method, item_price_percent, item_quantity, item_quote_id, product_archived_at, product_cost, product_id, product_image, product_name, quote_currency_code, quote_discount_amount, quote_id, tax_id

**ITFlow page ids / classes its scripts and styles use** `#add-line`

**Watched in ITFlow's code** `billing_item_save` `billing_item_add` `billing_paper` `product_cost`

**"ITFlow does this too" words** margin, markup, item_cost, product_cost, item_image, product_image, price_method

**Our files** `functions/mit_quotes.php`, `js/mit_quote_pricing.js`, `js/mit_billing_add.js`

<a id="procurement"></a>
## Procurement on ITFlow's Purchasing, and our add-ons to ITFlow's ticket parts (to order / on hand, our cost) (`procurement`)

**Takes for granted**

- Stock moves through ITFlow's productStockMove / product_stock (productStockShortfall, productStockReturnInvoice).
- Quotes become invoices by quoteConvert (quoteLineGroups); invoices by billingInvoiceCreate / billingRecalc / billingLineTax.
- Expenses by expenseSave; assets carry asset_invoice_id / _item_id / _product_id.
- ITFlow 3.5.0: rates and net terms come from the client's contract (contractTicketRate / contractClientRate / contractNetTerms) - clients.client_rate / client_net_terms are gone.
- Parts on tickets are ITFlow's (functions/ticket_parts.php, 4.8.5): ticketPartSave / ticketPartDelete / ticketPartsBillInvoice / ticketPartWriteOff - stock comes off the shelf when billed; ours hook in for parts to order / on hand (billed without the product).

**Tests** `tests/smoke/62-procurement-roles.spec.js`, `tests/smoke/63-parts-and-invoice-orders.spec.js`, `tests/smoke/60-quote-pricing.spec.js`, `tests/smoke/37-po-project.spec.js`, `tests/scenarios/scenario-procurement-flow.php`, `tests/scenarios/scenario-procurement-project.php`, `tests/scenarios/scenario-procurement-stock.php`, `tests/scenarios/scenario-procurement-tidy-links.php`, `tests/scenarios/scenario-procurement-undo-receipt.php`, `tests/scenarios/scenario-ticket-part-extras.php`, `tests/scenarios/scenario-contract-terms.php`

**Hooks in ITFlow's files**

- `agent/includes/side_nav.php`: mitAgentNavGroups, mit_to_bill
- `agent/invoice.php`: mitProcInvoiceMenuItem, mitProcInvoiceSummary, mit-invoice
- `agent/modals/purchasing/po_decide.php`: mitPoSeenTotalField
- `agent/modals/quote/quote_to_invoice.php`: mitProcQuoteConvertFields
- `agent/modals/ticket/ticket_part.php`: mitPartOrderField
- `agent/post/purchase_order.php`: mitProcLock, mitProcReceiveReview
- `agent/post/quote.php`: mitProcAfterQuoteConvert
- `agent/post/ticket.php`: mitPartAfterSave, mit_note
- `agent/project.php`: mitProcProjectCard
- `agent/purchase_order.php`: mitPoItemFor, mitPoProjectMenuItem
- `agent/receiving.php`: mitProcReceivingExtras
- `agent/ticket.php`: mitPartOrderBadge
- `api/v1/enforce_api_rbac.php`: mit_ticket_parts
- `functions.php`: mit_procurement
- `functions/agent_nav.php`: mitAgentNavGroups, mit_to_bill
- `functions/billing.php`: mitProcQuoteConvertGroups
- `functions/purchase_orders.php`: mitPoMayApproveOwn, mitPoSeenTotalProblem, mitPoTellSwitches, mitProcAfterReceive, mitProcReceiveNoShelf, mitProcUndoReceiptExtras, mit_po_receipt_extras, mit_bell, mit_own
- `functions/ticket_parts.php`: mitPartBillProductId, mitPartDeleteProblem, mitPartEditProblem, mitPartWritesOffStock
- `includes/cron_jobs.php`: mit_procurement_parts, mit_procurement_tidy

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/app.php`: getFieldById
- `functions/auth.php`: clientScopeSql, enforceUserPermission, hasClientAccess, lookupUserPermission
- `functions/billing.php`: billingItems, billingMoney
- `functions/logging.php`: logAudit
- `functions/products.php`: productOnHand
- `functions/purchase_orders.php`: poAccessible, poApprovers, poForRequest, poLevel, poNumber, poReady, poRequireLevel, poRow, poScopeSql, poStatusBadge, poTrackingFor, poTrackingHtml
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: moduleOn
- `functions/ticket.php`: ticketReference, ticketRow
- `functions/ticket_parts.php`: ticketPartCanPrice, ticketPartRow, ticketPartsReady

**ITFlow tables** assets, clients, history, invoice_items, invoices, logs, order_items, po_items, product_stock, products, projects, purchase_orders, quote_items, settings, ticket_assets, ticket_parts, ticket_replies, tickets, vendors

**ITFlow columns** asset_client_id, asset_id, asset_invoice_id, asset_invoice_item_id, client_id, client_name, company_id, config_enable_cron, invoice_client_id, invoice_id, invoice_number, invoice_prefix, invoice_status, item_cost, item_description, item_frequency, item_id, item_invoice_id, item_name, item_order, item_product_id, item_quantity, item_quote_id, log_action, log_description, log_entity_id, log_type, log_user_id, order_item_client_id, order_item_cost, order_item_created_by, order_item_description, order_item_id, order_item_name, order_item_note, order_item_product_id, order_item_quantity, order_item_source, order_item_status, order_item_vendor_id, po_created_by, po_id, po_item_client_id, po_item_cost, po_item_id, po_item_name, po_item_order, po_item_order_item_id, po_item_po_id, po_item_product_id, po_item_quantity, po_item_received, po_number, po_prefix, po_receipt_asset_ids, po_receipt_id, po_receipt_item_id, po_receipt_quantity, po_status, po_total, po_vendor_id, po_vendor_reference, product_cost, product_id, product_price, product_tax_id, product_track_stock, product_type, product_vendor_id, project_archived_at, project_client_id, project_completed_at, project_id, project_name, project_number, project_prefix, stock_invoice_id, stock_item_id, stock_product_id, stock_qty, ticket_client_id, ticket_id, ticket_number, ticket_part_asset_id, ticket_part_description, ticket_part_id, ticket_part_invoice_id, ticket_part_invoice_item_id, ticket_part_name, ticket_part_product_id, ticket_part_quantity, ticket_part_stock_taken, ticket_part_ticket_id, ticket_prefix, ticket_project_id, ticket_reply, ticket_reply_by, ticket_reply_ticket_id, ticket_reply_time_worked, ticket_reply_type, vendor_archived_at, vendor_client_id, vendor_id, vendor_name

**Watched in ITFlow's code** `productStockMove` `quoteConvert` `quoteLineGroups` `billingInvoiceCreate` `expenseSave` `productStockShortfall` `ticketPartSave` `ticketPartDelete` `ticketPartsBillInvoice` `ticketPartWriteOff` `ticket_part_product_id`

**"ITFlow does this too" words** purchase_order, purchase, procure, receiv, po_, stock, vendor, reorder, unbilled

**Our files** `functions/mit_procurement.php`, `functions/mit_procurement_extras.php`, `functions/mit_procurement_parts.php`, `functions/mit_ticket_parts.php`, `scripts/mit_parts_check.php`, `agent/mit_unbilled_parts.php`, `agent/modals/mit_procurement/from_invoice.php`, `agent/modals/mit_procurement/po_project.php`, `agent/post/mit_procurement_parts.php`, `cron/mit_procurement_tidy.php`, `functions/mit_to_bill.php`

<a id="quick_ticket"></a>
## Quick ticket (top-bar window: client, contact, issue; the contact's open tickets; timer started) (`quick_ticket`)

**Takes for granted**

- Make ticket posts ITFlow's own New Ticket form: agent/post/ticket.php add_ticket (client_id, contact_id, subject, details as HTML, priority, category_id, assigned_to, billable, mit_board) - it redirects to ticket.php?client_id=&ticket_id=.
- ITFlow's ticket timer lives in the browser: agent/js/ticket_time_tracking.js reads <id>-startTime / <id>-pausedTime / ticket-timer-running-<id> on DOMContentLoaded; our start is written by an inline script printed with mitTicketLayoutHtml, before that script runs.
- Admin > Settings > Tickets is ITFlow's settings frame (settingsSectionStart, settingsSelect, settingsSwitch); edit_ticket_settings saves through settingsSave with $also_changed.
- ticketPickableStatuses / ticketChangeStatus set a status other than New / Resolved / Closed; ticketRows lists tickets with their status and assignee.

**Tests** `tests/smoke/89-quick-ticket.spec.js`

**Watched in ITFlow's code** `ticket_time_tracking.js` `getLocalStorageKey("startTime")` `ticket-timer-running-` `ticketPickableStatuses` `ticketChangeStatus` `edit_ticket_settings` `selectOptionContact`

**"ITFlow does this too" words** quick_ticket, quickticket, quick_add, fast_ticket

**Our files** 

<a id="invoice_bulk"></a>
## More bulk actions on the invoices list (mark sent / paid, send by email, cancel, delete) (`invoice_bulk`)

**Takes for granted**

- agent/invoices.php has ITFlow's Bulk Action menu (#bulkActionButton, items with data-bulk="true" and data-modal-url) and ticks named invoice_ids[]; js/bulk_actions.js adds the ticked ids to the modal URL.
- Each action copies ITFlow's own single-invoice handler (agent/post/invoice.php mark_invoice_sent / email_invoice quick send / cancel_invoice / delete_invoice, agent/post/payment.php add_payment) - re-check ours when those change (new rows to clear on delete, new history wording).
- Mark Sent is for Draft, payments for invoiceOpenStatuses() with a balance, Cancel not for Cancelled / Paid / Non-Billable - the same rules agent/invoice.php shows its buttons by.

**Tests** `tests/scenarios/scenario-invoice-bulk.php`

**Watched in ITFlow's code** `bulkActionButton` `data-bulk="true"` `invoice_ids[]` `mark_invoice_sent` `productStockReturnInvoice` `reconcileInvoiceLock` `updateInvoiceStatusFromPayments` `billingPaymentEmail`

**"ITFlow does this too" words** bulk_mark_paid, bulk_delete_invoice, bulk_cancel_invoice, bulk_mark_sent, bulk_email_invoice, invoice_bulk

**Our files** 

<a id="timesheets"></a>
## On ITFlow's timesheets: mileage and purchases paid with payroll, purchases on tickets, time zone history (`timesheets`)

**Takes for granted**

- ITFlow's timesheets (functions/timesheets.php, 26.12.9): timesheetDecide approves / sends back, timesheetReopen reopens (our pay-back lines in both); timesheetLocalDate and timesheetReplyRows date ticket time (our zone lines); timesheetPayBackBox / timesheetPayBackState show what they paid for themselves.
- Mileage is ITFlow trips (trip_own_vehicle, tripClaim, config_mileage_rate); purchases are ITFlow expenses (expense_paid_by, expenseReimburse, reimbursementDelete).
- Admin > Settings > Timesheets is a settings form (settingsSave with lines from ours); timesheetNotify sends every timesheet notice (our bell / email switches).
- The day panel (agent/js/timesheet.js entriesHtml / openDay / refresh / draw) lists ticket entries from timesheetViewDays; timesheetDayLock / timesheetReplyTimeLock / timesheetWhyLocked say what is locked.
- Closure days are business_holidays (Admin > SLAs, admin/post/sla.php add_holiday / delete_holiday); timesheetClosuresChanged puts open timesheets right.
- A person's pay type / keeps a timesheet are timesheet_people (timesheetPerson / timesheetPeople, TIMESHEET_PAY_TYPES); the module switch is config_module_enable_timesheets (moduleOn); invites are accepted by userInviteAccept.

**Tests** `tests/smoke/29-payroll-payback.spec.js`, `tests/smoke/76-trip-locks.spec.js`, `tests/smoke/09-note-times.spec.js`, `tests/smoke/39-holiday-edit.spec.js`, `tests/smoke/05-ts-employment.spec.js`, `tests/scenarios/scenario-ts-approval-off.php`, `tests/scenarios/scenario-ts-employment.php`, `tests/scenarios/scenario-ts-entry-times.php`, `tests/scenarios/scenario-ts-notices.php`, `tests/scenarios/scenario-ts-payroll-payback.php`, `tests/scenarios/scenario-ts-rate-missing.php`, `tests/scenarios/scenario-ts-zone-history.php`, `tests/scenarios/scenario-holiday-edit.php`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings, mit_timesheets
- `admin/modals/timesheet/timesheet_person_edit.php`: mitTsCaDefaultFrom
- `admin/modals/user/user_form.php`: mitTsEmploymentField, mitTsZoneUserField
- `admin/post/settings_timesheet.php`: mitReimbSettingsSave
- `admin/post/users.php`: mitTsEmploymentInviteSave, mitTsEmploymentSave, mitTsZoneUserSave, mit_employment, mit_zone
- `admin/settings_timesheet.php`: mitReimbSettingsSection
- `admin/sla.php`: mitHolidayEditButton, mit_holidays
- `agent/js/timesheet.js`: data-mit-entry, mitTsDayApply, mitTsEntryWhen, mit_ts_entries
- `agent/modals/trip/trip_form.php`: mitReimbTripRateNote
- `agent/post/trip.php`: mitReimbTripLocked, mitReimbTripWhyLocked, mit_held, mit_value, mit_why
- `agent/ticket.php`: mitReimbMenuItem, mitReimbTicketCard
- `agent/timesheet.php`: mitTsEntrySet, mitTsZoneNotice, mit_ts_entries
- `agent/user/post/profile.php`: mitTsEmploymentSave, mit_ts_employment, mit_employment
- `agent/user/user_preferences.php`: mitTsEmploymentField
- `api/v1/enforce_api_rbac.php`: mit_reimbursements, mit_timesheets
- `functions.php`: mit_holidays, mit_reimbursements, mit_ts_employment, mit_ts_entries, mit_ts_zones
- `functions/backup.php`: mit_receipts
- `functions/expenses.php`: mitReimbExpenseWhyLocked, mitReimbReimbursementWhyLocked
- `functions/timesheets.php`: mitReimbOnApprove, mitReimbPayBackEntries, mitReimbPayBackFooter, mitReimbPayBackLabel, mitReimbPayBackWarning, mitReimbPayrollProblem, mitReimbPayrollUndo, mitReimbPayrollUndoProblem, mitTsEntryExtras, mitTsZoneLocalDate, mitTsZoneOf, mit_reimbursements, mit_ts_entries, mit_ts_zones, mit_footer, mit_reimb, mit_user, mit_warn, mit_why
- `functions/user_invite.php`: mitTsEmploymentInviteApply
- `functions/user_timezone.php`: mitTsSaveZone, mit_ts_zones
- `includes/cron_jobs.php`: mit_reimbursements, mit_timesheets

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/app.php`: getFieldById, staticFileUrl
- `functions/auth.php`: hasClientAccess, lookupUserPermission
- `functions/billing.php`: billingMoney, paymentAccounts
- `functions/calendar.php`: calendarIsDate
- `functions/expenses.php`: expenseDelete, expenseLabel, expenseReimburse, reimbursementDelete, reimbursementExpenses
- `functions/format.php`: formatDate
- `functions/logging.php`: logAudit, logTicketHistory
- `functions/reconcile.php`: reconcileCheckDelete
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: checkFileUpload, escapeHtml, escapeSql
- `functions/security.php`: randomString, validateCSRFToken
- `functions/settings.php`: moduleOn, settingsSectionEnd, settingsSectionStart, settingsSelect
- `functions/sla.php`: getBusinessHolidays, restampOpenSlaTickets
- `functions/ticket.php`: ticketForModal, ticketForRequest, ticketReference, ticketRow, ticketTimeSeconds
- `functions/ticket_parts.php`: ticketPartCanPrice, ticketPartRow, ticketPartSave
- `functions/timesheet_california.php`: timesheetCaChangedAfterSigning, timesheetCaChangesBox, timesheetCaOn, timesheetCaProblems
- `functions/timesheet_leave.php`: leaveTimesheetBox
- `functions/timesheets.php`: timesheetClosuresChanged, timesheetCodes, timesheetDates, timesheetDayLock, timesheetForget, timesheetLocalDate, timesheetLock, timesheetLockedDates, timesheetMayCorrect, timesheetMaySee, timesheetNotifyChanged, timesheetPeople, timesheetPeriodFor, timesheetPeriodFromRequest, timesheetPeriodShift, timesheetPerson, timesheetReplyTimeLock, timesheetSettings, timesheetSheet, timesheetToday, timesheetUnlock, timesheetUsers, timesheetUsersWithActivity, timesheetViewDays, timesheetViewSummary, timesheetWho, timesheetWhyLocked
- `functions/trips.php`: tripClaim, tripRules
- `functions/user_timezone.php`: timezoneCompany, timezoneConvert, timezoneField, timezoneName, timezoneOf, timezoneOwn, timezoneSave

**ITFlow tables** accounts, business_holidays, categories, clients, companies, credentials, expenses, reimbursements, settings, ticket_parts, ticket_replies, tickets, timesheet_entries, timesheet_people, timesheets, trips, users, vendors

**ITFlow columns** account_archived_at, account_id, account_name, category_archived_at, category_id, category_name, category_type, charge_code_closure_fill, client_id, client_name, company_currency, company_id, config_enable_cron, config_mileage_rate, expense_account_id, expense_amount, expense_archived_at, expense_category_id, expense_client_id, expense_currency_code, expense_date, expense_description, expense_id, expense_paid_by, expense_receipt, expense_reference, expense_reimbursement_id, expense_vendor_id, holiday_date, holiday_id, holiday_name, reimbursement_date, reimbursement_expense_id, reimbursement_id, reimbursement_reference, reimbursement_user_id, round_trip, ticket_client_id, ticket_closed_at, ticket_id, ticket_number, ticket_part_id, ticket_part_invoice_id, ticket_part_name, ticket_part_price, ticket_part_ticket_id, ticket_prefix, ticket_reply_archived_at, ticket_reply_by, ticket_reply_created_at, ticket_reply_id, ticket_reply_ticket_id, ticket_reply_time_worked, ticket_reply_type, ticket_reply_work_end, ticket_reply_work_start, ticket_subject, timesheet_entry_charge_code_id, timesheet_entry_date, timesheet_entry_id, timesheet_entry_note, timesheet_entry_source, timesheet_entry_user_id, timesheet_id, timesheet_period_end, timesheet_person_california_from, timesheet_person_keeps, timesheet_person_pay_type, timesheet_person_user_id, timesheet_status, timesheet_user_id, trip_archived_at, trip_client_id, trip_date, trip_destination, trip_expense_id, trip_id, trip_miles, trip_own_vehicle, trip_purpose, trip_source, trip_ticket_id, trip_user_id, user_id, user_name, vendor_archived_at, vendor_client_id, vendor_description, vendor_id, vendor_name

**ITFlow page ids / classes its scripts and styles use** `#timesheetData`

**Watched in ITFlow's code** `trip_own_vehicle` `tripClaim` `expenseReimburse` `reimbursementDelete` `expense_paid_by` `config_mileage_rate` `function timesheetDecide(` `function timesheetReopen(` `function timesheetLocalDate(` `function timesheetPayBackBox(` `function timesheetPayBackState(` `edit_timesheet_settings` `function timesheetNotify(` `function entriesHtml(` `function timesheetDayLock(` `function timesheetReplyTimeLock(` `function timesheetClosuresChanged(` `delete_holiday` `timesheet_person_pay_type` `config_module_enable_timesheets` `function userInviteAccept(`

**"ITFlow does this too" words** payroll, reimburse, mileage, zone_change, paid_back

**Our files** `functions/mit_ts_zones.php`, `functions/mit_reimbursements.php`, `agent/modals/mit_reimburse/reimburse.php`, `agent/post/mit_reimbursements.php`, `agent/mit_receipt.php`, `cron/mit_timesheets.php`, `functions/mit_ts_entries.php`, `agent/mit_ts_entries_ajax.php`, `agent/js/mit_ts_entries.js`, `functions/mit_holidays.php`, `admin/post/mit_holidays.php`, `admin/modals/mit_holidays/holiday_edit.php`, `functions/mit_ts_employment.php`, `agent/mit_ts_zone_ajax.php`, `agent/js/mit_ts_zone.js`

<a id="qbo"></a>
## QuickBooks Online (approvals, batches, locks, payments back) (`qbo`)

**Takes for granted**

- Every way an invoice or its payments change goes through a guarded handler (agent/post/invoice.php, billing.php, payment.php, ajax.php, API, nightly, portal, guest pay, bank import, reprice).
- Payments: payments table + updateInvoiceStatusFromPayments; Stripe booking in billingStripeBook.
- Recurring invoices by recurringInvoiceGenerate (auto-send condition).
- Income accounts: products / invoices carry an Income category (product_category_id, invoice_category_id); ticket time is billed by billingTimeInvoice, its lines named by its item_name; the Edit Line window is agent/modals/billing/billing_item.php, saved by billing_item_save.

**Tests** `tests/smoke/10-qbo.spec.js`, `tests/smoke/61-qbo-guards.spec.js`, `tests/smoke/66-qbo-more-doors.spec.js`, `tests/smoke/91-qbo-accounts.spec.js`, `tests/smoke/48-recurring-draft.spec.js`, `tests/scenarios/scenario-recurring-drafts.php`, `tests/scenarios/scenario-qbo-accounts.php`, `tests/scenarios/scenario-qbo-api.php`, `tests/scenarios/scenario-qbo-batch-steps.php`, `tests/scenarios/scenario-qbo-billing-email.php`, `tests/scenarios/scenario-qbo-discount-account.php`, `tests/scenarios/scenario-qbo-flow.php`, `tests/scenarios/scenario-qbo-nightly.php`, `tests/scenarios/scenario-qbo-past-due.php`, `tests/scenarios/scenario-qbo-payments.php`, `tests/scenarios/scenario-qbo-terms.php`, `tests/scenarios/scenario-invoice-bulk.php`, `tests/scenarios/scenario-billing-chain.php`

**Hooks in ITFlow's files**

- `admin/database_updates.php`: mit_db_upgrade
- `admin/database_updates/4.5.8.php`: mit_billing_discounts
- `admin/database_updates/4.5.9.php`: mit_settings
- `agent/ajax.php`: mitQboInvoiceLock, mit_why
- `agent/invoice.php`: mitQboInvoiceBar, mit-invoice
- `agent/invoices.php`: mitQboListBadge, mit_qbo_ids
- `agent/modals/billing/billing_form.php`: mitDiscountAccountField, mitRecurringDraftField
- `agent/modals/billing/billing_item.php`: mitQboLineCategoryField
- `agent/post/billing.php`: mitQboGuardInvoice, mitQboInvoiceLock, mitQboLineCategorySave
- `agent/post/client.php`: mitQboGuardClientDelete
- `agent/post/expense.php`: mitQboGuardInvoice
- `agent/post/income.php`: mitQboInvoiceLock, mitQboPaymentFromQbo, mit_qbo
- `agent/post/invoice.php`: mitDiscountAccountCopy, mitDiscountAccountSave, mitQboGuardEmail, mitQboGuardInvoice
- `agent/post/payment.php`: mitQboGuardInvoice, mitQboGuardPayment, mitQboGuardPaymentEdit, mitQboTakesPayments
- `agent/post/project_phase.php`: mitQboGuardInvoice
- `agent/post/quote.php`: mitDiscountAccountCopy, mitDiscountAccountSave
- `agent/post/recurring_invoice.php`: mitDiscountAccountCopy, mitDiscountAccountSave, mitRecurringDraftSave
- `agent/post/ticket.php`: mitQboGuardInvoice
- `agent/post/trip.php`: mitQboGuardInvoice
- `agent/recurring_invoice.php`: mitRecurringDraftWhy, mit_recurring_drafts, mit_draft_why
- `api/v1/billing_lines.php`: mitQboApiCheck
- `api/v1/clients/delete.php`: mitQboClientLock
- `api/v1/enforce_api_rbac.php`: mit_ticket_parts
- `api/v1/invoice_items/create.php`: mitQboApiCheck
- `api/v1/invoices/cancel.php`: mitQboApiCheck
- `api/v1/invoices/delete.php`: mitQboApiCheck
- `api/v1/invoices/mark_sent.php`: mitQboApiCheck
- `api/v1/invoices/send.php`: mitQboApiCheck
- `api/v1/invoices/update.php`: mitQboApiCheck
- `api/v1/payments/create.php`: mitQboApiCheck
- `api/v1/payments/delete.php`: mitQboApiCheck
- `api/v1/payments/update.php`: mitQboApiCheck
- `client/pay.php`: mitQboTakesPayments
- `client/post.php`: mitQboGuardPayment, mit_invoice_id
- `cron/nightly_tasks.php`: mitQboSendsReminders, mitQboStatementOwn, mitQboTakesPayments
- `functions.php`: mit_discount_account, mit_qbo, mit_recurring_drafts
- `functions/billing.php`: mitQboHandlesInvoiceMail, mitQboTagTimeLines, mitRecurringKeptDraft, mit_hold, mit_recurring_drafts
- `functions/billing_email.php`: mitQboNotRemindedSql
- `functions/billing_pay.php`: mitQboAutopayBlocked, mitQboCardPaymentBooked, mitQboTakesPayments, mit_why
- `functions/income_import.php`: mitQboTakesPayments
- `functions/invoice_actions.php`: mitQboConnected, mitQboInvoiceLock, mit_qbo, mit_qbo_billing
- `functions/products.php`: mitQboInvoiceLock
- `functions/ticket_parts.php`: mitQboInvoiceLock
- `guest/guest_ajax.php`: mitQboTakesPayments
- `guest/guest_pay_invoice_stripe.php`: mitQboCardPaymentBooked
- `includes/cron_jobs.php`: mit_qbo_billing, mit_qbo_sync

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/accounts.php`: accountType
- `functions/app.php`: getFieldById
- `functions/auth.php`: clientScopeSql, enforceUserPermission, lookupUserPermission
- `functions/logging.php`: appNotify, logAudit
- `functions/payments.php`: updateInvoiceStatusFromPayments
- `functions/reconcile.php`: reconcileLock
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: adminNavGroupTabsHtml
- `functions/tax.php`: taxSettings

**ITFlow tables** accounts, categories, clients, companies, contacts, credentials, expenses, history, invoice_items, invoices, payments, products, recurring_invoices, settings, taxes, ticket_parts, tickets, users

**ITFlow columns** account_archived_at, account_id, account_name, added_by, category_archived_at, category_id, category_name, category_type, client_archived_at, client_id, client_name, company_currency, company_id, company_name, config_enable_cron, contact_archived_at, contact_billing, contact_client_id, contact_email, contact_name, contact_primary, history_description, history_invoice_id, history_recurring_invoice_id, history_status, invoice_amount, invoice_archived_at, invoice_category_id, invoice_client_id, invoice_credit_amount, invoice_currency_code, invoice_date, invoice_discount_amount, invoice_due, invoice_id, invoice_note, invoice_number, invoice_prefix, invoice_quote_id, invoice_recurring_invoice_id, invoice_scope, invoice_status, item_archived_at, item_description, item_id, item_invoice_id, item_name, item_order, item_price, item_product_id, item_quantity, item_tax_id, item_total, payment_account_id, payment_amount, payment_currency_code, payment_date, payment_deposit_transfer_id, payment_id, payment_invoice_id, payment_method, payment_reconciliation_id, payment_reference, product_archived_at, product_category_id, product_id, product_name, product_price, product_type, recurring_invoice_id, recurring_invoice_quote_id, tax_archived_at, tax_id, tax_name, tax_percent, ticket_part_invoice_item_id, ticket_part_product_id, user_id, user_name

**Watched in ITFlow's code** `updateInvoiceStatusFromPayments` `billingStripeBook` `recurringInvoiceGenerate` `productRepriceApply` `income_import` `billingTimeInvoice` `product_category_id` `invoice_category_id`

**"ITFlow does this too" words** quickbooks, qbo, xero, accounting_sync, intuit

**Our files** `functions/mit_qbo.php`, `functions/mit_qbo_accounts.php`, `functions/mit_qbo_billing.php`, `functions/mit_qbo_terms.php`, `functions/mit_discount_account.php`, `functions/mit_recurring_drafts.php`, `admin/mit_qbo.php`, `admin/mit_qbo_callback.php`, `admin/post/mit_qbo.php`, `agent/mit_invoice_approvals.php`, `agent/mit_qbo_batch.php`, `agent/mit_qbo_batches.php`, `agent/js/mit_qbo_batch.js`, `agent/post/mit_qbo.php`, `cron/mit_qbo_sync.php`

<a id="phone_3cx"></a>
## 3CX phone system (CRM template: caller names, call records, pop-ups; Call Control API: pop while ringing; switches) (`phone_3cx`)

**Takes for granted**

- ITFlow's phone systems (functions/phone.php, database 4.1.4): phoneSystemKinds() lists the kinds; api/phone/phone_system.php checks the key and sets $phone_system / $phone_reply; phoneCallSave() takes a call record shaped like phoneCdrParse()'s.
- phoneWho / phoneCallerName name a number; phoneUsersForLine finds agents by user_config_phone_line (extension@domain); phonePopCalls / phonePopCall draw pop-ups from phone_events (ringing / outgoing / answered / ended / missed).
- The Setup window (admin/modals/phone/phone_system_setup.php) sets $row, $phone_system_id, $name, $heard before its FusionPBX steps; the Edit window and save_phone_system (admin/post/phone.php) use phoneSystemChangeLines for the audit log.

**Tests** `tests/scenarios/scenario-phone-3cx.php`, `tests/scenarios/scenario-phone-3cx-live.php`, `tests/smoke/38-phone-3cx.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `admin/modals/phone/phone_system_edit.php`: mitPhone3cxEditFields
- `admin/modals/phone/phone_system_setup.php`: mitPhone3cxSetupFile, mit_setup
- `admin/post/phone.php`: mitPhone3cxEditSave
- `api/phone/hook.php`: mitPhone3cxRefusesHook
- `functions.php`: mit_phone_3cx
- `functions/phone.php`: mitPhoneSystemKinds
- `functions/timesheets.php`: mit_label, mit_on
- `includes/cron_jobs.php`: mitPhone3cxLiveSystems, mit_3cx_watch, mit_phone_3cx

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/auth.php`: enforceUserPermission
- `functions/format.php`: formatDateTime, timeAgo
- `functions/logging.php`: logAudit
- `functions/phone.php`: phoneCallSave, phoneDomain, phoneDomainName, phoneHookLine, phoneIsExtension, phoneNumber, phoneNumberText, phonePopCall, phoneSystemName, phoneSystemRow, phoneTablesReady, phoneUrl, phoneUsersForLine, phoneWebUrl, phoneWho
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken

**ITFlow tables** assets, contacts, phone_domains, phone_events, phone_systems, records, settings, tickets

**ITFlow columns** client_id, client_name, company_id, config_enable_cron, config_internal_client_id, contact_email, contact_id, contact_name, phone_domain_client_id, phone_domain_id, phone_event_at, phone_event_call, phone_event_client_id, phone_event_contact_id, phone_event_domain_id, phone_event_kind, phone_event_line, phone_event_name, phone_event_number, phone_event_system_id, phone_event_user_id, phone_system_active, phone_system_heard_at, phone_system_id, phone_system_kind, phone_system_web_url

**Watched in ITFlow's code** `function phoneSystemKinds(` `function phoneCallSave(` `function phoneWho(` `function phoneUsersForLine(` `function phonePopCall(` `function phoneDomain(` `phone_event_at` `save_phone_system` `phoneSystemChangeLines`

**"ITFlow does this too" words** 3cx, crm_template, call_journal

**Our files** `functions/mit_phone_3cx.php`, `api/phone/mit_3cx.php`, `agent/mit_phone_3cx_pop.php`, `admin/modals/mit_phone_3cx/setup.php`, `admin/post/mit_phone_3cx.php`, `scripts/mit_3cx_watch_worker.php`, `cron/mit_3cx_watch.php`

<a id="usage"></a>
## Usage billing (counts on recurring lines, connectors, API) (`usage`)

**Takes for granted**

- recurringInvoiceGenerate copies recurring lines in item_order; usage sets their quantity before auto-send.
- api/v1/enforce_api_rbac.php maps endpoints to modules.
- Seat lines (26.11.3.7): ITFlow's recurringSeatSources / recurringSeatFilter / recurringSeatCount / recurringSeatDescribe take our "usage" source (filter {"metric": name}); billingItemSave posts seat_metric; the Edit Line window shows [data-seat-for=<source>] sections and live-counts through ajax.php recurring_seat_count; a null count leaves the quantity.

**Tests** `tests/smoke/11-usage.spec.js`, `tests/smoke/12-connectors.spec.js`, `tests/scenarios/scenario-usage.php`, `tests/scenarios/scenario-usage-seats.php`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `admin/settings_invoice.php`: mit_usage_card
- `agent/client_overview.php`: mitUsageClientCard
- `agent/modals/billing/billing_item.php`: mitSeatNotTagOptions, mitUsageSeatField, mitUsageSeatOption
- `api/v1/enforce_api_rbac.php`: mit_usage
- `functions.php`: mit_usage
- `functions/billing.php`: mitSeatNotTagDescribe, mitSeatNotTagFilter, mitSeatNotTagSql, mitUsageApply, mitUsageSeatCount, mitUsageSeatDescribe, mitUsageSeatFilter, mitUsageSeatSources, mit_not
- `functions/invoice_actions.php`: mit_qbo_billing
- `includes/cron_jobs.php`: mit_qbo_billing, mit_usage

**ITFlow functions it calls**

- `api/v1/enforce_api_rbac.php`: apiClientScopeSql
- `cron/includes/cron_lock.php`: cronJobStop
- `functions/app.php`: getFieldById
- `functions/auth.php`: clientScopeSql, enforceClientAccess, enforceUserPermission, lookupUserPermission
- `functions/billing.php`: billingLineTax, billingRecalc, recurringSeatCount, recurringSeatDescribe
- `functions/logging.php`: logAudit
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: adminNavGroupTabsHtml
- `functions/tags.php`: tagRow

**ITFlow tables** asset_tags, assets, clients, contact_tags, contacts, history, invoice_items, invoices, products, recurring_invoice_items, recurring_invoices, settings, tags, taxes, users

**ITFlow columns** asset_id, asset_tag_asset_id, asset_tag_tag_id, client_archived_at, client_id, client_name, company_id, config_enable_cron, contact_archived_at, contact_client_id, contact_id, history_description, history_invoice_id, history_status, invoice_amount, invoice_archived_at, invoice_client_id, invoice_currency_code, invoice_date, invoice_discount_amount, invoice_id, invoice_number, invoice_prefix, invoice_status, item_archived_at, item_id, item_invoice_id, item_name, item_order, item_price, item_quantity, item_recurring_invoice_id, item_seat_filter, item_seat_minimum, item_seat_source, item_subtotal, item_tax, item_tax_id, item_total, recurring_invoice_archived_at, recurring_invoice_client_id, recurring_invoice_id, recurring_invoice_number, recurring_invoice_prefix, recurring_invoice_status, tag_archived_at, tag_id, tag_name, tag_type, tax_id, tax_percent, user_id, user_name

**Watched in ITFlow's code** `item_order` `item_seat_source` `enforce_api_rbac` `recurringSeatSources` `recurringSeatFilter` `recurringSeatCount` `recurringSeatDescribe` `recurringInvoiceRefresh` `data-seat-for` `recurring_seat_count`

**"ITFlow does this too" words** usage_line, usage_count, seat, metered, quantity_source

**Our files** `functions/mit_usage.php`, `functions/mit_usage_connectors.php`, `agent/mit_usage_review.php`, `agent/post/mit_usage.php`, `admin/includes/mit_usage_card.php`, `admin/post/mit_usage_connectors.php`, `admin/post/mit_usage_settings.php`, `admin/mit_usage_connectors.php`, `api/v1/mit_usage/create.php`, `api/v1/mit_usage/read.php`, `cron/mit_usage.php`

<a id="ninjaone"></a>
## NinjaOne RMM sync and live status (`ninjaone`)

**Takes for granted**

- Assets table and its columns (serial, make, model, os, ip ...); asset links look like modals/asset/asset.php?...id=

**Tests** `tests/smoke/22-ninjaone-sync.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `admin/rmm_providers.php`: mitNinjaRmmRow
- `agent/asset.php`: mitNinjaAssetButton
- `agent/modals/asset/asset.php`: mitNinjaAssetButton
- `functions.php`: mit_ninjaone
- `functions/settings.php`: mitRmmAlsoPages
- `includes/cron_jobs.php`: mit_ninjaone, mit_ninjaone_sync

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/app.php`: getFieldById
- `functions/auth.php`: clientScopeSql, lookupUserPermission
- `functions/format.php`: timeAgo
- `functions/logging.php`: logAudit
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: adminNavGroupTabsHtml

**ITFlow tables** asset_interfaces, asset_notes, assets, clients, credentials, settings, tickets, users

**ITFlow columns** asset_archived_at, asset_client_id, asset_id, asset_make, asset_model, asset_name, asset_notes, asset_os, asset_purchase_date, asset_serial, asset_status, asset_type, asset_warranty_expire, client_archived_at, client_id, client_name, company_id, config_enable_cron, interface_asset_id, interface_id, interface_ip, interface_mac, interface_name, interface_primary, user_id, user_name

**Watched in ITFlow's code** `modals/asset/asset.php`

**"ITFlow does this too" words** ninja, rmm, device_sync

**Our files** `functions/mit_ninjaone.php`, `admin/mit_ninjaone.php`, `admin/post/mit_ninjaone.php`, `agent/js/mit_ninjaone.js`, `agent/mit_ninjaone_ajax.php`, `cron/mit_ninjaone_sync.php`

<a id="customer_thermometer"></a>
## Customer Thermometer surveys (`customer_thermometer`)

**Takes for granted**

- Resolved / closed tickets by ticket_resolved_at / ticket_closed_at; ticketMergeInto writes "merged this ticket into" history.

**Tests** `tests/smoke/18-customer-thermometer.spec.js`, `tests/scenarios/scenario-ct-responses.php`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `agent/client_overview.php`: mitCtClientCard, mit_align_card
- `agent/dashboard.php`: mitCtDashCard
- `functions.php`: mit_ct
- `includes/cron_jobs.php`: mit_ct, mit_customer_thermometer

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/app.php`: getFieldById
- `functions/auth.php`: clientScopeSql, enforceUserPermission, hasClientAccess, lookupUserPermission
- `functions/format.php`: selectOptionClient
- `functions/logging.php`: logAudit, logTicketHistory
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: adminNavGroupTabsHtml
- `functions/ticket.php`: ticketNoResponseReady, ticketReference

**ITFlow tables** clients, contacts, credits, settings, ticket_history, tickets, users

**ITFlow columns** client_abbreviation, client_archived_at, client_id, client_name, company_id, config_enable_cron, contact_archived_at, contact_email, contact_id, contact_name, ticket_archived_at, ticket_assigned_to, ticket_client_id, ticket_closed_at, ticket_contact_id, ticket_history_description, ticket_history_ticket_id, ticket_id, ticket_no_response_at, ticket_number, ticket_prefix, ticket_resolved_at, ticket_subject, user_id, user_name

**Watched in ITFlow's code** `merged this ticket into`

**"ITFlow does this too" words** survey, feedback, csat, satisfaction, rating

**Our files** `functions/mit_ct.php`, `admin/mit_customer_thermometer.php`, `admin/post/mit_customer_thermometer.php`, `agent/mit_ct_reviews.php`, `cron/mit_customer_thermometer.php`

<a id="align"></a>
## MSP Align (read only) (`align`)

**Takes for granted**

- Client overview's Needs attention block and the dashboard's $attention items.

**Tests** `tests/smoke/27-align.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `agent/asset.php`: mitAlignAssetPanel
- `agent/assets.php`: mitAlignAssetBadge
- `agent/client_overview.php`: mitAlignClientCard, mitAlignReplacesAttention, mit_align_card
- `agent/dashboard.php`: mitAlignDashCard, mit_align_dash
- `agent/includes/inc_client_top_head.php`: mitAlignClientButton
- `agent/modals/asset/asset.php`: mitAlignAssetPanel
- `agent/software.php`: mitAlignLicenseLine
- `functions.php`: mit_align
- `includes/cron_jobs.php`: mit_align, mit_align_sync

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/auth.php`: clientScopeSql
- `functions/dashboard.php`: dashboardCount
- `functions/logging.php`: logAudit
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: adminNavGroupTabsHtml
- `functions/ticket.php`: ticketSlaBreachedSql
- `functions/ticket_internal.php`: ticketClientSql

**ITFlow tables** assets, backups, budget, clients, settings, software, tickets

**ITFlow columns** asset_id, client_archived_at, client_id, client_name, company_id, config_enable_cron, software_id, ticket_closed_at, ticket_id, ticket_resolved_at

**Watched in ITFlow's code** `Needs attention`

**"ITFlow does this too" words** align, vcio, lifecycle

**Our files** `functions/mit_align.php`, `admin/mit_align.php`, `admin/post/mit_align.php`, `cron/mit_align_sync.php`

<a id="ai_helper"></a>
## AI helper (library, Ask panel, write-up, local embeddings) - behind the password wall (`ai_helper`)

**Takes for granted**

- ITFlow's AI providers (ai_providers, aiProviderRow, aiProviderHeaders, callAiApi, getAiModel, aiCan, aiReady, aiRedact, aiCleanHtml, aiDocumentSplit).
- callAiApi posts messages as given (OpenAI chat format) - a user message made of parts (text + image_url, pictures with an Ask AI question) passes through; our one line in its redaction loop redacts the text parts.
- Documents: add_document handler and modals/document/document_form.php; archived = *_archived_at.
- Knowledge Base (26.12.1, M070): kb_articles - published = kb_article_published_at set, archived = kb_article_archived_at; kbOn() / kbClosedText(2); the add_kb_article handler and modals/kb/kb_article_form.php with its Published switch (checkbox name="published"); kb_article.php?kb_article_id= is the article page.

**Tests** `tests/smoke/32-ai-helper.spec.js`, `tests/smoke/33-ai-panel.spec.js`, `tests/smoke/34-ai-document.spec.js`, `tests/smoke/35-ai-local.spec.js`, `tests/smoke/69-ai-pictures.spec.js`, `tests/scenarios/scenario-ai-ask.php`, `tests/scenarios/scenario-ai-document.php`, `tests/scenarios/scenario-ai-documents.php`, `tests/scenarios/scenario-ai-kb.php`, `tests/scenarios/scenario-ai-library.php`, `tests/scenarios/scenario-ai-local.php`, `tests/scenarios/scenario-ai-pictures.php`, `tests/scenarios/scenario-ai-scrub.php`, `tests/scenarios/scenario-ai-wall.php`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `functions.php`: mit_ai_helper
- `includes/cron_jobs.php`: mit_ai_helper, mit_ai_index
- `includes/top_nav.php`: mit_timers_nav

**ITFlow functions it calls**

- `cron/includes/cron_lock.php`: cronJobStop
- `functions/ai.php`: aiCan, aiCleanHtml, aiProviderHeaders, aiProviderRow, aiProviderUrl, aiReady, aiRedact, aiUsageRecord, callAiApi, getAiModel
- `functions/ai_document.php`: aiDocumentSplit
- `functions/ai_ticket.php`: aiHtmlToText
- `functions/auth.php`: clientScopeSql, hasClientAccess, lookupUserPermission, permissionRefuse
- `functions/kb.php`: kbClosedText, kbOn
- `functions/logging.php`: logAudit
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: validateCSRFToken
- `functions/settings.php`: adminNavGroupTabsHtml
- `functions/ticket.php`: ticketUrl

**ITFlow tables** ai_models, ai_providers, ai_usage, clients, documents, files, folders, history, kb_articles, networks, settings, tags, ticket_replies, tickets

**ITFlow columns** ai_model_name, ai_provider_api_key, ai_provider_api_url, ai_provider_id, ai_provider_kind, ai_provider_name, ai_provider_redact, ai_usage_created_at, ai_usage_feature, ai_usage_tokens_in, ai_usage_tokens_out, client_archived_at, client_id, client_name, company_id, config_enable_cron, config_module_enable_kb, document_archived_at, document_client_id, document_content, document_created_at, document_description, document_id, document_name, document_updated_at, kb_article_archived_at, kb_article_content, kb_article_created_at, kb_article_id, kb_article_published_at, kb_article_review_months, kb_article_summary, kb_article_title, kb_article_updated_at, ticket_archived_at, ticket_client_id, ticket_closed_at, ticket_created_at, ticket_details, ticket_id, ticket_number, ticket_prefix, ticket_reply, ticket_reply_archived_at, ticket_reply_created_at, ticket_reply_id, ticket_reply_ticket_id, ticket_reply_type, ticket_reply_updated_at, ticket_resolved_at, ticket_subject, ticket_updated_at, user_id

**Watched in ITFlow's code** `callAiApi` `aiRedact` `getAiModel` `aiCleanHtml` `aiDocumentSplit` `document_form.php` `kbClosedText` `kb_article_form.php` `add_kb_article` `kb_article_published_at`

**"ITFlow does this too" words** embedding, knowledge, assistant, copilot, ai_search, ai_chat, ai_ask, ai_answer

**Our files** `functions/mit_ai_ask.php`, `functions/mit_ai_diagram.php`, `functions/mit_ai_docs.php`, `functions/mit_ai_helper.php`, `functions/mit_ai_local.php`, `admin/mit_ai_helper.php`, `admin/post/mit_ai_helper.php`, `agent/mit_ai_ajax.php`, `agent/js/mit_ai_helper.js`, `agent/modals/mit_ai/document.php`, `agent/modals/mit_ai/kb_article.php`, `cron/mit_ai_index.php`

<a id="feedback"></a>
## Bugs & ideas (bug reports and feature requests in the top bar) (`feedback`)

**Takes for granted**

- The top bar is includes/top_nav.php, which requires our includes/mit_timers_nav.php (it echoes mitFeedbackNav).
- Admin > Debug is admin/debug.php (one require of our switch card before its script).
- ITFlow's notifications table (notification_type / notification / notification_action / notification_user_id / notification_entity_id) is the bell.
- Admins are users whose role has role_is_admin = 1 ($session_is_admin).

**Tests** `tests/smoke/84-feedback.spec.js`

**Hooks in ITFlow's files**

- `admin/database_updates/4.5.9.php`: mit_settings
- `admin/debug.php`: mit_feedback_card
- `cron/mail_queue.php`: mit_common
- `functions.php`: mit_common
- `functions/backup.php`: mit_feedback
- `functions/identity_provider.php`: mit_common
- `includes/top_nav.php`: mit_timers_nav

**ITFlow functions it calls**

- `functions/logging.php`: logAudit
- `functions/request.php`: flashAlert, redirect
- `functions/sanitize.php`: escapeHtml
- `functions/security.php`: validateCSRFToken

**ITFlow tables** files, notifications, user_roles, users

**ITFlow columns** notification_action, notification_entity_id, notification_type, notification_user_id, role_id, role_is_admin, user_archived_at, user_id, user_name, user_role_id, user_status, user_type

**Watched in ITFlow's code** `notification_action` `role_is_admin` `session_is_admin`

**"ITFlow does this too" words** feedback, feature_request, bug_report, suggestion

**Our files** `functions/mit_feedback.php`, `agent/mit_feedback_ajax.php`, `agent/js/mit_feedback.js`, `admin/includes/mit_feedback_card.php`, `admin/post/mit_feedback_settings.php`

<a id="service_users"></a>
## API / service accounts (logins API keys act as - out of every agent list, no browser sign-in) (`service_users`)

**Takes for granted**

- ITFlow's API keys act as an agent (api_keys.api_key_user_id) who must be an active agent with a role (apiKeyAgentProblem).
- Agent lists are queries with user_type = 1 on users - each carries one guarded mitServiceUserSql(...) after that condition.
- Agent sign-in is login.php (the user loop) and includes/load_user_session.php on every agent / admin page.

**Tests** `tests/smoke/96-service-users.spec.js`, `tests/scenarios/scenario-service-users.php`

**ITFlow functions it calls**

- `functions/service_account.php`: serviceAccountIs, serviceAccountsReady

**ITFlow tables** users

**ITFlow columns** user_id, user_service_account

**Watched in ITFlow's code** `api_key_user_id` `apiKeyAgentProblem` `quickPickAgents` `ticketMentionAgents` `signInAdmins`

**"ITFlow does this too" words** service_account, api_user, user_is_api, bot_user

**Our files** `functions/mit_service_users.php`

<a id="upload_types"></a>
## More kinds of file for ticket attachments and a client's Files (audio such as .m4a, video, pictures, documents, device settings, archives) - never web pages, scripts or programs (`upload_types`)

**Takes for granted**

- ITFlow checks uploads against TICKET_ATTACHMENT_EXTENSIONS (tickets, the email parser, canned responses, texts) and fileUploadExtensions() (Files, Knowledge Base files, the API) in functions/files.php, by the final extension (checkFileUpload); uploads/.htaccess keeps stored files from running.

**Tests** `tests/smoke/41-upload-types.spec.js`

**Hooks in ITFlow's files**

- `functions/files.php`: MIT_UPLOAD_EXTENSIONS, mit_upload_types

**Watched in ITFlow's code** `const TICKET_ATTACHMENT_EXTENSIONS` `function fileUploadExtensions(` `function checkFileUpload(`

**"ITFlow does this too" words** m4a, upload_extensions

**Our files** `functions/mit_upload_types.php`

<a id="diagrams"></a>
## Diagrams with draw.io: network and site maps edited inside ITFlow - in Files (editable PNGs, earlier versions kept) and in documents; new ones from the client's assets or drawn by AI (`diagrams`)

**Takes for granted**

- ITFlow's client files live in uploads/clients/<client>/<file_reference_name> (files table: file_name, file_ext, file_size, file_client_id, file_folder_id, file_archived_at); agent/file.php serves them; folderOwnedId checks a folder.
- ITFlow's document save (agent/post/document.php add / edit) turns data: images into files with saveBase64Images(html, <root>/uploads/documents/, "uploads/documents/", id) and keeps the content before in document_versions; documentContentRaw / documentHtmlPurify (classes and the uploads address kept).
- The document editor is TinyMCE ".tinymce" (js/app.js init, toolbar as groups) inside a form with an add_document / edit_document submit; the document page shows the content in .itflow-document-body.
- agent/files.php builds each item's ⋮ menu in filesItemMenu($item) (kind, id, name, archived, row) and has an Upload split button with "Document from template" in its menu.
- A map from assets reads ITFlow's assets (asset_type as in functions/asset_type.php ASSET_TYPES), asset_interfaces (interface_ip / _network_id / _primary), asset_interface_links (interface_a_id / _b_id), networks (network_vlan / network / network_gateway), locations and racks / rack_units (unit_start_number / _end_number / unit_face, rack_units_descending).
- Draw with AI uses ITFlow's callAiApi with getAiModel('Documentation') and OpenAI-style picture parts (image_url), like Ask AI.

**Tests** `tests/smoke/58-diagrams.spec.js`, `tests/scenarios/scenario-diagrams.php`, `tests/scenarios/scenario-diagram-build.php`

**Hooks in ITFlow's files**

- `.htaccess`: mit_drawio
- `agent/files.php`: mitDiagramFileMenu, mitDiagramNewButton
- `agent/modals/file/file.php`: mitDiagramDetailsButton
- `functions.php`: mit_ai_helper, mit_diagrams
- `functions/backup.php`: mit_diagrams
- `includes/cron_jobs.php`: mit_ai_helper
- `includes/top_nav.php`: mit_timers_nav
- `js/app.js`: mitDiagrams, mit_diagrams

**ITFlow functions it calls**

- `functions/ai.php`: aiReady, callAiApi, getAiModel
- `functions/asset_type.php`: assetTypeName
- `functions/auth.php`: clientScopeSql, enforceClientAccess, enforceUserPermission, lookupUserPermission
- `functions/files.php`: documentContentRaw, folderOwnedId, saveBase64Images
- `functions/logging.php`: logAudit
- `functions/markdown.php`: documentMarkdownSet, documentMarkdownSql, markdownSaveImages, markdownToHtml
- `functions/sanitize.php`: escapeHtml, escapeSql
- `functions/security.php`: randomString, validateCSRFToken

**ITFlow tables** asset_interface_links, asset_interfaces, assets, clients, credentials, document_versions, documents, files, history, locations, networks, rack_units, racks, users

**ITFlow columns** ai_provider_redact, asset_archived_at, asset_client_id, asset_id, asset_location_id, asset_make, asset_model, asset_name, asset_type, client_id, document_archived_at, document_client_id, document_content, document_content_raw, document_created_at, document_created_by, document_description, document_id, document_markdown, document_name, document_updated_at, document_updated_by, document_version_content, document_version_created_at, document_version_created_by, document_version_description, document_version_document_id, document_version_markdown, document_version_name, file_archived_at, file_client_id, file_created_at, file_created_by, file_description, file_ext, file_folder_id, file_id, file_mime_type, file_name, file_reference_name, file_size, file_updated_at, folder_id, interface_a_id, interface_archived_at, interface_asset_id, interface_b_id, interface_id, interface_ip, interface_link_id, interface_name, interface_network_id, interface_primary, location_archived_at, location_client_id, location_id, location_name, network_archived_at, network_client_id, network_gateway, network_id, network_name, network_subnet, network_vlan, rack_archived_at, rack_client_id, rack_id, rack_location_id, rack_name, rack_units, rack_units_descending, unit_archived_at, unit_asset_id, unit_device, unit_end_number, unit_face, unit_id, unit_parent_id, unit_position, unit_rack_id, unit_start_number, unit_type, user_id, user_name

**ITFlow page ids / classes its scripts and styles use** `#mitDiagrams` `.itflow-document-body`

**Watched in ITFlow's code** `function saveBase64Images(` `function documentContentRaw(` `function documentHtmlPurify(` `function filesItemMenu(` `itflow-document-body` `Document from template` `itflowDocumentEditor` `asset_interface_links` `rack_units_descending` `function assetTypeName(`

**"ITFlow does this too" words** drawio, diagram, network_map, networkMap, topology, mxgraph, diagrams.net

**Our files** `functions/mit_diagrams.php`, `functions/mit_diagram_assets.php`, `functions/mit_ai_diagram.php`, `agent/mit_diagrams_ajax.php`, `agent/js/mit_diagrams.js`, `agent/modals/mit_diagram/versions.php`, `scripts/mit_drawio_update.sh`, `mit_drawio/LICENSE`, `mit_drawio/favicon.ico`, `mit_drawio/index.html`, `mit_drawio/open.html`, `mit_drawio/shortcuts.svg`, `mit_drawio/images/apple-touch-icon.png`, `mit_drawio/images/aui-wait.gif`, `mit_drawio/images/delete.png`, `mit_drawio/images/drawlogo-gray.svg`, `mit_drawio/images/drawlogo-text-bottom.svg`, `mit_drawio/images/drawlogo.svg`, `mit_drawio/images/drawlogo48.png`, `mit_drawio/images/droptarget.png`, `mit_drawio/images/github-logo-white.svg`, `mit_drawio/images/github-logo.svg`, `mit_drawio/images/gitlab-logo-white.svg`, `mit_drawio/images/gitlab-logo.svg`, `mit_drawio/images/google-drive-logo-white.svg`, `mit_drawio/images/google-drive-logo.svg`, `mit_drawio/images/icon-192-maskable.png`, `mit_drawio/images/icon-192.png`, `mit_drawio/images/icon-512-maskable.png`, `mit_drawio/images/icon-512.png`, `mit_drawio/images/logo-confluence.png`, `mit_drawio/images/logo-flat-small.png`, `mit_drawio/images/logo-flat.png`, `mit_drawio/images/logo-jira.png`, `mit_drawio/images/logo.png`, `mit_drawio/images/manifest.json`, `mit_drawio/images/onedrive-logo-white.svg`, `mit_drawio/images/onedrive-logo.svg`, `mit_drawio/images/osa_database.png`, `mit_drawio/images/osa_drive-harddisk.png`, `mit_drawio/images/spin.gif`, `mit_drawio/images/trello-logo-white-orange.svg`, `mit_drawio/images/trello-logo.svg`, `mit_drawio/js/PostConfig.js`, `mit_drawio/js/PreConfig.js`, `mit_drawio/js/app.min.js`, `mit_drawio/js/bootstrap.js`, `mit_drawio/js/extensions.min.js`, `mit_drawio/js/main.js`, `mit_drawio/js/math-print.js`, `mit_drawio/js/orgchart.min.js`, `mit_drawio/js/shapes-14-6-5.min.js`, `mit_drawio/js/stencils.min.js`, `mit_drawio/js/viewer-static.min.js`, `mit_drawio/resources/dia.txt`, `mit_drawio/styles/grapheditor.css`, `mit_drawio/styles/high-contrast.css`, `mit_drawio/math4/es5/drawio-mathjax.min.js`, `mit_drawio/mxgraph/css/common.css`, `mit_drawio/styles/fonts/ArchitectsDaughter-Regular.ttf`

<a id="api"></a>
## Our features through the REST API: service boards, timesheets / payroll, ticket parts, and our fields on ITFlow's ticket / invoice / quote / recurring / contract reads (`api`)

**Takes for granted**

- api/v1/validate_api_key.php requires api/v1/enforce_api_rbac.php at global scope: $resource (the endpoint's folder), $resource_module / $operation_level (fail closed on an unmapped folder), apiUserCanAccessClient(), apiClientScopeSql(), $limit / $offset, $session_* of the key's user.
- Reads answer through api/v1/read_output.php, except invoices / quotes / recurring_invoices / contracts read.php, which echo their own JSON (our mitApiExtras line is in each).
- Delete operations need level 3 in the enforcer, so ours that the pages allow at Edit are named remove.php / move.php (level 2).

**Tests** `tests/scenarios/scenario-api-features.php`

**Hooks in ITFlow's files**

- `.htaccess`: MIT_API
- `admin/database_updates/4.5.9.php`: mit_charge_codes, mit_timesheets
- `api/v1/contracts/read.php`: mitApiExtras, mit_api
- `api/v1/enforce_api_rbac.php`: mitApiTsPeople, mit_api, mit_boards, mit_charge_codes, mit_leave, mit_payroll, mit_reimbursements, mit_ticket_parts, mit_timesheets, mit_usage
- `api/v1/invoices/read.php`: mitApiExtras, mit_api
- `api/v1/quotes/read.php`: mitApiExtras, mit_api
- `api/v1/read_output.php`: mitApiExtras, mit_api
- `api/v1/recurring_invoices/read.php`: mitApiExtras, mit_api
- `functions.php`: mit_boards, mit_reimbursements, mit_usage
- `functions/reports.php`: mit_boards
- `functions/timesheets.php`: mit_reimbursements
- `includes/cron_jobs.php`: mit_boards, mit_reimbursements, mit_timesheets, mit_usage

**ITFlow functions it calls**

- `api/v1/enforce_api_rbac.php`: apiClientScopeSql, apiUserCanAccessClient
- `functions/app.php`: getFieldById
- `functions/auth.php`: clientScopeSql
- `functions/sanitize.php`: escapeSql
- `functions/settings.php`: moduleOn
- `functions/ticket.php`: ticketIsOpen
- `functions/ticket_parts.php`: ticketPartDelete, ticketPartRow, ticketPartSave, ticketPartsSelect
- `functions/timesheet_leave.php`: leaveBalancesAt, leaveBanks
- `functions/timesheets.php`: timesheetCodes, timesheetLevel, timesheetMaySee, timesheetMyReports, timesheetPeriodFor, timesheetPeriodShift, timesheetPerson, timesheetSheet, timesheetStartDate, timesheetTotals, timesheetUsers, timesheetUsersWithActivity

**ITFlow tables** contracts, invoice_items, invoices, quote_items, quotes, recurring_invoice_items, recurring_invoices, tickets, timesheets, users

**ITFlow columns** asset_id, charge_code_archived_at, charge_code_closure_fill, charge_code_color, charge_code_daily_max, charge_code_kind, charge_code_name, charge_code_note_required, charge_code_paid, charge_code_roles, client_id, contract_monthly_hours, contract_unlimited_hours, expense_id, invoice_id, invoice_number, invoice_prefix, item_id, item_invoice_id, item_minimum, item_order, item_quote_id, item_recurring_invoice_id, leave_bank_name, order_item_id, po_id, po_number, product_id, quote_id, recurring_invoice_id, ticket_archived_at, ticket_assigned_to, ticket_client_id, ticket_closed_at, ticket_id, ticket_part_asset_id, ticket_part_billable, ticket_part_created_at, ticket_part_created_by, ticket_part_description, ticket_part_id, ticket_part_invoice_id, ticket_part_name, ticket_part_price, ticket_part_product_id, ticket_part_quantity, ticket_part_ticket_id, ticket_resolved_at, timesheet_decided_at, timesheet_decided_by, timesheet_decision_note, timesheet_id, timesheet_period_start, timesheet_status, timesheet_submitted_at, timesheet_user_id, trip_id, user_email, user_id, user_name

**Watched in ITFlow's code** `enforce_api_rbac.php` `function apiUserCanAccessClient(` `function apiClientScopeSql(` `$resource_module` `$operation_level` `billingApiTaxFields`

**"ITFlow does this too" words** api/v1/boards, api/v1/timesheets, api/v1/payroll, api/v1/parts, service_board

**Our files** `functions/mit_api.php`, `api/v1/mit_boards/move.php`, `api/v1/mit_boards/read.php`, `api/v1/mit_timesheets/read.php`, `api/v1/mit_payroll/read.php`, `api/v1/mit_charge_codes/read.php`, `api/v1/mit_leave/read.php`, `api/v1/mit_reimbursements/read.php`, `api/v1/mit_ticket_parts/create.php`, `api/v1/mit_ticket_parts/read.php`, `api/v1/mit_ticket_parts/remove.php`, `api/v1/mit_ticket_parts/update.php`, `MIT_API.md`

<a id="client_profit"></a>
## Client profitability: labor cost per agent (with history), parts cost, profit and margin, invoiced / paid basis in ITFlow's report (`client_profit`)

**Takes for granted**

- ITFlow's agent/reports/client_profitability.php builds $clients rows through the $client closure (client_id, client_name, client_abbreviation), works out net = income - costs, then $columns (with a 'net' key), $totals and $target_control, and draws reportStats / reportTable.
- Hours there are ticket_replies.ticket_reply_time_worked dated by ticket_reply_created_at; reportRangeSql / reportSegmentControl / reportShare are ITFlow's report helpers.
- Invoices count as sold in Sent / Viewed / Partial / Paid; products.product_cost is ITFlow's product cost.

**Tests** `tests/smoke/36-client-profit.spec.js`, `tests/scenarios/scenario-client-profit.php`

**Hooks in ITFlow's files**

- `functions.php`: mit_profit
- `functions/labor_cost.php`: mitProfitDefaultBasis, mitProfitPartsAdd, mit_profit
- `includes/cron_jobs.php`: mit_procurement_parts

**ITFlow functions it calls**

- `functions/auth.php`: clientScopeSql
- `functions/reports.php`: reportRangeSql

**ITFlow tables** clients, invoice_items, invoices, products, ticket_parts

**ITFlow columns** client_abbreviation, client_id, client_name, invoice_client_id, invoice_date, invoice_id, invoice_status, item_archived_at, item_id, item_invoice_id, item_product_id, product_cost, product_id, ticket_part_id, ticket_part_invoice_item_id, ticket_part_product_id, ticket_part_quantity

**Watched in ITFlow's code** `client_profitability` `reportRangeSql` `reportSegmentControl` `dashboardRevenueSql` `product_cost`

**"ITFlow does this too" words** labor_cost, cost_rate, hourly_cost, profit_margin, user_cost

**Our files** `functions/mit_profit.php`
