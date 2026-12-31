<?php
/**
 * Kurage 社内研修（kkenshu）
 *
 * 会社の手順書・規程から、AI が教材と確認テストの下書きを作り、担当の人が元の文と見比べて承認する。
 * 手順書を改訂すると、変わった行の問題だけを止めて作り直し、その問題だけを受け直してもらう。
 *
 *   ?p=        受ける研修      ?p=learn 教材を読む   ?p=test 確認テスト
 *   ?p=courses 研修の一覧      ?p=course  ?p=course_edit  ?p=revise 資料の登録・改訂  ?p=pick 出題する行  ?p=qs 問題の確認  ?p=q_edit
 *   ?p=progress 進み具合       ?p=csv     ?p=users  ?p=user_edit  ?p=users_bulk まとめて登録  ?p=depts 部署  ?p=settings
 *
 *   ?p=mcp     AI の入口（MCP。合言葉つき。承認する・配信する・消す命令は無い）
 *
 * 置くもの: kkenshu.php / kkenshu_lib.php / kkenshu_core.php / kkenshu_pages.php / kkenshu_mcp.php / kkenshu-mascot.png / lib/ / kkenshu_config.php
 * データ : kkenshu_data/（SQLite。初回に .htaccess で外から読めないようにする）
 * 必要  : PHP 8.1 以上・PDO SQLite・mbstring・curl（PDF と Word は、ブラウザの中で文字を取り出す）
 *
 * MIT License / (c) 株式会社エクスブリッジ
 */
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo');
define('KS_HOME', PHP_SAPI === 'cli' && !getenv('KS_WEB_TEST') ? __DIR__ : dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? __FILE__)));
if (is_file(KS_HOME . '/kkenshu_config.php')) require KS_HOME . '/kkenshu_config.php';
function ks_def(string $k, $v): void { if (!defined($k)) define($k, $v); }
ks_def('KS_ORG_NAME', '株式会社サンプル');       // 画面に出す会社の名前
ks_def('KS_SETUP_PASS', '');                    // 最初の1人を登録するときだけ使う合言葉（空のままでは登録できない）
ks_def('KS_API_BASE', '');                      // AI（OpenAI 互換の API）の URL
ks_def('KS_API_KEY', '');
ks_def('KS_MODEL', '');
ks_def('KS_JSON_MODE', true);                   // 'schema'＝形まで指定する・true＝JSON とだけ指定する・false＝指定しない
ks_def('KS_EXTRA_PARAMS', array());             // AI の会社ごとの追加の指定
ks_def('KS_AI_TIMEOUT', 90);
ks_def('KS_CONTEXT_CHARS', 6000);               // 1回で AI に渡す資料の文字数の上限
ks_def('KS_DAY_MAX', 500);                      // 1日の AI の回数（1問作るのを1回と数える）
ks_def('KS_PERSON_HOUR', 100);                  // 1人の1時間の AI の回数
ks_def('KS_MCP_TOKEN', '');                     // AI の入口（MCP）の合言葉。24字以上。空なら閉じている
ks_def('KS_DATA_DIR', KS_HOME . '/kkenshu_data');
ks_def('KS_DEMO', false);
ks_def('KS_BRAND_COLOR', '#2f55b8');
const KS_NAME = 'Kurage 社内研修';
const KS_SCHEMA = 1;
const KS_PASS_MIN = 10;
const KS_DOC_MAX = 100000;                      // 1つの資料の文字数
const KS_LINE_MAX = 1500;                       // 1つの研修の行の数
require __DIR__ . '/kkenshu_lib.php';
require __DIR__ . '/kkenshu_core.php';
require __DIR__ . '/kkenshu_pages.php';
if (KS_DEMO) require KS_HOME . '/demo_seed/seed.php';

if (PHP_SAPI !== 'cli' || getenv('KS_WEB_TEST')) ks_main();
function ks_main(): void
{
    header('Referrer-Policy: same-origin');
    if (ks_get_s('p') === 'mcp') { require __DIR__ . '/kkenshu_mcp.php'; ks_mcp_main(); return; }
    ks_session_start(); $p = ks_get_s('p'); $id = ks_get_i('id');
    if (KS_DEMO && isset(ks_roles()[ks_get_s('as')])) $_SESSION['ks_demo_role'] = ks_get_s('as');   // デモの入口から、役割を選んで開く
    if (KS_DEMO && $p === 'role') { if (ks_post() && ks_csrf_ok() && isset(ks_roles()[ks_post_s('role')])) $_SESSION['ks_demo_role'] = ks_post_s('role'); ks_go(ks_u(($_SESSION['ks_demo_role'] ?? 'admin') === 'learner' ? '' : 'courses')); return; }
    if (!ks_me()) { ks_page_login(); return; }
    if (ks_post() && !$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { ks_404('送ったファイルが大きすぎて、受け取れませんでした', 413); return; }
    if (ks_post() && !ks_csrf_ok()) { ks_404('画面が古くなっています。前の画面を開き直して、もう一度送ってください', 400); return; }
    $all = array('', 'learn', 'test', 'logout', 'password');
    $staff = array('courses', 'course', 'course_edit', 'course_state', 'revise', 'pick', 'cand', 'make', 'qs', 'q_edit', 'q_act', 'progress', 'csv', 'version');
    $admin = array('users', 'user_edit', 'users_bulk', 'depts', 'settings');
    $ok = in_array($p, $all, true) || (ks_office() && in_array($p, $staff, true)) || (ks_admin() && in_array($p, $admin, true));
    if (KS_DEMO && in_array($p, array('user_edit', 'users_bulk', 'password', 'logout'), true)) $ok = false;
    if (!$ok) { ks_404(); return; }
    ('ks_page_' . ($p === '' ? 'home' : $p))($id);
}
