<?php

require_once __DIR__ . '/lib/repo.php';
require_once __DIR__ . '/lib/ui.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            Repo::saveEngineer($_POST, !empty($_POST['id']) ? (int) $_POST['id'] : null);
            flash('Engineer saved.');
        } elseif ($action === 'delete') {
            Repo::deleteEngineer((int) $_POST['id']);
            flash('Engineer removed from the team and unlinked from their projects.');
        }
    } catch (Throwable $e) {
        flash('Could not save: ' . $e->getMessage());
    }
    redirect('engineers.php');
}

$editing = !empty($_GET['edit']) ? Repo::engineer((int) $_GET['edit']) : null;
$creating = isset($_GET['new']);
$engineers = Repo::engineers();
$load = [];
foreach (all('SELECT engineer_id, COUNT(*) AS n FROM project_engineer GROUP BY engineer_id') as $row) {
    $load[(int) $row['engineer_id']] = (int) $row['n'];
}

ob_start();
?>
<section class="panel">
  <div class="panel-head">
    <div><h2>Engineers</h2><p>The people who deliver the work. Removing one only breaks the project links.</p></div>
    <div class="toolbar">
      <span class="search"><input type="search" placeholder="Search engineers" data-filter="engineers-table"></span>
      <a class="btn btn-primary" href="engineers.php?new=1">New engineer</a>
    </div>
  </div>
  <table id="engineers-table">
    <thead><tr><th>Engineer</th><th>Role</th><th>Specialization</th><th>Certification</th><th class="num">Salary</th><th>Hired</th><th class="num">Projects</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($engineers as $en): ?>
      <tr>
        <td><strong><?= e($en->fullName) ?></strong></td>
        <td class="muted"><?= e($en->role) ?></td>
        <td class="muted"><?= e($en->specialization) ?></td>
        <td class="muted"><?= e($en->certification) ?></td>
        <td class="num"><?= e(money($en->monthlySalary)) ?></td>
        <td class="muted"><?= e(date_fmt($en->hireDate)) ?></td>
        <td class="num"><?= (int) ($load[(int) $en->id] ?? 0) ?></td>
        <td class="num">
          <a class="btn btn-sm" href="engineers.php?edit=<?= (int) $en->id ?>">Edit</a>
          <form method="post" style="display:inline" data-confirm="Remove <?= e($en->fullName) ?>?">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $en->id ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$engineers): ?><tr><td colspan="8" class="empty">No engineers yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</section>

<?php if ($creating || $editing): $en = $editing; ?>
<dialog open>
  <div class="dialog-head">
    <h2><?= $en ? 'Edit engineer' : 'New engineer' ?></h2>
    <a class="btn btn-sm" href="engineers.php">Close</a>
  </div>
  <div class="dialog-body">
    <form method="post" class="grid">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $en ? (int) $en->id : '' ?>">
      <?= field('Full name', input('full_name', $en->fullName ?? '', 'text', ['required' => 'required'])) ?>
      <?= field('Role', input('role', $en->role ?? '')) ?>
      <?= field('Specialization', input('specialization', $en->specialization ?? '')) ?>
      <?= field('Certification', input('certification', $en->certification ?? '')) ?>
      <?= field('Monthly salary', input('monthly_salary', $en->monthlySalary ?? '0', 'number', ['step' => '0.01', 'min' => '0'])) ?>
      <?= field('Hire date', input('hire_date', $en->hireDate ?? '', 'date')) ?>
      <div class="form-actions">
        <a class="btn" href="engineers.php">Cancel</a>
        <button class="btn btn-primary" type="submit">Save engineer</button>
      </div>
    </form>
  </div>
</dialog>
<?php endif; ?>
<?php
$content = ob_get_clean();
layout('Engineers', 'engineers.php', $content, count($engineers) . ' engineer' . (count($engineers) === 1 ? '' : 's'));
