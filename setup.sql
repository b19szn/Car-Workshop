CREATE DATABASE IF NOT EXISTS car_workshop;
USE car_workshop;

CREATE TABLE IF NOT EXISTS mechanics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    max_appointments INT DEFAULT 4
);

CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    car_license VARCHAR(50) NOT NULL,
    car_engine_no VARCHAR(50) NOT NULL,
    appointment_date DATE NOT NULL,
    mechanic_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (mechanic_id) REFERENCES mechanics(id)
);

INSERT INTO mechanics (name) VALUES
('Rahim Uddin'),
('Kamal Hossain'),
('Jahangir Alam'),
('Faruk Ahmed'),
('Nasir Uddin');

CREATE TABLE IF NOT EXISTS mechanic_capacity (
    mechanic_id INT NOT NULL,
    capacity_date DATE NOT NULL,
    capacity INT NOT NULL,
    PRIMARY KEY (mechanic_id, capacity_date),
    FOREIGN KEY (mechanic_id) REFERENCES mechanics(id)
);

CREATE INDEX idx_appointment_date ON appointments(appointment_date);
