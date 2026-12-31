<?php
// デモのトップ：Kurage 社内研修 の説明。画面は kkenshu.php
$url = 'https://proto.exbridge.jp/kkenshu/';
$kapp = '6d09568cfbd86058';   // Kurage App Store の商品の番号
$title = '社内研修の教材と確認テストを手順書からAIが作るシステム（Kurage 社内研修）';
$desc = '会社の手順書・規程から、AIが教材と確認テストの下書きを作る社内研修システムのデモです。担当の人が元の文と見比べて承認した問題だけが社員に出ます。手順書が変わったら、変わった行の問題だけを作り直し、その問題だけを受け直し。自社のサーバーと社内のAIで動きます。';
$share = '【Kurage 社内研修】手順書からAIが確認テストの下書きを作り、人が承認。手順書が変わったら、変わった所の問題だけ受け直し。架空の飲食店の見本で試せます。';
$faq = array(
    array('AI が作った問題は、そのまま使えますか？', 'そのままでは使えないものがあります。答えが2つに読める、間違いの選択肢が実は正しい、といった問題が混ざります。そのため、担当の人が元の行と見比べて承認するまで、社員には出ない作りにしています。怪しい所には印を付けますが、印の付かない甘い問題もあります。'),
    array('手順書を直したら、全部受け直しになりますか？', 'なりません。前の版と行ごとに比べ、変わった行から作った問題だけを止めます。作り直して承認すると、前に終えた人には、その問題だけが残ります。言い回しだけの直しなら「このまま使う」を選べて、受け直しは出ません。'),
    array('手順書の中身は、外へ送られますか？', '問題を作るときに、設定した AI へ資料の文を送ります。社内で動かす AI（Ollama など）につなげば、社外へは出ません。PDF と Word の文字は、開いているブラウザの中で取り出します。受ける人の名前と答えは、AI へ送りません。このデモは、当社のサーバーの AI につないでいます。'),
    array('法律で決まっている安全衛生教育などの代わりになりますか？', 'なりません。時間や科目、講師などが決められている教育は、その決まりのとおりに行ってください。このシステムは、社内の手順や決まりを覚えてもらうためのものです。'),
    array('テストの点を、人事の評価に使えますか？', '使わない作りにしています。1人ずつの画面と CSV に出るのは、済んだかどうかと日付だけです。間違えた数は、問題ごとの人数だけを出します。どの手順が分かりにくいかを見つけるためです。'),
    array('Claude Code などの AI から使えますか？', '使えます（MCP）。手順書の行を読む、変わる行と止まる問題を調べる、問題の下書きを出す、までです。承認と配信は人がします。受講者の名前と、だれが何を間違えたかは、AI に渡しません。このデモでは入口を閉じています。'),
    array('スマホで受けられますか？', '受けられます。教材を読み、4つから選びます。間違えると元の手順書の文が出て、その問題はあとでもう一度出ます。専用のアプリは要りません。'),
    array('動画や紙の手順書は使えますか？', '使えるのは文字です。文字の入った PDF・Word（.docx）・テキストを読み込むか、文を貼ります。紙を写しただけの PDF と動画からは、文字を取り出せません。'),
    array('人数で料金が変わりますか？', '自社のサーバーに置いて使うので、人数ごとの利用料はありません。社外の AI を使う場合は、その会社の料金がかかります。1日の回数に上限を決められます。'),
);
$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => 'ja'),
    array('@type' => 'SoftwareApplication', 'name' => 'Kurage 社内研修', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web（PHP）', 'url' => $url, 'image' => $url . 'kkenshu-ogp.png', 'description' => $desc, 'publisher' => array('@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/')),
    array('@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => array('@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $q[1])), $faq)),
    array('@type' => 'BreadcrumbList', 'itemListElement' => array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'デモ一覧', 'item' => 'https://proto.exbridge.jp/'), array('@type' => 'ListItem', 'position' => 2, 'name' => 'Kurage 社内研修', 'item' => $url))),
));
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ja"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="color-scheme" content="light only">
<meta property="og:type" content="website"><meta property="og:site_name" content="株式会社エクスブリッジ">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>"><meta property="og:image" content="<?= e($url) ?>kkenshu-ogp.png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?= e($url) ?>kkenshu-ogp.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
:root{--b:#2f55b8;--bd:#24408e;--ink:#1b2329;--mut:#55626c;--line:#d5dcee;--paper:#f5f7fc}
*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",sans-serif;line-height:1.8}
img{max-width:100%;height:auto}a{color:var(--bd)}
.wrap{width:min(1060px,calc(100% - 32px));margin:0 auto}
header{background:#fff;border-bottom:1px solid var(--line)}
header .wrap{display:flex;align-items:center;gap:10px;padding:12px 0}
header a.brand{display:flex;align-items:center;gap:9px;color:var(--ink);text-decoration:none;font-weight:900}
.brand-mark{width:32px;height:32px;object-fit:contain}
.hero{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr);gap:28px;align-items:center;padding:36px 0 18px}
.hero>*{min-width:0}
.eyebrow{display:inline-block;background:#e5ebfa;color:var(--bd);border-radius:99px;padding:4px 12px;font-size:12.5px;font-weight:900}
h1{font-size:clamp(25px,5.4vw,40px);line-height:1.35;margin:12px 0}
.lead{color:var(--mut);font-size:16.5px;margin:0 0 14px}
.mascot{width:240px;height:auto;object-fit:contain;justify-self:center}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--b);color:#fff;font-weight:900;text-decoration:none;padding:13px 24px;border-radius:999px;border:0;font-size:16px;font-family:inherit;cursor:pointer}
.btn.ghost{background:#fff;color:var(--bd);border:1.5px solid var(--b)}
.pshare{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 18px}
.pshare .btn{padding:7px 15px;font-size:13.5px;background:#fff;color:var(--ink);border:1.5px solid #b9c8ee}
.pshare .btn.xb{background:#1b2329;color:#fff;border-color:#1b2329}.pshare .ok{font-size:13px;color:var(--bd);font-weight:800}
.hint{font-size:13px;color:var(--mut);margin-top:8px}
section{padding:22px 0}
h2{font-size:23px;margin:0 0 12px}
h3{font-size:17px;margin:0 0 6px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 1px 2px rgba(20,40,25,.04);min-width:0}
.card p{margin:0;font-size:15px;color:#2c373f}
.tag{display:inline-block;font-size:12px;font-weight:900;color:var(--bd);background:#e5ebfa;border-radius:99px;padding:2px 10px;margin-bottom:8px}
.rule{border-left:6px solid var(--b)}
.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:14.5px;background:#fff}th,td{border:1px solid var(--line);padding:8px 10px;text-align:left;vertical-align:top}th{background:#e5ebfa}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.steps .card::before{counter-increment:s;content:counter(s);display:inline-flex;width:30px;height:30px;border-radius:50%;background:var(--b);color:#fff;font-weight:900;align-items:center;justify-content:center;margin-bottom:8px}
details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:0 0 10px}
summary{font-weight:800;cursor:pointer}details p{margin:8px 0 0;color:#2c373f}
footer{padding:26px 0 36px;text-align:center;font-size:13px;color:var(--mut)}footer a{color:var(--mut)}
@media(max-width:820px){.hero,.grid3,.grid2,.steps{grid-template-columns:minmax(0,1fr)}.mascot{width:150px}}</style><?php if (($_SERVER['HTTP_HOST'] ?? '') === 'proto.exbridge.jp'): ?><script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script><?php endif; ?></head><body>
<header><div class="wrap"><a class="brand" href="./"><img class="brand-mark" src="https://exbridge.jp/images/logo-mark-128.png" width="32" height="32" alt="株式会社エクスブリッジ">Kurage 社内研修</a></div></header>
<main class="wrap">
<div class="hero">
  <div>
    <span class="eyebrow">飲食・介護・製造・小売など、決まりをよく直す職場へ</span>
    <h1>手順書から確認テスト。<br>変わった所だけ受け直し。</h1>
    <p class="lead">会社の手順書・規程をもとに、AI が教材と確認テストの下書きを作ります。担当の人が元の文と見比べて承認した問題だけが、社員のスマホに出ます。</p>
    <div class="pshare">
      <a class="btn xb" target="_blank" rel="noopener" href="https://x.com/intent/post?<?= e(http_build_query(array('text' => $share, 'url' => $url . '#ref=x-share-kkenshu'))) ?>">𝕏 Xで共有</a>
      <button class="btn cp" type="button" data-copy="<?= e($share . "\n" . $url . '#ref=copy-kkenshu') ?>">紹介文とURLをコピー</button>
      <span class="ok" hidden>コピーしました</span>
    </div>
    <div class="btns"><a class="btn" href="kkenshu.php?p=courses&amp;as=admin">作る側の画面を開く</a> <a class="btn ghost" href="kkenshu.php?as=learner">受ける側の画面を開く</a><?php if ($kapp !== ''): ?> <a class="btn ghost" href="https://kappstore.exbridge.jp/app.php?id=<?= e($kapp) ?>#ref=kkenshu-demo">導入版を見る</a><?php endif; ?></div>
    <p class="hint">架空の飲食店の見本が入っています。あなた専用で、2日で消えます。デモの AI は回数に上限があります。</p>
  </div>
  <img class="mascot" src="kkenshu-mascot.png" width="213" height="240" alt="Kurage のマスコット">
</div>
<section><h2>まず試すこと</h2><div class="steps">
  <div class="card"><h3>手順書を新しい版にする</h3><p>「厨房の衛生のきまり」→「資料を改訂する」→「見本の新しい版を入れる」。変わった3行と、止まる3問が出ます。</p><p style="margin-top:10px"><a href="kkenshu.php?p=revise&amp;id=1&amp;as=admin">改訂の画面を開く</a></p></div>
  <div class="card"><h3>AI に作り直してもらう</h3><p>止まった問題の「AI に作り直してもらう」を押すと、新しい行から1問できます。元の行と見比べて承認します。</p><p style="margin-top:10px"><a href="kkenshu.php?p=qs&amp;id=1&amp;as=admin">問題の確認を開く</a></p></div>
  <div class="card"><h3>受講者の画面にする</h3><p>上の「受講者の画面にする」を押すと、前に終えた人に、変わった所の問題だけが出ているのが見えます。</p><p style="margin-top:10px"><a href="kkenshu.php?p=progress&amp;id=1&amp;as=admin">進み具合を開く</a></p></div>
</div></section>
<section><h2>できること</h2><div class="grid3">
  <div class="card"><span class="tag">問題作り</span><h3>1行から1問</h3><p>出題する行は、仕事を知っている人が選びます。AI は候補を出し、選ばれた行から教材の文と4択の問題を作ります。</p></div>
  <div class="card"><span class="tag">承認</span><h3>元の行を横に見て直す</h3><p>答えを伏せて AI に解かせ、答えが1つに決まらない問題などに印を付けます。承認するまで、社員には出ません。</p></div>
  <div class="card"><span class="tag">改訂</span><h3>変わった行の問題だけ止まる</h3><p>前の版と行ごとに比べます。番号のずれや全角・半角の違いは、変わったと数えません。</p></div>
  <div class="card"><span class="tag">受け直し</span><h3>終えた人には、その問題だけ</h3><p>前の決まりと今の決まりを並べて見せてから、変わった所の問題を出します。</p></div>
  <div class="card"><span class="tag">進み具合</span><h3>部署ごと・問題ごと</h3><p>済んだ人・受け直しの人・まだの人と、間違いの多い問題が分かります。CSV でも出せます。</p></div>
  <div class="card"><span class="tag">置き場所</span><h3>自社のサーバーと社内の AI</h3><p>PHP が動くサーバーに置きます。社内で動かす AI につなげば、手順書の文を社外へ出さずに使えます。</p></div>
</div></section>
<section><h2>できないこと</h2><div class="card rule"><p>法律で決められた教育の代わりにはなりません。AI の問題の正しさは約束しません。変わった行と同じ内容をほかの行にも書いている場合、そちらは自動では見つかりません。期限の知らせのメールは出ません。動画の教材は作れません。受ける人に実際に使ってもらった試験は、まだしていません。</p></div></section>
<section><h2>よくある質問</h2><?php foreach ($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</main>
<footer>株式会社エクスブリッジ　<a href="https://exbridge.jp/">exbridge.jp</a></footer>
<script>document.querySelectorAll('.cp').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard.writeText(b.dataset.copy).then(function(){var o=b.parentNode.querySelector('.ok');o.hidden=false;setTimeout(function(){o.hidden=true},2000)})})})</script>
</body></html>
