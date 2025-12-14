# Enhanced Attendance System for Companies in Rwanda

## Overview

This enhanced attendance system is designed specifically for companies in Rwanda, with comprehensive features for employee attendance tracking, time management, and reporting.

## New Features

### 1. Enhanced Attendance Tracking
- **Time In/Out**: Track exact arrival and departure times
- **Late Arrival Detection**: Automatically calculates minutes late
- **Overtime Calculation**: Tracks overtime hours automatically
- **Working Hours**: Calculates total working hours per day
- **Location Tracking**: Record office location or GPS coordinates
- **Multiple Status Types**: 
  - Present
  - Late
  - Absent
  - Half Day
  - Sick Leave
  - Vacation
  - Maternity Leave
  - Paternity Leave
  - Emergency Leave
  - Other

### 2. Employee Management
- **Department Organization**: Organize employees by departments
- **Position/Job Title**: Track employee positions
- **Salary Information**: Store salary data (RWF - Rwandan Franc)
- **Shift Management**: Morning, Afternoon, Night, Flexible shifts
- **Work Location**: Track where employees work
- **National ID (NID)**: Rwanda-specific ID tracking
- **Emergency Contacts**: Store emergency contact information
- **Employee Status**: Active, Inactive, Suspended

### 3. Advanced Reporting
- **Working Hours Reports**: Total hours worked per employee
- **Late Arrival Reports**: Track and report late arrivals
- **Overtime Reports**: Overtime hours by employee/department
- **Department-wise Reports**: Filter by department
- **Date Range Reports**: Custom date range filtering
- **Attendance Percentage**: Calculate attendance rates

### 4. Rwanda-Specific Features
- **Timezone**: Africa/Kigali timezone support
- **Currency**: RWF (Rwandan Franc) for salary display
- **National ID**: NID number field for employees
- **Phone Format**: Rwanda phone number format (+250)

## Installation & Setup

### Step 1: Run Migration Script

1. Open your browser and go to:
   ```
   http://localhost/Student Attendance System/database/migrate_to_enhanced.php
   ```

2. The script will:
   - Create new tables (departments, leave_requests, attendance_settings)
   - Enhance the attendance table with new fields
   - Migrate data from students to employees (if needed)
   - Insert default settings and departments

3. **Important**: Delete `migrate_to_enhanced.php` after migration for security!

### Step 2: Update Your Files

You have two options:

**Option A: Use Enhanced Files (Recommended)**
- Replace `attendance.php` with `attendance_enhanced.php`
- Use `employees.php` instead of `students.php`
- Update navigation links in `includes/header.php`

**Option B: Keep Both Systems**
- Keep both `attendance.php` and `attendance_enhanced.php`
- Keep both `students.php` and `employees.php`
- Access enhanced version via direct URL

### Step 3: Configure Settings

1. Go to your database and check `attendance_settings` table
2. Update settings as needed:
   - `work_start_time`: Default work start time (e.g., 08:00:00)
   - `work_end_time`: Default work end time (e.g., 17:00:00)
   - `late_threshold_minutes`: Minutes after start time considered late (default: 15)
   - `overtime_threshold_hours`: Hours after which overtime is calculated (default: 8)
   - `timezone`: Africa/Kigali
   - `currency`: RWF
   - `company_name`: Your company name
   - `company_address`: Your company address

## Database Schema

### New Tables

1. **employees** (enhanced from students)
   - employee_id, full_name, email, phone
   - department, position, salary
   - hire_date, shift, work_location
   - address, nid_number
   - emergency_contact, emergency_phone
   - status (active/inactive/suspended)

2. **departments**
   - name, description, location, manager_id

3. **leave_requests**
   - employee_id, leave_type, start_date, end_date
   - days_count, reason, status
   - approved_by, approved_at

4. **attendance_settings**
   - setting_key, setting_value, description

### Enhanced Tables

**attendance** (new fields):
- time_in, time_out
- location
- late_minutes
- overtime_hours
- working_hours
- ip_address
- device_info
- Enhanced status enum

## Usage Guide

### Marking Attendance

1. Go to Attendance Management page
2. Select employee
3. Select date
4. Choose status (Present, Late, Absent, etc.)
5. Enter time in/out (for present/late status)
6. Add location (optional)
7. Add remarks (optional)
8. System automatically calculates:
   - Late minutes (if late)
   - Working hours
   - Overtime hours

### Managing Employees

1. Go to Employees Management page
2. Add new employee with:
   - Employee ID
   - Full name, email, phone
   - Department, position
   - Salary (RWF)
   - Hire date
   - Shift
   - Work location
   - National ID (NID)
   - Emergency contacts

### Viewing Reports

1. Go to Reports page
2. Select date range
3. Filter by employee or department
4. View:
   - Total attendance records
   - Present/Absent counts
   - Attendance percentage
   - Working hours
   - Late arrivals
   - Overtime hours

## Features for Rwanda Companies

### 1. National ID Tracking
- Store employee NID numbers
- Useful for compliance and records

### 2. Department Organization
- Organize by departments common in Rwanda:
  - Human Resources
  - IT Department
  - Finance
  - Operations
  - Sales & Marketing

### 3. Shift Management
- Support for different work shifts
- Morning, Afternoon, Night, Flexible

### 4. Location Tracking
- Track work locations
- Useful for multi-location companies
- GPS coordinates support

### 5. Leave Management
- Sick leave
- Vacation
- Maternity/Paternity leave
- Emergency leave
- Unpaid leave

## Security Features

- IP address tracking for attendance records
- Device information logging
- User authentication required
- Session-based access control
- Prepared statements (SQL injection prevention)
- XSS protection

## Troubleshooting

### Migration Issues
- Make sure MySQL is running
- Check database credentials in `config/database.php`
- Ensure you have backup before migration
- Check error messages in migration script output

### Attendance Not Calculating
- Check that time_in and time_out are provided
- Verify work_start_time and work_end_time in settings
- Check that status is 'present' or 'late' for time tracking

### Employees Not Showing
- Run migration script first
- Check if employees table exists
- Verify employee status is 'active'

## Support

For issues or questions:
1. Check error logs in PHP error log
2. Verify database connection
3. Check all required fields are filled
4. Ensure proper file permissions

## Future Enhancements

Potential features to add:
- QR code check-in
- Biometric integration
- Mobile app
- Email notifications
- SMS alerts
- Payroll integration
- Advanced analytics dashboard
- Export to Excel/PDF

## Notes

- The system maintains backward compatibility with the old students table
- You can use both systems simultaneously during transition
- All data is preserved during migration
- Default admin credentials: admin / admin123

---

**Version**: 2.0 Enhanced  
**Last Updated**: 2024  
**Designed for**: Companies in Rwanda

