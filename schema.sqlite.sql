PRAGMA foreign_keys = ON;

CREATE TABLE clients (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  industry TEXT,
  contact_person TEXT,
  email TEXT,
  phone TEXT,
  city TEXT,
  client_since TEXT
);

CREATE TABLE engineers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  full_name TEXT NOT NULL,
  role TEXT,
  specialization TEXT,
  certification TEXT,
  monthly_salary REAL DEFAULT 0,
  hire_date TEXT
);

CREATE TABLE services (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  category TEXT NOT NULL,
  unit_price REAL DEFAULT 0,
  vendor TEXT,
  description TEXT
);

CREATE TABLE projects (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT NOT NULL,
  title TEXT NOT NULL,
  budget REAL DEFAULT 0,
  status TEXT NOT NULL,
  start_date TEXT,
  end_date TEXT,
  client_id INTEGER REFERENCES clients(id)
);

CREATE TABLE project_engineer (
  project_id INTEGER NOT NULL REFERENCES projects(id),
  engineer_id INTEGER NOT NULL REFERENCES engineers(id),
  PRIMARY KEY (project_id, engineer_id)
);

CREATE TABLE project_service (
  project_id INTEGER NOT NULL REFERENCES projects(id),
  service_id INTEGER NOT NULL REFERENCES services(id),
  PRIMARY KEY (project_id, service_id)
);

CREATE TABLE invoices (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  invoice_number TEXT NOT NULL,
  amount REAL DEFAULT 0,
  issue_date TEXT,
  due_date TEXT,
  status TEXT NOT NULL,
  project_id INTEGER REFERENCES projects(id)
);

CREATE TABLE payments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  amount REAL DEFAULT 0,
  paid_on TEXT,
  method TEXT NOT NULL,
  reference TEXT,
  invoice_id INTEGER REFERENCES invoices(id)
);

CREATE INDEX idx_projects_client ON projects(client_id);
CREATE INDEX idx_invoices_project ON invoices(project_id);
CREATE INDEX idx_payments_invoice ON payments(invoice_id);
