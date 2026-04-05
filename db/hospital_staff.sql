-- Hospital Staff Management System - Database Schema
-- Run this SQL in phpMyAdmin or MySQL command line

CREATE DATABASE IF NOT EXISTS hospital_staff_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_staff_db;

-- Departments Table
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Staff Table
CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100),
    address TEXT NOT NULL,
    department_id INT,
    designation VARCHAR(100) NOT NULL,
    qualification VARCHAR(150),
    joining_date DATE NOT NULL,
    employment_type ENUM('Full-Time', 'Part-Time', 'Contract', 'Intern') DEFAULT 'Full-Time',
    status ENUM('Active', 'Inactive', 'Transferred', 'Resigned', 'Retired') DEFAULT 'Active',
    profile_photo VARCHAR(255),
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(15),
    salary DECIMAL(10,2),
    blood_group VARCHAR(5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Attendance Table
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    date DATE NOT NULL,
    check_in TIME,
    check_out TIME,
    status ENUM('Present', 'Absent', 'Half-Day', 'Leave', 'Holiday') DEFAULT 'Present',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (staff_id, date)
);

-- Transfers Table
CREATE TABLE IF NOT EXISTS transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_no VARCHAR(30) NOT NULL UNIQUE,
    staff_id INT NOT NULL,
    from_department_id INT,
    to_department_id INT,
    from_designation VARCHAR(100),
    to_designation VARCHAR(100),
    transfer_date DATE NOT NULL,
    reason TEXT,
    approved_by VARCHAR(100),
    status ENUM('Pending', 'Approved', 'Rejected', 'Completed') DEFAULT 'Pending',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (from_department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (to_department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- Leave Requests Table
CREATE TABLE IF NOT EXISTS leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    leave_type ENUM('Sick Leave', 'Casual Leave', 'Earned Leave', 'Maternity Leave', 'Paternity Leave', 'Emergency Leave') NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') DEFAULT 'Pending',
    approved_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
);

-- Payroll Table
CREATE TABLE IF NOT EXISTS payroll (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    month INT NOT NULL,
    year INT NOT NULL,
    basic_salary DECIMAL(10,2) DEFAULT 0,
    allowances DECIMAL(10,2) DEFAULT 0,
    deductions DECIMAL(10,2) DEFAULT 0,
    net_salary DECIMAL(10,2) DEFAULT 0,
    payment_date DATE,
    payment_status ENUM('Pending', 'Paid') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    UNIQUE KEY unique_payroll (staff_id, month, year)
);

-- Admin Users Table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('Super Admin', 'Admin', 'HR Manager', 'Viewer') DEFAULT 'Admin',
    email VARCHAR(100),
    last_login TIMESTAMP NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Activity Logs Table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    module VARCHAR(50),
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert Default Departments
INSERT INTO departments (name, description) VALUES
('Administration', 'Hospital Administration and Management'),
('Emergency', 'Emergency and Trauma Care'),
('Cardiology', 'Heart and Cardiovascular Care'),
('Neurology', 'Brain and Nervous System'),
('Orthopedics', 'Bone and Joint Care'),
('Pediatrics', 'Child Health Care'),
('Gynecology', 'Women Health Care'),
('Radiology', 'Medical Imaging and X-Ray'),
('Pharmacy', 'Medicine and Drugs Department'),
('Laboratory', 'Medical Laboratory and Diagnostics'),
('Nursing', 'Nursing and Patient Care'),
('Housekeeping', 'Housekeeping and Sanitation'),
('Security', 'Hospital Security'),
('IT Department', 'Information Technology'),
('Accounts', 'Finance and Accounts');

-- Insert Default Admin
INSERT INTO admin_users (username, password, full_name, role, email) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'Super Admin', 'admin@hospital.com');
-- Default password: password

-- Insert Sample Staff
INSERT INTO staff (staff_id, full_name, gender, date_of_birth, phone, email, address, department_id, designation, qualification, joining_date, employment_type, status, blood_group, salary) VALUES
('HSM-001', 'Dr. Ramesh Kumar', 'Male', '1980-05-15', '9876543210', 'ramesh@hospital.com', '12, Gandhi Nagar, Chennai - 600001', 3, 'Senior Cardiologist', 'MBBS, MD Cardiology', '2015-06-01', 'Full-Time', 'Active', 'O+', 85000.00),
('HSM-002', 'Priya Sundaram', 'Female', '1990-08-22', '9876543211', 'priya@hospital.com', '45, Anna Nagar, Chennai - 600040', 11, 'Head Nurse', 'B.Sc Nursing', '2018-03-15', 'Full-Time', 'Active', 'A+', 35000.00),
('HSM-003', 'Dr. Anitha Rajan', 'Female', '1985-11-10', '9876543212', 'anitha@hospital.com', '78, T Nagar, Chennai - 600017', 6, 'Pediatrician', 'MBBS, MD Pediatrics', '2016-09-01', 'Full-Time', 'Active', 'B+', 75000.00),
('HSM-004', 'Suresh Pandi', 'Male', '1992-03-30', '9876543213', 'suresh@hospital.com', '23, Adyar, Chennai - 600020', 14, 'IT Executive', 'B.E Computer Science', '2020-01-10', 'Full-Time', 'Active', 'AB+', 40000.00),
('HSM-005', 'Kavitha Mohan', 'Female', '1988-07-18', '9876543214', 'kavitha@hospital.com', '56, Velachery, Chennai - 600042', 9, 'Senior Pharmacist', 'B.Pharm', '2017-04-20', 'Full-Time', 'Active', 'O-', 42000.00);
