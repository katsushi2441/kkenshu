<?php
/** Kurage 社内研修 — 画面。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);

/* ================= ログイン ================= */
function ks_page_login(): void
{
    $first = ks_count('SELECT COUNT(*) FROM users') === 0; $err = ''; $login = ks_post_s('login', 60); $name = ks_post_s('name', 60);
    $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if (ks_post() && isset($_POST['enter'])) {
        if (!ks_csrf_ok()) $err = '画面が古くなっています。もう一度入れてください。';
        elseif (!ks_gate('gate.json', $login)) $err = '続けて間違えたため、しばらく入れません。10分ほど待ってください。';
        elseif ($first) {
            if (KS_SETUP_PASS === '' || !hash_equals(KS_SETUP_PASS, is_string($_POST['setup'] ?? null) ? $_POST['setup'] : '')) $err = '登録の合言葉が違います（設定ファイルの KS_SETUP_PASS）。';
            elseif ($name === '' || !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $login)) $err = '名前と、入るときの名前（半角の英数字）を入れてください。';
            elseif (($err = ks_pass_check($pw, $login)) === '') {
                $id = ks_tx(fn() => ks_count('SELECT COUNT(*) FROM users') ? 0 : ks_insert('users', array('login' => $login, 'name' => $name, 'role' => 'admin', 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'stamp' => ks_new_stamp())));
                if ($id) { ks_gate('gate.json', $login, true); ks_enter(ks_get('users', $id)); ks_log('最初の1人を登録した'); ks_go(ks_u('courses')); return; }
                $err = 'もう登録されています。';
            }
        } else {
            $u = ks_one('SELECT * FROM users WHERE login = ?', array($login));
            // 名前が無いときも同じだけ時間を使う（登録があるかどうかを、かかる時間から分からないように）
            $hit = password_verify($pw, $u ? $u['hash'] : '$2y$10$1atPin6PcKS3MbtDcVAfOuSbV5vjP/whyxyihdOtkqLr4q1F6btAi') && $u && (int)$u['active'] === 1;
            if ($hit) { ks_gate('gate.json', $login, true); ks_enter($u); ks_go(ks_u()); return; }
            $err = '入るときの名前か、合言葉が違います。';
        }
    }
    ks_head(($first ? '最初の1人の登録' : '入る') . '｜' . KS_NAME); ks_top('login');
    echo '<div class="card" style="max-width:480px;margin:20px auto"><h1>' . ($first ? '最初の1人（管理）を登録する' : KS_NAME . 'に入る') . '</h1>' . ks_msgs('', $err) . '<form method="post">' . ks_csrf();
    if ($first) echo '<label class="f" for="setup">登録の合言葉（設定ファイルの KS_SETUP_PASS）</label><input type="password" id="setup" name="setup" autocomplete="off"><label class="f" for="name">名前</label><input type="text" id="name" name="name" value="' . h($name) . '">';
    echo '<label class="f" for="login">入るときの名前</label><input type="text" id="login" name="login" value="' . h($login) . '" autocomplete="username" autocapitalize="none"><label class="f" for="pass">合言葉' . ($first ? '（' . KS_PASS_MIN . '文字以上）' : '') . '</label><input type="password" id="pass" name="pass" autocomplete="' . ($first ? 'new-password' : 'current-password') . '"><p style="margin-top:14px"><button class="btn" name="enter" value="1">' . ($first ? '登録して入る' : '入る') . '</button></p></form></div>';
    ks_foot();
}
function ks_page_logout(int $id): void { if (ks_post()) { $_SESSION = array(); session_regenerate_id(true); } ks_go(ks_u()); }
function ks_page_password(int $id): void
{
    $me = ks_me(); $err = '';
    if (ks_post()) {
        $a = is_string($_POST['now'] ?? null) ? $_POST['now'] : ''; $b = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
        if (!ks_gate('gate.json', $me['login'])) $err = '続けて間違えたため、しばらく変えられません。';
        elseif (!password_verify($a, $me['hash'])) $err = 'いまの合言葉が違います。';
        elseif (($err = ks_pass_check($b, $me['login'])) === '') { ks_gate('gate.json', $me['login'], true); ks_update('users', (int)$me['id'], array('hash' => password_hash($b, PASSWORD_DEFAULT), 'stamp' => ks_new_stamp())); ks_enter(ks_get('users', (int)$me['id'])); ks_flash('合言葉を変えました。'); ks_go(ks_u()); return; }
    }
    ks_begin('自分の合言葉を変える', '', '', $err);
    echo '<div class="card" style="max-width:480px"><form method="post">' . ks_csrf() . '<label class="f" for="now">いまの合言葉</label><input type="password" id="now" name="now" autocomplete="current-password"><label class="f" for="pass">新しい合言葉（' . KS_PASS_MIN . '文字以上）</label><input type="password" id="pass" name="pass" autocomplete="new-password"><p style="margin-top:14px"><button class="btn">変える</button></p></form></div>'; ks_foot();
}

