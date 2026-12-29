<?php
/** 試験用の AI。元の行をもとに、決まった形の問題を返す。行に「複数正解」「壊れた返事」「つながらない」とあれば、わざとそう返す。 */
$j = json_decode((string)file_get_contents('php://input'), true); $u = (string)(end($j['messages'])['content'] ?? ''); $out = array();
if (str_contains($u, '"lines"')) { preg_match_all('/^\[(\d+)\]/mu', $u, $m); $out = array('lines' => array_map('intval', array_slice($m[1], 0, 3))); }
elseif (preg_match('/根拠にする行: (.*)$/mu', $u, $m)) {
    if (str_contains($m[1], 'つながらない')) { http_response_code(500); exit; }
    if (str_contains($m[1], '壊れた返事')) { echo json_encode(array('choices' => array(array('message' => array('content' => 'はい、作りました。'))))); exit; }
    $k = substr(md5($m[1]), 0, 6); $out = array('point' => '覚えること ' . $k, 'question' => $k . ' のときはどうしますか？', 'correct' => '正しい ' . $k, 'wrong' => array('ちがう甲 ' . $k, 'ちがう乙 ' . $k, 'ちがう丙 ' . $k), 'explain' => '');
    if (str_contains($m[1], '複数正解')) $out['correct'] = '複数正解 ' . $k;
} else { preg_match_all('/^(\d)\. (.*)$/mu', substr($u, (int)strrpos($u, '問題: ')), $m); $p = array(); foreach ($m[2] as $i => $c) if (preg_match('/^(正しい|複数正解)/u', $c) || (str_contains($u, '. 複数正解') && str_starts_with($c, 'ちがう甲'))) $p[] = (int)$m[1][$i]; $out = array('possible' => $p, 'reason' => ''); }
header('Content-Type: application/json'); echo json_encode(array('choices' => array(array('message' => array('content' => json_encode($out, JSON_UNESCAPED_UNICODE)))), 'usage' => array('total_tokens' => 10)), JSON_UNESCAPED_UNICODE);
