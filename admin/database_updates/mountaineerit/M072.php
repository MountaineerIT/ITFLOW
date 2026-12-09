<?php

/*
 * Mountaineer IT - database update M072
 * Included by admin/database_updates_mountaineerit.php - do not access directly
 *
 * Calendar entries in Outlook (functions/mit_outlook.php mitOutlookEntries - the user's request, Dec 9: an ITFlow calendar entry
 * assigned to a tech never reached their Outlook; only ticket bookings did): mit_outlook_entries - a person's Outlook copy of one
 * occurrence of an ITFlow calendar entry (entry_key "<event_id>-<YmdHi of the occurrence>"), its Outlook id and what it last held.
 * No foreign key to calendar_events: the row must outlive a deleted entry, so its Outlook copy can be removed. Our table only - portable.
 * Safe to run twice.
 */

defined('ITFLOW_MIT_DB_UPDATES') || die("Direct file access is not allowed");

mysqli_query($mysqli, "CREATE TABLE IF NOT EXISTS mit_outlook_entries (
    user_id INT(11) NOT NULL,
    entry_key VARCHAR(40) NOT NULL,
    event_id INT(11) NOT NULL,
    occurs_at DATETIME NOT NULL,
    outlook_id VARCHAR(512) NOT NULL,
    outlook_hash VARCHAR(40) NOT NULL DEFAULT '',
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, entry_key),
    KEY mit_outlook_entries_event (event_id),
    CONSTRAINT mit_outlook_entries_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
