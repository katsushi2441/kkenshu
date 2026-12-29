#!/usr/bin/env bash
# 配布用の zip を作る。鍵・データ・デモの設定は入れない。
set -euo pipefail
cd "$(dirname "$0")/.."
out=outputs/kurage-kenshu.zip; tmp=$(mktemp -d); trap 'rm -rf "$tmp"' EXIT; d="$tmp/kurage-kenshu"; mkdir -p "$d/public" "$d/docs" "$d/tests/sample_docs"
cp public/*.php public/kkenshu_config.php.example public/kkenshu-mascot.png public/.htaccess "$d/public/"; rm -f "$d/public/kkenshu_config.php"; cp -r public/lib "$d/public/"
cp README.md LICENSE "$d/"; cp docs/*.md "$d/docs/"; cp tests/*.php tests/*.py tests/*.sh "$d/tests/"; cp demo/demo_seed/docs/*.md "$d/tests/sample_docs/"
if find "$d" \( -name '*.sqlite*' -o -name 'kkenshu_config.php' -o -name 'kkenshu_data' -o -name '.env*' -o -name '__pycache__' \) | grep -q .; then echo "設定かデータが混ざった。止める" >&2; exit 1; fi
if grep -rqE --exclude-dir=lib "sk-[A-Za-z0-9]{20}|/home/[a-z]+/|192\.168\.|RELAY_" "$d"; then echo "鍵か社内の場所らしい文字がある。止める" >&2; exit 1; fi
rm -f "$out"; (cd "$tmp" && zip -qrX - kurage-kenshu) > "$out"; unzip -l "$out" | grep -v cmaps/
