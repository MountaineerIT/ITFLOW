# Mountaineer IT build of ITFlow - release notes

Version = ITFlow's release + our iteration (26.10.1, 26.10.2 ...). It goes up with every push to `develop` and starts
again at .1 when an ITFlow release is merged. Newest first. Shown under Admin > Update. (ITFlow's own release notes are
CHANGELOG.md.) Versions up to 26.10.62 were numbered afterwards, one per push to develop since 15 October 2026.

## 26.12.14.1 - 2026-12-22
- ITFlow 26.12.14 merged (database 4.8.7 -> 4.9.1). ITFlow's own changes include:
  - Your own company's client record (Admin > Settings > Company details) is internal: its tickets and recurring tickets are never billable (those not invoiced yet stop being billable with this update), it has no billing, and it isn't offered for invoices, quotes or contracts.
  - Its vendors move to your own vendor list. A vendor in both places shows twice afterwards - tidy those by hand.
  - Offices are locations on that record now - the Offices tab in Company details is gone, and an office's email address is in the location's notes.
  - An agent can be linked to their contact there; signatures can use {title}, {department}, {phone} and {mobile}.
  - Email addresses with an apostrophe can sign in; names with HTML in them can't run script in confirmations; dark mode table rows, App Logs and Stripe names fixed.
- Fixed: a ticket moved to another client from Dispatch's Schedule window kept the old client's CCs, left the links emailed to the old client working and showed the old client's own replies to the new one. It now does everything ITFlow's Move to Another Client does.
- Moving a ticket to your own company's record from Dispatch makes it not billable too, and our ticket tiles on that record count the internal tickets its list shows.
- Fixed: the ticket's ⋮ menu (or any menu) opened within about half a second of the page loading shut again at once, because the reply box took the cursor as it opened. The box now takes it only when nothing else has been clicked or typed.
- An old backup (before 26.12) restored into this version keeps its offices, the people in them and purchase orders' ship-to.

## 26.12.13.1 - 2026-12-18
- ITFlow 26.12.13 merged (database 4.8.6 -> 4.8.7). ITFlow's own changes include:
  - Ticket page: the time worked, when it was worked and Send share one bar under the reply box (Firefox no longer pushes Send onto a line of its own).
  - After-hours billing: time worked outside business hours bills at the after-hours rate going by each note's start and end, on a line of its own; unlimited hours with an after-hours rate cover the business-hours time and leave the rest to bill. ITFlow's advice: bill after-hours time already agreed with clients before updating.
  - Asset labels: Print Label on an asset and Print Labels from the assets list's Bulk Action - a PDF for Letter, A4 or a label printer with a QR code or barcode (database 4.8.7: what goes on every label, in Company details > Branding).
  - A picture copied from a web page into a reply or note (a GIF, say) is kept with the ticket and goes inside the email.
  - Network ports: a connected port fills in the other end's network and VLANs; ports are Access or Trunk with a native VLAN; mismatched cables show amber.
  - A client's email forwarded to the support mailbox takes the subject it was forwarded with; forwards from Apple Mail are read as the client's.
  - Twilio as a texting provider beside Skyetel.
- Our times on ticket notes stay on the agent's own clock in ITFlow's new reply bar.

## 26.12.12.4 - 2026-12-18
- Ticket attachments and a client's Files take more kinds of file: audio (.m4a, .aac, .flac, .wma ...), video (.avi, .mkv, .webm, .wmv ...), pictures (.bmp, .svg, .ico, .psd ...), more Office / Visio / Publisher files, device settings and certificates (.ini, .conf, .yaml, .reg, .cer, .crt, .pem ...) and archives (.7z, .rar ...). Each list also takes what only the other did (.heic and .eml in Files, .vsdx and .drawio on tickets). Web pages, scripts and programs are still turned away.
- Fixed: in dark mode an email's own black text was black on the dark window in a ticket's quick look (opened from Dispatch, the calendar and the ticket lists) - it is now made readable there as on the ticket page.

## 26.12.12.3 - 2026-12-18
- Fixed: moving our ticket parts to ITFlow's parts (database update M077) stopped at an old part with no name, so every part after it stayed behind and looked gone. A part with no name now comes over named after its product (or "Purchase"), and one that still won't copy no longer stops the rest. Nothing was lost - the old parts were kept and are copied when the database update runs again.
- New read-only check for the parts move: php scripts/mit_parts_check.php shows where each old part went, or one ticket's (php scripts/mit_parts_check.php TCK-1234).

## 26.12.12.2 - 2026-12-18
- Admin > Integrations > Calendar Sync sets up Microsoft 365 calendars for you again: a card at the top makes ITFlow's calendar-only app in your Microsoft 365 (or updates the one from before) with one Global Administrator sign-in, and fills Calendar Sync in - it signs in with ITFlow's certificate, so there is no client secret to make or renew. Before, this was only on Settings > Mail's Microsoft 365 card.

## 26.12.12.1 - 2026-12-17
- ITFlow 26.12.11 and 26.12.12 merged (database 4.7.2 -> 4.8.6). ITFlow's own changes include:
  - A rebuilt ticket page: the conversation as a thread with tabs (All / Public / Internal / Parts / Trips / History), changes saved in place without the page loading again, and SLA and Category picked right in the Details box.
  - Parts on tickets: what was used on a ticket, billed with it (Unbilled Time lists them) - a product that tracks stock comes off the shelf when it is billed.
  - CCs at the ticket's vendor and "waiting on the vendor", the people on a ticket, quotes signed online.
  - Logos: a square logo and a version of each logo for a dark background; Company Details in tabs.
- Our ticket parts moved onto ITFlow's (the user's choice). Every part already on a ticket comes over with its price, quantity, asset and invoice. What ours adds stays, in ITFlow's Parts window: "Comes from" - from stock, to order (it goes on Purchasing's To Order list and shows where its order is) or on hand - and our cost for Client Profitability. A part to order or on hand is billed without taking stock off the shelf. Stock that our parts took when they were added but not yet billed is put back, because ITFlow takes it when the part is billed.
- Only stock that a part really took off the shelf is put back when parts move over (a part added before its product counted stock took none), and a part already billed is never taken off the shelf a second time if its invoice line is deleted and it is billed again.
- After a note or any change on the ticket page, the Read tick, the reply box's Public note and the NinjaOne buttons stay (ITFlow's page now redraws in place).
- A purchase added to a ticket's parts by a tech who can't set prices is billed at what it cost (it came out with no price).
- The daily purchasing tidy-up clears order links to deleted tickets.
- A part already on a purchase order keeps its quantity and product - change them on the purchase order.
- Changing someone to Salaried takes them off the California rules, as before 26.12.9 (switch them on again in Timesheets > People if needed).
- Our separate To Bill parts list and the ticket's Parts box are gone - ITFlow's Unbilled Time and Parts tab do the same now. The old Unbilled Parts address still opens Unbilled Time.
- Customize layout is retired - ITFlow's rebuilt ticket page has its own layout (the user's choice). Kept: the Read tick, now in the request's header, and the reply box opening on Public note (Internal note on an Internal ticket).
- SLA and Category use ITFlow's own in-place pickers now; our Board picker and Escalate stay.
- Logos are ITFlow's (the user's choice): our second "Logo on ITFlow's screens" became ITFlow's dark logo where none was set; our logo options are gone from Company Details.
- New Diagram is a button beside Upload on the Files page (ITFlow took away the menu it was in).
- An invoice in a QuickBooks batch can't have ticket parts billed onto it from any of ITFlow's places (the ticket's Invoice window, Add Unbilled Work, Unbilled Time).

- The ticket page's Linked box shows only the tabs with something in them (Assets, Documents, Tickets ...) instead of all eight; everything is still linked from its + menu, and the kind you pick opens.
- The ticket's ⋮ menu is grouped under headings (Ticket, Add, AI, Move & copy, Billing) with Print / Copy number / Copy link / Shortcuts as a row of icons, and a "Find an action" box at the top - type part of a name and press Enter.
- Fixed: the client bar at the top of a client's pages (tickets, assets ...) showed the client's tags twice - a line left over from the 26.12.10 update.
- Fixed: a client's emailed reply showed only its "Email from" line, with what they wrote hidden behind the ••• button - now only the earlier email they quoted is put away there.
- Pictures in a client's email (a logo, a screenshot linked from another site) show straight away on the ticket - no more "Show Pictures" bar.
- QuickBooks batches: sending a big batch no longer times out - the page sends the invoices a few at a time with a progress bar, and your other ITFlow tabs keep working while it runs.
## 26.12.10.4 - 2026-12-15
- Employment is back on the user's account: Admin > Users > New / Edit has Hourly / Salaried / Contractor and "Keeps a timesheet" again (since 26.12.9 they were only in Admin > Timesheets > People). An admin sets their own in Account > Preferences. Both edit the same details as Timesheets > People.
- California rules put back as before 26.12.9: hourly techs had come over with them off (or, switched on again in Timesheets > People, from that day only - so earlier days had no Work times). They start again from the day they first went in; people set off, salaried people not set on and contractors are left alone. Timesheets > People now starts the "from" date at the pay period's first day instead of today, and a new hourly user (or one changed to Hourly) goes on the rules as before.
- Admin > Users > Edit also has the person's time zone, and a person's own timesheet says when their computer's clock is on another time zone, with a button to use it.
- Diagrams reopen for editing: clicking a diagram file's name opens it in the editor (it opened the file's Details window, which had no way to edit it), the Details window has an Edit diagram button, and a diagram renamed without ".drawio" in its name still opens as one.
- Timesheets switched back on where the update left them off while people were keeping timesheets (Admin > Settings > Modules) - techs had lost My Timesheet from their menu. The user window warns when Timesheets are off, and the daily consistency check reports it.

## 26.12.10.3 - 2026-12-12
- NinjaOne moved into Admin > Integrations > RMM Providers: it has a row there beside ITFlow's own RMM providers (organizations mapped, assets, last sync, Open), and its page now sits under the RMM Providers tab instead of a tab of its own. Nothing about how it syncs changed.

