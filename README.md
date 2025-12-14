# Student Attendance System

A web-based Student Attendance Management System built with PHP and MySQL, featuring secure login, CRUD operations, and comprehensive attendance tracking.

## Features

- **User Authentication**: Secure login/logout with password encryption
- **Student Management**: Full CRUD operations for student records
- **Attendance Management**: Mark, view, edit, and delete attendance records
- **Reports**: Generate attendance reports with statistics
- **Form Validation**: Comprehensive input validation and error handling
- **PDO with Prepared Statements**: Secure database operations
- **Session Management**: Protected pages with session-based access control

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB)
- Apache web server (XAMPP recommended)
- Web browser

## Installation

1. **Clone or extract** the project to your web server directory:
   ```
   C:\xampp\htdocs\Student Attendance System
   ```

2. **Create the database**:
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the SQL file: `database/schema.sql`
   - Or run the SQL commands manually in MySQL

3. **Configure database connection** (if needed):
   - Edit `config/database.php`
   - Update database credentials if different from defaults:
     - Host: localhost
     - Database: student_attendance_system
     - User: root
     - Password: (empty by default in XAMPP)

4. **Access the application**:
   - Open browser: `http://localhost/Student Attendance System/login.php`

## Default Login Credentials

- **Username**: admin
- **Password**: admin123

## Database Schema

The system uses three main tables:

1. **users**: Stores teacher/admin accounts
2. **students**: Stores student information
3. **attendance**: Stores attendance records with foreign key relationships

## Technical Implementation

### PDO with Prepared Statements
- All database queries use PDO with prepared statements
- Named placeholders (`:parameter`) for security
- `bindParam()` and `bindValue()` methods used appropriately

### Form Validation
- Required field validation
- Email format validation
- Unique constraint handling (student_id, email)
- User-friendly error messages

### Session Management
- Secure session handling
- Password encryption using `password_hash()`
- Access control on protected pages
- Proper session destruction on logout

### Exception Handling
- Try-catch blocks for all PDO operations
- Error logging for debugging
- User-friendly error messages

## Project Structure

```
Student Attendance System/
├── assets/
│   └── css/
│       └── style.css
├── config/
│   ├── database.php
│   └── session.php
├── database/
│   └── schema.sql
├── includes/
│   ├── header.php
│   └── footer.php
├── attendance.php
├── index.php
├── login.php
├── logout.php
├── reports.php
├── students.php
└── README.md
```

## Usage

1. **Login**: Use the default admin credentials to log in
2. **Manage Students**: Add, edit, or delete student records
3. **Mark Attendance**: Record daily attendance for students
4. **View Reports**: Generate attendance reports by date range and student

## Security Features

- Password hashing with `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`
- Session-based authentication
- Access control on all protected pages

## Notes

- The application uses absolute paths (`/Student Attendance System/`) - adjust if your installation path differs
- For production deployment, update database credentials and enable HTTPS
- Consider adding more validation and security measures for production use

## License

This project is created for educational purposes.


