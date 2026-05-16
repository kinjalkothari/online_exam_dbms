# Online Examination Management System 🎓

A full-stack database management system (DBMS) mini-project that handles the complete lifecycle of a competitive exam, from student registration to result declaration and rank calculation.

## 🚀 Features

- **Secure Authentication**: User registration and login using PHP sessions and bcrypt password hashing.
- **Automated Data Flow**: Robust PL/SQL implementation with triggers that auto-generate admit cards, calculate ages, and initialize academic profiles.
- **Dynamic Result Generation**: Automated exam score generation, rank assignment, and percentile calculation.
- **Data Analytics**: Stored procedures and cursors to generate honours lists and calculate center-wise average scores.
- **Glassmorphism UI**: Modern, responsive dark-themed web interface built with HTML/CSS.

## 🛠️ Technology Stack

- **Frontend**: HTML5, Vanilla CSS (Glassmorphism design)
- **Backend**: PHP 8+
- **Database**: MySQL (InnoDB)
- **Server**: XAMPP (Apache + MySQL)

## 🗄️ Database Schema & Architecture

The database (`online_exam_db`) is normalized to 3NF and utilizes 10 interconnected tables:
1. `users`: Secure authentication credentials.
2. `student`: Core student demographic data.
3. `student_details`: Academic and parent information (Weak Entity).
4. `registration`: Exam registration tracking.
5. `result`: Automated scores, ranks, and percentiles.
6. `exam` & `schedule`: Exam metadata and timing.
7. `question_paper`: Exam structure (Composite PK).
8. `centre`: Physical examination locations.
9. `honours_list`: Derived table for top performers.

### PL/SQL Components
- **4 Triggers**: Handle auto-generation of admit cards, age calculation, and cascade inserts across registration tables.
- **2 Stored Procedures**: Cursor-based recalculation of percentiles and center averages.
- **2 Scalar Functions**: Deterministic calculation of category and gender-based averages.
- **Cursor Logic**: Advanced iteration for honours list generation.

## 💻 Setup & Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/kinjalkothari/online_exam_dbms.git
   ```
2. **Setup XAMPP:**
   - Move the `webapp` folder contents to your XAMPP `htdocs` directory.
   - Start Apache and MySQL from the XAMPP Control Panel.
3. **Initialize the Database:**
   - Open phpMyAdmin (`http://localhost/phpmyadmin/`).
   - Import the `init.sql` file to automatically create the database, tables, triggers, and procedures.
4. **Access the Application:**
   - Navigate to `http://localhost/webapp/index.php` in your browser.

## 🛡️ Security Implementations
- **SQL Injection Prevention**: 100% usage of MySQLi Prepared Statements for all queries.
- **XSS Protection**: Output sanitization using `htmlspecialchars()`.
- **Password Protection**: Salting and hashing via `password_hash()` and `password_verify()`.

## 📄 Interview Preparation Notes
Comprehensive interview preparation materials (Architecture, Normalization Analysis, PL/SQL Deep Dives, and Execution Guides) are available in the `interview_prep/` directory.