/* ================= 受ける人の画面 ================= */
function ks_page_home(int $id): void
{
    $me = ks_me(); $cards = array();
    foreach (ks_all("SELECT * FROM courses WHERE state = 'open' ORDER BY due_on = '', due_on, id") as $c) {
        if (!ks_is_target((int)$c['id'], $me)) continue;
        $m = ks_mine((int)$c['id'], (int)$me['id']); if ($m['st'] === 'wait' && !$m['done']) continue;
        $cards[array('again' => 0, 'half' => 1, 'yet' => 1, 'wait' => 2, 'done' => 3)[$m['st']]][] = array($c, $m);
    }
    ksort($cards); ks_begin('受ける研修', '');
    if (!$cards) echo '<div class="card"><p>いま受ける研修はありません。</p></div>';
    foreach ($cards as $g) foreach ($g as list($c, $m)) {
        $late = $c['due_on'] !== '' && $c['due_on'] < ks_today() && $m['st'] !== 'done'; $left = $m['all'] - $m['ok'];
        echo '<div class="card"><div class="bar">' . ks_status_tag($m['st']) . ($c['due_on'] !== '' && $m['st'] !== 'done' ? '<span class="mut">' . h($c['due_on']) . ' まで' . ($late ? '　<b class="req">期限を過ぎています</b>' : '') . '</span>' : '') . '</div><h2 style="margin-top:8px;font-size:18px">' . h($c['title']) . '</h2>';
        if ($m['st'] === 'again') echo '<p>元の手順が変わりました。<b>変わった所の ' . $left . '問だけ</b>、受け直してください。</p>';
        elseif ($m['st'] === 'done') echo '<p class="mut">' . h(substr((string)$m['done']['created_at'], 0, 10)) . ' に済み（第' . (int)$m['done']['ver'] . '版）</p>';
        elseif ($m['all']) echo '<p class="mut">全部で ' . $m['all'] . '問' . ($m['ok'] ? '・あと ' . $left . '問' : '') . '</p><div class="pg"><i style="width:' . (int)round(100 * $m['ok'] / $m['all']) . '%"></i></div>';
        echo '<p style="margin-top:10px"><a class="btn' . ($m['st'] === 'done' ? ' ghost' : '') . '" href="' . h(ks_u('learn', array('id' => $c['id']))) . '">' . ($m['st'] === 'done' ? '教材を読み返す' : ($m['st'] === 'again' ? '変わった所を読む' : '始める')) . '</a></p></div>';
    }
    ks_foot();
}
/** 受けてよい研修だけを返す。作る側の人は、下見として配信の前でも開ける。 */
function ks_open_course(int $id): ?array { $c = ks_get('courses', $id); if (!$c) return null; return ($c['state'] === 'open' && ks_is_target($id, ks_me())) ? $c : (ks_office() ? $c + array('preview' => 1) : null); }
function ks_page_learn(int $id): void
{
    $c = ks_open_course($id); if (!$c) { ks_404(); return; } $me = ks_me(); $m = ks_mine($id, (int)$me['id']); $pre = !empty($c['preview']);
    $qs = ks_all("SELECT q.*, l.head, l.body, l.no, EXISTS (SELECT 1 FROM answers a WHERE a.question_id = q.id AND a.user_id = ? AND a.ok = 1) ok FROM questions q JOIN lines l ON l.id = q.line_id WHERE q.course_id = ? AND q.state = 'open' ORDER BY l.no", array((int)$me['id'], $id));
    $again = $m['st'] === 'again' && !$pre; $show = $again ? array_values(array_filter($qs, fn($q) => !(int)$q['ok'])) : $qs;
    ks_begin($c['title'], ''); if ($pre) echo '<div class="info">下見です。受ける人には、この画面が出ます。' . ($c['state'] !== 'open' ? 'まだ配信していません。' : 'あなたは受ける人に入っていないので、答えは記録しません。') . '</div>';
    if ($c['intro'] !== '') echo '<div class="card"><p>' . nl2br(h($c['intro'])) . '</p></div>';
    if ($again) {
        $since = (int)$m['done']['ver']; $ids = array_map(fn($q) => (int)$q['line_id'], $show); $o = '';
        foreach (ks_all("SELECT * FROM changes WHERE course_id = ? AND ver > ? ORDER BY ver, id", array($id, $since)) as $x) if (in_array((int)$x['line_id'], $ids, true) && $x['kind'] !== 'head') $o .= '<div class="src"><small>' . h($x['head']) . '</small>' . ($x['old'] !== '' ? '<div><span class="old">' . h($x['old']) . '</span></div>' : '') . '<div><span class="new">' . h($x['new']) . '</span></div></div>';
        if ($o !== '') echo '<div class="card"><h2>変わった所</h2><p class="mut">上が前の決まり、下がいまの決まりです。</p>' . $o . '</div>';
    }
    foreach ($show as $i => $q) echo '<div class="card"><span class="mut">' . ($i + 1) . '／' . count($show) . ($q['head'] !== '' ? '　' . h($q['head']) : '') . '</span><p class="big" style="margin-top:4px">' . h($q['point'] !== '' ? $q['point'] : $q['body']) . '</p>' . ($q['point'] !== '' ? '<div class="src"><small>元の手順書の文（' . (int)$q['no'] . '行目）</small>' . h($q['body']) . '</div>' : '') . '</div>';
    if (!$show && $m['st'] !== 'done') echo '<div class="card"><p>いま出せる問題がありません。</p></div>';
    if ($show || $m['st'] === 'done') echo '<p style="text-align:center;margin:18px 0">' . ($m['st'] === 'done' && !$pre ? '<b>この研修は済んでいます。</b>' : '<a class="btn" style="font-size:18px;padding:14px 30px" href="' . h(ks_u('test', array('id' => $id))) . '">確認テストへ（' . ($pre ? count($show) : $m['all'] - $m['ok']) . '問）</a>') . '</p>';
    $full = ''; $hd = null; foreach (ks_lines($id) as $l) { if ($l['head'] !== $hd) { $full .= '<h3>' . h($hd = $l['head']) . '</h3>'; } $full .= '<p id="l' . (int)$l['no'] . '" style="margin:0 0 6px">' . h($l['body']) . '</p>'; }
    echo '<details class="box" id="full"><summary>元の手順書を全部読む（第' . (int)$c['ver'] . '版）</summary>' . $full . '</details><script>if(/^#l\d+$/.test(location.hash)){var d=document.getElementById("full");d.open=true;var e=document.querySelector(location.hash);if(e){e.className="new";e.scrollIntoView({block:"center"})}}</script>'; ks_foot();
}
function ks_page_test(int $id): void
{
    $c = ks_open_course($id); if (!$c) { ks_404(); return; } $me = ks_me(); $pre = !empty($c['preview']); $uid = (int)$me['id'];
    if (ks_post()) {
        $qid = (int)ks_post_s('q'); $key = ks_post_s('a', 16); $q = ks_get('questions', $qid);
        if ($pre) { $r = null; if ($q && (int)$q['course_id'] === $id) foreach (array_merge(array($q['correct']), ks_json($q['wrong'])) as $x) if (ks_choice_key($q, $x) === $key) $r = array('ok' => $x === $q['correct'], 'choice' => $x); }
        else $r = ks_answer($id, $uid, $qid, $key);
        if (!$r) { ks_flash('この問題は、いま直しています。次の問題へ進んでください。'); ks_go(ks_u('test', array('id' => $id))); return; }
        $_SESSION['ks_res'] = array('c' => $id, 'q' => $qid) + $r; ks_go(ks_u('test', array('id' => $id, 'r' => 1))); return;
    }
    $res = ks_get_i('r') && ($_SESSION['ks_res']['c'] ?? 0) === $id ? $_SESSION['ks_res'] : null; $m = ks_mine($id, $uid);
    if ($res && ($q = ks_get('questions', (int)$res['q']))) {
        $l = ks_get('lines', (int)$q['line_id']); ks_begin($res['ok'] ? '正解です' : 'ちがいます', '');
        echo '<div class="card"><p class="mut">' . h($q['q']) . '</p><p class="big">' . ($res['ok'] ? ks_tag('ok', '正解') . ' ' . h($q['correct']) : ks_tag('over', 'あなたの答え') . ' ' . h($res['choice']) . '<br>' . ks_tag('ok', '正しい答え') . ' ' . h($q['correct'])) . '</p>' . ($q['why'] !== '' ? '<p>' . h($q['why']) . '</p>' : '')
           . '<div class="src"><small>元の手順書の文' . ($l['head'] !== '' ? '（' . h($l['head']) . '）' : '') . '</small>' . h($q['src']) . '</div><p><a href="' . h(ks_u('learn', array('id' => $id))) . '#l' . (int)$l['no'] . '">前後の文も読む</a></p>' . (!$res['ok'] && !$pre ? '<p class="mut">この問題は、あとでもう一度出ます。</p>' : '') . '</div>';
        $end = $pre ? false : $m['st'] === 'done';
        echo '<p style="text-align:center;margin:18px 0"><a class="btn" style="font-size:18px;padding:14px 30px" href="' . h($end ? ks_u('test', array('id' => $id)) : ks_u('test', array('id' => $id) + ($pre ? array('after' => (int)$q['id']) : array()))) . '">' . ($end ? '終わりの画面へ' : '次へ') . '</a></p>'; ks_foot(); return;
    }
    if ($pre) $q = ks_one("SELECT q.* FROM questions q JOIN lines l ON l.id = q.line_id WHERE q.course_id = ? AND q.state = 'open' AND l.no > COALESCE((SELECT l2.no FROM questions q2 JOIN lines l2 ON l2.id = q2.line_id WHERE q2.id = ?), 0) ORDER BY l.no LIMIT 1", array($id, ks_get_i('after')));
    else $q = ks_next_q($id, $uid);
    if (!$q) {
        ks_begin($pre ? '下見は終わりです' : ($m['st'] === 'done' ? '済みました' : '確認テスト'), '');
        echo '<div class="card" style="text-align:center"><p class="big">' . h($c['title']) . '</p><p>' . ($pre ? '受ける人には、終わりの画面が出ます。' : ($m['st'] === 'done' ? h(ks_me()['name']) . ' さんは、' . $m['all'] . '問すべてに正解しました。（第' . (int)$m['done']['ver'] . '版・' . h(substr((string)$m['done']['created_at'], 0, 16)) . '）' : 'いま出せる問題がありません。')) . '</p><a class="btn" href="' . h($pre ? ks_u('course', array('id' => $id)) : ks_u()) . '">' . ($pre ? '研修の画面へ戻る' : '受ける研修の一覧へ') . '</a></div>'; ks_foot(); return;
    }
    $ch = array_merge(array($q['correct']), ks_json($q['wrong'])); shuffle($ch); ks_begin('確認テスト', '');
    if (!$pre) echo '<div class="mut">' . h($c['title']) . '　あと ' . ($m['all'] - $m['ok']) . '問</div><div class="pg"><i style="width:' . (int)round(100 * $m['ok'] / max(1, $m['all'])) . '%"></i></div>';
    echo '<div class="card"><p class="big">' . h($q['q']) . '</p><form method="post" action="' . h(ks_u('test', array('id' => $id))) . '">' . ks_csrf() . '<input type="hidden" name="q" value="' . (int)$q['id'] . '">';
    foreach ($ch as $x) echo '<button class="ch" name="a" value="' . ks_choice_key($q, $x) . '">' . h($x) . '</button>'; echo '</form></div>'; ks_foot();
}

