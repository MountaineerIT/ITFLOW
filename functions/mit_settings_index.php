<?php

/*
 * Mountaineer IT - our settings on ITFlow's Admin > Settings (26.10.189). ITFlow lists its settings pages in settingsPages() and every
 * setting in settingsFields() (functions/settings.php) - the Settings menu, the overview's tiles and Find a setting (and the top bar's
 * search) all come from those. Ours join them:
 *  - mitSettingsPages(): Timesheets and Boards (our own pages - Purchasing and Labor costs are ITFlow's since 26.12) as tiles in "Work" and entries in the Settings menu - one
 *    `+` at the end of settingsPages(); a page whose module of ours is off is left out.
 *  - mitSettingsSummaries(): their "how it is set now" line on the overview - one line after $summaries in admin/settings.php.
 *  - mitSettingsFields(): the settings on our cards inside ITFlow's pages (Tickets, Quotes, Invoices, Projects, Company Details,
 *    Notifications, Modules) for Find a setting - one line before settingsFields()'s return. A result opens the page at the field
 *    (js/settings.js finds it by its name).
 */

/** Our settings pages, in settingsPages()'s shape (key => group, title, icon, url, module, about). */
function mitSettingsPages() {
    $pages = [];
    if (function_exists('mitModuleOn') && mitModuleOn('timesheets')) {
        $pages['mit_timesheets'] = ['title' => 'Timesheets', 'icon' => 'fa-business-time', 'url' => 'mit_timesheets.php',
            'about' => 'Pay periods, approval, overtime, charge codes, leave, holidays, California rules, mileage and purchases paid back through payroll.'];
    }
    if (function_exists('mitBoardsReady')) {
        $pages['mit_boards'] = ['title' => 'Boards', 'icon' => 'fa-columns', 'url' => 'mit_boards.php', 'module' => 'ticketing',
            'about' => 'Service boards (Service Desk, Tier 1, Tier 2 ...), who is on them, routing rules and round-robin auto-assign.'];
    }
    return $pages;
}

/** The overview's "how it is set now" line for each of our pages (HTML, escaped here). */
function mitSettingsSummaries() {
    $on_off = function ($on) {
        return $on ? 'on' : 'off';
    };
    $summaries = [];
    foreach (array_keys(mitSettingsPages()) as $key) {
        try {
            if ($key === 'mit_timesheets') {
                $period = (string) mitSetting('timesheet_period', 'semi_monthly');
                $summaries[$key] = escapeHtml(strtok(MIT_TS_PERIODS[$period] ?? $period, ' (')) . ' periods · approval ' . $on_off(mitTsSettings()['approval']);
            } elseif ($key === 'mit_boards') {
                $boards = mitBoards();
                $summaries[$key] = count($boards) . ' board' . (count($boards) === 1 ? '' : 's');
            }
        } catch (Throwable $e) {
            $summaries[$key] = 'Database update needed';
        }
    }
    return $summaries;
}

/** The settings on our cards inside ITFlow's pages, in settingsFields()'s shape - for Find a setting. */
function mitSettingsFields() {
    $fields = [
        'mit_app_logo' => ['page' => 'company', 'section' => 'Logo on ITFlow\'s screens', 'label' => 'Logo for the dark side menu and sign-in page', 'words' => 'logo dark menu sidebar sign in login white'],
        'mit_brand_logo_only' => ['page' => 'company', 'section' => 'In the side menu', 'label' => 'The logo shows the company name', 'words' => 'logo name side menu sidebar brand'],
        'mit_brand_logo_plain' => ['page' => 'company', 'section' => 'In the side menu', 'label' => 'No light tile behind the logo', 'words' => 'logo tile background side menu'],
        'mit_service_ticket_color' => ['page' => 'ticket', 'section' => 'Calendar', 'label' => 'Colour of booked service tickets', 'words' => 'calendar colour color booking scheduled'],
        'mit_quick_ticket_board' => ['page' => 'ticket', 'section' => 'New tickets', 'label' => 'Board quick tickets land on', 'words' => 'quick ticket board'],
        'mit_usage_snapshot_day' => ['page' => 'invoice', 'section' => 'Usage billing', 'label' => 'Usage counts - day of the month', 'words' => 'usage count seats devices users snapshot recurring'],
        'mit_schedule' => ['page' => 'ticket', 'section' => 'Ticket booked, moved or cancelled', 'label' => 'Who is emailed when a ticket is booked', 'words' => 'schedule booking calendar invite onsite remote email contact tech'],
        'mit_module_timesheets' => ['page' => 'module', 'section' => 'Modules', 'label' => 'Timesheets', 'words' => 'timesheets payroll hours module'],
    ];
    if (function_exists('mitNotificationSwitches')) {
        // One per notice (its bell and email switches share a field, named after its first key - as mitNotificationSections draws it)
        $seen = [];
        $pages = ['tickets' => 'ticket', 'purchase_order' => 'purchase_order', 'timesheets' => 'mit_timesheets'];
        foreach (mitNotificationSwitches() as $key => [$section, $label, $help, $column, $group]) {
            if (!isset($seen[$label]) && isset($pages[$group])) {
                $seen[$label] = true;
                $fields["mit_notify_$key"] = ['page' => $pages[$group], 'section' => $section, 'label' => $label, 'words' => strtolower("$section notification notice email bell")];
            }
        }
    }
    return $fields;
}

