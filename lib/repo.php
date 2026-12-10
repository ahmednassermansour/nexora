<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/entities.php';

/**
 * Every read and write goes through here. Deleting a parent deletes or unlinks
 * its children the way the original desktop application did: a client takes its
 * projects, a project takes its invoices, an invoice takes its payments, and
 * removing an engineer or a service only breaks the links.
 */
final class Repo
{
    // ------------------------------------------------------------- clients

    /** @return Client[] */
    public static function clients(): array
    {
        return array_map([Client::class, 'fromRow'], all('SELECT * FROM clients ORDER BY name'));
    }

    public static function client(int $id): ?Client
    {
        $row = one('SELECT * FROM clients WHERE id = ?', [$id]);
        return $row ? Client::fromRow($row) : null;
    }

    public static function saveClient(array $in, ?int $id = null): int
    {
        $row = [
            'name' => trim((string) ($in['name'] ?? '')),
            'industry' => trim((string) ($in['industry'] ?? '')),
            'contact_person' => trim((string) ($in['contact_person'] ?? '')),
            'email' => trim((string) ($in['email'] ?? '')),
            'phone' => trim((string) ($in['phone'] ?? '')),
            'city' => trim((string) ($in['city'] ?? '')),
            'client_since' => self::dateOrNull($in['client_since'] ?? null),
        ];
        if ($row['name'] === '') {
            throw new InvalidArgumentException('Client name is required');
        }
        if ($id === null) {
            return insert('clients', $row);
        }
        update_row('clients', $id, $row);
        return $id;
    }

    public static function deleteClient(int $id): void
    {
        foreach (all('SELECT id FROM projects WHERE client_id = ?', [$id]) as $p) {
            self::deleteProject((int) $p['id']);
        }
        delete_row('clients', $id);
    }

    // ----------------------------------------------------------- engineers

    /** @return Engineer[] */
    public static function engineers(): array
    {
        return array_map([Engineer::class, 'fromRow'], all('SELECT * FROM engineers ORDER BY full_name'));
    }

    public static function engineer(int $id): ?Engineer
    {
        $row = one('SELECT * FROM engineers WHERE id = ?', [$id]);
        return $row ? Engineer::fromRow($row) : null;
    }

    public static function saveEngineer(array $in, ?int $id = null): int
    {
        $row = [
            'full_name' => trim((string) ($in['full_name'] ?? '')),
            'role' => trim((string) ($in['role'] ?? '')),
            'specialization' => trim((string) ($in['specialization'] ?? '')),
            'certification' => trim((string) ($in['certification'] ?? '')),
            'monthly_salary' => (float) ($in['monthly_salary'] ?? 0),
            'hire_date' => self::dateOrNull($in['hire_date'] ?? null),
        ];
        if ($row['full_name'] === '') {
            throw new InvalidArgumentException('Engineer name is required');
        }
        if ($id === null) {
            return insert('engineers', $row);
        }
        update_row('engineers', $id, $row);
        return $id;
    }

    public static function deleteEngineer(int $id): void
    {
        q('DELETE FROM project_engineer WHERE engineer_id = ?', [$id]);
        delete_row('engineers', $id);
    }

    // ------------------------------------------------------------ services

    /** @return ServiceItem[] */
    public static function services(): array
    {
        return array_map([ServiceItem::class, 'fromRow'], all('SELECT * FROM services ORDER BY category, name'));
    }

    public static function service(int $id): ?ServiceItem
    {
        $row = one('SELECT * FROM services WHERE id = ?', [$id]);
        return $row ? ServiceItem::fromRow($row) : null;
    }

    public static function saveService(array $in, ?int $id = null): int
    {
        $category = (string) ($in['category'] ?? '');
        if (!isset(ServiceCategory::labels()[$category])) {
            throw new InvalidArgumentException('Pick a service category');
        }
        $row = [
            'name' => trim((string) ($in['name'] ?? '')),
            'category' => $category,
            'unit_price' => (float) ($in['unit_price'] ?? 0),
            'vendor' => trim((string) ($in['vendor'] ?? '')),
            'description' => trim((string) ($in['description'] ?? '')),
        ];
        if ($row['name'] === '') {
            throw new InvalidArgumentException('Service name is required');
        }
        if ($id === null) {
            return insert('services', $row);
        }
        update_row('services', $id, $row);
        return $id;
    }

    public static function deleteService(int $id): void
    {
        q('DELETE FROM project_service WHERE service_id = ?', [$id]);
        delete_row('services', $id);
    }