/* ================= 研修を作る ================= */
function ks_course_states(): array { return array('draft' => '準備中', 'open' => '配信中', 'close' => '終わり'); }
function ks_course_tag(string $s): string { return ks_tag(array('draft' => 'near', 'open' => 'ok', 'close' => 'gray')[$s], ks_course_states()[$s]); }
function ks_q_states(): array { return array('hold' => '止めている', 'draft' => '確認待ち', 'open' => '社員に出す', 'old' => '使わない'); }
function ks_q_counts(int $c): array { $r = array('hold' => 0, 'draft' => 0, 'open' => 0, 'old' => 0); foreach (ks_all('SELECT state, COUNT(*) n FROM questions WHERE course_id = ? GROUP BY state', array($c)) as $x) $r[$x['state']] = (int)$x['n']; return $r; }
function ks_page_courses(int $id): void
{
    ks_begin('研修を作る', 'courses', ks_a('研修を足す', 'course_edit', array(), 'btn sm')); $rows = array();
    foreach (ks_all('SELECT * FROM courses ORDER BY state = \'close\', id') as $c) {
        $q = ks_q_counts((int)$c['id']); $p = $c['state'] === 'open' ? ks_people((int)$c['id']) : array(); $st = array_count_values(array_column($p, 'st'));
        $rows[] = array('<a href="' . h(ks_u('course', array('id' => $c['id']))) . '"><b>' . h($c['title']) . '</b></a><br>' . ks_course_tag($c['state']) . ' <span class="mut">資料 第' . (int)$c['ver'] . '版</span>', ($q['hold'] ? ks_tag('over', '止めている ' . $q['hold'] . '問') . ' ' : '') . ($q['draft'] ? ks_tag('near', '確認待ち ' . $q['draft'] . '問') . ' ' : '') . '<span class="nw">出している ' . $q['open'] . '問</span>', $p ? '済み ' . ($st['done'] ?? 0) . '／' . count($p) . '人' . (!empty($st['again']) ? '　' . ks_tag('over', '受け直し ' . $st['again'] . '人') : '') : '<span class="mut">—</span>', $c['due_on'] !== '' ? h($c['due_on']) : '<span class="mut">—</span>');
    }
    echo '<div class="card">' . ks_table(array('研修', '問題', '受けた人', '期限'), $rows, 'まだありません。「研修を足す」から始めてください。', true) . '</div>';
    echo '<div class="info">順番：①研修を足す → ②手順書の文を入れる → ③出題する行を選ぶ → ④AI が作った問題を、元の行と見比べて承認する → ⑤受ける人を決めて配信する</div>'; ks_foot();
}
function ks_page_course_edit(int $id): void
{
    $c = $id ? ks_get('courses', $id) : null; if ($id && !$c) { ks_404(); return; } $err = ''; $me = ks_me();
    $spec = array(array('k' => 'title', 'l' => '研修の名前', 'req' => 1, 'max' => 100, 'w' => 1, 'ph' => '例 厨房の衛生のきまり'), array('k' => 'intro', 'l' => '受ける人へのひとこと', 't' => 'textarea', 'max' => 1000, 'w' => 1), array('k' => 'due_on', 'l' => '期限（無ければ空）', 't' => 'date', 'max' => 10));
    $v = $c ?? array(); $ds = ks_all('SELECT * FROM depts ORDER BY id'); $us = ks_all("SELECT u.*, COALESCE(d.name, '部署なし') dept FROM users u LEFT JOIN depts d ON d.id = u.dept_id WHERE u.active = 1 ORDER BY u.dept_id, u.name");
    $on = array('dept' => array(), 'user' => array()); if ($id) foreach (ks_all('SELECT * FROM targets WHERE course_id = ?', array($id)) as $t) $on[$t['kind']][(int)$t['ref']] = 1;
    if (ks_post() && isset($_POST['del']) && $c) { if (!ks_admin()) { ks_404(); return; } ks_exec('DELETE FROM courses WHERE id = ?', array($id)); ks_log('研修を消した：' . $c['title']); ks_flash('研修を消しました。'); ks_go(ks_u('courses')); return; }
    if (ks_post()) {
        list($v, $err) = ks_read($spec, $_POST); $on = array('dept' => array(), 'user' => array());
        foreach (array('dept' => $ds, 'user' => $us) as $k => $list) { $in = is_array($_POST[$k] ?? null) ? $_POST[$k] : array(); foreach ($list as $x) if (in_array((string)$x['id'], $in, true)) $on[$k][(int)$x['id']] = 1; }
        $v['due_on'] = str_replace('/', '-', mb_convert_kana($v['due_on'], 'as')); if ($v['due_on'] !== '' && (!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $v['due_on'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]))) $err = $err ?: '期限は 2026-04-01 の形で入れてください。'; elseif ($v['due_on'] !== '') $v['due_on'] = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        if ($err === '') {
            $new = !$c; $id = ks_tx(function () use ($c, $id, $v, $on) { if ($c) ks_update('courses', $id, $v); else $id = ks_insert('courses', $v); ks_exec('DELETE FROM targets WHERE course_id = ?', array($id)); foreach ($on as $k => $r) foreach (array_keys($r) as $x) ks_insert('targets', array('course_id' => $id, 'kind' => $k, 'ref' => $x)); return $id; });
            ks_log(($new ? '研修を足した：' : '研修を直した：') . $v['title']); ks_flash('保存しました。' . ($new ? '次に、手順書の文を入れてください。' : '')); ks_go($new ? ks_u('revise', array('id' => $id)) : ks_u('course', array('id' => $id))); return;
        }
    }
    $x = '<h3 class="g">受ける人</h3><div>'; foreach ($ds as $d) $x .= '<label class="c"><input type="checkbox" name="dept[]" value="' . (int)$d['id'] . '"' . (isset($on['dept'][(int)$d['id']]) ? ' checked' : '') . '> <span>' . h($d['name']) . '（全員）</span></label>'; if (!$ds) $x .= '<p class="mut">部署がまだありません。管理の人が「部署」で足せます。</p>';
    $x .= '</div><details class="box"' . ($on['user'] ? ' open' : '') . '><summary>1人ずつ足す</summary>'; foreach ($us as $u) $x .= '<label class="c"><input type="checkbox" name="user[]" value="' . (int)$u['id'] . '"' . (isset($on['user'][(int)$u['id']]) ? ' checked' : '') . '> <span>' . h($u['name']) . '<span class="mut">（' . h($u['dept']) . '）</span></span></label>'; $x .= '</details>';
    ks_edit_form($c ? '研修を直す' : '研修を足す', $spec, $v, $err, 'courses', '', $x, $c && ks_admin() ? 'この研修を、受けた記録ごと消す' : '');
}
function ks_course_bar(array $c, string $on): string
{
    $q = ks_q_counts((int)$c['id']); $o = '<div class="bar noprint" style="margin-bottom:6px">';
    foreach (array('course' => 'まとめ', 'revise' => (int)$c['ver'] ? '資料を改訂する' : '資料を入れる', 'pick' => '出題する行', 'qs' => '問題の確認' . ($q['hold'] + $q['draft'] ? '（' . ($q['hold'] + $q['draft']) . '）' : '')) as $p => $t) $o .= '<a class="btn sm ' . ($p === $on ? '' : 'ghost') . '" href="' . h(ks_u($p, array('id' => $c['id']))) . '">' . h($t) . '</a>';
    return $o . '</div>';
}
function ks_page_course(int $id): void
{
    $c = ks_get('courses', $id); if (!$c) { ks_404(); return; } $q = ks_q_counts($id); $p = ks_people($id); $st = array_count_values(array_column($p, 'st'));
    ks_begin($c['title'], 'courses', ks_a('名前・期限・受ける人を直す', 'course_edit', array('id' => $id)) . ks_a('受ける人の画面で見る', 'learn', array('id' => $id))); echo ks_course_bar($c, 'course');
    $todo = array(); if (!(int)$c['ver']) $todo[] = '<a href="' . h(ks_u('revise', array('id' => $id))) . '">手順書の文を入れる</a>'; elseif (!array_sum($q)) $todo[] = '<a href="' . h(ks_u('pick', array('id' => $id))) . '">出題する行を選んで、問題を作る</a>';
    if ($q['hold']) $todo[] = '<a href="' . h(ks_u('qs', array('id' => $id))) . '">元の行が変わって止めている問題（' . $q['hold'] . '問）を、作り直すか確かめる</a>'; if ($q['draft']) $todo[] = '<a href="' . h(ks_u('qs', array('id' => $id))) . '">確認待ちの問題（' . $q['draft'] . '問）を、元の行と見比べる</a>'; if (!$p) $todo[] = '<a href="' . h(ks_u('course_edit', array('id' => $id))) . '">受ける人を決める</a>';
    if ($todo) echo '<div class="note"><b>つぎにすること</b><ul style="margin:4px 0">' . implode('', array_map(fn($x) => '<li>' . $x . '</li>', $todo)) . '</ul></div>';
    echo '<div class="grid4"><div class="stat">' . ks_course_tag($c['state']) . '<span>' . ($c['due_on'] !== '' ? h($c['due_on']) . ' まで' : '期限なし') . '</span></div><div class="stat"><b>' . $q['open'] . '</b><span>社員に出している問題</span></div><a class="stat" href="' . h(ks_u('progress', array('id' => $id))) . '"><b>' . ($st['done'] ?? 0) . '／' . count($p) . '</b><span>済んだ人</span></a><a class="stat" href="' . h(ks_u('progress', array('id' => $id))) . '"><b class="' . (!empty($st['again']) ? 'ng' : '') . '">' . ($st['again'] ?? 0) . '</b><span>受け直しの人</span></a></div>';
    echo '<div class="card"><h2>配信</h2><form method="post" action="' . h(ks_u('course_state', array('id' => $id))) . '">' . ks_csrf();
    if ($c['state'] === 'open') echo '<p>受ける人の画面に出ています。</p><button class="btn gray sm" name="to" value="close">終わりにする（受ける人の画面から消える・記録は残る）</button>'; else echo '<p>' . ($c['state'] === 'draft' ? 'まだ社員には見えません。' : '終わりにした研修です。') . '承認した問題 ' . $q['open'] . '問を、' . count($p) . '人に出します。</p><button class="btn" name="to" value="open">配信する</button>'; echo '</form></div>';
    $rows = array(); foreach (ks_all('SELECT ver, note, by_, src, created_at, LENGTH(body) n FROM versions WHERE course_id = ? ORDER BY ver DESC', array($id)) as $x) { $k = array_count_values(array_column(ks_all('SELECT kind FROM changes WHERE course_id = ? AND ver = ?', array($id, (int)$x['ver'])), 'kind')); $rows[] = array('<a href="' . h(ks_u('version', array('id' => $id, 'v' => $x['ver']))) . '">第' . (int)$x['ver'] . '版</a>', h(substr((string)$x['created_at'], 0, 16)), h($x['by_']), h($x['note']) . ($k ? '<br><span class="mut">直した ' . ($k['chg'] ?? 0) . '行・足した ' . ($k['add'] ?? 0) . '行・消した ' . ($k['gone'] ?? 0) . '行</span>' : '')); }
    echo '<div class="card"><h2>資料の版</h2>' . ks_table(array('版', '入れた日', '入れた人', '変えた所'), $rows, 'まだ資料がありません。', true) . '</div>'; ks_foot();
}
function ks_page_course_state(int $id): void
{
    $c = ks_get('courses', $id); if (!$c || !ks_post()) { ks_404(); return; } $to = ks_post_s('to');
    if ($to === 'open') { if (!ks_q_counts($id)['open']) ks_flash('配信していません。承認した問題が1つもありません。'); elseif (!ks_course_users($id)) ks_flash('配信していません。受ける人が決まっていません。'); else { ks_update('courses', $id, array('state' => 'open')); ks_log('配信した：' . $c['title']); ks_flash('配信しました。受ける人の画面に出ています。メールなどの知らせは出ないので、受ける人に伝えてください。'); } }
    elseif ($to === 'close') { ks_update('courses', $id, array('state' => 'close')); ks_log('終わりにした：' . $c['title']); ks_flash('終わりにしました。'); }
    ks_go(ks_u('course', array('id' => $id)));
}
function ks_page_version(int $id): void
{
    $c = ks_get('courses', $id); $v = $c ? ks_one('SELECT * FROM versions WHERE course_id = ? AND ver = ?', array($id, ks_get_i('v'))) : null; if (!$v) { ks_404(); return; }
    ks_begin($c['title'] . '　第' . (int)$v['ver'] . '版', 'courses', ks_a('研修へ戻る', 'course', array('id' => $id))); $o = ''; foreach (ks_all('SELECT * FROM changes WHERE course_id = ? AND ver = ? ORDER BY id', array($id, (int)$v['ver'])) as $x) $o .= ks_change_html($x);
    if ($o !== '') echo '<div class="card"><h2>前の版から変わった所</h2>' . $o . '</div>'; echo '<div class="card"><h2>この版の全文</h2><p class="mut">' . h($v['src']) . '</p><div style="white-space:pre-wrap;word-break:break-word">' . h($v['body']) . '</div></div>'; ks_foot();
}
function ks_change_html(array $x): string
{
    $n = array('chg' => array('near', '直した'), 'add' => array('ok', '足した'), 'gone' => array('over', '消した'), 'head' => array('near', '見出しが変わった'))[$x['kind'] ?? $x['k']];
    return '<div class="src"><small>' . ks_tag($n[0], $n[1]) . ' ' . h($x['head']) . '</small>' . ($x['old'] !== '' ? '<div><span class="old">' . h($x['old']) . '</span></div>' : '') . ($x['new'] !== '' ? '<div><span class="new">' . h($x['new']) . '</span></div>' : '') . '</div>';
}
/* ----- 資料の登録・改訂 ----- */
function ks_page_revise(int $id): void
{
    $c = ks_get('courses', $id); if (!$c) { ks_404(); return; } $first = !(int)$c['ver']; $last = $first ? null : ks_one('SELECT * FROM versions WHERE course_id = ? AND ver = ?', array($id, (int)$c['ver'])); $err = '';
    $body = $last['body'] ?? ''; $note = ''; $src = $last['src'] ?? '';
    if (ks_post()) {
        $body = is_string($_POST['body'] ?? null) ? str_replace("\r\n", "\n", mb_scrub($_POST['body'], 'UTF-8')) : ''; $note = ks_post_s('note', 200); $src = ks_post_s('src', 200);
        $err = mb_strlen($body) > KS_DOC_MAX ? '資料は ' . number_format(KS_DOC_MAX) . '字までです（いま ' . number_format(mb_strlen($body)) . '字）。章ごとに研修を分けてください。' : ks_body_error($body);
        if ($err === '' && !$first && (int)ks_post_s('ver') !== (int)$c['ver']) $err = '見ているあいだに、ほかの人が資料を改訂しました。画面を開き直してください。';
        if ($err === '' && ($first || isset($_POST['go']))) {
            list($ver, $held) = ks_revise($id, $body, $note, $src, ks_me()['name']); ks_log('資料を入れた：' . $c['title'] . ' 第' . $ver . '版（止めた問題 ' . $held . '問）');
            ks_flash($first ? '資料を入れました。出題する行を選んでください。' : '第' . $ver . '版にしました。' . ($held ? $held . '問を止めました。作り直すか、そのまま使うかを決めてください。' : '止めた問題はありません。')); ks_go(ks_u($first || !$held ? 'pick' : 'qs', array('id' => $id))); return;
        }
        if ($err === '') {   // 改訂は、先に何が起きるかを見せる
            $plan = ks_revise_plan($id, $body); $k = array('chg' => 0, 'add' => 0, 'gone' => 0, 'head' => 0, 'same' => 0); $o = ''; $qs = 0; foreach ($plan as $x) { $k[$x['k']]++; if ($x['k'] === 'same') continue; $qs += $x['q']; $o .= ks_change_html(($x['k'] === 'head' ? array('old' => $x['oldhead'], 'new' => $x['head']) : array()) + $x) . ($x['q'] ? '<p class="mut" style="margin-top:-4px">↑ この行から作った問題があります。' . ($x['k'] === 'gone' ? '使わないことにします。' : '社員に出すのを止めます。') . '</p>' : ''); }
            ks_begin('改訂の確かめ', 'courses'); echo '<div class="card"><p class="big">' . h($c['title']) . '　第' . (int)$c['ver'] . '版 → 第' . ((int)$c['ver'] + 1) . '版</p><p>変わらない ' . $k['same'] . '行・直した ' . $k['chg'] . '行・足した ' . $k['add'] . '行・消した ' . $k['gone'] . '行' . ($k['head'] ? '・見出しが変わった ' . $k['head'] . '行' : '') . '</p><p><b>止める問題は ' . $qs . '問です。</b>ほかの問題と、正解した記録はそのままです。</p>' . ($o !== '' ? $o : '<p class="mut">変わった行はありません。</p>')
              . '<div class="note">止めるのは、変わった行から作った問題だけです。変わった行と同じことをほかの行にも書いている場合、その行は自分では直りません。ここで見つけたら、戻って資料を直してください。</div><form method="post">' . ks_csrf() . '<input type="hidden" name="body" value="' . h($body) . '"><input type="hidden" name="note" value="' . h($note) . '"><input type="hidden" name="src" value="' . h($src) . '"><input type="hidden" name="ver" value="' . (int)$c['ver'] . '"><div class="bar"><button class="btn" name="go" value="1">この内容で改訂する</button><button class="btn gray" type="button" onclick="history.back()">戻って直す</button></div></form></div>'; ks_foot(); return;
        }
    }
    ks_begin($c['title'], 'courses', '', $err); echo ks_course_bar($c, 'revise');
    echo '<div class="card"><h2>' . ($first ? '手順書・規程の文を入れる' : '新しい版の文にする（いまは第' . (int)$c['ver'] . '版）') . '</h2><p class="mut">' . ($first ? '1行が、1つの問題の元になります。' : '下の文を新しい内容に書き換えるか、新しいファイルを選んでください。次の画面で、変わった行と、止まる問題を見てから決められます。') . '見出しの行は「# 」で始めます。社外に出せない内容を入れるときは、AI のつなぎ先を「設定の確かめ」で見てください。</p>'
       . '<div class="info"><b>PDF・Word（.docx）・テキストから入れる</b>（文字は、このブラウザの中で取り出します。下の欄の文と入れ替わります）<br><input type="file" id="file" accept=".pdf,.docx,.txt,.md" style="margin-top:6px"><div id="fst" class="mut"></div></div>'
       . (KS_DEMO && !$first && ks_demo_next($id) !== '' ? '<p><button class="btn ghost sm" type="button" id="dn">見本の新しい版を入れる</button> <span class="mut">3か所を変えた文が入ります</span></p><script>document.getElementById("dn").onclick=function(){document.getElementById("body").value=' . json_encode(ks_demo_next($id), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';document.getElementById("note").value="消毒の時間・手洗いの時間・連絡先を変えた"}</script>' : '')
       . '<form method="post">' . ks_csrf() . '<input type="hidden" name="ver" value="' . (int)$c['ver'] . '"><input type="hidden" name="src" id="src" value="' . h($src) . '"><label class="f" for="body">資料の文</label><textarea id="body" name="body" style="min-height:360px;font-size:14.5px">' . h($body) . '</textarea>' . ($first ? '' : '<label class="f" for="note">変えた所（あとで見る人のためのひとこと）</label><input type="text" id="note" name="note" value="' . h($note) . '" maxlength="200">') . '<p style="margin-top:14px"><button class="btn">' . ($first ? 'この文で始める' : '変わった所を見る') . '</button></p></form></div>'; echo ks_file_js(); ks_foot();
}
/** PDF も Word も、ブラウザの中で文字を取り出す（ファイルはサーバーに送らない）。PDF の途中で折れた行はつなぐ。Word の見出しは「# 」にする。 */
function ks_file_js(): string
{
    return '<script type="module">const $=i=>document.getElementById(i),st=$("fst");'
        . 'const join=t=>{const o=[];for(const l of t.split("\n").map(x=>x.trim())){const p=o.length?o[o.length-1]:"";if(l&&p&&!/[。．：:）)」】！？!?]$/.test(p)&&p.length>=24&&!/^([・●○■◆◇▼#※【(（]|\d{1,3}[.．、)）]|[①-⑳]|第\s*[0-9０-９一二三四五六七八九十]+\s*[章節条])/.test(l))o[o.length-1]=p+l;else o.push(l)}return o.join("\n")};'
        . 'const docx=async f=>{const B=new Uint8Array(await f.arrayBuffer()),V=new DataView(B.buffer),bad=()=>{throw new Error("Word のファイル（.docx）ではないようです。古い形（.doc）は、.docx で保存し直してください。")};let e=B.length-22;while(e>=0&&V.getUint32(e,true)!==0x06054b50)e--;if(e<0)bad();let p=V.getUint32(e+16,true),z=null;for(let i=V.getUint16(e+10,true);i>0&&p+46<=B.length;i--){const n=V.getUint16(p+28,true),name=new TextDecoder().decode(B.subarray(p+46,p+46+n));if(name==="word/document.xml"){const o=V.getUint32(p+42,true),s=o+30+V.getUint16(o+26,true)+V.getUint16(o+28,true);z=[V.getUint16(p+10,true),B.subarray(s,s+V.getUint32(p+20,true)),V.getUint32(p+24,true)];break}p+=46+n+V.getUint16(p+30,true)+V.getUint16(p+32,true)}if(!z)bad();if(z[2]>5e7)throw new Error("文が大きすぎます。");'
        . 'const xml=z[0]===0?new TextDecoder().decode(z[1]):await new Response(new Blob([z[1]]).stream().pipeThrough(new DecompressionStream("deflate-raw"))).text(),D=new DOMParser().parseFromString(xml,"application/xml"),W="http://schemas.openxmlformats.org/wordprocessingml/2006/main",A=(n,k)=>n?n.getAttributeNS(W,k)||"":"",T=(n,k)=>[...n.getElementsByTagNameNS(W,k)],txt=n=>{let t="";const go=x=>{for(const c of x.childNodes){if(c.localName==="t")t+=c.textContent;else if(c.localName==="tab")t+=" ";else if(c.localName==="br")t+="\n";else if(c.localName!=="pPr"&&c.localName!=="Fallback")go(c)}};go(n);return t.trim()},out=[];'
        . 'const walk=x=>{for(const c of x.children){if(c.localName==="p"){const t=txt(c);if(!t)continue;const s=A(T(c,"pStyle")[0],"val"),o=A(T(c,"outlineLvl")[0],"val"),m=s.match(/^(?:heading|見出し)?\s*([1-4])$/i),l=m?+m[1]:(o!==""&&+o<4?+o+1:(/^title$/i.test(s)?1:0));out.push(l?"#".repeat(l)+" "+t.replace(/\n/g," "):t)}else if(c.localName==="tbl"){for(const r of T(c,"tr")){const k=[...r.children].filter(q=>q.localName==="tc").map(q=>txt(q).replace(/\s+/g," ")).filter(q=>q);if(k.length)out.push(k.join(" ／ "))}}else if(c.localName==="sdt"||c.localName==="sdtContent")walk(c)}};const b=T(D,"body")[0];if(!b)bad();walk(b);if(!out.length)throw new Error("文字がありませんでした。");return out.join("\n")};'
        . '$("file").addEventListener("change",async()=>{const f=$("file").files[0];if(!f)return;st.textContent="読んでいます…";try{let t="",m="";if(/\.docx$/i.test(f.name)){t=await docx(f);m="Word で自動で付けた番号（1. 2. など）は取れません。"}'
        . 'else if(/\.pdf$/i.test(f.name)){const L=new URL("lib/pdfjs/",location.href).href,P=await import(L+"pdf.min.js");P.GlobalWorkerOptions.workerSrc=L+"pdf.worker.min.js";const d=await P.getDocument({data:await f.arrayBuffer(),cMapUrl:L+"cmaps/",cMapPacked:true,isEvalSupported:false,useSystemFonts:true}).promise;let e=0;for(let n=1;n<=d.numPages;n++){const c=await(await d.getPage(n)).getTextContent();let l="",y=null;for(const x of c.items){if(!("str" in x))continue;if(y!==null&&Math.abs(x.transform[5]-y)>x.height*0.5&&l&&!l.endsWith("\n"))l+="\n";l+=x.str;if(x.hasEOL)l+="\n";y=x.transform[5]}if(l.trim().length<5)e++;t+=l+"\n"}t=join(t);m=(e?e+"ページは、文字がほとんど取れませんでした（紙を写した画像の可能性があります）。その分は、文を打って足してください。":"")+"表と、ページの上下の文字は並びがくずれることがあります。"}'
        . 'else t=await f.text();$("body").value=t.replace(/\n{3,}/g,"\n\n").trim();$("src").value=f.name;st.textContent=f.name+" から "+$("body").value.length.toLocaleString()+"字を入れました。"+m+"読んで直してから、下のボタンを押してください。"}catch(e){st.textContent="読めませんでした。"+(e.message||"")}});</script>';
}
function ks_json_out(array $o): void { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); }

