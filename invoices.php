<?php

require_once __DIR__ . '/lib/repo.php';
require_once __DIR__ . '/lib/ui.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $back = 'invoices.php' . (!empty($_POST['invoice_id']) ? '?id=' . (int) $_POST['invoice_id'] : '');
    try {
        if ($action === 'save') {
            Repo::saveInvoice($_POST, !empty($_POST['id']) ? (int) $_POST['id'] : null);
            flash('Invoice saved.');
            redirect('invoices.php');
        } elseif ($action === 'delete') {
            Repo::deleteInvoice((int) $_POST['id']);
            flash('Invoice deleted with its payments.');
            redirect('invoices.php');
        } elseif ($action === 'pay') {
            Repo::addPayment((int) $_POST['invoice_id'], $_POST);
            flash('Payment recorded.');
            redirect($back);
        } elseif ($action === 'unpay') {
            Repo::deletePayment((int) $_POST['id']);
            flash('Payment removed.');
            redirect($back);
        }
    } catch (Throwable $e) {
        flash('Could not save: ' . $e->getMessage());
        redirect($back);
    }
}

$editing = !empty($_GET['edit']) ? Repo::invoice((int) $_GET['edit']) : null;
$creating = isset($_GET['new']);
$invoices = Repo::invoices();
$projects = Repo::projects();
$projectCodes = [];
foreach ($projects as $p) {
    $projectCodes[(int) $p->id] = $p->code . ' — ' . $p->title;
}

$paid = [];
foreach (all('SELECT invoice_id, SUM(amount) AS total FROM payments GROUP BY invoice_id') as $row) {
    $paid[(int) $row['invoice_id']] = (float) $row['total'];
}

$detail = null;
if (!empty($_GET['id'])) {
    $detail = Repo::invoice((int) $_GET['id']);
}

ob_start();
?>
<section class="panel">
  <div class="panel-head">
    <div><h2>Invoices</h2><p>Raised against a project, settled by one or more payments.</p></div>
    <div class="toolbar">
      <span class="search"><input type="search" placeholder="Search invoices" data-filter="invoices-table"></span>
      <a class="btn btn-primary" href="invoices.php?new=1">New invoice</a>
    </div>
  </div>
  <table id="invoices-table">
    <thead><tr><th>Invoice</th><th>Project</th><th>Issued</th><th>Due</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($invoices as $i): $p = $paid[(int) $i->id] ?? 0.0; ?>
      <tr>
        <td><a href="invoices.php?id=<?= (int) $i->id ?>"><strong><?= e($i->invoiceNumber) ?></strong></a></td>
        <td class="muted"><?= e($projectCodes[(int) $i->projectId] ?? '—') ?></td>
        <td class="muted"><?= e(date_fmt($i->issueDate)) ?></td>
        <td class="muted"><?= e(date_fmt($i->dueDate)) ?></td>
        <td class="num"><?= e(money($i->amount)) ?></td>
        <td class="num" style="color:var(--ok)"><?= e(money($p)) ?></td>
        <td class="num"><strong><?= e(money($i->amount - $p)) ?></strong></td>
        <td><?= badge($i->status) ?></td>
        <td class="num">
          <a class="btn btn-sm" href="invoices.php?edit=<?= (int) $i->id ?>">Edit</a>
          <form method="post" style="display:inline" data-confirm="Delete <?= e($i->invoiceNumber) ?> and its payments?">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $i->id ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$invoices): ?><tr><td colspan="9" class="empty">No invoices yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php if ($detail): $payments = $detail->payments(); $totalPaid = $detail->paidTotal(); ?>
<section class="panel">
  <div class="panel-head">
    <div>
      <h2><?= e($detail->invoiceNumber) ?> · payments</h2>
      <p><?= e($projectCodes[(int) $detail->projectId] ?? 'No project') ?> · issued <?= e(date_fmt($detail->issueDate)) ?> · due <?= e(date_fmt($detail->dueDate)) ?></p>
    </div>
    <div class="toolbar">
      <span class="badge badge-info">Amount <?= e(money($detail->amount)) ?></span>
      <span class="badge badge-ok">Paid <?= e(money($totalPaid)) ?></span>
      <span class="badge badge-warn">Balance <?= e(money($detail->balance())) ?></span>
    </div>
  </div>
  <table>
    <thead><tr><th>Paid on</th><th>Method</th><th>Reference</th><th class="num">Amount</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payments as $pay): ?>
      <tr>
        <td><?= e(date_fmt($pay->paidOn)) ?></td>
        <td class="muted"><?= e($pay->methodLabel()) ?></td>
        <td class="muted"><?= e($pay->reference) ?></td>
        <td class="num"><?= e(money($pay->amount)) ?></td>
        <td class="num">
          <form method="post" data-confirm="Remove this payment?">
            <input type="hidden" name="action" value="unpay">
            <input type="hidden" name="id" value="<?= (int) $pay->id ?>">
            <input type="hidden" name="invoice_id" value="<?= (int) $detail->id ?>">
            <button class="btn btn-sm btn-danger" type="submit">Remove</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="5" class="empty">Nothing paid against this invoice yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <div class="panel-body">
    <form method="post" class="grid">
      <input type="hidden" name="action" value="pay">
      <input type="hidden" name="invoice_id" value="<?= (int) $detail->id ?>">
      <?= field('Amount', input('amount', $detail->balance() > 0 ? $detail->balance() : '0', 'number', ['step' => '0.01', 'min' => '0.01', 'required' => 'required'])) ?>
      <?= field('Paid on', input('paid_on', date('Y-m-d'), 'date', ['required' => 'required'])) ?>
      <?= field('Method', select('method', PaymentMethod::labels(), 'BANK_TRANSFER')) ?>
      <?= field('Reference', input('reference', '')) ?>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Record payment</button>
      </div>
    </form>
  </div>
</section>
<?php endif; ?>

<?php if ($creating || $editing): $i = $editing; ?>
<dialog open>
  <div class="dialog-head">
    <h2><?= $i ? 'Edit invoice' : 'New invoice' ?></h2>
    <a class="btn btn-sm" href="invoices.php">Close</a>
  </div>
  <div class="dialog-body">
    <form method="post" class="grid">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $i ? (int) $i->id : '' ?>">
      <?= field('Invoice number', input('invoice_number', $i->invoiceNumber ?? '', 'text', ['required' => 'required'])) ?>
      <?= field('Project', select('project_id', $projectCodes, $i->projectId ?? null, true)) ?>
      <?= field('Amount', input('amount', $i->amount ?? '0', 'number', ['step' => '0.01', 'min' => '0'])) ?>
      <?= field('Status', select('status', InvoiceStatus::labels(), $i->status ?? 'DRAFT')) ?>
      <?= field('Issue date', input('issue_date', $i->issueDate ?? date('Y-m-d'), 'date')) ?>
      <?= field('Due date', input('due_date', $i->dueDate ?? '', 'date')) ?>
      <div class="form-actions">
        <a class="btn" href="invoices.php">Cancel</a>
        <button class="btn btn-primary" type="submit">Save invoice</button>
      </div>
    </form>
  </div>
</dialog>
<?php endif; ?>
<?php
$content = ob_get_clean();
layout('Invoices', 'invoices.php', $content, count($invoices) . ' invoice' . (count($invoices) === 1 ? '' : 's'));
