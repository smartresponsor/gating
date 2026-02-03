#!/usr/bin/env bash
set -euo pipefail
REPO_ROOT="${1:-$(pwd)}"
REPO_ROOT="$(cd "$REPO_ROOT" && pwd)"
GATE_DIR="$REPO_ROOT/.gate"
if [[ ! -d "$GATE_DIR" ]]; then
  GATE_DIR="$REPO_ROOT"
fi
# expects vendor/bin/phpstan and vendor/bin/rector
vendor/bin/phpstan analyse -c "$GATE_DIR/quality/php/phpstan.neon"
vendor/bin/rector process --config "$GATE_DIR/quality/php/rector.php"
