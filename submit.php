<?php
session_start();
require_once __DIR__ . '/dramas.php';

// POST以外は投票フォームへ
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php');
    exit;
}

$dramas   = get_dramas();
$selected = $_POST['dramas'] ?? [];
$age      = is_string($_POST['age'] ?? null) ? $_POST['age'] : '';
$gender   = is_string($_POST['gender'] ?? null) ? $_POST['gender'] : '';
$comment  = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';
$commentDrama = is_string($_POST['comment_drama'] ?? null) ? $_POST['comment_drama'] : '';

$errors = [];

// ---- バリデーション ----
if (!is_array($selected)) {
    $selected = [];
}
$selected = array_values(array_unique(array_filter($selected, 'is_string')));

if (count($selected) < 1) {
    $errors[] = '作品を1つ以上選択してください。';
} elseif (count($selected) > 3) {
    $errors[] = '選択できる作品は最大3つまでです。';
}
foreach ($selected as $id) {
    if (!isset($dramas[$id])) {
        $errors[] = '不正な作品が選択されました。';
        break;
    }
}
if ($age !== '' && !in_array($age, AGE_OPTIONS, true)) {
    $errors[] = '年代の値が不正です。';
}
if ($gender !== '' && !in_array($gender, GENDER_OPTIONS, true)) {
    $errors[] = '性別の値が不正です。';
}
if (mb_strlen($comment, 'UTF-8') > 100) {
    $errors[] = 'コメントは100文字以内で入力してください。';
}
if ($comment !== '' && !in_array($commentDrama, $selected, true)) {
    $errors[] = 'コメントを書く作品は、投票する作品の中から選択してください。';
}

if ($errors) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = [
        'dramas'        => array_values(array_filter($selected, fn($id) => isset($dramas[$id]))),
        'age'           => $age,
        'gender'        => $gender,
        'comment'       => $comment,
        'comment_drama' => $commentDrama,
    ];
    header('Location: index.php');
    exit;
}

// ---- 保存（排他ロック） ----
if (!is_dir(VOTES_DIR) && !mkdir(VOTES_DIR, 0755, true) && !is_dir(VOTES_DIR)) {
    http_response_code(500);
    exit('データ保存用ディレクトリを作成できませんでした。');
}

$fp = fopen(VOTES_FILE, 'c+');
if (!$fp) {
    http_response_code(500);
    exit('投票データを保存できませんでした。');
}

try {
    flock($fp, LOCK_EX);
    $json = stream_get_contents($fp);
    $data = json_decode($json ?: '', true);
    $data = is_array($data) ? array_merge(empty_votes(), $data) : empty_votes();

    $data['total_voters']++;
    foreach ($selected as $id) {
        $data['counts'][$id] = ($data['counts'][$id] ?? 0) + 1;
    }
    if ($age !== '') {
        $data['ages'][$age] = ($data['ages'][$age] ?? 0) + 1;
    }
    if ($gender !== '') {
        $data['genders'][$gender] = ($data['genders'][$gender] ?? 0) + 1;
    }
    if ($comment !== '') {
        $data['comments'][] = [
            'drama_id'   => $commentDrama,
            'text'       => $comment,
            'created_at' => (new DateTime('now', new DateTimeZone('Asia/Tokyo')))->format('Y-m-d H:i:s'),
        ];
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($fp);
} finally {
    flock($fp, LOCK_UN);
    fclose($fp);
}

// 投票済みCookie（テストしやすいよう1日で失効）
setcookie('drama_voted', '1', [
    'expires'  => time() + 60 * 60 * 24,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);

// PRGパターン
header('Location: result.php?voted=1');
exit;
