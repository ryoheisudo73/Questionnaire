<?php
require_once __DIR__ . '/dramas.php';

$dramas = get_dramas();
$votes  = load_votes();
$total  = (int)$votes['total_voters'];
$justVoted = isset($_GET['voted']);

// ランキング作成（得票数降順、同数はマスター順）
$order = array_flip(array_keys($dramas));
$rows = [];
foreach ($dramas as $id => $d) {
    $rows[] = $d + ['count' => (int)($votes['counts'][$id] ?? 0)];
}
usort($rows, fn($a, $b) => [$b['count'], $order[$a['id']]] <=> [$a['count'], $order[$b['id']]]);

// 同順位対応の順位付け
$rank = 0;
$prev = null;
foreach ($rows as $i => &$r) {
    if ($r['count'] !== $prev) {
        $rank = $i + 1;
        $prev = $r['count'];
    }
    $r['rank'] = $rank;
    $r['rate'] = $total > 0 ? round($r['count'] / $total * 100, 1) : 0;
}
unset($r);

$voted   = array_values(array_filter($rows, fn($r) => $r['count'] > 0));
$zero    = array_values(array_filter($rows, fn($r) => $r['count'] === 0));
$maxRate = $voted ? max(array_column($voted, 'rate')) : 0;

$comments = array_reverse($votes['comments']); // 新着順
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>集計結果 | 2026年秋ドラマ 人気投票</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
  <div class="container">
    <p class="eyebrow">2026 AUTUMN DRAMA</p>
    <h1>集計結果</h1>
    <p class="lead"><a href="index.php">← 投票フォームへ戻る</a></p>
  </div>
</header>

<main class="container">
  <?php if ($justVoted): ?>
    <div class="notice notice-thanks">🎉 投票ありがとうございました！</div>
  <?php endif; ?>

  <section class="summary">
    <div class="stat">
      <span class="stat-label">総投票人数</span>
      <span class="stat-value"><?= number_format($total) ?><small>人</small></span>
    </div>
    <div class="stat">
      <span class="stat-label">得票のあった作品</span>
      <span class="stat-value"><?= count($voted) ?><small>/ <?= count($dramas) ?>作品</small></span>
    </div>
    <div class="stat">
      <span class="stat-label">コメント数</span>
      <span class="stat-value"><?= count($comments) ?><small>件</small></span>
    </div>
  </section>

  <nav class="tabs" aria-label="曜日で絞り込み">
    <button type="button" class="tab is-active" data-day="all">すべて</button>
    <?php foreach (DAY_LABELS as $day => $label): ?>
      <button type="button" class="tab" data-day="<?= h($day) ?>"><?= h($label) ?></button>
    <?php endforeach; ?>
  </nav>

  <section>
    <h2 class="section-title">ランキング</h2>
    <?php if (!$voted): ?>
      <p class="empty">まだ投票がありません。<a href="index.php">最初の1票を投じる</a></p>
    <?php else: ?>
      <ol class="ranking">
        <?php foreach ($voted as $r): ?>
          <li class="rank-row <?= $r['rank'] <= 3 ? 'top top-' . $r['rank'] : '' ?>" data-day="<?= h($r['day']) ?>">
            <div class="rank-badge"><?= $r['rank'] <= 3 ? '<span class="crown" aria-hidden="true">👑</span>' : '' ?><?= $r['rank'] ?><small>位</small></div>
            <div class="rank-main">
              <div class="rank-head">
                <span class="rank-title"><?= h($r['title']) ?></span>
                <span class="rank-slot"><?= h($r['day_label']) ?>／<?= h($r['slot']) ?></span>
              </div>
              <div class="bar" role="img" aria-label="得票率 <?= $r['rate'] ?>%">
                <span style="width: <?= $maxRate > 0 ? $r['rate'] / $maxRate * 100 : 0 ?>%"></span>
              </div>
            </div>
            <div class="rank-num">
              <strong><?= number_format($r['count']) ?></strong>票
              <small><?= $r['rate'] ?>%</small>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
      <p class="note">※得票率は総投票人数に対する割合です（1人最大3票のため合計は100%を超えます）。</p>
    <?php endif; ?>

    <?php if ($zero): ?>
      <details class="zero-list">
        <summary>0票の作品（<span class="zero-count"><?= count($zero) ?></span>作品）</summary>
        <ul>
          <?php foreach ($zero as $r): ?>
            <li data-day="<?= h($r['day']) ?>">
              <span><?= h($r['title']) ?></span>
              <small><?= h($r['day_label']) ?>／<?= h($r['slot']) ?></small>
            </li>
          <?php endforeach; ?>
        </ul>
      </details>
    <?php endif; ?>
  </section>

  <?php if ($votes['ages'] || $votes['genders']): ?>
    <section>
      <h2 class="section-title">投票者の属性</h2>
      <div class="attr-grid">
        <?php foreach (['年代' => [$votes['ages'], AGE_OPTIONS], '性別' => [$votes['genders'], GENDER_OPTIONS]] as $label => [$counts, $opts]): ?>
          <?php $sum = array_sum($counts); ?>
          <div class="attr-box">
            <h3><?= h($label) ?> <small>（回答 <?= $sum ?>件）</small></h3>
            <?php foreach ($opts as $o): $c = (int)($counts[$o] ?? 0); $p = $sum ? round($c / $sum * 100, 1) : 0; ?>
              <div class="attr-row">
                <span class="attr-label"><?= h($o) ?></span>
                <div class="bar bar-sm"><span style="width: <?= $p ?>%"></span></div>
                <span class="attr-val"><?= $c ?>（<?= $p ?>%）</span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section>
    <h2 class="section-title">みんなの一言コメント</h2>
    <?php if (!$comments): ?>
      <p class="empty">まだコメントはありません。</p>
    <?php else: ?>
      <ul class="comments">
        <?php foreach ($comments as $c): $d = $dramas[$c['drama_id']] ?? null; ?>
          <li class="comment" data-day="<?= h($d['day'] ?? '') ?>">
            <div class="comment-head">
              <span class="comment-drama"><?= h($d['title'] ?? '（不明な作品）') ?></span>
              <time><?= h($c['created_at'] ?? '') ?></time>
            </div>
            <p><?= nl2br(h($c['text'] ?? '')) ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <p class="back-link"><a href="index.php" class="btn btn-primary">投票フォームへ</a></p>
</main>

<script>
(() => {
  const tabs = document.querySelectorAll('.tab');
  const items = document.querySelectorAll('[data-day]:not(.tab)');
  const zeroCount = document.querySelector('.zero-count');
  tabs.forEach(t => t.addEventListener('click', () => {
    const day = t.dataset.day;
    tabs.forEach(x => x.classList.toggle('is-active', x === t));
    items.forEach(el => { el.hidden = day !== 'all' && el.dataset.day !== day; });
    if (zeroCount) {
      zeroCount.textContent = document.querySelectorAll('.zero-list li:not([hidden])').length;
    }
  }));
})();
</script>
</body>
</html>
