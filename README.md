# Workflow Management System for Tertiary Institution

A comprehensive workflow management system designed specifically for tertiary institution administrative offices, built with PHP, MySQL, HTML, CSS, and JavaScript.

## Overview

This system manages various administrative workflows including travel requests, staff requests, contractor payments, grants, and internal generated revenue (IGR) tracking. It implements a role-based access control system with approval workflows that mirror real-world institutional processes.

## Features

### User Roles & Permissions

1. **Super Admin**
   - Full system access
   - Can manage all users and data
   - Can view all reports and records

2. **Admin**
   - Can add/manage Bursar-Admin, Auditor-Admin, and Staff users
   - Can view most system data
   - Cannot add Super Admin or Rector users

3. **Rector**
   - Approves travel requests, staff requests, and contractor requests
   - Can view grants and IGR records
   - First approval level in workflow

4. **Bursar-Admin**
   - Manages financial aspects of requests
   - Can add/manage Bursar-Staff
   - Can add grants and IGR records
   - Second approval level in workflow

5. **Bursar-Staff**
   - Assists with financial processing
   - Can process payment vouchers
   - Limited administrative access

6. **Auditor-Admin**
   - Reviews and confirms payment vouchers
   - Can add/manage Auditor-Staff
   - Final approval level in workflow

7. **Auditor-Staff**
   - Assists with audit processes
   - Can review payment vouchers
   - Limited administrative access

8. **Staff**
   - Can submit travel, staff, and contractor requests
   - Can view their own request status
   - Basic user level

### Workflow Processes

#### Travel Request Workflow
1. Staff submits LTA (Local Travel Authorization) and ERF (Expenditure Request Form)
2. Request goes to Rector for approval
3. If approved, goes to Bursar-Admin for financial approval
4. Bursar creates payment voucher and sends to Auditor
5. Auditor confirms or queries the voucher
6. If confirmed, Bursar approves payment
7. Staff receives notification of approval/payment

#### Staff Request/Contractor Workflow
1. Staff submits ERF form only
2. Request goes to Rector for approval
3. If approved, goes to Bursar-Admin for financial approval
4. Bursar creates payment voucher and sends to Auditor
5. Auditor confirms or queries the voucher
6. If confirmed, Bursar approves payment
7. Staff receives notification of approval/payment

#### Grant Received/IGR Workflow
1. Bursar-Admin enters grant or IGR records
2. Only Bursar-Admin, Rector, and Super Admin can view these records
3. Records are maintained for financial tracking and reporting

### Forms

#### Local Travel Authorization (LTA) Form
- Issued To, Rank/Position, Department, Grade Level
- Travel From/To, Dates of Travel/Return
- Purpose of Travel, Contact Address
- Mode of Travel (Air, Rail, Sea, Personal Vehicle, College Transport, Public Transport)
- Touring Advance Required
- Vote of Charge details

#### Expenditure Request Form (ERF)
- Department, Beneficiary Details
- Bank Information (Name, Account Number, Sort Code)
- Contact Information (Phone, Email)
- Purpose and Amount (in numbers and words)

#### Grant Received Form
- Organization providing the grant
- Amount received
- Date received

#### IGR (Internal Generated Revenue) Form
- Date of revenue generation
- Amount generated

## Technical Specifications

### System Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Modern web browser (Chrome, Firefox, Safari, Edge)

### Database Structure
- **users**: User accounts and authentication
- **roles**: User role definitions
- **role_permissions**: Permission mappings
- **travel_requests**: Travel request data
- **erf_forms**: Expenditure request forms
- **lta_forms**: Local travel authorization forms
- **grants**: Grant received records
- **igr_records**: Internal generated revenue records
- **workflow_approvals**: Approval tracking
- **notifications**: System notifications

### Security Features
- Password hashing using PHP's password_hash()
- CSRF protection on all forms
- SQL injection prevention using prepared statements
- Session-based authentication
- Role-based access control
- Input sanitization and validation

## Installation Guide

### Prerequisites
1. Web server (Apache/Nginx) with PHP support
2. MySQL database server
3. PHP extensions: PDO, PDO_MySQL

### Installation Steps

1. **Download and Extract**
   ```bash
   # Extract the workflow system files to your web directory
   # e.g., /var/www/html/workflow_system/
   ```

