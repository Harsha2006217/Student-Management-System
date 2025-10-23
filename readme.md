# Student Management System

A comprehensive web-based Student Management System for educational institutions to efficiently manage student data, course enrollments, grades, and administrative tasks.

## Features

- **Student Management**: Add, view, update, and delete student records
- **Course Management**: Create and manage courses, assign teachers
- **Enrollment System**: Register students for courses
- **Attendance Tracking**: Record and monitor student attendance
- **Grade Management**: Input and calculate student grades
- **User Authentication**: Secure login for administrators, teachers, and students
- **Reports Generation**: Create various reports on student performance
- **Responsive Design**: Access the system from various devices

## Installation

1. **Prerequisites**:
   - XAMPP (with PHP 7.0+ and MySQL)
   - Web browser

2. **Setup**:
   - Clone this repository to your XAMPP htdocs folder
   ```
   git clone https://github.com/yourusername/student-management-system.git
   ```
   - Navigate to the XAMPP control panel and start Apache and MySQL services
   - Create a new database named `student_management` in phpMyAdmin
   - Import the database schema from `database/schema.sql`

3. **Configuration**:
   - Modify `config/database.php` with your database credentials if different from default

## Usage

1. Access the application through your web browser:
   ```
   http://localhost/Student Management System/
   ```

2. Default login credentials:
   - Admin: admin@example.com / admin123
   - Teacher: teacher@example.com / teacher123
   - Student: student@example.com / student123

3. Navigate through the dashboard to access different modules

## Project Structure

```
Student Management System/
├── assets/           # CSS, JS, images
├── config/           # Configuration files
├── controllers/      # Application controllers
├── database/         # Database schema and migrations
├── models/           # Data models
├── views/            # UI templates
├── utils/            # Helper functions
├── index.php         # Entry point
└── readme.md         # This file
```

## Technologies Used

- PHP
- MySQL
- HTML5
- CSS3
- JavaScript
- Bootstrap
- jQuery

## Security Features

- Password hashing
- Input sanitization
- CSRF protection
- Session management

## Future Enhancements

- Mobile application
- Email notifications
- Parent portal
- Online fee payment
- Advanced reporting

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Contributors

- Your Name - Initial work and maintenance

## Support

For support, email support@example.com or open an issue in the GitHub repository.
