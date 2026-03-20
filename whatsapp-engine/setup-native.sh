#!/bin/bash
# Setup dan jalankan Evolution API native di macOS
# (tanpa Docker, untuk mengatasi masalah WebSocket Docker Desktop)

EVOLUTION_DIR="$HOME/project/chatbot/whatsapp-engine/evolution-api-native"

echo "=== Evolution API Native Setup ==="

# 1. Cek jika sudah ada
if [ -d "$EVOLUTION_DIR" ]; then
  echo "Direktori sudah ada, melewati clone..."
else
  echo "Mengkloning Evolution API v2.2.0..."
  git clone --depth=1 --branch v2.2.0 https://github.com/EvolutionAPI/evolution-api.git "$EVOLUTION_DIR"
fi

cd "$EVOLUTION_DIR"

# 2. Buat file .env
echo "Membuat .env..."
cat > .env << 'EOF'
SERVER_PORT=8080
SERVER_URL=http://localhost:8080

AUTHENTICATION_TYPE=apikey
AUTHENTICATION_API_KEY=wits_native_key_123

DATABASE_ENABLED=false
DATABASE_PROVIDER=postgresql
DATABASE_CONNECTION_URI=

CACHE_REDIS_ENABLED=false

LOG_LEVEL=info
LOG_BAILEYS=error

DEL_INSTANCE_ON_DISCONNECT=false
QRCODE_LIMIT=30
QRCODE_PRECISION=true
INTEGRATIONS=baileys
EOF

# 3. Install dependencies
echo "Install dependencies (ini mungkin butuh beberapa menit)..."
npm install --legacy-peer-deps

# 4. Build
echo "Build project..."
npm run build 2>/dev/null || true

# 5. Jalankan
echo ""
echo "=== Menjalankan Evolution API di port 8080 ==="
echo "Tekan Ctrl+C untuk berhenti"
echo ""
npm run start:prod
