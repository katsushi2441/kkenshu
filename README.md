# Kurage 社内研修（kkenshu）

会社の手順書・規程から、**AI が教材と確認テストの下書きを作り、担当の人が元の文と見比べて承認する**社内研修のシステムです。手順書を改訂すると、**変わった行の問題だけ**を止めて作り直し、前に終えた人には**その問題だけ**を受け直してもらいます。

**代わりにならないこと**

- 法律で時間や科目が決められた教育（安全衛生の特別教育など）の代わりにはなりません
- テストの結果を人事の評価に使うためのものではありません。間違えた数は、名前と一緒には出しません
- AI の問題には、答えが2つに読めるものや、間違いの選択肢が正しいものが混ざります。必ず人が見て承認してください
- 受講者に実際に使ってもらった試験は、まだしていません（2026-12-29）

- MIT License / 株式会社エクスブリッジ
- デモ: https://proto.exbridge.jp/kkenshu/ （架空の飲食店の見本。訪問した人ごとに別のデータで、2日で消えます）
- 導入版（Kurage App Store）: https://kappstore.exbridge.jp/app.php?id=6d09568cfbd86058#ref=github-kkenshu
- 組の本『AI駆動 社内研修と確認テストの作り方』: https://www.exdirect.net/mind/shanai-kenshu#ref=github-kkenshu
- 置き方: [docs/01_setup.md](docs/01_setup.md) ／ 問題の作り方と実測: [docs/02_ai_check.md](docs/02_ai_check.md) ／ Claude Code などの AI から使う（MCP）: [docs/03_mcp.md](docs/03_mcp.md)

## 使い方の順番

1. 研修を足す（名前・期限・受ける部署や人）
2. 手順書の文を入れる（貼る・PDF・Word・テキスト）
3. 出題する行を選ぶ。AI は候補を出すだけで、決めるのは人
4. AI が1行から1問を作る。元の行と見比べて、直して承認する
5. 配信する。社員はスマホで教材を読み、4択に答える。間違えると元の文が出て、あとでもう一度出る
6. 手順書が変わったら、新しい文を入れる。変わった行と止まる問題を見てから決める

## 改訂のときの動き

| 行の変わり方 | 問題 |
|---|---|
| 変わらない・番号や全角半角だけ違う・場所だけ動いた | そのまま |
| 文が変わった・その行の見出しが変わった | 止める。作り直す・自分で直す・そのまま使う、を人が選ぶ |
| 行が消えた | 使わない |
| 行が増えた | 「出題する行」の画面に印が出る |

変わった行と同じ内容をほかの行にも書いている場合、そちらは見つけられません。

## 使う人

| 役割 | できること |
|---|---|
| 管理 | 全部。使う人・部署・設定・研修を消すこと |
| 教材の担当 | 研修・資料・問題・進み具合 |
| 受講者 | 自分に出された研修を受ける |

## 中身

| ファイル | 役目 |
|---|---|
| `public/kkenshu.php` | 入口 |
| `public/kkenshu_core.php` | 行の分け方・差分・問題作り・進み具合 |
| `public/kkenshu_pages.php` | 画面 |
| `public/kkenshu_mcp.php` | AI の入口（MCP）。読む・変わる行を調べる・問題の下書きまで。承認と配信の命令は無い |
| `public/kkenshu_lib.php` | 共通の部品・ログイン・表 |
| `public/kkenshu_config.php.example` | 設定の見本 |
| `public/lib/pdfjs` | PDF から文字を取り出す部品（PDF.js・Apache License 2.0） |

## 試験

```
php tests/logic_cli.php                                  # 決まり
php tests/logic_mcp.php                                  # AI の入口（MCP）の決まり
python3 tests/mcp_http.py                                # AI の入口に HTTP でつなぐ（--claude で本物の Claude Code も）
tests/serve_local.sh 18453                               # 別の窓で開いたままにする
python3 tests/e2e.py --plain http://127.0.0.1:18453      # 画面（playwright が要る）
```
