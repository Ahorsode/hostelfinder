-- Additive migration for the SMS queue and secure website actions.
-- Back up the database first, then run this file once with the hostelfinder database selected.

ALTER TABLE users
    ADD COLUMN sms_promotional_opt_out BOOLEAN NOT NULL DEFAULT 0;

ALTER TABLE notification_outbox
    MODIFY status ENUM('simulated','queued','sending','sent','failed','unknown') NOT NULL DEFAULT 'simulated',
    ADD COLUMN message_type VARCHAR(32) NULL AFTER status,
    ADD COLUMN provider_message_id VARCHAR(100) NULL AFTER message_type,
    ADD COLUMN segment_count SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER provider_message_id,
    ADD COLUMN attempt_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER segment_count,
    ADD COLUMN idempotency_key VARCHAR(100) NULL AFTER attempt_count,
    ADD COLUMN next_attempt_at DATETIME NULL AFTER idempotency_key,
    ADD COLUMN locked_at DATETIME NULL AFTER next_attempt_at,
    ADD COLUMN last_attempt_at DATETIME NULL AFTER locked_at,
    ADD COLUMN sent_at DATETIME NULL AFTER last_attempt_at,
    ADD COLUMN last_error VARCHAR(500) NULL AFTER sent_at,
    ADD UNIQUE KEY uq_notification_outbox_idempotency (idempotency_key),
    ADD INDEX ix_notification_outbox_queue (channel, status, next_attempt_at, created_at),
    ADD INDEX ix_notification_outbox_rate (channel, last_attempt_at);

CREATE TABLE sms_action_tokens (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    token_hash  CHAR(64) NOT NULL UNIQUE,
    user_id     INT NOT NULL,
    booking_id  INT NULL,
    action      ENUM('booking_actions','promotional_opt_out','open_site') NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX ix_sms_action_tokens_owner (user_id, booking_id, action),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);
