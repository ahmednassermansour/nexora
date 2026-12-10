<?php

require_once __DIR__ . '/lib/repo.php';

/**
 * A small but realistic slice of the business: five clients, six engineers, the
 * price list, six projects, nine invoices and the payments received so far.
 * The same shape as the sample data in the desktop project.
 */
function seed_data(): array
{
    $engineers = [];
    foreach ([
        ['Ahmed Samir', 'Senior Network Engineer', 'Networking', 'CCNP', 38000, '2019-03-01'],
        ['Mariam Adel', 'Cybersecurity Analyst', 'Cybersecurity', 'CEH', 32000, '2021-07-15'],
        ['Karim Fouad', 'CCTV & ELV Technician', 'CCTV', 'Hikvision Certified', 21000, '2020-01-20'],
        ['Salma Hassan', 'Systems Administrator', 'Servers', 'RHCE', 29000, '2022-02-10'],
        ['Omar Khaled', 'Project Manager', 'Infrastructure', 'PMP', 45000, '2018-09-05'],
        ['Youssef Ibrahim', 'Field Cabling Supervisor', 'Structured Cabling', 'Panduit Installer', 19000, '2023-05-02'],
    ] as [$name, $role, $spec, $cert, $salary, $hired]) {
        $engineers[$name] = Repo::saveEngineer([
            'full_name' => $name, 'role' => $role, 'specialization' => $spec,
            'certification' => $cert, 'monthly_salary' => $salary, 'hire_date' => $hired,
        ]);
    }

    $services = [];
    foreach ([
        ['Cat6A Structured Cabling (per floor)', 'STRUCTURED_CABLING', 185000, 'Panduit', 'Copper backbone, patch panels and testing for one floor'],
        ['Core Switch Deployment (48-port)', 'NETWORKING', 240000, 'Cisco', 'Core and access switching with VLAN design'],
        ['IP CCTV System (32 cameras)', 'CCTV', 310000, 'Hikvision', 'IP cameras, NVR, storage and remote viewing'],
        ['Rack Server + Virtualisation Host', 'SERVERS', 420000, 'Dell EMC', 'Two-socket host, virtualisation licences and storage'],
        ['Firewall & Endpoint Security Rollout', 'CYBERSECURITY', 275000, 'Fortinet', 'Perimeter firewall, endpoint agents and policy tuning'],
        ['IP Telephony Migration', 'VOIP', 160000, 'Yealink', 'PBX replacement and handset rollout'],
    ] as [$name, $category, $price, $vendor, $description]) {
        $services[$name] = Repo::saveService([
            'name' => $name, 'category' => $category, 'unit_price' => $price,
            'vendor' => $vendor, 'description' => $description,
        ]);
    }

    $clients = [];
    foreach ([
        ['Nile Delta Foods', 'Food & Beverage', 'Eng. Hoda Kamel', 'hoda.kamel@niledelta.example', '+20 100 111 2233', 'Cairo', '2021-04-12'],
        ['Cairo Medical Center', 'Healthcare', 'Dr. Sherif Amin', 'sherif.amin@cairomed.example', '+20 100 222 3344', 'Cairo', '2022-08-01'],
        ['Alexandria Port Logistics', 'Logistics', 'Mohamed Fathy', 'm.fathy@alexport.example', '+20 100 333 4455', 'Alexandria', '2023-01-19'],
        ['Delta Textiles Group', 'Manufacturing', 'Nour El-Sayed', 'nour@deltatextiles.example', '+20 100 444 5566', 'El Mahalla El Kubra', '2020-11-03'],
        ['Smart Village Fintech', 'Financial Services', 'Yasmine Adel', 'yasmine@svfintech.example', '+20 100 555 6677', 'Giza', '2024-05-27'],
    ] as [$name, $industry, $contact, $email, $phone, $city, $since]) {
        $clients[$name] = Repo::saveClient([
            'name' => $name, 'industry' => $industry, 'contact_person' => $contact,
            'email' => $email, 'phone' => $phone, 'city' => $city, 'client_since' => $since,
        ]);
    }

    $projects = [
        ['PRJ-2026-01', 'New Cairo HQ Network & Cabling', 1450000, 'ACTIVE', '2026-01-15', '2026-05-30', 'Nile Delta Foods',
            ['Ahmed Samir', 'Omar Khaled', 'Youssef Ibrahim'],
            ['Cat6A Structured Cabling (per floor)', 'Core Switch Deployment (48-port)']],
        ['PRJ-2026-02', 'Warehouse CCTV Expansion', 620000, 'ACTIVE', '2026-03-01', '2026-07-31', 'Alexandria Port Logistics',
            ['Karim Fouad', 'Omar Khaled'],
            ['IP CCTV System (32 cameras)']],
        ['PRJ-2025-07', 'Clinic Server Room Upgrade', 980000, 'COMPLETED', '2025-11-05', '2026-02-20', 'Cairo Medical Center',
            ['Salma Hassan', 'Omar Khaled'],
            ['Rack Server + Virtualisation Host', 'Firewall & Endpoint Security Rollout']],
        ['PRJ-2026-03', 'Plant-Wide Cybersecurity Hardening', 1150000, 'ON_HOLD', '2026-04-01', '2026-10-01', 'Delta Textiles Group',
            ['Mariam Adel', 'Ahmed Samir'],
            ['Firewall & Endpoint Security Rollout', 'Core Switch Deployment (48-port)']],
        ['PRJ-2026-04', 'Branch Telephony Rollout', 430000, 'PLANNED', '2026-09-01', '2026-12-31', 'Smart Village Fintech',
            ['Ahmed Samir'],
            ['IP Telephony Migration', 'Core Switch Deployment (48-port)']],
        ['PRJ-2025-12', 'Data Centre Rack Build', 1320000, 'COMPLETED', '2025-06-01', '2025-10-30', 'Smart Village Fintech',
            ['Salma Hassan', 'Omar Khaled', 'Mariam Adel'],
            ['Rack Server + Virtualisation Host', 'Core Switch Deployment (48-port)', 'Firewall & Endpoint Security Rollout']],
    ];
    $projectIds = [];
    foreach ($projects as [$code, $title, $budget, $status, $start, $end, $client, $team, $systems]) {
        $projectIds[$code] = Repo::saveProject([
            'code' => $code, 'title' => $title, 'budget' => $budget, 'status' => $status,
            'start_date' => $start, 'end_date' => $end, 'client_id' => $clients[$client],
            'engineer_ids' => array_map(fn($n) => $engineers[$n], $team),
            'service_ids' => array_map(fn($n) => $services[$n], $systems),
        ]);
    }

    $invoices = [
        ['INV-2026-0101', 725000, '2026-02-01', '2026-03-03', 'PARTIALLY_PAID', 'PRJ-2026-01',
            [[300000, '2026-02-20', 'BANK_TRANSFER', 'TRF-88213'], [150000, '2026-04-11', 'CHEQUE', 'CHQ-10455']]],
        ['INV-2026-0102', 725000, '2026-05-02', '2026-06-01', 'ISSUED', 'PRJ-2026-01', []],
        ['INV-2026-0115', 310000, '2026-04-05', '2026-05-05', 'OVERDUE', 'PRJ-2026-02', []],
        ['INV-2026-0120', 310000, '2026-07-01', '2026-07-31', 'ISSUED', 'PRJ-2026-02', []],
        ['INV-2025-0400', 980000, '2025-12-01', '2026-01-05', 'PAID', 'PRJ-2025-07',
            [[980000, '2026-01-04', 'BANK_TRANSFER', 'TRF-90112']]],
        ['INV-2026-0130', 575000, '2026-04-20', '2026-05-20', 'OVERDUE', 'PRJ-2026-03', []],
        ['INV-2026-0131', 575000, '2026-09-15', '2026-10-15', 'DRAFT', 'PRJ-2026-03', []],
        ['INV-2025-0388', 1320000, '2025-10-31', '2025-11-30', 'PAID', 'PRJ-2025-12',
            [[1320000, '2025-11-27', 'BANK_TRANSFER', 'TRF-77410']]],
        ['INV-2026-0140', 215000, '2026-10-01', '2026-11-01', 'ISSUED', 'PRJ-2026-04', []],
    ];
    foreach ($invoices as [$number, $amount, $issue, $due, $status, $code, $payments]) {
        $invoiceId = Repo::saveInvoice([
            'invoice_number' => $number, 'amount' => $amount, 'issue_date' => $issue,
            'due_date' => $due, 'status' => $status, 'project_id' => $projectIds[$code],
        ]);
        foreach ($payments as [$paidAmount, $paidOn, $method, $reference]) {
            Repo::addPayment($invoiceId, [
                'amount' => $paidAmount, 'paid_on' => $paidOn, 'method' => $method, 'reference' => $reference,
            ]);
        }
    }

    return Repo::counts();
}
