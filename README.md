# Nexora — client, project and billing system (web version)

A web application for an IT infrastructure and cybersecurity contractor: it keeps
the **clients**, the **engineers**, the **systems and services** on the price
list, the **projects** that combine them, the **invoices** raised against a
project and the **payments** received against each invoice.

This is the browser version of the desktop object-oriented database project. The
same six entities and five relations are kept, now with a web interface and a
SQL database behind them.

> The brand name lives in one file: `brand.php`. Change the three strings there
> and every page, title, footer and the generated PDF follow.

---

## What it does

| Page | What you can do |
|------|-----------------|
| **Dashboard** | live totals: project budget, invoiced, collected, outstanding, overdue invoices, budget split by status |
| **Clients** | list, search, create, edit, delete (deleting a client deletes its projects) |
| **Engineers** | list, search, create, edit, delete (removing one only breaks the project links) |
| **Services** | the price list, grouped by category |
| **Projects** | a project with one client, any number of engineers and any number of installed systems |
| **Invoices** | invoices per project, with the payments of the selected invoice and the running balance |
| **Reports** | the full reporting and query surface, 19 queries |

## Entity model

Six entities and five relations, the same as the desktop project:

| Entity | Fields | Relations |
|--------|--------|-----------|
| `Client` | name, industry, contact person, email, phone, city, client since | one-to-many → `Project` |
| `Engineer` | full name, role, specialization, certification, monthly salary, hire date | many-to-many → `Project` |
| `ServiceItem` | name, category, unit price, vendor, description | many-to-many → `Project` |
| `Project` | code, title, budget, status, start date, end date | many-to-one → `Client`, many-to-many → `Engineer`, many-to-many → `ServiceItem`, one-to-many → `Invoice` |
| `Invoice` | number, amount, issue date, due date, status | many-to-one → `Project`, one-to-many → `Payment` |
| `Payment` | amount, paid on, method, reference | many-to-one → `Invoice` |

Enumerations: `ProjectStatus`, `ServiceCategory`, `InvoiceStatus`, `PaymentMethod`.
The two many-to-many relations use the link tables `project_engineer` and
`project_service`. A payment changes its invoice's status automatically (`PAID`
when the payments cover the amount, `PARTIALLY_PAID` above zero), and deleting a
payment puts the invoice back to `ISSUED`.

## The classes

| Class | Responsibility |
|-------|----------------|
| `Entity` | base class: builds an object from a database row and maps column names to properties |
| `Client` | a customer company; walks to its projects |
| `Engineer` | a staff engineer; walks to the projects they work on |
| `ServiceItem` | a system or service on the price list; walks to the projects it is installed on |
| `Project` | the engagement: client, team, systems, invoices, invoiced total |
| `Invoice` | a bill; payments, paid total and balance |
| `Payment` | one payment received |
| `Repo` | every read and write: CRUD, link tables, cascade deletes, invoice status |
| `Reports` | the 19 named queries (aggregates, GROUP BY, joins, LIKE, LEFT JOIN … IS NULL) |
| `ProjectStatus`, `ServiceCategory`, `InvoiceStatus`, `PaymentMethod` | the four enums, with display labels |
| `ui.php` | layout, formatting, badges, form helpers |
| `Db` (`lib/db.php`) | PDO connection and small query helpers |
| `brand.php` | the single source of the brand name |

## Requirements

- PHP 8.1 or newer with PDO and either SQLite or MySQL.
- No frameworks, no build step, no Composer packages.

## Run it locally

```bash
cd nexora
php install.php          # creates the tables and loads the sample data
php -S 127.0.0.1:8000    # then open http://127.0.0.1:8000
```

`install.php` uses SQLite in `data/app.sqlite` by default, so nothing else is
needed. To use MySQL locally, copy `config.sample.php` to `config.local.php`,
fill in the credentials, and run `php install.php` again.

With XAMPP: copy the folder into `htdocs`, create a database, put its
credentials in `config.local.php`, then open
`http://localhost/nexora/install.php?run=yes`.

## Deploy to shared hosting

1. Create a MySQL database in the hosting control panel.
2. Copy `config.sample.php` to `config.local.php` and fill in host, database,
   user and password.
3. Upload the project (FTP or the file manager).
4. Open `install.php?run=yes` once, then delete `install.php`.

## Project layout

```
nexora/
  index.php            dashboard
  clients.php          clients
  engineers.php        engineers
  services.php         price list
  projects.php         projects
  invoices.php         invoices and payments
  reports.php          the query surface
  install.php          one-time setup (tables + sample data)
  seed.php             the sample data
  brand.php            the brand name, in one place
  config.php           database configuration
  config.sample.php    template for the live database
  schema.sqlite.sql    tables for SQLite
  schema.mysql.sql     tables for MySQL
  lib/
    db.php             PDO connection and query helpers
    entities.php       the six entity classes
    enums.php          the four enums
    repo.php           reads, writes, cascade deletes
    reports.php        the 19 named queries
    ui.php             layout and formatting
  assets/
    style.css
    app.js             table search, dialogs, delete confirmation
  docs/screenshots/    screenshots of the running application
  docs/Nexora-web-version.pdf   the two-page handout (QR + classes)
```

## Notes

- Pages are server-rendered; the small JavaScript file only adds table search,
  closes dialogs and asks before a delete. Everything works without it.
- Dates are stored as `YYYY-MM-DD` and shown as `12 Apr 2026`.
- Money is shown in the currency set in `brand.php`.
