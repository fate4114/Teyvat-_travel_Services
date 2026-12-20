DROP DATABASE IF EXISTS teyvat_travel;
CREATE DATABASE teyvat_travel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE teyvat_travel;

CREATE TABLE users (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role           ENUM('customer','director') NOT NULL DEFAULT 'customer',
    full_name      VARCHAR(100)  NOT NULL,
    email          VARCHAR(150)  NOT NULL,
    phone          VARCHAR(20)   NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at  DATETIME      NULL,
    CONSTRAINT uq_users_email UNIQUE (email)
) ENGINE=InnoDB;

CREATE TABLE packages (
    package_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nation         VARCHAR(30)   NOT NULL,
    title          VARCHAR(120)  NOT NULL,
    tagline        VARCHAR(160)  NULL,
    description    TEXT          NULL,
    inclusions     TEXT          NULL,
    duration_days  TINYINT UNSIGNED NOT NULL DEFAULT 5,
    price_per_pax  DECIMAL(10,2) NOT NULL,
    image_file     VARCHAR(100)  NULL,
    detail_page    VARCHAR(100)  NULL,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_packages_price CHECK (price_per_pax > 0),
    CONSTRAINT chk_packages_days  CHECK (duration_days BETWEEN 1 AND 60)
) ENGINE=InnoDB;

CREATE TABLE departures (
    departure_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    package_id     INT UNSIGNED  NOT NULL,
    departure_date DATE          NOT NULL,
    return_date    DATE          NOT NULL,
    total_slots    SMALLINT UNSIGNED NOT NULL,
    status         ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_departures_package FOREIGN KEY (package_id)
        REFERENCES packages(package_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT uq_departure UNIQUE (package_id, departure_date),
    CONSTRAINT chk_departure_dates CHECK (return_date >= departure_date),
    CONSTRAINT chk_departure_slots CHECK (total_slots BETWEEN 1 AND 500)
) ENGINE=InnoDB;

CREATE TABLE addons (
    addon_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(80)   NOT NULL,
    description    VARCHAR(200)  NULL,
    price          DECIMAL(10,2) NOT NULL,
    is_per_pax     TINYINT(1)    NOT NULL DEFAULT 1,
    is_active      TINYINT(1)    NOT NULL DEFAULT 1,
    CONSTRAINT chk_addons_price CHECK (price >= 0)
) ENGINE=InnoDB;

CREATE TABLE bookings (
    booking_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_no          VARCHAR(20)   NULL,
    user_id             INT UNSIGNED  NOT NULL,
    departure_id        INT UNSIGNED  NOT NULL,
    pax                 TINYINT UNSIGNED NOT NULL,
    payment_plan        ENUM('full','downpayment','installment') NOT NULL DEFAULT 'full',
    installment_months  TINYINT UNSIGNED NULL,
    subtotal            DECIMAL(12,2) NOT NULL,
    discount_amount     DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_amount        DECIMAL(12,2) NOT NULL,
    amount_due_now      DECIMAL(12,2) NOT NULL,
    amount_paid         DECIMAL(12,2) NOT NULL DEFAULT 0,
    payment_deadline    DATETIME      NOT NULL,
    booking_status      ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
    payment_status      ENUM('unpaid','partial','paid','refunded') NOT NULL DEFAULT 'unpaid',
    customer_notes      VARCHAR(500)  NULL,
    director_notes      VARCHAR(500)  NULL,
    created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_bookings_invoice UNIQUE (invoice_no),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_bookings_departure FOREIGN KEY (departure_id)
        REFERENCES departures(departure_id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_bookings_pax CHECK (pax BETWEEN 1 AND 20),
    CONSTRAINT chk_bookings_months CHECK (installment_months IS NULL OR installment_months BETWEEN 3 AND 6),
    INDEX idx_bookings_status (booking_status),
    INDEX idx_bookings_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE booking_items (
    item_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id     INT UNSIGNED  NOT NULL,
    item_type      ENUM('package','addon','discount') NOT NULL,
    addon_id       INT UNSIGNED  NULL,
    description    VARCHAR(160)  NOT NULL,
    quantity       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    unit_price     DECIMAL(12,2) NOT NULL,
    line_total     DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_items_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(booking_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_items_addon FOREIGN KEY (addon_id)
        REFERENCES addons(addon_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE passengers (
    passenger_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id       INT UNSIGNED  NOT NULL,
    full_name        VARCHAR(100)  NOT NULL,
    birth_date       DATE          NOT NULL,
    gender           ENUM('female','male','other','unspecified') NOT NULL DEFAULT 'unspecified',
    nationality      VARCHAR(50)   NULL,
    id_number        VARCHAR(30)   NULL,
    special_requests VARCHAR(255)  NULL,
    is_lead          TINYINT(1)    NOT NULL DEFAULT 0,
    updated_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_passengers_booking FOREIGN KEY (booking_id)
        REFERENCES bookings(booking_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Exclude cancelled bookings from occupied seats
CREATE VIEW v_departure_availability AS
SELECT d.departure_id,
       d.package_id,
       d.departure_date,
       d.return_date,
       d.total_slots,
       d.status,
       COALESCE(SUM(CASE WHEN b.booking_status <> 'cancelled' THEN b.pax END), 0) AS booked_slots,
       d.total_slots - COALESCE(SUM(CASE WHEN b.booking_status <> 'cancelled' THEN b.pax END), 0) AS slots_left
FROM departures d
LEFT JOIN bookings b ON b.departure_id = d.departure_id
GROUP BY d.departure_id, d.package_id, d.departure_date, d.return_date, d.total_slots, d.status;

CREATE TABLE IF NOT EXISTS inquiries (
    inquiry_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_key CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    nation VARCHAR(30) NULL,
    message VARCHAR(2000) NOT NULL,
    status ENUM('pending','resolved') NOT NULL DEFAULT 'pending',
    handled_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    CONSTRAINT fk_inquiry_director FOREIGN KEY (handled_by)
        REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_inquiry_queue (status, inquiry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