/* ----- 出題する行 ----- */
function ks_page_pick(int $id): void
{
    $c = ks_get('courses', $id); if (!$c) { ks_404(); return; } if (!(int)$c['ver']) { ks_go(ks_u('revise', array('id' => $id))); return; }
    $live = array(); foreach (ks_all("SELECT line_id, state FROM questions WHERE course_id = ? AND state IN ('open', 'draft', 'hold')", array($id)) as $x) $live[(int)$x['line_id']] = $x['state'];
    $added = array_flip(array_map('intval', array_column(ks_all("SELECT line_id FROM changes WHERE course_id = ? AND ver = ? AND kind = 'add'", array($id, (int)$c['ver'])), 'line_id')));
    ks_begin($c['title'], 'courses'); echo ks_course_bar($c, 'pick'); $csrf = json_encode($_SESSION['ks_csrf'] ?? '');
    echo '<div class="card"><h2>出題する行を選ぶ</h2><p>社員が知らないと困る行に印を付けてください。1行から1問を作ります。<b>どの行が大事かは、仕事を知っている人が決めてください。</b>AI の候補は手がかりで、大事な行を外すことがあります。</p><div class="bar"><button class="btn ghost sm" id="cand" type="button">AI に候補を出してもらう</button><span id="cst" class="mut"></span></div></div><form id="pf" class="card" style="padding-bottom:90px">';
    $hd = null; foreach (ks_lines($id) as $l) { $lid = (int)$l['id']; if ($l['head'] !== $hd) echo '<h3>' . h($hd = $l['head']) . '</h3>'; $q = $live[$lid] ?? ''; echo '<label class="pick"><input type="checkbox" value="' . $lid . '"' . ($q ? ' disabled' : '') . '><span>' . h($l['body']) . ' <span class="tg">' . ($q ? ks_tag($q === 'open' ? 'ok' : 'near', '問題あり・' . ks_q_states()[$q]) : ((int)$l['cand'] ? ks_tag('gray', 'AI の候補') : '')) . (isset($added[$lid]) ? ' ' . ks_tag('ok', 'この版で足した行') : '') . '</span></span></label>'; }
    echo '</form><div class="noprint" style="position:sticky;bottom:0;background:#fff;border:1px solid var(--line);border-radius:14px 14px 0 0;padding:12px 16px;box-shadow:0 -4px 14px rgba(20,30,60,.08)"><div class="bar"><button class="btn" id="mk" type="button" disabled>選んだ行から問題を作る</button><a class="btn ghost" id="toq" href="' . h(ks_u('qs', array('id' => $id))) . '" hidden>できた問題を確かめる</a><span id="mst" class="mut"></span></div><div class="pg" id="mpg" hidden><i style="width:0"></i></div></div>';
    echo '<script>(function(){var f=document.getElementById("pf"),mk=document.getElementById("mk"),s=document.getElementById("mst"),csrf=' . $csrf . ';function sel(){return [].slice.call(f.querySelectorAll("input:checked:not(:disabled)"))}function up(){var n=sel().length;mk.disabled=!n;mk.textContent=n?"選んだ"+n+"行から問題を作る":"選んだ行から問題を作る"}f.addEventListener("change",up);function post(u,k,v){var d=new FormData();d.append("csrf",csrf);if(k)d.append(k,v);return fetch(u,{method:"POST",body:d}).then(function(r){return r.json()})}'
       . 'document.getElementById("cand").onclick=function(){var b=this,c=document.getElementById("cst");b.disabled=true;c.textContent="資料を読んでいます…";post(' . json_encode(ks_u('cand', array('id' => $id)), JSON_HEX_TAG) . ').then(function(j){if(j.ok){location.reload();return}c.textContent=j.msg;b.disabled=false}).catch(function(){c.textContent="つながりませんでした。";b.disabled=false})};'
       . 'mk.onclick=async function(){var a=sel(),ok=0,ng="",p=document.getElementById("mpg");mk.disabled=true;p.hidden=false;f.style.pointerEvents="none";for(var i=0;i<a.length;i++){s.textContent=(i+1)+"／"+a.length+"問目を作っています。1問に10秒ほどかかります…";try{var j=await post(' . json_encode(ks_u('make', array('id' => $id)), JSON_HEX_TAG) . ',"line",a[i].value);if(j.ok){ok++;a[i].checked=false;a[i].disabled=true;a[i].closest("label").querySelector(".tg").textContent="問題を作りました"}else{ng=j.msg;if(j.stop)break}}catch(e){ng="つながりませんでした。"}p.firstChild.style.width=Math.round(100*(i+1)/a.length)+"%"}s.textContent=ok+"問できました。"+(ng?"できなかった行があります："+ng:"");s.dataset.done="1";f.style.pointerEvents="";up();if(ok)document.getElementById("toq").hidden=false}})()</script>'; ks_foot();
}
function ks_page_cand(int $id): void
{
    $c = ks_get('courses', $id); if (!$c || !ks_post()) { ks_404(); return; } $e = ks_take(); if ($e !== '') { ks_json_out(array('ok' => false, 'msg' => $e)); return; } session_write_close();
    list($ids, $e) = ks_ai_pick(ks_lines($id)); if ($e !== '' || !$ids) { ks_json_out(array('ok' => false, 'msg' => $e ?: '候補が出ませんでした。行を自分で選んでください。')); return; }
    ks_tx(function () use ($id, $ids) { ks_exec('UPDATE lines SET cand = 0 WHERE course_id = ?', array($id)); foreach ($ids as $x) ks_exec('UPDATE lines SET cand = 1 WHERE id = ? AND course_id = ?', array($x, $id)); }); ks_json_out(array('ok' => true, 'n' => count($ids)));
}
function ks_page_make(int $id): void
{
    $c = ks_get('courses', $id); if (!$c || !ks_post()) { ks_404(); return; } $from = (int)ks_post_s('from'); $line = (int)ks_post_s('line'); ks_me(); session_write_close();
    if ($from) { $q = ks_get('questions', $from); if (!$q || (int)$q['course_id'] !== $id) { ks_404(); return; } $line = (int)$q['line_id']; }
    list($q, $e) = ks_make($id, $line, $from); if ($e === '') ks_exec('UPDATE lines SET pick = 1 WHERE id = ?', array($line)); ks_json_out($e === '' ? array('ok' => true, 'q' => $q) : array('ok' => false, 'msg' => $e, 'stop' => str_contains($e, '上限') || str_contains($e, '設定がありません')));
}
/* ----- 問題の確認 ----- */
function ks_page_qs(int $id): void
{
    $c = ks_get('courses', $id); if (!$c) { ks_404(); return; } $f = ks_get_s('s'); $all = ks_all("SELECT q.*, l.body line, l.head, l.no, l.gone FROM questions q JOIN lines l ON l.id = q.line_id WHERE q.course_id = ? ORDER BY CASE q.state WHEN 'hold' THEN 0 WHEN 'draft' THEN 1 WHEN 'open' THEN 2 ELSE 3 END, l.no, q.id", array($id)); $n = ks_q_counts($id);
    ks_begin($c['title'], 'courses', ks_a('問題を手で足す', 'q_edit', array('c' => $id))); echo ks_course_bar($c, 'qs');
    echo '<div class="card"><h2>問題の確認</h2><p>元の行と見比べて、答えが1つに決まるか、間違いの選択肢がほんとうに間違いかを見てください。<b>承認するまで、社員には出ません。</b>黄色の印は、AI とプログラムが見つけた怪しい所です。印が無くても、直すところはあります。</p><div class="bar">'; foreach (array('' => '止めている・確認待ち', 'open' => '社員に出す', 'old' => '使わない') as $k => $t) echo '<a class="btn sm ' . ($k === $f ? '' : 'ghost') . '" href="' . h(ks_u('qs', array('id' => $id) + ($k !== '' ? array('s' => $k) : array()))) . '">' . $t . '（' . ($k === '' ? $n['hold'] + $n['draft'] : $n[$k]) . '）</a>'; echo '</div></div>';
    $show = array_filter($all, fn($q) => $f === '' ? in_array($q['state'], array('hold', 'draft'), true) : $q['state'] === $f); if (!$show) echo '<div class="card"><p class="mut">' . ($f === '' ? '確かめる問題はありません。' : 'ありません。') . '</p></div>';
    $near = array(); foreach (ks_lines($id) as $l) $near[(int)$l['no']] = $l; $act = h(ks_u('q_act', array('id' => $id))); $hold = array(); foreach ($all as $q) if ($q['state'] === 'hold') $hold[(int)$q['id']] = 1;
    foreach ($show as $q) {
        $st = $q['state']; $qid = (int)$q['id']; $hid = ks_csrf() . '<input type="hidden" name="q" value="' . $qid . '"><input type="hidden" name="rev" value="' . (int)$q['rev'] . '">'; $no = (int)$q['no'];
        $was = $q['src'] !== $q['line'] ? '<div><span class="old">' . h($q['src']) . '</span></div><div><span class="new">' . h($q['line']) . '</span></div>' : h($q['line']);
        echo '<div class="card" id="q' . $qid . '"><div class="grid2"><div><div class="mut">元の行（' . $no . '行目）' . h($q['head']) . '</div>' . (isset($near[$no - 1]) && $st !== 'old' ? '<div class="ctx">' . h($near[$no - 1]['body']) . '</div>' : '') . '<div class="src">' . $was . '</div>' . (isset($near[$no + 1]) && $st !== 'old' ? '<div class="ctx">' . h($near[$no + 1]['body']) . '</div>' : '') . '</div><div>'
           . '<div>' . ks_tag(array('hold' => 'over', 'draft' => 'near', 'open' => 'ok', 'old' => 'gray')[$st], ks_q_states()[$st]) . ' <span class="mut">' . ($q['made'] === 'ai' ? 'AI が作った' : '人が書いた') . ($q['ok_at'] !== '' ? '・承認 ' . h($q['ok_by'] . ' ' . substr($q['ok_at'], 0, 10)) : '') . '</span></div>'
           . '<p class="mut" style="margin:6px 0 2px">教材：' . h($q['point'] !== '' ? $q['point'] : '（元の行をそのまま出します）') . '</p><p style="font-weight:800;margin:4px 0">' . h($q['q']) . '</p><ul class="ql"><li class="y">' . h($q['correct']) . '（正しい答え）</li>'; foreach (ks_json($q['wrong']) as $w) echo '<li>' . h($w) . '</li>'; echo '</ul>' . ($q['why'] !== '' ? '<p class="mut" style="margin-top:6px">説明：' . h($q['why']) . '</p>' : '');
        if ($st !== 'open' && $st !== 'old') foreach (ks_json($q['flags']) as $x) echo '<div class="note" style="margin:6px 0">' . h($x) . '</div>';
        if ($st === 'draft' && isset($hold[(int)$q['prev']])) echo '<div class="info">止めている前の問題の、代わりの案です。承認すると、前の問題は使わなくなります。前の問題を使うなら、この案は消えます。</div>';
        if ($st === 'draft') echo '<form method="post" action="' . $act . '">' . $hid . '<label class="c"><input type="checkbox" name="seen" value="1" required> <span>元の行と見比べた</span></label><div class="bar" style="margin-top:6px"><button class="btn sm" name="do" value="ok">承認して社員に出す</button>' . ks_a('直す', 'q_edit', array('id' => $qid)) . '<button class="btn ghost sm rm" type="button" data-q="' . $qid . '">AI に作り直してもらう</button><button class="btn gray sm" name="do" value="drop" formnovalidate>使わない</button></div></form>';
        elseif ($st === 'hold') echo '<div class="info">元の行が変わったので、社員に出すのを止めています。</div><div class="bar"><button class="btn sm rm" type="button" data-q="' . $qid . '">AI に作り直してもらう</button>' . ks_a('自分で直す', 'q_edit', array('id' => $qid)) . '<form method="post" action="' . $act . '" class="bar" onsubmit="return confirm(\'意味は変わっていないと確かめましたか？ 受け直しは出ません。\')">' . $hid . '<button class="btn ghost sm" name="do" value="keep">意味は同じなので、このまま使う</button><button class="btn gray sm" name="do" value="drop">使わない</button></form></div>';
        elseif ($st === 'open') echo '<form method="post" action="' . $act . '" class="bar" onsubmit="return confirm(\'社員に出すのをやめますか？\')">' . $hid . ks_a('直す', 'q_edit', array('id' => $qid)) . '<button class="btn gray sm" name="do" value="drop">使わない</button></form>';
        echo '</div></div></div>';
    }
    echo '<script>document.querySelectorAll(".rm").forEach(function(b){b.onclick=function(){var d=new FormData(),t=b.textContent;d.append("csrf",' . json_encode($_SESSION['ks_csrf'] ?? '') . ');d.append("from",b.dataset.q);b.disabled=true;b.textContent="作っています…（10秒ほど）";fetch(' . json_encode(ks_u('make', array('id' => $id)), JSON_HEX_TAG) . ',{method:"POST",body:d}).then(function(r){return r.json()}).then(function(j){if(j.ok){location.href=' . json_encode(ks_u('qs', array('id' => $id)), JSON_HEX_TAG) . '+"#q"+j.q;location.reload();return}alert(j.msg);b.disabled=false;b.textContent=t}).catch(function(){alert("つながりませんでした。");b.disabled=false;b.textContent=t})}})</script>'; ks_foot();
}
function ks_page_q_act(int $id): void
{
    $c = ks_get('courses', $id); $q = ks_get('questions', (int)ks_post_s('q')); if (!$c || !ks_post() || !$q || (int)$q['course_id'] !== $id) { ks_404(); return; } $rev = (int)ks_post_s('rev'); $by = ks_me()['name']; $do = ks_post_s('do'); $e = '';
    if ($do === 'ok') { $e = empty($_POST['seen']) ? '承認していません。元の行と見比べてから、印を付けてください。' : ks_approve((int)$q['id'], $rev, $by); $ok = '承認しました。' . ($c['state'] === 'open' ? '受ける人の画面に、この問題が出ます。' : '配信すると、社員に出ます。'); }
    elseif ($do === 'keep') { $e = ks_keep((int)$q['id'], $rev, $by); $ok = 'このまま使います。正解した人の受け直しは出ません。'; }
    elseif ($do === 'drop') { if ((int)$q['rev'] !== $rev) $e = '画面が古くなっています。開き直してください。'; else ks_retire($q); $ok = '使わないことにしました。'; }
    else { ks_404(); return; }
    if ($e === '') ks_log(array('ok' => '問題を承認した：', 'keep' => '問題をそのまま使うことにした：', 'drop' => '問題を使わないことにした：')[$do] . $q['q']);
    ks_flash($e !== '' ? $e : $ok); ks_go(ks_u('qs', array('id' => $id) + ($q['state'] === 'open' ? array('s' => 'open') : array())));
}
function ks_page_q_edit(int $id): void
{
    $q = $id ? ks_get('questions', $id) : null; $cid = $q ? (int)$q['course_id'] : ks_get_i('c'); $c = ks_get('courses', $cid); if (!$c || ($id && !$q) || ($q && $q['state'] === 'old')) { ks_404(); return; }
    $lines = ks_lines($cid); $err = ''; $w = $q ? ks_json($q['wrong']) : array(); $v = $q ? array('q' => $q['q'], 'correct' => $q['correct'], 'w1' => $w[0] ?? '', 'w2' => $w[1] ?? '', 'w3' => $w[2] ?? '', 'point' => $q['point'], 'why' => $q['why'], 'line_id' => $q['line_id']) : array();
    $spec = array(); if (!$q) { $live = array_flip(array_map('intval', array_column(ks_all("SELECT line_id FROM questions WHERE course_id = ? AND state IN ('open', 'draft', 'hold')", array($cid)), 'line_id'))); $o = array('' => '（選んでください）'); foreach ($lines as $l) if (!isset($live[(int)$l['id']])) $o[(int)$l['id']] = $l['no'] . '行目　' . mb_strimwidth($l['body'], 0, 90, '…'); $spec[] = array('k' => 'line_id', 'l' => '元の行', 't' => 'select', 'o' => $o, 'req' => 1, 'w' => 1); }
    $spec = array_merge($spec, array(array('k' => 'q', 'l' => '問題', 'req' => 1, 'max' => 300, 'w' => 1), array('k' => 'correct', 'l' => '正しい答え', 'req' => 1, 'w' => 1), array('k' => 'w1', 'l' => '間違い 1', 'req' => 1, 'w' => 1), array('k' => 'w2', 'l' => '間違い 2', 'req' => 1, 'w' => 1), array('k' => 'w3', 'l' => '間違い 3', 'req' => 1, 'w' => 1), array('k' => 'point', 'l' => '教材に出す文（空なら元の行をそのまま出します）', 'max' => 300, 'w' => 1), array('k' => 'why', 'l' => '答えのあとに出す説明', 'max' => 400, 'w' => 1)));
    if (ks_post()) {
        list($v, $err) = ks_read($spec, $_POST); $x = array('q' => $v['q'], 'correct' => $v['correct'], 'wrong' => array($v['w1'], $v['w2'], $v['w3']), 'point' => $v['point'], 'why' => $v['why']); if ($err === '') $err = ks_q_error($x); $lid = $q ? (int)$q['line_id'] : (int)$v['line_id'];
        if ($err === '') {
            $again = !empty($_POST['again']); $r = ks_tx(function () use ($q, $x, $lid, $cid, $c, $lines, $again) {
                $l = ks_get('lines', $lid); if (!$l || (int)$l['gone'] || (int)$l['course_id'] !== $cid) return '元の行が、いまの資料にありません。'; $n = $q ? ks_get('questions', (int)$q['id']) : null; if ($q && (!$n || (int)$n['rev'] !== (int)ks_post_s('rev'))) return '見ているあいだに、問題が変わりました。開き直してください。';
                if (!$q && ks_one("SELECT 1 x FROM questions WHERE line_id = ? AND state IN ('open', 'draft', 'hold')", array($lid))) return 'この行には、もう問題があります。';
                $row = array('src' => $l['body'], 'point' => $x['point'], 'q' => $x['q'], 'correct' => $x['correct'], 'wrong' => json_encode($x['wrong'], JSON_UNESCAPED_UNICODE), 'why' => $x['why'], 'flags' => json_encode(ks_flags($x, $l, $lines, ks_other_qs($cid, $q ? (int)$q['id'] : 0)), JSON_UNESCAPED_UNICODE));
                // 受け直しが要らない直し（言い回しなど）は同じ問題のまま。要る直しは、新しい問題にする。どちらも、もう一度の承認が要る
                if ($n && $n['state'] === 'hold') ks_drop_subs((int)$n['id']);
                if ($n && ($n['ok_at'] === '' || !$again)) ks_update('questions', (int)$n['id'], $row + array('state' => 'draft', 'rev' => (int)$n['rev'] + 1)); else { if ($n) ks_retire($n); ks_insert('questions', $row + array('course_id' => $cid, 'line_id' => $lid, 'prev' => $n ? (int)$n['id'] : 0, 'made' => 'human', 'ver' => (int)$c['ver'])); } return '';
            });
            if ($r === '') { ks_log('問題を直した：' . $x['q']); ks_flash('保存しました。元の行と見比べて、承認してください。'); ks_go(ks_u('qs', array('id' => $cid))); return; } $err = $r;
        }
    }
    $l = $q ? ks_get('lines', (int)$q['line_id']) : null; $x = $q ? '<input type="hidden" name="rev" value="' . (int)$q['rev'] . '">' . ($q['ok_at'] !== '' ? '<label class="c"><input type="checkbox" name="again" value="1"' . ($q['state'] === 'hold' ? ' checked' : '') . '> <span>答えが変わる直しなので、前に正解した人にも受け直してもらう</span></label><p class="mut">外すと、言い回しだけの直しとして、正解した記録をそのまま使います。</p>' : '') : '';
    ks_edit_form($q ? '問題を直す' : '問題を手で足す', $spec, $v, $err, 'courses', $l ? '元の行（' . $l['no'] . '行目）：' . $l['body'] : '保存すると確認待ちに入ります。承認するまで、社員には出ません。', $x);
}

