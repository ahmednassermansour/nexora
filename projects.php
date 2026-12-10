<?php

require_once __DIR__ . '/lib/repo.php';
require_once __DIR__ . '/lib/ui.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            Repo::saveProject($_POST, !empty($_POST['id']) ? (int) $_POST['id'] : null);
            flash('Project saved.');
        } elseif ($action === 'delete') {
            Repo::deleteProject((int) $_POST['id']);
            flash('Project deleted with its invoices and payments.');
        }
    } catch (Throwable $e) {
        flash('Could not save: ' . $e->getMessage());
    }
    redirect('projects.php');
}

$editing = !empty($_GET['edit']) ? Repo::project((int) $_GET['edit']) : null;
$creating = isset($_GET['new']);
$projects = Repo::projects();
$clients = Repo::clients();
$engineers = Repo::engineers();
$services = Repo::services();

$clientNames = [];
foreach ($clients as $c) {
    $clientNames[(int) $c->id] = $c->name;
}
$counts = [
    'engineers' => [],
    'services' => [],
    'invoices' => [],
];
foreach (all('SELECT project_id, COUNT(*) AS n FROM project_engineer GROUP BY project_id') as $row) {
    $counts['engineers'][(int) $row['project_id']] = (int) $row['n'];
}
foreach (all('SELECT project_id, COUNT(*) AS n FROM project_service GROUP BY project_id') as $row) {
    $counts['services'][(int) $row['project_id']] = (int) $row['n'];
}
foreach (all('SELECT project_id, COUNT(*) AS n FROM invoices GROUP BY project_id') as $row) {
    $counts['invoices'][(int) $row['project_id']] = (int) $row['n'];
}

$chosenEngineers = [];
$chosenServices = [];
if ($editing) {
    foreach ($editing->engineers() as $en) {
        $chosenEngineers[] = (int) $en->id;
    }
    foreach ($editing->services() as $s) {
        $chosenServices[] = (int) $s->id;
    }
}

ob_start();
?>
<section class="panel">
  <div class="panel-head">
    <div><h2>Projects</h2><p>A project joins one client, a set of engineers and a set of systems, and carries the invoices.</p></div>
    <div class="toolbar">
      <span class="search"><input type="search" placeholder="Search projects" data-filter="projects-table"></span>
      <a class="btn btn-primary" href="projects.php?new=1">New project</a>
    </div>
  </div>
  <table id="projects-table">
    <thead><tr><th>Code</th><th>Project</th><th>Client</th><th>Status</th><th class="num">Budget</th><th class="num">Engineers</th><th class="num">Systems</th><th class="num">Invoices</th><th>Starts</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($projects as $p): ?>
      <tr>
        <td><strong><?= e($p->code) ?></strong></td>
        <td><?= e($p->title) ?></td>
        <td class="muted"><?= e($clientNames[(int) $p->clientId] ?? '—') ?></td>
        <td><?= badge($p->status) ?></td>
        <td class="num"><?= e(money($p->budget)) ?></td>
        <td class="num"><?= (int) ($counts['engineers'][(int) $p->id] ?? 0) ?></td>
        <td class="num"><?= (int) ($counts['services'][(int) $p->id] ?? 0) ?></td>
        <td class="num"><?= (int) ($counts['invoices'][(int) $p->id] ?? 0) ?></td>
        <td class="muted"><?= e(date_fmt($p->startDate)) ?></td>
        <td class="num">
          <a class="btn btn-sm" href="projects.php?edit=<?= (int) $p->id ?>">Edit</a>
          <form method="post" style="display:inline" data-confirm="Delete <?= e($p->code) ?> with its invoices?">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $p->id ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$projects): ?><tr><td colspan="10" class="empty">No projects yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php if ($creating || $editing): $p = $editing; ?>
<dialog open>
  <div class="dialog-head">
    <h2><?= $p ? 'Edit project' : 'New project' ?></h2>
    <a class="btn btn-sm" href="projects.php">Close</a>
  </div>
  <div class="dialog-body">
    <form method="post" class="grid">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $p ? (int) $p->id : '' ?>">
      <?= field('Project code', input('code', $p->code ?? '', 'text', ['required' => 'required', 'placeholder' => 'PRJ-2026-05'])) ?>
      <?= field('Title', input('title', $p->title ?? '', 'text', ['required' => 'required'])) ?>
      <?= field('Client', select('client_id', $clientNames, $p->clientId ?? null, true)) ?>
      <?= field('Status', select('status', ProjectStatus::labels(), $p->status ?? 'PLANNED')) ?>
      <?= field('Budget', input('budget', $p->budget ?? '0', 'number', ['step' => '0.01', 'min' => '0'])) ?>
      <?= field('Start date', input('start_date', $p->startDate ?? '', 'date')) ?>
      <?= field('End date', input('end_date', $p->endDate ?? '', 'date')) ?>
      <label class="field field-wide"><span>Engineers on the project</span>
        <div class="chips">
          <?php foreach ($engineers as $en): ?>
            <label class="chip"><input type="checkbox" name="engineer_ids[]" value="<?= (int) $en->id ?>"<?= in_array((int) $en->id, $chosenEngineers, true) ? ' checked' : '' ?>> <?= e($en->fullName) ?></label>
          <?php endforeach; ?>
          <?php if (!$engineers): ?><span class="meta">No engineers on the team yet.</span><?php endif; ?>
        </div>
      </label>
      <label class="field field-wide"><span>Systems and services installed</span>
        <div class="chips">
          <?php foreach ($services as $s): ?>
            <label class="chip"><input type="checkbox" name="service_ids[]" value="<?= (int) $s->id ?>"<?= in_array((int) $s->id, $chosenServices, true) ? ' checked' : '' ?>> <?= e($s->name) ?></label>
          <?php endforeach; ?>
          <?php if (!$services): ?><span class="meta">The price list is empty.</span><?php endif; ?>
        </div>
      </label>
      <div class="form-actions">
        <a class="btn" href="projects.php">Cancel</a>
        <button class="btn btn-primary" type="submit">Save project</button>
      </div>
    </form>
  </div>
</dialog>
<?php endif; ?>
<?php
$content = ob_get_clean();
layout('Projects', 'projects.php', $content, count($projects) . ' project' . (count($projects) === 1 ? '' : 's'));
