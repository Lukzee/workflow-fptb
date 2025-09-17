-- Workflow System Database Schema
-- Created for Tertiary Institution Administrator Office

-- Create database
CREATE DATABASE IF NOT EXISTS workflow_system;
USE workflow_system;

-- Table: roles
CREATE TABLE roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    role_name VARCHAR(255) UNIQUE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table: permissions
CREATE TABLE permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    permission_name VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table: role_permissions
CREATE TABLE role_permissions (
    role_id INT,
    permission_id INT,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- Table: users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    full_name VARCHAR(255),
    department VARCHAR(255),
    role_id INT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- Table: lta_forms
CREATE TABLE lta_forms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    issued_to VARCHAR(255),
    rank_position VARCHAR(255),
    department VARCHAR(255),
    grade_level VARCHAR(255),
    travel_from VARCHAR(255),
    travel_to VARCHAR(255),
    date_of_travel DATE,
    date_of_return DATE,
    purpose_of_travel TEXT,
    contact_address TEXT,
    mode_of_travel VARCHAR(255),
    touring_advance_required DECIMAL(10, 2) DEFAULT 0,
    touring_advance_approved DECIMAL(10, 2) DEFAULT 0,
    approved_by_hod VARCHAR(255),
    signature_of_bursar VARCHAR(255),
    date_of_approval DATE,
    vote_of_charge_head VARCHAR(255),
    sub_head VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table: erf_forms
CREATE TABLE erf_forms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    department VARCHAR(255),
    name_of_beneficiary VARCHAR(255),
    name_of_bank VARCHAR(255),
    account_number VARCHAR(255),
    sort_code_number VARCHAR(255),
    telephone_number VARCHAR(255),
    email_address VARCHAR(255),
    purpose TEXT,
    amount_in_naira DECIMAL(10, 2),
    amount_in_word VARCHAR(255),
    signature_of_hod_unit VARCHAR(255),
    approved_not_approved VARCHAR(255) DEFAULT 'pending',
    rector_comment TEXT,
    rector_signature VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Table: travel_requests
CREATE TABLE travel_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    lta_form_id INT,
    erf_form_id INT,
    status VARCHAR(255) DEFAULT 'pending_rector_approval',
    rector_approved_at DATETIME NULL,
    rector_comment TEXT,
    bursar_approved_at DATETIME NULL,
    bursar_comment TEXT,
    auditor_confirmed_at DATETIME NULL,
    auditor_comment TEXT,
    payment_approved_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (lta_form_id) REFERENCES lta_forms(id),
    FOREIGN KEY (erf_form_id) REFERENCES erf_forms(id)
);

-- Table: staff_contractor_requests
CREATE TABLE staff_contractor_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    erf_form_id INT,
    request_type VARCHAR(255) NOT NULL, -- 'staff_request' or 'contractor'
    status VARCHAR(255) DEFAULT 'pending_rector_approval',
    rector_approved_at DATETIME NULL,
    rector_comment TEXT,
    bursar_approved_at DATETIME NULL,
    bursar_comment TEXT,
    auditor_confirmed_at DATETIME NULL,
    auditor_comment TEXT,
    payment_approved_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (erf_form_id) REFERENCES erf_forms(id)
);

-- Table: grant_received
CREATE TABLE grant_received (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bursar_admin_id INT,
    organization VARCHAR(255) NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    date_received DATE NOT NULL,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bursar_admin_id) REFERENCES users(id)
);

-- Table: igr (Internal Generated Revenue)
CREATE TABLE igr (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bursar_admin_id INT,
    date_recorded DATE NOT NULL,
    amount DECIMAL(15, 2) NOT NULL,
    source VARCHAR(255),
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bursar_admin_id) REFERENCES users(id)
);

-- Table: audit_trail
CREATE TABLE audit_trail (
    id INT PRIMARY KEY AUTO_INCREMENT,
    request_id INT,
    request_type VARCHAR(255), -- 'travel', 'staff', 'contractor'
    user_id INT,
    action VARCHAR(255), -- 'submitted', 'approved', 'queried', 'payment_sent', 'payment_approved'
    comment TEXT,
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Table: payment_vouchers
CREATE TABLE payment_vouchers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    request_id INT,
    request_type VARCHAR(255), -- 'travel', 'staff', 'contractor'
    voucher_number VARCHAR(255) UNIQUE,
    amount DECIMAL(10, 2),
    created_by INT, -- Bursar who created the voucher
    status VARCHAR(255) DEFAULT 'pending_audit', -- 'pending_audit', 'confirmed', 'queried'
    auditor_comment TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

