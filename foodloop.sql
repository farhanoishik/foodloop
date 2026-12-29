DROP DATABASE IF EXISTS foodloop;
CREATE DATABASE foodloop;
USE foodloop;

CREATE TABLE area (
    area_id    INT AUTO_INCREMENT PRIMARY KEY,
    area_name  VARCHAR(80) NOT NULL,
    city       VARCHAR(80) NOT NULL,
    UNIQUE (area_name, city)
) ENGINE=InnoDB;

CREATE TABLE users (
    user_id    INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(120) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    phone      VARCHAR(20)  NOT NULL,
    area_id    INT NOT NULL,
    role       ENUM('donor','receiver','volunteer') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (area_id) REFERENCES area(area_id)
) ENGINE=InnoDB;

CREATE TABLE donor (
    user_id           INT PRIMARY KEY,
    organization_name VARCHAR(120) NOT NULL,
    donor_type        ENUM('restaurant','hostel','event_organizer','others') NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE receiver (
    user_id           INT PRIMARY KEY,
    receiver_type     ENUM('ngo','individual') NOT NULL,
    organization_name VARCHAR(120) NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE volunteer (
    user_id      INT PRIMARY KEY,
    vehicle_type ENUM('none','bicycle','motorbike','car','van') NOT NULL DEFAULT 'none',
    availability ENUM('available','busy','offline') NOT NULL DEFAULT 'available',
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE food_listing (
    listing_id         INT AUTO_INCREMENT PRIMARY KEY,
    donor_id           INT NOT NULL,
    area_id            INT NOT NULL,
    food_type          VARCHAR(60) NOT NULL,
    description        VARCHAR(255) NULL,
    total_quantity     INT NOT NULL,
    remaining_quantity INT NOT NULL,
    pickup_start       DATETIME NOT NULL,
    pickup_end         DATETIME NOT NULL,
    expiry_time        DATETIME NOT NULL,
    status             ENUM('active','claimed','expired','cancelled') NOT NULL DEFAULT 'active',
    posted_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donor_id) REFERENCES donor(user_id),
    FOREIGN KEY (area_id)  REFERENCES area(area_id),
    CONSTRAINT chk_total_qty     CHECK (total_quantity > 0),
    CONSTRAINT chk_remaining_qty CHECK (remaining_quantity >= 0 AND remaining_quantity <= total_quantity),
    CONSTRAINT chk_pickup_window CHECK (pickup_start < pickup_end),
    CONSTRAINT chk_expiry_after_start CHECK (expiry_time > pickup_start),
    CONSTRAINT chk_pickup_end_before_expiry CHECK (pickup_end <= expiry_time),
    INDEX idx_search (area_id, food_type, expiry_time),
    INDEX idx_donor (donor_id)
) ENGINE=InnoDB;

CREATE TABLE claim (
    claim_id     INT AUTO_INCREMENT PRIMARY KEY,
    listing_id   INT NOT NULL,
    receiver_id  INT NOT NULL,
    quantity     INT NOT NULL,
    status       ENUM('requested','approved','picked_up','rejected','cancelled') NOT NULL DEFAULT 'requested',
    claim_reason VARCHAR(255) NULL,
    pickup_code  CHAR(6) NULL,
    claimed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id)  REFERENCES food_listing(listing_id),
    FOREIGN KEY (receiver_id) REFERENCES receiver(user_id),
    CONSTRAINT chk_claim_qty CHECK (quantity >= 1),
    INDEX idx_claim_listing (listing_id),
    INDEX idx_claim_receiver (receiver_id)
) ENGINE=InnoDB;

CREATE TABLE delivery_task (
    task_id       INT AUTO_INCREMENT PRIMARY KEY,
    claim_id      INT NOT NULL UNIQUE,
    volunteer_id  INT NULL,
    status        ENUM('open','accepted','picked_up','delivered') NOT NULL DEFAULT 'open',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at   DATETIME NULL,
    picked_up_at  DATETIME NULL,
    delivered_at  DATETIME NULL,
    FOREIGN KEY (claim_id)     REFERENCES claim(claim_id),
    FOREIGN KEY (volunteer_id) REFERENCES volunteer(user_id),
    INDEX idx_task_status (status)
) ENGINE=InnoDB;

CREATE TABLE rating (
    claim_id     INT NOT NULL PRIMARY KEY,
    receiver_id  INT NOT NULL,
    donor_id     INT NOT NULL,
    score        TINYINT NOT NULL,
    comment      VARCHAR(255) NULL,
    rated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (claim_id)    REFERENCES claim(claim_id),
    FOREIGN KEY (receiver_id) REFERENCES receiver(user_id),
    FOREIGN KEY (donor_id)    REFERENCES donor(user_id),
    CONSTRAINT chk_score CHECK (score BETWEEN 1 AND 5),
    INDEX idx_rating_donor (donor_id)
) ENGINE=InnoDB;

-- Sample data
INSERT INTO area (area_id, area_name, city) VALUES (1, 'Dhanmondi', 'Dhaka'), (2, 'Gulshan', 'Dhaka');

INSERT INTO users (user_id, name, email, password, phone, area_id, role) VALUES
(1, 'Campus Cafe', 'cafe@test.com', 'password123', '01711111111', 1, 'donor'),
(2, 'Helping Hands NGO', 'ngo@test.com', 'password123', '01822222222', 1, 'receiver'),
(3, 'Delivery Guy', 'volunteer@test.com', 'password123', '01933333333', 1, 'volunteer');

INSERT INTO donor (user_id, organization_name, donor_type) VALUES (1, 'Campus Cafe', 'restaurant');
INSERT INTO receiver (user_id, receiver_type, organization_name) VALUES (2, 'ngo', 'Helping Hands NGO');
INSERT INTO volunteer (user_id, vehicle_type, availability) VALUES (3, 'motorbike', 'available');

INSERT INTO food_listing (donor_id, area_id, food_type, description, total_quantity, remaining_quantity, pickup_start, pickup_end, expiry_time)
VALUES (1, 1, 'Rice and Curry', 'Freshly cooked', 50, 50,
        DATE_ADD(NOW(), INTERVAL 1 HOUR), DATE_ADD(NOW(), INTERVAL 3 HOUR), DATE_ADD(NOW(), INTERVAL 5 HOUR));
