# Library Management System

A comprehensive Library Management System designed specifically for Tanzanian schools, built with modern web technologies and following industry best practices.

## 🎯 Features

### Core Functionality
- **Book Management**: Complete catalog management with ISBN support, categories, and detailed book information
- **User Management**: Support for students and teachers with automatic synchronization capabilities
- **Borrowing System**: Streamlined book borrowing and returning process with due date tracking
- **Reports & Analytics**: Comprehensive reporting with charts and statistical analysis
- **Security**: Role-based access control with secure authentication
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices

### Advanced Features
- **API Integration**: Automatic student data synchronization from external SDS API
- **Offline Operation**: Core functionality works without internet connection
- **Export Capabilities**: Export reports to CSV and PDF formats
- **Multi-language Support**: English and Swahili language options
- **Theme Support**: Light and dark theme options
- **Real-time Notifications**: Instant feedback for user actions

## 🛠️ Technical Specifications

### Backend
- **Language**: PHP 8.2+
- **Architecture**: Object-Oriented Programming (OOP)
- **Database**: MySQL/MariaDB with normalized schema
- **Security**: PDO prepared statements, CSRF protection, password hashing
- **API**: RESTful API endpoints for external integrations

### Frontend
- **Languages**: HTML5, CSS3, JavaScript (ES6+)
- **Icons**: FontAwesome 6.0
- **Responsive**: Mobile-first design approach
- **Animations**: Smooth transitions and micro-interactions

### Security Features
- Input sanitization and validation
- SQL injection prevention
- Cross-Site Request Forgery (CSRF) protection
- Session management with timeout
- Password hashing with bcrypt
- Role-based access control

## 📋 System Requirements

### Server Requirements
- PHP 8.2 or higher
- MySQL 5.7+ or MariaDB 10.4+
- Apache/Nginx web server
- SSL certificate (recommended for production)

### PHP Extensions
- PDO MySQL extension
- cURL extension
- JSON extension
- OpenSSL extension

### Client Requirements
- Modern web browser (Chrome, Firefox, Safari, Edge)
- JavaScript enabled
- Minimum resolution: 1024x768
- Internet connection (for API synchronization only)

## 🚀 Installation Guide

### For XAMPP (Local Development)

1. **Download and Install XAMPP**
   - Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Install and start Apache and MySQL services

2. **Setup Database**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `libsystem`
   - Import the SQL file: `database/libsystem.sql`

3. **Deploy Application**
   - Extract the application files to `C:\xampp\htdocs\library-system\`
   - Ensure all files are properly placed

4. **Configure Database Connection**
   - Open `config/config.php`
   - Update database credentials if needed:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'libsystem');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

5. **Set Permissions**
   - Ensure `logs/` directory is writable
   - Set appropriate permissions for `uploads/` directory

6. **Access Application**
   - Open browser and navigate to `http://localhost/library-system/`
   - Login with default credentials:
     - Username: `admin`
     - Password: `password`

### For Web Hosting

1. **Upload Files**
   - Upload all files to your web hosting directory (usually `public_html/`)
   - Maintain the folder structure

2. **Create Database**
   - Create a MySQL database through your hosting control panel
   - Import the SQL file: `database/libsystem.sql`

3. **Configure Settings**
   - Update `config/config.php` with your database credentials
   - Set proper file permissions (755 for directories, 644 for files)

4. **SSL Certificate**
   - Install SSL certificate for secure connections
   - Update any hardcoded URLs to use HTTPS

## 📊 Database Schema

### Main Tables
- `admin` - System administrators
- `books` - Book catalog
- `books_register` - Individual book copies with accession numbers
- `students` - Student information
- `teachers` - Teacher information
- `borrow` - Borrowing records
- `returns` - Return records
- `category` - Book categories
- `classes` - Student classes
- `course` - Academic courses

### Key Relationships
- Books have many copies (books_register)
- Students/Teachers can borrow multiple books
- All transactions are tracked with timestamps
- Foreign key constraints ensure data integrity

## 🔧 Configuration

### API Configuration
Update the following in `config/config.php` for student synchronization:
```php
define('SDS_API_URL', 'https://your-api-endpoint.com/students');
define('SDS_API_KEY', 'your-api-key-here');
```

### Email Configuration (Optional)
For email notifications, configure SMTP settings in `config/config.php`.

### Security Settings
- Change default admin password immediately
- Set strong session timeout values
- Enable SSL in production
- Regular security updates

## 📱 Usage Guide

### Admin Functions
1. **Dashboard**: Overview of library statistics and activities
2. **Book Management**: Add, edit, and manage book catalog
3. **User Management**: Manage students and teachers
4. **Borrowing**: Issue books to students and teachers
5. **Returns**: Process book returns and manage overdue items
6. **Reports**: Generate various reports and analytics
7. **Settings**: Configure system preferences

### Student Data Sync
- Click "Sync Students" button on dashboard
- System will fetch latest student data from configured API
- New students are added, existing updated, alumni deactivated
- Sync logs are maintained for auditing

### Generating Reports
- Navigate to Reports section
- Select report type (borrowed, returned, overdue, popular)
- Choose date range and filters
- Export to CSV or PDF format

## 🔍 Troubleshooting

### Common Issues

**Database Connection Error**
- Check database credentials in `config/config.php`
- Ensure MySQL service is running
- Verify database exists and is accessible

**Permission Denied**
- Check file permissions (755 for directories, 644 for files)
- Ensure web server has read/write access to required directories

**API Sync Failed**
- Verify API URL and key configuration
- Check internet connection
- Review API response format

**Session Timeout**
- Increase session timeout in `config/config.php`
- Check server session configuration

### Log Files
- Security logs: `logs/security.log`
- Error logs: Check PHP error logs
- Access logs: Web server access logs

## 🤝 Support

For technical support or customization requests:
- **Developer**: Wolfgang Pascal Kitange
- **Email**: wolfgang.kitange@example.com
- **Phone**: +255 123 456 789

## 📄 License

This software is proprietary and confidential. All rights reserved.

**Copyright © 2025 Wolfgang Pascal Kitange**

No part of this software may be reproduced, distributed, or transmitted in any form or by any means, including photocopying, recording, or other electronic or mechanical methods, without the prior written permission of the developer.

## 🔄 Version History

### Version 1.0.0 (January 2025)
- Initial release
- Complete library management functionality
- Student/Teacher management
- Borrowing and return system
- Comprehensive reporting
- API integration capabilities
- Responsive design
- Security features

## 🙏 Acknowledgments

- Tanzania Institute of Education (TIE) for educational standards
- FontAwesome for the icon library
- The open-source community for inspiration and best practices

---

**Developed with ❤️ for Tanzanian Education**