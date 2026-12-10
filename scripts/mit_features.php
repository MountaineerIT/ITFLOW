<?php
/*
 * Mountaineer IT - the feature map: every feature of ours, the files it is made of, the tests that prove it, and what it takes
 * for granted about ITFlow. scripts/mit_feature_map.php works out the rest from the code (the ITFlow functions, tables,
 * columns, hooks and page elements each feature uses) and writes MIT_FEATURES.md; scripts/mit_upstream_impact.php reads both
 * to say which features an ITFlow update touches. Every file of ours must belong to at least one feature (the map check fails
 * otherwise) - a new file is added here in the same change.
 *
 *   files     our files (globs, from the repo root)
 *   tests     smoke specs / scenarios that prove it (globs)
 *   assumes   what it relies on ITFlow doing - read these when the impact report names the feature
 *   watch     strings in ITFlow's code it depends on that the code scan can't see (ids, keys, wording) - the impact report
 *             flags any that an update removes
 *   claims    hook names in ITFlow's files that belong to it but no file of ours mentions ('name', or 'itflow/file.php:name' for
 *             one file only) - classes our CSS styles there, the MountaineerIT marker comments in an ITFlow script; most hooks are
 *             placed from the code without this
 *   overlap   words for "ITFlow now does this too" - new ITFlow tables, columns, functions or files with these in the name
 *             are flagged for an ours-or-theirs decision
 */
