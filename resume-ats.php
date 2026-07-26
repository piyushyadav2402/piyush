<?php
// ATS-friendly resume — single column, standard headings, no graphics/tables.
// Generated from data/portfolio.json; print → save as PDF.
$D = json_decode(file_get_contents(__DIR__ . '/data/portfolio.json'), true);
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($D['profile']['name']) ?> — Resume (ATS version)</title>
<meta name="robots" content="noindex">
<style>
  :root { color-scheme: light; }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { background: #666; font-family: Arial, Helvetica, sans-serif; }
  .toolbar {
    position: sticky; top: 0; background: #222; color: #eee; padding: 12px 20px;
    display: flex; gap: 16px; align-items: center; font-size: 14px; z-index: 5;
  }
  .toolbar button {
    background: #2f7bff; color: #fff; border: 0; border-radius: 6px;
    padding: 9px 22px; font-size: 14px; font-weight: bold; cursor: pointer;
  }
  .toolbar a { color: #9fd7ff; }
  .page {
    background: #fff; color: #111; max-width: 800px; margin: 24px auto;
    padding: 48px 56px; line-height: 1.45; font-size: 13.5px;
  }
  h1 { font-size: 26px; letter-spacing: 1px; text-transform: uppercase; }
  .role-line { font-size: 15px; font-weight: bold; margin: 2px 0 6px; }
  .contact-line { font-size: 12.5px; margin-bottom: 4px; }
  h2 {
    font-size: 14px; text-transform: uppercase; letter-spacing: 1.5px;
    border-bottom: 1.5px solid #111; padding-bottom: 3px; margin: 22px 0 10px;
  }
  p { margin-bottom: 8px; }
  ul { margin: 4px 0 10px 18px; }
  li { margin-bottom: 4px; }
  .job-head { display: flex; justify-content: space-between; font-weight: bold; font-size: 14px; }
  .job-org { font-style: italic; margin-bottom: 4px; }
  .skill-line { margin-bottom: 5px; }
  .skill-line b { }
  .proj-title { font-weight: bold; }
  @media print {
    .toolbar { display: none; }
    body { background: #fff; }
    .page { margin: 0; max-width: none; padding: 0.4in 0.5in; font-size: 12.5px; }
    h2 { break-after: avoid; }
    li, p { break-inside: avoid; }
  }
</style>
</head>
<body>

<div class="toolbar">
  <button onclick="window.print()">🖨 Print / Save as PDF</button>
  <span>ATS-optimized structure: single column · standard headings · no tables, icons or graphics.</span>
  <a href="admin.php">← back to admin</a>
</div>

<div class="page">
  <h1><?= e($D['profile']['name']) ?></h1>
  <div class="role-line"><?= e(implode(' | ', array_slice($D['profile']['roles'], 0, 2))) ?></div>
  <div class="contact-line">
    <?= e($D['contact']['phoneDisplay']) ?> | <?= e($D['contact']['email']) ?> |
    <?= e(preg_replace('#^https?://#', '', $D['contact']['linkedin'])) ?> | <?= e($D['contact']['location']) ?>
  </div>

  <h2>Professional Summary</h2>
  <?php foreach ($D['profile']['summary'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>

  <h2>Technical Skills</h2>
  <?php foreach ($D['skills'] as $g):
    // strip emoji/symbols from group titles for clean ATS parsing
    $title = trim(preg_replace('/[^\x20-\x7E]/u', '', $g['title']));
    $items = array_map(fn($i) => $i['label'], $g['items']); ?>
  <div class="skill-line"><b><?= e($title) ?>:</b> <?= e(implode('; ', $items)) ?></div>
  <?php endforeach; ?>

  <h2>Professional Experience</h2>
  <?php foreach ($D['experience'] as $x): ?>
  <div class="job-head"><span><?= e($x['role']) ?></span><span><?= e($x['period']) ?></span></div>
  <div class="job-org"><?= e($x['org']) ?></div>
  <ul>
    <?php foreach ($x['points'] as $pt): ?><li><?= e($pt) ?></li><?php endforeach; ?>
  </ul>
  <?php endforeach; ?>

  <h2>Projects</h2>
  <ul>
    <?php foreach ($D['projects'] as $p): ?>
    <li><span class="proj-title"><?= e($p['title']) ?>:</span> <?= e($p['desc']) ?>
      (<?= e(implode(', ', $p['tags'])) ?>)</li>
    <?php endforeach; ?>
  </ul>

  <h2>Education &amp; Certifications</h2>
  <ul>
    <?php foreach ($D['education'] as $ed): ?><li><?= e($ed) ?></li><?php endforeach; ?>
  </ul>

  <h2>Additional Information</h2>
  <p><b>Languages:</b> <?= e(implode(', ', $D['languages'])) ?> &nbsp;|&nbsp;
     <b>Interests:</b> <?= e(implode(', ', $D['interests'])) ?></p>
</div>

</body>
</html>
