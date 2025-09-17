-- Seed Data for Workflow System
USE workflow_system;

-- Insert roles
INSERT INTO roles (role_name) VALUES 
('super_admin'),
('admin'),
('rector'),
('bursar_admin'),
('bursar_staff'),
('auditor_admin'),
('auditor_staff'),
('staff');

-- Insert permissions
INSERT INTO permissions (permission_name, description) VALUES 
('create_admin', 'Can create admin users'),
('create_rector', 'Can create rector users'),
('create_bursar_admin', 'Can create bursar admin users'),
('create_bursar_staff', 'Can create bursar staff users'),
('create_auditor_admin', 'Can create auditor admin users'),
('create_auditor_staff', 'Can create auditor staff users'),
('create_staff', 'Can create staff users'),
('approve_rector', 'Can approve requests at rector level'),
('approve_bursar', 'Can approve requests at bursar level'),
('confirm_audit', 'Can confirm or query payment vouchers'),
('view_grant', 'Can view grant received records'),
('create_grant', 'Can create grant received records'),
('view_igr', 'Can view IGR records'),
('create_igr', 'Can create IGR records'),
('submit_travel_request', 'Can submit travel requests'),
('submit_staff_request', 'Can submit staff requests'),
('submit_contractor_request', 'Can submit contractor requests'),
('send_payment_voucher', 'Can send payment vouchers to auditor');

-- Assign permissions to roles
-- Super Admin - can do everything
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p WHERE r.role_name = 'super_admin';

-- Admin permissions
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p 
WHERE r.role_name = 'admin' AND p.permission_name IN (
    'create_bursar_admin', 'create_auditor_admin', 'create_staff'
);

-- Rector permissions
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p 
WHERE r.role_name = 'rector' AND p.permission_name IN (
    'approve_rector', 'view_grant', 'view_igr'
);

-- Bursar Admin permissions
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p 
WHERE r.role_name = 'bursar_admin' AND p.permission_name IN (
    'create_bursar_staff', 'approve_bursar', 'send_payment_voucher', 
    'view_grant', 'create_grant', 'view_igr', 'create_igr'
);

-- Bursar Staff permissions
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p 
WHERE r.role_name = 'bursar_staff' AND p.permission_name IN (
    'send_payment_voucher'
);

-- Auditor Admin permissions
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p 
WHERE r.role_name = 'auditor_admin' AND p.permission_name IN (
    'create_auditor_staff', 'confirm_audit'
);

-- Auditor Staff permissions
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p 
WHERE r.role_name = 'auditor_staff' AND p.permission_name IN (
    'confirm_audit'
);

-- Staff permissions
INSERT INTO role_permissions (role_id, permission_id) 
SELECT r.id, p.id FROM roles r, permissions p 
WHERE r.role_name = 'staff' AND p.permission_name IN (
    'submit_travel_request', 'submit_staff_request', 'submit_contractor_request'
);

-- Create default super admin user (password: admin123)
INSERT INTO users (username, password, email, full_name, role_id) 
SELECT 'superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
       'superadmin@institution.edu', 'Super Administrator', r.id 
FROM roles r WHERE r.role_name = 'super_admin';

-- Create sample users for testing
INSERT INTO users (username, password, email, full_name, department, role_id) VALUES
('admin1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin1@institution.edu', 'Admin User', 'Administration', (SELECT id FROM roles WHERE role_name = 'admin')),
('rector1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'rector@institution.edu', 'Rector', 'Management', (SELECT id FROM roles WHERE role_name = 'rector')),
('bursar1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bursar@institution.edu', 'Bursar Admin', 'Bursary', (SELECT id FROM roles WHERE role_name = 'bursar_admin')),
('auditor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'auditor@institution.edu', 'Auditor Admin', 'Audit', (SELECT id FROM roles WHERE role_name = 'auditor_admin')),
('staff1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff1@institution.edu', 'John Doe', 'Computer Science', (SELECT id FROM roles WHERE role_name = 'staff'));