2. **Database Setup**
   ```bash
   # Create database and user
   mysql -u root -p
   CREATE DATABASE workflow_system;
   CREATE USER 'workflow'@'localhost' IDENTIFIED BY 'your_password';
   GRANT ALL PRIVILEGES ON workflow_system.* TO 'workflow'@'localhost';
   FLUSH PRIVILEGES;
   ```

3. **Configure Database Connection**
   Edit `config/database.php` and update the database credentials:
   ```php
   private $host = 'localhost';
   private $db_name = 'workflow_system';
   private $username = 'workflow';
   private $password = 'your_password';
   ```

4. **Run Database Setup**
   ```bash
   # Navigate to the system directory and run setup
   cd /path/to/workflow_system
   php setup.php
   ```

5. **Set Permissions**
   ```bash
   # Set appropriate file permissions
   chmod -R 755 /path/to/workflow_system
   chown -R www-data:www-data /path/to/workflow_system
   ```

6. **Access the System**
   Open your web browser and navigate to:
   `http://your-domain.com/workflow_system/`

### Default Login Credentials

After installation, you can use these demo accounts:

- **Super Admin**: `superadmin` / `admin123`
- **Admin**: `admin1` / `admin123`
- **Rector**: `rector1` / `admin123`
- **Bursar**: `bursar1` / `admin123`
- **Auditor**: `auditor1` / `admin123`
- **Staff**: `staff1` / `admin123`

**Important**: Change these default passwords immediately after installation!

## Usage Guide

### For Staff Users
1. **Login** with your credentials
2. **Submit Requests**:
   - Click "New Request" from dashboard
   - Choose request type (Travel, Staff, or Contractor)
   - Fill out the required forms
   - Submit for approval
3. **Track Requests**:
   - View "My Requests" to see status
   - Check for updates and notifications

### For Approvers (Rector, Bursar, Auditor)
1. **Login** with your credentials
2. **Review Pending Requests**:
   - Dashboard shows pending approvals
   - Click on requests to review details
3. **Approve or Reject**:
   - Review request information
   - Add comments if needed
   - Approve, reject, or query requests

### For Administrators
1. **User Management**:
   - Add new users with appropriate roles
   - Manage user permissions
   - Deactivate users when needed
2. **System Monitoring**:
   - View system reports
   - Monitor workflow progress
   - Generate financial reports

## Customization

### Adding New User Roles
1. Add role to `roles` table in database
2. Define permissions in `role_permissions` table
3. Update permission checking functions in `includes/auth.php`
4. Modify UI elements based on new role requirements

### Modifying Workflows
1. Update workflow logic in `includes/workflow.php`
2. Modify approval sequences in database
3. Update notification templates
4. Test thoroughly before deployment

### Styling Customization
- Main styles: `assets/css/style.css`
- Color scheme can be modified in CSS variables
- Responsive breakpoints can be adjusted
- Icons can be replaced (using Font Awesome)

## Troubleshooting

### Common Issues

1. **Login Problems**
   - Check database connection
   - Verify user credentials
   - Check PHP session configuration

2. **Form Submission Errors**
   - Verify CSRF tokens are enabled
   - Check form validation rules
   - Review PHP error logs

3. **Permission Denied**
   - Verify user role assignments
   - Check permission mappings
   - Review access control logic

4. **Database Connection Issues**
   - Verify database credentials
   - Check MySQL service status
   - Review database user permissions

### Log Files
- PHP errors: Check web server error logs
- Application logs: Review custom log files in `logs/` directory
- Database logs: Check MySQL error logs

## Support and Maintenance

### Regular Maintenance
1. **Database Backups**: Schedule regular database backups
2. **Security Updates**: Keep PHP and MySQL updated
3. **Log Rotation**: Implement log rotation to manage disk space
4. **Performance Monitoring**: Monitor system performance and optimize as needed

### Security Best Practices
1. Change default passwords immediately
2. Use strong passwords for all accounts
3. Regularly update the system
4. Monitor access logs for suspicious activity
5. Implement SSL/HTTPS for production use

## License

This system is provided as-is for educational and institutional use. Please ensure compliance with your institution's IT policies and local regulations.

## Version History

- **v1.0.0** - Initial release with core functionality
  - User management and authentication
  - Travel, staff, and contractor request workflows
  - Grant and IGR tracking
  - Role-based access control
  - Responsive web interface

---

For technical support or questions, please contact your system administrator or IT department.