## 26.12.10.2 - 2026-12-12
- 3CX joins ITFlow's phone systems (Admin > Integrations > Phone Systems > New Phone System > 3CX). Download its CRM template from the Setup window and add it in 3CX (Integrations > CRM). Then:
  - 3CX's app and phones show who is calling - the contact and their client.
  - Every call is kept in ITFlow when it ends - on the Calls page and the contact, with Add to Ticket and the missed calls count.
  - The 3CX app can open ITFlow as a call comes in: who it is, their open tickets and New Ticket.
  - The agent who took a call gets ITFlow's pop-up when it ends, with Add to Ticket (each agent picks their extension under Preferences > My desk phone).
  - Yealink desk phones can report to ITFlow too (starts off - 3CX's phone template has to be changed).
  - With 3CX Enterprise, a call can pop up in ITFlow while it is still ringing: add the API key made in 3CX (Integrations > API, Call Control Access, your agents' extensions) to the system's Edit window - ITFlow watches the extensions every 2 seconds. Test it from the Setup window.
  - Each of these has its own switch in the system's Edit window.

## 26.12.10.1 - 2026-12-11
- ITFlow 26.12.10 merged (database 4.6.7 -> 4.7.2). ITFlow's own changes include:
  - Finance > Income is now Finance > Payments (a client's Income tab is Payments too).
  - A client in another time zone shows their local time on their pages.
  - A login can be kept in the client's own password manager - ITFlow keeps only the link to it.
  - Turning on autopay can pay what is already past due at the same time.
  - Managed Instances move to the Support menu, with their errors, backups and white-labelling.
  - Every list has the same search and filter layout; Archive and Restore on files work again.
  - Unlimited support hours cover after-hours work too unless the contract has an after-hours rate of its own.
- ITFlow now emails every invoice a recurring invoice makes. Ours keeps the choice: a recurring invoice's Edit window has **Each invoice -
  Emailed to the client as it is made / Kept as a draft to check**, and the page's Sending line says which. Recurring invoices set to leave a
  draft (or "Don't email the invoices") before the update stay as drafts (database update M074). While QuickBooks is connected every
  invoice is still kept for approval and sent from QuickBooks.
- While QuickBooks is connected, ITFlow's new "pay what is past due" card charge is not offered - clients pay through QuickBooks, as with autopay.
- Timesheets is back under its own TIME heading in the side menu, above Tools.
- Also kept on top of ITFlow's versions (they had dropped out in the merge):
  - Fixing a ticket note's times from the timesheet: in a day's panel, click a ticket entry's times to change its start and end, or
    "After the one before" to start it where the previous entry ended (same length). The ticket's note changes with it.
  - Timesheet notices can be switched on or off for the bell and for email, in Admin > Settings > Timesheets.
  - A closure day can be renamed or moved on Admin > SLAs (the pencil beside it); hours filled in for it on open timesheets follow.
  - A percentage discount can still post to its own QuickBooks account: pick its discount product under the Discount box (shown while
    QuickBooks is connected); otherwise "Discounts go to" is used.
- Speed: with a production-sized copy (60,000 tickets, 360,000 notes, 600,000 log lines), timesheet pages took 7 to 14 seconds -
  our time zone history worked every zone out again for every ticket note. Now about a quarter of a second (the Team page 7.4 s -> 0.2 s,
  a person's timesheet 14 s -> 0.3 s, the Payroll report 3.8 s -> 0.3 s). Every other page was checked at that size, on a computer and
  at phone width: no page scrolls sideways on a phone.

## 26.12.9.1 - 2026-12-11
- ITFlow 26.12.9 merged (database 4.5.6 -> 4.6.7). Several features of ours are now ITFlow's own, with your data copied across by ITFlow's
  database update - ours are retired and ITFlow's are used from here:
  - Timesheets and payroll (charge codes, leave banks, holidays, California rules with signing, the Team page, the Payroll report) - under
    Timesheets in the menu, set up in Admin > Settings > Timesheets; switched on in Settings > Modules.
  - Percentage discounts, minimum commit lines and unlimited support hours on contracts.
  - Calendar Sync: each person connects their own Outlook calendar under Account > Calendar (it also takes CalDAV calendars - Nextcloud,
    Fastmail, iCloud). Everyone who had Outlook connected clicks **Reconnect** there once.
  - The Dispatch Week magnifier, invoice bulk actions and readable dark-mode emails.
- ITFlow's own new work: credentials, assets and contacts linked to any number of each other; contacts at several locations; vendors with
  several contacts; certificates covering several domains; re-keying the password vault (Admin > Backup); library security updates.
- Kept on top of ITFlow's timesheets: mileage and purchases paid with payroll when a timesheet is approved (now in Admin > Settings >
  Timesheets, "Mileage and purchases"), adding a purchase from a ticket, the warning when no mileage rate is set, and ticket time dated
  with the time zone a person was in when they did the work.
- Calendar Sync signs in with our Microsoft 365 certificate - no client secret to make or renew. In Admin > Settings > Mail, the Microsoft
  365 card offers **Update permissions** for the calendar app once; after that Calendar Sync uses it (database update M073 tidies up).

## 26.12.8.3 - 2026-12-09
- Dispatch's Week view has a magnifier: while you drag a ticket or a booking, the day under the pointer is outlined; rest on it for a moment
  and a larger copy of that day opens beside it, with a line and the time following the pointer, to drop on the exact time. Dropped on the
  day itself it works as before: a new ticket at the start of the working day, a moved booking keeping its time.

## 26.12.8.2 - 2026-12-09
- Outlook calendar sync now also sends ITFlow calendar entries: the ones assigned to you, and the ones you made with nobody assigned.
  A repeating entry comes as one Outlook event per date, eight weeks ahead. Moves and changes follow, edits made in Outlook are put
  back, and an entry handed to someone else, archived or deleted leaves your Outlook. ITFlow's emailed invitation for an entry you
  already have a copy of is taken out, so it doesn't show twice. Account > Outlook calendar counts them (database update M072).

## 26.12.8.1 - 2026-12-07
- ITFlow 26.12.8 merged (database 4.5.2 -> 4.5.6). ITFlow's own changes include:
  - Shorter menus: Recurring Tickets is a tab of Tickets; Recurring Invoices and To Bill are tabs of Invoices; Dispatch is a tab of Calendar; Racks,
    Certificates, Transactions, Texts, Recurring Expenses and Trips are tabs of the page beside them. Reports go from 35 to 24.
  - One Bulk Action > Edit window on each list in place of the one-field bulk windows.
  - Edit Ticket now sets the contact, vendor, project, assets and SLA plan; a hand-picked SLA plan is kept on later edits.
  - Internal tickets: a ticket can be the company's own work with no client - never billable, shown as Internal.
  - Project phases (stages with dates, an hours budget and billing per phase); a ticket can go on any client's project again.
  - Ticket attachments: pictures as thumbnails with a previewer, and Save to Files.
  - The client portal and public help center have a light / dark switch.
  - Setting a password no longer wipes an agent's copy of the vault key when their vault isn't open.
- Our changes with it:
  - "This week" on Dispatch is gone (ITFlow dropped it).
  - Our in-place SLA picker stays in the ticket's Details box.
  - To Bill keeps its name and counts parts on tickets; the Dispatch tab counts unassigned tickets on your boards.
  - The dark-mode fix for client emails now works in the portal's dark mode too.
  - Fixes found while testing the merge: To Bill no longer counts parts on tickets with no client; Invoice Approvals and QuickBooks Batches
    show in the menu without Purchasing access; Bill Phase and Income's bulk Edit respect QuickBooks; purchase order lines can go on internal
    projects; a booked ticket merged into another has its booking cancelled; Internal tickets open the reply box on Internal note.
  - Time on Internal tickets counts on timesheets as non-billable work, Internal notes included.
  - A ticket in a project never takes an SLA, even one picked in Edit Ticket.
  - The "To bill" tiles on the dashboard and client overview count parts on tickets too.
- Dispatch is back in the side menu under Support (after Tickets) with its count, instead of a tab of Calendar.

## 26.12.7.2 - 2026-12-07
- Fix: in dark mode, text in client emails that carried its own black colour (Outlook does) was black on the dark ticket card. It now
  takes the page's text colour (links the link colour) wherever it would be hard to read; a white signature block the email drew itself
  stays as it was, and light mode shows the email's own colours.

## 26.12.7.1 - 2026-12-07
- ITFlow 26.12.6 and 26.12.7 merged (database 4.4.3 -> 4.5.2). ITFlow's own changes include:
  - A shorter admin: Settings has 6 entries in place of 16 (Theme and Localization in Company Details; Ticket Statuses, SLAs and Email
    Rules as tabs of Tickets; Taxes, Payment Methods, Quotes and Purchase Orders as tabs of Billing), and Users, Lists, Integrations and
    Update each hold their pages as tabs. The Notifications page is gone.
  - About 40 settings most installs never changed are gone, and several become each agent's own in Account > Preferences: start page,
    ticket timer, "Email me tickets assigned to me", "Email me client replies on tickets I help on", the board's sort order, and the
    weekly summary (admins).
  - API keys go only in the X-API-Key header: a key in the address (?api_key=) is refused, and Admin > Users > API Keys flags keys sent
    that way. **MSP Align must send its ITFlow key in the X-API-Key header before this update reaches production.**
  - The login key is gone - agents sign in at /login.php.
  - Linked assets, warranty lookup by serial number (Dell, HP, Lenovo), one Assets field on tickets, Markdown uploads become documents,
    Knowledge Base link copying, a Vendors permission in Roles, UniFi models, cards saved once per client.
  - Everything a page posts goes past web application firewalls (CrowdSec, ModSecurity, Cloudflare) without being blocked.
- Our integrations (AI helper, NinjaOne, QuickBooks Online, Usage connectors, Customer Thermometer, MSP Align) are tabs and overview
  cards of ITFlow's new Admin > Integrations, in place of their own menu entries.
- Our notice switches moved off the Notifications page: who is emailed about a booking and the service board notices are on Settings >
  Tickets, the purchase order approvers' notices on Billing > Purchase Orders, and timesheet notices on Admin > Timesheets.
- The board quick tickets land on is in Settings > Tickets > New tickets (ITFlow's Quick tickets section went).
- Microsoft 365 mail: Connect now asks which account to sign in as (ITFlow's own, ours retired), and the SMTP / IMAP sign-in it added also
  signs in with ITFlow's Microsoft 365 certificate.

## 26.12.5.2 - 2026-12-06
- "Sign in with Microsoft" set up for you: Admin > Identity Providers has a "Set up automatically" button. An admin signs in once with a
  code (as for the mail app) and ITFlow makes a sign-in-only app in your Microsoft 365 (it can only read who signed in), approves it for
  the organization and adds the Microsoft 365 identity provider - on, for agents, your email domains, not required until you choose.
  It signs in with ITFlow's Microsoft 365 certificate, so there is no client secret to run out; the certificate is renewed automatically
  for it too. A Microsoft 365 provider added by hand is switched to the new app and keeps its settings. Remove turns it off again.

## 26.12.5.1 - 2026-12-04
- ITFlow 26.12.5 merged (database 4.4.1 -> 4.4.3). ITFlow's own changes include:
  - Knowledge Base articles in Markdown (with import, export and PDF), and a Knowledge Base API.
  - Passkeys can open the credential vault; the Unlock window works with password managers.
  - Cron leaves out jobs with nothing to do on an install (shown as "Not in use") and lists old crontab lines that run job scripts on their own.
  - API / service accounts no longer take an agent seat.
- Everything from 26.12.4.1 below (ITFlow 26.12.3 and 26.12.4, the functional-test fixes, the calendar move question and contract hours on renewal) - not yet on production, so it goes out with this version.

## 26.12.4.1 - 2026-12-02
- ITFlow 26.12.3 and 26.12.4 merged (database 4.2.1 -> 4.4.1). ITFlow's own changes include:
  - Email: replies stay in one email conversation per ticket; one email goes to the contact with the CCs copied in; agents' names show in the From name; emailed replies can be undone for a few seconds; forwarded client emails become the client's tickets; routing rules, ignored senders and an Unprocessed Email list; bounces mark the contact; ITFlow's own mail no longer loops back.
  - "Watchers" are now called "CCs" everywhere.
  - Sign-in: passkeys, and Identity Providers (Microsoft 365, Google Workspace, Nextcloud) for agents and portal contacts.
  - Mail passwords and the mail sign-in secret are stored encrypted.
  - Documents in Markdown, a modernised document page and document PDFs; ticket pictures kept as files.
  - Print a ticket as a work order and an asset as a spec sheet; lists shown as cards on a phone.
  - Autopay can be offered on invoices; card expiry reminders; a second email address per contact.
  - The ticket timer stays stopped after a reply (ITFlow's own fix).
- Portal sign-in with Microsoft now goes through ITFlow's Identity Providers. Our per-client check carries over: a client's contacts can only sign in from that client's own Microsoft 365 organization.
- Booking emails, Outlook sync and the email parser follow ITFlow's changes (CCs, one email conversation per ticket, the rewritten parser). An agent who can't work a client's tickets is still treated as a stranger when they email in.
- Fixes from the full functional test:
  - ITFlow's REST API now follows our QuickBooks Online rules: an invoice sent in a QuickBooks batch can't be changed, have its lines changed, be emailed, paid, marked sent, cancelled or deleted through the API, and a payment brought back from QuickBooks can't be changed or deleted there.
  - While QuickBooks Online is connected, invoices no longer offer ITFlow's new "Set up autopay" - QuickBooks takes those payments, so the offer would promise charges that never came.
  - Opening a booked ticket's Schedule window again starts from the email choices made for that ticket (site contact, primary contact, extra addresses), not the company's defaults - moving it in the window used to leave those people with an invite at the old time.
  - A helper picked in an email reply's To line is emailed under their own name (not "Name (helping)") and told they are helping on the ticket, not that it is assigned to them.
  - Diagrams in Markdown documents: a diagram is still found and editable after switching a document to Markdown, and "Edit diagram" on a Markdown document saves the Markdown too (and keeps the earlier Markdown as a version).
  - The AI helper's password filter no longer removes a quoted title like "Clearing Outlook password prompts".
  - A portal sign-in refused by the Microsoft 365 organization check is logged once, with that reason, instead of twice (once as "wrong password").
  - A booking email to the site contact, the primary contact or an extra address is now part of the ticket's own email conversation ("[TCK-123] subject"), like the contact's.
  - Contracts that renew month to month on a day other than the 1st (e.g. the 2nd) kept the month's prepaid / unlimited hours only up to the old term's last day: December's block ended Dec 1, so every ticket done after it went to To Bill. Each month's hours now run to the end of the month once the contract renews; existing December blocks are put right by the next nightly run, which then draws the tickets waiting in To Bill. Past months of an unlimited contract say "Month over" instead of "Ran out".
  - Moving a booking on the calendar: the "Move T-123 to ...?" question also shows the ticket's client and title, so you can check it is the right one.
  - Smaller: Dispatch's email ticks say "CCs"; the timesheet approval window's breakdown includes time not on a code and not clocked, so it adds up; board notice emails don't repeat the ticket number in the subject.

## 26.12.2.2 - 2026-11-30
- Outlook calendar sync: no more duplicate bookings. ITFlow's own emailed calendar invite could sit in a tech's Outlook beside the synced event - from before they connected Outlook, from while their sync had an error, or because they are the ticket's contact. When the booking moved, the synced event moved but the invite stayed at the old time. The sync now deletes ITFlow's invites for bookings it already keeps in that calendar, and leftover invites for bookings that were cancelled or given to someone else. An invite for a ticket you only watch, or are the contact on, is left alone. Existing duplicates clear up within about 5 minutes of the update.
- The email a helper gets when they become a ticket's lead no longer carries a calendar invite when their Outlook is synced.
- A helper's emailed invite is no longer counted as an Outlook busy time.

## 26.12.2.1 - 2026-11-28
- ITFlow 26.12.2 merged. ITFlow's own changes include:
  - Late invoices: a client with more than one late invoice gets one reminder listing them all (with the statement PDF), not one per invoice.
  - Credential vault: each agent's copy of the master key is now sealed more strongly; old copies move over at the next sign-in. Admin > Backup lists any still in the old format.
  - Credentials: 2FA secret keys are stored encrypted.
  - Log settings: now a Settings tab under Admin > Logs.
  - Racks and interfaces: fixes.
  - Managed instances: more reporting.
  - Database 4.1.7 -> 4.2.1.
- Late-invoice reminders leave out invoices QuickBooks Online is chasing (sent in a QuickBooks batch or marked "Already in QuickBooks"), so a client isn't reminded twice about the same invoice. If only one ITFlow invoice is late, it gets its own reminder as before. The "Next reminder" line on an invoice follows the same rule.

## 26.12.1.5 - 2026-11-25
- A billable ticket on a contract with prepaid or unlimited hours no longer gets stuck in To Bill at $0.00 when it has no time to bill - no time logged, or a few minutes that round to 0 h. If the contract's hours cover the day it was done, it now counts as covered with nothing drawn (its history says so) and leaves To Bill at the next draw - nightly, or Draw now. Time added to it later sends it back to bill as usual. Tickets for clients with no contract hours stay in To Bill as before.

## 26.12.1.4 - 2026-11-25
- A service board can be kept off Dispatch and the dashboard counts (Admin > Settings > Boards, the board's window: "Keep off Dispatch and the dashboard counts") - for a board like Alerts, whose tickets open and close by themselves. Its tickets stay out of Dispatch's Not assigned, Not booked and Left behind queues, its menu count and This week, and the dashboard's ticket counts, whenever all boards or your boards are shown; picking that board in Dispatch or on the dashboard still shows them. Bookings, tickets assigned to someone (Workload) and the Tickets list are not affected. The default board can't be switched this way, and quiet boards are marked "Quiet" in the list.

## 26.12.1.3 - 2026-11-24
- Pages load faster, mostly on phones: browsers now keep ITFlow's scripts and styles instead of re-checking each of the 40-60 files with the server on every page (the web server sent no caching instructions, so right after an update a phone re-checked them all). A file still changes the moment it is updated, as its address changes with it. Pages, uploads and the diagram editor's files are left as they were.

## 26.12.1.2 - 2026-11-24
- The daily purchasing tidy-up also clears links to invoices or invoice lines that were deleted, so the consistency check no longer warns about them (production's first check after 26.12.1.1 found 2, carried over from before the update). A link to an invoice that still exists is left alone.

## 26.12.1.1 - 2026-11-23
- ITFlow 26.12.1 is in (database 4.1.1 -> 4.1.7). New in ITFlow: phone systems (FusionPBX calls matched to contacts, Add to Ticket with talk time, Yealink / Polycom desk phones as Phone assets, screen pops with "My desk phone" in Preferences), network platforms (UniFi device sync, sites' networks and VLANs, which switch port each asset plugs into, tickets when devices go offline), rack holders (devices side by side, e.g. server nodes in a chassis), Profit and Loss by quarter, and RMM sync fixes. Nothing of ours overlaps it - ITFlow's RMM is Tactical and UniFi; our NinjaOne sync stays.
- Diagram from this client's assets: a rack holder (ITFlow 26.12.1's chassis with devices side by side) is drawn as one box naming what is in it - its devices were drawn as boxes of their own over it.
- Deleting a client also removes its calls, phones and call events and unlinks its phone system domains, as ITFlow's own delete does; the new RMM network records stay, with no client, like its RMM devices.
- The API covers our features: service boards (list boards and members, a ticket's board and its moves, move or escalate a ticket), timesheets and payroll (each timesheet with its hours, a payroll summary with overtime, double time, meal / rest premiums, leave balances and mileage to pay back, charge codes, leave balances, mileage and purchases - read only), and ticket parts (list, add, change, remove). ITFlow's own ticket, invoice, quote, recurring invoice and contract reads now also carry the ticket's board, percentage discounts, minimum commits, an invoice's QuickBooks state and unlimited contract hours. Every call runs with the key's login's role and client limits and does exactly what the page does; what things cost you, the AI helper and integration secrets are never given out. All of it is described in MIT_API.md.

## 26.12.1 - 2026-11-22
- ITFlow 26.12 is in. It brings a lot of what this build added over the last two months into ITFlow itself (credited "From Mountaineer IT's build"), so this build now uses ITFlow's own versions of: Dispatch, agents helping on tickets, booking ends and clashes, agent colours, Left behind, the 7 days view, your own time zone, repeats on a weekday, events assigned to agents, Holidays on the calendar, Quick ticket, New Ticket's Status and Schedule, project tickets kept apart, the email reply To line, start / end times on notes, Resolve - no response, statuses that meet the response target, where a client's reply moves a ticket, the top-bar timers, purchasing (To Order, Purchase Orders, Receiving), quote cost and pictures, offices, invoice bulk actions, labor costs and Client Profitability, API / service accounts, Cron Watch, development mode, restoring from Maintenance > Backup and recurring tickets / invoices made ahead. Everything you had in them was moved over: bookings, helpers, purchase orders (same numbers, history kept), settings, colours, time zones and the rest.
- What this build adds on top of them keeps working: service boards (on the Tickets list, Dispatch - board picker, "only its members", the board on each queue card, the menu count - the dashboard and the calendar), the separate Dispatch permission, the Schedule window putting the ticket right as it is booked (title, client, contact, assets, priority, status, category, SLA, board) and choosing who is emailed, booking emails by kind of visit, Outlook calendars and busy times, service bookings in one colour with the agent's colour as a bar, helpers needing Support edit, timesheet locks on note times, ticket parts and To Bill, ordering from quotes and invoices, PO lines on projects, receiving that notes the ticket, keeps ticket parts off the shelf and gives stock back to invoice lines, PO approval rules (whoever shaped a PO can't approve it; Approve is refused if the PO changed since), QuickBooks rules on invoice bulk actions, Profitability opening on Invoiced and counting ticket parts' cost, the quote add row and profit box, and the Microsoft 365 certificate warning.
- Now ITFlow's way: receiving always shelves your own stock and makes assets where an asset type is picked; undoing a receipt needs Full Procurement; draft purchase orders are cancelled rather than deleted. A client's reply on an unassigned ticket now assigns the agent who answers (ITFlow's new default - left on). The uptime monitor's health address is ITFlow's /health.php (the old /mit_health.php still answers, with the same key).
- Quick tickets land on the board set in Settings > Tickets even when your role can't see that board (they went to the default board without a word).
- The Tickets number in the side menu, and a client's ticket count, only count tickets on boards your role can see - they now match the list.
- Adding a helper to a ticket lists only agents who can work it; agents who can only view tickets are no longer offered (saving them was refused).
- Boards by role: tickets you help on stay in your lists even on a board your role doesn't see (this had stopped working with ITFlow 26.12's helpers).
- A ticket note's "When it was worked" is typed and shown on your own clock again (your time zone in Account > Preferences), as before ITFlow 26.12 - the box says "Your time (...)" when you are away from the company's zone. Saved times stay on the company's clock.
- Timesheets for someone who changed time zone: a ticket entry that spans the change keeps its end after its start (both ends on the zone it started in), and fixing an older entry's times from the day panel keeps it on the day it was shown (it moved to another day).
- Dispatch: Outlook busy times show on the day view again (and on the last day of the week view). A View only board now says it takes Dispatch at Edit (and Support at Modify) in the role.
- An invoice line billed from ticket parts: deleting it puts the parts back on To Bill straight away (it took until the next night), and the message when its quantity is changed now says so.
- Development mode switched on the old way stays on even when ITFlow's own line in config.php says off (a test copy of production never goes back to emailing real clients); switching it in Maintenance > Backup then takes over from the old setting.
- New from ITFlow: RMM providers (Tactical RMM), a Knowledge Base, related tickets, reminders, agent banners, reply drafts, one Import window, the Tax Package report, PDF exports of reports, a much larger API, and more - see ITFlow's release notes on Maintenance > Update.
- The API keeps what things cost you out of every answer (now also quote lines, which ITFlow's new API returns), and takes the key as "Authorization: Bearer" again.
- Ask Bob (the AI helper) now reads the Knowledge Base: published articles are in its library and are favoured in answers alongside your documents, with a link to the article. Drafts and archived articles are left out, and article text goes through the same password filter as everything else.
- Write up can now save to the Knowledge Base: a new book button in the Ask panel opens ITFlow's New Article form, written as a general article (no client, people or system names), and you choose Save as draft or Publish.
- Dispatch's Schedule window fits the screen again: wide, with the booking (agent, time, visit, who is emailed) on the left and the ticket's details on the right, the ticket's line in the title bar, the contact's other open tickets as a slim strip (a count that opens the list when there are several), Other assets as a chip picker, and Schedule It always in view.
- Editing a ticket no longer drops an SLA you picked by hand (ITFlow worked it out again on every edit); it is only worked out again when the priority or project changes.
- Quote to invoice: a stock-tracked product is ticked "Send to procurement" only when the shelf doesn't have enough, the window shows how many are on the shelf, and it says plainly that a ticked one is ordered instead of taken from stock.
- Trip drivers and expense "Paid by" no longer offer disabled agents.
- Dispatch's Schedule window: Enter in a merge's reason merges (it booked the ticket); the ticket number shows once; the other-tickets count goes down after a merge; moving a booking starts from the email ticks chosen for it, not the defaults; a client change's contact history line names the old contact.
- Ask Bob: the library job run on its own (as the server does) now keeps Knowledge Base articles - it read the Knowledge Base as switched off and dropped them.
- A client page opened without a client in its address shows ITFlow's "Nothing to see here" instead of a page of errors.

- Tests: Employment set in Admin > Users (new login, edit, invite) and the two checks on ITFlow's in-place invoice lines (a QuickBooks batch, a parts line's quantity) now have tests that fail if they are lost - the hook proof had found none.
- Deleting a client (Clients > Delete and the API) now removes everything that was only theirs - ticket attachments, watchers, tasks and history, invoice and quote history, document versions, DNS records, links between records and more were left behind before. Expenses, purchasing lines and other company records that only named the client stay, with no client.
- A payment receipt's line in an invoice's history now says Paid or Partial (it said Sent).
- Test fix: the leave check on timesheets without approval makes its own leave bank.
- Tests no longer skip when one of this build's own screens is missing while its feature is on (that hid lost hooks) - and the quote pricing step of the flows test, which had quietly skipped since 26.12, runs again.
## 26.11.8.12 - 2026-11-20
- The README lists everything new: unlimited support hours on contracts, percentage discounts, minimum commits, and diagrams (in Files and documents, maps from a client's assets, Draw with AI).
- Credits for the third-party software included in this build: the draw.io editor (Apache License 2.0, © JGraph Holdings Ltd / draw.io AG - included unchanged, not affiliated with draw.io) and the Inter typeface (SIL Open Font License). The diagram editor's bar now names the editor and links to its license.

## 26.11.8.11 - 2026-11-19
- New diagrams can start from more than a blank page. **New diagram** (in a client's Files, and the Diagram button in the document editor) now asks where to start: **Blank**, **From this client's assets** or **Draw with AI**. Either way it opens in the editor for you to check - nothing is saved until you press Save.
- From this client's assets (no AI): ITFlow draws the map from what it already knows - each location, its networks (VLAN, subnet, gateway), the firewall, switches, access points, servers and printers on them with their model and IP, the internet connection at the top, and a cable for every port-to-port connection recorded on the assets (with the ports on it). Each rack gets a page of its own with its devices at their heights, front and rear. Workstations and phones can be left out (the default) or included; IPs shown or hidden; any locations picked.
- Draw with AI: give it a picture (a floor plan, fire escape map, photo of a whiteboard, an old diagram), one of the client's documents, and/or a few words on what you want, and it drafts the diagram. With a floor plan, the picture can go in as the locked background, so the walls are exactly right and AI places rooms and devices on top. The document and what you type are checked for passwords first; pictures go to your AI provider as they are (a warning shows beside them), as with Ask AI. What comes back is cleaned before it opens - plain labels only, no images, links or passwords. Uses your Documentation AI model and counts toward the AI helper's monthly limit.

## 26.11.8.10 - 2026-11-19
- Diagrams with draw.io, right inside ITFlow - for network maps, site maps and rack layouts. The editor is draw.io's own (with its Network, Rack, Office and Floorplan shapes ready on the left) and runs from your ITFlow server: nothing you draw goes to another site.
- Files: **New diagram** in the Upload menu of a client's Files makes a "<name>.drawio.png", and a diagram's ⋮ menu has **Edit diagram**. Every save keeps the one before it - **Earlier versions** in the same menu shows each with its picture and who saved it, and **Put this back** restores one (the current one is kept too). A .drawio file uploaded the usual way opens in the editor as well.
- Documents: a **Diagram** button in the document editor inserts a diagram, or edits the one you click (double-click works too). On the document's page each diagram has **Edit diagram**, which saves straight to the document; ITFlow keeps the version before, as with any edit.
- Diagrams are saved as pictures that carry the diagram inside them, so they show as ordinary images everywhere - the client portal (when the file or document is visible to the client), printouts and PDFs - and in MSP Align's portal through its "Documents shared in the PSA".
- Needs Support edit access, like ITFlow's own file and document changes.

## 26.11.8.9 - 2026-11-19
- Discounts by percentage. The Discount in the Edit / New window of invoices, quotes and recurring invoices now has "$ amount" or "% of lines": as a percentage it is taken off every line except products ticked "Never discounted" (a new switch on the product window - for licensing and anything else you resell at cost), and it is worked out again whenever the lines change. A recurring invoice keeps its percentage on every invoice it makes, so a nonprofit's 20% follows seat changes and new lines by itself; a quote's percentage carries to its invoice. A Discount product can be picked (your "Nonprofit discount"), and QuickBooks then posts the discount to that product's category account. The totals read "Discount (20%)".
- Minimum commits. In a line's Edit Line window, "Minimum commit" makes that line top the invoice up to a minimum: with a $300 minimum and $200 of workstations and users, the line is $100; as seats and servers are added it shrinks, and once the other lines pass $300 it is $0.00 (it comes back by itself if they shrink). Measured before tax and any discount, and the commit line itself is never discounted. A recurring invoice's minimum is on every invoice it makes (and follows ITFlow's seat counts), a quote's carries to the recurring invoice made from it; on a quote it counts only the lines billed as often as it is. The line shows "Minimum 300.00 - other lines 200.00, topped up 100.00" for staff. Also: invoicing a quote with only recurring lines no longer logs PHP warnings (ITFlow's).

## 26.11.8.8 - 2026-11-19
- Contracts: unlimited support hours. Beside "Hours included each month" (the contract's and the template's Cover tab) an Unlimited switch: every billable ticket on the client is then covered by the contract in full - after hours too - and none goes to Unbilled Time to bill, as ITFlow's prepaid hours do for a set number of hours. The contract page shows Unlimited with the hours used this month and last month and every ticket it covered; the client sees "Unlimited support hours" on the contract in the portal and on the contract they sign. Non-billable and still-open tickets are left alone, as before; switching it off goes back to a number of hours.

## 26.11.8.7 - 2026-11-18
- Testing: the stand-ins for outside services (QuickBooks, NinjaOne, Bitwarden / Ingram, Customer Thermometer, MSP Align, the AI provider, Ollama, Microsoft 365 / Graph) were rebuilt and are now kept in the repository (tests/mocks) - they had lived only on the old test server and were lost with it, so about 60 smoke tests and 15 scenario checks were skipping. The full check (scripts/mit_verify.sh) now installs them and the test data itself: 305 smoke tests pass, nothing skipped but the two that restore the whole install (run separately on a test copy - both pass). The stand-ins answer only the server they are installed on, only on a test install - never on production.
- Test data: a second open ticket, the admin on a service board, an approved October timesheet - three tests that skipped for lack of them now run. Test copies switch HTTPS-only off (they are plain http).
- Admin > Backup: each Restore button carries where the backup came from, as ITFlow's rebuilt list no longer shows it (the restore tests read it there). AI helper admin page: the "Passwords taken out" list is newest first even when a rebuild stamps many at the same second.
- Tests: the scheduling scenario's Outlook busy-time checks use a date inside the 56 days read ahead (they only worked from September to November); the AI pictures tests work on a test copy too.

## 26.11.8.6 - 2026-11-18
- API: the end of paging is no longer logged as an error. Tools that read ITFlow's API page by page (MSP Align every hour) stop when a page comes back empty, and ITFlow logged each of those as "Read query failed" under Admin > App Logs - thousands of Errors that were not failures. An empty page past the first is still answered the same way but not logged; an empty first page or a record asked for by id that is not there is still logged.
- QuickBooks Online: a category can post to an expense or cost of goods sold account, not only an income one - so a "Nonprofit discount" product with a negative price, in its own category, lands on "Discounts given" (or any account you pick). The pickers on the Income accounts tab list income accounts first, then cost of goods sold and expenses, grouped. A new "Discounts go to" picker sends the invoice's own Discount field (and credit applied) to the account you choose; left empty, QuickBooks' own discount account is used as before.

## 26.11.8.5 - 2026-11-17
- Ask AI: pictures. Add up to 3 screenshots or photos to a question - the picture button, paste one in (Ctrl+V) or drop it on the box - and the AI reads the error on it with your past tickets and documents. A picture alone asks "What does this show, and how do I fix it?". Pictures go to your AI provider as they are (a picture can't be cleaned of passwords the way text is), so the panel asks you to crop out or cover any password, key or customer detail first; they are used for that one question and never kept (the conversation notes that a picture went with it). Needs a model that reads pictures on Admin > AI Providers (Tickets) - if yours doesn't, the panel says so.
- Calendar and Dispatch: onsite bookings are easy to spot - an orange strip with a car across the top of the booking (on Dispatch's week view a thin orange line on the chip). Remote bookings look as before; the car and headset icons stay.
- GitHub page brought up to date: the README now lists what came in 26.11.8.3 - 26.11.8.5 (the full add-a-line row, undoing a PO receipt, where a client's reply moves a ticket, QuickBooks accounts following a product's category and billing-contact emails, invoice bulk actions, the mileage-rate warning).
- Invoices list: more bulk actions. Beside Set Category, the Bulk Action menu now has Mark Sent, Send by Email, Mark Paid, Cancel and Delete. Each window lists the invoices it will change and the ones it leaves alone with why (a draft can't be paid, already paid, nothing owed, in a QuickBooks batch, a payment on a reconciled statement ...). Mark Paid records one payment per invoice for exactly what is still owed (date, method, account and reference asked once; optional receipt, one per client). Send by Email works as Quick Send and is hidden while QuickBooks Online sends the invoices. Same permissions as the buttons on the invoice itself (Delete needs Sales full access). Works with a whole page ticked - 500 at once opened "Error loading modal content" at first (the window's address got too long); the ticked invoices now go to the server first.
- Trips and timesheets: a warning when no mileage rate is set. Without one, ITFlow's trip window has no "In their own vehicle" switch, so every trip is saved as a company-vehicle trip and nothing is paid back on anyone's timesheet - easy to miss (it happened after the 26.11 update). The trip window now says so where the switch would be, and the timesheet's Mileage and purchases box warns too, with how many of that period's trips it affects and where to set the rate (Admin > Timesheets, Reimbursements).
- Tests (from a full audit on a rebuilt test install): four scenarios no longer leave a test user / ticket behind when they skip, the Bitwarden connector test skips cleanly without its stand-in instead of calling the real service, and two smoke tests no longer depend on the old install's data (a timesheet period and an address on one line). `scripts/mit_test_fixture.php` sets up everything the tests take for granted on a fresh test install.
- Timesheets: the Mileage and purchases box also lists how many of the period's trips were saved in a company vehicle (so not paid back) - open the trip and switch on "In their own vehicle" if it was really your own car.
- QuickBooks Online: changing a product's Income category in ITFlow now carries through to QuickBooks. QuickBooks books an invoice line to the income account of its item, and a product's item kept the account it was made with - so after a category change the product's lines still went to the old GL account. Now, when invoices are sent, a product's item is moved to its category's income account (Admin > Integrations > QuickBooks Online > Income accounts) if it is on a different one, and the batch page lists those moves before you send. A category without an account of its own (the default account) and an item shared by several products are left as they are. Invoices already in QuickBooks keep the account they were booked to.
- QuickBooks Online: invoice lines with no product attached - typed by hand, or made from older recurring invoice lines - now take the category of the product with the same name (not archived; capital letters and spaces don't matter). So when you change a product's category, every draft and unbatched invoice line of that name follows straight away (the grey category badge under the line shows it, "from the product of that name"), and it is sent to QuickBooks as that product's item on the new GL account. The product's category wins over one picked for the line. Nothing is written onto the lines, so stock is untouched; if two products share a name, neither is used and the line keeps the invoice's category.
- QuickBooks Online: invoices sent through QuickBooks are emailed to the client's billing contact only (tick **Billing** on a contact in its Edit window). Before, QuickBooks emailed the billing contact and the primary contact together. A client with no billing contact (or none with an email address) still gets them at its primary contact. ITFlow's own invoice emails are unchanged.

## 26.11.8.4 - 2026-11-14
- Ticket statuses: "When the client replies" (Admin > Ticket Statuses, edit a status) can now move a ticket to any working status, not only back to Open - make a status such as "Client responded" and set New, Open, On Hold, Resolved or your own statuses to "Move it to Client responded", so tickets with a fresh answer from the client stand out. Works for replies by email, in the portal and by text. Closed tickets still can't be replied to, and a reply never moves a ticket to New, Resolved or Closed. The statuses list shows where each one goes. (Database update M063.)

## 26.11.8.3 - 2026-11-14
- Invoices, quotes and recurring invoices: adding a line works as it did before 26.11.8 again - the item with its description under it, Qty, Billed (quotes) or Counted (recurring invoices), on quotes Our cost, Price by and %, then Price, Tax, the line's total and Add - in place of ITFlow 26.11.8's single "type a product" box. Typing in the item still searches your products; picking one fills the row in (description, price, tax, how it is billed, and on a quote our cost) and nothing is added until you press Add or Enter. The new line shows straight away without the page reloading. A line's picture is still added in its Edit Line window.
- Purchase orders: a receipt made by mistake can be undone. The PO page has a Receipts card (what arrived, when, who, serials, assets made, stock added) with Undo on each: the items go back to waiting to arrive and the PO's status follows, the stock it put on the shelf comes off again, the assets it made are deleted (that needs full Support access, as deleting an asset does), stock an invoice line had given back is taken for that line again, and the ticket it was for gets a note. Receipts made before this update are undone too, with a reminder to check the product's stock. (Database update M062.)

## 26.11.8.2 - 2026-11-13
- GitHub page brought up to date: the README lists what was added since 26.11.2 (own time zones, New Ticket status and booking, recurring tickets and invoices made ahead, SLA response statuses, usage counts in ITFlow's "Quantity from", client profitability, PO lines on projects, API / service accounts).
- New API page (MIT_API.md): the ways to send the key (X-API-Key or Bearer header, as well as ITFlow's), the usage counts endpoint `/api/v1/mit_usage/` with examples, API / service accounts, and the endpoints where this build's rules differ from stock ITFlow.

## 26.11.8.1 - 2026-11-13
- ITFlow 26.11.8 merged (database 3.6.5 -> 3.6.6): lines on invoices, quotes and recurring invoices are added and changed on the page itself - type a product and press Enter, click a name, quantity or price to change it; Maintenance > Backup, Maintenance > Cron and Admin > SLAs rebuilt with status cards; SLA targets shown in business time; faster Audit Logs, Sign-ins, Users, Transactions, Income, Invoices and Reconcile.
- Ours: a quote line added on the page from a product takes the product's cost, pricing and picture (our boxes on the old add row are gone - cost and markup are changed in the Edit Line window as before); invoices in a QuickBooks batch stay locked on the new page too; Restore and Development mode sit in the new Backup page's Restoring box, and our cron alerts card on the new Cron page; two of our audit-log indexes that ITFlow's new ones duplicate are removed (database update M061).
- Found in the after-merge check: an invoice line billed from parts on a ticket keeps the parts' quantity - changing it on the page or in Edit Line is refused with a note to change the part on the ticket (the stock follows the part), and the nightly consistency check reports any line that already differs; the QuickBooks strip and the order summary above the lines now update as lines change on the page; an invoice in a QuickBooks batch no longer opens the in-place editors.
- Maintenance > Backup: uploading a backup to restore is no longer cut off by the page's own refresh while a backup is queued or running, and the restore and Development mode fields fit the page's new side column.
- Dispatch: with no business days picked on Admin > SLAs (ITFlow's new page says the SLA clocks then run around the clock), the board shades every hour as working time instead of assuming Monday to Friday; Workload still counts a person's day as 8 hours.

## 26.11.7.2 - 2026-11-12
- After the ITFlow 26.11.7 merge, every feature was used end to end on four copies of the test install (tickets, billing, timesheets, admin). Nothing was broken; these small things were fixed:
- Office names keep a backslash in the audit log, and connecting QuickBooks no longer logs the admin's name with a stray backslash before an apostrophe.
- Restoring a backup from Admin > Backup now gets the same collation repair as ITFlow's own updater, and the database updater also puts right a single column of ours that is on another collation (ITFlow's repair only covers its own columns). The nightly consistency check now notices such a column too.
- API / service accounts: an archived one shows on Admin > Users' Archived view (so it can be restored), our section no longer shows under the Client portal list, and they are left out of the ticket template "Assign to" list and the Getting started team step.

## 26.11.7.1 - 2026-11-12
- ITFlow 26.11.7 merged (database 3.6.2 -> 3.6.5): a faster dashboard and menu counts on long histories (new indexes), every ITFlow table brought to one collation with a "Repair collations" check in Admin > Debug (what blanked beta's dashboard in October), a Client portal view in Admin > Users listing every portal login, a contacts export with the client, a restyled product picker on invoices / quotes, a pasted copied picture kept as a picture, the contract form's pickers, and fixes: a saved card can only be charged for its own client, audit log / history text with odd characters, mail sending on fresh Microsoft 365 / Google installs, lists past 10,000 pages.
- Ours: our collation repair now looks only at our own tables (ITFlow does its own), and three of our ticket indexes that ITFlow's new ones duplicate are removed (database update M060).

## 26.11.5.3 - 2026-11-10
- Fixed: saving an SLA, the SLA settings or a closure day (or changing a ticket's priority) no longer sends the "SLA breached" emails again for tickets that were already breached. ITFlow set every open ticket back to "not alerted yet", so its SLA job emailed each breach again a minute later. A ticket still past due now stays breached; one whose deadline moved into the future starts over.

## 26.11.5.2 - 2026-11-10
- Ticket statuses can meet the SLA response target: in Admin > Ticket Statuses, Open, On Hold or a status of your own (an "Assigned" status, say) can be set so a ticket moved into it before anyone replied counts as answered - after emailing the client the "ticket assigned" message, or without an email. Only a move into the status counts, once per ticket; tickets already in it when you switch it on are left alone; if nobody can be emailed it does not count.
- The "ticket assigned" message is edited on Admin > Settings > Tickets, in the card beside "Resolve - no response" (now called "Messages to clients"), with placeholders like [Tech] and [Status]. It is also kept on the ticket as a public note.

## 26.11.5.1 - 2026-11-09
- ITFlow 26.11.5 merged (no database update): ITFlow now puts a version on every script and stylesheet it links, so browsers pick up an update without a hard refresh; a ticket page that isn't found no longer throws a script error.
- Our own version-stamp filter (from 26.10.197) is retired - ITFlow does the same job now. Our scripts keep their own versions.

## 26.11.4.1 - 2026-11-08
- ITFlow 26.11.4 merged (database 3.5.5 -> 3.6.2): clients can pay the card fee (Stripe, Admin > Payment Providers), text messaging through Skyetel (two-way ticket texting, visit and invoice texts with per-contact opt-in - nothing goes until texting is set up), API tickets from ticket templates and recurring invoices / portal invites through the API, a lead that pays an invoice becomes a client, secure links for a client's IT documentation PDF, a rebuilt Maintenance > Update page, cron on by default for new installs, international phone formats, row menus no longer cut off on short lists. Managed mode and demo mode stay off.
- Ours on the new pieces: Charge Saved Card keeps charging the balance left (not the whole invoice) and works out Paid / Partial from the payments, now with ITFlow's card fee on top; an emailed reply sent through our "To" line also gets ITFlow's "a reply was emailed" text; the Update page shows our version (with ITFlow's under it), treats MountaineerIT-ITFLOW as the release branch and keeps our release notes.

## 26.11.3.8 - 2026-11-06
- Recurring invoices: a line counting Users (or Devices) can now leave out the ones with a tag - "Not tagged Placeholder" in the Edit Line window's "Which contacts" picker. Tag shared mailboxes, scanners and other placeholder contacts, and they are no longer billed as users; tagging or untagging someone changes the count at the next refresh / invoice.
- Recurring invoices: Users (and Devices) lines can count only the ones with no tags at all - "Not tagged at all" in the Edit Line window's "Which contacts" picker. Tag a placeholder with anything and it stops being billed, without picking that tag on each line. Archived tags don't count as tagged.

## 26.11.3.7 - 2026-11-06
- Recurring invoices: usage counts are now picked in ITFlow's own Edit Line window - Quantity from "Counted by an integration" lists the client's counts (Bitwarden users, NinjaOne devices, Ingram Micro products, counts sent through the API or typed on the client's Usage card) with today's number. ITFlow then keeps the line's quantity up to date like its other seat lines (Seats card, refresh, history) and bills the count when the invoice is made - no review hold; the invoice follows the recurring invoice's send setting. "At least" sets a minimum.
- The separate Usage billing card on recurring invoices is gone: its lines were moved into the lines themselves (usage names to "Counted by an integration" with their minimum, contact tags to ITFlow's "Users tagged ...").

## 26.11.3.6 - 2026-11-06
- Recurring invoices: the Usage billing card moved from under the invoice to the right-hand column, beside ITFlow's Seats card (where a line's quantity comes from, together near the top), laid out like ITFlow's cards - one block per line: quantity from, usage name or contact tag, minimum.

## 26.11.3.5 - 2026-11-06
- Purchase orders: "Link to a project" on a PO (and a project link beside each line's "For") puts lines on a project - or takes them off - after the PO is made, ordered or received; before, a line kept whatever project its item had when the PO was made. The items they came from follow, and the project's Procurement card then counts them. A line for another client can't go on a client's project, and a line ordered for nobody takes the project's client while none of it has been received.

## 26.11.3.4 - 2026-11-06
- Client profitability: Reports > Client Profitability now shows what each client costs - Labor cost (the hours on their tickets at each agent's cost per hour), Parts cost (what the parts and products on their invoices cost us), Profit and Margin - with the totals and a "Losing money" count under ITFlow's figures. Income is invoiced by default (sales before tax on invoices dated in the period); a switch goes back to money received.
- Break-even hours for flat monthly agreements: beside Recurring / month, each client's hours a month and the hours a month their agreement pays for (the monthly fee, less parts and direct costs, at the cost per hour of the agents who work for them). Clients using more are marked "Over" and counted - the ones to re-price at renewal.
- Admin > Settings > Labor costs: each agent's cost per hour (wage, taxes, benefits) with the date it counts from - a new rate keeps earlier periods at the old one - and a company default for anyone not set. Admins only. (Database update M057.)

## 26.11.3.3 - 2026-11-06
- Outlook calendar sync: all-day and multi-day events in an agent's Outlook now show on ITFlow's calendar and Dispatch. Outlook marks new all-day events "Free", and free time was left out - all-day ones come over now whatever they show as (a free one is shown, but is not a clash with a booking; out of office / busy ones still are). All-day events made in another time zone land on the right days.

## 26.11.3.2 - 2026-11-05
- Recurring tickets: the Schedule tab has a time, how long and Remote / Onsite - each ticket it raises is booked on the calendar for its run day at that time, with its agent, and emailed as when work is scheduled on a ticket. "Create it N days before" raises the ticket that many days ahead, already booked for the run day (Next run stays the work date). Or "days before the 1st of its month" (monthly, quarterly, twice-yearly and yearly repeats): every site visit due in a month is made on the same day - 3 makes all of December's on November 28, each booked for its own day. The window says when the next one will be made.
- Recurring invoices: "Make it N days before" makes the invoice that many days ahead of Next invoice, dated the day it is made. Due: on the Next invoice date, or the client's net terms counted from the Next invoice date (Net 30 clients still get their 30 days). ("Due when made early" - its choices were shortened, and the edit window now opens wide so they and "When it is made" show in full.)

## 26.11.3.1 - 2026-11-05
- ITFlow 26.11.3 merged (database 3.5.5): Stripe fees recorded every 15 minutes, transfers no longer counted twice in Transactions' Money in / Money out, faster Transactions / Reconcile / billable expenses, a notice before API keys expire, a Products API update endpoint, and security fixes - other sign-ins end when a password changes, MFA set-up is enforced on every page, restores can't carry access files into uploads.
- ITFlow now does the password-change sign-out we added in 26.10.73, so ours only covers MFA being turned on, off or reset. Everyone is signed out once after this update (ITFlow's new check starts fresh).

## 26.11.2.7 - 2026-11-05
- Ask AI opens as a floating window like Quick ticket: rounded corners, a dark title bar, and a small gap from the screen's edges.

## 26.11.2.6 - 2026-11-04
- API / service accounts: Admin > Users > New / Edit has an "API / service account" switch for a login an API key acts as. It keeps its role, so its API keys keep working, but it is left out of the calendar's Whose, Dispatch, every assign picker (new, edit, bulk, quick picker, schedule window), watchers / @mentions, helpers, recurring tickets, project managers, contracts, event agents, service boards and round-robin, timesheets, reports and the Get started team count, and admin / approval notices. It can't sign in to ITFlow in a browser. Admin > Users lists these accounts in their own section at the bottom.
- New Ticket has a Status picker (New / Open as before, or any of your statuses such as On Hold) and a Schedule section (date and time, how long, remote / onsite) - the ticket is booked as it is made, with the same emails as scheduling it from the ticket.
- Dispatch: drag over empty time on an agent's column (Day view) to open New Ticket assigned to that agent and booked for that time; saving it brings you back to Dispatch.

## 26.11.2.5 - 2026-11-04
- Calendar and Dispatch: bookings at the same time now sit side by side in equal columns, open or completed - none is drawn over another any more (this replaces 26.11.2.4's open-on-top layout).
- Calendar and Dispatch in your own time zone: anyone with "My time zone" set (Account > Preferences) now sees bookings, events, Outlook busy times and the red "now" line on their own clock, with a note saying which zone the times are in. Dragging, dropping, booking from Dispatch, the ticket's Edit schedule window and New / Edit Event all take times on that clock and store them in the company's time, so everyone else sees the same moment on theirs.
- Dispatch shows the whole 24-hour day for someone away from the office's zone and shades the office's working hours where they fall on their clock (overnight for Japan).
- The ticket page's booking line, quick looks and the "scheduled for" messages show your own time zone; where it differs from the company's, both are shown.
- A tech's own booking email (and a helper's) gives the time in their zone with the company's time after it. Customer emails and calendar invites are unchanged.

## 26.11.2.4 - 2026-11-03
- Calendar and Dispatch: where an open booking and a completed one overlap, the open one now takes the main (wider, left) place and is drawn on top; the completed one overlaps it from the side, underneath and faded as before, and still opens when clicked. (First pushed with completed bookings as faded background blocks - replaced by this.)

## 26.11.2.3 - 2026-11-03
- Calendar, Dispatch and the ticket lists: the ticket quick look (and a calendar entry's) fits the screen - a long ticket no longer runs off the bottom. The title and the Assign / Edit / Open ticket buttons stay put and the middle scrolls, like Dispatch's Schedule window.

## 26.11.2.2 - 2026-11-03
- Ticket page, Customize layout: with "Three columns" picked, the new left column now shows a "Drag boxes here" area to drop boxes on. It was there but invisible, so it looked as if boxes couldn't be moved into it. Any column emptied while customizing shows the same area.
- Three columns share the page width by proportion (the middle column the widest), so on a laptop screen the ticket's title, description and reply box are no longer squeezed between two fixed 300-pixel columns.

## 26.11.2.1 - 2026-11-03
- ITFlow 26.11.2 merged: Transactions, its Transfers pill, Reconcile and the transactions export are faster (database update 3.5.4 adds one index to transfers; it runs by itself with the update).
- ITFlow is now licensed under the GNU Affero General Public License v3.0 (AGPL-3.0, was GPL-3.0), and so is this build from this version on. Anyone who uses it over a network - staff, and clients through the portal or a guest link - can get its source, which is this build's public GitHub repository (README, "License and credits").

## 26.11.1.8 - 2026-11-03
- Dispatch: the merge buttons in the Schedule dialog say which ticket is kept - "Keep this one, close T-123" / "Keep T-123, close this one". The merge form opens under the ticket picked, says what will happen, and shows any problem (a missing reason, a refusal) right there - before, it showed at the foot of the dialog, out of sight, so the button seemed to do nothing. Enter in the reason box merges.
- Dispatch: assets can be set while scheduling - the ticket's Asset and Other assets, from the client's assets (the contact's first), saved with the booking as the ticket's own Asset form saves them.
- Dispatch: the Schedule dialog reads top to bottom - Booking, Ticket details, Email about this booking, then the contact's other open tickets - and is one size that fits the screen, with the fields scrolling between the title and the buttons.
- Quotes: the staff-only Profit box is now a card in the side column, under the Quote card (it was under the quote itself).
- Credentials: a login's three copy buttons - username, password and link - are the size of the text beside them (they were smaller), so they are easier to click.

## 26.11.1.7 - 2026-11-01
- QuickBooks Online: each invoice has a Terms picker in its QuickBooks strip. It starts on the client's default (or the terms matching the due date) and can be changed for that one invoice - e.g. Net 15 for a hardware order on a client who is normally due on the 1st. Picking terms with days moves the invoice's due date to match straight away; a date-based term ("Due on the 1st") is worked out by QuickBooks when the invoice is sent. Once the invoice is in a batch its terms are shown, not changeable.

## 26.11.1.6 - 2026-11-01
- QuickBooks Online: invoices now go to QuickBooks with their Terms. Each one gets the QuickBooks terms matching its days - Due on receipt, Net 15, Net 30 ... (made in QuickBooks when it doesn't have them yet). Invoices already in QuickBooks are left as they are.
- A client can have its own QuickBooks terms, e.g. "Due on the 1st" (Admin > Integrations > QuickBooks Online > Customers, new Terms column). QuickBooks then works the due date out, and the invoice's due date in ITFlow follows it (noted in the invoice's history).
- QuickBooks: an "(ITFlow)" item that was deleted or made inactive in QuickBooks is made (or made active) again when it is next needed, instead of the send failing with "Invalid Reference Id".

## 26.11.1.5 - 2026-11-01
- QuickBooks Online: income accounts by category. Each of ITFlow's Income categories (Hardware Sales, Support ...) can be given one of QuickBooks' income accounts, plus a default one (Admin > Integrations > QuickBooks Online > Income accounts).
- Every invoice line goes to the account of its own category, so one invoice with hardware and labor lands in both: a product's line uses the product's category, a ticket part its product's, ticket time the category set for it, and a line typed by hand the one picked in its Edit window (else the invoice's). The category shows under each line on the invoice page.
- Missing items are made in QuickBooks when a batch is sent: a product without an item gets one (Non-inventory or Service) on its category's account, and lines without a product use one item per category, e.g. "Hardware Sales (ITFlow)". An item already in QuickBooks with the same name is used instead. The batch page lists what will be made before you send; items already mapped keep their own account. Can be switched off on the same tab.

## 26.11.1.4 - 2026-10-31
- API: a key in the address (`?api_key=...`) works again, as it does on ITFlow itself. Tools written for stock ITFlow read that way - MSP Align's ITFlow connection stopped reading clients, assets and licenses once production moved to this build, whatever key it was given. The X-API-Key and Authorization: Bearer headers still work and keep the key out of web server logs.

## 26.11.1.3 - 2026-10-30
- Admin > Backup, uploading a backup to restore: when something in front of ITFlow refuses a piece (a proxy or firewall such as BunkerWeb, nginx's "403 Forbidden"), the page sends it again in smaller pieces, down to 1 MB, before giving up. The message also names the server that answered.

## 26.11.1.2 - 2026-10-30
- Admin > Backup, uploading a backup to restore: when the server refuses a piece, the page now says which piece and what answered - your sign-in no longer matching the page (reload and upload again), Cloudflare's firewall, or a request too big for the web server - instead of always guessing "over its upload limit".

## 26.11.1.1 - 2026-10-30
- ITFlow 26.11.1 merged: its database updates no longer stop on badly typed old values (trip miles of a billion or more and tax rates of 100,000% or more are set to 0, client rates of 100,000,000 or more are left out of Standard terms), and an update that stopped part way carries on when run again. This matters for production's first move to 26.11.
- Our numbering follows ITFlow's: 26.11.1.1 is our first version on ITFlow 26.11.1.

## 26.11.1 - 2026-10-29
- ITFlow 26.11 merged - the official release of everything we had been running ahead of time, plus its last fixes: contracts refuse impossible dates (like Feb 30) and keep month-end terms on the last day of shorter months; an archived client's contracts are left as they are and their signing requests withdrawn; a contract that was used or signed can't be deleted (cancel it instead); bulk email to clients needs Client view, not edit.
- Our version numbers start again at 26.11.1.

## 26.10.197 - 2026-10-29
- After an update, browsers now fetch ITFlow's changed scripts and styles by themselves - no more Ctrl+Shift+R before a new feature works (each one is linked with a version stamp).

## 26.10.196 - 2026-10-29
- ITFlow's latest work merged (database 3.5.3): @mentions in internal notes - type @ and pick a teammate; they get a bell and an email, their name is highlighted on the ticket, and the tickets list has a "Mentioned me" view.
- ITFlow's client onboarding: "Onboard a client" (under New Client's arrow and in the client menu) walks through company, locations, people, agreement, billing, IT basics and a kickoff project; the client overview shows "Finish onboarding" until it is done.
- Our "Notify" line on internal notes is gone - use @mentions instead.

## 26.10.195 - 2026-10-28
- Resolving a ticket always sends ITFlow's own "Ticket resolved" email: our wording for it is removed from Admin > Settings > Tickets (it was only used by the Resolve button, not when a reply resolved the ticket, so the emails differed). "Resolve - no response" keeps its own message.

## 26.10.194 - 2026-10-28
- Customer Thermometer: every response is read back - Customer Thermometer gives at most 200 results a request (the newest), so responses older than the newest 200 were never picked up; they are now read a week at a time (a full week again a day at a time).
- Customer Thermometer: when a send is refused (out of send credits, a sending limit or the address unsubscribed) the run stops there instead of using up every waiting ticket, says so plainly, and Admin > Integrations > Customer Thermometer offers "Send the refused ones again" once it is sorted out (before, a refused survey was never sent).

## 26.10.193 - 2026-10-28
- Quick ticket: the window scrolls when a contact has several open tickets - its title and Make ticket stay on screen (it ran off the bottom with no scrollbar).

## 26.10.192 - 2026-10-28
- Quick ticket: a + button in the top bar opens a small window - client, contact and the issue - for a call or a walk-up. It starts on the client of the page you are on and the client's primary contact, and lists that contact's tickets still open (not resolved or closed), with "Work on this one" to go to one instead of raising the same problem twice. Make ticket goes through ITFlow's own New Ticket, so SLA, board, emails and history are as usual, and the ticket's timer is already running when it opens.
- Its defaults are on Admin > Settings > Tickets, "Quick tickets": the board it lands on, who it is assigned to (the agent making it, nobody, or a set agent), the status it starts in, priority, category, billable, when the timer counts from (pressing Make ticket, or opening the window - the start of the call - or not at all), starting on the primary contact, showing the open tickets, and whether the contact gets ITFlow's "Ticket created" email.

## 26.10.191 - 2026-10-28
- Checked end to end with ITFlow's latest (four areas on separate copies - billing, tickets and scheduling, time and payroll, admin and integrations - plus every automatic check): our features work with contract-based rates, terms and SLAs and with agent invites.
- Dispatch's Schedule window refuses an SLA on a project ticket (it said "Updated" but project tickets keep none), as the ticket's SLA picker already did; its Automatic choice now says the SLA comes from the client's contract.
- The API answers a request whose body is not JSON with a proper refusal instead of an empty error.
- Timesheets, the team list and the payroll report find who had ticket time faster (a new index on ticket notes).

## 26.10.190 - 2026-10-28
- ITFlow's latest work merged (database 3.5.1): a client's hourly rate, net terms and SLAs now come from its contract, else the defaults (clients whose own differed get a "Standard terms" contract when the update runs); contracts can be started from New / Edit Client, and the Clients list shows each client's contract and billed rate; New User now emails an invite so the agent sets their own password (Set a password stays as the other choice).
- New User by invite keeps our Employment and Office choices and puts them on the login when the invite is accepted.
- Parts billed onto a new invoice are due on the client's contract terms.

## 26.10.189 - 2026-10-28
- Admin > Settings: Procurement, Timesheets and Boards are tiles on the Settings overview (with how they are set now) and entries in its menu, and Find a setting (and the top bar's search) finds them - and the settings on our cards inside ITFlow's pages (quote pricing, usage billing, project tickets, resolving messages, logo options, offices, notifications, our modules); a result opens the page at the setting.
- Admin > Settings > Notifications: our switches are sections of ITFlow's page (Ticket scheduled, Assigning, Ticket replies, Procurement, Timesheets) with "In the bell" / "By email" switches, instead of a separate table at the bottom.
- Admin > Roles: changing only a role's service boards now says "saved" (and is in the audit log) instead of "unchanged".

## 26.10.188 - 2026-10-28
- Side menu: folded sections no longer flash open for a moment on every page - they are folded while the menu is built.

## 26.10.187 - 2026-10-28
- Side menu: each section (Support, Billing, Finance, Tools ... - and Admin's Access, Lists, Integrations ...) folds away when you click its heading, and opens again with another click. Your browser remembers which are folded; the section of the page you are on always shows.

## 26.10.186 - 2026-10-28
- Offices: Admin > Settings > Company Details has an "Offices" section. The company address above stays the main office; add other offices (name, address, phone, email) and pick who works at each. An agent's office can also be set in Admin > Users > Edit.
- Trips: a new trip starts From the driver's office; the From list offers every office, and changing the driver moves From to their office.
- Ticket emails: the foot shows the address, phone and email of the assigned agent's office (or of the agent sending it, when nobody is assigned). Agents in the main office keep the company's foot. Invoices, quotes and contracts keep the main company address.
- Purchase orders: Ship to has an office picker (or "Somewhere else" to type an address); a new PO ships to its maker's office, and the PO page names the office.

## 26.10.185 - 2026-10-27
- Bugs & ideas is now off until an admin turns it on: Admin > Debug has a "Bugs & ideas" card with the switch. While it is off the top bar's bug button is gone and nothing can be sent; reports already sent are kept.

## 26.10.184 - 2026-10-27
- Admin > Settings > Company Details: the logo for ITFlow's screens and the side-menu switches are two sections of ITFlow's new settings page ("Logo on ITFlow's screens" with a dark preview, "In the side menu") instead of being squeezed into ITFlow's Logo section. Saving the page without touching them keeps them as they were (now tested).

## 26.10.183 - 2026-10-27
- Tests: To Bill's smoke test also checks the menu badges, the "of parts" note, the Parts column and the message after Make Invoices - every procurement hook is now caught by a test when it breaks.

## 26.10.182 - 2026-10-27
- Billing: Unbilled Time and Unbilled Parts are one menu entry, "To Bill". Each client's parts on tickets show beside their tickets, expenses and travel, count in the totals and the menu badge, and Make Invoice puts them on the same invoice (each part with its ticket in the description). A client with only parts gets its own invoice. The old Unbilled Parts address opens To Bill.

## 26.10.181 - 2026-10-27
- Calendar: a short booking (half an hour or less) keeps its text inside its block - it ran out above and below it, in white over the calendar.
- GitHub page: a banner, and screenshots of the dashboard (light and dark), Dispatch, the calendar, a ticket, a timesheet and the tickets list, taken from made-up demo data.

## 26.10.180 - 2026-10-27
- GitHub page: the README describes this build (what it adds, installing, branches, support, credit to ITFlow under GPL-3.0); issue forms and the security policy point to this repository instead of ITFlow's forum.

## 26.10.179 - 2026-10-27
- The production branch is now `MountaineerIT-ITFLOW` (the GitHub default): new installs, updates with no branch set and the "Not the release branch" warning on Admin > Update follow it.

## 26.10.178 - 2026-10-27
- ITFlow's latest work pulled in (database 3.4.9): new asset types - NAS, UPS, PDU, Modem/ONT and NVR/DVR - each with its own details (a switch's ports, a UPS's battery...), and "Do it later" / "Skip all" on the Get started checklist.
- Every check passed after it; nothing of ours needed changing.

## 26.10.177 - 2026-10-27
- Admin > Settings > Mail: with Microsoft 365 picked for sending or receiving, our Microsoft 365 app is now the OAuth tab's "The app" section, right above "Connecting the mailbox" - no client ID, secret or tenant to type, and no redirect address to register. "Use your own app with a client secret instead" still brings ITFlow's own fields back. With Google picked the page is ITFlow's as before.

## 26.10.176 - 2026-10-27
- New: Bugs & ideas - a bug button in the top bar. Anyone sends a bug report or a feature request (with a screenshot pasted or picked); the page it came from and the version are added on their own. Everyone sees the list; admins mark items done with a note, reopen or delete them. Admins' bell rings for a new one, the sender's when it is done.

## 26.10.175 - 2026-10-27
- DEPLOYMENT.md has a "Releasing to production" section: when to promote, what is checked first (including a practice run on a fresh copy of production's database), the steps on the day, the first promotion's switch of production to this repository, settings to fill in afterwards, how to roll back, and a beta checklist.
- No change to how ITFlow works.

## 26.10.174 - 2026-10-27
- Fixed: Admin > Contract templates could not add a template on servers first installed in November 2025 (production among them) - ITFlow's installer then left a required column behind. Database update M046 gives it a default; nothing else changes.
- A new check uses ITFlow's contracts from start to finish (template, client contract, its recurring invoice, prepaid hours) alongside our features.

## 26.10.173 - 2026-10-27
- Fixed (ITFlow's own bug, also on production today): Admin > Audit logs and App logs stopped half-way with an error for anyone set to 50 rows a page or fewer once a log had more than 10,000 pages.
- Found by a practice run of the first move to this build on a copy of production's database: ITFlow's updates and all of ours ran in 15 seconds, nothing was lost, every page opens.

## 26.10.172 - 2026-10-27
- The last of our hooks in ITFlow's pages now have tests that notice when they go missing: the procurement status on an invoice's lines once the invoice is locked, the Outlook calendar link in the Account menu, and our settings pages keeping Admin > Settings open.
- No change to how ITFlow works.

## 26.10.171 - 2026-10-27
- Every place our features hook into ITFlow's own code is now either caught by a test when it goes missing, or listed with the reason it can't be (for example, the client portal no longer draws the tables our phone fix wraps).
- New checks: tickets an agent helps on show in their dashboard, schedule and calendar feed; agents who can't see a client aren't offered in the Schedule window; the agent colours in the calendar's Whose picker and the colour bar on bookings; a booking's end time (an end before the start is corrected, the end is in the emails, the invite never ends where it starts); Outlook busy times on the calendar; the Admin > Mail mailbox test through Microsoft Graph; our cost never appearing in the products API.
- No change to how ITFlow works.

## 26.10.170 - 2026-10-27
- Checks that QuickBooks Online keeps ITFlow's hands off its invoices everywhere money moves: charging a saved card, refunding, the guest pay link, paying from the client portal (also at checkout, for an invoice that went to QuickBooks after it was picked), the nightly payment reminders and autopay (they skip invoices sent to QuickBooks or entered there by hand), and the dashboard's Needs attention counts by service board and without project tickets.
- No change to how ITFlow works.

## 26.10.169 - 2026-10-27
- More checks that our parts of ITFlow's pages and functions really work: Microsoft 365 mail sign-in and Admin > Mail with our app, Outlook busy times on the calendar, booking emails without the invite for agents whose Outlook is synced, development mode keeping the mail parser, AI triage, log forwarding and custom actions off, service boards by role on the client overview, dashboard and search, "the 2nd Tuesday" rules on the client overview and dashboard (and after moving recurring tickets' next run in bulk), the notification switches, the NinjaOne and MSP Align buttons in an asset's window, and the QuickBooks lock on deleting a client through the API.
- No change to how ITFlow works.

## 26.10.168 - 2026-10-27
- Fixed: in a recurring ticket or calendar entry, choosing "On the 15th" (the same date each month) again after a weekday rule like "the third Wednesday" jumped straight back to the weekday rule.
- New checks that a part of ours on ITFlow's pages is really there and working: quote and product pictures (kept, copied, removed with their line, quote, product or client), the Procurement and Billing menus and a project's Purchase orders card, parts returned to the shelf when a client is deleted, service board tags, Escalate, the role form's boards and the calendar's To schedule list, the portal ending other sign-ins after a password or two-step change, the version and release notes on Admin > Update, the modern look's settings and sign-in screens, the cron warning, helper techs (moves, the old lead's invite cancelled, portal replies copied), projects moving tickets in and out, and every remaining way to change an invoice waiting in a QuickBooks batch.
- Two earlier QuickBooks checks ("mark sent" and "email") were not really testing anything - they now do.
- No change to how ITFlow works apart from the fix above.

## 26.10.167 - 2026-10-27
- Hook proof (scripts/mit_hook_proof.php, for the test server): switches off one of our hooks in ITFlow's code at a time on a copy of the test install and runs that feature's tests, to find hooks no test would notice going. First results: quote pricing and the remembered Tickets list filters have hooks without a test - tests come next.
- scripts/mit_test_copy.sh makes or refreshes side-by-side copies of the test install for checks like this. No change to how ITFlow works.

## 26.10.166 - 2026-10-27
- Feature map (MIT_FEATURES.md): every feature of ours with the tests that prove it, what it takes for granted about ITFlow, and what it uses of ITFlow's code (functions, tables and columns, the ITFlow files carrying its hooks, page elements its scripts use) - worked out from the code and checked on every verify run.
- Early-warning report for ITFlow updates (scripts/mit_upstream_impact.php): before anything is merged, it says which of our features an ITFlow update touches and how - functions we call that changed, columns we use, hooked files that changed or won't merge, page elements that are gone, ITFlow adding something we already do, and new ITFlow columns named like ours (the "Duplicate column" that stuck beta on Oct 25). Run on the Oct 25 update, it names the product cost clash, ITFlow's reimbursements, stock tracking and markup.

## 26.10.165 - 2026-10-26
- Emails: the company logo now travels inside each email instead of being linked from the server, so it shows in every mail app - it showed as a broken image wherever the reader couldn't reach the ITFlow server (a test server, one behind a VPN or without HTTPS) or images from the web were blocked. Calendar invitations keep the link (they can't carry the image and still open as a meeting).
- Purchase order PDFs find the logo by its file, so it is there when a PO is emailed from a scheduled job too.
- "Ticket resolved" (your own wording) and "Resolve - no response" emails in ITFlow's new email layout: no more double greeting - ITFlow greets each person by name, so a "Hi [First Name]," line at the top of yours is left out (watchers were greeted with the contact's name); single line breaks are kept ("Thanks," and your name on two lines); the no-response email's ticket details now say Resolved (they showed the status before).

## 26.10.164 - 2026-10-26
- ITFlow's latest updates merged in (upstream develop, database 3.4.7 -> 3.4.8): each ticket reply now shows whether it was emailed and who to, with each email's state from the mail queue (sent, waiting, failed and why); after sending, the confirmation says how many people it went to. Also ITFlow's security sweep (API and client-limited agents), pickers that close when you click into the reply box, and response-only standard SLAs in Get started.
- Replies sent through our "To" line and "Resolve - no response" notes get the same "Email reply" label and list of who it went to as ITFlow's own sends.
- New checks: the reply's "emailed to" list inside our ticket layout, the To list closing on a click into the reply box, the resolved email keeping our wording with ITFlow's record, and taking a ticket off an invoice that is in QuickBooks staying refused.

## 26.10.163 - 2026-10-26
- The one-line installer now asks whether to install local AI for the AI helper's search (Ollama on the server; default no, shows the server's memory). `--local-ai` / `--no-local-ai` answer it ahead for unattended installs. Existing servers: `bash /var/www/itflow/scripts/install_local_ai.sh` as before.

## 26.10.162 - 2026-10-26
- AI helper, local embeddings: fixed meaning search never catching up on a CPU-only server. It sent 64 passages at a time and gave up after a minute - a CPU does about one a second, so every try failed and the count stayed at 0. A model on the server now gets 4 at a time with up to 3 minutes each, in a background worker (so ITFlow's other scheduled jobs, like sending mail, aren't held up). The first full pass takes a few hours; the AI helper page shows roughly how long is left.
- A question waits at most 10 seconds for meaning search while the server is busy, then answers from keyword search.
- The AI helper page now shows the last error when meaning search isn't catching up, instead of the count just staying put.
- `install_local_ai.sh` runs Ollama at a lower priority than the web server and database, so ITFlow stays quick while it works - run it again once to pick that up.

## 26.10.161 - 2026-10-26
- AI helper with local embeddings: nomic-embed-text now gets the labels it was trained with ("search_document:" before your tickets and documents, "search_query:" before a question), so meaning search finds closer matches. The library re-does its passages once by itself over the next runs - free, on your server. Other embeddings models (OpenAI's) are not changed.
- `install_local_ai.sh` shows just Ollama's version number (while the service was still starting it printed Ollama's start-up notice there instead).

## 26.10.160 - 2026-10-26
- `scripts/install_local_ai.sh` can be run directly (it was missing its "executable" mark - `bash scripts/install_local_ai.sh` worked before too).

## 26.10.159 - 2026-10-26
- AI helper: meaning search can run on the ITFlow server itself - free, and nothing leaves the server. Install it once from a root shell: `sudo bash /var/www/itflow/scripts/install_local_ai.sh` (Ollama with the nomic-embed-text model, about 1 GB of memory, no GPU), then Admin > Integrations > AI helper > **Use this server**. The library re-does its passages with it over the next runs; **Switch off** goes back to what you had before.
- New installs can add it with `install.sh --local-ai`.
- The AI helper's keyword search now checks itself every 5 minutes (was hourly) and repairs its index - after the database stops uncleanly (a crash, a power cut) it could find nothing, even new tickets, until repaired.

## 26.10.158 - 2026-10-26
- Ask AI no longer flashes a dark panel across the top of the screen on every page. The panel now starts hidden and only appears when you press Ask AI.
- Name your AI helper: Admin > Integrations > AI helper > **Name** (for example "Bob") makes the top bar's button and the panel say "Ask Bob", the panel says "Bob is looking through past tickets and documents...", write-ups say "Drafted by Bob", and the AI is told its name. Leave it empty for "Ask AI".

## 26.10.157 - 2026-10-26
- AI helper: **your documents now reach the answers.** With thousands of ticket passages in the library, a matching document was often crowded out of the few passages the AI gets. Up to 3 places are now kept for documents that match the question (by words or by meaning), documents rank ahead of a ticket that matches as well, and the AI is told to prefer your written documentation over old tickets.
- Admin > Integrations > AI helper shows documents as "N of M" - how many of ITFlow's documents are in the library.
- An archived document (or ticket) leaves the library on the next run - archiving didn't change its updated time, so it stayed in before.
- The library checks its keyword index once an hour and rebuilds it if it has stopped finding passages (seen on the test server after the database stopped uncleanly - searches then only worked by meaning).

## 26.10.156 - 2026-10-26
- AI helper, part 3: **Write up** in the Ask AI panel turns a conversation into a document. It opens ITFlow's own New Document form filled in by AI - a title, a one-line summary and Symptoms / Cause / Resolution steps - written from the conversation and the full tickets and documents its answers used. Check it, change what you like, then Create document; nothing is kept until you do.
- It goes with the ticket's client by default (and the ticket's history notes it was written up); pick another client, or your own company for a general how-to without client names. Changing the client keeps the draft, with "Redraft for this client" if you want it rewritten.
- The same password wall: only what you can open is used, passwords are taken out of everything sent, and anything password-like the AI writes is taken out of the draft too.

## 26.10.155 - 2026-10-26
- AI helper, part 2: **Ask AI** in the top bar. Ask about a problem and get an answer drawn from your team's past tickets and documents, with numbered sources that link to each ticket or document it used. Follow-up questions keep the conversation; earlier conversations are listed (and can be deleted), and each answer has a thumbs up / down.
- On a ticket page, "About this ticket" sends that ticket along with the question, so you can ask "what should I try next?".
- Each technician only gets passages from clients they can open, and only sees their own conversations. Passwords stay out: the question, the ticket and the answer all go through the password filter, and the AI is told never to write one out.
- Admin > Integrations > AI helper: a monthly token limit for the helper (answers and meaning search), this month's tokens, and the last 30 days' questions and thumbs up / down. Answers use ITFlow's AI model for Tickets (or General).

## 26.10.154 - 2026-10-26
- AI helper: the password filter no longer throws away ordinary notes that only talk about passwords ("the user needs a password for the copier", "password reset for Bob", "Outlook keeps prompting for a password"). A sentence is taken out only when it gives one - "password is ...", "PIN: ...", "set the password to ...", "the NAS password purplemonkey" - or has a password-like word next to the password. Product names, versions, error and KB numbers, file names and e-mail addresses are no longer mistaken for passwords.
- "Passwords taken out" has a "What?" link on each ticket: it shows an admin exactly what was taken out and why, to check it was a real password (shown only there, never sent to the AI).
- The library reads every ticket again with the new filter over the next runs - passages that come out the same keep their meaning-search data, so this costs next to nothing.

## 26.10.153 - 2026-10-26
- AI helper, part 1: a library of your resolved tickets and documents for the coming AI helper to answer from (Admin > Integrations > AI helper - off until switched on). It keeps itself up to date every 5 minutes: resolved and closed tickets go in with their replies (internal notes too, unless switched off), reopened, archived or deleted ones come out, and a ticket moved to another client follows. Searches only ever return clients the agent can open, and need the role's Use AI and Support permissions.
- Search by keyword, and by meaning too once an embeddings model is set (OpenAI, Gemini, Mistral or a local Ollama through ITFlow's AI Providers) - "documents won't come out of the printer" finds the ticket that said "Print Spooler stuck". The admin page has a test search with links to each ticket or document found.
- Passwords stay out, as a hard wall: the helper never reads the password vault or any other secret. Passwords, keys and the sentences that give them are taken out of tickets and documents before anything is kept or sent (talk like "forgot their password" stays useful), and the admin page lists the tickets and documents that had any, so they can be moved into the vault. A build check fails if any file of the helper ever names the vault or another secret, and a test plants decoy passwords everywhere and proves none reach the library, a search or the AI provider.

## 26.10.152 - 2026-10-26
- Full functional test of every feature after the ITFlow merge (each area used end to end on its own copy of the test install, with the data underneath checked). Fixes from it:
- Tickets: a warning about a note's time (for example "today is on an approved timesheet") now shows beside "Reply added" - it was overwritten. The "Assigned to you" bell notification follows the Admin > Notifications switch on New ticket, Edit ticket and bulk assign too. Names with an apostrophe show without a backslash in no-response emails, internal-note notices and our admin logs. "Resolve - no response" also emails the watchers when the contact has no address. Customer Thermometer no longer surveys a ticket that was merged into another. The SLA picker refuses an SLA on a project ticket with a reason instead of seeming to set it. Moving a ticket to another client keeps its notes' time on timesheets (ITFlow turns the public notes internal).
- Scheduling: who is emailed for a booking is remembered, so moving or cancelling it later emails the same people. Dispatch checks a booking (agent, access to the client, open ticket) before saving the dialog's changes, so a refused booking changes nothing. Bookings that started the day before the calendar's range (overnight or long ones) now show and count as clashes, helpers' too. A helper made lead gets the ticket's own invite even right after a helper invite. The booking address falls back to the contact's location.
- Timesheets: changing back to an earlier time zone no longer pushes the rest of that day's ticket time onto the next day. With approval off, a trip or expense paid personally can't be dated into a pay period payroll already paid. Turned-off module pages no longer warn in the error log.
- Procurement: converting a quote that has two lines with the same name now sends the right line to procurement. Taking a stock part off a ticket (or changing / deleting the ticket) puts back only what was really taken - a part added before the product kept a stock count no longer adds stock.
- Checks: 23 new smoke test files and 26 scenario checks from the test (tickets, boards, scheduling, Dispatch, timesheets / payroll, quotes, procurement, QuickBooks, usage billing).

## 26.10.151 - 2026-10-26
- Timesheets: short paid rest breaks are now part of the hours people log - nothing is added on top, and they no longer make 8 logged hours count as overtime. Days already approved keep what they were approved with. The "Paid breaks" minutes setting in Admin > Timesheets (and per person) is gone.
- Timesheets: every day now asks "I could not take a rest break this day", not only California days. On California rules it still owes an hour of rest premium; otherwise it is a record, shown on the day ("Rest break missed") and in the payroll detail export.

## 26.10.150 - 2026-10-26
- Deep dive of timesheets / payroll, projects / procurement and invoices / QuickBooks against ITFlow 26.11.
- Procurement: a quote line ticked "Send to procurement" for a stock-tracked product now converts even with none on the shelf, and takes no stock (ITFlow refused the whole quote before). Receiving puts back only stock the invoice still holds, so a cancelled invoice is no longer counted back twice. Partly received lines keep their product; quantities keep decimals.
- Procurement: a "to order" part whose order was cancelled is no longer billable, and a received part can be taken off a ticket. Items waiting for a cancelled or deleted invoice are cancelled by the daily tidy. An item can't be raised past its invoice line, and PO edits update the item. A ticket moved to another client drops the old client's project and asset from its parts. Changing only a part's price writes no stock moves. "Record vendor bill" goes through ITFlow's own expense rules (an account is required) and links the PO's received stock to the bill.
- Projects: finished project tickets show under Closed and All, and project tickets under Mine, on the Tickets page.
- QuickBooks: taking an invoice out with "leave it in QuickBooks" keeps it sent and marks it "Already in QuickBooks", so it is not sent there a second time. Each send first looks for an invoice an earlier try already made. Payments coming back are added as new payments, and a reconciled or deposited payment is never changed or deleted - a warning shows instead. Taking an invoice out waits for a running payment sync. A card payment taken in ITFlow on a batched invoice now warns to record it in QuickBooks too, and the portal's pay page refuses batched invoices. Invoices marked "Already in QuickBooks" get no ITFlow reminders or late fees. Emailing a batched invoice stays blocked after a Disconnect. Invoices in another currency are refused with a reason. Tax before or after the discount follows ITFlow's setting. Old unpaid invoices keep syncing after a year.
- Usage billing: a line already billed by ITFlow's seat count can't also be a usage line.
- Timesheets: time logged while today is on an approved timesheet is no longer silently lost - the note is saved without it and the agent is told. People who left still show with their final ticket time, trips and expenses. Their unaccounted time stops after they leave. Their last period is paid and accrued when approval is off.
- Timesheets: a charge code with hours on approved timesheets can't change kind or paid. The pay period can't change while timesheets wait for approval. Expenses paid personally follow the same day locks as trips. A failed payroll close is retried. Closure days changed in ITFlow's Admin > SLA now update open timesheets. Day saves wait for a running submit or approval. The API can't delete a client whose ticket time is on a submitted timesheet. Turning a note internal is checked like a time change. Ticket subjects of clients you can't see are hidden in the mileage and purchases lists. Paid break codes show in the day total and are not paid on top on California days. The payroll detail CSV has a "Not clocked" row, so it adds up.
- Checks: new scenario checks (`tests/scenarios`, run by `scripts/mit_verify.sh`). The hook check ignores the install's own config.php.

## 26.10.149 - 2026-10-26
- Timesheets team list: the columns now add up to Total. For people on California rules, Total is the start / end times they typed, so ticket time and code hours outside those times (or on a day with no times typed) now show in a "Not clocked" column and are taken off. Before, they were left in Billable / Lost but not in Total, so the row didn't add up and Billable % could go over 100%.
- Admin & work also counts paid breaks and clocked time that is on no code, which were in Total without a column.
- Billable % is now out of every hour on the sheet, so it never goes over 100%. The same applies to the summary line, the person's timesheet and the payroll report.
- Payroll report: "Not on a code" and "Not clocked" columns for California people. Someone with ticket time but no clocked times is no longer left out.

## 26.10.148 - 2026-10-26
- Calendar: bookings in the "7 days" view show their full detail again (time, who, ticket, client), as in Week - they were cut to one line.
- Calendar: the calendar is taller - it fills the screen down to the Left behind list, which shows one row of tickets (scroll it for more) with its hint in the header line.

## 26.10.147 - 2026-10-26
- Calendar: new "7 days" view beside Week - seven days in a row starting on any day, and the arrows move it one day at a time. Step it so Sunday and Monday sit side by side and a booking can be dragged across the weekend without changing weeks. It is remembered like the other views.
- Calendar: the Left behind list now sits under the calendar, as wide as it, with its tickets side by side - the calendar gets a little shorter while there are any, so you can drag one up onto a day without scrolling. With nothing left behind it is a single line.

## 26.10.146 - 2026-10-26
- Our cron jobs now wait quietly (shown as Stopped) in the minutes after an install or a restore, before our database updates have run, instead of failing with "Table 'mit_settings' doesn't exist". The daily Consistency Check fails if our updates still haven't run.

## 26.10.145 - 2026-10-26
- The stock-ITFlow portability check now tells our own columns apart from ones neither ITFlow nor our updates made (added by hand or by another tool) - such a required column is reported as "Unknown column" and also breaks ITFlow's own forms today.

## 26.10.144 - 2026-10-26
- New daily Consistency Check (Admin > Maintenance > Cron): checks that our data still agrees with ITFlow's own records - payroll payments against their timesheets and expenses, QuickBooks batches against ITFlow payments, billed ticket parts, usage-billed invoice lines, boards, Outlook links, database updates. When something disagrees the job fails, so Cron Watch emails the admins with what it found. Read only - it changes nothing.
- For updates: a hook check that fails when an ITFlow update drops one of our hooks into its files, and one command (scripts/mit_verify.sh) that runs every check - syntax, hooks, consistency, stock-ITFlow portability and the smoke tests - before anything is promoted.

## 26.10.143 - 2026-10-26
- Mileage and purchases, checked end to end against ITFlow's own trips, expenses and pay-back screens. The timesheet, the payroll report and approval now all work from one list, so what the report says is owed is exactly what approval marks paid.
- Fix: something already paid back in ITFlow (Trips > Pay Mileage, Expenses > To reimburse) was still counted in the payroll total and could be paid twice. It now shows as "Paid back in ITFlow" (struck through on the timesheet, in its own "Paid in ITFlow" column on the report) and is left out of Reimburse.
- Expenses an accountant enters in Expenses as paid personally by a tech now go on that tech's timesheet and payroll too (before, approval marked them paid without them ever being in the report).
- Fix: an approver who can't see every client (or the hourly job, with approval off) paid only part of a period. Approval now pays all of it.
- Approving is refused, with a clear message, when there is something to pay but no "Payroll pays from account" or mileage rate - instead of half-paying it. Reopening is refused when the payroll payment is on a reconciled statement, and now removes only what approval made (a mileage expense an accountant made stays).
- ITFlow now refuses to change, delete or undo a trip, expense or reimbursement that payroll paid (reopen the timesheet instead), and to add, move or change own-vehicle trips on a day of a submitted or approved timesheet.
- One mileage rate: saving it in Admin > Timesheets also sets ITFlow's "Paid back a mile" - without it, Log a trip has no "In their own vehicle" switch, so trips were never paid. The page warns while it or the payroll account is missing.
- With approval off, each ended period is paid through payroll once (it re-ran every hour).
- Labels match ITFlow's: "Trips > To pay back", "Expenses > To reimburse"; the timesheet box is "Mileage and purchases"; a purchase's expense reads "Paid by <name>" (not "Reimbursed to") until it is paid; the Trips & purchases box counts every line; mileage logged on a ticket is listed once there and can be changed from it.
- Purchases always become ITFlow expenses when the timesheet is approved (the category is optional now - "Don't record them" left them unpaid).

## 26.10.142 - 2026-10-25
- Tickets: trips and purchases share one box, "Trips & purchases" (ITFlow's Trips box) - with "Add a purchase" beside "Log a trip". The separate Reimbursements box is gone when nothing has been bought, and shows on its own only on a ticket without a Trips box.

## 26.10.141 - 2026-10-25
- Mileage and purchases a tech paid for themselves now go on payroll (Admin > Timesheets > Reimbursements, "Mileage and purchases are paid back: With payroll" - the default; "Through ITFlow" keeps the old way). The payroll report has the dollar amounts (Mileage, Purchases, Reimburse) to type into your payroll.
- Approving a timesheet marks that period's mileage (own-vehicle trips) and purchases paid through payroll, so they no longer wait in Trips > To pay back or Expenses > Reimburse; reopening the timesheet puts them back. Each entry says "Goes to payroll" or "Paid through payroll <date>".
- New: "Add a purchase" in the ticket's ⋮ menu, beside ITFlow's "Log a trip".
- Fix: Admin > Timesheets didn't save the reimbursement category and account while ITFlow's mileage rate was set.

## 26.10.140 - 2026-10-25
- Full check after the ITFlow 26.11 merge: every addition reviewed against the new code, and every page and window opened as nine different users (admin, technician, accountant, view-only, client-limited and more) plus the client portal on a computer and a phone - about 3,900 pages with no errors. Fixes:
- Fix: ITFlow's new "View portal as them" on a contact signed you out of ITFlow.
- Fix: invoices in a QuickBooks batch could still get payments from ITFlow's new bank-statement import, lines from Unbilled Time, or new prices from Products > Update prices.
- Fix: procurement now follows ITFlow's own stock tracking - only products set to track stock move stock, through ITFlow's stock history; a quote line ordered for the client no longer leaves the shelf count short; received assets show on the invoice's Hardware box.
- Fix: usage-billed and ticket-parts invoices work tax out with ITFlow's new tax rules (multi-part rates, discount before tax).
- Fix: the ticket page layout knew nothing of ITFlow's new Fill-ins and Trips boxes and the AI suggestions banner, which could push the conversation above the reply box.
- Fix: email replies now also go to client contacts who asked ITFlow for every update, and each person is greeted by their own name.
- Fix: changing a calendar entry's agents, or moving it on Dispatch, now needs the same rights as ITFlow's Edit event; moving a ticket to another client from Dispatch takes its trips along.
- Fix: no double "Ticket Scheduled" email to a contact who asked for every update; the guest page's "Add to calendar" keeps the booking's real length.
- Paying people back: through ITFlow only (your choice). Mileage waits in Trips > To pay back and purchases in Expenses > Reimburse; the payroll report shows them as "Paid back in ITFlow" (not payroll money), each entry says where it is (Waiting in Trips, Waiting in Expenses > Reimburse, Paid back on a date), and driving is logged with ITFlow's own "Log a trip" on the ticket - those trips still count on the timesheet and in the report.
- Development mode now also stops ITFlow's new log forwarding (so a test copy can't send to production's log server) and its AI triage of new tickets (which would use production's AI key).
- The quote profit box shows one-time and monthly / quarterly / yearly lines separately; "send to procurement" lists one-time lines only.
- Admin > Roles explains what each level of Procurement, Timesheets and Dispatch allows; Admin > Modules and Company say what changed when only our settings changed; the mileage rate field follows ITFlow's rate.
- Faster: database update M041 adds indexes for a count ITFlow 26.11 runs on every page and for the audit log's filters (measured on a 50,000-ticket copy: Unbilled Time 241 to 118 ms, Audit logs 1.5 to 1.2 s, most pages 10-40% quicker).

## 26.10.139 - 2026-10-25
- Fix: on MariaDB 11.8 (Debian 13) the dashboard, Products and quote pages were blank after the ITFlow 26.11 merge ("Illegal mix of collations"). Some of ITFlow's tables (quote_items, recurring_invoice_items, task_approvals, asset_tags) had been created with the server's own collation instead of ITFlow's utf8mb4_general_ci, and ITFlow's new "lines at an old price" count joins them with the others. The database updater now converts any such table to ITFlow's collation each time it runs (tables with a deliberate binary column are left and logged). Run `php scripts/update_cli.php --update_db` once to fix an install now.

## 26.10.138 - 2026-10-25
- Ticket page: a long subject no longer squeezes the buttons beside it - Resolve, its "no response" arrow and the ⋮ menu stay on one line and the subject wraps instead (they used to stack, with Resolve on two lines).
- Quotes: our cost, Price by (markup / margin / set price) and % are back on the quote's add-a-line row (ITFlow 26.11's new quote page had them only in the Edit Line window). The price is worked out as you type, the profit shows under the row, and picking a product fills in its cost. Staff only - customers never see them.

## 26.10.137 - 2026-10-25
- Fix: updating with scripts/update_cli.php (or the Update page) from before 26.10.135 stopped at ITFlow's database update 2.9.4 ("Duplicate column name 'product_cost'"), leaving pages blank - the updater ran with the code from before the download, which did not have our step yet. The step now lives in its own file that the updater loads itself. An install stuck at 2.9.3 is put right by running `php scripts/update_cli.php --update_db`.

## 26.10.136 - 2026-10-25
- Fix: Admin > Update's check stopped with "Data too long for column 'config_update_pending_commits'" when many commits with long descriptions were waiting (the 26.11 merge brought 99). It now keeps the newest 100, each description cut to 200 characters.

## 26.10.135 - 2026-10-25
- ITFlow's latest work (its 26.11 public beta, database 3.4.7) merged in. New from ITFlow: contracts (SLA, rates and terms for a client, prepaid hours), one shared page for invoices, quotes and recurring invoices with lines edited in place and a new PDF look, products with cost, vendor and stock tracking, trips paid back for mileage and expenses paid personally, bank statement import and account reconciling, rebuilt settings pages, ticket statuses, payment methods and providers, custom links and AI providers, portal invites and self sign-up, ticket emails that carry the conversation, a "Get started" guide for new installs, and a security sweep.
- Products: cost and vendor are now ITFlow's own fields - your values were copied over by the update. The product window keeps our picture; its own markup % setting is gone (quote lines start with the company default).
- Quotes: our cost, markup / margin and picture for a line are in its Edit window (⋮ > Edit) on the new page; staff see the cost under the line. Quote PDFs keep the pictures.
- Reimbursements are paid back through ITFlow: mileage logged on a ticket waits under Trips > To pay back (at ITFlow's mileage rate), and approved purchases wait under Expenses > Reimburse as paid personally. An entry already paid back can no longer be changed.
- QuickBooks locks, usage billing, procurement, ticket emails (resolved wording, no response, helpers' copies, booking emails) and notification switches work on ITFlow's rebuilt pages.

## 26.10.134 - 2026-10-25
- Company Details has a second logo, "Logo for ITFlow's screens": the side menu and the sign-in page show it, while the company logo stays on quotes, invoices, purchase orders and their PDFs. Leave it empty to use the company logo everywhere, as before.
- New switch "No light tile behind the logo" (Company Details): the side menu and sign-in page show the logo without the white box behind it, for a logo drawn for a dark background.

## 26.10.133 - 2026-10-25
- MSP Align takes the place of "Needs attention": on a client's overview (for clients MSP Align has) and on the dashboard. Switch it off on Admin > Integrations > MSP Align to get ITFlow's Needs attention back.
- The client overview's MSP Align section has a Past SLA tile: the client's open tickets past SLA, opening ITFlow's ticket list.
- The dashboard shows MSP Align across your clients: open tickets past SLA (following the dashboard's board), clients at risk with the average health score, devices to act on, and meetings in the next 7 days.

## 26.10.132 - 2026-10-25
- MSP Align: the client overview's quick links include Backups, opening the client's backup review in MSP Align (after Compliance).

## 26.10.131 - 2026-10-25
- New: MSP Align, read only (Admin > Integrations > MSP Align). Type its address and an API key made in MSP Align under Settings > API (read scopes only). ITFlow then copies from MSP Align every hour, or on "Sync now". It only ever reads, so it can't change anything in MSP Align.
- Clients, assets and licenses are matched by the ITFlow ids MSP Align already keeps, so there is nothing to map. If linked clients have different names in the two programs, the admin page lists them, in case MSP Align was filled from another ITFlow.
- Client overview: a new MSP Align section with the health score and band, alignment score, devices to act on, and the next meeting. It has quick links to the client's MSP Align Overview, Roadmap, Budget, Devices, Licenses, Compliance, Alignment, Meetings and Reports pages.
- On the client's other pages, the client header has a small "MSP Align" link.
- Assets: the asset list shows MSP Align's lifecycle status (Replace now, OS unsupported, Out of warranty, Healthy …), with warranty and replacement dates on hover. The asset page and window have an "MSP Align" button showing the status.
- Licenses list: each license MSP Align has shows its renewal or contract-end date and its yearly cost, linking to the client's licenses in MSP Align.
- Database update M039 (three new tables).
- Smoke tests: the portal-on-a-phone test now signs in from its own empty browser. It had signed in on top of the admin's shared test session, which signed the admin out for any test after it.

## 26.10.130 - 2026-10-25
- QuickBooks Online: invoices you entered in QuickBooks by hand can be marked "Already in QuickBooks", so they stop waiting for approval or a batch. You can mark them in three places:
  - the QuickBooks strip on the invoice;
  - Billing > Invoice Approvals: tick them, then "Already in QuickBooks";
  - Billing > QuickBooks Batches, under "Add to batch".
- A marked invoice leaves the approval and batch lists and side-menu counts, can't be approved or batched, and shows "QBO (by hand)" in the invoice list.
- A marked invoice isn't linked to the QuickBooks invoice, so ITFlow doesn't bring back its payments. Record them in ITFlow as usual.
- Invoice Approvals has a new "Already in QuickBooks" tab. From there, or with Undo on the invoice, you can put an invoice back in the queue.
- Database update M038 (a new table, `mit_qbo_manual`).

## 26.10.129 - 2026-10-25
- Customer happiness (the responses page opened from the dashboard and client cards) has a client picker beside its heading to switch clients, or go back to All Clients. It lists the clients with survey responses. The heading now says "last 12 months" to match its button.
- A client's overview still shows its 3 newest survey comments, and when there are more it adds an "All N comments" link to that client's responses for the last 12 months. The comments shown are from those 12 months too, like the score above them.

## 26.10.128 - 2026-10-24
- Full check of the whole build: every agent, admin, account, report, guest, client portal and sign-in page opened as an administrator and as a technician, on a desktop and on a phone. No PHP errors or browser errors, and no failed requests apart from the ones fixed below. The full smoke suite and the portability check pass.
- The customer's quote and invoice pages (the links in emails) no longer ask for the logo folder when no company logo is set. That request was refused and logged as an error on every view.
- The client portal's lists (assets, invoices, statement, activity, all tickets ...) scroll sideways inside their box on a phone. Before, a wide table made the whole page wider than the screen.
- The customer's invoice page and the portal's invoice pages no longer log PHP warnings when Stripe is not set up.
- The smoke tests' last check also fails when the server refused a file a page asked for, which is how the logo problem above had gone unnoticed.
- Smoke tests: Dispatch workload no longer skips when the admin is on a service board, the note-times timesheet test no longer skips on a Sunday, and the ticket SLA pick waits for its page reload (it failed now and then). New test for the portal on a phone.
- Admin > Integrations > Customer Thermometer's survey list and the Customer reviews list scroll sideways on a phone instead of making the whole page wider than the screen.

## 26.10.127 - 2026-10-24
- Admin > Settings > Notifications has new rows, with app, tech email and client email switches. All are on to start, so nothing changes until you untick one:
  - Ticket scheduled, moved or cancelled: who is emailed, set separately for remote and onsite visits. Choices are the assigned tech, the ticket contact, the watchers, the site's contact (the location's contact), the client's primary contact, and extra addresses such as a front desk. These are only defaults: the Schedule window and Dispatch's schedule dialog show them as ticks you can change for one booking. Switching a booking between Remote and Onsite switches the ticks to that visit's defaults. Cancellations go to the same people as the booking's type of visit.
  - Ticket or recurring ticket assigned to a tech: the bell notice and the email.
  - Ticket landed on or moved to a service board: the bell notice and the email to board members.
  - Copies of the client's replies to additional techs.
  - Purchase order waiting for approval: the bell notice and the email.
  - Timesheet notices: the bell notice and the email.
- A line at the bottom says where the other notification settings live.

## 26.10.126 - 2026-10-24
- Tickets: Resolve now has a small arrow beside it with "Resolve - no response...", for a client who never answered after several tries. It opens your standard message filled in for the ticket (first name, ticket number, subject...), which you can change before it goes. Sending puts it on the ticket as a public note, emails it to the contact and watchers in place of the usual "Ticket resolved" email, and resolves the ticket. It then closes on its own as usual, and a reply from the client before that reopens it.
- No Customer Thermometer survey is sent for a ticket resolved this way. If it is reopened and later resolved normally, it is surveyed as usual.
- The standard message is set under Admin > Settings > Ticket ("Messages when resolving"), with placeholders [First Name], [Contact], [Client], [Ticket], [Subject], [Agent] and [Date].
- The usual "Ticket resolved" email can now be worded your own way on the same card. It starts as ITFlow's wording and adds [Status], [Ticket Link] (view or re-open) and [Note] (what the agent wrote when resolving, left out when nothing was). Empty the box to go back to ITFlow's email.

## 26.10.125 - 2026-10-23
- Tickets list: with tickets ticked, the Bulk Action, Reset, List and Kanban buttons stay one line high. Reset, List and Kanban show as icons only (hover for the name), and on a narrower screen the buttons move to their own line on the right instead of covering the filters.

## 26.10.124 - 2026-10-23
- Modern look: tick boxes and round option buttons have a darker border, so they are easy to see on white and on shaded rows (light and dark mode). They turn the accent colour when the mouse is over them.

## 26.10.123 - 2026-10-23
- Modern look: lists are easier to read row by row. There is a thin line between rows and the alternate-row shading is a little stronger, in light and dark mode. This covers the Tickets list and every other table.

## 26.10.122 - 2026-10-23
- NinjaOne: when the safety brake stops a sync, the run's report is kept. It lists each asset the sync wanted to make and why it matched none you already have: no asset in the client has the device's NinjaOne ID or serial number. Assets with the same name are shown with the serial and NinjaOne ID they carry instead. The report also has a table by organization.
- NinjaOne: new "Preview" button. It works out what a sync would make, update or leave alone, and writes nothing.
- NinjaOne: each device is counted once, even if NinjaOne returns it on two pages.

## 26.10.121 - 2026-10-23
- NinjaOne: "Run sync now" no longer locks you out of ITFlow while it runs. Your other pages and tabs keep working, because the sync stops holding your session. The QuickBooks "Sync now", usage connector "Run now" and Customer Thermometer "Run now" buttons got the same fix.
- NinjaOne: warranties are looked up only for devices in mapped organizations, so a sync with only a few organizations mapped is much quicker. Before, it looked up up to 150 devices a run, mapped or not.
- NinjaOne: organizations not mapped yet are a note on the sync report (with the list folded away), not a "Needs attention" error. Mapping a few to start with is normal.

## 26.10.120 - 2026-10-23
- Admin > Settings > Company Details has "The logo shows the company name". When it's on, the side menu shows the logo on its own, across the room the name took, instead of the logo with the company name beside it. Off (the default) keeps both.
- Fixed: uploading a company logo when there wasn't one before tried to delete the logo folder (a warning in the log, nothing lost).

## 26.10.119 - 2026-10-23
- Calendar: in month view the agent's first name no longer pushes a booking's title off its one-line item; the agent's colour dot and the hover text say who. In the list view the agent's dot now comes before their name.
- Checked the whole calendar with one item from every source (scheduled tickets, helpers, project bookings and dates, service reviews, recurring tickets, renewals, invoices due, Outlook busy times, holidays, entries on three calendars, including a repeating one) in every view, for Everyone, one agent, a client's calendar and a technician. Also checked each item's window, moving and resizing, and the subscription feeds. Everything else was working.

## 26.10.118 - 2026-10-23
- Calendar entries, clearer: in New / Edit Event, "Assigned to" sits beside the title where "Calendar" was. The Calendar picker shows only when there is more than one calendar; with one, entries go on it without asking.
- An entry's quick look lists its agents only under "Assigned to". Contacts and email addresses are under "Invited", which is left out when there are none.

## 26.10.117 - 2026-10-23
- Calendar and Dispatch: the agent's colour on service and project bookings is a solid bar down the left edge instead of slanted stripes.
- Calendar: the assigned agent's first name shows beside the time on bookings and entries ("Chris +1" when an entry has more agents; full names show when you hover). In a narrow column it moves under the time.

## 26.10.116 - 2026-10-22
- Calendar and Dispatch: booked service tickets have their own colour with a bar down the left in the assigned agent's colour; project bookings get the same bar instead of a dot. They still follow Whose (one agent, or Everyone). Set the colour under Admin > Settings > Ticket > Calendar.
- In month view and the list, where an item is a line rather than a block, the agent still shows as a dot.
- Calendar entries are drawn in their assigned agent's colour; the calendar's colour is kept for entries with nobody on them.

## 26.10.115 - 2026-10-22
- Calendar entries are assigned to agents. New Event has "Assigned to" under the title; contacts and email addresses are under "Invite".
- An entry made while looking at an agent's calendar (Whose) starts assigned to that agent.
- Entries show their agent's colour dot and name on the calendar and on Dispatch. Once an entry is assigned to others, it no longer sits on the calendar of the person who made it.
- An entry's quick look has "Assigned to", to hand it to someone else without opening the full form.
- On Dispatch's day view, a one-off entry can be dragged to another time or to another agent's column, which hands it over. Repeating entries still move from Edit.
- An agent taken off an entry who had been sent the invitation gets the cancellation. A new agent gets the invitation when others on the entry already have it. People who already have the invitation get the new time.

## 26.10.114 - 2026-10-22
- Timesheets: ticket entries in a day's panel can be fixed in place - click an entry's times to change its start and end (Enter saves, Esc cancels). An overlapping entry offers "Start it at ..., after the one before" (same length). The note on the ticket changes too, and its time worked follows the new times. Days on a submitted, approved or closed timesheet stay locked, as on the ticket. When someone else fixes your entries, you get a notification.

## 26.10.113 - 2026-10-22
- Admins can set their own employment (hourly / salary / contractor) in Account > Preferences, under Timesheet - Admin > Users doesn't edit your own account. The change is written to the audit log.

## 26.10.112 - 2026-10-22
- Customer Thermometer: a satisfaction survey goes out for each ticket resolved on the service boards you pick, from the start date you pick (older tickets are never sent). Each carries the tech's name, the ticket number and its subject. Set up in Admin > Integrations > Customer Thermometer.
- Responses come back every 15 minutes: "Customer happiness" (Gold + Green share, with the four counts) on the dashboard and each client's overview, a list of every response with its comment, and a line in the ticket's history.
- In development mode surveys go to the test inbox.

## 26.10.111 - 2026-10-22
- Admin > Backup: big backups restore again - they were unpacked in the server's temporary folder, which on newer Debian is a small memory disk ("Could not extract the archive: No error"). They now unpack next to the backups.
- A restore that fails part way still leaves the backup list right and the database up to date.
- New servers keep PHP's temporary files on disk (the installer); DEPLOYMENT.md has the two commands for a server installed before.

## 26.10.110 - 2026-10-22
- Admin > Backup: backups up to 5 GB can be uploaded to restore - the page sends the file in pieces with a progress bar (keep the page open), so the server's upload limit no longer matters.
- Before an upload or a restore, free disk space is checked (a restore needs about three times the backup's size).
- Each restore's result is kept and shown on Admin > Backup - a big restore carries on even if the page stops waiting, and you see afterwards how it went.

## 26.10.109 - 2026-10-22
- Development mode: integrations sync into the dev server but nothing done there goes back - NinjaOne, Bitwarden and Ingram Micro are still read, Outlook busy times still come in, and nothing is created, changed or deleted in them, even from a button pressed by hand. Mail sent to the test inbox still goes out.
- Development mode: QuickBooks Online and invoice batching work with an Intuit sandbox company connected on the dev server (production's connection from the backup is never used or revoked); QuickBooks' invoice emails go to the test inbox.

## 26.10.108 - 2026-10-22
- Admin > Backup: restore a backup on a running system - the Restore button on a stored backup, or upload a backup .zip (also one from another server, with its key). You see what is in it first, and confirm with your password and by typing RESTORE.
- Before anything changes, a Full backup of the system as it is now is made and kept as "Before restore" - restore that to undo. Afterwards the database updates run and everyone signs in again. Do it when nobody is working; it takes a minute or more.
- A backup from stock ITFlow (v26.08 or newer) can be restored the same way - type that server's backup key in the Restore window. ITFlow's own database updates now run after a restore from Admin > Backup too (an older backup was left on its old database version).
- Admin > Backup > Development mode, for a copy of production on a test server: every email goes to a test inbox (the subject says who it was for), the mailbox is not read, Outlook sync, QuickBooks Online, Stripe, custom actions and the Microsoft 365 certificate renewal are off, and a red DEVELOPMENT badge shows in the top bar. NinjaOne, Bitwarden and Ingram Micro are still read. Kept in config.php, so restoring production's backup doesn't switch it off.

## 26.10.107 - 2026-10-22
- Procurement: the Receiving number in the side menu counts the items still to arrive (it counted purchase orders, so a PO with two items showed 1).

## 26.10.106 - 2026-10-21
- Ticket page: Board, SLA and Category in the Details box are drop-downs now, like Status and Priority - pick and it is saved, no window. Changing the SLA reloads the page so the clock shows the new targets. Escalating to another board (with a reason) is still in the ⋮ menu.

## 26.10.105 - 2026-10-21
- New "Dispatch" permission in Admin > Roles (database update M035). View sees the Dispatch board, queue, Workload and This week, marked "View only" - nothing can be dragged, booked or assigned there. Edit books, moves, assigns and merges (with Support edit, as before).
- On the update every role that had Support edit gets Dispatch Edit, so nobody loses the board. Then set Technician to View, and make a Dispatcher role (Client View, Support Edit, Dispatch Edit).

## 26.10.104 - 2026-10-21
- Notes only: approving your own timesheet with Full Timesheets access stays allowed (by choice). No program changes.

## 26.10.103 - 2026-10-21
Roles check - every feature tried against ITFlow's roles (admin, Technician, Accountant, and test roles with no access, view only, full but not admin, and limited to one client):
- Agents are picked, handed or told about tickets only when their role can work tickets: round-robin skips them ("their role cannot work tickets"), board notices, the internal note Notify list, Additional agents and Dispatch's agent columns leave them out, and their emailed replies are treated like a stranger's.
- Service boards by role now also apply to the calendar's To schedule and Left behind lists, the client's ticket tiles and overview counts, and Dispatch's "other tickets of this contact". Dispatch's Schedule window no longer moves a ticket off a board the agent can't see.
- Procurement: receiving makes assets and ticket notes only for someone with Support edit, and adds stock only with Sales edit. A ticket moved to another client takes its parts still to order or receive with it. PO approval requests go only to approvers who can open the PO. Send to procurement from an invoice needs Sales access; invoice numbers link only for Sales.
- QuickBooks batch totals count only clients you can see. The portal's saved-card payment checks the invoice is yours before anything else.
- Timesheets: the person picker lists only people you may open (it showed everyone). An approver can be any agent, even one who keeps no timesheet. Whoever may remove a reimbursement may also change it. When someone else changes your hours you get a notification.

## 26.10.102 - 2026-10-21
- Service boards by role: Admin > Roles > Edit has a "Service boards" section - leave "All boards" on, or pick the boards that role's agents see (e.g. technicians don't see Sales). Admin roles always see every board.
- A board a role can't see is left out of its Tickets list and kanban, the board switcher and counts, the dashboard, Dispatch, the calendar, global search and the client overview. Tickets assigned to them, ones they help on and ones they escalated still show; a direct link still opens the ticket.
- New Ticket offers only the role's boards; Escalate still offers every board. Admin > Settings > Boards shows which roles see each board.

## 26.10.101 - 2026-10-21
Audit of the QuickBooks, usage billing and connector releases (four reviewers; every finding checked against the code):
- QuickBooks: an invoice in a batch (sent or still waiting) takes no payments in ITFlow - agent, bulk, nightly autopay, client portal and guest pay links (before, autopay could charge a card for an invoice QuickBooks was also collecting). Sending refuses an invoice paid, cancelled or archived since it was batched.
- QuickBooks: an invoice voided in QuickBooks is no longer read as "paid in full" (it is flagged to take out). "Leave in QuickBooks" keeps payments already brought back. A send that timed out after QuickBooks saved the invoice is not made twice. Payment checks and batch send / delete / take-out can't run over each other.
- QuickBooks: connecting a different company (e.g. sandbox, then production) is refused while invoices are in batches, and clears the old mappings otherwise. The sign-in is renewed before it lapses even with nothing to check. Items inside a QuickBooks category and inactive customers are matched. The email call uses the content type Intuit asks for.
- QuickBooks: overdue reminders and late fees stop only for invoices in batches (others carry on); Mark Sent and deleting a client are refused while invoices are in batches; batch delete / rename need access to all its clients; receiving a PO no longer makes an approved invoice "changed"; the invoice strip also locks the notes, line order and Mark Sent.
- Usage billing: a deleted or archived tag is no longer counted as 0 (the line shows "No count"); "tag:" usage names are kept for tag counts; last month's quantity is what the last invoice still standing billed (hand edits count, cancelled ones don't); the Usage Review count includes invoices changed since approval; an error setting quantities still leaves the invoice a Draft.
- Connectors: NinjaOne counts only while its sync has run in the last 2 days (a stopped sync no longer bills 0); servers include VMware / Hyper-V hosts, `ninjaone:devices` = workstations + servers, new `ninjaone:all` for everything. Ingram part numbers with unusual characters are counted and kept consistently; paging and customer filtering are checked; the API address must be public https and a new address needs the password and key typed again. One connector failing no longer stops the others; runs can't overlap.


Usage connectors (database update M033) - Admin > Integrations > Usage connectors, run daily with the Usage Counts job or Run now:
- NinjaOne: workstations, servers and all devices per client (from what the NinjaOne sync saw in the last 7 days) - usage names `ninjaone:workstations`, `ninjaone:servers`, `ninjaone:devices`.
- Bitwarden: each client organization linked with its own API key (the Provider portal has no API; the key is tested before it is kept, and stored encrypted) - `bitwarden:users` (members not revoked, as Bitwarden bills) and `bitwarden:confirmed`. US or EU region.
- Ingram Micro Cloud Marketplace (Xvantage): your API login, read customers, link them to clients (or match by name) - each product on a customer's active subscriptions is counted as `ingram:<part number>` with its name; a product that ends counts 0.
- A recurring invoice's usage line now offers the usage names already reported for the client (e.g. "Microsoft 365 Business Basic") to pick from.
- Parallels RAS stays a contact tag (e.g. "RAS user").


Usage billing (database update M032):
- A recurring invoice's lines can be billed by a count instead of a fixed quantity (its new Usage billing card): typed each month, reported through the API, or the client's contacts carrying a tag (e.g. "Billable user"). A minimum can be set per line.
- Counts are kept with their date and source. Other systems report them with `POST /api/v1/mit_usage/create.php` (ITFlow API key, JSON: client_id, metric, quantity, as_of); `GET /api/v1/mit_usage/read.php` lists the usage names to report. Tag counts are recorded daily (cron job "Usage Counts"). The client's overview has a Usage card with the latest counts and a box to type one.
- Snapshot day (Admin > Settings > Invoices > Usage billing, default the 1st): when a recurring invoice is made, each usage line's quantity becomes the last count on or before the snapshot day, totals are worked out again, and the invoice stays a Draft whatever auto-send says.
- Billing > Usage Review: per snapshot, last month's and this month's quantity, the change and flags (over 20% by default, a count older than 7 days before the snapshot, no count, the minimum used). Change a quantity with a reason (kept in the invoice history) and approve - approved invoices go into QuickBooks batches as before.

## 26.10.98 - 2026-10-21
QuickBooks Online, first release (database update M031):
- Admin > Integrations > QuickBooks Online: connect a company through Intuit's sign-in (an Intuit developer app's client ID and secret), choose how tax is sent (US: taxable / non-taxable lines and one tax code per invoice), the item for lines with no match, the ITFlow account payments from QuickBooks go to, and whether QuickBooks emails new batches. Customers, Items and Tax codes tabs map ITFlow clients, products and taxes to QuickBooks (or match by name; missing customers can be made in QuickBooks).
- Billing > Invoice Approvals: every invoice is approved before it can go to QuickBooks. A change after approval (lines, amounts, dates, client) shows "Changed since approval" and needs approving again. Approve from the list (many at once) or from the strip on the invoice.
- Billing > QuickBooks Batches: tick approved invoices into a new or open batch, then Send - each becomes a QuickBooks invoice with ITFlow's number, a Draft becomes Sent, and QuickBooks emails it to the client's billing contacts (else the primary). Failed ones keep the reason and are sent again with the batch.
- An invoice in a batch is locked in ITFlow (edits, lines, cancel, delete, adding it to from tickets / parts / the API are refused). Taking it out unlocks it; one already in QuickBooks is voided there (refused while it has payments) or left there, and goes back to Draft for approval.
- Payments made in QuickBooks come back every hour (cron job "QuickBooks Online Payments", or "Check payments now"): one ITFlow payment per invoice follows what was paid there, so Partial / Paid, balances and the portal stay right. ITFlow won't take payments for an invoice in QuickBooks, and the synced payment can't be changed by hand.
- While connected, QuickBooks sends the invoices: ITFlow's invoice emails, overdue reminders, late fees and recurring invoices' auto-send stop (recurring invoices are made as Drafts to approve).
- Fix: ITFlow's Create invoice form logged a PHP warning (recurring discount not sent).

## 26.10.97 - 2026-10-21
Performance review (measured on a copy grown to 50,000 tickets, 300,000 replies and 300,000 log entries):
- New database indexes (update M030) for the open-ticket counts, date ranges, ticket numbers, attachments, client activity, last sign-ins and invoice counts. Admin > Users went from 0.8 s to 0.01 s, the dashboard from 0.5 s to 0.3 s, Dispatch's queues from 0.13 s to 0.02 s; most other pages are 30-60% quicker on a busy system.
- Dispatch's "This week" card reads a quarter of what it did.

## 26.10.96 - 2026-10-21
Full test pass (every page and pop-up window as admin, a restricted tech and an accountant; every background job; restore into stock ITFlow) - small fixes:
- Invoices, quotes and recurring invoices no longer ask for a missing company logo when none is set.
- Two PHP warnings removed (portal password reset with an unknown link, account changes opened without a referring page).

## 26.10.95 - 2026-10-21
Code review of ITFlow's own code - fixes:
- Security: credential 2FA codes can no longer be reached through a share link by agents without credential access, and shared 2FA codes stop once a one-time link is used; "Require MFA" is now enforced on every page; an existing MFA can't be replaced without turning it off first; the portal password reset no longer emails anyone for an empty or unknown link and is rate-limited; saving a card in the portal only accepts the checkout the person started; bulk email needs edit rights and a configured From address; read-only and wrong-client gaps closed (revenues, transfers, contact links, export list).
- Money: the agent "Pay with saved card" can no longer charge twice and charges the balance; Paid / Partial invoices follow changes to their total; converting a quote twice no longer makes two invoices; bulk payments round correctly and skip Non-Billable invoices; recurring invoices set to send automatically become Sent even when no email goes out, so autopay and reminders run; autopay never charges an invoice twice in a run; online payment respects the Stripe on/off switch and threshold, and small balances can be paid; portal saved cards work on part-paid invoices.
- Tickets: replying to a Resolved ticket with Open really reopens it (and its SLA); editing a ticket keeps a hand-picked SLA and no longer re-sends breach alerts; "Mark all complete" leaves tasks waiting for approval; merged replies keep their attachments; very long email subjects become tickets; accented text can't break the ticket history; portal close / resolve follow the same rules as the agent side.
- Quotes: expired quotes can't be accepted.
- Smaller: guest ticket avatars, shared-file download names, API key log names, date filters, expense refunds and receipts, portal document authors.

## 26.10.94 - 2026-10-21
Code review of all our additions - fixes:
- Timesheets: an overnight California shift on a clock-change night (Nov 1 / Mar 14) no longer gains or loses an hour each time it is saved; overnight note times the same.
- Timesheets: approving a period now stores its overtime, double time, meal / rest premiums and California status, so later changes to settings or someone's pay type no longer change periods already paid.
- Timesheets: editing an old ticket note no longer moves its time to another day; archiving a note, or deleting a ticket or client, with time on a submitted timesheet is refused; note times follow the auto-lock and can't be in the future.
- Timesheets: after a pay-period change, the older period's days stay locked and its stored figures are left alone; changes after a California signature ask for a new signature; holidays no longer fill submitted sheets; submit / take back can't race an approval; the timesheet page is much quicker.
- Boards: a board name with an apostrophe no longer breaks moving, escalating or New Ticket; names like O'Brien show without a backslash.
- Projects: closed project tickets keep their SLA results (only open ones are changed).
- Additional agents: helpers who can't see a ticket's client stop getting its emails and are taken off when the ticket moves client; a helper made lead gets the booking invite.
- Dispatch: booking cancels the old lead's invite only after the reassign works; the Schedule dialog checks everything before saving; "This week" and the auto-assign sweep are much lighter.
- Procurement: long part names no longer leave a half-made invoice (billing is all or nothing); received stock can't be counted twice when its invoice line is later deleted; quote lines keep their product, so "Send to procurement" picks hardware and the vendor; Create PO reports a failure; Bill parts shows only to people who can use it; better asset-type guesses.
- Microsoft 365: the calendar app gets the sign-in permissions Outlook connections ask for (an "Update permissions" button for existing apps); secrets are moved to the new key daily.
- NinjaOne: a device whose asset could not be made is tried again next run; unknown status shows as unknown; the "Offline in NinjaOne" client tile works.
- Mail: an agent replying to a ticket email is filed as their internal note without reopening the ticket.
- Signing in as another account in the same browser no longer bounces back to sign-in.
- Speed: side-menu counts are kept for a minute; fewer queries on the ticket page and Tickets list; new indexes for timesheets (database update M029).

## 26.10.93 - 2026-10-21
- Time fields: clicking into one no longer fills it - only the clock icon puts in the time now. Typing the hour and minutes fills in AM / PM to match the time now (type A or P to pick the other); date-and-time fields the same once the date and time are typed.
- Ticket notes: the Start / End boxes are wider, so times like 09:59 PM are no longer cut off.

## 26.10.92 - 2026-10-21
- Time fields everywhere (ticket notes, timesheets, Dispatch, calendar events, scheduling): the clock icon now puts in the time now instead of opening the scroll list. An empty time field starts from now when you click into it, so typing just the hour and minutes keeps the right AM / PM (and today's date on date-and-time fields); click in and leave without typing and it stays empty.

## 26.10.91 - 2026-10-21
- Pay type (Hourly / Salaried / Contractor) is now set in Admin > Users > Edit user, as "Employment" (also on New user). Admin > Timesheets > People shows it with a link there.

## 26.10.90 - 2026-10-20
- Ticket note box tidied: the timer and Date worked / Start - End sit together in one strip at the top ("From the timer" or "Typed by you" under it), then Status and the Add note button on one line below it - the button no longer wraps.

## 26.10.89 - 2026-10-20
- Ticket notes now record when the work was done: Date worked, Start and End sit under the time worked in the reply box. They follow the timer (ending now) until you type them; typing them sets the length. A note with time can't be sent without them, and they show on the note ("Tue Oct 20, 9:10 - 9:40 AM"). Edit reply has them too - change only the length and the start moves.
- Timesheets count ticket time on the day it was worked, not the day the note was posted. The day panel lists each ticket entry with its times, and warns when two overlap or (on California / time-clock days) when one falls outside your clocked times.
- Timesheets: a new Contractor pay type - no overtime and never under the California rules (even if switched on for them); they still keep a timesheet. The People list shows who is on California rules.
- Timesheets: automatic lost time now shows as a row with the charge codes in the day panel, going down as you add time, so it is clear what the day is charged with.

## 26.10.88 - 2026-10-20
- Dispatch Week view: the agent names stay on the left while the days scroll sideways, and each day is kept to a set width - long titles are cut short (hover for the whole title) instead of stretching one day across the screen.

## 26.10.87 - 2026-10-20
- Dispatch: each agent's column (Day and Week) now also shows the rest of their day - calendar meetings and events they organise or are invited to, closure days (holidays) and their Outlook busy times - so tickets can be booked around them. Only tickets can be moved there; click a meeting to open it.
- Dispatch: bookings show the onsite (car) or remote (headset) icon, as on the calendar page, with where / who underneath in the Day view.
- Booking a ticket over an agent's meeting now warns about the clash, like overlapping tickets and Outlook appointments already did.

## 26.10.86 - 2026-10-20
- Dispatch: a third queue tab, "Left behind" - every agent's open tickets booked on a day that has gone, oldest first, with the day they were booked. Drag one onto an agent and time to book it again.

## 26.10.85 - 2026-10-20
- Calendar: a "Left behind" list under To schedule - open tickets booked on a day that has gone without being done or moved on. Drag one onto the calendar to book it again (it keeps its length), or click it for a quick look; its old booking is outlined in red on the calendar.
- Calendar: To schedule and Left behind both follow whose calendar you are viewing - on "Everyone", To schedule now lists everyone's unbooked tickets (with each agent's name) instead of only yours.

## 26.10.84 - 2026-10-20
- Tickets: the List / Board buttons are now List / Kanban, and the kanban view's first tab is "Active" (was "On the board") - so "board" on the Tickets page only means a service board (Service Desk, Tier 1 ...).

## 26.10.83 - 2026-10-20
- Service boards, part 2 - round-robin: a board can hand its new tickets to its members in turn (Admin > Settings > Boards > Edit > Auto-assign). It skips anyone left out of the turn, on leave today (timesheets), Out of office in Outlook right now, who can't see the client, or who already holds the board's limit of open tickets. Tickets that arrive after working hours wait for the day to start. Only tickets placed on the board after it is turned on are handed out - never the ones already waiting.
- Dashboard: a Board picker beside the greeting (remembered) - Needs attention, Open tickets by tech and the Opened and resolved chart follow it - and a "Your boards" strip with each of your boards' open, unassigned and past-SLA tickets.
- New report, Board Performance (Reports > Service Desk): for each board, new tickets, moved in, escalated on, resolved, the typical first reply and time to resolve, SLAs met and what is open now; where escalations go; and each agent on one board. Exports to CSV.
- Reports: the Export button is visible again with the modern look.

## 26.10.82 - 2026-10-20
- Service boards: tickets now sit on a board - Service Desk (where new tickets land), Tier 1, Tier 2, Sysadmin and Sales to start with - separate from their category. Admin > Settings > Boards adds, edits, orders and archives boards and picks each board's members (and who of them gets told about new and moved tickets).
- Routing: new tickets go on a board by the address the email was sent to, then by client, then by category, else the default board - set under Admin > Settings > Boards > Routing. "Place open tickets by category" moves today's open tickets to their category's board once.
- Tickets: a board switcher above the list (with open counts, remembered like your other list settings) and the board on each row. New Ticket has a Board choice (Automatic follows the routing rules).
- Ticket page: a Board line (click to move it) and "Escalate to another board" in the ⋮ menu - a reason is required and kept as an internal note, the ticket is unassigned by default, and the board's members are told.
- Dispatch: pick All boards, My boards (the default when you are on one) or a single board - the queue, Workload and This week follow it; queue cards show their board, the Schedule dialog can move a ticket to another board, and "Only the board's members" shows just that board's agents. The Dispatch count in the menu counts your own boards.

## 26.10.81 - 2026-10-20
- Admin > Settings > Theme: the colour names now show properly even where the browser kept an old copy of ITFlow's stylesheet (no refresh needed with the modern look).

## 26.10.80 - 2026-10-20
- Modern look follows the company theme colour again (Admin > Settings > Theme): the menu's current page, buttons, tabs, links and a line along the top bar take the colour - with dark text on yellow, and very dark colours lifted in dark mode so they still show.
- Admin > Settings > Theme: the colour names under each preview were squeezed to a letter or two per line - fixed.

## 26.10.79 - 2026-10-20
- Modern look: the Financial boxes on a client's overview (Balance, Paid this year, Recurring, Not yet invoiced, Terms) are readable again - label, amount on one line and the note under it.

## 26.10.78 - 2026-10-20
- Quotes, invoices and recurring invoices look like a document: a white sheet with the buttons in a strip above it, a bold blue QUOTE / INVOICE title, the number and dates in a neat box, the customer in a card with a blue edge, line items with a tinted heading, the add-a-line row set apart, a softer "Our cost" column and the Total in a blue band.
- The broken "Company logo" picture on quotes and invoices is hidden when no logo is uploaded.

## 26.10.77 - 2026-10-20
- New sign-in screen: a dark navy background with soft blue glows, a faint grid and network lines, and a white rounded sign-in box (also the client portal's password reset). An uploaded company logo sits on a white plate so it still shows.

## 26.10.76 - 2026-10-20
- Modern look: the "Needs attention" boxes on the dashboard and client overview, and a client's count tiles, are now compact one-line tiles (icon, label, number on the right) in even columns - about a third of the height.

## 26.10.75 - 2026-10-20
- Modern look, part 2: it now works in Dark mode too (dark navy panels, same blue).
- A client's Assets, Licenses and Tickets pages open with count tiles - warranty expired or ending, devices over 5 years old, offline in NinjaOne, licenses expired or renewing, open / overdue / unassigned tickets, closed in the last 30 days and time logged this month. Click a tile to see the list it counts.
- The client header shows the primary contact, phone, email and website.
- Charts use the same softer colours.

## 26.10.74 - 2026-10-20
- New modern look: a slate side menu with a blue pill on the page you're on, a white top bar, soft grey rounded panels, count tiles with pastel icons, tinted status pills and the Inter font. On for everyone; go back to ITFlow's look under Account > Preferences > Look > Classic. It's light only - the Dark theme keeps ITFlow's dark look.

## 26.10.73 - 2026-10-20
- Security: changing a password (yourself, an admin, or the "reset all passwords" button) or turning MFA on or off now signs that person out everywhere else on their next click - also client portal logins.
- API: send the key in an `X-API-Key` header (or `Authorization: Bearer`); keys in the address (`?api_key=`) are refused, since they end up in server logs. Update n8n and any scripts that used the address.
- Security headers on every page (no MIME sniffing, a same-site referrer, no framing by other sites, HTTPS remembered), and files opened straight from uploads can't run scripts.
- Outlook calendars can get their own calendar-only Microsoft app (Admin > Settings > Mail, one Global Admin sign-in): staff Outlook sign-ins then can't reach their mail. Everyone who connected Outlook reconnects once. You're warned when the Outlook account isn't your ITFlow email.
- Client portal: sign-ins end when the client or contact is archived or the portal is switched off; Microsoft sign-in only from the client's own Microsoft 365 organization; paying with a saved card can't charge twice.
- Emails from someone who isn't a contact, watcher or agent but quote a ticket number are kept as an internal note without reopening the ticket or adding their attachments; bounces no longer get an automatic "ticket closed" reply.
- Moving a ticket to another client takes off the old client's watchers and remembered email recipients.
- Schedule clashes for clients you can't see show as "Another booking"; the Schedule window only offers agents who can see the client.
- Trips need Financial edit access, and trips made by reimbursements are changed on the ticket; moving expenses to another client checks their current client too.
- The last admin role can't lose admin; the AI summary is cleaned before it's shown; the API keeps an asset's or contact's links within its own client.
- Fixes: the API reply endpoint (closed tickets, bad statuses), API limits and the software lookup; lists no longer error on page 0 or an unknown sort; a code of 000000 now works for MFA; guest feedback; quote accept / decline email links; opening the site address while signed in to the portal; tickets with your client's asset only from the portal.
- Reimbursements: amounts are checked properly and receipts are limited to 20 MB; the old Microsoft certificate is taken off the apps after a renewal.

## 26.10.72 - 2026-10-20
- Security: a link in an emailed ticket could load another website's page into ITFlow and run it as the agent who clicked it - pop-ups now only open ITFlow's own pages, and ticket text can't carry the pop-up marker.
- With Microsoft 365 (or Google) mail, portal "Forgot password?", payment receipts, quote accept / decline emails, new-user emails, share-link emails and the "your account was changed" security emails were silently skipped - they are sent again.
- Microsoft 365 mail reading no longer stops when about 200 unprocessed messages pile up in the inbox, and a failed mailbox read (or a mail server refusing the connection) now shows as a failed job, so cron alerts report it.
- Client portal: only the primary contact can give someone a portal login or change a login's email or sign-in method (another contact could take over a billing contact's login); files on internal notes can no longer be downloaded from the portal; attachments on closed tickets download again.
- Installer: setup runs before the site goes live (the setup page was briefly open to the internet); "behind a reverse proxy" mode keeps secure cookies and sees each visitor's real address (one proxy address could lock everyone out).
- Autopay now charges invoices that are partly paid.
- Reimbursed purchases: changing or removing one after a reopen updates or removes its expense; with timesheet approval off they are recorded as expenses once the period settles.
- Two people (or a double click) approving a timesheet, recording a vendor bill or putting the same items on a PO at once can no longer double up.
- NinjaOne: an asset you delete in ITFlow is no longer made again by the next sync (it is reported instead); a device whose asset is under another client keeps its link; an unknown online status no longer shows as Online.
- Outlook: events of bookings older than 30 days are no longer removed from techs' calendars.
- Cron alerts also report a job that has never run, and a Microsoft 365 certificate that failed to renew or runs out within 14 days.
- Purchase order numbers are now unique on every install (duplicates are renumbered, noted in the PO's history).
- API client delete puts unbilled parts back in stock and removes the client's files and quote images.
- Restoring an older backup runs ITFlow's database updates before ours.
- Scheduling: picking a new tech who can't see the client is refused, and the old tech's invite is only withdrawn once the new one has the ticket.
- Emails from our nightly jobs no longer show a backslash in names with an apostrophe.

## 26.10.71 - 2026-10-20
- Timesheets: changing someone's time zone now counts from that moment - or, if they have a submitted or approved timesheet that ends later, from the day after it - so ticket time already on a timesheet stays where it was (it could be counted twice or dropped before). Every change is logged with who made it.
- Timesheets (California rules): a block that starts and ends at the same time, or blocks typed out of order, are refused with a message instead of being saved as 24 hours or as the next morning. At most 12 blocks a day.
- Timesheets: time put on the default code for "Not on a code" stops at that code's daily limit.
- On a split-shift day the day row no longer says "no meal" when the time off between shifts counts as the meal break.

## 26.10.70 - 2026-10-20
- Timesheets (California rules): Admin > Timesheets > Settings has "Time not on a code goes on" - pick a charge code (e.g. Admin) and the hours worked that are not on ticket time or a code count on it, instead of showing as "Not on a code". The day shows it as "<code> (not on a code)"; the payroll report counts it under that code. Approved timesheets keep the code they were approved with.

## 26.10.69 - 2026-10-19
- Timesheets (California rules): work times are now blocks - Start and End - with "Add another block" for as many as a day needs. Between blocks, pick a meal break or "off between shifts" for a split shift; the day shows the meal and the time off separately. Weekends and holidays take times like any other day.
- Timesheets: time zones for remote people - set one on Admin > Timesheets > People, or yourself under Account > Preferences. Their timesheet's "today", days still to come and the day their ticket time falls on follow their own clock; the timesheet shows the zone.

## 26.10.68 - 2026-10-19
- Timesheets: a Holidays tab under Admin > Timesheets - add, edit (date and name) and remove holidays a year at a time, or add the US holidays for a year. They are the same closure days as Admin > SLA.
- Changing a holiday puts open timesheets right straight away (hours move with it, renamed, or come off); submitted and approved timesheets are left as they are.
- Holidays show on the calendar too, all day in red, under a new Holidays tick box.

## 26.10.67 - 2026-10-19
- Fix: the Notify and To lists on the reply box close when you click into the note editor (it is its own frame, so the click was not seen and the list stayed open).

## 26.10.66 - 2026-10-19
- Fix: a running ticket timer now stops when the note is saved. ITFlow reset it a moment after the button was clicked, which was missed when the page moved on quickly, so the timer kept running.
- After a note the timer stays at 0, even with timer auto-start on; it starts again the next time the ticket is opened.
- An email reply that is not sent (nobody in To) keeps its timer.

## 26.10.65 - 2026-10-19
- Internal notes: a "Notify" line to ping techs about the note - they get a bell notification and an email with the note and a link to the ticket. A reply to that email from their own address is added to the ticket as an internal note.

## 26.10.64 - 2026-10-19
- Email reply: who it goes to is now one "To" line - names as chips (no email addresses for people in ITFlow), type to find a contact, watcher or someone on our team, or type a new address.

## 26.10.63 - 2026-10-19
- Version numbers: our build is ITFlow's release + an iteration, shown in the admin footer and on Admin > Update.
- Release notes for every update so far (this list), shown under Admin > Update.

## 26.10.62 - 2026-10-19
- Tickets: pick who an email reply goes to (M021)

## 26.10.61 - 2026-10-19
- Dispatch: edit the ticket title in the Schedule dialog

## 26.10.60 - 2026-10-19
- Ticket page: Read tick on the description keeps it folded away

## 26.10.59 - 2026-10-19
- Calendar: project ticket bookings follow the Projects tick box

## 26.10.58 - 2026-10-19
- Project tickets kept apart: off the Tickets board, no SLA, own calendar color

## 26.10.57 - 2026-10-18
- NinjaOne page: header and tabs like the other admin pages

## 26.10.56 - 2026-10-18
- NinjaOne moves to Admin > Integrations

## 26.10.55 - 2026-10-18
- CLAUDE.md: notes for merging ITFlow 26.11 (product column clash, overlaps)
- NinjaOne RMM: device sync to assets (replaces the n8n workflow), org mapping with n8n import, NinjaOne buttons with live status on tickets and assets (M019)

## 26.10.54 - 2026-10-18
- Timesheets: who is behind with Remind buttons, Send back on the team list, send-back emails

## 26.10.53 - 2026-10-18
- Security review fixes; end-to-end smoke tests for our features

## 26.10.52 - 2026-10-18
- Dispatch: This week dashboard - inbound vs closed, SLA results, assigned vs closed by agent

## 26.10.51 - 2026-10-18
- Dispatch: Workload view of each tech's open tickets, SLA and booked hours

## 26.10.50 - 2026-10-18
- Our scripts load with their file time on the address, so browsers pick up updates

## 26.10.49 - 2026-10-18
- Ticket reply box starts open on Public note

## 26.10.48 - 2026-10-18
- Procurement settings: switch approval on or off, and choose who approves
- Procurement settings: drop 'Who can approve' - approvers come from roles
- Procurement only for roles with the Procurement permission
- Ticket Parts box for everyone on the ticket; the rest of Procurement stays with the role
- Unbilled Parts moves to Billing and follows the Sales permission

## 26.10.47 - 2026-10-18
- Procurement > Unbilled Parts: every ticket part not billed yet, in one place

## 26.10.46 - 2026-10-18
- Timesheet: the signing window could not be clicked

## 26.10.45 - 2026-10-18
- My timesheet: all time on tickets shows as one 'Ticket time'
- Timesheets: 'All ticket time' counts as billable (the new default)

## 26.10.44 - 2026-10-18
- Receiving: open the standard asset window for each new client asset
- Smoke test: look for a PO among all of them, not only open ones
- Receiving: 'Make client items assets' and 'Add stock items to stock' start unticked

## 26.10.43 - 2026-10-18
- Purchase orders: admins can approve their own; action links are buttons again

## 26.10.42 - 2026-10-17
- Timesheet page redesign: a week at a time, a row a day, a side panel that saves as you type

## 26.10.41 - 2026-10-17
- Timesheets: California non-exempt time records, meal premiums, CA overtime and signed attestation
- California timesheet rules apply from the day the update runs

## 26.10.40 - 2026-10-17
- Procurement: project picker follows the client and says why it is empty

## 26.10.39 - 2026-10-17
- Cron health: top-bar warning for admins, alert emails, health address for an uptime monitor

## 26.10.38 - 2026-10-17
- Add Playwright smoke tests (tests/smoke) for the test install

## 26.10.37 - 2026-10-17
- Tickets list remembers each agent's filters, with a Reset view button

## 26.10.36 - 2026-10-17
- Dispatch: set the ticket's status in the Schedule dialog
- Dispatch: show the contact's other open tickets, and merge them

## 26.10.35 - 2026-10-17
- Reimbursements: mileage and purchases logged on tickets, paid with payroll

## 26.10.34 - 2026-10-17
- Timesheets: lunch and paid breaks

## 26.10.33 - 2026-10-17
- Dispatch: check the ticket's details while scheduling it

## 26.10.32 - 2026-10-17
- Dispatch: keep every agent column's hours full height
- Dispatch: queue and board are the same height in day and week

## 26.10.31 - 2026-10-17
- Review of our additions: fixes, permissions, module switches, menus, docs

## 26.10.30 - 2026-10-17
- Dispatch board: tech columns by day, techs by week, and the queue

## 26.10.29 - 2026-10-17
- Timesheets: charge codes, pay-period timesheets with approval, payroll report
- Timesheet options: settings, people, code rules, overtime, reminders
- PTO and sick leave balances with configurable accrual

## 26.10.28 - 2026-10-17
- Procurement part 3: receiving extras, vendor bill as expense, order status

## 26.10.27 - 2026-10-17
- Procurement part 2: quote, invoice and ticket parts into procurement

## 26.10.26 - 2026-10-17
- Procurement part 1: items to order, purchase orders with approval, receiving

## 26.10.25 - 2026-10-17
- Ticket layout: column widths, a third column, half-width boxes

## 26.10.24 - 2026-10-17
- Tickets: customisable page layout - box order, column, start collapsed

## 26.10.23 - 2026-10-17
- Tickets: additional techs, each with the lead's time or their own
- Additional techs: a helper who becomes the lead stops being a helper

## 26.10.22 - 2026-10-17
- Calendar colour moves to Account > Preferences; dots in the Whose list

## 26.10.21 - 2026-10-17
- Quotes: add an image from a link on the add-item row too
- Quotes: line the quote page up - profit box under the totals

## 26.10.20 - 2026-10-17
- Quotes: our cost with markup / margin pricing, and an image per line

## 26.10.19 - 2026-10-16
- Repeat by weekday: "the third Wednesday", "the last Friday"

## 26.10.18 - 2026-10-16
- Cron and code interplay: fixes from a review of everything around our changes

## 26.10.17 - 2026-10-16
- Keep this build portable to stock ITFlow, and check it

## 26.10.16 - 2026-10-16
- Ticket timers in the top bar, next to the bell

## 26.10.15 - 2026-10-16
- Microsoft 365 mail and Outlook: fixes from a full review

## 26.10.14 - 2026-10-16
- Outlook busy times on the ITFlow calendar and in booking overlaps

## 26.10.13 - 2026-10-16
- Outlook calendar per tech: booked tickets show in each tech's Outlook

## 26.10.12 - 2026-10-16
- Microsoft 365: let a non-admin mailbox connect to ITFlow's own app

## 26.10.11 - 2026-10-16
- Microsoft 365: send and receive mail through Microsoft Graph

## 26.10.10 - 2026-10-16
- Microsoft 365: ITFlow creates its own app in the tenant

## 26.10.9 - 2026-10-16
- Calendar: show the Techs list (and your colour dot) even when there is only one tech

## 26.10.8 - 2026-10-16
- Calendar: each tech can pick their own calendar colour

## 26.10.7 - 2026-10-16
- Calendar: remember the view, whose calendar and ticked calendars on the agent's account (M002)
- Calendar settings: keep the ticked sources an object when empty; CLAUDE.md note

## 26.10.6 - 2026-10-16
- Add Mountaineer IT database update track (M001: ticket schedule end)
- Calendar: each tech's colour and calendar, book a block of time from the ticket
- Calendar: spacing above the Techs legend; CLAUDE.md records the DB update scheme and calendar hooks

## 26.10.5 - 2026-10-16
- Merged unreleased ITFlow 26.11 work (upstream develop) early, for the new ticket page.
- CLAUDE.md: note the early merge of upstream develop and hold production promotion until 26.11

## 26.10.4 - 2026-10-16
- Portal: stop contacts editing the primary contact or granting themselves billing access
- Security: saved-card client scope, date-filter XSS, API client checks
- API: stop ticket updates wiping the vendor ticket number
- Billing: recurring force/discount, recurring expense dates, payments, autopay
- Billing: contract rates, time rounding, time reports, quote due date, stock
- Fix broken features: guest payment errors, task rows, modules, setup, restore
- Installer: /etc/cron.d, upstream-style short options, --ssl none; drop welcome workflow

## 26.10.3 - 2026-10-15
- install.sh: fall back to su when runuser is not available

## 26.10.2 - 2026-10-15
- install.sh: set a full PATH so runuser/a2enmod are found after plain 'su'

## 26.10.1 - 2026-10-15
- Set up Mountaineer IT deployment: MountaineerIT as release branch
- CLAUDE.md: confirm with the user before every push or merge
- DEPLOYMENT.md: fix install steps and beta auto-update from review
- Add one-line Debian installer (scripts/install.sh)
- Docs: commit directly to develop; PRs only for develop -> MountaineerIT
