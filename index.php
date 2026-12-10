<?php

require_once __DIR__ . '/lib/repo.php';
require_once __DIR__ . '/lib/ui.php';

$counts = Repo::counts();

$budget = one('SELECT COUNT(*) AS projects, SUM(budget) AS total, AVG(budget) AS average FROM projects');
$invoiced = one('SELECT COUNT(*) AS invoices, SUM(amount) AS total FROM invoices');
$collected = scalar('SELECT COALESCE(SUM(amount), 0) FROM payments');
$outstanding = (float) ($invoiced['total'] ?? 0) - (float) $collected;
$overdue = (int) scalar("SELECT COUNT(*) FROM invoices WHERE status = 'OVERDUE'");
$byStatus = all('SELECT status, COUNT(*) AS projects, SUM(budget) AS total FROM projects GROUP BY status ORDER BY SUM(budget) DESC');
$maxBudget = 1.0;
foreach ($byStatus as $row) {
    $maxBudget = max($maxBudget, (float) $row['total']);
}
$recent = all(
    'SELECT i.*, p.code AS project_code, c.name AS client_name,
            (SELECT COALESCE(SUM(pay.amount), 0) FROM payments pay WHERE pay.invoice_id = i.id) AS paid
     FROM invoices i LEFT JOIN projects p ON p.id = i.project_id LEFT JOIN clients c ON c.id = p.client_id
     ORDER BY i.issue_date DESC LIMIT 6'
);

ob_start();
?>
<div class="cards">
  <div class="card accent">
    <div class="label">Total project budget</div>
    <div class="value"><?= e(money($budget['total'] ?? 0)) ?></div>
    <div class="hint"><?= (int) ($budget['projects'] ?? 0) ?> projects, average <?= e(money($budget['average'] ?? 0)) ?></div>
  </div>
  <div class="card">
    <div class="label">Invoiced</div>
    <div class="value"><?= e(money($invoiced['total'] ?? 0)) ?></div>
    <div class="hint"><?= (int) ($invoiced['invoices'] ?? 0) ?> invoices</div>
  </div>
  <div class="card">
    <div class="label">Collected</div>
    <div class="value" style="color:var(--ok)"><?= e(money($collected)) ?></div>
    <div class="hint"><?= (int) $counts['payments'] ?> payments recorded</div>
  </div>
  <div class="card">
    <div class="label">Outstanding</div>
    <div class="value" style="color:var(--danger)"><?= e(money($outstanding)) ?></div>
    <div class="hint"><?= $overdue ?> overdue invoice<?= $overdue === 1 ? '' : 's' ?></div>
  </div>
</div>

<div class="cards six">
  <div class="card"><div class="label">Clients</div><div class="value"><?= (int) $counts['clients'] ?></div></div>
  <div class="card"><div class="label">Engineers</div><div class="value"><?= (int) $counts['engineers'] ?></div></div>
  <div class="card"><div class="label">Services</div><div class="value"><?= (int) $counts['services'] ?></div></div>
  <div class="card"><div class="label">Projects</div><div class="value"><?= (int) $counts['projects'] ?></div></div>
  <div class="card"><div class="label">Invoices</div><div class="value"><?= (int) $counts['invoices'] ?></div></div>
  <div class="card"><div class="label">Payments</div><div class="value"><?= (int) $counts['payments'] ?></div></div>
</div>

<div class="split">
  <section class="panel">
    <div class="panel-head">
      <div><h2>Budget by status</h2><p>Grouped total of every project, from the same GROUP BY report as the reports page.</p></div>
    </div>
    <div class="panel-body">
      <div class="bars">
        <?php foreach ($byStatus as $row): ?>
          <div class="bar-row">
            <span><?= e(ProjectStatus::from($row['status'])->label()) ?></span>
            <span class="bar-track"><span class="bar-fill" style="width: <?= (int) round(((float) $row['total'] / $maxBudget) * 100) ?>%"></span></span>
            <span class="bar-value"><?= e(money($row['total'])) ?></span>
          </div>
        <?php endforeach; ?>
        <?php if (!$byStatus): ?><p class="muted">No projects yet.</p><?php endif; ?>
      </div>
    </div>
  </section>

  <section class="panel">
    <div class="panel-head">
      <div><h2>Latest invoices</h2><p>Newest six, with what has been paid against each.</p></div>
      <a class="btn btn-sm" href="invoices.php">All invoices</a>
    </div>
    <table>
      <thead><tr><th>Invoice</th><th>Client</th><th class="num">Amount</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $row): ?>
        <tr>
          <td class="nowrap"><a href="invoices.php?id=<?= (int) $row['id'] ?>"><strong><?= e($row['invoice_number']) ?></strong></a></td>
          <td class="muted"><?= e($row['client_name'] ?? '—') ?></td>
          <td class="num"><?= e(money($row['amount'])) ?></td>
          <td><?= badge($row['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="4" class="empty">No invoices yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </section>
</div>
<?php
$content = ob_get_clean();
layout('Dashboard', 'index.php', $content, brand_name() . ' · ' . date('l j F Y'));
