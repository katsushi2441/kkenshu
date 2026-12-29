<?php
/** 本物の AI で問題を作り、出たままを残す（よいかどうかは人が1問ずつ読んで決める）。
 *  KS_T_API=http://…/v1 KS_T_MODEL=gemma4:12b-it-qat php tests/ai_measure.php 出力.json 資料.md[:行,行] [資料.md …] */
define('KS_API_BASE', (string)getenv('KS_T_API')); define('KS_API_KEY', getenv('KS_T_KEY') ?: 'local'); define('KS_MODEL', (string)getenv('KS_T_MODEL')); define('KS_JSON_MODE', 'schema'); define('KS_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
define('KS_DATA_DIR', sys_get_temp_dir() . '/kkenshu_measure'); require __DIR__ . '/../public/kkenshu.php';
$out = array(); $t0 = microtime(true);
foreach (array_slice($argv, 2) as $f) {
    list($f, $only) = explode(':', $f . ':'); $only = array_filter(array_map('intval', explode(',', $only))); $lines = array(); foreach (ks_split((string)file_get_contents($f)) as $i => $l) $lines[] = $l + array('id' => $i + 1, 'no' => $i + 1);
    list($pick, $e) = $only ? array(array(), '（省いた）') : ks_ai_pick($lines); echo basename($f), ' 候補: ', implode(',', $pick), $e, "\n"; $qs = array();
    foreach ($lines as $i => $l) { if ($only && !in_array($i + 1, $only, true)) continue; $t = microtime(true); list($v, $e) = ks_ai_make($lines, $i, $qs); if ($e !== '') { echo '  ', $l['no'], ' 失敗 ', $e, "\n"; $out[] = array('doc' => basename($f), 'no' => $l['no'], 'src' => $l['body'], 'error' => $e); continue; } $qs[] = array('q' => $v['q'], 'correct' => $v['correct']); $out[] = array('doc' => basename($f), 'no' => $l['no'], 'src' => $l['body'], 'cand' => in_array($i + 1, $pick, true), 'sec' => round(microtime(true) - $t, 1)) + $v; }
}
file_put_contents($argv[1], json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); printf("%d問・%d秒\n", count($out), microtime(true) - $t0);
foreach ($out as $i => $q) if (empty($q['error'])) printf("\n%d. %s[%d]%s %s\n 教 %s\n 問 %s\n 正 %s\n 誤 %s\n 説 %s\n%s", $i + 1, $q['doc'], $q['no'], $q['cand'] ? '★' : '', $q['src'], $q['point'], $q['q'], $q['correct'], implode(' ／ ', $q['wrong']), $q['why'], $q['flags'] ? ' 印 ' . implode(' | ', $q['flags']) . "\n" : '');
