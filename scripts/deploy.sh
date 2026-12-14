#!/usr/bin/env bash
# Runs on the live server. Brings the site folder up to date with GitHub's main branch.
#
# It is normally started by scripts/publish.sh, which pipes this file over SSH.
# You can also run it on the server by hand:  bash deploy.sh
#
# What it leaves alone (not tracked by git, or kept on purpose):
#   wp-config.php        database settings for the live site
#   wp-content/uploads/  images and PDFs uploaded through the admin
#   .htaccess            the live-site rewrite rules (backed up and restored)
#   php.ini, .user.ini  server settings

set -euo pipefail

SITE_DIR="${SALU_SITE_DIR:-$HOME/salu}"
REPO_URL="https://github.com/projectworldTz/salu-enterprise.git"
BRANCH="main"

if ! command -v git >/dev/null 2>&1; then
	echo "git is not installed on this server. Ask Truehost support to enable it, or tell the developer."
	exit 1
fi

mkdir -p "$SITE_DIR"
cd "$SITE_DIR"

if [ ! -d .git ]; then
	echo "First deploy: connecting $SITE_DIR to GitHub."
	git init -q
	git remote add origin "$REPO_URL"
fi

git fetch -q origin "$BRANCH"

# Refuse to overwrite hand edits made directly on the server (skipped on the first deploy,
# when there is no earlier commit to compare with).
if git rev-parse -q --verify HEAD >/dev/null && ! git diff --quiet -- . ':!.htaccess'; then
	echo "Files on the server were edited by hand. Deploy stopped so nothing is lost:"
	git diff --stat -- . ':!.htaccess'
	exit 1
fi

# Keep the live .htaccess (the repository copy is written for local XAMPP).
if [ -f .htaccess ]; then
	cp -f .htaccess .htaccess.live-backup
fi

git reset -q --hard "origin/$BRANCH"

if [ -f .htaccess.live-backup ]; then
	mv -f .htaccess.live-backup .htaccess
fi

# Clear the page cache if WP-CLI is available. Not fatal if it fails.
if command -v wp >/dev/null 2>&1; then
	wp cache flush --quiet --path="$SITE_DIR" 2>/dev/null || true
fi

echo "Deployed commit $(git rev-parse --short HEAD) to $SITE_DIR"
