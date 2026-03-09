#!/bin/bash
# Deploy script for mod_syllabus to local MAMP test environment.
#
# @package     mod_syllabus
# @copyright   2026 South African Theological Seminary <mathieu@sats.ac.za>

set -e

# Configuration.
PLUGIN_DIR="$(cd "$(dirname "$0")" && pwd)"
MOODLE_DIR="/Applications/MAMP/htdocs/moodle"
TARGET_DIR="${MOODLE_DIR}/mod/syllabus"
PHP="/Applications/MAMP/bin/php/php8.3.30/bin/php"

if [ ! -x "$PHP" ]; then
    echo "Error: MAMP PHP not found at ${PHP}"
    echo "Update the PHP path in this script to match your MAMP installation."
    exit 1
fi

echo "=== mod_syllabus deploy ==="
echo "Source: ${PLUGIN_DIR}"
echo "Target: ${TARGET_DIR}"
echo "PHP:    ${PHP}"
echo ""

# Step 1: Sync files to Moodle mod directory.
echo "[1/4] Syncing files..."
rsync -av --delete \
    --exclude='.claude/' \
    --exclude='.git/' \
    --exclude='.DS_Store' \
    --exclude='deploy.sh' \
    --exclude='node_modules/' \
    "${PLUGIN_DIR}/" "${TARGET_DIR}/"
echo "  Done."

# Step 2: Build AMD modules using grunt (if available).
echo ""
echo "[2/4] Building AMD modules..."
if command -v npx &> /dev/null && [ -f "${MOODLE_DIR}/Gruntfile.js" ]; then
    cd "${MOODLE_DIR}"
    npx grunt amd --root="mod/syllabus" 2>&1 || {
        echo "  Warning: Grunt AMD build failed. You may need to run 'npm install' in ${MOODLE_DIR} first."
        echo "  Skipping AMD build."
    }
    cd "${PLUGIN_DIR}"
    echo "  Done."
else
    echo "  Skipping AMD build (grunt not available or Gruntfile.js not found)."
    echo "  JS modules will be loaded from amd/src/ in development mode."
fi

# Step 3: Purge Moodle caches.
echo ""
echo "[3/4] Purging Moodle caches..."
${PHP} "${MOODLE_DIR}/admin/cli/purge_caches.php" 2>&1 || {
    echo "  Warning: Cache purge via CLI failed."
    echo "  You may need to purge caches manually via Site admin > Development > Purge caches."
}
echo "  Done."

# Step 4: Run upgrade if needed.
echo ""
echo "[4/4] Checking for pending upgrades..."
${PHP} "${MOODLE_DIR}/admin/cli/upgrade.php" --non-interactive 2>&1 || {
    echo "  Note: Upgrade returned non-zero. Check the Moodle admin page for pending upgrades."
}

echo ""
echo "=== Deploy complete ==="
echo "Visit: http://localhost:8888/moodle/admin/index.php to verify."
