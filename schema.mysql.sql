CREATE TABLE clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  industry VARCHAR(120) NULL,
  contact_person VARCHAR(190) NULL,
  email VARCHAR(190) NULL,
  phone VARCHAR(60) NULL,
  city VARCHAR(120) NULL,
  client_since DATE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE engineers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(190) NOT NULL,
  role VARCHAR(120) NULL,
  specialization VARCHAR(120) NULL,
  certification VARCHAR(120) NULL,
  monthly_salary DECIMAL(12,2) DEFAULT 0,
  hire_date DATE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  category VARCHAR(40) NOT NULL,
  unit_price DECIMAL(12,2) DEFAULT 0,
  vendor VARCHAR(120) NULL,
  description TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL,
  title VARCHAR(190) NOT NULL,
  budget DECIMAL(14,2) DEFAULT 0,
  status VARCHAR(30) NOT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  client_id INT NULL,
  CONSTRAINT fk_project_client FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE project_engineer (
  project_id INT NOT NULL,
  engineer_id INT NOT NULL,
  PRIMARY KEY (project_id, engineer_id),
  CONSTRAINT fk_pe_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_pe_engineer FOREIGN KEY (engineer_id) REFERENCES engineers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE project_service (
  project_id INT NOT NULL,
  service_id INT NOT NULL,
  PRIMARY KEY (project_id, service_id),
  CONSTRAINT fk_ps_project FOREIGN KEY (project_id) REFERENCES projects(id),
  CONSTRAINT fk_ps_service FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(60) NOT NULL,
  amount DECIMAL(14,2) DEFAULT 0,
  issue_date DATE NULL,
  due_date DATE NULL,
  status VARCHAR(30) NOT NULL,
  project_id INT NULL,
  CONSTRAINT fk_invoice_project FOREIGN KEY (project_id) REFERENCES projects(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  amount DECIMAL(14,2) DEFAULT 0,
  paid_on DATE NULL,
  method VARCHAR(30) NOT NULL,
  reference VARCHAR(120) NULL,
  invoice_id INT NULL,
  CONSTRAINT fk_payment_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
