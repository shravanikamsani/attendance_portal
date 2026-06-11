# 📊 Attendance Management Portal

A responsive, web-based Attendance Management Portal designed to streamline tracking across academic sessions. The platform provides a secure, role-based environment tailored for administrators, professors, and students alike.

🔗 **[Live Demo](https://attendanceportal.infinityfreeapp.com)** 
---

## 💡 Overview

This project provides an efficient digital solution to replace traditional paper roll-calls. It features custom dashboards for three distinct user roles, ensuring smooth communication and data consistency:

* **Admin Dashboard:** Used to securely register students and professors, manage branch distributions, and view overall academic records.
* **Professor Dashboard:** Features an interactive 6-hour timetable matrix. Selecting a class cohort dynamically checks the database—automatically pre-loading previously saved records for quick editing or instantly loading a clean checklist for new tracking sessions.
* **Student Dashboard:** A simple, real-time interface showing personal daily tracking lists, presence/absence metrics, and an aggregated total attendance percentage indicator.

---

## 🛠️ Main Features

* **Role-Based Access Control:** A centralized login screen that routes users directly to their designated workspace environment.
* **Dynamic 6-Hour Grid:** Tailored specifically to track daily university lecture hours seamlessly.
* **Data Security:** Secure password protections that keep user credentials fully masked inside the system.
* **Fully Responsive UI:** Built with clean layout styles ensuring usability across mobile devices, tablets, and desktops.

---

## 🚀 Tech Stack Overview

* **Backend & Server Logic:** PHP
* **Database Management:** MySQL
* **Frontend Design:** Tailwind CSS & Responsive HTML5 Components

---

## 💻 Local Setup Installation

1. Clone or download the repository files into your local XAMPP environment:
   ```bash
   C:\xampp\htdocs\attendance_portal\
2. Activate the Apache and MySQL modules using the XAMPP Control Panel.
3. Access http://localhost/phpmyadmin, create a new database called attendance_portal, and import your project's .sql file.
4. Open your local browser and launch the application:
http://localhost/attendance_portal/index.php
