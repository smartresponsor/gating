#!/usr/bin/env bash
# Copyright (c) 2026 Oleksandr Tishchenko / Marketing America Corp
set -euo pipefail

ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
GATING_BIN="$ROOT/bin/gating"

if [[ ! -f "$GATING_BIN" ]]; then
  echo "[gating] missing bin/gating under $ROOT" >&2
  exit 2
fi

if [[ "${1:-}" == "help" || "${1:-}" == "--help" || "${1:-}" == "-h" ]]; then
  php "$GATING_BIN" help
  exit $?
fi

php "$GATING_BIN" check --target="$ROOT" "$@"
