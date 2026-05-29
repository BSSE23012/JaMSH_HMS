-- Roles for users
CREATE TABLE `roles` (
  `role_id` INT AUTO_INCREMENT PRIMARY KEY,
  `role_name` VARCHAR(50) UNIQUE NOT NULL -- 'admin', 'receptionist', 'guest'
);

INSERT INTO `roles` (`role_name`) VALUES ('admin'), ('receptionist'), ('guest');

-- Users table
CREATE TABLE `users` (
  `user_id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(100) UNIQUE, -- Can be NULL for guests who only use email
  `password_hash` VARCHAR(255) NOT NULL,
  `email` VARCHAR(150) UNIQUE NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `phone_number` VARCHAR(20),
  `address` TEXT,
  `role_id` INT,
  `loyalty_points` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`role_id`)
);

-- Default Admin (change password in a real system)
-- Password: adminpassword
-- INSERT INTO `users` (`username`, `password_hash`, `email`, `full_name`, `role_id`) VALUES
-- ('admin', '$2y$10$g4jM.JdG.qA8g8X.HmT7neP4E37ZdW.93sTz2V.qS4yq.mG9s3Esa', 'admin@hotel.com', 'Administrator', (SELECT role_id FROM roles WHERE role_name='admin'));

-- -- Default Receptionist (change password)
-- -- Password: recpassword
-- INSERT INTO `users` (`username`, `password_hash`, `email`, `full_name`, `role_id`) VALUES
-- ('reception', '$2y$10$5cZ8Y.W5w9y/0xR.E8B7uO7M4w.k.X9g7Y8r.T6s1Z.u9L.jP2pC6', 'reception@hotel.com', 'Reception Staff', (SELECT role_id FROM roles WHERE role_name='receptionist'));


-- Room Types
CREATE TABLE `room_types` (
  `room_type_id` INT AUTO_INCREMENT PRIMARY KEY,
  `type_name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `base_price_per_night` DECIMAL(10, 2) NOT NULL,
  `image_url` VARCHAR(255) -- Placeholder for image path
);

INSERT INTO `room_types` (`type_name`, `description`, `base_price_per_night`, `image_url`) VALUES
('Deluxe Room', 'Spacious room with a comfortable bed and a flat-screen TV.', 150.00, 'assets/img/hotel1.jpg'),
('Basic Room', 'Cozy room with a double bed and a flat-screen TV.', 80.00, 'assets/img/hotel2.jpg'),
('Suite Room', 'Luxurious room with a king-size bed and a living area.', 250.00, 'assets/img/hotel3.jpg'),
('Single Room', 'Compact and comfortable single occupancy room with modern amenities.', 60.00, 'assets/img/lobby1.jpeg');

-- Rooms
CREATE TABLE `rooms` (
  `room_id` INT AUTO_INCREMENT PRIMARY KEY,
  `room_number` VARCHAR(10) UNIQUE NOT NULL,
  `room_type_id` INT,
  -- FIX: Expanded ENUM to include all statuses from the application form.
  `status` ENUM('available', 'maintenance', 'cleaning', 'occupied_dirty', 'out_of_order') DEFAULT 'available',
  FOREIGN KEY (`room_type_id`) REFERENCES `room_types`(`room_type_id`) ON DELETE SET NULL
);

INSERT INTO `rooms` (`room_number`, `room_type_id`, `status`) VALUES
('101', (SELECT room_type_id from room_types where type_name='Deluxe Room'), 'available'),
('102', (SELECT room_type_id from room_types where type_name='Deluxe Room'), 'available'),
('201', (SELECT room_type_id from room_types where type_name='Basic Room'), 'available'),
('202', (SELECT room_type_id from room_types where type_name='Basic Room'), 'available'),
('301', (SELECT room_type_id from room_types where type_name='Suite Room'), 'available'),
('303', (SELECT room_type_id from room_types where type_name='Single Room'), 'available');


-- Hotel Services (master list)
CREATE TABLE `services` (
  `service_id` INT AUTO_INCREMENT PRIMARY KEY,
  `service_name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10, 2) NOT NULL,
  `category` VARCHAR(50) -- e.g., 'Room Service', 'Spa', 'Amenity'
);

INSERT INTO `services` (`service_name`, `description`, `price`, `category`) VALUES
('Room Cleaning', 'Daily room cleaning service.', 0.00, 'Housekeeping'),
('Laundry', 'Laundry and dry cleaning services.', 15.00, 'Amenity'),
('Spa Treatment - Full Body Massage', 'Relaxing full body massage.', 75.00, 'Spa'),
('Airport Pickup', 'Transportation from the airport to the hotel.', 50.00, 'Transport'),
('Gym Access', 'Access to state-of-the-art gym.', 20.00, 'Facility'),
('In-Room Dining Breakfast', 'Breakfast delivered to your room.', 25.00, 'Room Service');

-- Invoices
CREATE TABLE `invoices` (
  `invoice_pk` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_ref` VARCHAR(50) UNIQUE NOT NULL,
  `user_id` INT,
  `total_amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `due_date` DATE,
  `status` ENUM('pending', 'paid', 'partially_paid', 'overdue', 'cancelled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `notes` TEXT,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE SET NULL
);

-- Room Bookings
CREATE TABLE `bookings` (
  `booking_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `room_id` INT,
  `invoice_pk` INT,
  `check_in_date` DATE NOT NULL,
  `check_out_date` DATE NOT NULL,
  `num_guests` INT DEFAULT 1,
  `booking_status` ENUM('pending_confirmation', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show') DEFAULT 'pending_confirmation',
  `booking_amount` DECIMAL(10, 2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE SET NULL,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`room_id`) ON DELETE SET NULL,
  FOREIGN KEY (`invoice_pk`) REFERENCES `invoices`(`invoice_pk`) ON DELETE SET NULL
);

-- Booked Services
CREATE TABLE `booked_services` (
  `booked_service_id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `service_id` INT,
  `invoice_pk` INT,
  `booking_id` INT,
  `room_id` INT,
  `requested_datetime` DATETIME NOT NULL,
  `quantity` INT DEFAULT 1,
  `service_amount` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('requested', 'confirmed', 'in_progress', 'completed', 'cancelled') DEFAULT 'requested',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE SET NULL,
  FOREIGN KEY (`service_id`) REFERENCES `services`(`service_id`) ON DELETE CASCADE,
  FOREIGN KEY (`invoice_pk`) REFERENCES `invoices`(`invoice_pk`) ON DELETE SET NULL,
  FOREIGN KEY (`booking_id`) REFERENCES `bookings`(`booking_id`) ON DELETE SET NULL,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`room_id`) ON DELETE SET NULL
);

-- Payments
CREATE TABLE `payments` (
  `payment_id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_pk` INT,
  `user_id` INT,
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `amount` DECIMAL(10, 2) NOT NULL,
  `payment_method` VARCHAR(50),
  `transaction_ref` VARCHAR(100),
  `status` ENUM('completed', 'pending', 'failed', 'refunded') DEFAULT 'completed',
  FOREIGN KEY (`invoice_pk`) REFERENCES `invoices`(`invoice_pk`) ON DELETE SET NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE SET NULL
);