<?php

require_once __DIR__ . '/repo.php';

/**
 * The reporting and query surface. Each entry is one of the named queries the
 * desktop project ran in JPQL, written here in SQL: aggregates, GROUP BY,
 * joins, LIKE and a LEFT JOIN ... IS NULL. The reports page runs them and the
 * dashboard reuses two of them.
 */
function reports(): array
{
    return [
        'project-budget-summary' => [
            'title' => 'Project budget summary',
            'technique' => 'Aggregate: COUNT, SUM, AVG, MIN, MAX',
            'params' => [],
            'columns' => [
                ['projects', 'Projects', 'int'],
                ['total', 'Total budget', 'money'],
                ['average', 'Average budget', 'money'],
                ['smallest', 'Smallest', 'money'],
                ['largest', 'Largest', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT COUNT(*) AS projects, SUM(budget) AS total, AVG(budget) AS average,
                        MIN(budget) AS smallest, MAX(budget) AS largest
                 FROM projects'
            ),
        ],
        'budget-by-status' => [
            'title' => 'Budget by project status',
            'technique' => 'GROUP BY with SUM and AVG',
            'params' => [],
            'columns' => [
                ['status', 'Status', 'status'],
                ['projects', 'Projects', 'int'],
                ['total', 'Budget', 'money'],
                ['average', 'Average', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT status, COUNT(*) AS projects, SUM(budget) AS total, AVG(budget) AS average
                 FROM projects GROUP BY status ORDER BY SUM(budget) DESC'
            ),
        ],
        'services-per-project' => [
            'title' => 'Systems installed per project',
            'technique' => 'JOIN across the link table with GROUP BY',
            'params' => [],
            'columns' => [
                ['code', 'Project', 'text'],
                ['title', 'Title', 'text'],
                ['systems', 'Systems', 'int'],
            ],
            'run' => fn(array $p) => all(
                'SELECT p.code, p.title, COUNT(ps.service_id) AS systems
                 FROM projects p JOIN project_service ps ON ps.project_id = p.id
                 GROUP BY p.code, p.title ORDER BY COUNT(ps.service_id) DESC, p.code'
            ),
        ],
        'engineer-workload' => [
            'title' => 'Engineer workload',
            'technique' => 'JOIN across the link table with GROUP BY and COUNT',
            'params' => [],
            'columns' => [
                ['full_name', 'Engineer', 'text'],
                ['projects', 'Projects', 'int'],
            ],
            'run' => fn(array $p) => all(
                'SELECT e.full_name, COUNT(pe.project_id) AS projects
                 FROM engineers e JOIN project_engineer pe ON pe.engineer_id = e.id
                 GROUP BY e.full_name ORDER BY COUNT(pe.project_id) DESC, e.full_name'
            ),
        ],
        'projects-by-status' => [
            'title' => 'Projects with a given status',
            'technique' => 'Named parameter on an enum column',
            'params' => [
                'status' => ['label' => 'Project status', 'options' => ProjectStatus::labels(), 'default' => 'ACTIVE'],
            ],
            'columns' => [
                ['code', 'Code', 'text'],
                ['title', 'Title', 'text'],
                ['client', 'Client', 'text'],
                ['budget', 'Budget', 'money'],
                ['start_date', 'Starts', 'date'],
            ],
            'run' => fn(array $p) => all(
                'SELECT p.code, p.title, c.name AS client, p.budget, p.start_date
                 FROM projects p LEFT JOIN clients c ON c.id = p.client_id
                 WHERE p.status = ? ORDER BY p.budget DESC',
                [$p['status']]
            ),
        ],
        'projects-by-client' => [
            'title' => 'Projects of a client (name search)',
            'technique' => 'LIKE with a named parameter',
            'params' => [
                'name' => ['label' => 'Client name contains', 'text' => true, 'default' => ''],
            ],
            'columns' => [
                ['code', 'Code', 'text'],
                ['title', 'Title', 'text'],
                ['client', 'Client', 'text'],
                ['budget', 'Budget', 'money'],
                ['start_date', 'Starts', 'date'],
            ],
            'run' => fn(array $p) => all(
                'SELECT p.code, p.title, c.name AS client, p.budget, p.start_date
                 FROM projects p JOIN clients c ON c.id = p.client_id
                 WHERE c.name LIKE ? ORDER BY p.start_date DESC',
                ['%' . $p['name'] . '%']
            ),
        ],
        'projects-above-budget' => [
            'title' => 'Projects above a budget',
            'technique' => 'Numeric named parameter',
            'params' => [
                'min' => ['label' => 'Minimum budget', 'text' => true, 'default' => '1000000'],
            ],
            'columns' => [
                ['code', 'Code', 'text'],
                ['title', 'Title', 'text'],
                ['client', 'Client', 'text'],
                ['budget', 'Budget', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT p.code, p.title, c.name AS client, p.budget
                 FROM projects p LEFT JOIN clients c ON c.id = p.client_id
                 WHERE p.budget > ? ORDER BY p.budget DESC',
                [(float) $p['min']]
            ),
        ],
        'engineers-without-projects' => [
            'title' => 'Engineers with no project',
            'technique' => 'LEFT JOIN ... IS NULL',
            'params' => [],
            'columns' => [
                ['full_name', 'Engineer', 'text'],
                ['role', 'Role', 'text'],
                ['specialization', 'Specialization', 'text'],
            ],
            'run' => fn(array $p) => all(
                'SELECT e.full_name, e.role, e.specialization
                 FROM engineers e LEFT JOIN project_engineer pe ON pe.engineer_id = e.id
                 WHERE pe.project_id IS NULL ORDER BY e.full_name'
            ),
        ],
        'engineer-salary-by-role' => [
            'title' => 'Headcount and average salary by role',
            'technique' => 'GROUP BY with COUNT and AVG',
            'params' => [],
            'columns' => [
                ['role', 'Role', 'text'],
                ['people', 'People', 'int'],
                ['average', 'Average salary', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT role, COUNT(*) AS people, AVG(monthly_salary) AS average
                 FROM engineers GROUP BY role ORDER BY COUNT(*) DESC, role'
            ),
        ],
        'invoice-summary' => [
            'title' => 'Invoice summary',
            'technique' => 'Aggregate: COUNT, SUM, AVG, MIN, MAX',
            'params' => [],
            'columns' => [
                ['invoices', 'Invoices', 'int'],
                ['total', 'Total invoiced', 'money'],
                ['average', 'Average', 'money'],
                ['smallest', 'Smallest', 'money'],
                ['largest', 'Largest', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT COUNT(*) AS invoices, SUM(amount) AS total, AVG(amount) AS average,
                        MIN(amount) AS smallest, MAX(amount) AS largest FROM invoices'
            ),
        ],
        'invoices-unpaid' => [
            'title' => 'Unpaid invoices',
            'technique' => 'Inequality on an enum column, ordered by due date',
            'params' => [],
            'columns' => [
                ['invoice_number', 'Invoice', 'text'],
                ['project', 'Project', 'text'],
                ['amount', 'Amount', 'money'],
                ['due_date', 'Due', 'date'],
                ['status', 'Status', 'status'],
            ],
            'run' => fn(array $p) => all(
                "SELECT i.invoice_number, p.code AS project, i.amount, i.due_date, i.status
                 FROM invoices i LEFT JOIN projects p ON p.id = i.project_id
                 WHERE i.status <> 'PAID' ORDER BY i.due_date"
            ),
        ],
        'invoices-by-status' => [
            'title' => 'Invoices with a given status',
            'technique' => 'Named parameter on an enum column',
            'params' => [
                'status' => ['label' => 'Invoice status', 'options' => InvoiceStatus::labels(), 'default' => 'OVERDUE'],
            ],
            'columns' => [
                ['invoice_number', 'Invoice', 'text'],
                ['project', 'Project', 'text'],
                ['amount', 'Amount', 'money'],
                ['due_date', 'Due', 'date'],
            ],
            'run' => fn(array $p) => all(
                'SELECT i.invoice_number, p.code AS project, i.amount, i.due_date
                 FROM invoices i LEFT JOIN projects p ON p.id = i.project_id
                 WHERE i.status = ? ORDER BY i.due_date',
                [$p['status']]
            ),
        ],
        'invoices-by-project' => [
            'title' => 'Invoices of a project',
            'technique' => 'Join on the project code',
            'params' => [
                'code' => ['label' => 'Project code', 'text' => true, 'default' => 'PRJ-2026-01'],
            ],
            'columns' => [
                ['invoice_number', 'Invoice', 'text'],
                ['amount', 'Amount', 'money'],
                ['paid', 'Paid', 'money'],
                ['issue_date', 'Issued', 'date'],
                ['due_date', 'Due', 'date'],
                ['status', 'Status', 'status'],
            ],
            'run' => fn(array $p) => all(
                'SELECT i.invoice_number, i.amount,
                        (SELECT COALESCE(SUM(pay.amount), 0) FROM payments pay WHERE pay.invoice_id = i.id) AS paid,
                        i.issue_date, i.due_date, i.status
                 FROM invoices i JOIN projects p ON p.id = i.project_id
                 WHERE p.code = ? ORDER BY i.issue_date',
                [$p['code']]
            ),
        ],
        'invoice-totals-per-client' => [
            'title' => 'Invoiced total per client',
            'technique' => 'Two joins with GROUP BY and SUM',
            'params' => [],
            'columns' => [
                ['client', 'Client', 'text'],
                ['invoices', 'Invoices', 'int'],
                ['total', 'Invoiced', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT c.name AS client, COUNT(i.id) AS invoices, SUM(i.amount) AS total
                 FROM invoices i JOIN projects p ON p.id = i.project_id JOIN clients c ON c.id = p.client_id
                 GROUP BY c.name ORDER BY SUM(i.amount) DESC'
            ),
        ],
        'payments-per-method' => [
            'title' => 'Collected per payment method',
            'technique' => 'GROUP BY on an enum column with SUM',
            'params' => [],
            'columns' => [
                ['method', 'Method', 'method'],
                ['payments', 'Payments', 'int'],
                ['total', 'Collected', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT method, COUNT(*) AS payments, SUM(amount) AS total
                 FROM payments GROUP BY method ORDER BY SUM(amount) DESC'
            ),
        ],
        'payment-summary' => [
            'title' => 'Payment summary',
            'technique' => 'Aggregate: COUNT, SUM, AVG, MIN, MAX',
            'params' => [],
            'columns' => [
                ['payments', 'Payments', 'int'],
                ['total', 'Collected', 'money'],
                ['average', 'Average', 'money'],
                ['smallest', 'Smallest', 'money'],
                ['largest', 'Largest', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT COUNT(*) AS payments, SUM(amount) AS total, AVG(amount) AS average,
                        MIN(amount) AS smallest, MAX(amount) AS largest FROM payments'
            ),
        ],
        'service-price-stats' => [
            'title' => 'Price list statistics',
            'technique' => 'Aggregate on the price list',
            'params' => [],
            'columns' => [
                ['services', 'Services', 'int'],
                ['total', 'Total of prices', 'money'],
                ['average', 'Average price', 'money'],
                ['smallest', 'Cheapest', 'money'],
                ['largest', 'Most expensive', 'money'],
            ],
            'run' => fn(array $p) => all(
                'SELECT COUNT(*) AS services, SUM(unit_price) AS total, AVG(unit_price) AS average,
                        MIN(unit_price) AS smallest, MAX(unit_price) AS largest FROM services'
            ),
        ],
        'clients-by-city' => [
            'title' => 'Clients per city',
            'technique' => 'GROUP BY with COUNT',
            'params' => [],
            'columns' => [
                ['city', 'City', 'text'],
                ['clients', 'Clients', 'int'],
            ],
            'run' => fn(array $p) => all(
                'SELECT city, COUNT(*) AS clients FROM clients GROUP BY city ORDER BY COUNT(*) DESC, city'
            ),
        ],
        'clients-by-industry' => [
            'title' => 'Clients in an industry',
            'technique' => 'Named parameter',
            'params' => [
                'industry' => ['label' => 'Industry', 'text' => true, 'default' => 'Healthcare'],
            ],
            'columns' => [
                ['name', 'Client', 'text'],
                ['city', 'City', 'text'],
                ['contact_person', 'Contact', 'text'],
                ['client_since', 'Client since', 'date'],
            ],
            'run' => fn(array $p) => all(
                'SELECT name, city, contact_person, client_since FROM clients
                 WHERE industry = ? ORDER BY name',
                [$p['industry']]
            ),
        ],
    ];
}

function run_report(string $key, array $input): array
{
    $all = reports();
    if (!isset($all[$key])) {
        $key = array_key_first($all);
    }
    $report = $all[$key];
    $params = [];
    foreach ($report['params'] as $name => $spec) {
        $value = $input[$name] ?? ($spec['default'] ?? '');
        if (isset($spec['options'])) {
            if (!isset($spec['options'][$value])) {
                $value = $spec['default'] ?? array_key_first($spec['options']);
            }
        }
        $params[$name] = $value;
    }
    $rows = ($report['run'])($params);
    return ['key' => $key, 'report' => $report, 'params' => $params, 'rows' => $rows];
}
