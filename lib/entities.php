<?php

require_once __DIR__ . '/enums.php';

/**
 * The six entities of the system. Each class mirrors one of the Java classes in
 * the original desktop project: same fields, same relations, same enums. The
 * relation methods read the link tables through the repository, so an object
 * can walk to its neighbours the way an ObjectDB entity could.
 */

abstract class Entity
{
    public ?int $id = null;

    /** @param array<string,mixed> $row */
    public static function fromRow(array $row): static
    {
        $e = new static();
        $e->id = isset($row['id']) ? (int) $row['id'] : null;
        foreach ($row as $column => $value) {
            $prop = self::camel($column);
            if ($prop === 'id') {
                continue;
            }
            if (property_exists($e, $prop)) {
                $e->$prop = $value;
            }
        }
        return $e;
    }

    protected static function camel(string $column): string
    {
        $parts = explode('_', $column);
        $first = array_shift($parts);
        return $first . implode('', array_map('ucfirst', $parts));
    }
}

final class Client extends Entity
{
    public string $name = '';
    public ?string $industry = null;
    public ?string $contactPerson = null;
    public ?string $email = null;
    public ?string $phone = null;
    public ?string $city = null;
    public ?string $clientSince = null;

    /** @return Project[] */
    public function projects(): array
    {
        return Repo::projectsOfClient((int) $this->id);
    }
}

final class Engineer extends Entity
{
    public string $fullName = '';
    public ?string $role = null;
    public ?string $specialization = null;
    public ?string $certification = null;
    public float $monthlySalary = 0.0;
    public ?string $hireDate = null;

    /** @return Project[] */
    public function projects(): array
    {
        return Repo::projectsOfEngineer((int) $this->id);
    }
}

final class ServiceItem extends Entity
{
    public string $name = '';
    public string $category = 'NETWORKING';
    public float $unitPrice = 0.0;
    public ?string $vendor = null;
    public ?string $description = null;

    /** @return Project[] */
    public function projects(): array
    {
        return Repo::projectsOfService((int) $this->id);
    }

    public function categoryLabel(): string
    {
        return ServiceCategory::from($this->category)->label();
    }
}

final class Project extends Entity
{
    public string $code = '';
    public string $title = '';
    public float $budget = 0.0;
    public string $status = 'PLANNED';
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?int $clientId = null;

    public function client(): ?Client
    {
        return $this->clientId ? Repo::client((int) $this->clientId) : null;
    }

    /** @return Engineer[] */
    public function engineers(): array
    {
        return Repo::engineersOfProject((int) $this->id);
    }

    /** @return ServiceItem[] */
    public function services(): array
    {
        return Repo::servicesOfProject((int) $this->id);
    }

    /** @return Invoice[] */
    public function invoices(): array
    {
        return Repo::invoicesOfProject((int) $this->id);
    }

    public function statusLabel(): string
    {
        return ProjectStatus::from($this->status)->label();
    }

    public function invoicedTotal(): float
    {
        return (float) scalar('SELECT COALESCE(SUM(amount), 0) FROM invoices WHERE project_id = ?', [$this->id]);
    }
}

final class Invoice extends Entity
{
    public string $invoiceNumber = '';
    public float $amount = 0.0;
    public ?string $issueDate = null;
    public ?string $dueDate = null;
    public string $status = 'DRAFT';
    public ?int $projectId = null;

    public function project(): ?Project
    {
        return $this->projectId ? Repo::project((int) $this->projectId) : null;
    }

    /** @return Payment[] */
    public function payments(): array
    {
        return Repo::paymentsOfInvoice((int) $this->id);
    }

    public function paidTotal(): float
    {
        return (float) scalar('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?', [$this->id]);
    }

    public function balance(): float
    {
        return round($this->amount - $this->paidTotal(), 2);
    }

    public function statusLabel(): string
    {
        return InvoiceStatus::from($this->status)->label();
    }
}

final class Payment extends Entity
{
    public float $amount = 0.0;
    public ?string $paidOn = null;
    public string $method = 'BANK_TRANSFER';
    public ?string $reference = null;
    public ?int $invoiceId = null;

    public function invoice(): ?Invoice
    {
        return $this->invoiceId ? Repo::invoice((int) $this->invoiceId) : null;
    }

    public function methodLabel(): string
    {
        return PaymentMethod::from($this->method)->label();
    }
}