/* ================= 進み具合 ================= */
function ks_page_progress(int $id): void
{
    $cs = ks_all("SELECT * FROM courses WHERE state <> 'draft' ORDER BY state = 'close', id"); $c = $id ? ks_get('courses', $id) : ($cs[0] ?? null); if ($id && !$c) { ks_404(); return; }
    if (!$c) { ks_begin('進み具合', 'progress'); echo '<div class="card"><p class="mut">配信した研修がまだありません。</p></div>'; ks_foot(); return; } $id = (int)$c['id'];
    ks_begin('進み具合', 'progress', ks_a('人ごとの CSV', 'csv', array('id' => $id)) . ks_a('問題ごとの CSV', 'csv', array('id' => $id, 'k' => 'q'))); echo '<div class="bar">'; foreach ($cs as $x) echo '<a class="btn sm ' . ((int)$x['id'] === $id ? '' : 'ghost') . '" style="white-space:normal" href="' . h(ks_u('progress', array('id' => $x['id']))) . '">' . h($x['title']) . '</a>'; echo '</div>';
    $p = ks_people($id); $by = array(); foreach ($p as $u) $by[$u['dept'] !== '' ? $u['dept'] : '部署なし'][] = $u; $rows = array();
    foreach ($by as $d => $us) { $s = array_count_values(array_column($us, 'st')); $n = count($us); $done = $s['done'] ?? 0; $rows[] = array('<b>' . h($d) . '</b>', '<div class="nw">' . $done . '／' . $n . '人</div><div class="pg" style="min-width:90px"><i style="width:' . (int)round(100 * $done / $n) . '%"></i></div>', implode(' ', array_map(fn($k) => empty($s[$k]) ? '' : ks_tag(array('again' => 'over', 'half' => 'near', 'yet' => 'gray', 'wait' => 'gray')[$k], ks_status_names()[$k] . ' ' . $s[$k] . '人'), array('again', 'half', 'yet', 'wait')))); }
    echo '<div class="card"><h2>部署ごと</h2>' . ks_table(array('部署', '済んだ人', '残り'), $rows, '受ける人が決まっていません。', true) . '</div>';
    $rows = array(); foreach (ks_q_stats($id) as $q) $rows[] = array('<b>' . h($q['q']) . '</b><br><span class="mut">元の行：' . h($q['src']) . '</span>', (int)$q['n'] ? '<span class="nw">' . (int)$q['ng'] . '／' . (int)$q['n'] . '人</span>' : '<span class="mut">まだ</span>');
    echo '<div class="card"><h2>間違いの多い問題</h2><p class="mut">最初の答えで間違えた人の数です。多い行は、手順書の書き方か、現場での教え方を見直す手がかりになります。だれが間違えたかは出しません。</p>' . ks_table(array('問題', '間違えた人'), $rows, 'まだありません。', true) . '</div>';
    $rows = array(); $ord = array('again' => 0, 'yet' => 1, 'half' => 2, 'wait' => 3, 'done' => 4); usort($p, fn($a, $b) => $ord[$a['st']] <=> $ord[$b['st']] ?: strcmp($a['dept'] . $a['name'], $b['dept'] . $b['name'])); foreach ($p as $u) $rows[] = array(h($u['name']) . '<span class="mut">　' . h($u['dept']) . '</span>', ks_status_tag($u['st']) . ($u['st'] === 'again' ? ' <span class="mut">あと ' . ($u['all'] - $u['ok']) . '問</span>' : ''), $u['done'] ? h(substr((string)$u['done']['created_at'], 0, 10)) . '（第' . (int)$u['done']['ver'] . '版）' : '<span class="mut">—</span>');
    echo '<div class="card"><h2>1人ずつ</h2><p class="mut">出るのは、済んだかどうかと日付だけです。間違えた数は、人の評価に使わないように、名前と一緒には出しません。</p>' . ks_table(array('名前', '進み', '最後に済んだ日'), $rows, '受ける人が決まっていません。', true) . '</div>'; ks_foot();
}
function ks_page_csv(int $id): void
{
    $c = ks_get('courses', $id); if (!$c) { ks_404(); return; }
    if (ks_get_s('k') === 'q') { $o = ks_csv_out('問題ごと'); ks_put($o, array('研修', '行', '見出し', '元の行', '問題', '正しい答え', '答えた人', '最初に間違えた人')); foreach (ks_q_stats($id) as $q) ks_put($o, array($c['title'], $q['no'], $q['head'], $q['src'], $q['q'], $q['correct'], $q['n'], $q['ng'])); return; }
    $o = ks_csv_out('人ごと'); ks_put($o, array('研修', '部署', '名前', '進み', '最後に済んだ日時', 'そのときの版', 'いまの版', '期限')); foreach (ks_people($id) as $u) ks_put($o, array($c['title'], $u['dept'], $u['name'], ks_status_names()[$u['st']], $u['done']['created_at'] ?? '', $u['done']['ver'] ?? '', $c['ver'], $c['due_on']));
}