    // ------------------------------------------------------------ projects

    /** @return Project[] */
    public static function projects(): array
    {
        return array_map([Project::class, 'fromRow'], all('SELECT * FROM projects ORDER BY code'));
    }

    public static function project(int $id): ?Project
    {
        $row = one('SELECT * FROM projects WHERE id = ?', [$id]);
        return $row ? Project::fromRow($row) : null;
    }

    /** @return Project[] */
    public static function projectsOfClient(int $clientId): array
    {
        return array_map(
            [Project::class, 'fromRow'],
            all('SELECT * FROM projects WHERE client_id = ? ORDER BY code', [$clientId])
        );
    }

    /** @return Project[] */
    public static function projectsOfEngineer(int $engineerId): array
    {
        return array_map([Project::class, 'fromRow'], all(
            'SELECT p.* FROM projects p JOIN project_engineer pe ON pe.project_id = p.id
             WHERE pe.engineer_id = ? ORDER BY p.code',
            [$engineerId]
        ));
    }

    /** @return Project[] */
    public static function projectsOfService(int $serviceId): array
    {
        return array_map([Project::class, 'fromRow'], all(
            'SELECT p.* FROM projects p JOIN project_service ps ON ps.project_id = p.id
             WHERE ps.service_id = ? ORDER BY p.code',
            [$serviceId]
        ));
    }

    /** @return Engineer[] */
    public static function engineersOfProject(int $projectId): array
    {
        return array_map([Engineer::class, 'fromRow'], all(
            'SELECT e.* FROM engineers e JOIN project_engineer pe ON pe.engineer_id = e.id
             WHERE pe.project_id = ? ORDER BY e.full_name',
            [$projectId]
        ));
    }

    /** @return ServiceItem[] */
    public static function servicesOfProject(int $projectId): array
    {
        return array_map([ServiceItem::class, 'fromRow'], all(
            'SELECT s.* FROM services s JOIN project_service ps ON ps.service_id = s.id
             WHERE ps.project_id = ? ORDER BY s.category, s.name',
            [$projectId]
        ));
    }

    /** @return Invoice[] */
    public static function invoicesOfProject(int $projectId): array
    {
        return array_map([Invoice::class, 'fromRow'], all(
            'SELECT * FROM invoices WHERE project_id = ? ORDER BY issue_date',
            [$projectId]
        ));
    }

    public static function saveProject(array $in, ?int $id = null): int
    {
        $status = (string) ($in['status'] ?? '');
        if (!isset(ProjectStatus::labels()[$status])) {
            throw new InvalidArgumentException('Pick a project status');
        }
        $row = [
            'code' => trim((string) ($in['code'] ?? '')),
            'title' => trim((string) ($in['title'] ?? '')),
            'budget' => (float) ($in['budget'] ?? 0),
            'status' => $status,
            'start_date' => self::dateOrNull($in['start_date'] ?? null),
            'end_date' => self::dateOrNull($in['end_date'] ?? null),
            'client_id' => !empty($in['client_id']) ? (int) $in['client_id'] : null,
        ];
        if ($row['code'] === '' || $row['title'] === '') {
            throw new InvalidArgumentException('Project code and title are required');
        }
        if ($id === null) {
            $id = insert('projects', $row);
        } else {
            update_row('projects', $id, $row);
        }

        q('DELETE FROM project_engineer WHERE project_id = ?', [$id]);
        foreach ((array) ($in['engineer_ids'] ?? []) as $engineerId) {
            q('INSERT INTO project_engineer (project_id, engineer_id) VALUES (?, ?)', [$id, (int) $engineerId]);
        }
        q('DELETE FROM project_service WHERE project_id = ?', [$id]);
        foreach ((array) ($in['service_ids'] ?? []) as $serviceId) {
            q('INSERT INTO project_service (project_id, service_id) VALUES (?, ?)', [$id, (int) $serviceId]);
        }
        return $id;
    }

    public static function deleteProject(int $id): void
    {
        foreach (all('SELECT id FROM invoices WHERE project_id = ?', [$id]) as $i) {
            self::deleteInvoice((int) $i['id']);
        }
        q('DELETE FROM project_engineer WHERE project_id = ?', [$id]);
        q('DELETE FROM project_service WHERE project_id = ?', [$id]);
        delete_row('projects', $id);
    }

    // ------------------------------------------------------------ invoices

    /** @return Invoice[] */
    public static function invoices(): array
    {
        return array_map([Invoice::class, 'fromRow'], all('SELECT * FROM invoices ORDER BY issue_date DESC'));
    }

