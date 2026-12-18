<?php

/*
 * Mountaineer IT - the "To Bill" name for ITFlow's Unbilled Time, and Dispatch's own menu group. Parts not billed yet are ITFlow's own on
 * that page since 26.12.12 (functions/ticket_parts.php) - our parts on it (26.10.182 - mitToBillMerge, mitToBillCard, mitPartsBill ...)
 * were retired with the move to ITFlow's parts (M077).
 */

/*
 * ITFlow's menu groups (functions/agent_nav.php agentNavGroups - since 26.12.8 Unbilled Time is a tab of Invoices and Dispatch a tab
 * of Calendar), one guarded line at its end: Unbilled Time keeps our name "To Bill" (ITFlow counts its parts in it since 26.12.12); Dispatch leaves the calendar group for a 'dispatch' group of its own (SUPPORT's entry in
 * agent/includes/side_nav.php) with the unassigned tickets on the agent's boards as its count (mitDispatchNavCount).
 */
function mitAgentNavGroups(array $groups) {
    foreach ($groups['invoices']['pages'] ?? [] as $i => $page) {
        if (($page['file'] ?? '') !== 'unbilled_time.php') {
            continue;
        }
        $page['label'] = 'To Bill';
        $groups['invoices']['pages'][$i] = $page;
    }
    // Dispatch back on its own under SUPPORT (the user's choice, Dec 7 - not a tab of Calendar): taken out of the calendar group into
    // a 'dispatch' group of its own, which agent/includes/side_nav.php shows after Tickets with its count
    foreach ($groups['calendar']['pages'] ?? [] as $i => $page) {
        if (($page['file'] ?? '') === 'dispatch.php') {
            if (function_exists('mitDispatchNavCount')) {
                $page += ['count' => function () { return intval(mitDispatchNavCount()); }, 'title' => 'Unassigned tickets on your boards'];
            }
            $groups['dispatch'] = ['pages' => [$page]];
            unset($groups['calendar']['pages'][$i]);
            $groups['calendar']['pages'] = array_values($groups['calendar']['pages']);
            break;
        }
    }
    return $groups;
}
