<?php
/**
 * 2026年秋ドラマ マスターデータ（全50作品）
 */

// 曜日キー => 表示名
const DAY_LABELS = [
    'mon'   => '月曜',
    'tue'   => '火曜',
    'wed'   => '水曜',
    'thu'   => '木曜',
    'fri'   => '金曜',
    'sat'   => '土曜',
    'sun'   => '日曜',
    'obi'   => '帯ドラマ',
];

// 曜日ごとの [タイトル, 時間, 局]
const DRAMAS_BY_DAY = [
    'mon' => [
        ['救命病棟24時', '21:00', 'フジテレビ系'],
        ['南田南弁護士は天才肌', '22:00', 'カンテレ・フジテレビ系'],
        ['妻を引退します', '23:06', 'テレビ東京系'],
        ['十六夜膳房', '24:24', '日本テレビ系'],
        ['お前のほうからキスしてくれよ', '24:45', 'フジテレビ系・関東ローカル'],
    ],
    'tue' => [
        ['kiDnap GAME', '21:00', 'フジテレビ系'],
        ['いろはの恋は時代をかける', '22:00', 'TBS系'],
        ['会社員', '22:00', 'NHK総合'],
        ['深夜食堂６', '25:26', 'MBS・TBS系'],
        ['恋をするなら二度目が上等 season2', '25:26', 'MBS・TBS系'],
    ],
    'wed' => [
        ['相棒 season25', '21:00', 'テレビ朝日系'],
        ['ポリティカルパン', '22:00', 'フジテレビ系'],
        ['メリーベリーラブ', '22:00', '日本テレビ系'],
        ['小麦とバターと復讐と', '23:00', 'カンテレ・フジテレビ系'],
        ['仮面教師～妻を亡くしたその日から', '24:24', '中京テレビ・日本テレビ系'],
        ['溺愛カレシの作り方 ～セから本命になる女の子の話～', '24:30', 'テレビ東京系'],
        ['私があなたといる理由2〜グアムを訪れた8人の男女の10日間〜', '25:15', 'テレビ東京系'],
    ],
    'thu' => [
        ['アナログナース～デジタルってなんなんだよ!?～', '21:00', 'テレビ朝日系'],
        ['恋愛ルビの正しいふりかた シーズン2', '21:25', 'TOKYO MX系'],
        ['波うららかに、めおと日和（続編）', '22:00', 'フジテレビ系'],
        ['ダウト －15年目の復讐－', '23:59', '読売テレビ・日本テレビ系'],
        ['嘘をついた私たち', '24:00', 'テレビ大阪系'],
        ['赤灯えれじい', '24:00', 'テレビ東京系'],
        ['ライフトレード', '24:30', 'テレビ東京系'],
        ['女帝', '24:59', '読売テレビ系'],
        ['私がひとりで生きてくなんて', '24:58', 'CBCテレビ系'],
        ['ふったらどしゃぶり メロウレイン', '24:59', 'MBS系'],
        ['付き合ってあげてもいいかな', '24:59', 'MBS系'],
        ['絶望できない男', '25:15', 'カンテレ・関西ローカル'],
        ['おかえり、初恋。', '25:29', 'MBS系'],
    ],
    'fri' => [
        ['ボーダーズ 警視庁特殊事件対策班', '21:00', 'テレビ東京系'],
        ['LOST10', '22:00', 'TBS系'],
        ['溺愛 ～ 実は、最強ヒーロー ～', '23:00', 'TOKYO MX系'],
        ['真田十勇士 SHADOWS OF THE TEN NINJA', '23:15', 'テレビ朝日系'],
        ['まめとむぎ', '24:12', 'テレビ東京系'],
        ['晩酌の流儀５ ～秋・冬編～', '24:52', 'テレビ東京系'],
    ],
    'sat' => [
        ['俺たちの箱根駅伝', '21:00', '日本テレビ系'],
        ['おいしい給食 season4', '21:30', 'テレビ神奈川 ほか'],
        ['あにいもうと', '22:00', 'テレビ朝日系'],
        ['はだかんぼうたち', '23:00', 'テレビ朝日系'],
        ['デス（青春）ゲーム', '24:30', 'テレビ朝日系'],
        ['再生のウズメ', '23:40', '東海テレビ・フジテレビ系'],
        ['修学旅行で仲良くないグループに入りました2', '25:00', 'ABCテレビ系・関西ローカル'],
    ],
    'sun' => [
        ['豊臣兄弟！', '20:00', 'NHK総合'],
        ['VIVANT', '21:00', 'TBS系'],
        ['もうパパ！', '22:15', 'ABCテレビ・テレビ朝日系'],
        ['ハイド＆シーク 0秒前の彼女', '22:30', '日本テレビ系'],
        ['SQUALL', '24:10', 'ABCテレビ系・関西ローカル'],
    ],
    'obi' => [
        ['ブラッサム', '月～金 8:00', 'NHK総合'],
        ['青の花 器の森', '月～木 22:45', 'NHK総合'],
    ],
];

/**
 * ID（mon_1 など）をキーにしたフラットな連想配列を返す。
 * @return array<string, array{id:string,title:string,day:string,day_label:string,time:string,station:string,slot:string}>
 */
function get_dramas(): array
{
    static $dramas = null;
    if ($dramas !== null) {
        return $dramas;
    }
    $dramas = [];
    foreach (DRAMAS_BY_DAY as $day => $list) {
        foreach ($list as $i => [$title, $time, $station]) {
            $id = $day . '_' . ($i + 1);
            $dramas[$id] = [
                'id'        => $id,
                'title'     => $title,
                'day'       => $day,
                'day_label' => DAY_LABELS[$day],
                'time'      => $time,
                'station'   => $station,
                'slot'      => $time . '／' . $station,
            ];
        }
    }
    return $dramas;
}

/** 曜日ごとにグループ化したドラマ一覧 */
function get_dramas_grouped(): array
{
    $grouped = array_fill_keys(array_keys(DAY_LABELS), []);
    foreach (get_dramas() as $d) {
        $grouped[$d['day']][] = $d;
    }
    return $grouped;
}

/** XSS対策用エスケープ */
function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// 任意属性の選択肢
const AGE_OPTIONS = ['10代', '20代', '30代', '40代', '50代', '60代以上'];
const GENDER_OPTIONS = ['女性', '男性', 'その他', '回答しない'];

// 保存先
const VOTES_DIR  = __DIR__ . '/data';
const VOTES_FILE = VOTES_DIR . '/votes.json';

/** 空の投票データ */
function empty_votes(): array
{
    return ['total_voters' => 0, 'counts' => [], 'comments' => [], 'ages' => [], 'genders' => []];
}

/** 投票データを読み込み（共有ロック） */
function load_votes(): array
{
    if (!is_file(VOTES_FILE)) {
        return empty_votes();
    }
    $fp = fopen(VOTES_FILE, 'r');
    if (!$fp) {
        return empty_votes();
    }
    flock($fp, LOCK_SH);
    $json = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    $data = json_decode($json ?: '', true);
    return is_array($data) ? array_merge(empty_votes(), $data) : empty_votes();
}
