<?php
session_start();
require_once __DIR__ . '/dramas.php';

$grouped = get_dramas_grouped();
$errors  = $_SESSION['errors'] ?? [];
$old     = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

$oldSelected = $old['dramas'] ?? [];
$hasVoted    = isset($_COOKIE['drama_voted']);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>2026年秋ドラマ 人気投票</title>
<link rel="stylesheet" href="style.css">
</head>
<body class="has-footer">
<header class="site-header">
  <div class="container">
    <p class="eyebrow">2026 AUTUMN DRAMA</p>
    <h1>2026年秋ドラマ 人気投票</h1>
    <p class="lead">良かった作品を <strong>1〜3作品</strong> 選んで投票してください。</p>
  </div>
</header>

<main class="container">
  <?php if ($hasVoted): ?>
    <div class="notice notice-thanks">
      🎉 投票ありがとうございました！このブラウザからは投票済みです。（再投票も可能ですが、1人1回のご協力をお願いします）
      <a href="result.php">集計結果を見る →</a>
    </div>
  <?php endif; ?>

  <?php if ($errors): ?>
    <div class="notice notice-error" role="alert">
      <ul>
        <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form id="vote-form" action="submit.php" method="post">
    <nav class="tabs" aria-label="曜日で絞り込み">
      <button type="button" class="tab is-active" data-day="all">すべて</button>
      <?php foreach (DAY_LABELS as $day => $label): ?>
        <button type="button" class="tab" data-day="<?= h($day) ?>"><?= h($label) ?></button>
      <?php endforeach; ?>
    </nav>

    <?php foreach ($grouped as $day => $list): ?>
      <section class="day-section" data-day="<?= h($day) ?>">
        <h2 class="day-title"><?= h(DAY_LABELS[$day]) ?><span><?= count($list) ?>作品</span></h2>
        <div class="drama-grid">
          <?php foreach ($list as $d): ?>
            <label class="drama-card">
              <input type="checkbox" name="dramas[]" value="<?= h($d['id']) ?>"
                     data-title="<?= h($d['title']) ?>"
                     <?= in_array($d['id'], $oldSelected, true) ? 'checked' : '' ?>>
              <span class="drama-body">
                <span class="drama-title"><?= h($d['title']) ?></span>
                <span class="drama-slot"><?= h($d['slot']) ?></span>
              </span>
              <span class="check-mark" aria-hidden="true"></span>
            </label>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>

    <section class="optional-box">
      <h2>任意アンケート <small>（入力しなくても投票できます）</small></h2>
      <div class="field-row">
        <label class="field">
          <span>年代</span>
          <select name="age">
            <option value="">選択しない</option>
            <?php foreach (AGE_OPTIONS as $a): ?>
              <option value="<?= h($a) ?>" <?= ($old['age'] ?? '') === $a ? 'selected' : '' ?>><?= h($a) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="field">
          <span>性別</span>
          <select name="gender">
            <option value="">選択しない</option>
            <?php foreach (GENDER_OPTIONS as $g): ?>
              <option value="<?= h($g) ?>" <?= ($old['gender'] ?? '') === $g ? 'selected' : '' ?>><?= h($g) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <label class="field">
        <span>一言コメントを書く作品</span>
        <select name="comment_drama" id="comment-drama" data-old="<?= h($old['comment_drama'] ?? '') ?>">
          <option value="">（作品を選択すると選べます）</option>
        </select>
      </label>
      <label class="field">
        <span>推しドラマへの一言コメント <small id="comment-count">0/100</small></span>
        <textarea name="comment" id="comment" maxlength="100" rows="3"
                  placeholder="例：今期一番のスケール！毎週楽しみ。"><?= h($old['comment'] ?? '') ?></textarea>
      </label>
    </section>

    <div class="sticky-footer">
      <div class="container footer-inner">
        <div class="counter">
          現在 <strong id="selected-count">0</strong>/3 作品選択中
          <span id="limit-msg" class="limit-msg" hidden>最大3つまで選択できます</span>
        </div>
        <div class="actions">
          <a href="result.php" class="btn btn-ghost">集計結果だけ見る</a>
          <button type="submit" id="submit-btn" class="btn btn-primary" disabled>投票する</button>
        </div>
      </div>
    </div>
  </form>
</main>

<script>
(() => {
  const MAX = 3;
  const boxes = [...document.querySelectorAll('input[name="dramas[]"]')];
  const countEl = document.getElementById('selected-count');
  const limitMsg = document.getElementById('limit-msg');
  const submitBtn = document.getElementById('submit-btn');
  const commentSel = document.getElementById('comment-drama');
  const comment = document.getElementById('comment');
  const commentCount = document.getElementById('comment-count');

  function update() {
    const checked = boxes.filter(b => b.checked);
    const full = checked.length >= MAX;
    boxes.forEach(b => {
      b.disabled = full && !b.checked;
      b.closest('.drama-card').classList.toggle('is-checked', b.checked);
      b.closest('.drama-card').classList.toggle('is-disabled', b.disabled);
    });
    countEl.textContent = checked.length;
    limitMsg.hidden = !full;
    submitBtn.disabled = checked.length === 0;

    // コメント対象作品のプルダウンを選択中の作品で更新
    const current = commentSel.value || commentSel.dataset.old;
    commentSel.dataset.old = '';
    commentSel.innerHTML = '';
    const ph = new Option(checked.length ? '選択しない' : '（作品を選択すると選べます）', '');
    commentSel.add(ph);
    checked.forEach(b => commentSel.add(new Option(b.dataset.title, b.value)));
    commentSel.value = checked.some(b => b.value === current) ? current
                     : (checked.length === 1 ? checked[0].value : '');
  }
  boxes.forEach(b => b.addEventListener('change', update));
  update();

  comment.addEventListener('input', () => {
    commentCount.textContent = `${[...comment.value].length}/100`;
  });
  comment.dispatchEvent(new Event('input'));

  // 曜日タブ
  const tabs = document.querySelectorAll('.tab');
  const sections = document.querySelectorAll('.day-section');
  tabs.forEach(t => t.addEventListener('click', () => {
    tabs.forEach(x => x.classList.toggle('is-active', x === t));
    sections.forEach(s => { s.hidden = t.dataset.day !== 'all' && s.dataset.day !== t.dataset.day; });
  }));

  document.getElementById('vote-form').addEventListener('submit', e => {
    const n = boxes.filter(b => b.checked).length;
    if (n < 1 || n > MAX) { e.preventDefault(); alert('1〜3作品を選択してください。'); return; }
    if (comment.value.trim() && !commentSel.value) {
      e.preventDefault(); alert('コメントを書く作品を選択してください。'); commentSel.focus();
    }
  });
})();
</script>
</body>
</html>
