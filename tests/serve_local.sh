#!/usr/bin/env bash
# 手元で画面を試す: tests/serve_local.sh ポート [demo]   （ポートは ss -ltn で空きを確かめる。試験が終わったら止める）
# AI は KS_TEST_API（OpenAI 互換の URL）と KS_TEST_MODEL。無ければ tests/fake_ai.php（決まった返事をする試験用の AI）を使う。
set -euo pipefail
cd "$(dirname "$0")/.."
port=${1:?ポート}; base=outputs/local${2:+_$2}; rm -rf "$base"
put() { mkdir -p "$1"; for f in kkenshu.php kkenshu_lib.php kkenshu_core.php kkenshu_pages.php kkenshu_mcp.php kkenshu-mascot.png lib; do ln -sfn "$PWD/public/$f" "$1/$f"; done; }
api=${KS_TEST_API:-http://127.0.0.1:$port/fake_ai.php}; model=${KS_TEST_MODEL:-fake}
if [ "${2:-}" = demo ] && [ -d demo ]; then   # 配布の zip には demo/ が無い
  put "$base"; ln -sfn "$PWD/demo/demo_seed" "$base/demo_seed"; ln -sf "$PWD/demo/index.php" "$base/index.php"; ln -sf "$PWD/tests/fake_ai.php" "$base/fake_ai.php"
  sed -e "s#__KS_API_BASE__#$api#" -e "s/gemma4:12b-it-qat/$model/" -e "s/__KS_API_KEY__/local/" -e "s/'KS_PERSON_HOUR', 15/'KS_PERSON_HOUR', 500/" demo/kkenshu_config.php > "$base/kkenshu_config.php"
  [ -f outputs/kkenshu-ogp.png ] && ln -sf "$PWD/outputs/kkenshu-ogp.png" "$base/kkenshu-ogp.png"
else
  mkdir -p "$base"; ln -sf "$PWD/tests/fake_ai.php" "$base/fake_ai.php"
  for x in a b; do tok=; [ $x = a ] && tok="define('KS_MCP_TOKEN', 'shiken-no-aikotoba-0123456789');\n"; put "$base/$x"; printf "<?php\ndefine('KS_SETUP_PASS', 'setup-$x');\ndefine('KS_ORG_NAME', '試験株式会社 $x');\ndefine('KS_API_BASE', '$api');\ndefine('KS_API_KEY', 'local');\ndefine('KS_MODEL', '$model');\ndefine('KS_JSON_MODE', 'schema');\ndefine('KS_EXTRA_PARAMS', array('reasoning_effort' => 'none'));\n$tok" > "$base/$x/kkenshu_config.php"; done
fi
PHP_CLI_SERVER_WORKERS=6 exec php -d upload_max_filesize=16M -d post_max_size=40M -S 127.0.0.1:$port -t "$base"
