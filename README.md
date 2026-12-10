# CareerConnect

## University Career and Placement Management System

**Course:** CSE311L — Database Management Systems Lab  
**University:** North South University  
**Group:** 7  
**Section:** 3

## Project Overview

CareerConnect is a database-driven web application designed to manage university students, companies, job opportunities, applications, career events and placement records.

## Technologies Used

- HTML and CSS
- PHP
- PDO
- MySQL / MariaDB
- XAMPP
- phpMyAdmin

## Features

- Student CRUD operations
- Company CRUD operations
- Job CRUD operations
- Application CRUD operations
- Event CRUD operations
- Student skills management
- Dynamic dashboard and reports
- SQL joins and aggregate functions
- Primary and foreign key constraints
- Prepared statements
- Database transactions
- Automatic CGPA audit trigger

## Database

The database contains 15 tables, including the student CGPA audit table.

The `trg_log_cgpa_change` trigger automatically records previous and updated CGPA values whenever a student's CGPA changes.

## Installation Instructions

1. Download or clone this repository.
2. Install and open XAMPP.
3. Start Apache and MySQL.
4. Copy the `careerconnect-php` folder into the XAMPP `htdocs` directory.
5. Open phpMyAdmin.
6. Import `careerconnect.sql` into a fresh database installation.
7. Check the database connection settings in `careerconnect-php/includes/db.php`.
8. Open the application at:

http://localhost/careerconnect-php/index.php

## Demo Option

Option B — Local Demo.

The application will be demonstrated live using XAMPP and a locally running MySQL database.
