<?php

/** Lifecycle state of an engineering project. */
enum ProjectStatus: string
{
    case PLANNED = 'PLANNED';
    case ACTIVE = 'ACTIVE';
    case ON_HOLD = 'ON_HOLD';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::PLANNED => 'Planned',
            self::ACTIVE => 'Active',
            self::ON_HOLD => 'On hold',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public static function labels(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }
        return $out;
    }
}

/** The kind of infrastructure or security system we install. */
enum ServiceCategory: string
{
    case STRUCTURED_CABLING = 'STRUCTURED_CABLING';
    case NETWORKING = 'NETWORKING';
    case CCTV = 'CCTV';
    case SERVERS = 'SERVERS';
    case CYBERSECURITY = 'CYBERSECURITY';
    case VOIP = 'VOIP';

    public function label(): string
    {
        return match ($this) {
            self::STRUCTURED_CABLING => 'Structured cabling',
            self::NETWORKING => 'Networking',
            self::CCTV => 'CCTV',
            self::SERVERS => 'Servers',
            self::CYBERSECURITY => 'Cybersecurity',
            self::VOIP => 'VoIP telephony',
        };
    }

    public static function labels(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }
        return $out;
    }
}

/** Where an invoice stands in the billing cycle. */
enum InvoiceStatus: string
{
    case DRAFT = 'DRAFT';
    case ISSUED = 'ISSUED';
    case PARTIALLY_PAID = 'PARTIALLY_PAID';
    case PAID = 'PAID';
    case OVERDUE = 'OVERDUE';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::ISSUED => 'Issued',
            self::PARTIALLY_PAID => 'Partially paid',
            self::PAID => 'Paid',
            self::OVERDUE => 'Overdue',
        };
    }

    public static function labels(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }
        return $out;
    }
}

/** How a payment reached us. */
enum PaymentMethod: string
{
    case BANK_TRANSFER = 'BANK_TRANSFER';
    case CHEQUE = 'CHEQUE';
    case CASH = 'CASH';
    case CARD = 'CARD';

    public function label(): string
    {
        return match ($this) {
            self::BANK_TRANSFER => 'Bank transfer',
            self::CHEQUE => 'Cheque',
            self::CASH => 'Cash',
            self::CARD => 'Card',
        };
    }

    public static function labels(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }
        return $out;
    }
}