    public static function invoice(int $id): ?Invoice
    {
        $row = one('SELECT * FROM invoices WHERE id = ?', [$id]);
        return $row ? Invoice::fromRow($row) : null;
    }

    public static function saveInvoice(array $in, ?int $id = null): int
    {
        $status = (string) ($in['status'] ?? '');
        if (!isset(InvoiceStatus::labels()[$status])) {
            throw new InvalidArgumentException('Pick an invoice status');
        }
        $row = [
            'invoice_number' => trim((string) ($in['invoice_number'] ?? '')),
            'amount' => (float) ($in['amount'] ?? 0),
            'issue_date' => self::dateOrNull($in['issue_date'] ?? null),
            'due_date' => self::dateOrNull($in['due_date'] ?? null),
            'status' => $status,
            'project_id' => !empty($in['project_id']) ? (int) $in['project_id'] : null,
        ];
        if ($row['invoice_number'] === '') {
            throw new InvalidArgumentException('Invoice number is required');
        }
        if ($id === null) {
            return insert('invoices', $row);
        }
        update_row('invoices', $id, $row);
        return $id;
    }

    public static function deleteInvoice(int $id): void
    {
        q('DELETE FROM payments WHERE invoice_id = ?', [$id]);
        delete_row('invoices', $id);
    }

    // ------------------------------------------------------------ payments

    /** @return Payment[] */
    public static function payments(): array
    {
        return array_map([Payment::class, 'fromRow'], all('SELECT * FROM payments ORDER BY paid_on DESC'));
    }

    /** @return Payment[] */
    public static function paymentsOfInvoice(int $invoiceId): array
    {
        return array_map([Payment::class, 'fromRow'], all(
            'SELECT * FROM payments WHERE invoice_id = ? ORDER BY paid_on, id',
            [$invoiceId]
        ));
    }

    public static function addPayment(int $invoiceId, array $in): int
    {
        $method = (string) ($in['method'] ?? '');
        if (!isset(PaymentMethod::labels()[$method])) {
            throw new InvalidArgumentException('Pick a payment method');
        }
        $amount = (float) ($in['amount'] ?? 0);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be more than zero');
        }
        $id = insert('payments', [
            'amount' => $amount,
            'paid_on' => self::dateOrNull($in['paid_on'] ?? null) ?? date('Y-m-d'),
            'method' => $method,
            'reference' => trim((string) ($in['reference'] ?? '')),
            'invoice_id' => $invoiceId,
        ]);
        self::refreshInvoiceStatus($invoiceId);
        return $id;
    }

    public static function deletePayment(int $id): void
    {
        $payment = one('SELECT invoice_id FROM payments WHERE id = ?', [$id]);
        delete_row('payments', $id);
        if ($payment) {
            self::refreshInvoiceStatus((int) $payment['invoice_id']);
        }
    }

    /** Same rule as the desktop app: payments decide whether an invoice is paid. */
    public static function refreshInvoiceStatus(int $invoiceId): void
    {
        $invoice = one('SELECT amount FROM invoices WHERE id = ?', [$invoiceId]);
        if (!$invoice) {
            return;
        }
        $paid = (float) scalar('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?', [$invoiceId]);
        if ($paid >= (float) $invoice['amount'] && $paid > 0) {
            q('UPDATE invoices SET status = ? WHERE id = ?', ['PAID', $invoiceId]);
        } elseif ($paid > 0) {
            q('UPDATE invoices SET status = ? WHERE id = ?', ['PARTIALLY_PAID', $invoiceId]);
        } else {
            // Every payment was removed: the invoice goes back to issued.
            q("UPDATE invoices SET status = 'ISSUED' WHERE id = ? AND status IN ('PAID', 'PARTIALLY_PAID')", [$invoiceId]);
        }
    }

    // ----------------------------------------------------------- utilities

    private static function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new InvalidArgumentException('Dates are written as YYYY-MM-DD');
        }
        return $value;
    }

    public static function counts(): array
    {
        return [
            'clients' => (int) scalar('SELECT COUNT(*) FROM clients'),
            'engineers' => (int) scalar('SELECT COUNT(*) FROM engineers'),
            'services' => (int) scalar('SELECT COUNT(*) FROM services'),
            'projects' => (int) scalar('SELECT COUNT(*) FROM projects'),
            'invoices' => (int) scalar('SELECT COUNT(*) FROM invoices'),
            'payments' => (int) scalar('SELECT COUNT(*) FROM payments'),
        ];
    }
}
