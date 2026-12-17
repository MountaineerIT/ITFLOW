#!/bin/sh
# Mountaineer IT - every check in one go: after an upstream merge, before "Promote to production", or any time.
#   sh scripts/mit_verify.sh [install folder]      default /var/www/itflow (the test install - never production for the smoke tests)
#   MIT_VERIFY_SKIP_SMOKE=1 sh scripts/mit_verify.sh /var/www/itflow    the read-only checks only (safe on production)
# Runs: PHP syntax of every file but libs/, JavaScript syntax of our scripts, the hook check (our hooks in ITFlow's files), the feature map (every file of ours in a feature, MIT_FEATURES.md
# current, watched strings still in ITFlow), the AI helper's password wall, the consistency check and the stock
# ITFlow portability check on the install, then (test installs only) the test fixture and stand-ins, the scenario checks and the smoke
# tests - with ITFLOW_SMOKE_REMIND=1 (every login on a test install is a test one; set it to '' to leave Remind out). Stops at the first failure.
set -e
REPO="$(cd "$(dirname "$0")/.." && pwd)"
INSTALL="${1:-/var/www/itflow}"

echo "== PHP syntax"
find "$REPO" -name '*.php' -not -path '*/libs/*' -not -path '*/vendor/*' -not -path '*/node_modules/*' -print0 \
    | xargs -0 -n 50 -P 4 php -l 2>&1 | grep -v '^No syntax errors' | grep . && { echo "PHP syntax errors above"; exit 1; } || true

echo "== JavaScript syntax (our scripts)"
# A stray quote in one of our scripts stops the whole page's script (26.10.191: an apostrophe in Dispatch's option text) - caught here
# before the smoke tests. Needs node (the smoke tests' own); skipped where there is none.
if command -v node >/dev/null 2>&1; then
    for f in "$REPO"/js/mit_*.js "$REPO"/agent/js/mit_*.js; do
        node --check "$f" || { echo "JavaScript syntax error in $f"; exit 1; }
    done
else
    echo "   (no node here - skipped)"
fi

echo "== Hook check"
php "$REPO/scripts/mit_hook_check.php"

echo "== Function check (every ITFlow function our code calls is still there)"
php "$REPO/scripts/mit_function_check.php" "$REPO"

echo "== Feature map (scripts/mit_features.php - MIT_FEATURES.md)"
php "$REPO/scripts/mit_feature_map.php" --check

echo "== AI helper wall (no file of it may reach a password)"
php "$REPO/scripts/mit_ai_wall_check.php"

echo "== Consistency check ($INSTALL)"
php "$INSTALL/scripts/mit_consistency_check.php"

echo "== Portability check ($INSTALL)"
PORT="$(php "$INSTALL/scripts/mit_portability_check.php")" || { echo "$PORT"; exit 1; }
echo "$PORT" | grep -E '^Portable'

if [ -z "$MIT_VERIFY_SKIP_SMOKE" ]; then
    # The rows / settings the tests take for granted, and the outside-service stand-ins (QuickBooks, NinjaOne, AI ...) - both refuse an
    # install that is not *.test, so the smoke part stops here on anything else
    echo "== Test fixture and stand-ins ($INSTALL)"
    php "$INSTALL/scripts/mit_test_fixture.php" "$INSTALL"
    php "$REPO/tests/mocks/install.php" "$INSTALL"
    echo "== Scenario checks (tests/scenarios - they write rows, test install only)"
    php "$REPO/tests/scenarios/run.php" "$INSTALL"
    echo "== Smoke tests"
    cd "$REPO/tests/smoke" && ITFLOW_PHP_LOG="${ITFLOW_PHP_LOG:-/var/log/apache2/itflow-error.log}" ITFLOW_ROOT="$INSTALL" \
        ITFLOW_SMOKE_REMIND="${ITFLOW_SMOKE_REMIND:-1}" npx playwright test
fi
echo "== All checks passed"
