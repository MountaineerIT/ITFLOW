<?php

/*
 * Mountaineer IT - every function our code calls still exists (php scripts/mit_function_check.php [repo]). Read only.
 *
 * Our files (mit_* names, admin/database_updates/mountaineerit/) call ITFlow's functions directly. When an ITFlow release renames or
 * removes one, PHP only finds out when the line runs - ITFlow 26.12.12 renamed dashboardSlaBreachedSql() to ticketSlaBreachedSql() and
 * our dashboard card stopped the page with a fatal error. This lists every call in our files to a function defined nowhere in the
 * checkout (nor by PHP), and every function_exists('...') guard on such a name (a guarded call quietly stops doing anything).
 * Third-party code (libs/, mit_drawio/, node_modules/) is left out. Exit 1 when something is missing. Run by scripts/mit_verify.sh.
 */

$root = rtrim($argv[1] ?? dirname(__DIR__), '/');
chdir($root);

$skip = '#^\./(libs|vendor|mit_drawio|plugins|uploads)/|/node_modules/#';
$ours = '#(^|/)mit_[^/]*\.php$|/mit_[^/]+/|/database_updates/mountaineerit/#';
$defined = [];
foreach (get_defined_functions()['internal'] as $name) {
    $defined[strtolower($name)] = true;
}
$files = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.', FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    $path = $file->getPathname();
    if (substr($path, -4) !== '.php' || preg_match($skip, $path)) {
        continue;
    }
    $code = (string) file_get_contents($path);
    preg_match_all('/function\s+&?\s*([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $code, $m);
    foreach ($m[1] as $name) {
        $defined[strtolower($name)] = true;
    }
    if (preg_match($ours, $path)) {
        $files[$path] = $code;
    }
}

$language = ['array', 'list', 'isset', 'empty', 'exit', 'die', 'unset', 'eval', 'echo', 'print', 'fn', 'match', 'include', 'require'];
$missing = [];
foreach ($files as $path => $code) {
    $tokens = token_get_all($code);
    $count = count($tokens);
    for ($i = 0; $i < $count; $i++) {
        $token = $tokens[$i];
        if (!is_array($token)) {
            continue;
        }
        // function_exists('name') - a guard on a name that is gone
        if ($token[0] === T_CONSTANT_ENCAPSED_STRING) {
            $back = $i - 1;
            while ($back >= 0 && is_array($tokens[$back]) && $tokens[$back][0] === T_WHITESPACE) {
                $back--;
            }
            $back2 = $back - 1;
            while ($back2 >= 0 && is_array($tokens[$back2]) && $tokens[$back2][0] === T_WHITESPACE) {
                $back2--;
            }
            if ($back >= 0 && $tokens[$back] === '(' && $back2 >= 0 && is_array($tokens[$back2]) && strtolower($tokens[$back2][1]) === 'function_exists') {
                $name = trim($token[1], '\'"');
                if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) && !isset($defined[strtolower($name)])) {
                    $missing[$name][] = "$path:{$token[2]} (guarded)";
                }
            }
            continue;
        }
        if ($token[0] !== T_STRING) {
            continue;
        }
        $next = $i + 1;
        while ($next < $count && is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) {
            $next++;
        }
        if ($next >= $count || $tokens[$next] !== '(') {
            continue;
        }
        $prev = $i - 1;
        while ($prev >= 0 && is_array($tokens[$prev]) && $tokens[$prev][0] === T_WHITESPACE) {
            $prev--;
        }
        if ($prev >= 0 && is_array($tokens[$prev]) && in_array($tokens[$prev][0], [T_FUNCTION, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NEW, T_CONST], true)) {
            continue;
        }
        $name = $token[1];
        if (!isset($defined[strtolower($name)]) && !in_array(strtolower($name), $language, true)) {
            $missing[$name][] = "$path:{$token[2]}";
        }
    }
}

echo 'Function check - ' . count($files) . " files of ours\n";
if (!$missing) {
    echo "Every function our code calls is there.\n";
    exit(0);
}
ksort($missing);
foreach ($missing as $name => $where) {
    echo "FAIL  $name() is defined nowhere - " . implode(', ', array_slice(array_unique($where), 0, 4)) . (count($where) > 4 ? ' ...' : '') . "\n";
}
echo "\nAn ITFlow update may have renamed or removed it - find what replaced it (git log -S'function <name>(' upstream/master).\n";
exit(1);
