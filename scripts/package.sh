#!/bin/sh
# Build a curated release zip: only what a host needs to run Vaultly.
# Usage: scripts/package.sh [version]   (default: git tag or "dev")
set -eu
cd "$(dirname "$0")/.."

VERSION="${1:-$(git describe --tags --abbrev=0 2>/dev/null || echo dev)}"
OUT="dist/vaultly-${VERSION}.zip"
STAGE="$(mktemp -d)"

# Copy the runtime file set (no .env, no .git, no dev docs).
cp -r public src database scripts .env.example README.md CHANGELOG.md LICENSE "$STAGE/"
find "$STAGE" -name '.DS_Store' -delete
# Storage ships empty (only the placeholder) — never runtime caches.
mkdir -p "$STAGE/storage"
touch "$STAGE/storage/.gitkeep"
mkdir -p dist

# Zip from inside the stage dir so paths are clean (no leading directory).
( cd "$STAGE" && zip -qr -X "$OLDPWD/$OUT" . )
rm -rf "$STAGE"

echo "Built $OUT"
