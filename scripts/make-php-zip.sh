#!/usr/bin/env bash
# ساخت بستهٔ استقرار نسخهٔ PHP برای هاست cPanel
# خروجی: deliver/koosha-php-v1.zip  (آمادهٔ Extract در public_html)
set -euo pipefail
cd "$(dirname "$0")/.."
ROOT="$PWD"
OUT="$ROOT/deliver/koosha-php-v1.zip"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

mkdir -p "$ROOT/deliver"
# ۱) کد و قالب‌ها
cp -r "$ROOT/php/app" "$ROOT/php/views" "$ROOT/php/index.php" "$ROOT/php/.htaccess" "$STAGE/"
cp "$ROOT/docs/php-deployment.md" "$STAGE/README.md"
# ۲) دارایی‌های سایت
for d in css js img fonts; do cp -r "$ROOT/public/$d" "$STAGE/"; done
cp "$ROOT/public/favicon.svg" "$STAGE/"
# ۳) پوشه‌های داده و آپلود
mkdir -p "$STAGE/data" "$STAGE/uploads"
cp "$ROOT/data/cms.db" "$STAGE/data/cms.db"
printf 'Require all denied\n' > "$STAGE/data/.htaccess"
printf 'Require all denied\nOptions -Indexes\n' > "$STAGE/uploads/.htaccess"
# ۴) اطمینان از پاک بودن WAL
if [ -s "$ROOT/data/cms.db-wal" ]; then
  echo "هشدار: فایل WAL خالی نیست؛ پیش از ساخت بسته، سرور را خاموش کنید تا داده‌ها به cms.db منتقل شود." >&2
fi

rm -f "$OUT"
(cd "$STAGE" && zip -rq "$OUT" . -x '*.DS_Store')
echo "ساخته شد: $OUT ($(du -h "$OUT" | cut -f1))"
