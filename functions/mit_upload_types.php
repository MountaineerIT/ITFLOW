<?php
/*
 * Mountaineer IT: more kinds of file ticket attachments and a client's Files take (26.12.12.4 - the user's report:
 * a .m4a voice memo couldn't be uploaded). Added to ITFlow's two lists in functions/files.php (TICKET_ATTACHMENT_EXTENSIONS
 * and fileUploadExtensions()), so every place that checks them - the reply box, Upload Files, the email parser,
 * canned responses, Knowledge Base files, texts, the API - takes them too. Each list also gets what only the other had.
 *
 * Never on it: anything a browser or the server could run - web pages (html, htm, xhtml), scripts (js, php, sh,
 * vbs), programs and installers (exe, msi, dll, scr, com). uploads/.htaccess keeps what is there from running
 * (no PHP, no scripts, no type guessing); this list keeps them from being stored at all.
 */

const MIT_UPLOAD_EXTENSIONS = [
    // Audio and video - voice memos, call recordings, screen recordings
    'm4a', 'aac', 'flac', 'wma', 'opus', 'aif', 'aiff', 'amr', 'mid', 'midi',
    'm4v', 'avi', 'mkv', 'webm', 'wmv', 'mpg', 'mpeg', '3gp',
    // Pictures - also what each list only had on the other
    'bmp', 'avif', 'ico', 'svg', 'psd', 'ai', 'eps', 'heic', 'heif', 'tif', 'tiff',
    // Documents and spreadsheets
    'rtf', 'log', 'eml', 'xlsm', 'xlsb', 'xltx', 'dotx', 'potx', 'ppt', 'pps', 'ppsx', 'odg', 'vsd', 'vsdx', 'pub', 'one',
    'epub', 'tsv', 'xml', 'drawio', 'pages', 'numbers', 'key', 'markdown',
    // Settings, exports and certificates from devices and systems
    'ini', 'conf', 'cfg', 'yaml', 'yml', 'toml', 'reg', 'ovpn', 'cer', 'crt', 'pem', 'der', 'p7b', 'pfx', 'csr',
    'unf', 'unifi', 'stk', 'swb', 'ps1', 'bat',
    // Archives
    '7z', 'rar', 'tgz', 'bz2', 'xz',
];