if (PHP_SAPI !== 'cli' && basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

return [
    'platform' => [
        'name' => 'Shared base (helpers, database updates, version, menus, module switches)',
        'files' => ['functions/mit_common.php', 'functions/mit_db_upgrade.php', 'admin/database_updates_mountaineerit.php', 'admin/database_updates/mountaineerit/*.php', 'includes/mit_version.php', 'MIT_CHANGELOG.md', 'admin/includes/mit_changelog_card.php', 'functions/mit_settings_index.php', 'admin/includes/mit_modules_fields.php', 'agent/includes/mit_billing_nav.php'],
        'tests' => ['tests/scenarios/scenario-collation-columns.php', 'tests/smoke/01-pages.spec.js', 'tests/smoke/90-asset-stamps.spec.js', 'tests/smoke/72-module-switches.spec.js', 'tests/smoke/30-checks.spec.js', 'tests/smoke/77-sign-in-security.spec.js', 'tests/smoke/78-portal-sessions.spec.js', 'tests/smoke/79-platform-pages.spec.js', 'tests/smoke/88-settings-overview.spec.js', 'tests/scenarios/scenario-mail-logo.php', 'tests/scenarios/scenario-api-key-ways.php', 'tests/scenarios/scenario-api-paging-end.php', 'tests/scenarios/scenario-portal-entra-tenant.php', 'tests/smoke/83-contracts.spec.js', 'tests/smoke/99-php-log.spec.js'],
        'assumes' => [
            'ITFlow runs admin/database_updates.php in version order and our runner after it (update_cli, setup, restores).',
            'functions.php requires ours; mit_common.php first.',
            'Module rows (module_*) and roleModuleInfo() are how permissions work; Admin > Settings > Modules form posts to settings_module.php.',
            'Our menus hang off ITFlow\'s side_nav.php sections (INTEGRATIONS, BILLING, SUPPORT); our settings pages join settingsPages() / settingsFields() / the overview\'s $summaries (functions/settings.php, admin/settings.php), which feed the Settings menu, overview and Find a setting.',
        ],
        'watch' => ['FROM_DB_UPDATER', 'CURRENT_DATABASE_VERSION', 'roleModuleInfo', 'settingsSave', 'settingsPages', 'settingsFields', 'settingsSearchIndex', 'data-settings-tile'],
        'overlap' => ['module_'],
    ],
    'checks' => [
        'name' => 'Our checks (hooks, consistency, portability, AI wall, verify, feature map)',
        'files' => ['tests/mocks/*', 'scripts/mit_*.php', 'scripts/mit_*.sh', 'scripts/mit_hooks.txt', 'scripts/mit_hook_proof_accepted.txt', 'scripts/mit_hook_proof_switch.txt', 'functions/mit_consistency.php', 'cron/mit_consistency.php', 'MIT_FEATURES.md', 'MIT_API.md', 'tests/smoke/*', 'tests/scenarios/*', 'tests/.gitignore'],
        'tests' => ['tests/smoke/30-checks.spec.js', 'tests/scenarios/scenario-cron-registry.php'],
        'assumes' => ['ITFlow\'s cron dispatcher (includes/cron_jobs.php) runs our jobs.'],
        'watch' => [],
        'overlap' => [],
    ],
    'dev_mode' => [
        'name' => 'Development mode (a production copy on a test server)',
        'files' => ['functions/mit_dev_mode.php'],
        'tests' => ['tests/smoke/17-dev-mode.spec.js', 'tests/scenarios/scenario-dev-mode-mail.php'],
        'assumes' => [
            'All mail goes through cron/mail_queue.php (PHPMailer) - the redirect sits just before the send.',
            'Stripe is set up in includes/stripe_init.php; custom actions go through triggerCustomAction; log forwarding through functions/log_forward.php.',
            'cron/ticket_email_parser.php and cron/ai_triage.php can be stopped with cronJobStop.',
        ],
        'watch' => ['cronJobStop', 'triggerCustomAction', 'logForwardSend'],
        'overlap' => ['dev_mode', 'sandbox', 'test_mode'],
    ],
    'backup_restore' => [
        'name' => 'Restore from Admin > Backup',
        'files' => ['functions/mit_backup_restore.php'],
        'tests' => ['tests/scenarios/scenario-restore-tempdir.php'],
        'assumes' => [
            'ITFlow\'s backupInspectArchive / backupRestoreArchive / backupAssertUploadsGuards and the backups table.',
            'load_global_settings.php fixes CURRENT_DATABASE_VERSION for the request (so a restore walks the updates itself).',
        ],
        'watch' => ['backupRestoreArchive', 'backupInspectArchive', 'backupAssertUploadsGuards'],
        'overlap' => ['backupRestore', 'restore_archive', 'restoreArchive', 'steps/restore', 'restore_upload'],
    ],
    'cron_health' => [
        'name' => 'Cron health (warning, emails, /mit_health.php)',
        'files' => ['functions/mit_cron_health.php', 'includes/mit_cron_nav.php', 'mit_health.php'],
        'tests' => ['tests/scenarios/scenario-cron-watch.php', 'tests/smoke/81-cron-health.spec.js'],
        'assumes' => ['ITFlow\'s cron_jobs table (status, last run, interval) and settings.config_cron_last_dispatch_at.'],
        'watch' => ['config_cron_last_dispatch_at'],
        'overlap' => ['cron_alert', 'health', 'heartbeat', 'cron_fail', 'cronWatch'],
    ],
    'theme' => [
        'name' => 'Modern look, logo options, sign-in screen, client tiles, time fields, portal tables',
        'files' => ['functions/mit_theme.php', 'css/mit_*.css', 'css/mit_login_nodes.svg', 'css/fonts/inter/*', 'js/mit_theme.js', 'js/mit_time_inputs.js', 'js/mit_nav_sections.js', 'js/mit_dark_content.js', 'js/mit_portal_tables.js', 'functions/mit_client_tiles.php'],
        'tests' => ['tests/smoke/21-brand-logo.spec.js', 'tests/smoke/26-portal-phone.spec.js', 'tests/smoke/46-client-tiles.spec.js', 'tests/smoke/80-theme-look.spec.js', 'tests/smoke/87-nav-sections.spec.js', 'tests/smoke/93-credential-copy.spec.js', 'tests/smoke/94-quick-look-fit.spec.js', 'tests/smoke/59-dark-email.spec.js'],
        'assumes' => [
            'A login\'s copy buttons (functions/credential.php): username .itflow-credential-user + .itflow-copy, password .itflow-credential-pw .itflow-credential-copy, link .itflow-copy[title="Copy link"] - set to 1em.',
            'The side menu: li.nav-header headings with the section\'s li items after them in the same list (folded by js/mit_nav_sections.js).',
            'ITFlow\'s markup classes: .app-header, .app-sidebar .nav-link.active, .card-header.bg-dark, .itflow-dash-rail*, .itflow-client-switcher.',
            'Company theme colours as body.theme-<colour> (admin/settings_theme.php); statuses coloured through --itflow-status-bg.',
            'login.php / client pages send CSP default-src \'self\' - our files there must be files, not inline.',
        ],
        'watch' => ['app-header', 'app-sidebar', 'itflow-dash-rail', 'itflow-client-switcher', '--itflow-accent', '--itflow-status-bg', 'login-box', 'itflow-credential-copy', 'itflow-credential-user', 'itflow-ticket-glance', 'itflow-cal-tile', 'title="Copy link"'],
        'overlap' => ['theme', 'dark_mode', 'logo'],
    ],
    'emails' => [
        'name' => 'Email look: logo inside the message, resolved wording, notification switches',
        'files' => ['functions/mit_notifications.php', 'agent/js/mit_schedule_notify.js'],
        'tests' => ['tests/scenarios/scenario-mail-logo.php', 'tests/smoke/25-notifications.spec.js', 'tests/scenarios/scenario-sched-booking.php', 'tests/scenarios/scenario-sched-gaps.php'],
        'assumes' => [
            'Every email is built by ITFlow\'s emailHtml / emailQueue / ticketMailSend and sent by cron/mail_queue.php.',
            'emailHtml links the logo as https://<base url>/uploads/settings/<file> (mitMailInlineImages embeds it).',
            'Each recipient is greeted by emailQueue ("Hello <name>,") - our wording must not greet again.',
            'ticketMailSchedule / ticketMailAssigned / recurringTicketMailAssigned are where schedule and assignment mail is built.',
        ],
        'watch' => ['/uploads/settings/', 'addToMailQueue', 'ticketMailSchedule', 'ticketMailAssigned', 'ticketEmailContent'],
        'overlap' => ['notify_schedule', 'schedule_notify', 'inline_image', 'email_logo', 'resolved_message'],
    ],
    'calendar' => [
        'name' => 'Calendar (agent colours, booking ends, conflicts, Left behind, 7 days, weekday repeats, event agents, holidays, own time zone)',
        'files' => ['functions/mit_calendar.php', 'js/mit_repeat_on.js', 'admin/includes/mit_calendar_card.php', 'admin/post/mit_calendar_settings.php'],
        'tests' => ['tests/smoke/08-calendar.spec.js', 'tests/smoke/50-sched-window.spec.js', 'tests/smoke/52-calendar-state-moves.spec.js', 'tests/smoke/53-event-repeat-weekday.spec.js', 'tests/smoke/54-recurring-ticket-weekday.spec.js', 'tests/scenarios/scenario-sched-*.php', 'tests/smoke/95-time-zones.spec.js'],
        'assumes' => [
            'Stored booking / event times are clock times in the company zone (includes/inc_set_timezone.php); mit_zones.php moves them onto the viewer\'s clock at the edges.',
            'Bookings are tickets.ticket_schedule (+ our ticket_schedule_end); ticketSetSchedule / ticketCancelSchedule change them.',
            'functions/calendar.php builds the sources (calendarSources / calendarSourceItems / calendarEventItems); agent/js/calendar.js draws them with FullCalendar v7.',
            'Attendee agents (calendar_event_attendees.attendee_user_id) are an entry\'s assignment.',
            'Holidays are business_holidays (Admin > SLA closure days).',
        ],
        'watch' => ['ticket_schedule', 'calendarSourceItems', 'calendarEventItems', 'eventContent', 'eventDidMount', 'headerToolbar', 'business_holidays'],
        'claims' => ['mit_calendar_state', 'mit-cal-agent', 'mit-cal-when', 'mit-tech-dot', 'mitStriped', 'agent/js/calendar.js:MountaineerIT'],
        'overlap' => ['schedule_end', 'calendar_color', 'agent_color', 'by_day', 'byday'],
    ],
    'outlook_m365' => [
        'name' => 'Microsoft 365 app, Graph mail, Outlook calendar per tech',
        'files' => ['tests/mocks/ms/*', 'functions/mit_m365.php', 'functions/mit_m365_signin.php', 'functions/mit_outlook.php', 'admin/includes/mit_m365_card.php', 'admin/includes/mit_m365_signin_card.php', 'admin/post/mit_m365.php', 'agent/user/mit_outlook*.php', 'agent/user/post/mit_outlook.php', 'cron/mit_outlook_sync.php'],
        'tests' => ['tests/scenarios/scenario-sched-outlook.php', 'tests/scenarios/scenario-outlook-entries.php', 'tests/scenarios/scenario-dev-mode-mail.php', 'tests/scenarios/scenario-m365-hooks.php', 'tests/scenarios/scenario-m365-signin.php', 'tests/scenarios/scenario-parser-boards.php', 'tests/smoke/82-m365-mail-settings.spec.js', 'tests/smoke/79-platform-pages.spec.js', 'tests/scenarios/scenario-sched-booking.php'],
        'assumes' => [
            'Mail OAuth settings (config_mail_oauth_*) and the token flow in functions/request.php httpFormPost / admin/post/settings_mail.php.',
            'cron/mail_queue.php sends one PHPMailer message per email; cron/ticket_email_parser.php reads mail through ImapEngine\'s Mailbox.',
            'Ticket invites are iCal with UID ticket-<id>@ (createiCalStr).',
        ],
        'watch' => ['httpFormPost', 'XOAUTH2', 'new Mailbox(', 'createiCalStr', 'config_mail_oauth_client_secret',
            "'oauth-app'", 'ms_connect_group', 'mailOauthRedirect', 'tab-oauth', 'oauth_connect_microsoft_mail', 'settings:reset'],
        'overlap' => ['graph', 'outlook', 'm365', 'microsoft'],
    ],
    'ticket_techs' => [
        'name' => 'Additional techs (helpers) on tickets',
        'files' => ['functions/mit_ticket_techs.php'],
        'tests' => ['tests/smoke/42-helpers.spec.js', 'tests/scenarios/scenario-helpers.php', 'tests/scenarios/scenario-parser-boards.php'],
        'assumes' => [
            'tickets.ticket_assigned_to is the one lead; ticketChangeAssignee changes it (four paths, none hooked - mitTicketTechsTidy on read).',
            'Assignee reply copies hang off ticketMailAssigneeReplied (parser, client/post.php).',
        ],
        'watch' => ['ticket_assigned_to', 'ticketMailAssigneeReplied', 'ticketChangeAssignee'],
        'overlap' => ['collaborator', 'additional_tech', 'helper', 'ticket_users', 'ticket_assignees'],
    ],
    'dispatch' => [
        'name' => 'Dispatch board, Workload, This week',
        'files' => ['agent/includes/mit_dispatch_extras.php', 'functions/mit_dispatch*.php', 'agent/mit_dispatch*.php', 'agent/js/mit_dispatch.js', 'agent/js/mit_dispatch_week.js'],
        'tests' => ['tests/smoke/47-dispatch-week.spec.js', 'tests/smoke/14-dispatch-role.spec.js', 'tests/smoke/51-dispatch-flow.spec.js', 'tests/smoke/92-dispatch-dialog.spec.js', 'tests/scenarios/scenario-sched-workload.php', 'tests/scenarios/scenario-dispatch-hours.php', 'tests/scenarios/scenario-sched-sources.php', 'tests/smoke/95-time-zones.spec.js'],
        'assumes' => [
            'Booking = ticketChangeAssignee + ticketSetSchedule; the Schedule dialog repeats Edit ticket / Change client / SLA rules (change_client_ticket, ticketMergeInto in agent/post/ticket.php).',
            'ticketSlaState for SLA counts; Admin > SLA working hours.',
        ],
        'watch' => ['ticketMergeInto', 'ticketSlaState', 'change_client_ticket', 'dispatchScheduleModal', 'data-dispatch-schedule-ticket', 'data-dispatch-schedule-others',
            'data-dispatch-schedule-error', 'data-other'],
        'overlap' => ['dispatch', 'workload'],
    ],
    'boards' => [
        'name' => 'Service boards (routing, escalation, round-robin, by role, pickers, report)',
        'files' => ['functions/mit_boards.php', 'functions/mit_board_roles.php', 'functions/mit_ticket_picks.php', 'admin/mit_boards.php', 'admin/modals/mit_boards/*.php', 'admin/post/mit_boards.php', 'agent/modals/mit_board/*.php', 'agent/post/mit_boards.php', 'agent/reports/mit_boards.php', 'cron/mit_boards.php'],
        'tests' => ['tests/smoke/07-boards.spec.js', 'tests/smoke/13-board-roles.spec.js', 'tests/smoke/15-ticket-picks.spec.js', 'tests/smoke/48-boards-ui.spec.js', 'tests/scenarios/scenario-boards.php', 'tests/scenarios/scenario-parser-boards.php', 'tests/scenarios/scenario-picks-project.php', 'tests/scenarios/scenario-board-scope.php', 'tests/scenarios/scenario-board-quiet.php', 'tests/smoke/49-board-quiet.spec.js'],
        'assumes' => [
            'New tickets come from add_ticket, the parser\'s addTicket, the portal, the API, recurring and projects (a sweep catches the rest).',
            'quickPick() / js/quick_pick.js markup and quick_pick_options / quick_pick_set in agent/ajax.php.',
            'Ticket lists are agent/tickets.php + ticket_list.php / ticket_kanban.php; dashboard counts in functions/dashboard.php.',
        ],
        'watch' => ['quick_pick_options', 'quick_pick_set', 'applyTicketSla', 'dashboardAttention'],
        'overlap' => ['board', 'tier', 'escalat', 'round_robin', 'auto_assign'],
    ],
    'projects' => [
        'name' => 'Project tickets kept apart',
        'files' => ['functions/mit_projects.php'],
        'tests' => ['tests/smoke/44-project-tickets.spec.js', 'tests/scenarios/scenario-picks-project.php'],
        'assumes' => ['tickets.ticket_project_id; projectAddTicket / projectRemoveTicket; applyTicketSla.'],
        'watch' => ['ticket_project_id', 'projectAddTicket', 'projectRemoveTicket'],
        'overlap' => ['project_ticket'],
    ],
    'ticket_page' => [
        'name' => 'Ticket page: layout, Read tick, timers, list views, Resolve - no response',
        'files' => ['functions/mit_ticket_layout.php', 'agent/js/mit_ticket_layout.js', 'includes/mit_timers_nav.php', 'functions/mit_list_views.php', 'admin/post/mit_no_response_settings.php'],
        'tests' => ['tests/smoke/43-layout-timers.spec.js', 'tests/smoke/23-bulk-toolbar.spec.js', 'tests/smoke/24-no-response.spec.js', 'tests/smoke/03-our-features.spec.js', 'tests/scenarios/scenario-no-response.php'],
        'assumes' => [
            'The ticket page\'s boxes are found by their title icons (fa-align-left, fa-sliders-h, fa-user, fa-layer-group, fa-map-marker-alt, fa-tasks, fa-link, fa-history).',
            'Reply form ids: #replyComposer, public_reply_type_opt1/2, #replyAudience, #replySubmitLabel, #ticket_add_reply.',
            'Timer keys in localStorage: <id>-startTime / <id>-pausedTime / ticket-timer-running-<id> (agent/js/ticket_time_tracking.js).',
            'ticketResolve sends no mail itself; ticketMailResolved builds the resolved email.',
        ],
        'watch' => ['replyComposer', 'public_reply_type_opt1', 'replyAudience', 'replySubmitLabel', 'ticket_add_reply', 'return ticketID + "-" + suffix', 'getLocalStorageKey("startTime")', 'getLocalStorageKey("pausedTime")',
            'ticket-timer-running-', 'fa-sliders-h', 'fa-layer-group', 'fa-map-marker-alt', 'ticket-actions', 'bulkActionButton', 'itflow-ticket-trips'],
        'overlap' => ['ticket_layout', 'no_response', 'ticket_timer', 'time_tracking', 'list_view', 'saved_view'],
    ],
    'reply_recipients' => [
        'name' => 'Email reply "To" line (internal notes use ITFlow\'s @mentions)',
        'files' => [],
        'tests' => ['tests/smoke/40-reply-recipients.spec.js'],
        'assumes' => [
            'add_ticket_reply emails through ticketMailReply; ours replaces it when mit_send_to_present is posted and records ticketReplyEmailed.',
            'js/itflow_select.js is the picker (multi-select, data-tags); itflowDismissPopups closes pickers on an editor click.',
            'The parser files mail from an agent\'s own address in addReply.',
        ],
        'watch' => ['ticketMailReply', 'ticketReplyEmailed', 'ticketColleagueRecipients', 'itflowDismissPopups', 'data-tags'],
        'overlap' => ['reply_recipient', 'ticket_recipient', 'collaborator', 'ticket_cc', 'reply_to', 'internal_notify'],
    ],
    'reply_times' => [
        'name' => 'Times on ticket notes (start / end)',
        'files' => ['functions/mit_reply_times.php'],
        'tests' => ['tests/smoke/09-note-times.spec.js', 'tests/smoke/45-note-time-locks.spec.js', 'tests/smoke/74-ts-ticket-moves.spec.js', 'tests/smoke/95-time-zones.spec.js', 'tests/scenarios/scenario-ts-zone-entry.php'],
        'assumes' => [
            'ticket_replies.ticket_reply_time_worked holds the length; the timer fields are #hours / #minutes / #seconds.',
            'flashAlert keeps one message (mitReplyTimesFlash adds the time warning back).',
        ],
        'watch' => ['ticket_reply_time_worked', '#hours', '#minutes', '#seconds', 'flashAlert'],
        'overlap' => ['work_start', 'work_end', 'time_start', 'started_at'],
    ],
    'quotes' => [
        'name' => 'Quote pricing (cost, markup / margin) and line images',
        'files' => ['functions/mit_quotes.php', 'js/mit_quote_pricing.js', 'js/mit_billing_add.js'],
        'tests' => ['tests/smoke/60-quote-pricing.spec.js', 'tests/smoke/65-quote-images.spec.js', 'tests/scenarios/scenario-quote-*.php'],
        'assumes' => [
            'Quotes / invoices / recurring are one page: lines saved by agent/post/billing.php (billing_item_save ...), drawn by includes/billing_paper.php.',
            'products.product_cost / product_vendor_id are ITFlow\'s (0 = none); quote_items keep our item_cost / price method / image.',
            'PDFs by functions/billing_pdf.php.',
        ],
        'watch' => ['billing_item_save', 'billing_item_add', 'billing_paper', 'product_cost'],
        'overlap' => ['margin', 'markup', 'item_cost', 'product_cost', 'item_image', 'product_image', 'price_method'],
    ],
    'procurement' => [
        'name' => 'Procurement (to order, POs, receiving, ticket parts, parts on To Bill, vendor bills)',
        'files' => ['functions/mit_procurement*.php', 'agent/mit_unbilled_parts.php', 'agent/modals/mit_procurement/*.php', 'agent/post/mit_procurement*.php', 'cron/mit_procurement_tidy.php', 'functions/mit_to_bill.php', 'js/mit_to_bill.js'],
        'tests' => ['tests/smoke/62-procurement-roles.spec.js', 'tests/smoke/63-parts-and-invoice-orders.spec.js', 'tests/smoke/60-quote-pricing.spec.js', 'tests/scenarios/scenario-part-line-qty.php', 'tests/smoke/85-to-bill.spec.js', 'tests/smoke/37-po-project.spec.js', 'tests/scenarios/scenario-procurement-*.php', 'tests/scenarios/scenario-contract-terms.php'],
        'assumes' => [
            'Stock moves through ITFlow\'s productStockMove / product_stock (productStockShortfall, productStockReturnInvoice).',
            'Quotes become invoices by quoteConvert (quoteLineGroups); invoices by billingInvoiceCreate / billingRecalc / billingLineTax.',
            'Expenses by expenseSave; assets carry asset_invoice_id / _item_id / _product_id.',
            'ITFlow 3.5.0: rates and net terms come from the client\'s contract (contractTicketRate / contractClientRate / contractNetTerms) - clients.client_rate / client_net_terms are gone.',
            'To Bill: ITFlow\'s Unbilled Time page builds its clients with billingUnbilledByClient / expenseUnbilledMerge / tripUnbilledMerge and bills them with expenseBillWithTime (agent/post/billing.php); js/unbilled_time.js\'s update() runs on changes to [data-unbilled-expense-pick] / [data-unbilled-expense-price].',
        ],
        'watch' => ['productStockMove', 'quoteConvert', 'quoteLineGroups', 'billingInvoiceCreate', 'expenseSave', 'productStockShortfall',
            'expenseUnbilledMerge', 'tripUnbilledMerge', 'expenseBillWithTime', 'data-unbilled-expense-pick', 'itflowUnbilledTime'],
        'overlap' => ['purchase_order', 'purchase', 'procure', 'receiv', 'po_', 'stock', 'vendor', 'reorder', 'unbilled'],
    ],
    'quick_ticket' => [
        'name' => 'Quick ticket (top-bar window: client, contact, issue; the contact\'s open tickets; timer started)',
        'files' => [],
        'tests' => ['tests/smoke/89-quick-ticket.spec.js'],
        'assumes' => [
            'Make ticket posts ITFlow\'s own New Ticket form: agent/post/ticket.php add_ticket (client_id, contact_id, subject, details as HTML, priority, category_id, assigned_to, billable, mit_board) - it redirects to ticket.php?client_id=&ticket_id=.',
            'ITFlow\'s ticket timer lives in the browser: agent/js/ticket_time_tracking.js reads <id>-startTime / <id>-pausedTime / ticket-timer-running-<id> on DOMContentLoaded; our start is written by an inline script printed with mitTicketLayoutHtml, before that script runs.',
            'Admin > Settings > Tickets is ITFlow\'s settings frame (settingsSectionStart, settingsSelect, settingsSwitch); edit_ticket_settings saves through settingsSave with $also_changed.',
            'ticketPickableStatuses / ticketChangeStatus set a status other than New / Resolved / Closed; ticketRows lists tickets with their status and assignee.',
        ],
        'watch' => ['ticket_time_tracking.js', 'getLocalStorageKey("startTime")', 'ticket-timer-running-', 'ticketPickableStatuses', 'ticketChangeStatus', 'edit_ticket_settings', 'selectOptionContact'],
        'overlap' => ['quick_ticket', 'quickticket', 'quick_add', 'fast_ticket'],
    ],
    'invoice_bulk' => [
        'name' => 'More bulk actions on the invoices list (mark sent / paid, send by email, cancel, delete)',
        'files' => [],
        'tests' => ['tests/scenarios/scenario-invoice-bulk.php'],
        'assumes' => [
            'agent/invoices.php has ITFlow\'s Bulk Action menu (#bulkActionButton, items with data-bulk="true" and data-modal-url) and ticks named invoice_ids[]; js/bulk_actions.js adds the ticked ids to the modal URL.',
            'Each action copies ITFlow\'s own single-invoice handler (agent/post/invoice.php mark_invoice_sent / email_invoice quick send / cancel_invoice / delete_invoice, agent/post/payment.php add_payment) - re-check ours when those change (new rows to clear on delete, new history wording).',
            'Mark Sent is for Draft, payments for invoiceOpenStatuses() with a balance, Cancel not for Cancelled / Paid / Non-Billable - the same rules agent/invoice.php shows its buttons by.',
        ],
        'watch' => ['bulkActionButton', 'data-bulk="true"', 'invoice_ids[]', 'mark_invoice_sent', 'productStockReturnInvoice', 'reconcileInvoiceLock', 'updateInvoiceStatusFromPayments', 'billingPaymentEmail'],
        'overlap' => ['bulk_mark_paid', 'bulk_delete_invoice', 'bulk_cancel_invoice', 'bulk_mark_sent', 'bulk_email_invoice', 'invoice_bulk'],
    ],
    'timesheets' => [
        'name' => 'Timesheets, payroll, leave, California rules, holidays, reimbursements',
        'files' => ['functions/mit_timesheet*.php', 'functions/mit_ts_*.php', 'functions/mit_leave.php', 'functions/mit_invites.php', 'functions/mit_reimbursements.php', 'agent/mit_timesheet*.php', 'agent/js/mit_timesheet.js', 'agent/modals/mit_timesheet/*.php', 'agent/modals/mit_reimburse/*.php', 'agent/post/mit_timesheets.php', 'agent/post/mit_reimbursements.php', 'agent/mit_receipt.php', 'agent/reports/mit_payroll.php', 'agent/includes/mit_timesheet_nav.php', 'admin/mit_timesheets.php', 'admin/modals/mit_timesheets/*.php', 'admin/post/mit_timesheets.php', 'cron/mit_timesheets.php'],
        'tests' => ['tests/smoke/04-permissions.spec.js', 'tests/smoke/05-california.spec.js', 'tests/smoke/19-own-employment.spec.js', 'tests/smoke/29-payroll-payback.spec.js', 'tests/smoke/41-admin-employment.spec.js', 'tests/smoke/45-note-time-locks.spec.js', 'tests/smoke/31-rest-breaks.spec.js', 'tests/smoke/7[0-9]-*.spec.js', 'tests/scenarios/scenario-ts-*.php', 'tests/scenarios/fixture-hourly.php'],
        'assumes' => [
            'Ticket time = ticket_replies.ticket_reply_time_worked by ticket_reply_by; billable by tickets.ticket_billable.',
            'Mileage is ITFlow trips (trip_own_vehicle, tripClaim, config_mileage_rate); purchases are ITFlow expenses (expense_paid_by, expenseReimburse, reimbursementDelete).',
            'Closure days are business_holidays (getBusinessHolidays, restampOpenSlaTickets).',
            'change_client_ticket turns public replies internal (mitTsKeepPublicNotes runs first).',
        ],
        'watch' => ['ticket_reply_time_worked', 'trip_own_vehicle', 'tripClaim', 'expenseReimburse', 'reimbursementDelete', 'expense_paid_by',
            'config_mileage_rate', 'getBusinessHolidays'],
        'overlap' => ['timesheet', 'payroll', 'leave', 'pto', 'overtime', 'time_entr', 'clock', 'reimburse', 'mileage', 'trip', 'holiday', 'pay_period'],
    ],
    'qbo' => [
        'name' => 'QuickBooks Online (approvals, batches, locks, payments back)',
        'files' => ['tests/mocks/qbo/*', 'functions/mit_qbo*.php', 'admin/mit_qbo*.php', 'admin/post/mit_qbo.php', 'agent/mit_invoice_approvals.php', 'agent/mit_qbo_batch*.php', 'agent/post/mit_qbo.php', 'cron/mit_qbo_sync.php'],
        'tests' => ['tests/smoke/10-qbo.spec.js', 'tests/smoke/61-qbo-guards.spec.js', 'tests/smoke/66-qbo-more-doors.spec.js', 'tests/smoke/91-qbo-accounts.spec.js', 'tests/scenarios/scenario-qbo-*.php', 'tests/scenarios/scenario-invoice-bulk.php', 'tests/scenarios/scenario-billing-chain.php'],
        'assumes' => [
            'Every way an invoice or its payments change goes through a guarded handler (agent/post/invoice.php, billing.php, payment.php, ajax.php, API, nightly, portal, guest pay, bank import, reprice).',
            'Payments: payments table + updateInvoiceStatusFromPayments; Stripe booking in billingStripeBook.',
            'Recurring invoices by recurringInvoiceGenerate (auto-send condition).',
            'Income accounts: products / invoices carry an Income category (product_category_id, invoice_category_id); ticket time is billed by billingTimeInvoice, its lines named by its item_name; the Edit Line window is agent/modals/billing/billing_item.php, saved by billing_item_save.',
        ],
        'watch' => ['updateInvoiceStatusFromPayments', 'billingStripeBook', 'recurringInvoiceGenerate', 'productRepriceApply', 'income_import', 'billingTimeInvoice', 'product_category_id', 'invoice_category_id'],
        'overlap' => ['quickbooks', 'qbo', 'xero', 'accounting_sync', 'intuit'],
    ],
    'usage' => [
        'name' => 'Usage billing (counts on recurring lines, connectors, API)',
        'files' => ['tests/mocks/usage/*', 'functions/mit_usage*.php', 'agent/mit_usage_review.php', 'agent/post/mit_usage.php', 'admin/includes/mit_usage_card.php', 'admin/post/mit_usage_*.php', 'admin/mit_usage_connectors.php', 'api/v1/mit_usage/*.php', 'cron/mit_usage.php'],
        'tests' => ['tests/smoke/11-usage.spec.js', 'tests/smoke/12-connectors.spec.js', 'tests/scenarios/scenario-usage.php', 'tests/scenarios/scenario-usage-seats.php'],
        'assumes' => [
            'recurringInvoiceGenerate copies recurring lines in item_order; usage sets their quantity before auto-send.',
            'api/v1/enforce_api_rbac.php maps endpoints to modules.',
            'Seat lines (26.11.3.7): ITFlow\'s recurringSeatSources / recurringSeatFilter / recurringSeatCount / recurringSeatDescribe take our "usage" source (filter {"metric": name}); billingItemSave posts seat_metric; the Edit Line window shows [data-seat-for=<source>] sections and live-counts through ajax.php recurring_seat_count; a null count leaves the quantity.',
        ],
        'watch' => ['item_order', 'item_seat_source', 'enforce_api_rbac', 'recurringSeatSources', 'recurringSeatFilter', 'recurringSeatCount', 'recurringSeatDescribe', 'recurringInvoiceRefresh', 'data-seat-for', 'recurring_seat_count'],
        'overlap' => ['usage_line', 'usage_count', 'seat', 'metered', 'quantity_source'],
    ],
    'ninjaone' => [
        'name' => 'NinjaOne RMM sync and live status',
        'files' => ['tests/mocks/ninja/*', 'functions/mit_ninjaone.php', 'admin/mit_ninjaone.php', 'admin/post/mit_ninjaone.php', 'agent/js/mit_ninjaone.js', 'agent/mit_ninjaone_ajax.php', 'cron/mit_ninjaone_sync.php'],
        'tests' => ['tests/smoke/22-ninjaone-sync.spec.js'],
        'assumes' => ['Assets table and its columns (serial, make, model, os, ip ...); asset links look like modals/asset/asset.php?...id='],
        'watch' => ['modals/asset/asset.php'],
        'overlap' => ['ninja', 'rmm', 'device_sync'],
    ],
    'customer_thermometer' => [
        'name' => 'Customer Thermometer surveys',
        'files' => ['tests/mocks/ct/*', 'functions/mit_ct.php', 'admin/mit_customer_thermometer.php', 'admin/post/mit_customer_thermometer.php', 'agent/mit_ct_reviews.php', 'cron/mit_customer_thermometer.php'],
        'tests' => ['tests/smoke/18-customer-thermometer.spec.js', 'tests/scenarios/scenario-ct-responses.php'],
        'assumes' => ['Resolved / closed tickets by ticket_resolved_at / ticket_closed_at; ticketMergeInto writes "merged this ticket into" history.'],
        'watch' => ['merged this ticket into'],
        'overlap' => ['survey', 'feedback', 'csat', 'satisfaction', 'rating'],
    ],
    'align' => [
        'name' => 'MSP Align (read only)',
        'files' => ['tests/mocks/align/*', 'functions/mit_align.php', 'admin/mit_align.php', 'admin/post/mit_align.php', 'cron/mit_align_sync.php'],
        'tests' => ['tests/smoke/27-align.spec.js'],
        'assumes' => ['Client overview\'s Needs attention block and the dashboard\'s $attention items.'],
        'watch' => ['Needs attention'],
        'overlap' => ['align', 'vcio', 'lifecycle'],
    ],
    'ai_helper' => [
        'name' => 'AI helper (library, Ask panel, write-up, local embeddings) - behind the password wall',
        'files' => ['tests/mocks/ai/*', 'tests/mocks/ollama/*', 'functions/mit_ai_*.php', 'admin/mit_ai_helper.php', 'admin/post/mit_ai_helper.php', 'agent/mit_ai_ajax.php', 'agent/js/mit_ai_helper.js', 'agent/modals/mit_ai/*.php', 'cron/mit_ai_index.php'],
        'tests' => ['tests/smoke/3[2-5]-ai-*.spec.js', 'tests/smoke/69-ai-pictures.spec.js', 'tests/scenarios/scenario-ai-*.php'],
        'assumes' => [
            'ITFlow\'s AI providers (ai_providers, aiProviderRow, aiProviderHeaders, callAiApi, getAiModel, aiCan, aiReady, aiRedact, aiCleanHtml, aiDocumentSplit).',
            'callAiApi posts messages as given (OpenAI chat format) - a user message made of parts (text + image_url, pictures with an Ask AI question) passes through; our one line in its redaction loop redacts the text parts.',
            'Documents: add_document handler and modals/document/document_form.php; archived = *_archived_at.',
            'Knowledge Base (26.12.1, M070): kb_articles - published = kb_article_published_at set, archived = kb_article_archived_at; kbOn() / kbClosedText(2);'
                . ' the add_kb_article handler and modals/kb/kb_article_form.php with its Published switch (checkbox name="published"); kb_article.php?kb_article_id= is the article page.',
        ],
        'watch' => ['callAiApi', 'aiRedact', 'getAiModel', 'aiCleanHtml', 'aiDocumentSplit', 'document_form.php', 'kbClosedText', 'kb_article_form.php', 'add_kb_article',
            'kb_article_published_at'],
        'overlap' => ['embedding', 'knowledge', 'assistant', 'copilot', 'ai_search', 'ai_chat', 'ai_ask', 'ai_answer'],
    ],
    'feedback' => [
        'name' => 'Bugs & ideas (bug reports and feature requests in the top bar)',
        'files' => ['functions/mit_feedback.php', 'agent/mit_feedback_ajax.php', 'agent/js/mit_feedback.js', 'admin/includes/mit_feedback_card.php', 'admin/post/mit_feedback_settings.php'],
        'tests' => ['tests/smoke/84-feedback.spec.js'],
        'assumes' => [
            'The top bar is includes/top_nav.php, which requires our includes/mit_timers_nav.php (it echoes mitFeedbackNav).',
            'Admin > Debug is admin/debug.php (one require of our switch card before its script).',
            'ITFlow\'s notifications table (notification_type / notification / notification_action / notification_user_id / notification_entity_id) is the bell.',
            'Admins are users whose role has role_is_admin = 1 ($session_is_admin).',
        ],
        'watch' => ['notification_action', 'role_is_admin', 'session_is_admin'],
        'overlap' => ['feedback', 'feature_request', 'bug_report', 'suggestion'],
    ],
    'service_users' => [
        'name' => 'API / service accounts (logins API keys act as - out of every agent list, no browser sign-in)',
        'files' => ['functions/mit_service_users.php'],
        'tests' => ['tests/smoke/96-service-users.spec.js', 'tests/scenarios/scenario-service-users.php'],
        'assumes' => [
            'ITFlow\'s API keys act as an agent (api_keys.api_key_user_id) who must be an active agent with a role (apiKeyAgentProblem).',
            'Agent lists are queries with user_type = 1 on users - each carries one guarded mitServiceUserSql(...) after that condition.',
            'Agent sign-in is login.php (the user loop) and includes/load_user_session.php on every agent / admin page.',
        ],
        'watch' => ['api_key_user_id', 'apiKeyAgentProblem', 'quickPickAgents', 'ticketMentionAgents', 'signInAdmins'],
        'overlap' => ['service_account', 'api_user', 'user_is_api', 'bot_user'],
    ],
    'contract_unlimited' => [
        'name' => 'Unlimited support hours on contracts: a switch beside Hours each month, every billable ticket drawn in full by ITFlow\'s prepaid hours, read as "Unlimited"',
        'files' => ['functions/mit_contract_unlimited.php'],
        'tests' => ['tests/smoke/55-contract-unlimited.spec.js', 'tests/scenarios/scenario-contract-unlimited.php', 'tests/scenarios/scenario-contract-zero-time.php'],
        'assumes' => [
            'ITFlow\'s prepaid hours (functions/contract_hours.php, database 3.4.4): contract_monthly_hours makes a block each month (contractHoursEnsureMonthly / contractHoursSync) and contractHoursDraw takes billable done tickets\' time from blocks with hours left, the rest left to bill.',
            'Every page prints hours through contractHoursText / contractHoursWords; contractBlocks gives each block\'s used / left / expired; contractFromInput checks the hours (under 1,000) for contracts and templates.',
            'The contract and template windows have a monthly_hours and an hours_alert box (Cover tab); js/contract_form.js fills them from a template picked on New Contract.',
        ],
        'watch' => ['contract_monthly_hours', 'contract_template_monthly_hours', 'contractHoursDraw', 'contractHoursEnsureMonthly', 'Hours each month are a number of hours under 1,000', 'of support each month, used for that month only'],
        'overlap' => ['unlimited', 'contract_unlimited', 'hours_unlimited'],
    ],
    'discount_percent' => [
        'name' => 'Percentage discounts: ITFlow\'s Discount as a % of discountable lines, products "Never discounted", kept up on recurring invoices, posted as a product in QuickBooks',
        'files' => ['functions/mit_discount.php', 'admin/database_updates/mountaineerit/M064.php'],
        'tests' => ['tests/smoke/56-discount-percent.spec.js', 'tests/scenarios/scenario-discount-percent.php', 'tests/scenarios/scenario-discount-pdf.php'],
        'assumes' => [
            'ITFlow\'s billingRecalc (functions/billing.php) reads *_discount_amount and works every total out from it - invoices, quotes, recurring invoices; billingLinesOpen says when lines may still change.',
            'recurringInvoiceGenerate and quoteConvert copy the discount dollars and call billingRecalc on the new document; billingItems gives item_subtotal / item_product_id / item_name.',
            'agent/modals/billing/billing_form.php has the Discount box named invoice_discount / quote_discount / recurring_invoice_discount, posted to the six add / edit handlers.',
        ],
        'watch' => ['function billingRecalc(', 'billingLinesOpen', '_discount_amount', 'Taken off the total, after the lines.'],
        'overlap' => ['discount_percent', 'discount_type', 'no_discount', 'discountable'],
    ],
    'diagrams' => [
        'name' => 'Diagrams with draw.io: network and site maps edited inside ITFlow - in Files (editable PNGs, earlier versions kept) and in documents; new ones from the client\'s assets or drawn by AI',
        'files' => ['functions/mit_diagrams.php', 'functions/mit_diagram_assets.php', 'functions/mit_ai_diagram.php', 'agent/mit_diagrams_ajax.php', 'agent/js/mit_diagrams.js', 'agent/modals/mit_diagram/*.php', 'admin/database_updates/mountaineerit/M066.php', 'scripts/mit_drawio_update.sh', 'mit_drawio/*', 'mit_drawio/*/*', 'mit_drawio/*/*/*'],
        'tests' => ['tests/smoke/58-diagrams.spec.js', 'tests/scenarios/scenario-diagrams.php', 'tests/scenarios/scenario-diagram-build.php'],
        'assumes' => [
            'ITFlow\'s client files live in uploads/clients/<client>/<file_reference_name> (files table: file_name, file_ext, file_size, file_client_id, file_folder_id, file_archived_at); agent/file.php serves them; folderOwnedId checks a folder.',
            'ITFlow\'s document save (agent/post/document.php add / edit) turns data: images into files with saveBase64Images(html, <root>/uploads/documents/, "uploads/documents/", id) and keeps the content before in document_versions; documentContentRaw / documentHtmlPurify (classes and the uploads address kept).',
            'The document editor is TinyMCE ".tinymce" (js/app.js init, toolbar as groups) inside a form with an add_document / edit_document submit; the document page shows the content in .itflow-document-body.',
            'agent/files.php builds each item\'s ⋮ menu in filesItemMenu($item) (kind, id, name, archived, row) and has an Upload split button with "Document from template" in its menu.',
            'A map from assets reads ITFlow\'s assets (asset_type as in functions/asset_type.php ASSET_TYPES), asset_interfaces (interface_ip / _network_id / _primary), asset_interface_links (interface_a_id / _b_id), networks (network_vlan / network / network_gateway), locations and racks / rack_units (unit_start_number / _end_number / unit_face, rack_units_descending).',
            'Draw with AI uses ITFlow\'s callAiApi with getAiModel(\'Documentation\') and OpenAI-style picture parts (image_url), like Ask AI.',
        ],
        'watch' => ['function saveBase64Images(', 'function documentContentRaw(', 'function documentHtmlPurify(', 'function filesItemMenu(', 'itflow-document-body', 'Document from template', 'itflowDocumentEditor',
            'asset_interface_links', 'rack_units_descending', 'function assetTypeName('],
        'overlap' => ['drawio', 'diagram', 'network_map', 'networkMap', 'topology', 'mxgraph', 'diagrams.net'],
    ],
    'minimum_commit' => [
        'name' => 'Minimum commits: a line that tops an invoice / quote / recurring invoice up to a minimum, 0.00 once the other lines pass it, carried to invoices made from it',
        'files' => ['functions/mit_minimum.php', 'admin/database_updates/mountaineerit/M065.php'],
        'tests' => ['tests/smoke/57-minimum-commit.spec.js', 'tests/scenarios/scenario-minimum-commit.php'],
        'assumes' => [
            'ITFlow\'s billingRecalc (functions/billing.php) works every total out from the lines\' item_subtotal / item_tax / item_total; our discount hook at its start runs mitMinimumApply first.',
            'recurringInvoiceGenerate, quoteConvert, Copy Invoice / Quote and Make Recurring copy the lines (names with {period} tokens replaced, item_order kept on recurring runs); our mitDiscountCopy line sits after the copy at each.',
            'agent/modals/billing/billing_item.php posts qty / price / seat_source to billing_item_save in agent/post/billing.php, which calls billingItemSave; quoteFrequency groups a quote\'s lines.',
        ],
        'watch' => ['function billingRecalc(', 'function billingCopyLines(', 'billingLineTax', 'item_order', 'billing_item_save'],
        'overlap' => ['minimum_commit', 'item_minimum', 'commit_amount', 'minimum_charge'],
    ],
    'api' => [
        'name' => 'Our features through the REST API: service boards, timesheets / payroll, ticket parts, and our fields on ITFlow\'s ticket / invoice / quote / recurring / contract reads',
        'files' => ['functions/mit_api.php', 'api/v1/mit_boards/*.php', 'api/v1/mit_timesheets/*.php', 'api/v1/mit_payroll/*.php', 'api/v1/mit_charge_codes/*.php',
            'api/v1/mit_leave/*.php', 'api/v1/mit_reimbursements/*.php', 'api/v1/mit_ticket_parts/*.php', 'MIT_API.md'],
        'tests' => ['tests/scenarios/scenario-api-features.php'],
        'assumes' => [
            'api/v1/validate_api_key.php requires api/v1/enforce_api_rbac.php at global scope: $resource (the endpoint\'s folder), $resource_module / $operation_level (fail closed on an unmapped folder), apiUserCanAccessClient(), apiClientScopeSql(), $limit / $offset, $session_* of the key\'s user.',
            'Reads answer through api/v1/read_output.php, except invoices / quotes / recurring_invoices / contracts read.php, which echo their own JSON (our mitApiExtras line is in each).',
            'Delete operations need level 3 in the enforcer, so ours that the pages allow at Edit are named remove.php / move.php (level 2).',
        ],
        'watch' => ['enforce_api_rbac.php', 'function apiUserCanAccessClient(', 'function apiClientScopeSql(', '$resource_module', '$operation_level', 'billingApiTaxFields'],
        'overlap' => ['api/v1/boards', 'api/v1/timesheets', 'api/v1/payroll', 'api/v1/parts', 'service_board'],
    ],
    'client_profit' => [
        'name' => 'Client profitability: labor cost per agent (with history), parts cost, profit and margin, invoiced / paid basis in ITFlow\'s report',
        'files' => ['functions/mit_profit.php'],
        'tests' => ['tests/smoke/36-client-profit.spec.js', 'tests/scenarios/scenario-client-profit.php'],
        'assumes' => [
            'ITFlow\'s agent/reports/client_profitability.php builds $clients rows through the $client closure (client_id, client_name, client_abbreviation), works out net = income - costs, then $columns (with a \'net\' key), $totals and $target_control, and draws reportStats / reportTable.',
            'Hours there are ticket_replies.ticket_reply_time_worked dated by ticket_reply_created_at; reportRangeSql / reportSegmentControl / reportShare are ITFlow\'s report helpers.',
            'Invoices count as sold in Sent / Viewed / Partial / Paid; products.product_cost is ITFlow\'s product cost.',
        ],
        'watch' => ['client_profitability', 'reportRangeSql', 'reportSegmentControl', 'dashboardRevenueSql', 'product_cost'],
        'overlap' => ['labor_cost', 'cost_rate', 'hourly_cost', 'profit_margin', 'user_cost'],
    ],
];
