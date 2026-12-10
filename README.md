
# CareerConnect — Integrated Recruitment and Placement Platform

**Course:** CSE311L – Database Systems Lab  
**Group:** 7  
**Section:** 3  
**University:** North South University

## Group Members

- Md. Nawshan Shariar Nishan
- Lamia Sultana
- Mahmudul Hasan

## Project Overview

CareerConnect is a university recruitment and placement management system that connects students, companies, jobs, applications, interviews, skills and career events through a relational database.

The application uses PHP and PDO to communicate directly with a MySQL database. Records are retrieved dynamically using SQL queries instead of hardcoded frontend data.

## Technologies Used

- HTML and CSS
- PHP
- PDO
- MySQL / MariaDB
- XAMPP
- phpMyAdmin

## Project Files

| File / Folder | Description |
|---|---|
| careerconnect-php/ | Complete frontend and backend implementation |
| careerconnect.sql | Database schema, sample data, constraints and trigger |
| careerconnect_queries.sql | SQL demonstration and reporting queries |
| constraint_tests.sql | Database constraint test queries |
| docs/ | ERD and project documentation |
| README.md | Project overview and installation instructions |

## CRUD Implementation

| Module | Create | Read | Update | Delete |
|---|---|---|---|---|
| Students | Yes | Yes | Yes | Yes |
| Companies | Yes | Yes | Yes | Yes |
| Jobs | Yes | Yes | Yes | Yes |
| Applications | Yes | Yes | Yes | Yes |
| Events | Yes | Yes | Yes | Yes |
| Student Skills | Yes | Yes | Yes | Yes |

## Database Tables and Relationships

The database contains 15 tables.

| No. | Table | Purpose |
|---|---|---|
| 1 | users | Company user accounts |
| 2 | companies | Employer information |
| 3 | departments | University departments |
| 4 | students | Student profiles and academic information |
| 5 | skills | Available skills |
| 6 | student_skills | Student and skill relationships |
| 7 | jobs | Job and internship opportunities |
| 8 | fulltime_jobs | Full-time job details |
| 9 | internship_jobs | Internship details |
| 10 | applications | Student job applications |
| 11 | interviews | Interview information |
| 12 | placement_records | Student placement history |
| 13 | events | Career events |
| 14 | event_attendance | Student event registration and attendance |
| 15 | student_cgpa_audit | Automatic CGPA change history |

## Database Design

- One-to-one relationship between users and companies.
- One-to-many relationship between departments and students.
- One-to-many relationship between companies and jobs.
- Many-to-many relationship between students and skills.
- Many-to-many relationship between students and events.
- ISA relationship between jobs, fulltime_jobs and internship_jobs.
- Composite primary key in student_skills.

## Database Constraints

- Primary keys
- Foreign keys
- Composite primary keys
- UNIQUE constraints
- CHECK constraints
- NOT NULL constraints
- DEFAULT values
- ENUM data types
- ON DELETE CASCADE
- ON DELETE RESTRICT

## Dynamic Dashboard

The dashboard retrieves information directly from MySQL:

- Total students
- Total companies
- Open jobs
- Total applications
- Hired applications
- Placement records
- Career events
- Applications by status
- Companies by applications
- Recent applications
- Placement report

## SQL Trigger — Database Automation

Trigger name: trg_log_cgpa_change

Trigger type: AFTER UPDATE

Table: students

The trigger automatically records changes in a student's CGPA in the student_cgpa_audit table.

The audit table stores:

- Student ID
- Previous CGPA
- Updated CGPA
- Database user
- Date and time of modification

The trigger executes automatically whenever a student's CGPA changes.

## Entity Relationship Diagram

![CareerConnect ERD](docs/ERD.png)

The original ERD represents the core database design. The CGPA audit table was added during the final implementation.

## Installation Instructions

1. Download or clone this repository.
2. Install XAMPP.
3. Start Apache and MySQL.
4. Copy the careerconnect-php folder into the XAMPP htdocs directory.
5. Open http://localhost/phpmyadmin
6. Import careerconnect.sql into a fresh database installation.
7. Check the database connection settings in careerconnect-php/includes/db.php.
8. Open the application using the following URL:

http://localhost/careerconnect-php/index.php

Do not import the database over an existing installation without creating a backup.

## Demo Option

Option B — Local Demo

The application will be demonstrated live using XAMPP and a locally running MySQL database.

## Original Group Repository

https://github.com/nesion7/careerconnect-cse311l

This repository contains the updated final PHP implementation, additional CRUD features, dashboard improvements and the CGPA audit trigger.

## Academic Project

Developed for CSE311L, Group 7, Section 3, North South University.
