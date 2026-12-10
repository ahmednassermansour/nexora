<?php

require_once __DIR__ . '/lib/reports.php';
require_once __DIR__ . '/lib/ui.php';

$result = run_report((string) ($_GET['r'] ?? 'project-budget-summary'), $_GET);
$all = reports();

ob_start();
?>
<div class="split" style="grid-template-columns: 300px 1fr;">
  <section class="panel">
    <div class="panel-head"><div><h2>Queries</h2><p>Every report the desktop project ran.</p></div></div>
    <div class="panel-body stack">
      <?php foreach ($all as $key => $report): ?>
        <a class="nav-link<?= $result['key'] === $key ? ' is-active' : '' ?>" style="color:<?= $result['key'] === $key ? '#fff' : 'var(--ink)' ?>;background:<?= $result['key'] === $key ? 'var(--brand)' : 'transparent' ?>" href="reports.php?r=<?= e($key) ?>">
          <span><?= e($report['title']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div>
        <h2><?= e($result['report']['title']) ?></h2>
        <p><span class="tech"><?= e($result['report']['technique']) ?></span></p>
      </div>
      <span class="badge badge-muted"><?= count($result['rows']) ?> row<?= count($result['rows']) === 1 ? '' : 's' ?></span>
    </div>
    <?php if ($result['report']['params']): ?>
      <div class="panel-body" style="border-bottom:1px solid var(--line)">
        <form method="get" class="grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));align-items:end">
          <input type="hidden" name="r" value="<?= e($result['key']) ?>">
          <?php foreach ($result['report']['params'] as $name => $spec): ?>
            <?php if (isset($spec['options'])): ?>
              <?= field($spec['label'], select($name, $spec['options'], $result['params'][$name])) ?>
            <?php else: ?>
              <?= field($spec['label'], input($name, (string) $result['params'][$name])) ?>
            <?php endif; ?>
          <?php endforeach; ?>
          <div class="form-actions" style="margin:0;justify-content:flex-start"><button class="btn btn-primary" type="submit">Run</button></div>
        </form>
      </div>
    <?php endif; ?>
    <table>
      <thead>
        <tr>
          <?php foreach ($result['report']['columns'] as [$key, $label, $type]): ?>
            <th class="<?= in_array($type, ['money', 'int'], true) ? 'num' : '' ?>"><?= e($label) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($result['rows'] as $row): ?>
        <tr>
          <?php foreach ($result['report']['columns'] as [$key, $label, $type]): $value = $row[$key] ?? null; ?>
            <td class="<?= in_array($type, ['money', 'int'], true) ? 'num' : '' ?>">
              <?php if ($type === 'money'): ?>
                <?= e(money($value)) ?>
              <?php elseif ($type === 'int'): ?>
                <?= (int) $value ?>
              <?php elseif ($type === 'date'): ?>
                <?= e(date_fmt($value === null ? null : (string) $value)) ?>
              <?php elseif ($type === 'status'): ?>
                <?= badge((string) $value) ?>
              <?php elseif ($type === 'method'): ?>
                <?= e(PaymentMethod::from((string) $value)->label()) ?>
              <?php else: ?>
                <?= e((string) ($value ?? '—')) ?>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$result['rows']): ?><tr><td colspan="<?= count($result['report']['columns']) ?>" class="empty">No rows for this query.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </section>
</div>
<?php
$content = ob_get_clean();
layout('Reports', 'reports.php', $content, 'The reporting and query surface of the system');
