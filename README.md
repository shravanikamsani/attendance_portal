# 📊 Responsive Attendance Management Portal

A secure, responsive web-based Attendance Management Portal built with PHP, MySQL, and Tailwind CSS. It features a cryptographic login system, specialized admin and faculty dashboards, and an interactive 6-hour student attendance timetable matrix.

---

## 🚀 Features

### 🔐 Security & Architecture
* **Cryptographic Passwords:** Secure login utilizing PHP’s native `password_hash()` and `password_verify()` (BCRYPT engine) to completely mask user credentials in `phpMyAdmin`.
* **Relational Integrity:** Implements optimized relational database connections indexing integer-based Primary/Foreign key constraints (`users.id` ➔ `attendance.student_id`).

### 👨‍💻 Role-Based Dashboards
* **Admin Control Center:** Manage university branches, add new users seamlessly, and filter multi-layered academic logs.
* **Faculty Dashboard:** Live 6-hour timetable slot monitoring. Select a specific branch, year (1-4), date, and hour to **pre-load previously saved records** for editing or instantly track a fresh roster entry session.
* **Student Hub:** View a personalized grid summary displaying daily tracking records and real-time total attendance percentage stats.

---

## 🛠️ Tech Stack

* **Backend:** PHP (OOP & Procedural Scripting Architecture)
* **Database:** MySQL
* **Frontend UI:** Tailwind CSS & Responsive HTML5 Components
* **Deployment Context:** Production-configured for Apache web environments (e.g., InfinityFree / XAMPP)

---

## 📂 Database Schema Structure

Run the following queries or import your SQL layout inside phpMyAdmin to structure the engine:

```sql
-- 1. Create Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'professor', 'student') NOT NULL,
    name VARCHAR(150) NOT NULL,
    branch VARCHAR(100) NULL,
    year INT NULL CHECK (year BETWEEN 1 AND 4)
);

-- 2. Create Attendance Table
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    hour VARCHAR(50) NOT NULL,
    status ENUM('Present', 'Absent') NOT NULL,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);