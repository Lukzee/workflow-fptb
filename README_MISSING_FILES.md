# Workflow System - Missing Files Package

This package contains all the missing files that were referenced in the original workflow system but were not included in the initial codebase.

## Files Included

### Pages Directory (`pages/`)

1. **profile.php** - User profile management page
   - View and edit user profile information
   - Change password functionality
   - Update personal details

2. **settings.php** - System settings page
   - User preferences
   - Notification settings
   - Account settings

3. **grants.php** - Grants management page
   - Add new grants (Bursar-Admin only)
   - View grants list
   - Edit and delete grants
   - Grant statistics

4. **igr.php** - Internal Generated Revenue (IGR) management page
   - Add new IGR records (Bursar-Admin only)
   - View IGR list
   - Edit and delete IGR records
   - IGR statistics

5. **reports.php** - Comprehensive reports page
   - Workflow statistics
   - Financial reports (if permitted)
   - Monthly trends charts
   - Export functionality (PDF/Excel)

6. **rector_approvals.php** - Rector approval dashboard
   - View pending requests requiring approval
   - Approve, reject, or query requests
   - Approval statistics
   - Quick action buttons

7. **bursar_dashboard.php** - Bursar-specific dashboard
   - Financial oversight
   - Pending financial approvals
   - Payment voucher management
   - Grants and IGR overview

8. **auditor_dashboard.php** - Auditor-specific dashboard
   - Payment voucher audit
   - Confirm, query, or reject vouchers
   - Audit activity tracking
   - Monthly audit trends

9. **users.php** - User management page
   - Add new users (with role restrictions)
   - Edit user details
   - Reset passwords
   - Delete users
   - User statistics

10. **request_details.php** - Detailed request view
    - Complete request information
    - LTA and ERF form details
    - Payment voucher information
    - Approval timeline
    - Comments and notes

11. **edit_request.php** - Edit request functionality
    - Modify pending requests
    - Update LTA and ERF forms
    - Form validation
    - Save changes

### Includes Directory (`includes/`)

1. **notifications.php** - Notification system
   - Create notifications
   - Mark as read functionality
   - Notification types and icons
   - Cleanup old notifications
   - Helper functions for header notifications

## Installation Instructions

1. **Extract Files**: Extract all files from this package to your workflow system directory

2. **File Placement**: 
   ```
   workflow_system/
   ├── pages/
   │   ├── profile.php
   │   ├── settings.php
   │   ├── grants.php
   │   ├── igr.php
   │   ├── reports.php
   │   ├── rector_approvals.php
   │   ├── bursar_dashboard.php
   │   ├── auditor_dashboard.php
   │   ├── users.php
   │   ├── request_details.php
   │   └── edit_request.php
   └── includes/
       └── notifications.php
   ```

3. **Database Updates**: Add the notifications table to your database:
   ```sql
   CREATE TABLE notifications (
       id INT PRIMARY KEY AUTO_INCREMENT,
       user_id INT NOT NULL,
       sender_id INT NULL,
       title VARCHAR(255) NOT NULL,
       message TEXT NOT NULL,
       type ENUM('success', 'error', 'warning', 'info', 'primary') DEFAULT 'info',
       related_id INT NULL,
       related_type VARCHAR(50) NULL,
       is_read BOOLEAN DEFAULT FALSE,
       read_at TIMESTAMP NULL,
       created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
       FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
       FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL
   );
   ```

4. **Update Header**: Include notifications in your header.php:
   ```php
   require_once 'includes/notifications.php';
   ```

5. **Update Navigation**: The navigation links in your existing files should now work properly with these pages.

## Features Added

### User Management
- Complete user CRUD operations
- Role-based user creation restrictions
- Password reset functionality
- User statistics dashboard

### Notifications System
- Real-time notifications for workflow events
- Notification dropdown in header
- Mark as read functionality
- Automatic cleanup of old notifications

### Enhanced Dashboards
- Role-specific dashboards for Bursar and Auditor
- Quick action buttons
- Statistics and charts
- Recent activity tracking

### Comprehensive Reports
- Workflow statistics with charts
- Financial reports (role-restricted)
- Export functionality
- Date range filtering

### Request Management
- Detailed request viewing
- Edit functionality for pending requests
- Approval timeline visualization
- Comments and notes system

### Grants & IGR Management
- Full CRUD operations for grants
- IGR tracking and management
- Statistics and reporting
- Role-based access control

## Security Features

- CSRF protection on all forms
- Role-based access control
- Input sanitization
- SQL injection prevention
- XSS protection

## Responsive Design

All pages are fully responsive and work on:
- Desktop computers
- Tablets
- Mobile phones

## Browser Compatibility

Tested and compatible with:
- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

## Technical Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Modern web browser with JavaScript enabled

## Integration Notes

1. All files use the existing authentication system
2. Database connections use the existing configuration
3. CSS classes match the existing design system
4. JavaScript functions are compatible with existing code

## Support

These files integrate seamlessly with the existing workflow system. All navigation links, permissions, and database relationships are properly maintained.

The notification system is now fully functional and will provide real-time updates to users about their requests and system activities.

## Version

Missing Files Package v1.0
Compatible with Workflow System v1.0

