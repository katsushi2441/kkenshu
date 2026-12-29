# 置き方

要るもの: PHP 8.1 以上（PDO SQLite・mbstring・curl）。https で開けるサーバー。

1. `public/` の中身を、サーバーの1つのフォルダ（例 `/kenshu/`）へ置く
2. `kkenshu_config.php.example` を `kkenshu_config.php` に写し、会社の名前・`KS_SETUP_PASS`・AI のつなぎ先を書く
3. `https://…/kenshu/kkenshu.php` を開き、最初の1人（管理）を登録する。済んだら `KS_SETUP_PASS` は消してよい
4. 「使う人」→「まとめて足す」で、名前・入るときの名前・部署を貼る。最初の合言葉は1回だけ画面に出る
5. `https://…/kenshu/kkenshu_data/kkenshu.sqlite` が開けない（403 か 404）ことを確かめる。nginx など `.htaccess` を読まないサーバーでは、`KS_DATA_DIR` を公開フォルダの外にする

## AI のつなぎ先

OpenAI 互換の API なら使えます。資料の文は、ここへ送られます。社外に出せない資料なら、社内で動かす AI を書いてください。

社内の Ollama の例:

```php
define('KS_API_BASE', 'http://192.0.2.10:11434/v1');
define('KS_API_KEY', 'local');
define('KS_MODEL', 'gemma4:12b-it-qat');
define('KS_JSON_MODE', 'schema');
define('KS_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
```

AI が無くても、問題を手で足して使えます。

## 控え

`kkenshu_data/` を丸ごと写します。写すあいだは、使う人がいない時間にしてください。
