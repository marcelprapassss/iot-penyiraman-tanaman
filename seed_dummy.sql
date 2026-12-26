USE iot_penyiraman;
SET time_zone = '+07:00';

SET @dev_id = (SELECT id FROM devices WHERE device_code = 'ESP32-POT-01' LIMIT 1);

INSERT INTO sensor_readings (device_id, raw_value, moisture_percent, pump_state, valve_state, recorded_at) VALUES
(@dev_id, 2410, 56, 0, 0, NOW() - INTERVAL 4 DAY),
(@dev_id, 2650, 46, 0, 0, NOW() - INTERVAL 2 DAY),
(@dev_id, 2790, 41, 0, 0, NOW() - INTERVAL 14 HOUR),
(@dev_id, 2930, 35, 1, 1, NOW() - INTERVAL 10 HOUR),
(@dev_id, 2320, 61, 0, 0, NOW() - INTERVAL 9 HOUR),
(@dev_id, 2480, 53, 0, 0, NOW() - INTERVAL 50 MINUTE),
(@dev_id, 2620, 47, 0, 0, NOW() - INTERVAL 40 MINUTE),
(@dev_id, 2790, 41, 0, 0, NOW() - INTERVAL 30 MINUTE),
(@dev_id, 2910, 36, 1, 1, NOW() - INTERVAL 22 MINUTE),
(@dev_id, 2330, 60, 0, 0, NOW() - INTERVAL 20 MINUTE),
(@dev_id, 2500, 52, 0, 0, NOW() - INTERVAL 10 MINUTE),
(@dev_id, 2690, 44, 0, 0, NOW() - INTERVAL 2 MINUTE);

INSERT INTO watering_logs (device_id, started_at, ended_at, duration_sec, moisture_before, moisture_after, stop_reason) VALUES
(@dev_id, NOW() - INTERVAL 10 HOUR, NOW() - INTERVAL 10 HOUR + INTERVAL 24 SECOND, 24, 35, 61, 'threshold_reached'),
(@dev_id, NOW() - INTERVAL 3 HOUR,  NOW() - INTERVAL 3 HOUR + INTERVAL 30 SECOND, 30, 29, 53, 'safety_timeout'),
(@dev_id, NOW() - INTERVAL 22 MINUTE, NOW() - INTERVAL 22 MINUTE + INTERVAL 19 SECOND, 19, 36, 60, 'threshold_reached');

UPDATE devices
SET last_moisture = 44, pump_state = 0, valve_state = 0, last_seen_at = NOW(), updated_at = NOW()
WHERE id = @dev_id;
