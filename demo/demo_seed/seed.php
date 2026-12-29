<?php
/** デモの見本。会社・店・人は全部架空。問題は gemma4 が作ったものを、元の行と見比べて直した。 */
declare(strict_types=1);
function ks_demo_doc(string $f): string { return trim((string)file_get_contents(__DIR__ . '/docs/' . $f . '.md')); }
/** 改訂の画面に出す「見本の新しい版」。衛生の研修が第2版のときだけ。 */
function ks_demo_next(int $course): string { $c = ks_get('courses', $course); return $c && $c['title'] === '厨房の衛生のきまり' && (int)$c['ver'] === 2 ? ks_demo_doc('eisei_3') : ''; }
function ks_demo_seed(): void
{
    ks_tx(function () {
        $day = fn(int $n, string $t = '10:00:00') => ks_add_days(ks_today(), $n) . ' ' . $t; $dp = $us = array();
        foreach (array('本部', '駅前店', '港店', '川沿い店') as $d) $dp[$d] = ks_insert('depts', array('name' => $d));
        $add = function (string $n, string $l, string $r, string $d) use ($dp, &$us) { $id = ks_insert('users', array('name' => '見本 ' . $n, 'login' => $l, 'role' => $r, 'dept_id' => $dp[$d], 'hash' => '-', 'stamp' => 'demo')); if ($r === 'learner') $us[$d][] = $id; return $id; };
        $add('一子', 'demo-admin', 'admin', '本部'); $add('二郎', 'demo-staff', 'staff', '本部'); $me = $add('さくら', 'demo-learner', 'learner', '駅前店');
        foreach (array('駅前店' => 'あおい はると ゆい みなと りん そうた ひなた めい', '港店' => 'いつき かえで れん つむぎ だいち ほのか すず かい', '川沿い店' => 'なぎ あかり たくみ こはる しおり げん まお') as $d => $ns) foreach (explode(' ', $ns) as $i => $n) $add($n, array('駅前店' => 'ekimae', '港店' => 'minato', '川沿い店' => 'kawa')[$d] . ($i + 1), 'learner', $d);
        $course = function (string $t, string $intro, int $due, string $doc, array $to, int $ago) use ($dp, $day) {
            $c = ks_insert('courses', array('title' => $t, 'intro' => $intro, 'due_on' => ks_add_days(ks_today(), $due), 'state' => 'open')); foreach ($to as $d) ks_insert('targets', array('course_id' => $c, 'kind' => 'dept', 'ref' => $dp[$d]));
            ks_revise($c, ks_demo_doc($doc), '最初の版', $doc . '.md', '見本 二郎'); ks_exec('UPDATE versions SET created_at = ? WHERE course_id = ?', array($day(-$ago), $c)); return $c;
        };
        $line = fn(int $c, string $w) => ks_one('SELECT * FROM lines WHERE course_id = ? AND gone = 0 AND body LIKE ? ORDER BY no', array($c, '%' . $w . '%'));
        // 元の行の目印の言葉・問題・正しい答え・間違い3つ・教材の文・説明
        $q = function (int $c, array $v, int $ago, bool $ok = true, array $flags = array()) use ($line, $day) {
            $l = $line($c, $v[0]); $id = ks_insert('questions', array('course_id' => $c, 'line_id' => (int)$l['id'], 'src' => $l['body'], 'q' => $v[1], 'correct' => $v[2], 'wrong' => json_encode($v[3], JSON_UNESCAPED_UNICODE), 'point' => $v[4], 'why' => $v[5] ?? '', 'flags' => json_encode($flags, JSON_UNESCAPED_UNICODE), 'ver' => (int)ks_get('courses', $c)['ver'], 'created_at' => $day(-$ago)));
            ks_exec('UPDATE lines SET cand = 1, pick = 1 WHERE id = ?', array((int)$l['id'])); if ($ok) { ks_approve($id, 1, '見本 二郎'); ks_exec('UPDATE questions SET ok_at = ? WHERE id = ?', array($day(-$ago, '15:00:00'), $id)); } return $id;
        };
        // 1人分の答え。$miss は最初に間違える問題の番号
        $take = function (int $c, int $u, array $ids, array $miss, int $ago, bool $all = true) use ($day) {
            foreach ($ids as $i => $id) { $x = ks_get('questions', $id); if (in_array($i, $miss, true)) ks_insert('answers', array('course_id' => $c, 'user_id' => $u, 'question_id' => $id, 'choice' => ks_json($x['wrong'])[$u % 3], 'ok' => 0, 'created_at' => $day(-$ago, '11:0' . ($i % 10) . ':00'))); $n = ks_insert('answers', array('course_id' => $c, 'user_id' => $u, 'question_id' => $id, 'choice' => $x['correct'], 'ok' => 1, 'created_at' => $day(-$ago, '11:1' . ($i % 10) . ':00'))); }
            if ($all) ks_insert('dones', array('course_id' => $c, 'user_id' => $u, 'ver' => (int)ks_get('courses', $c)['ver'], 'n' => $n, 'created_at' => $day(-$ago, '11:20:00')));
        };
        $shops = array('駅前店', '港店', '川沿い店');

        /* 1 衛生：第1版をみんなが受け、3日前に第2版になった（受け取る温度が変わり、1行増えた） */
        $c = $course('厨房の衛生のきまり', "厨房に入る人は、全員受けてください。15分くらいです。\n間違えても、元の文を読んで、もう一度答えれば大丈夫です。", 10, 'eisei_1', $shops, 45); $ids = array();
        foreach (array(
            array('熱・下痢', '朝起きたら、下痢と吐き気があります。どうしますか？', '店に来る前に店長へ電話し、指示を待つ', array('店に来てから、店長に話す', '薬を飲んで、いつもどおり厨房に入る', '仲間に交代を頼み、店長には次の日に話す'), '熱・下痢・吐き気があるときは、店に来る前に店長へ電話します。指示を受けるまで、厨房に入りません。'),
            array('指に傷', '指に小さな傷があります。厨房に入る前にどうしますか？', '青いばんそうこうを貼り、手袋をする', array('青いばんそうこうだけを貼る', '手袋だけをする', '肌色のばんそうこうを貼り、手袋をする'), '指に傷があるときは、青いばんそうこうを貼り、その上から手袋をします。'),
            array('せっけんで', '手を洗うとき、せっけんでこする時間はどれですか？', '20秒', array('5秒', '10秒', '15秒'), '手洗いは、せっけんで20秒こすり、流水で流し、紙タオルで拭いてから、アルコールをつけます。'),
            array('作業が変わるとき', '手袋をして肉を切ったあと、野菜の盛り付けに移ります。どうしますか？', '手を洗ってから、新しい手袋に替える', array('手袋の上からアルコールをつける', '新しい手袋に替えて、そのまま始める', '手袋をしたまま、せっけんで洗う'), '作業が変わるときは、手を洗ってから、手袋を替えます。', '手を洗うのは、手袋を替える前です。'),
            array('冷蔵の食材', '届いた冷蔵の食材を測ったら、11℃でした。どうしますか？', '受け取らずに店長へ知らせる', array('すぐ冷蔵庫に入れて冷やす', '先に使うように、印を付けて受け取る', '受け取ってから、店長に知らせる'), '冷蔵の食材は、受け取ったときに温度を測ります。10℃を超えていたら受け取らず、店長へ知らせます。'),
            array('次亜塩素酸', '洗剤で洗ったまな板を、次亜塩素酸ナトリウム液につける時間はどれですか？', '5分', array('30秒', '1分', '3分'), '使ったまな板は、洗剤で洗ったあと、次亜塩素酸ナトリウム液に5分つけて消毒します。'),
            array('お客様の席で', 'お客様の席で、吐いたものを見つけました。最初に何をしますか？', '店長を呼ぶ', array('紙で包んで片づける', '近くの席のお客様に移ってもらう', '掃除の道具を取りに行く'), '吐いたものを見つけたら、自分で片づける前に、店長を呼びます。'),
            array('アレルギーのこと', 'お客様に「卵は入っていますか」と聞かれました。答えは覚えています。どうしますか？', '店長に、アレルギー表を持って答えてもらう', array('覚えているとおりに答える', '厨房の人に聞いて、自分で答える', '「たぶん入っていません」と伝える'), 'アレルギーのことは、覚えていても自分で答えません。アレルギー表を持って、店長が答えます。'),
            array('店長がいないとき', '困ったことが起きましたが、店長がいません。どこへ電話しますか？', '本部の衛生担当（内線 210）', array('ほかの店の店長', '本部の情報担当（内線 220）', '休みの店長のスマホ'), '店長がいないときは、本部の衛生担当（内線 210）へ電話します。'),
        ) as $v) $ids[] = $q($c, $v, 43);
        $n = 0; foreach ($shops as $d) foreach ($us[$d] as $i => $u) { $n++; if ($d === '川沿い店' && $i >= 5) continue; if ($d === '港店' && $i === 7) { $take($c, $u, array_slice($ids, 0, 4), array(3), 20, false); continue; } $take($c, $u, $ids, array_values(array_filter(array($n % 2 ? 3 : null, $n % 3 === 0 ? 4 : null, $n % 5 === 0 ? 6 : null, $n % 4 === 0 ? 8 : null, $n % 7 === 0 ? 0 : null), 'is_int')), 40 - $n); }
        ks_revise($c, ks_demo_doc('eisei_2'), '受け取る温度を8℃に。開けた袋の決まりを足した', 'eisei_2.md', '見本 二郎'); ks_exec('UPDATE versions SET created_at = ? WHERE course_id = ? AND ver = 2', array($day(-3), $c));
        ks_retire(ks_get('questions', $ids[4])); $new = $q($c, array('冷蔵の食材', '届いた冷蔵の食材を測ったら、9℃でした。どうしますか？', '受け取らずに店長へ知らせる', array('10℃までなら、そのまま受け取る', 'すぐ冷蔵庫に入れて冷やす', '受け取ってから、店長に知らせる'), '冷蔵の食材は、受け取ったときに温度を測ります。8℃を超えていたら受け取らず、店長へ知らせます。', '前は10℃まででした。いまは8℃までです。'), 3);
        ks_update('questions', $new, array('prev' => $ids[4])); foreach (array(array('駅前店', array(1, 2, 3, 5)), array('港店', array(0, 2))) as $x) foreach ($x[1] as $i) $take($c, $us[$x[0]][$i], array($new), $i % 2 ? array(0) : array(), 1);
        $q($c, array('白衣は店で', '仕事に入る前の準備として、白衣はどうしますか？', '店で着替える', array('更衣室で着替える', '白衣のままごみ捨て場に行く', '白衣のままトイレに行く'), '白衣は店で着替え、白衣のままごみ捨て場やトイレへ行かないようにします。'), 2, false);
        $q($c, array('開けた袋は', '開けた食材の袋は、いつまでに使いますか？', '開けた日から3日以内', array('開けた日から1週間以内', '袋に書いてある期限まで', '使い切るまで'), '開けた袋は、口を閉じて、開けた日を書き、3日以内に使います。'), 2, false);

        /* 2 電話：配信したばかり */
        $c = $course('苦情の電話の受け方', '電話に出る人は、受けてください。', 20, 'denwa_1', array('駅前店', '港店'), 9); $ids = array();
        foreach (array(
            array('最後まで話を聞く', '電話の相手が、料理のことで怒っています。最初にどうしますか？', '最後まで話を聞く', array('そうなった理由を説明する', 'すぐに返金の話をする', '名前と電話番号を先に聞く'), '苦情だと分かったら、最後まで話を聞きます。途中で言い訳や説明をはさみません。'),
            array('具合が悪くなった', '「食べたあとに具合が悪くなった」と電話がありました。食べた物・時間・症状を聞いたあと、どうしますか？', 'すぐ店長に代わる', array('病院へ行くように伝えて、電話を切る', '治療費を払うと伝える', '折り返すと伝えて、電話を切る'), '食べた物と時間、いまの症状を聞いたら、すぐ店長に代わります。'),
            array('返金・代わりの品', '「お金を返して」と言われました。どう伝えますか？', '「店長から折り返します」', array('「すぐにお返しします」', '「返金はできません」', '「代わりの品をお送りします」'), '返金・代わりの品・治療費の話は、その場で約束しません。「店長から折り返します」と伝えます。'),
            array('10分以内に', '苦情の電話を切りました。店長は休みです。用紙はどうしますか？', '10分以内に副店長に渡す', array('店長の机に置いておく', '次の日に店長へ渡す', '自分で折り返してから渡す'), '電話を切ったら、10分以内に苦情の用紙を店長に渡します。店長が休みなら、副店長に渡します。'),
            array('どなり声', 'どなり声が続いています。どうしますか？', '「録音します」と伝えて、店長に代わる', array('何も言わずに電話を切る', '収まるまで、謝り続ける', '「警察を呼びます」と言い返す'), 'どなり声や脅しが続くときは、「録音します」と伝えて、店長に代わります。'),
        ) as $v) $ids[] = $q($c, $v, 7);
        foreach (array(array('駅前店', array(1, 4, 6)), array('港店', array(0, 1, 3, 5))) as $x) foreach ($x[1] as $i) $take($c, $us[$x[0]][$i], $ids, $i % 2 ? array(0, 3) : array(3), 4); $take($c, $us['駅前店'][2], array_slice($ids, 0, 2), array(0), 2, false);

        /* 3 情報：ほぼ終わり */
        $c = $course('お客様の情報と会社の情報', '全員が受けてください。', -5, 'joho_1', array('本部', '駅前店', '港店', '川沿い店'), 60); $ids = array();
        foreach (array(
            array('予約の紙', '営業が終わりました。きょうの予約の紙はどうしますか？', 'シュレッダーにかける', array('折って、ごみ箱に入れる', '次の日まで、レジの横に置く', '裏をメモに使う'), '予約の紙は、その日の営業が終わったら、シュレッダーにかけます。'),
            array('お客様の電話番号', '予約のお客様に、時間の確認で連絡します。どの電話を使いますか？', '店の電話', array('自分のスマホ', '自分のスマホ（番号は後で消す）', '仲間のスマホ'), 'お客様の電話番号は、個人のスマホに登録しません。店の電話からかけます。'),
            array('席を離れる', '店のパソコンを使っている途中で、席を離れます。どうしますか？', 'Windowsキーと L で画面をロックする', array('画面の明るさを下げる', '使っていた画面を小さくする', 'すぐ戻るなら、そのままにする'), '席を離れるときは、Windowsキーと L を押して、画面をロックします。'),
            array('知らない人からのメール', '知らない人から、添付ファイルの付いたメールが来ました。どうしますか？', '開かずに、本部の情報担当へ知らせる', array('開いて、中身を確かめる', '送った人に、返信で聞く', '店の全員に転送して聞く'), '知らない人からのメールの添付ファイルは開かず、本部の情報担当（内線 220）へ知らせます。'),
            array('店の鍵・スマホ', '店の鍵が見当たりません。最初に何をしますか？', '店長へ電話する', array('店の中を探す', '仲間に聞いて回る', '次の日まで待つ'), '店の鍵・スマホ・書類をなくしたら、探す前に、まず店長へ電話します。'),
        ) as $v) $ids[] = $q($c, $v, 58);
        $n = 0; foreach ($shops as $d) foreach ($us[$d] as $i => $u) { $n++; if ($d === '川沿い店' && $i === 6) continue; $take($c, $u, $ids, $n % 3 === 0 ? array(4) : ($n % 4 === 0 ? array(1, 4) : array()), 50 - $n); }
        foreach (array('demo-admin', 'demo-staff') as $x) $take($c, (int)ks_one('SELECT id FROM users WHERE login = ?', array($x))['id'], $ids, array(), 52);
        ks_insert('logs', array('who' => '見本 二郎', 'act' => '資料を入れた：厨房の衛生のきまり 第2版（止めた問題 1問）', 'created_at' => $day(-3)));
    });
}
