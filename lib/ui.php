<?php

require_once __DIR__ . '/../brand.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Some hosts keep PHP's default session folder read-only; fall back to a
    // folder we can write so a flash message never breaks a page.
    $savePath = ini_get('session.save_path');
    if ($savePath && (!is_dir($savePath) || !is_writable($savePath))) {
        $fallback = sys_get_temp_dir() . '/nexora-sessions';
        if (!is_dir($fallback)) {
            @mkdir($fallback, 0775, true);
        }
        if (is_dir($fallback) && is_writable($fallback)) {
            session_save_path($fallback);
        }
    }
    @session_start();
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($value): string
{
    return number_format((float) $value, 2) . ' ' . brand()['currency'];
}

function date_fmt(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('j M Y', $ts) : e($date);
}

function badge(string $status): string
{
    $map = [
        'ACTIVE' => 'ok',
        'COMPLETED' => 'info',
        'PLANNED' => 'muted',
        'ON_HOLD' => 'warn',
        'CANCELLED' => 'danger',
        'PAID' => 'ok',
        'PARTIALLY_PAID' => 'warn',
        'ISSUED' => 'info',
        'OVERDUE' => 'danger',
        'DRAFT' => 'muted',
    ];
    $tone = $map[$status] ?? 'muted';
    $label = str_replace('_', ' ', strtolower($status));
    return '<span class="badge badge-' . $tone . '">' . e(ucfirst($label)) . '</span>';
}

function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function nav_items(): array
{
    return [
        'index.php' => ['Dashboard', 'M3 12h7V3H3v9zm0 9h7v-6H3v6zm10 0h7V12h-7v9zm0-18v6h7V3h-7z'],
        'clients.php' => ['Clients', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.87'],
        'engineers.php' => ['Engineers', 'M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM2 21v-1a6 6 0 0 1 12 0v1M17 11l3 3 4-4'],
        'services.php' => ['Services', 'M20 7H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2zM7 7V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2'],
        'projects.php' => ['Projects', 'M3 7h18v13H3zM3 7l3-3h5l2 3'],
        'invoices.php' => ['Invoices', 'M6 2h9l5 5v15H6zM14 2v6h6M9 13h8M9 17h5'],
        'reports.php' => ['Reports', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
    ];
}

function layout(string $title, string $active, string $content, string $subtitle = ''): void
{
    $b = brand();
    $flash = flash();
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e($b['name']) ?></title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark"><?= e(strtoupper(substr($b['name'], 0, 1))) ?></span>
      <span class="brand-text">
        <strong><?= e($b['name']) ?></strong>
        <small><?= e($b['tagline']) ?></small>
      </span>
    </div>
    <nav>
      <?php foreach (nav_items() as $href => [$label, $path]): ?>
        <a class="nav-link<?= $active === $href ? ' is-active' : '' ?>" href="<?= e($href) ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($path) ?>"/></svg>
          <span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <span class="dot"></span> Database connected
    </div>
  </aside>
  <main class="main">
    <header class="topbar">
      <div>
        <h1><?= e($title) ?></h1>
        <?php if ($subtitle !== ''): ?><p class="subtitle"><?= e($subtitle) ?></p><?php endif; ?>
      </div>
    </header>
    <?php if ($flash): ?>
      <div class="flash" id="flash"><?= e($flash) ?></div>
    <?php endif; ?>
    <?= $content ?>
  </main>
</div>
<script src="assets/app.js"></script>
</body>
</html>
    <?php
}

function field(string $label, string $html, bool $wide = false): string
{
    return '<label class="field' . ($wide ? ' field-wide' : '') . '"><span>' . e($label) . '</span>' . $html . '</label>';
}

function input(string $name, string $value = '', string $type = 'text', array $attrs = []): string
{
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . e($k) . '="' . e($v) . '"';
    }
    return '<input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"' . $extra . '>';
}

function select(string $name, array $options, ?string $selected, bool $placeholder = false): string
{
    $html = '<select name="' . e($name) . '">';
    if ($placeholder) {
        $html .= '<option value="">Choose…</option>';
    }
    foreach ($options as $value => $label) {
        $sel = ((string) $value === (string) $selected) ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html . '</select>';
}
