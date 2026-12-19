CREATE DATABASE IF NOT EXISTS rps_booking;
USE rps_booking;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    google_id VARCHAR(255) NULL UNIQUE,
    -- Profile photo path, e.g. uploads/ab12cd34.jpg. Existing DBs: ALTER TABLE users ADD avatar VARCHAR(255) NULL AFTER google_id;
    avatar VARCHAR(255) NULL,
    -- New users are always 'user'. Make someone admin with: UPDATE users SET role = 'admin' WHERE email = '...';
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    thumbnail VARCHAR(255) NOT NULL,
    capacity INT NOT NULL,
    facilities VARCHAR(255) NOT NULL,
    person_in_charge VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ponytail: sample rooms with placeholder images, replace thumbnail with real photo paths/URLs
INSERT IGNORE INTO rooms (name, description, thumbnail, capacity, facilities, person_in_charge, location) VALUES
('Meeting Room A', 'Small meeting room for up to 6 people, with a TV screen.', 'https://picsum.photos/seed/room1/600/400', 6, 'TV screen, AC, Wi-Fi', 'Budi Santoso', 'Main Building - Floor 1'),
('Meeting Room B', 'Small meeting room for up to 6 people, with a whiteboard.', 'https://picsum.photos/seed/room2/600/400', 6, 'Whiteboard, AC, Wi-Fi', 'Budi Santoso', 'Main Building - Floor 1'),
('Meeting Room C', 'Medium meeting room for up to 10 people, with a projector.', 'https://picsum.photos/seed/room3/600/400', 10, 'Projector, Whiteboard, AC, Wi-Fi', 'Siti Rahmawati', 'Main Building - Floor 2'),
('Boardroom', 'Executive boardroom for up to 16 people, with video conferencing.', 'https://picsum.photos/seed/room4/600/400', 16, 'Video conferencing, TV screen, AC, Wi-Fi', 'Siti Rahmawati', 'Main Building - Floor 3'),
('Conference Hall', 'Large hall for up to 100 people, with stage and sound system.', 'https://picsum.photos/seed/room5/600/400', 100, 'Stage, Sound system, Projector, AC, Wi-Fi', 'Dewi Lestari', 'Hall Building - Ground Floor'),
('Training Room', 'Classroom layout for up to 30 people, with projector and whiteboard.', 'https://picsum.photos/seed/room6/600/400', 30, 'Projector, Whiteboard, AC, Wi-Fi', 'Dewi Lestari', 'Main Building - Floor 2'),
('Focus Pod 1', 'Quiet pod for 1-2 people, ideal for calls.', 'https://picsum.photos/seed/room7/600/400', 2, 'Power outlet, Wi-Fi', 'Budi Santoso', 'Main Building - Floor 1'),
('Focus Pod 2', 'Quiet pod for 1-2 people, ideal for calls.', 'https://picsum.photos/seed/room8/600/400', 2, 'Power outlet, Wi-Fi', 'Budi Santoso', 'Main Building - Floor 1'),
('Creative Studio', 'Open studio for up to 12 people, with movable furniture.', 'https://picsum.photos/seed/room9/600/400', 12, 'Movable furniture, Whiteboard, AC, Wi-Fi', 'Dewi Lestari', 'Main Building - Floor 3');

-- One row per booked time slot. The UNIQUE key stops two people booking the same room, day and time.
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (room_id, booking_date, start_time),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);
