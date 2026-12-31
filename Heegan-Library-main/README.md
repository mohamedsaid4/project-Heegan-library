# HEEGAN LIBRARY
## Digital Library and Examination Management System

**Jamhuriya University of Science and Technology**  
**Class:** CA236  
**Subject:** PHP  
**Project Name:** Heegan Library  
**Teacher:** Abdisalam Yusuf Jarane  
**Group:** Group 2 – CA236

### Group Members
1. Abdimalik Mohamud Ali
2. Jibril Yusuf Mohamed
3. Shueb Ali Ahmed
4. Mohamed Said

---

## 1. Project Overview

Heegan Library is a web-based Digital Library and Examination Management System developed using PHP and MySQL.

The system is designed to help universities and educational institutions manage digital learning resources, student information, academic activities, examinations, and payments through one centralized platform.

It provides students with convenient access to educational materials and examination resources while allowing administrators and staff to manage library operations efficiently.

## 2. Problem Statement

Traditional library management and examination processes can involve several challenges, including:

- Difficulty accessing learning materials outside the physical library.
- Time-consuming manual management of books and student records.
- Difficulty organizing and managing examinations.
- Limited access to previous examination papers.
- Challenges tracking student payments and access permissions.
- Lack of centralized academic information.
- Difficulty monitoring library activities and generating reports.

Heegan Library aims to reduce these challenges by providing a centralized digital solution.

## 3. Project Objectives

The main objectives of Heegan Library are:

1. To provide students with easy access to digital books and learning materials.
2. To simplify library management through a digital platform.
3. To manage student and staff accounts securely.
4. To organize examinations and examination resources.
5. To provide a system for managing payments and access permissions.
6. To maintain academic information such as faculties, departments, academic years, and semesters.
7. To improve communication and information management through notifications.
8. To reduce manual work and improve operational efficiency.

## 4. Main System Modules

### 4.1 Admin Module
The administrator manages the overall system, including:

- Managing student and staff accounts.
- Managing faculties and departments.
- Managing academic years and semesters.
- Managing books and digital resources.
- Managing examinations.
- Reviewing and managing payments.
- Viewing reports and system activities.
- Managing system settings.

### 4.2 Staff Module
Staff members can manage assigned academic and library activities, such as:

- Managing books and learning materials.
- Uploading educational resources.
- Managing examination materials.
- Managing assigned student-related activities.
- Supporting payment and library operations according to their permissions.

### 4.3 Student Module
Students can use the system to:

- Register and log in.
- Access their student dashboard.
- Browse and search for books.
- View and download available learning materials.
- Access authorized examination resources.
- View examination results and attempts.
- Check payment status.
- Receive notifications.

## 5. Main Features

- User registration and authentication.
- Role-based access control.
- Digital book management.
- PDF and other supported learning-material uploads.
- Book search and filtering.
- Examination management.
- Examination attempts and results.
- Payment management.
- Academic structure management.
- Notification management.
- Reports and activity monitoring.
- Session management and automatic session expiration.
- Form validation and security protection.

## 6. Technologies Used

| Technology | Purpose |
|---|---|
| HTML | Website structure |
| CSS | Website styling |
| JavaScript | Interactive functionality |
| Bootstrap | Responsive user interface |
| PHP | Backend development |
| MySQL | Database management |
| phpMyAdmin | Database administration |
| XAMPP | Local development server |
| Visual Studio Code | Code development |

## 7. System Requirements

To install and run Heegan Library, the following software is required:

- Windows, Linux, or macOS.
- XAMPP with Apache and MySQL.
- PHP 8.1 or later recommended.
- MySQL or MariaDB.
- A modern web browser.
- Visual Studio Code (recommended).
- phpMyAdmin (included with XAMPP).

## 8. Installation Guide

Follow these steps to run the project locally.

### Step 1: Install XAMPP
Download and install XAMPP on your computer.

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### Step 2: Copy the Project
Copy the Heegan Library project folder into:

`C:\xampp\htdocs\`

The project directory should be:

`C:\xampp\htdocs\Heegan-Library\`

### Step 3: Create the Database

1. Open your browser.
2. Visit `http://localhost/phpmyadmin`
3. Create a database named:

`library_Sys_db`

4. Select the database.
5. Open the Import tab.
6. Choose the project's SQL database file.
7. Click Import.

### Step 4: Configure Database Connection

Open the project's database configuration file:

`config/config.php`

Check that the database connection details match your local XAMPP configuration.

Typical local settings:

- Host: `localhost`
- Username: `root`
- Password: Empty (default XAMPP setup)
- Database: `library_Sys_db`

Use the actual credentials configured on your computer.

### Step 5: Open the Website

Open your browser and visit:

`http://localhost/Heegan-Library/`

The system should display the project homepage.

## 9. How to Use the System

### 9.1 Public Visitors

Visitors can:

1. Open the homepage.
2. Read information about Heegan Library.
3. View the About page.
4. Contact the library through the Contact page.
5. Navigate to the login or registration page.

### 9.2 Students

Students can:

1. Register using their required information.
2. Log in using their account details.
3. Access their dashboard.
4. Browse available books.
5. Search for educational materials.
6. Access authorized examinations.
7. Check their results and payment status.
8. View notifications.
9. Log out securely.

### 9.3 Staff

Staff members can:

1. Log in using their assigned accounts.
2. Access the staff dashboard.
3. Manage authorized books and educational resources.
4. Upload examination materials where permitted.
5. Perform assigned academic and library tasks.
6. Log out securely.

### 9.4 Administrator

The administrator can:

1. Log in to the administration dashboard.
2. Create and manage user accounts.
3. Manage academic information.
4. Add, update, and manage books.
5. Manage examination resources.
6. Review payment requests.
7. View reports and system activities.
8. Configure system settings.

*Note: Available actions depend on the permissions assigned to each account.*

## 10. Database Management

Heegan Library uses MySQL to store and organize system information.

The database supports important operations such as:

- Creating records.
- Reading and displaying records.
- Updating existing records.
- Deleting records where authorized.
- Maintaining relationships between related information.

The database is managed through phpMyAdmin during local development.

## 11. Security Features

The system is designed with important security practices, including:

- Password hashing.
- Session-based authentication.
- Role-based authorization.
- Form validation.
- CSRF protection.
- Protection against unauthorized access.
- Secure logout.
- Automatic session expiration.

## 12. Expected Benefits

Heegan Library provides several benefits:

- Saves time in managing library activities.
- Makes educational materials easier to access.
- Improves examination organization.
- Reduces manual administrative work.
- Improves student access to academic resources.
- Helps administrators monitor system activities.
- Provides centralized academic and library information.

## 13. Future Improvements

Possible future improvements include:

- Mobile application integration.
- Online payment gateway integration.
- Email notifications.
- Advanced analytics and reporting.
- Improved digital examination features.
- Additional document formats.
- Cloud hosting and online deployment.

## 14. Conclusion

Heegan Library is developed to support modern educational institutions by bringing library management, digital learning resources, examination management, and academic administration together in one web-based platform.

The project demonstrates the practical application of PHP and MySQL in developing a database-driven information management system.

It aims to improve accessibility, organization, efficiency, and the overall management of educational resources.

---

**Developed by:** Group 2 – CA236  
**Subject:** PHP  
**University:** Jamhuriya University of Science and Technology  
**Teacher:** Abdisalam Yusuf Jarane

**Project Name: HEEGAN LIBRARY**