/*
 * Our integrations on ITFlow's Admin > Integrations (26.12.7.1 - ITFlow made Integrations one admin entry with an overview and a tab
 * for each, in adminNavGroups(); our old side-menu block admin/includes/mit_integrations_nav.php went): one line in adminNavGroups adds
 * mitIntegrationPages() to the group's tabs, one at the end of integrationsOverview() adds mitIntegrationCards(), and each of our pages
 * prints adminNavGroupTabsHtml('integrations') above its card.
 */

/** Our pages as adminNavGroups() tabs: file, icon, label. */
function mitIntegrationPages() {
    $pages = [];
    if (function_exists('mitAiHelperReady')) {
        $pages[] = ['file' => 'mit_ai_helper.php', 'icon' => 'fa-brain', 'label' => 'AI Helper'];
    }
    $pages[] = ['file' => 'mit_ninjaone.php', 'icon' => 'fa-satellite-dish', 'label' => 'NinjaOne'];
    $pages[] = ['file' => 'mit_qbo.php', 'icon' => 'fa-file-invoice-dollar', 'label' => 'QuickBooks Online'];
    $pages[] = ['file' => 'mit_usage_connectors.php', 'icon' => 'fa-tachometer-alt', 'label' => 'Usage Connectors'];
    $pages[] = ['file' => 'mit_customer_thermometer.php', 'icon' => 'fa-thermometer-half', 'label' => 'Customer Thermometer'];
    $pages[] = ['file' => 'mit_align.php', 'icon' => 'fa-compass', 'label' => 'MSP Align'];
    return $pages;
}

/** Our pages as integrationsOverview() cards - the page plus about, state (on | off | none) and now (what is set up). */
function mitIntegrationCards() {
    $about = [
        'mit_ai_helper.php' => 'Ask AI about past tickets, documents and the Knowledge Base, and write them up - behind a password wall.',
        'mit_ninjaone.php' => 'Devices come in as assets, matched to clients by organization, with live status on each asset.',
        'mit_qbo.php' => 'Approved invoices go to QuickBooks Online in batches, and payments there come back.',
        'mit_usage_connectors.php' => 'Counts for recurring lines from NinjaOne, Bitwarden and Ingram Micro.',
        'mit_customer_thermometer.php' => 'A survey for each resolved ticket, and the ratings on the dashboard and each client.',
        'mit_align.php' => 'Each client\'s health, devices to act on and next meeting from MSP Align.',
    ];
    $cards = [];
    foreach (mitIntegrationPages() as $page) {
        $file = $page['file'];
        [$state, $now] = ['none', ''];
        try {
            switch ($file) {
                case 'mit_ai_helper.php':
                    $state = mitAiHelperSettings()['enabled'] ? 'on' : 'none';
                    $now = $state === 'on' ? (mitAiHelperSettings()['embed_model'] !== '' ? 'Keyword and meaning search' : 'Keyword search') : '';
                    break;
                case 'mit_ninjaone.php':
                    $state = mitNinjaReady() && mitNinjaConfigured() ? 'on' : 'none';
                    $now = $state === 'on' ? 'Syncing devices' : '';
                    break;
                case 'mit_qbo.php':
                    $state = mitQboReady() && mitQboConnected() ? 'on' : 'none';
                    $now = $state === 'on' ? ((string) mitSetting('qbo_company_name', '') ?: 'Connected') : '';
                    break;
                case 'mit_usage_connectors.php':
                    $sources = array_filter([mitSetting('usage_ninjaone_on', '0') === '1' ? 'NinjaOne' : '',
                        mitUsageLinksReady() && mitUsageIngramConfigured() ? 'Ingram Micro' : '']);
                    [$state, $now] = $sources ? ['on', implode(' and ', $sources)] : ['none', ''];
                    break;
                case 'mit_customer_thermometer.php':
                    $ct = mitCtReady() ? mitCtSettings() : null;
                    [$state, $now] = !$ct || !$ct['has_key'] ? ['none', ''] : ($ct['enabled'] && mitCtMissing() === '' ? ['on', 'Sending surveys'] : ['off', 'Turned off']);
                    break;
                case 'mit_align.php':
                    $align = mitAlignReady() ? mitAlignSettings() : null;
                    [$state, $now] = mitAlignOn() ? ['on', 'Reading MSP Align'] : ($align && $align['url'] !== '' && $align['has_key'] ? ['off', 'Turned off'] : ['none', '']);
                    break;
            }
        } catch (Throwable $e) {
            [$state, $now] = ['none', 'Database update needed'];
        }
        $cards[] = $page + ['about' => $about[$file] ?? '', 'state' => $state, 'now' => $now];
    }
    return $cards;
}