/* ================= 使う人・部署・設定 ================= */
function ks_page_depts(int $id): void
{
    $err = ''; if (ks_post()) {
        $n = ks_post_s('name', 60); $d = (int)ks_post_s('id');
        if (isset($_POST['del'])) { if (ks_count('SELECT COUNT(*) FROM users WHERE dept_id = ?', array($d))) $err = 'この部署の人がいるので、消せません。先に、使う人の部署を変えてください。'; else { ks_exec("DELETE FROM targets WHERE kind = 'dept' AND ref = ?", array($d)); ks_exec('DELETE FROM depts WHERE id = ?', array($d)); } }
        elseif ($n === '') $err = '部署の名前を入れてください。'; elseif (ks_one('SELECT 1 x FROM depts WHERE name = ? AND id <> ?', array($n, $d))) $err = '同じ名前の部署があります。'; elseif ($d) ks_update('depts', $d, array('name' => $n)); else ks_insert('depts', array('name' => $n));
        if ($err === '') { ks_flash('保存しました。'); ks_go(ks_u('depts')); return; }
    }
    ks_begin('部署', 'users', '', $err); echo '<div class="card">'; foreach (ks_all('SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.dept_id = d.id AND u.active = 1) n FROM depts d ORDER BY id') as $d) echo '<form method="post" class="bar" style="margin-bottom:8px">' . ks_csrf() . '<input type="hidden" name="id" value="' . (int)$d['id'] . '"><input type="text" name="name" aria-label="部署の名前" value="' . h($d['name']) . '" style="max-width:260px"><span class="mut">' . (int)$d['n'] . '人</span><button class="btn ghost sm">名前を直す</button><button class="btn gray sm" name="del" value="1">消す</button></form>';
    echo '<form method="post" class="bar" style="margin-top:14px">' . ks_csrf() . '<input type="text" name="name" id="newdept" aria-label="足す部署の名前" placeholder="足す部署の名前" style="max-width:260px"><button class="btn sm" id="adddept">足す</button></form></div>'; ks_foot();
}
function ks_page_users(int $id): void
{
    $rows = array(); foreach (ks_all("SELECT u.*, COALESCE(d.name, '') dept FROM users u LEFT JOIN depts d ON d.id = u.dept_id ORDER BY u.active DESC, u.dept_id, u.id") as $u) $rows[] = array(KS_DEMO ? h($u['name']) : '<a href="' . h(ks_u('user_edit', array('id' => $u['id']))) . '">' . h($u['name']) . '</a>', h($u['login']), h($u['dept']), h(ks_roles()[$u['role']]) . ((int)$u['active'] ? '' : ' ' . ks_tag('gray', '停止中')));
    ks_begin('使う人', 'users', (KS_DEMO ? '' : ks_a('1人足す', 'user_edit', array(), 'btn sm') . ks_a('まとめて足す', 'users_bulk')) . ks_a('部署', 'depts')); if (KS_DEMO) echo '<div class="info">デモでは、使う人の登録と合言葉の変更は止めています。</div>'; echo '<div class="card">' . ks_table(array('名前', '入るときの名前', '部署', '役割'), $rows, 'まだありません。', true) . '</div>'; ks_foot();
}
function ks_page_user_edit(int $id): void
{
    $u = $id ? ks_get('users', $id) : null; if ($id && !$u) { ks_404(); return; } $err = ''; $ds = array('0' => '（なし）'); foreach (ks_all('SELECT * FROM depts ORDER BY id') as $d) $ds[(string)$d['id']] = $d['name'];
    $spec = array(array('k' => 'name', 'l' => '名前', 'req' => 1, 'max' => 60), array('k' => 'login', 'l' => '入るときの名前（半角の英数字）', 'req' => 1, 'max' => 60), array('k' => 'dept_id', 'l' => '部署', 't' => 'select', 'o' => $ds), array('k' => 'role', 'l' => '役割', 't' => 'select', 'o' => ks_roles()), array('k' => 'active', 'l' => '使える（外すと、すぐに入れなくなります）', 't' => 'check', 'w' => 1)); $v = $u ?? array('active' => 1, 'role' => 'learner', 'dept_id' => 0);
    if (ks_post() && isset($_POST['del']) && $u) { if ($id === (int)ks_me()['id']) $err = '自分は消せません。'; elseif (!ks_other_admin($id)) $err = '管理の人がいなくなるので、消せません。'; else { ks_tx(function () use ($id) { ks_exec("DELETE FROM targets WHERE kind = 'user' AND ref = ?", array($id)); ks_exec('DELETE FROM users WHERE id = ?', array($id)); }); ks_log('使う人を消した：' . $u['name']); ks_flash('受けた記録ごと消しました。'); ks_go(ks_u('users')); return; } }
    elseif (ks_post()) {
        list($v, $err) = ks_read($spec, $_POST); $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : ''; if ($err === '' && !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $v['login'])) $err = '入るときの名前は、半角の英数字と . _ @ - で2文字以上にしてください。'; if ($err === '' && ks_one('SELECT 1 x FROM users WHERE login = ? AND id <> ?', array($v['login'], $id))) $err = '同じ「入るときの名前」の人がいます。';
        if ($err === '' && (!$u || $pw !== '')) $err = ks_pass_check($pw, $v['login']); if ($err === '' && $u && $u['role'] === 'admin' && ($v['role'] !== 'admin' || !$v['active']) && !ks_other_admin($id)) $err = '管理の人がいなくなるので、変えられません。';
        if ($err === '') { $v['dept_id'] = (int)$v['dept_id']; if ($pw !== '') $v['hash'] = password_hash($pw, PASSWORD_DEFAULT); if (!$u || $pw !== '' || $u['role'] !== $v['role'] || (int)$u['active'] !== $v['active']) $v['stamp'] = ks_new_stamp(); if ($u) ks_update('users', $id, $v); else $id = ks_insert('users', $v); if ($id === (int)(ks_me()['id'] ?? 0) || ($_SESSION['ks_in']['id'] ?? 0) === $id) ks_enter(ks_get('users', $id)); ks_log('使う人を保存した：' . $v['name']); ks_flash('保存しました。'); ks_go(ks_u('users')); return; }
    }
    ks_edit_form($u ? '使う人を直す' : '使う人を足す', $spec, $v, $err, 'users', '', '<label class="f" for="pass">' . ($u ? '新しい合言葉（変えないなら空）' : '合言葉（' . KS_PASS_MIN . '文字以上）') . '</label><input type="password" id="pass" name="pass" autocomplete="new-password">', $u ? 'この人を、受けた記録ごと消す' : '');
}
/** まとめて登録。合言葉は作って、この1回だけ画面に出す。 */
function ks_page_users_bulk(int $id): void
{
    $err = ''; $made = array(); $txt = is_string($_POST['list'] ?? null) ? mb_substr(mb_scrub($_POST['list'], 'UTF-8'), 0, 60000) : '';
    if (ks_post()) {
        $ds = array(); foreach (ks_all('SELECT * FROM depts') as $d) $ds[$d['name']] = (int)$d['id']; $in = array(); $seen = array();
        foreach (preg_split('/\R/u', $txt) ?: array() as $n => $l) {
            if (trim($l) === '') continue; $c = array_map(fn($x) => trim($x, " \t\"　"), preg_split('/[\t,、，]/u', $l) ?: array()); $at = ($n + 1) . '行目：';
            if (count($c) < 2 || $c[0] === '' || !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $c[1])) { $err = $at . '「名前,入るときの名前（半角の英数字）,部署」の形にしてください。'; break; } if (isset($seen[$c[1]]) || ks_one('SELECT 1 x FROM users WHERE login = ?', array($c[1]))) { $err = $at . '入るときの名前「' . $c[1] . '」は、もう使われています。'; break; } $seen[$c[1]] = 1; $in[] = array(mb_substr($c[0], 0, 60), $c[1], mb_substr($c[2] ?? '', 0, 60));
        }
        if ($err === '' && (!$in || count($in) > 300)) $err = $in ? '1回に300人までです。' : '登録する人を入れてください。';
        if ($err === '') { @set_time_limit(180); $al = '23456789abcdefghjkmnpqrstuvwxyz'; ks_tx(function () use ($in, &$ds, &$made, $al) { foreach ($in as $x) { if ($x[2] !== '' && !isset($ds[$x[2]])) $ds[$x[2]] = ks_insert('depts', array('name' => $x[2])); $p = ''; for ($i = 0; $i < 12; $i++) $p .= $al[random_int(0, strlen($al) - 1)]; ks_insert('users', array('name' => $x[0], 'login' => $x[1], 'role' => 'learner', 'dept_id' => $x[2] !== '' ? $ds[$x[2]] : 0, 'hash' => password_hash($p, PASSWORD_DEFAULT), 'stamp' => ks_new_stamp())); $made[] = array(h($x[0]), h($x[2]), h($x[1]), '<code>' . $p . '</code>'); } }); ks_log('使う人をまとめて足した：' . count($made) . '人'); }
    }
    ks_begin('まとめて足す', 'users', ks_a('使う人へ戻る', 'users'), $err);
    if ($made) { echo '<div class="card"><h2>' . count($made) . '人を足しました</h2><div class="note noprint"><b>合言葉が出るのは、この1回だけです。</b>印刷して本人に渡し、渡したあとは紙を処分してください。本人は、入ったあとに自分で変えられます。</div><p class="noprint"><button class="btn sm" onclick="print()">印刷する</button></p>' . ks_table(array('名前', '部署', '入るときの名前', '最初の合言葉'), $made, '') . '</div>'; ks_foot(); return; }
    echo '<div class="card"><p>1行に1人、「名前,入るときの名前,部署」で入れます。表計算からの貼り付けもできます。無い部署は、いっしょに作ります。役割は受講者になります。</p><form method="post">' . ks_csrf() . '<textarea name="list" id="list" style="min-height:240px" placeholder="見本 花子,hanako,駅前店&#10;見本 太郎,taro,港店">' . h($txt) . '</textarea><p style="margin-top:12px"><button class="btn">足す</button></p></form></div>'; ks_foot();
}
function ks_page_settings(int $id): void
{
    $w = is_writable(ks_dir()); $host = (string)parse_url(KS_API_BASE, PHP_URL_HOST); ks_begin('設定の確かめ', 'users');
    echo '<div class="card"><h2>AI</h2><dl class="meta"><dt>つなぎ先</dt><dd>' . (KS_API_BASE === '' ? ks_tag('over', 'まだ') : h(KS_DEMO ? '当社のサーバーの AI' : $host)) . '</dd><dt>モデル</dt><dd>' . h(KS_MODEL ?: '—') . '</dd><dt>鍵</dt><dd>' . (KS_API_KEY !== '' ? ks_tag('ok', '入っている') : ks_tag('over', 'まだ')) . '</dd><dt>きょうの回数</dt><dd>' . ks_used_today() . '／' . KS_DAY_MAX . '</dd></dl><p class="mut" style="margin-top:8px">資料の文は、問題を作るときに、このつなぎ先へ送られます。社外に出せない資料は、社内で動かす AI につないでください。受ける人の名前と答えは送りません。</p></div>';
    echo '<div class="card"><h2>サーバー</h2><dl class="meta"><dt>PHP</dt><dd>' . PHP_VERSION . '</dd><dt>データの置き場</dt><dd>' . ($w ? ks_tag('ok', '書ける') : ks_tag('over', '書けない')) . '</dd><dt>https</dt><dd>' . (ks_https() ? ks_tag('ok', '使っている') : ks_tag('near', '使っていない')) . '</dd></dl></div>';
    $self = (ks_https() ? 'https://' : 'http://') . (string)($_SERVER['HTTP_HOST'] ?? '') . ks_self() . '?p=mcp';
    echo '<div class="card"><h2>Claude Code などの AI をつなぐ（MCP）</h2><p>' . (!KS_DEMO && strlen(KS_MCP_TOKEN) >= 24 ? ks_tag('ok', '開いている') : ks_tag('gray', '閉じている')) . '　AI は、資料の行と問題と進み具合の全体の数を読み、変わる行を調べ、問題の案を出すところまでできます。承認、配信、資料の入れ替え、使う人のことは、AI にはできません。名前と、だれが何を間違えたかは渡しません。</p>' . (KS_DEMO ? '<p class="mut">デモでは閉じています。</p>' : '<pre class="src" style="white-space:pre-wrap">claude mcp add --transport http kkenshu "' . h($self) . '" --header "Authorization: Bearer （設定ファイルの KS_MCP_TOKEN）"</pre>') . '</div>';
    $rows = array(); foreach (ks_all('SELECT * FROM logs ORDER BY id DESC LIMIT 60') as $l) $rows[] = array(h(substr((string)$l['created_at'], 0, 16)), h($l['who']), h($l['act'])); echo '<div class="card"><h2>作業の記録（新しい60件）</h2>' . ks_table(array('日時', '人', 'したこと'), $rows, 'まだありません。', true) . '</div>'; ks_foot();
}
