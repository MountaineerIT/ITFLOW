<div id="top"></div>

<div align="center">

<img src=".github/images/banner.svg" alt="ITFlow - Mountaineer IT build" width="100%">

[![Mountaineer IT build][build-shield]][changelog-url]
[![Last commit][commit-shield]][commit-url]
[![AGPL License][license-shield]][license-url]
[![Based on ITFlow][upstream-shield]][upstream-url]

<p>
  Mountaineer IT's build of <a href="https://github.com/itflow-org/itflow">ITFlow</a>, the open-source documentation, ticketing
  and accounting system for MSPs - with scheduling, dispatch, timesheets, procurement and integrations added.
</p>

<p>
  <a href="MIT_CHANGELOG.md"><strong>What's new</strong></a>
  &nbsp;·&nbsp;
  <a href="DEPLOYMENT.md">Install &amp; update</a>
  &nbsp;·&nbsp;
  <a href="MIT_FEATURES.md">Feature map</a>
  &nbsp;·&nbsp;
  <a href="MIT_API.md">API</a>
  &nbsp;·&nbsp;
  <a href="https://github.com/MountaineerIT/ITFLOW/issues">Report a bug</a>
  &nbsp;·&nbsp;
  <a href="#security">Security</a>
</p>

</div>

> [!NOTE]
> **This is not the official ITFlow.** It is an independent fork maintained by Mountaineer IT and is not made, supported or
> endorsed by the ITFlow project. For ITFlow itself - its docs, forum and support - go to [itflow.org](https://itflow.org).
> Please don't report problems with this build to the ITFlow team.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/images/dashboard-dark.webp">
  <img src=".github/images/dashboard.webp" alt="The dashboard - open tickets, boards, today's schedule and time logged this week">
</picture>

<sub>Screenshots use made-up demo data. Light or dark follows your GitHub theme.</sub>

## About

ITFlow keeps an MSP's client documentation, tickets, quotes, invoices and expenses in one self-hosted system. This build
follows ITFlow's releases and adds what we need to run our own service desk. Everything ITFlow does still works the same way;
our additions sit beside it and can be switched off.

Each version is ITFlow's release plus our own number (for example **26.12.8.1** = ITFlow 26.12.8, our 1st update on it). Admin >
Update shows both, with the release notes. This build is on ITFlow **26.12.8**.

Many features first built here are now part of ITFlow itself (from 26.12 on) - dispatch, extra techs on a ticket, booking end
times, purchasing, quick tickets and more. This build uses ITFlow's versions of those and keeps its own extras on top of them;
they are listed at the end of the next section.

## A look around

<table>
  <tr>
    <td width="50%" valign="top">
      <img src=".github/images/dispatch.webp" alt="Dispatch board - a column per tech for the day, the queue of tickets to book on the left">
      <p><b>Dispatch</b> - a column per tech; drag tickets from the queue onto someone's day, filter by service board, or switch to the week or workload view.</p>
    </td>
    <td width="50%" valign="top">
      <img src=".github/images/calendar.webp" alt="Calendar week view with everyone's bookings, each with its tech's colour bar">
      <p><b>Calendar</b> - everyone's bookings with start and end times, each tech's colour, onsite visits marked, and tickets still to schedule.</p>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src=".github/images/ticket.webp" alt="A ticket - details with its service board, schedule and the reply box with start and end times">
      <p><b>Tickets</b> - service boards, pickers in place, a page layout per tech, and start / end times on every note.</p>
    </td>
    <td width="50%" valign="top">
      <img src=".github/images/timesheet.webp" alt="A week of a timesheet - ticket time filled in, hours on charge codes">
      <p><b>Timesheets</b> - ticket time comes in on its own; charge codes, leave, approval and a payroll report.</p>
    </td>
  </tr>
</table>

<img src=".github/images/tickets.webp" alt="The tickets list with service boards, remembered views and quick filters">
<p align="center"><sub>The tickets list - service boards, remembered views and quick filters.</sub></p>

## What this build adds

**Tickets and service boards**
- Service boards (Service Desk, Tier 1, Tier 2 ...) with routing rules, round-robin assignment, escalation, visibility by role,
  and "quiet" boards (automatic alerts) kept off Dispatch and the dashboard counts
- Board, SLA and category changed in place on the ticket page; a customisable ticket page layout per tech
- Remembered list views on Tickets, booking emails chosen per booking (tech, contact, CCs, site contact, extra addresses)
- Dispatch extras on ITFlow's board: a service-board picker, and one Schedule window with the ticket's details, its assets and
  the contact's other open tickets - merge a duplicate there and then
- Outlook calendar sync per tech, with Outlook busy times (all-day events too) shown in ITFlow and counted as clashes
- Time on Internal tickets (no client) counted on timesheets and never billable; project tickets never take an SLA

**Time and payroll**
- Timesheets by pay period - ticket time filled in automatically, charge codes, approval, overtime and a payroll report
- California rules for non-exempt staff (meal and rest periods, premiums, daily overtime, signed attestation)
- Leave banks (PTO, sick) with accrual and carry-over; holidays; mileage and purchases paid back through payroll, with a warning
  wherever trips can't be paid back because no mileage rate is set

**Quotes, parts and billing**
- Quote pricing from cost (markup, margin or set price), a staff-only profit card, images on lines and products, and the full
  add-a-line row on invoices, quotes and recurring invoices
- Parts on tickets - from stock or ordered through ITFlow's purchasing - billed from To Bill on the same invoice as the ticket's
  time; PO lines put on a project at any time
- QuickBooks Online - invoice approval, batches sent to QuickBooks, payments brought back; each line goes to the income
  account of its category and follows a product's category when it changes, missing items are made, invoices are emailed to
  the client's billing contact, and terms go with every invoice (a client default that one invoice can change). Invoices in
  QuickBooks are locked in ITFlow, its API included
- Usage billing in ITFlow's own "Quantity from" - a recurring line billed by a count from NinjaOne, Bitwarden, Ingram Micro or
  the API; Users / Devices lines can leave out placeholders ("Not tagged ...", or not tagged at all)
- Contracts with unlimited support hours - every billable ticket covered by the monthly agreement (after hours too), shown as
  "Unlimited support hours" in the portal and on the contract the client signs
- Discounts as a percentage - a nonprofit's 20% off managed services, with products marked "Never discounted" left out; it
  follows recurring invoices by itself and posts to its own account in QuickBooks
- Minimum commits - one line tops an agreement up to its minimum (a $300 commit) and shrinks to $0.00 as seats and devices grow
- Client profitability extras in ITFlow's report: parts cost and break-even hours for flat monthly agreements

**Documentation and diagrams**
- Network maps, site maps and rack layouts drawn right inside ITFlow with the open-source draw.io editor, running from your own
  server - nothing you draw is sent to another site
- Diagrams in a client's Files (every save keeps the one before) and inside documents; they show as ordinary pictures in the
  portal, printouts and PDFs
- A network map built in one click from the client's assets - locations, networks and VLANs, devices with their model and IP, the
  cables recorded between them, and a page per rack
- Draw with AI - from a floor plan, fire escape map, photo, old diagram or site document; the result opens for you to check
  before anything is saved

**Integrations**
- Microsoft 365 - creates its own app with a certificate (renewed by itself) for mail, Outlook calendars and Sign in with Microsoft
- NinjaOne asset sync with live device status, MSP Align client health, Customer Thermometer surveys
- AI helper - asks questions of past tickets, documents and Knowledge Base articles and drafts write-ups (documents or Knowledge
  Base articles), with a hard wall around passwords and secrets

**API**
- Endpoints for our features: service boards, timesheets and payroll (read only), ticket parts and usage counts
- Our fields on ITFlow's reads: a ticket's board, percentage discounts and minimum commits, an invoice's QuickBooks state,
  contracts with unlimited hours. Details in [MIT_API.md](MIT_API.md).

**Running it**
- One-line Debian installer, restore from Admin > Backup (large backups too, also through a proxy or firewall that limits
  upload size) and development mode for test copies of production
- Cron health warnings, consistency checks, a modern look (optional), bug and idea reports from the top bar (switched on in
  Admin > Debug), and menu sections that fold away

**Now part of ITFlow** - first built here, now ITFlow's own (this build uses theirs and keeps the extras above): booking end
times, colours per tech and clash warnings; extra techs on a ticket; the Dispatch board; Quick ticket; picking who gets each
email reply; Resolve - no response; statuses that meet the SLA response target and where a client's reply moves a ticket;
start and end times on notes; each tech's own time zone; New Ticket status and booking; recurring tickets and invoices made
ahead; offices; more invoice bulk actions; API / service accounts; labor costs in client profitability; purchasing
(purchase orders, approval, receiving); restore from Admin > Backup; cron health and development mode.

The full list, with where each piece lives in the code, is in [MIT_FEATURES.md](MIT_FEATURES.md). Release notes for every
version are in [MIT_CHANGELOG.md](MIT_CHANGELOG.md) (ITFlow's own are in [CHANGELOG.md](CHANGELOG.md)).

## API

ITFlow's REST API works here as it does on stock ITFlow, so tools written for stock ITFlow work unchanged. This build adds:
- endpoints for its own features under `/api/v1/mit_*`: service boards, timesheets and payroll, ticket parts, usage counts;
- a few `mit_...` fields on ITFlow's ticket, invoice, quote, recurring invoice and contract reads;
- other ways to send the key, and service accounts.

Every endpoint runs with the key's login's role and client limits, and does what its page does. What things cost you, the AI
helper and integration secrets are never given out. The full reference, with every field and an example for each, is
[MIT_API.md](MIT_API.md).

## Getting started

On a fresh Debian 12 or 13 server, as root:

```bash
curl -fsSL https://raw.githubusercontent.com/MountaineerIT/ITFLOW/MountaineerIT-ITFLOW/scripts/install.sh | bash
```

It installs Apache, PHP and MariaDB, sets up HTTPS (Let's Encrypt, self-signed, or none behind a proxy) and runs ITFlow's setup.
Options (`--help`: domain, beta branch, nightly updates, local AI ...) and how to move an existing ITFlow install over are in [DEPLOYMENT.md](DEPLOYMENT.md).

### Branches

| Branch | What it is |
|---|---|
| `MountaineerIT-ITFLOW` | Production - the default. Changes arrive only after they have run on beta. |
| `develop` | Beta / testing. All work lands here first. |
| `master` | An untouched copy of ITFlow's `master`, for comparison only - don't install it from here. |

Updates come through Admin > Update like stock ITFlow, from whichever branch the install follows.

### After installing

Our Timesheets module is on by default - switch it (and ITFlow's own modules) off under Admin > Settings >
Modules. Admin > Roles sets who can use each one. Each integration stays off until it is set up on its own page under Admin >
Integrations. The settings to check after a first install are listed in [DEPLOYMENT.md](DEPLOYMENT.md) ("Releasing to
production").

### Moving back to stock ITFlow

Our database changes only add tables and columns, so a backup from this build can be restored into stock ITFlow. What stops
working after such a move is listed in [DEPLOYMENT.md](DEPLOYMENT.md) ("Moving to stock ITFlow").

## Support

This build is maintained for Mountaineer IT's own use and is provided without support. Bugs and ideas can be opened as
[issues](https://github.com/MountaineerIT/ITFLOW/issues); signed-in users can also send them from the bug button in the top bar, once an admin turns it on in Admin > Debug.

## Security

Please **don't** report security problems in public issues. Use GitHub's private reporting on this repository
([Security > Report a vulnerability](https://github.com/MountaineerIT/ITFLOW/security/advisories/new)). If the problem is
also in stock ITFlow, report it to them as well, through [their security policy](https://github.com/itflow-org/itflow/security/policy).

No system is risk-free - use your judgement before storing highly confidential information in it.

## License and credits

ITFlow is © its authors - the [ITFlow project](https://itflow.org) and its
[contributors](https://github.com/itflow-org/itflow/graphs/contributors) - and is licensed under the
[GNU Affero General Public License v3.0](LICENSE) (AGPL-3.0; ITFlow moved to it from GPL-3.0 in 26.11.2). This build is a modified
version, distributed under the same license, "as is", WITHOUT WARRANTY OF ANY KIND. Our changes are listed in
[MIT_CHANGELOG.md](MIT_CHANGELOG.md) and in this repository's history.

**Source code:** the AGPL asks that anyone using a modified version over a network - our staff, and clients through the portal
or a guest link - can get its source. This build's complete source is this public repository,
<https://github.com/MountaineerIT/ITFLOW> (the `MountaineerIT-ITFLOW` branch is what runs in production).

Thank you to the ITFlow team and everyone who has contributed to it - this build only exists because of their work. If ITFlow
is useful to you, consider [supporting the project](https://itflow.org/hosting.php?want=sponsor).

### Third-party software included in this build

- **draw.io** - the diagram editor in [`mit_drawio/`](mit_drawio/), version 32.7.4, © JGraph Holdings Ltd and draw.io AG,
  licensed under the [Apache License 2.0](mit_drawio/LICENSE) (source: <https://github.com/jgraph/drawio>). Included as
  published - unchanged, with some parts left out (other languages, PlantUML, OneDrive); updated only with
  `scripts/mit_drawio_update.sh`. Its icon sets and stencils come under draw.io's own terms, which bar their use in Atlassian
  products; diagrams you make with it are yours. draw.io is a registered trademark - this project is **not affiliated with,
  endorsed by or sponsored by draw.io**, and uses the name only to say which editor is included.
- **Inter** - the typeface of the modern look ([`css/fonts/inter/`](css/fonts/inter/)), licensed under the
  [SIL Open Font License 1.1](css/fonts/inter/OFL.txt).

ITFlow's own third-party libraries (in `libs/`) keep their licenses as ITFlow ships them.

<!-- MARKDOWN LINKS -->
[build-shield]: https://img.shields.io/badge/build-Mountaineer%20IT-2f6fde?style=for-the-badge
[changelog-url]: MIT_CHANGELOG.md
[commit-shield]: https://img.shields.io/github/last-commit/MountaineerIT/ITFLOW/MountaineerIT-ITFLOW?style=for-the-badge
[commit-url]: https://github.com/MountaineerIT/ITFLOW/commits/MountaineerIT-ITFLOW
[license-shield]: https://img.shields.io/badge/license-AGPL--3.0-orange?style=for-the-badge
[license-url]: LICENSE
[upstream-shield]: https://img.shields.io/badge/based%20on-ITFlow-blue?style=for-the-badge
[upstream-url]: https://github.com/itflow-org/itflow
