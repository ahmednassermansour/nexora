<?php

require_once __DIR__ . '/lib/repo.php';
require_once __DIR__ . '/lib/ui.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            Repo::saveClient($_POST, !empty($_POST['id']) ? (int) $_POST['id'] : null);
            flash('Client saved.');
        } elseif ($action === 'delete') {
            Repo::deleteClient((int) $_POST['id']);
            flash('Client deleted, with its projects and their invoices.');
        }
    } catch (Throwable $e) {
        flash('Could not save: ' . $e->getMessage());
    }
    redirect('clients.php');
}

$editing = null;
if (!empty($_GET['edit'])) {
    $editing = Repo::client((int) $_GET['edit']);
}
$creating = isset($_GET['new']);
$clients = Repo::clients();

$projectCounts = [];
foreach (all('SELECT client_id, COUNT(*) AS n FROM projects GROUP BY client_id') as $row) {
    $projectCounts[(int) $row['client_id']] = (int) $row['n'];
}

ob_start();
?>
<section class="panel">
  <div class="panel-head">
    <div><h2>Clients</h2><p>The companies we deliver projects for. Deleting a client also deletes its projects.</p></div>
    <div class="toolbar">
      <span class="search"><input type="search" placeholder="Search clients" data-filter="clients-table"></span>
      <a class="btn btn-primary" href="clients.php?new=1">New client</a>
    </div>
  </div>
  <table id="clients-table">
    <thead>
      <tr><th>Client</th><th>Industry</th><th>Contact</th><th>City</th><th>Client since</th><th class="num">Projects</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($clients as $c): ?>
      <tr>
        <td><strong><?= e($c->name) ?></strong><div class="meta"><?= e($c->email ?: '') ?></div></td>
        <td class="muted"><?= e($c->industry) ?></td>
        <td class="muted"><?= e($c->contactPerson) ?><div class="meta"><?= e($c->phone) ?></div></td>
        <td class="muted"><?= e($c->city) ?></td>
        <td class="muted"><?= e(date_fmt($c->clientSince)) ?></td>
        <td class="num"><?= (int) ($projectCounts[(int) $c->id] ?? 0) ?></td>
        <td class="num">
          <a class="btn btn-sm" href="clients.php?edit=<?= (int) $c->id ?>">Edit</a>
          <form method="post" style="display:inline" data-confirm="Delete <?= e($c->name) ?> and all of its projects?">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $c->id ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$clients): ?><tr><td colspan="7" class="empty">No clients yet. Add the first one.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php if ($creating || $editing): $c = $editing; ?>
<dialog open>
  <div class="dialog-head">
    <h2><?= $c ? 'Edit client' : 'New client' ?></h2>
    <a class="btn btn-sm" href="clients.php">Close</a>
  </div>
  <div class="dialog-body">
    <form method="post" class="grid">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $c ? (int) $c->id : '' ?>">
      <?= field('Client name', input('name', $c->name ?? '', 'text', ['required' => 'required'])) ?>
      <?= field('Industry', input('industry', $c->industry ?? '')) ?>
      <?= field('Contact person', input('contact_person', $c->contactPerson ?? '')) ?>
      <?= field('Phone', input('phone', $c->phone ?? '')) ?>
      <?= field('Email', input('email', $c->email ?? '', 'email')) ?>
      <?= field('City', input('city', $c->city ?? '')) ?>
      <?= field('Client since', input('client_since', $c->clientSince ?? '', 'date')) ?>
      <div class="form-actions">
        <a class="btn" href="clients.php">Cancel</a>
        <button class="btn btn-primary" type="submit">Save client</button>
      </div>
    </form>
  </div>
</dialog>
<?php endif; ?>
<?php
$content = ob_get_clean();
layout('Clients', 'clients.php', $content, count($clients) . ' client' . (count($clients) === 1 ? '' : 's'));
