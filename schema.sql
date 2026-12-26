CREATE DATABASE IF NOT EXISTS iot_penyiraman
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE iot_penyiraman;

CREATE TABLE IF NOT EXISTS devices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    device_code VARCHAR(50) NOT NULL UNIQUE,
    api_token VARCHAR(64) NOT NULL UNIQUE,
    threshold_min TINYINT UNSIGNED NOT NULL DEFAULT 40,
    threshold_max TINYINT UNSIGNED NOT NULL DEFAULT 60,
    max_watering_sec SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    last_moisture TINYINT UNSIGNED NULL,
    pump_state TINYINT(1) NOT NULL DEFAULT 0,
    valve_state TINYINT(1) NOT NULL DEFAULT 0,
    last_seen_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sensor_readings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    device_id INT UNSIGNED NOT NULL,
    raw_value SMALLINT UNSIGNED NULL,
    moisture_percent TINYINT UNSIGNED NOT NULL,
    pump_state TINYINT(1) NOT NULL DEFAULT 0,
    valve_state TINYINT(1) NOT NULL DEFAULT 0,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_device_recorded (device_id, recorded_at),
    CONSTRAINT fk_readings_device
        FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS watering_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    device_id INT UNSIGNED NOT NULL,
    started_at DATETIME NOT NULL,
    ended_at DATETIME NULL,
    duration_sec SMALLINT UNSIGNED NULL,
    moisture_before TINYINT UNSIGNED NOT NULL,
    moisture_after TINYINT UNSIGNED NULL,
    stop_reason VARCHAR(30) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_logs_device_started (device_id, started_at),
    CONSTRAINT fk_logs_device
        FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO devices (name, device_code, api_token, threshold_min, threshold_max, max_watering_sec)
VALUES ('Pot Utama', 'ESP32-POT-01', SHA2(CONCAT(UUID(), RAND()), 256), 40, 60, 30);
