#!/bin/bash
# Keep-alive for THIS ERP's WhatsApp bridge only (does not kill aakash / other projects).
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$DIR" || exit 1

ENV_FILE="$(cd "$DIR/.." && pwd)/.env"
if [ -f "$ENV_FILE" ]; then
    set -a
    # shellcheck disable=SC1090
    . "$ENV_FILE" >/dev/null 2>&1 || true
    set +a
fi

export NVM_DIR="${NVM_DIR:-$HOME/.nvm}"
if [ -s "$NVM_DIR/nvm.sh" ]; then
    # shellcheck disable=SC1090
    . "$NVM_DIR/nvm.sh" >/dev/null 2>&1 || true
fi

NODE_BIN="$(command -v node 2>/dev/null || true)"
if [ -z "$NODE_BIN" ] || [ ! -x "$NODE_BIN" ]; then
    for cand in $(ls -1d "$HOME"/.nvm/versions/node/*/bin/node 2>/dev/null | sort -V -r); do
        if [ -x "$cand" ]; then
            NODE_BIN="$cand"
            export PATH="$(dirname "$cand"):$PATH"
            break
        fi
    done
fi
if [ -z "$NODE_BIN" ] || [ ! -x "$NODE_BIN" ]; then
    for cand in /usr/local/bin/node /usr/bin/node /opt/alt/alt-nodejs*/root/usr/bin/node; do
        if [ -x "$cand" ]; then
            NODE_BIN="$cand"
            export PATH="$(dirname "$cand"):$PATH"
            break
        fi
    done
fi
NODE_BIN="${NODE_BIN:-node}"

PORT="${WHATSAPP_SESSION_PORT:-3001}"
SOCKET="${WHATSAPP_SESSION_SOCKET:-/tmp/wa_poojasaman.sock}"
export WHATSAPP_SESSION_PORT="$PORT"
export WHATSAPP_SESSION_SOCKET="$SOCKET"
export WHATSAPP_SESSION_SECRET="${WHATSAPP_SESSION_SECRET:-wa_session_secret_key_2026}"

HEALTHY=0
if curl -s --max-time 2 "http://127.0.0.1:${PORT}/health" 2>/dev/null | grep -q '"status":"ok"'; then
    HEALTHY=1
elif [ -S "$SOCKET" ] && curl -s --max-time 2 --unix-socket "$SOCKET" http://localhost/health 2>/dev/null | grep -q '"status":"ok"'; then
    HEALTHY=1
fi

if [ "$HEALTHY" -eq 0 ]; then
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] Poojasaman WhatsApp bridge down. Starting on :${PORT} / ${SOCKET} with $NODE_BIN..." >> "$DIR/server.log"
    pkill -9 -f "$DIR/server.js" 2>/dev/null || true
    sleep 0.5
    rm -f "$SOCKET"
    nohup "$NODE_BIN" server.js >> "$DIR/server.log" 2>&1 &
fi
