#!/usr/bin/env bash
# Run on your PC (Git Bash). Commits your changes, pushes them to GitHub,
# then deploys the same code to the live server.
#
# Usage:
#   scripts/publish.sh "Describe the change"
#
# Set SALU_SERVER if your SSH login differs, e.g.:
#   SALU_SERVER=projectw@das131.example.com scripts/publish.sh "message"

set -euo pipefail

REPO_DIR="$(cd "$(dirname "$0")/.." && pwd)"
SERVER="${SALU_SERVER:-projectw@das131}"
BRANCH="main"
MESSAGE="${1:-}"

cd "$REPO_DIR"

if [ "$(git branch --show-current)" != "$BRANCH" ]; then
	echo "You are not on '$BRANCH'. Switch branches first."
	exit 1
fi

if [ -n "$(git status --porcelain)" ]; then
	if [ -z "$MESSAGE" ]; then
		echo 'Changes found. Give a commit message: scripts/publish.sh "what changed"'
		exit 1
	fi

	git add -A

	# Safety net: never commit local config, database dumps or uploads.
	if git diff --cached --name-only | grep -E '(^|/)wp-config\.php$|\.sql$|\.zip$|^wp-content/uploads/' ; then
		git reset -q
		echo "Refusing to commit the files listed above. Remove them from the change first."
		exit 1
	fi

	git commit -q -m "$MESSAGE" -m "Co-Authored-By: Claude Haiku 5.5 <noreply@anthropic.com>"
	echo "Committed: $(git log --oneline -1)"
else
	echo "No local changes to commit."
fi

echo "Pushing to GitHub..."
git push origin "$BRANCH"

echo "Deploying to $SERVER..."
ssh "$SERVER" "bash -s" < "$REPO_DIR/scripts/deploy.sh"

echo "Done. Live site updated."
