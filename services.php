<?php

require_once __DIR__ . '/lib/repo.php';
require_once __DIR__ . '/lib/ui.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            Repo::saveService($_POST, !empty($_POST['id']) ? (int) $_POST['id'] : null);
            flash('Service saved.');
        } elseif ($action === 'delete') {
            Repo::deleteService((int) $_POST['id']);
            flash('Service removed from the price list.');
        }
    } catch (Throwable $e) {
        flash('Could not save: ' . $e->getMessage());
    }
    redirect('services.php');
}

$editing = !empty($_GET['edit']) ? Repo::service((int) $_GET['edit']) : null;
$creating = isset($_GET['new']);
$services = Repo::services();
$used = [];
foreach (all('SELECT service_id, COUNT(*) AS n FROM project_service GROUP BY service_id') as $row) {
    $used[(int) $row['service_id']] = (int) $row['n'];
}

ob_start();
?>
<section class="panel">
  <div class="panel-head">
    <div><h2>Price list</h2><p>The systems and services we install, grouped by category.</p></div>
    <div class="toolbar">
      <span class="search"><input type="search" placeholder="Search services" data-filter="services-table"></span>
      <a class="btn btn-primary" href="services.php?new=1">New service</a>
    </div>
  </div>
  <table id="services-table">
    <thead><tr><th>Service</th><th>Category</th><th>Vendor</th><th class="num">Unit price</th><th class="num">Projects</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($services as $s): ?>
      <tr>
        <td><strong><?= e($s->name) ?></strong><div class="meta"><?= e($s->description) ?></div></td>
        <td class="muted"><?= e($s->categoryLabel()) ?></td>
        <td class="muted"><?= e($s->vendor) ?></td>
        <td class="num"><?= e(money($s->unitPrice)) ?></td>
        <td class="num"><?= (int) ($used[(int) $s->id] ?? 0) ?></td>
        <td class="num">
          <a class="btn btn-sm" href="services.php?edit=<?= (int) $s->id ?>">Edit</a>
          <form method="post" style="display:inline" data-confirm="Remove <?= e($s->name) ?> from the price list?">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $s->id ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$services): ?><tr><td colspan="6" class="empty">The price list is empty.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php if ($creating || $editing): $s = $editing; ?>
<dialog open>
  <div class="dialog-head">
    <h2><?= $s ? 'Edit service' : 'New service' ?></h2>
    <a class="btn btn-sm" href="services.php">Close</a>
  </div>
  <div class="dialog-body">
    <form method="post" class="grid">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $s ? (int) $s->id : '' ?>">
      <?= field('Service name', input('name', $s->name ?? '', 'text', ['required' => 'required'])) ?>
      <?= field('Category', select('category', ServiceCategory::labels(), $s->category ?? 'NETWORKING')) ?>
      <?= field('Unit price', input('unit_price', $s->unitPrice ?? '0', 'number', ['step' => '0.01', 'min' => '0'])) ?>
      <?= field('Vendor', input('vendor', $s->vendor ?? '')) ?>
      <label class="field field-wide"><span>Description</span><textarea name="description" rows="3"><?= e($s->description ?? '') ?></textarea></label>
      <div class="form-actions">
        <a class="btn" href="services.php">Cancel</a>
        <button class="btn btn-primary" type="submit">Save service</button>
      </div>
    </form>
  </div>
</dialog>
<?php endif; ?>
<?php
$content = ob_get_clean();
layout('Services', 'services.php', $content, count($services) . ' item' . (count($services) === 1 ? '' : 's') . ' on the price list');
