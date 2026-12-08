SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS hiremind_db;
CREATE DATABASE hiremind_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hiremind_db;

-- -------------------------------------------------------------------------------------
-- 1. users — every account (superclass USER). 
-- -------------------------------------------------------------------------------------
CREATE TABLE users (
    user_id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    full_name       VARCHAR(100)    NOT NULL,
    email           VARCHAR(150)    NOT NULL,
    password_hash   VARCHAR(255)    NOT NULL,
    phone           VARCHAR(20)     NULL,
    role            VARCHAR(20)     NOT NULL,
    account_status  VARCHAR(20)     NOT NULL DEFAULT 'ACTIVE',
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_users PRIMARY KEY (user_id),
    CONSTRAINT uq_users_email UNIQUE (email),
    -- Target of the composite subtype FKs (D-011): lets a child row prove its user's role.
    CONSTRAINT uq_users_id_role UNIQUE (user_id, role),
    CONSTRAINT chk_users_email  CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT chk_users_role   CHECK (role IN ('FREELANCER', 'CLIENT', 'ADMIN', 'MANAGER')),
    CONSTRAINT chk_users_status CHECK (account_status IN ('ACTIVE', 'SUSPENDED'))
) ENGINE = InnoDB;

CREATE INDEX idx_users_role_status ON users (role, account_status);

-- -------------------------------------------------------------------------------------
-- 2. freelancers — FREELANCER subclass (EER mapping option 8A). 
-- user_role is a constant column: with the composite FK it guarantees the user really is a
-- FREELANCER, so the specialisation stays disjoint without a trigger.
-- -------------------------------------------------------------------------------------
CREATE TABLE freelancers (
    freelancer_id     INT UNSIGNED      NOT NULL,
    user_role         VARCHAR(20)       NOT NULL DEFAULT 'FREELANCER',
    headline          VARCHAR(150)      NOT NULL,
    bio               TEXT              NULL,
    hourly_rate       DECIMAL(8,2)      NOT NULL DEFAULT 0.00,
    experience_years  TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    country           VARCHAR(60)       NOT NULL,
    availability      VARCHAR(20)       NOT NULL DEFAULT 'AVAILABLE',
    CONSTRAINT pk_freelancers PRIMARY KEY (freelancer_id),
    CONSTRAINT fk_freelancers_users FOREIGN KEY (freelancer_id, user_role)
        REFERENCES users (user_id, role),
    CONSTRAINT chk_freelancers_role         CHECK (user_role = 'FREELANCER'),
    CONSTRAINT chk_freelancers_rate         CHECK (hourly_rate >= 0),
    CONSTRAINT chk_freelancers_experience   CHECK (experience_years BETWEEN 0 AND 50),
    CONSTRAINT chk_freelancers_availability CHECK (availability IN ('AVAILABLE', 'BUSY', 'UNAVAILABLE'))
) ENGINE = InnoDB;

CREATE INDEX idx_freelancers_user_role ON freelancers (freelancer_id, user_role);

-- -------------------------------------------------------------------------------------
-- 3. clients — CLIENT subclass (individual or organisation). 
-- -------------------------------------------------------------------------------------
CREATE TABLE clients (
    client_id          INT UNSIGNED  NOT NULL,
    user_role          VARCHAR(20)   NOT NULL DEFAULT 'CLIENT',
    client_type        VARCHAR(20)   NOT NULL DEFAULT 'INDIVIDUAL',
    organization_name  VARCHAR(150)  NULL,
    industry           VARCHAR(80)   NULL,
    website            VARCHAR(200)  NULL,
    country            VARCHAR(60)   NOT NULL,
    CONSTRAINT pk_clients PRIMARY KEY (client_id),
    CONSTRAINT fk_clients_users FOREIGN KEY (client_id, user_role)
        REFERENCES users (user_id, role),
    CONSTRAINT chk_clients_role CHECK (user_role = 'CLIENT'),
    CONSTRAINT chk_clients_type CHECK (client_type IN ('INDIVIDUAL', 'ORGANIZATION')),
    -- An organisation must give its name (assumption A5).
    CONSTRAINT chk_clients_org_name CHECK (
        client_type = 'INDIVIDUAL'
        OR (organization_name IS NOT NULL AND TRIM(organization_name) <> '')
    )
) ENGINE = InnoDB;

CREATE INDEX idx_clients_user_role ON clients (client_id, user_role);

-- -------------------------------------------------------------------------------------
-- 4. ai_categories — AI areas managed by admins. 
-- -------------------------------------------------------------------------------------
CREATE TABLE ai_categories (
    category_id    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    category_name  VARCHAR(80)   NOT NULL,
    description    VARCHAR(255)  NULL,
    CONSTRAINT pk_ai_categories PRIMARY KEY (category_id),
    CONSTRAINT uq_ai_categories_name UNIQUE (category_name)
) ENGINE = InnoDB;

-- -------------------------------------------------------------------------------------
-- 5. skills — skill catalogue. 
-- -------------------------------------------------------------------------------------
CREATE TABLE skills (
    skill_id     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    category_id  INT UNSIGNED  NOT NULL,
    skill_name   VARCHAR(80)   NOT NULL,
    CONSTRAINT pk_skills PRIMARY KEY (skill_id),
    CONSTRAINT uq_skills_name UNIQUE (skill_name),
    CONSTRAINT fk_skills_ai_categories FOREIGN KEY (category_id) REFERENCES ai_categories (category_id)
) ENGINE = InnoDB;

CREATE INDEX idx_skills_category ON skills (category_id);

-- -------------------------------------------------------------------------------------
-- 6. freelancer_skills — HAS_SKILL (M:N). 
-- -------------------------------------------------------------------------------------
CREATE TABLE freelancer_skills (
    freelancer_id     INT UNSIGNED      NOT NULL,
    skill_id          INT UNSIGNED      NOT NULL,
    proficiency       VARCHAR(20)       NOT NULL DEFAULT 'INTERMEDIATE',
    years_experience  TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    CONSTRAINT pk_freelancer_skills PRIMARY KEY (freelancer_id, skill_id),
    CONSTRAINT fk_freelancer_skills_freelancers FOREIGN KEY (freelancer_id) REFERENCES freelancers (freelancer_id),
    CONSTRAINT fk_freelancer_skills_skills      FOREIGN KEY (skill_id)      REFERENCES skills (skill_id),
    CONSTRAINT chk_freelancer_skills_proficiency CHECK (proficiency IN ('BEGINNER', 'INTERMEDIATE', 'EXPERT')),
    CONSTRAINT chk_freelancer_skills_years       CHECK (years_experience BETWEEN 0 AND 50)
) ENGINE = InnoDB;

CREATE INDEX idx_freelancer_skills_skill ON freelancer_skills (skill_id);

-- -------------------------------------------------------------------------------------
-- 7. ai_services — service catalogue.
-- -------------------------------------------------------------------------------------
CREATE TABLE ai_services (
    service_id    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    category_id   INT UNSIGNED  NOT NULL,
    service_name  VARCHAR(100)  NOT NULL,
    description   VARCHAR(255)  NULL,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    CONSTRAINT pk_ai_services PRIMARY KEY (service_id),
    CONSTRAINT uq_ai_services_name UNIQUE (service_name),
    CONSTRAINT fk_ai_services_ai_categories FOREIGN KEY (category_id) REFERENCES ai_categories (category_id),
    CONSTRAINT chk_ai_services_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB;

CREATE INDEX idx_ai_services_category ON ai_services (category_id);

-- -------------------------------------------------------------------------------------
-- 8. freelancer_services — OFFERS (M:N). 
-- -------------------------------------------------------------------------------------
CREATE TABLE freelancer_services (
    freelancer_id   INT UNSIGNED       NOT NULL,
    service_id      INT UNSIGNED       NOT NULL,
    starting_price  DECIMAL(12,2)      NOT NULL,
    delivery_days   SMALLINT UNSIGNED  NOT NULL,
    description     VARCHAR(255)       NULL,
    CONSTRAINT pk_freelancer_services PRIMARY KEY (freelancer_id, service_id),
    CONSTRAINT fk_freelancer_services_freelancers FOREIGN KEY (freelancer_id) REFERENCES freelancers (freelancer_id),
    CONSTRAINT fk_freelancer_services_ai_services FOREIGN KEY (service_id)    REFERENCES ai_services (service_id),
    CONSTRAINT chk_freelancer_services_price CHECK (starting_price > 0),
    CONSTRAINT chk_freelancer_services_days  CHECK (delivery_days > 0)
) ENGINE = InnoDB;

CREATE INDEX idx_freelancer_services_service ON freelancer_services (service_id);

-- -------------------------------------------------------------------------------------
-- 9. projects. 
-- The "deadline must be in the future" rule is checked in sp_create_project, because a
-- CHECK constraint may not call CURDATE() (it is not deterministic).
-- -------------------------------------------------------------------------------------
CREATE TABLE projects (
    project_id   INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    client_id    INT UNSIGNED   NOT NULL,
    service_id   INT UNSIGNED   NOT NULL,
    title        VARCHAR(150)   NOT NULL,
    description  TEXT           NOT NULL,
    budget       DECIMAL(12,2)  NOT NULL,
    deadline     DATE           NOT NULL,
    status       VARCHAR(20)    NOT NULL DEFAULT 'OPEN',
    posted_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_projects PRIMARY KEY (project_id),
    CONSTRAINT fk_projects_clients     FOREIGN KEY (client_id)  REFERENCES clients (client_id),
    CONSTRAINT fk_projects_ai_services FOREIGN KEY (service_id) REFERENCES ai_services (service_id),
    CONSTRAINT chk_projects_budget   CHECK (budget > 0),
    CONSTRAINT chk_projects_deadline CHECK (deadline >= DATE(posted_at)),
    CONSTRAINT chk_projects_status   CHECK (status IN ('OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'))
) ENGINE = InnoDB;

CREATE INDEX idx_projects_client          ON projects (client_id);
CREATE INDEX idx_projects_service         ON projects (service_id);
CREATE INDEX idx_projects_status_deadline ON projects (status, deadline);

-- -------------------------------------------------------------------------------------
-- 10. project_skills — REQUIRES_SKILL (M:N). 
-- -------------------------------------------------------------------------------------
CREATE TABLE project_skills (
    project_id  INT UNSIGNED  NOT NULL,
    skill_id    INT UNSIGNED  NOT NULL,
    CONSTRAINT pk_project_skills PRIMARY KEY (project_id, skill_id),
    CONSTRAINT fk_project_skills_projects FOREIGN KEY (project_id) REFERENCES projects (project_id) ON DELETE CASCADE,
    CONSTRAINT fk_project_skills_skills   FOREIGN KEY (skill_id)   REFERENCES skills (skill_id)
) ENGINE = InnoDB;

CREATE INDEX idx_project_skills_skill ON project_skills (skill_id);

-- -------------------------------------------------------------------------------------
-- 11. project_requirements — weak entity, key = (owner key, partial key). 
-- -------------------------------------------------------------------------------------
CREATE TABLE project_requirements (
    project_id        INT UNSIGNED      NOT NULL,
    req_no            TINYINT UNSIGNED  NOT NULL,
    requirement_text  VARCHAR(255)      NOT NULL,
    is_mandatory      TINYINT(1)        NOT NULL DEFAULT 1,
    CONSTRAINT pk_project_requirements PRIMARY KEY (project_id, req_no),
    CONSTRAINT fk_project_requirements_projects FOREIGN KEY (project_id) REFERENCES projects (project_id) ON DELETE CASCADE,
    CONSTRAINT chk_project_requirements_no        CHECK (req_no > 0),
    CONSTRAINT chk_project_requirements_mandatory CHECK (is_mandatory IN (0, 1))
) ENGINE = InnoDB;

-- -------------------------------------------------------------------------------------
-- 12. proposals. 
-- -------------------------------------------------------------------------------------
CREATE TABLE proposals (
    proposal_id     INT UNSIGNED       NOT NULL AUTO_INCREMENT,
    project_id      INT UNSIGNED       NOT NULL,
    freelancer_id   INT UNSIGNED       NOT NULL,
    bid_amount      DECIMAL(12,2)      NOT NULL,
    estimated_days  SMALLINT UNSIGNED  NOT NULL,
    cover_letter    TEXT               NOT NULL,
    status          VARCHAR(20)        NOT NULL DEFAULT 'PENDING',
    submitted_at    DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_proposals PRIMARY KEY (proposal_id),
    -- One proposal per freelancer per project (assumption A10).
    CONSTRAINT uq_proposals_project_freelancer UNIQUE (project_id, freelancer_id),
    CONSTRAINT fk_proposals_projects    FOREIGN KEY (project_id)    REFERENCES projects (project_id),
    CONSTRAINT fk_proposals_freelancers FOREIGN KEY (freelancer_id) REFERENCES freelancers (freelancer_id),
    CONSTRAINT chk_proposals_bid    CHECK (bid_amount > 0),
    CONSTRAINT chk_proposals_days   CHECK (estimated_days > 0),
    CONSTRAINT chk_proposals_status CHECK (status IN ('PENDING', 'ACCEPTED', 'REJECTED', 'WITHDRAWN'))
) ENGINE = InnoDB;

CREATE INDEX idx_proposals_freelancer_status ON proposals (freelancer_id, status);

-- -------------------------------------------------------------------------------------
-- 13. assignments — the contract created from an accepted proposal (1:1). 
-- amount_paid / payment_status are controlled redundancy: written only by
-- sp_refresh_assignment_balance (called by the payment triggers).
-- -------------------------------------------------------------------------------------
CREATE TABLE assignments (
    assignment_id     INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    proposal_id       INT UNSIGNED      NOT NULL,
    agreed_amount     DECIMAL(12,2)     NOT NULL,
    start_date        DATE              NOT NULL,
    due_date          DATE              NOT NULL,
    completed_at      DATETIME          NULL,
    status            VARCHAR(20)       NOT NULL DEFAULT 'ACTIVE',
    progress_percent  TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    amount_paid       DECIMAL(12,2)     NOT NULL DEFAULT 0.00,
    payment_status    VARCHAR(20)       NOT NULL DEFAULT 'UNPAID',
    CONSTRAINT pk_assignments PRIMARY KEY (assignment_id),
    CONSTRAINT uq_assignments_proposal UNIQUE (proposal_id),
    CONSTRAINT fk_assignments_proposals FOREIGN KEY (proposal_id) REFERENCES proposals (proposal_id),
    CONSTRAINT chk_assignments_amount    CHECK (agreed_amount > 0),
    CONSTRAINT chk_assignments_dates     CHECK (due_date >= start_date),
    -- completed_at is set if, and only if, the assignment is COMPLETED.
    CONSTRAINT chk_assignments_completed CHECK (
        (status = 'COMPLETED' AND completed_at IS NOT NULL)
        OR (status <> 'COMPLETED' AND completed_at IS NULL)
    ),
    CONSTRAINT chk_assignments_status    CHECK (status IN ('ACTIVE', 'SUBMITTED', 'COMPLETED', 'CANCELLED')),
    CONSTRAINT chk_assignments_progress  CHECK (progress_percent BETWEEN 0 AND 100),
    CONSTRAINT chk_assignments_paid      CHECK (amount_paid >= 0 AND amount_paid <= agreed_amount),
    CONSTRAINT chk_assignments_payment_status CHECK (payment_status IN ('UNPAID', 'PARTIAL', 'PAID'))
) ENGINE = InnoDB;

CREATE INDEX idx_assignments_status ON assignments (status);

-- -------------------------------------------------------------------------------------
-- 14. payments — simulated payments; platform_fee is set by trg_payments_bi. 
-- -------------------------------------------------------------------------------------
CREATE TABLE payments (
    payment_id       INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    assignment_id    INT UNSIGNED   NOT NULL,
    amount           DECIMAL(12,2)  NOT NULL,
    platform_fee     DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    payment_method   VARCHAR(20)    NOT NULL,
    payment_status   VARCHAR(20)    NOT NULL DEFAULT 'COMPLETED',
    transaction_ref  VARCHAR(40)    NOT NULL,
    paid_at          DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_payments PRIMARY KEY (payment_id),
    CONSTRAINT uq_payments_transaction_ref UNIQUE (transaction_ref),
    CONSTRAINT fk_payments_assignments FOREIGN KEY (assignment_id) REFERENCES assignments (assignment_id),
    CONSTRAINT chk_payments_amount CHECK (amount > 0),
    CONSTRAINT chk_payments_fee    CHECK (platform_fee >= 0 AND platform_fee < amount),
    CONSTRAINT chk_payments_method CHECK (payment_method IN ('CARD', 'BANK_TRANSFER', 'PAYPAL', 'WALLET')),
    CONSTRAINT chk_payments_status CHECK (payment_status IN ('PENDING', 'COMPLETED', 'FAILED', 'REFUNDED'))
) ENGINE = InnoDB;

CREATE INDEX idx_payments_assignment ON payments (assignment_id);
CREATE INDEX idx_payments_paid_at    ON payments (paid_at);
CREATE INDEX idx_payments_status     ON payments (payment_status);

-- -------------------------------------------------------------------------------------
-- 15. reviews — one per direction per assignment. 
-- reviewer_role CLIENT = client rates the freelancer; FREELANCER = freelancer rates the client.
-- -------------------------------------------------------------------------------------
CREATE TABLE reviews (
    review_id      INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    assignment_id  INT UNSIGNED      NOT NULL,
    reviewer_role  VARCHAR(20)       NOT NULL,
    rating         TINYINT UNSIGNED  NOT NULL,
    comment        VARCHAR(500)      NULL,
    created_at     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_reviews PRIMARY KEY (review_id),
    CONSTRAINT uq_reviews_assignment_role UNIQUE (assignment_id, reviewer_role),
    CONSTRAINT fk_reviews_assignments FOREIGN KEY (assignment_id) REFERENCES assignments (assignment_id),
    CONSTRAINT chk_reviews_role   CHECK (reviewer_role IN ('CLIENT', 'FREELANCER')),
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE = InnoDB;

-- -------------------------------------------------------------------------------------
-- 16. disputes. 
-- -------------------------------------------------------------------------------------
CREATE TABLE disputes (
    dispute_id     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    assignment_id  INT UNSIGNED  NOT NULL,
    raised_by      INT UNSIGNED  NOT NULL,
    reason         VARCHAR(20)   NOT NULL,
    description    TEXT          NOT NULL,
    status         VARCHAR(20)   NOT NULL DEFAULT 'OPEN',
    resolution     TEXT          NULL,
    resolved_by    INT UNSIGNED  NULL,
    raised_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at    DATETIME      NULL,
    CONSTRAINT pk_disputes PRIMARY KEY (dispute_id),
    CONSTRAINT fk_disputes_assignments FOREIGN KEY (assignment_id) REFERENCES assignments (assignment_id),
    CONSTRAINT fk_disputes_raised_by   FOREIGN KEY (raised_by)     REFERENCES users (user_id),
    CONSTRAINT fk_disputes_resolved_by FOREIGN KEY (resolved_by)   REFERENCES users (user_id),
    CONSTRAINT chk_disputes_reason CHECK (reason IN ('PAYMENT', 'QUALITY', 'DEADLINE', 'COMMUNICATION', 'OTHER')),
    CONSTRAINT chk_disputes_status CHECK (status IN ('OPEN', 'UNDER_REVIEW', 'RESOLVED', 'REJECTED')),
    -- A closed dispute must say what was decided, by whom and when.
    CONSTRAINT chk_disputes_resolution CHECK (
        status IN ('OPEN', 'UNDER_REVIEW')
        OR (resolution IS NOT NULL AND resolved_by IS NOT NULL AND resolved_at IS NOT NULL)
    )
) ENGINE = InnoDB;

CREATE INDEX idx_disputes_assignment  ON disputes (assignment_id);
CREATE INDEX idx_disputes_raised_by   ON disputes (raised_by);
CREATE INDEX idx_disputes_resolved_by ON disputes (resolved_by);
CREATE INDEX idx_disputes_status      ON disputes (status);

-- -------------------------------------------------------------------------------------
-- 17. project_status_log — audit trail, written only by trg_projects_au. 
-- -------------------------------------------------------------------------------------
CREATE TABLE project_status_log (
    log_id      INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    project_id  INT UNSIGNED  NOT NULL,
    old_status  VARCHAR(20)   NOT NULL,
    new_status  VARCHAR(20)   NOT NULL,
    changed_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_project_status_log PRIMARY KEY (log_id),
    CONSTRAINT fk_project_status_log_projects FOREIGN KEY (project_id) REFERENCES projects (project_id)
) ENGINE = InnoDB;

CREATE INDEX idx_project_status_log_project ON project_status_log (project_id, changed_at);


SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
USE hiremind_db;

DROP FUNCTION IF EXISTS fn_platform_fee;
DROP FUNCTION IF EXISTS fn_freelancer_rating;
DROP FUNCTION IF EXISTS fn_skill_match_percent;

DELIMITER $$

-- -------------------------------------------------------------------------------------
-- fn_platform_fee(amount, agreed_amount) → platform fee for one payment.
-- The tier is chosen by the contract value (agreed amount), not by the single payment,
-- so a client who pays in parts pays the same total fee as one who pays at once (D-013).
--   agreed ≤ 1,000 → 10%   ·   agreed ≤ 5,000 → 8%   ·   above → 5%
-- -------------------------------------------------------------------------------------
CREATE FUNCTION fn_platform_fee(p_amount DECIMAL(12,2), p_agreed_amount DECIMAL(12,2))
RETURNS DECIMAL(12,2)
DETERMINISTIC
NO SQL
BEGIN
    DECLARE v_rate DECIMAL(4,2);

    IF p_amount IS NULL OR p_amount <= 0 OR p_agreed_amount IS NULL OR p_agreed_amount <= 0 THEN
        RETURN 0.00;
    END IF;

    SET v_rate = CASE
        WHEN p_agreed_amount <= 1000 THEN 0.10
        WHEN p_agreed_amount <= 5000 THEN 0.08
        ELSE 0.05
    END;

    RETURN ROUND(p_amount * v_rate, 2);
END$$

-- -------------------------------------------------------------------------------------
-- fn_freelancer_rating(freelancer_id) → average stars clients gave this freelancer,
-- or NULL when there are no reviews yet. Ratings are never stored (keeps 3NF).
-- Path: reviews → assignments → proposals (freelancer).
-- -------------------------------------------------------------------------------------
CREATE FUNCTION fn_freelancer_rating(p_freelancer_id INT UNSIGNED)
RETURNS DECIMAL(3,2)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_rating DECIMAL(3,2);

    SELECT ROUND(AVG(r.rating), 2)
      INTO v_rating
      FROM reviews r
      JOIN assignments a ON a.assignment_id = r.assignment_id
      JOIN proposals  pr ON pr.proposal_id  = a.proposal_id
     WHERE pr.freelancer_id = p_freelancer_id
       AND r.reviewer_role = 'CLIENT';

    RETURN v_rating;
END$$

-- -------------------------------------------------------------------------------------
-- fn_skill_match_percent(freelancer_id, project_id) → % of the project's required skills
-- that the freelancer has. A project with no required skills matches everyone (100).
-- -------------------------------------------------------------------------------------
CREATE FUNCTION fn_skill_match_percent(p_freelancer_id INT UNSIGNED, p_project_id INT UNSIGNED)
RETURNS DECIMAL(5,2)
NOT DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE v_required INT DEFAULT 0;
    DECLARE v_matched  INT DEFAULT 0;

    SELECT COUNT(*) INTO v_required
      FROM project_skills
     WHERE project_id = p_project_id;

    IF v_required = 0 THEN
        RETURN 100.00;
    END IF;

    SELECT COUNT(*) INTO v_matched
      FROM project_skills ps
      JOIN freelancer_skills fs ON fs.skill_id = ps.skill_id
     WHERE ps.project_id = p_project_id
       AND fs.freelancer_id = p_freelancer_id;

    RETURN ROUND(v_matched * 100 / v_required, 2);
END$$

DELIMITER ;


SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
USE hiremind_db;

DROP PROCEDURE IF EXISTS sp_refresh_assignment_balance;
DROP PROCEDURE IF EXISTS sp_create_project;
DROP PROCEDURE IF EXISTS sp_accept_proposal;
DROP PROCEDURE IF EXISTS sp_complete_assignment;
DROP PROCEDURE IF EXISTS sp_find_freelancers_by_skills;
DROP PROCEDURE IF EXISTS sp_revenue_report;

DELIMITER $$

-- -------------------------------------------------------------------------------------
-- sp_refresh_assignment_balance(assignment_id) — helper, created first because the
-- payment triggers call it. The ONLY code that writes assignments.amount_paid and
-- assignments.payment_status (controlled redundancy). Only COMPLETED payments count.
-- No transaction and no result set, so it is allowed inside a trigger.
-- -------------------------------------------------------------------------------------
CREATE PROCEDURE sp_refresh_assignment_balance(IN p_assignment_id INT UNSIGNED)
BEGIN
    DECLARE v_paid   DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_agreed DECIMAL(12,2);

    SELECT COALESCE(SUM(amount), 0.00) INTO v_paid
      FROM payments
     WHERE assignment_id = p_assignment_id
       AND payment_status = 'COMPLETED';

    SELECT agreed_amount INTO v_agreed
      FROM assignments
     WHERE assignment_id = p_assignment_id;

    -- If v_paid exceeds the agreed amount, chk_assignments_paid rejects this update:
    -- the CHECK is the last line of defence against overpayment.
    UPDATE assignments
       SET amount_paid    = v_paid,
           payment_status = CASE
                                WHEN v_paid = 0 THEN 'UNPAID'
                                WHEN v_paid >= v_agreed THEN 'PAID'
                                ELSE 'PARTIAL'
                            END
     WHERE assignment_id = p_assignment_id;
END$$

-- -------------------------------------------------------------------------------------
-- sp_create_project(...) — validates and inserts a project and its required skills.
-- No transaction inside: PHP wraps this CALL and the requirement INSERTs in ONE transaction
-- (a START TRANSACTION here would silently commit PHP's transaction).
-- p_skill_ids_csv: comma-separated skill IDs, e.g. '8,11,16'; unknown IDs are ignored.
-- -------------------------------------------------------------------------------------
CREATE PROCEDURE sp_create_project(
    IN  p_client_id      INT UNSIGNED,
    IN  p_title          VARCHAR(150),
    IN  p_description    TEXT,
    IN  p_service_id     INT UNSIGNED,
    IN  p_budget         DECIMAL(12,2),
    IN  p_deadline       DATE,
    IN  p_skill_ids_csv  VARCHAR(500),
    OUT p_project_id     INT UNSIGNED
)
BEGIN
    IF NOT EXISTS (SELECT 1
                     FROM clients c
                     JOIN users u ON u.user_id = c.client_id
                    WHERE c.client_id = p_client_id
                      AND u.account_status = 'ACTIVE') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Your client account is not active.';
    END IF;

    IF p_title IS NULL OR TRIM(p_title) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Please enter a project title.';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM ai_services WHERE service_id = p_service_id AND is_active = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Please choose an active AI service.';
    END IF;

    IF p_budget IS NULL OR p_budget <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Budget must be greater than zero.';
    END IF;

    IF p_deadline IS NULL OR p_deadline <= CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The deadline must be a future date.';
    END IF;

    INSERT INTO projects (client_id, service_id, title, description, budget, deadline)
    VALUES (p_client_id, p_service_id, TRIM(p_title), p_description, p_budget, p_deadline);

    SET p_project_id = LAST_INSERT_ID();

    -- FIND_IN_SET turns the CSV list into rows without dynamic SQL.
    INSERT INTO project_skills (project_id, skill_id)
    SELECT p_project_id, s.skill_id
      FROM skills s
     WHERE FIND_IN_SET(s.skill_id, REPLACE(COALESCE(p_skill_ids_csv, ''), ' ', '')) > 0;
END$$

-- -------------------------------------------------------------------------------------
-- sp_accept_proposal(...) — the client chooses a freelancer.
-- Own transaction; the project row is locked (FOR UPDATE) so two clicks cannot accept two
-- proposals. The INSERT fires trg_assignments_ai, which updates project and proposals.
-- -------------------------------------------------------------------------------------
CREATE PROCEDURE sp_accept_proposal(
    IN p_proposal_id    INT UNSIGNED,
    IN p_client_id      INT UNSIGNED,
    IN p_start_date     DATE,
    IN p_due_date       DATE,
    IN p_agreed_amount  DECIMAL(12,2)
)
BEGIN
    DECLARE v_project_id      INT UNSIGNED;
    DECLARE v_owner_id        INT UNSIGNED;
    DECLARE v_proposal_status VARCHAR(20);
    DECLARE v_project_status  VARCHAR(20);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_start_date = COALESCE(p_start_date, CURDATE());

    START TRANSACTION;

    SELECT pr.project_id, pr.status, p.client_id, p.status
      INTO v_project_id, v_proposal_status, v_owner_id, v_project_status
      FROM proposals pr
      JOIN projects  p ON p.project_id = pr.project_id
     WHERE pr.proposal_id = p_proposal_id
       FOR UPDATE;

    IF v_project_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposal not found.';
    END IF;
    IF v_owner_id <> p_client_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'You can only accept proposals on your own projects.';
    END IF;
    IF v_proposal_status <> 'PENDING' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only pending proposals can be accepted.';
    END IF;
    IF v_project_status <> 'OPEN' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This project is no longer open.';
    END IF;
    IF p_agreed_amount IS NULL OR p_agreed_amount <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The agreed amount must be greater than zero.';
    END IF;
    IF p_due_date IS NULL OR p_due_date < p_start_date THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The due date must be on or after the start date.';
    END IF;

    INSERT INTO assignments (proposal_id, agreed_amount, start_date, due_date)
    VALUES (p_proposal_id, p_agreed_amount, p_start_date, p_due_date);

    COMMIT;
END$$

-- -------------------------------------------------------------------------------------
-- sp_complete_assignment(assignment_id, client_id) — the client approves delivered work.
-- Only SUBMITTED work can be completed (D-016). trg_assignments_au then completes the project.
-- -------------------------------------------------------------------------------------
CREATE PROCEDURE sp_complete_assignment(
    IN p_assignment_id INT UNSIGNED,
    IN p_client_id     INT UNSIGNED
)
BEGIN
    DECLARE v_owner_id INT UNSIGNED;
    DECLARE v_status   VARCHAR(20);

    SELECT p.client_id, a.status
      INTO v_owner_id, v_status
      FROM assignments a
      JOIN proposals pr ON pr.proposal_id = a.proposal_id
      JOIN projects  p  ON p.project_id   = pr.project_id
     WHERE a.assignment_id = p_assignment_id;

    IF v_owner_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Assignment not found.';
    END IF;
    IF v_owner_id <> p_client_id THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'You can only complete your own assignments.';
    END IF;
    IF v_status <> 'SUBMITTED' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only submitted work can be completed. Ask the freelancer to submit it first.';
    END IF;

    UPDATE assignments
       SET status = 'COMPLETED',
           progress_percent = 100,
           completed_at = NOW()
     WHERE assignment_id = p_assignment_id;
END$$

-- -------------------------------------------------------------------------------------
-- sp_find_freelancers_by_skills(project_id) → result set of up to 10 suggested freelancers,
-- ranked by skill match, then rating (freelancers without ratings come last).
-- -------------------------------------------------------------------------------------
CREATE PROCEDURE sp_find_freelancers_by_skills(IN p_project_id INT UNSIGNED)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM projects WHERE project_id = p_project_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Project not found.';
    END IF;

    SELECT f.freelancer_id,
           u.full_name,
           f.headline,
           f.hourly_rate,
           f.availability,
           fn_skill_match_percent(f.freelancer_id, p_project_id) AS match_percent,
           fn_freelancer_rating(f.freelancer_id)                 AS rating,
           EXISTS (SELECT 1
                     FROM proposals pr
                    WHERE pr.project_id = p_project_id
                      AND pr.freelancer_id = f.freelancer_id
                      AND pr.status <> 'WITHDRAWN')              AS has_proposed
      FROM freelancers f
      JOIN users u ON u.user_id = f.freelancer_id
     WHERE u.account_status = 'ACTIVE'
       AND fn_skill_match_percent(f.freelancer_id, p_project_id) > 0
     ORDER BY match_percent DESC, rating DESC, u.full_name   -- NULL ratings sort last in DESC order
     LIMIT 10;
END$$

-- -------------------------------------------------------------------------------------
-- sp_revenue_report(from_date, to_date) → one row per month of COMPLETED payments.
-- NULL dates default to the last 12 months up to today.
-- -------------------------------------------------------------------------------------
CREATE PROCEDURE sp_revenue_report(IN p_from_date DATE, IN p_to_date DATE)
BEGIN
    SET p_to_date   = COALESCE(p_to_date, CURDATE());
    SET p_from_date = COALESCE(p_from_date, p_to_date - INTERVAL 12 MONTH);

    IF p_from_date > p_to_date THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The start date must be before the end date.';
    END IF;

    SELECT DATE_FORMAT(paid_at, '%Y-%m')   AS month,
           COUNT(*)                        AS payment_count,
           SUM(amount)                     AS gross_volume,
           SUM(platform_fee)               AS platform_revenue,
           SUM(amount - platform_fee)      AS freelancer_earnings
      FROM payments
     WHERE payment_status = 'COMPLETED'
       AND paid_at >= p_from_date
       AND paid_at <  p_to_date + INTERVAL 1 DAY
     GROUP BY DATE_FORMAT(paid_at, '%Y-%m')
     ORDER BY month;
END$$

DELIMITER ;


SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
USE hiremind_db;

DROP TRIGGER IF EXISTS trg_proposals_bi;
DROP TRIGGER IF EXISTS trg_assignments_ai;
DROP TRIGGER IF EXISTS trg_assignments_au;
DROP TRIGGER IF EXISTS trg_payments_bi;
DROP TRIGGER IF EXISTS trg_payments_ai;
DROP TRIGGER IF EXISTS trg_payments_au;
DROP TRIGGER IF EXISTS trg_reviews_bi;
DROP TRIGGER IF EXISTS trg_projects_bu;
DROP TRIGGER IF EXISTS trg_projects_au;

DELIMITER $$

-- -------------------------------------------------------------------------------------
-- 1. trg_proposals_bi — a proposal is only accepted for an OPEN project before its deadline,
--    and only from an ACTIVE freelancer. New proposals always start as PENDING.
--    The deadline is compared with the submission date (D-028), so historical seed rows
--    are judged by the date they were sent.
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_proposals_bi
BEFORE INSERT ON proposals
FOR EACH ROW
BEGIN
    DECLARE v_project_status VARCHAR(20);
    DECLARE v_deadline       DATE;
    DECLARE v_account_status VARCHAR(20);

    SELECT status, deadline INTO v_project_status, v_deadline
      FROM projects WHERE project_id = NEW.project_id;

    SELECT account_status INTO v_account_status
      FROM users WHERE user_id = NEW.freelancer_id;

    SET NEW.submitted_at = COALESCE(NEW.submitted_at, NOW());
    SET NEW.status = 'PENDING';

    IF v_project_status <> 'OPEN' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Proposals can only be sent to open projects.';
    END IF;
    IF v_deadline < DATE(NEW.submitted_at) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The deadline for this project has passed.';
    END IF;
    IF v_account_status <> 'ACTIVE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Your account is suspended, so you cannot send proposals.';
    END IF;
END$$

-- -------------------------------------------------------------------------------------
-- 2. trg_assignments_ai — accepting a proposal (new assignment) moves the project to
--    IN_PROGRESS, marks this proposal ACCEPTED and rejects the other pending proposals.
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_assignments_ai
AFTER INSERT ON assignments
FOR EACH ROW
BEGIN
    DECLARE v_project_id INT UNSIGNED;

    SELECT project_id INTO v_project_id
      FROM proposals WHERE proposal_id = NEW.proposal_id;

    UPDATE projects  SET status = 'IN_PROGRESS' WHERE project_id = v_project_id;
    UPDATE proposals SET status = 'ACCEPTED'    WHERE proposal_id = NEW.proposal_id;
    UPDATE proposals SET status = 'REJECTED'
     WHERE project_id = v_project_id
       AND status = 'PENDING'
       AND proposal_id <> NEW.proposal_id;
END$$

-- -------------------------------------------------------------------------------------
-- 3. trg_assignments_au — keeps the project status in step with its assignment (D-015):
--    COMPLETED → project COMPLETED; CANCELLED → project CANCELLED.
--    Fires on every assignment update (e.g. balance refresh) but acts only on a status change.
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_assignments_au
AFTER UPDATE ON assignments
FOR EACH ROW
BEGIN
    DECLARE v_project_id INT UNSIGNED;

    IF NEW.status <> OLD.status AND NEW.status IN ('COMPLETED', 'CANCELLED') THEN
        -- Look the project up first and update `projects` on its own. A multi-table
        -- UPDATE projects JOIN proposals would keep `proposals` in use, and then
        -- trg_projects_au could not reject pending proposals (error 1442).
        SELECT project_id INTO v_project_id
          FROM proposals WHERE proposal_id = NEW.proposal_id;

        UPDATE projects SET status = NEW.status WHERE project_id = v_project_id;
    END IF;
END$$

-- -------------------------------------------------------------------------------------
-- 4. trg_payments_bi — no payments on cancelled assignments; a COMPLETED payment may not
--    push the total above the agreed amount; the platform fee is calculated here, once.
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_payments_bi
BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
    DECLARE v_agreed DECIMAL(12,2);
    DECLARE v_paid   DECIMAL(12,2);
    DECLARE v_status VARCHAR(20);
    DECLARE v_msg    VARCHAR(255);

    SELECT agreed_amount, amount_paid, status
      INTO v_agreed, v_paid, v_status
      FROM assignments WHERE assignment_id = NEW.assignment_id;

    IF v_status = 'CANCELLED' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payments cannot be made on a cancelled assignment.';
    END IF;

    IF NEW.payment_status = 'COMPLETED' AND v_paid + NEW.amount > v_agreed THEN
        SET v_msg = CONCAT('This payment exceeds the outstanding balance of $', FORMAT(v_agreed - v_paid, 2), '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET NEW.platform_fee = fn_platform_fee(NEW.amount, v_agreed);
END$$

-- -------------------------------------------------------------------------------------
-- 5. trg_payments_ai — recalculate the assignment's paid amount and payment status.
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_payments_ai
AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    CALL sp_refresh_assignment_balance(NEW.assignment_id);
END$$

-- -------------------------------------------------------------------------------------
-- 6. trg_payments_au — same recalculation when an admin changes a payment
--    (e.g. COMPLETED → REFUNDED lowers the balance).
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_payments_au
AFTER UPDATE ON payments
FOR EACH ROW
BEGIN
    IF NEW.payment_status <> OLD.payment_status OR NEW.amount <> OLD.amount THEN
        CALL sp_refresh_assignment_balance(NEW.assignment_id);
    END IF;
END$$

-- -------------------------------------------------------------------------------------
-- 7. trg_reviews_bi — reviews only after the assignment is COMPLETED (assumption A18).
--    "One review per direction" is the UNIQUE constraint uq_reviews_assignment_role.
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_reviews_bi
BEFORE INSERT ON reviews
FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(20);

    SELECT status INTO v_status
      FROM assignments WHERE assignment_id = NEW.assignment_id;

    IF v_status IS NULL OR v_status <> 'COMPLETED' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reviews can only be written after the assignment is completed.';
    END IF;
END$$

-- -------------------------------------------------------------------------------------
-- 8. trg_projects_bu — only valid status changes (D-014):
--    OPEN → IN_PROGRESS | CANCELLED,  IN_PROGRESS → COMPLETED | CANCELLED.
--    COMPLETED and CANCELLED are final.
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_projects_bu
BEFORE UPDATE ON projects
FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(255);

    IF NEW.status <> OLD.status AND NOT (
           (OLD.status = 'OPEN'        AND NEW.status IN ('IN_PROGRESS', 'CANCELLED'))
        OR (OLD.status = 'IN_PROGRESS' AND NEW.status IN ('COMPLETED', 'CANCELLED'))
    ) THEN
        SET v_msg = CONCAT('Invalid project status change from ', OLD.status, ' to ', NEW.status, '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
END$$

-- -------------------------------------------------------------------------------------
-- 9. trg_projects_au — audit trail of every status change; when a project is cancelled,
--    its still-pending proposals are rejected so freelancers are not left waiting (D-026).
-- -------------------------------------------------------------------------------------
CREATE TRIGGER trg_projects_au
AFTER UPDATE ON projects
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO project_status_log (project_id, old_status, new_status)
        VALUES (NEW.project_id, OLD.status, NEW.status);

        IF NEW.status = 'CANCELLED' THEN
            UPDATE proposals SET status = 'REJECTED'
             WHERE project_id = NEW.project_id AND status = 'PENDING';
        END IF;
    END IF;
END$$

DELIMITER ;


SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
USE hiremind_db;

-- -------------------------------------------------------------------------------------
-- vw_open_projects — OPEN projects whose deadline has not passed (freelancer browse page).
-- -------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_open_projects AS
SELECT p.project_id,
       p.title,
       p.description,
       p.budget,
       p.deadline,
       DATEDIFF(p.deadline, CURDATE())                AS days_left,
       p.posted_at,
       p.client_id,
       COALESCE(c.organization_name, u.full_name)     AS client_name,
       p.service_id,
       s.service_name,
       s.category_id,
       cat.category_name,
       (SELECT GROUP_CONCAT(sk.skill_name ORDER BY sk.skill_name SEPARATOR ', ')
          FROM project_skills ps JOIN skills sk ON sk.skill_id = ps.skill_id
         WHERE ps.project_id = p.project_id)          AS required_skills,
       (SELECT GROUP_CONCAT(ps.skill_id ORDER BY ps.skill_id)
          FROM project_skills ps
         WHERE ps.project_id = p.project_id)          AS skill_ids,
       (SELECT COUNT(*) FROM proposals pr
         WHERE pr.project_id = p.project_id
           AND pr.status <> 'WITHDRAWN')              AS proposal_count
  FROM projects p
  JOIN clients c        ON c.client_id = p.client_id
  JOIN users u          ON u.user_id = c.client_id
  JOIN ai_services s    ON s.service_id = p.service_id
  JOIN ai_categories cat ON cat.category_id = s.category_id
 WHERE p.status = 'OPEN'
   AND p.deadline >= CURDATE();

-- -------------------------------------------------------------------------------------
-- vw_freelancer_summary — one row per freelancer (dashboard, manager report).
-- total_earned = money received after platform fees, COMPLETED payments only.
-- -------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_freelancer_summary AS
SELECT f.freelancer_id,
       u.full_name,
       u.email,
       u.account_status,
       f.headline,
       f.country,
       f.hourly_rate,
       f.availability,
       (SELECT COUNT(*) FROM freelancer_skills fs WHERE fs.freelancer_id = f.freelancer_id)   AS skills_count,
       (SELECT COUNT(*) FROM freelancer_services fv WHERE fv.freelancer_id = f.freelancer_id) AS services_count,
       (SELECT COUNT(*) FROM assignments a JOIN proposals pr ON pr.proposal_id = a.proposal_id
         WHERE pr.freelancer_id = f.freelancer_id AND a.status IN ('ACTIVE', 'SUBMITTED'))   AS active_jobs,
       (SELECT COUNT(*) FROM assignments a JOIN proposals pr ON pr.proposal_id = a.proposal_id
         WHERE pr.freelancer_id = f.freelancer_id AND a.status = 'COMPLETED')                AS completed_jobs,
       (SELECT COALESCE(SUM(pay.amount - pay.platform_fee), 0)
          FROM payments pay
          JOIN assignments a ON a.assignment_id = pay.assignment_id
          JOIN proposals pr  ON pr.proposal_id  = a.proposal_id
         WHERE pr.freelancer_id = f.freelancer_id AND pay.payment_status = 'COMPLETED')      AS total_earned,
       fn_freelancer_rating(f.freelancer_id)                                                  AS rating,
       (SELECT COUNT(*) FROM reviews r
          JOIN assignments a ON a.assignment_id = r.assignment_id
          JOIN proposals pr  ON pr.proposal_id  = a.proposal_id
         WHERE pr.freelancer_id = f.freelancer_id AND r.reviewer_role = 'CLIENT')            AS reviews_count
  FROM freelancers f
  JOIN users u ON u.user_id = f.freelancer_id;

-- -------------------------------------------------------------------------------------
-- vw_client_summary — one row per client (dashboard, manager report).
-- rating_received = average of the stars freelancers gave this client.
-- -------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_client_summary AS
SELECT c.client_id,
       u.full_name,
       COALESCE(c.organization_name, u.full_name)                                        AS display_name,
       c.client_type,
       c.organization_name,
       c.country,
       u.account_status,
       (SELECT COUNT(*) FROM projects p WHERE p.client_id = c.client_id)                 AS projects_total,
       (SELECT COUNT(*) FROM projects p WHERE p.client_id = c.client_id AND p.status = 'OPEN')        AS projects_open,
       (SELECT COUNT(*) FROM projects p WHERE p.client_id = c.client_id AND p.status = 'IN_PROGRESS') AS projects_in_progress,
       (SELECT COUNT(*) FROM projects p WHERE p.client_id = c.client_id AND p.status = 'COMPLETED')   AS projects_completed,
       (SELECT COUNT(*) FROM projects p WHERE p.client_id = c.client_id AND p.status = 'CANCELLED')   AS projects_cancelled,
       (SELECT COALESCE(SUM(pay.amount), 0)
          FROM payments pay
          JOIN assignments a ON a.assignment_id = pay.assignment_id
          JOIN proposals pr  ON pr.proposal_id  = a.proposal_id
          JOIN projects p    ON p.project_id    = pr.project_id
         WHERE p.client_id = c.client_id AND pay.payment_status = 'COMPLETED')           AS total_spent,
       (SELECT ROUND(AVG(r.rating), 2)
          FROM reviews r
          JOIN assignments a ON a.assignment_id = r.assignment_id
          JOIN proposals pr  ON pr.proposal_id  = a.proposal_id
          JOIN projects p    ON p.project_id    = pr.project_id
         WHERE p.client_id = c.client_id AND r.reviewer_role = 'FREELANCER')             AS rating_received,
       (SELECT COUNT(*)
          FROM reviews r
          JOIN assignments a ON a.assignment_id = r.assignment_id
          JOIN proposals pr  ON pr.proposal_id  = a.proposal_id
          JOIN projects p    ON p.project_id    = pr.project_id
         WHERE p.client_id = c.client_id AND r.reviewer_role = 'FREELANCER')             AS reviews_count
  FROM clients c
  JOIN users u ON u.user_id = c.client_id;

-- -------------------------------------------------------------------------------------
-- vw_project_payment_summary — one row per assignment: what was agreed, paid and still owed.
-- -------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_project_payment_summary AS
SELECT a.assignment_id,
       p.project_id,
       p.title                                            AS project_title,
       p.client_id,
       COALESCE(c.organization_name, cu.full_name)        AS client_name,
       pr.freelancer_id,
       fu.full_name                                       AS freelancer_name,
       a.agreed_amount,
       a.amount_paid,
       a.agreed_amount - a.amount_paid                    AS outstanding,
       (SELECT COALESCE(SUM(x.platform_fee), 0) FROM payments x
         WHERE x.assignment_id = a.assignment_id AND x.payment_status = 'COMPLETED')                  AS total_fees,
       a.amount_paid - (SELECT COALESCE(SUM(x.platform_fee), 0) FROM payments x
         WHERE x.assignment_id = a.assignment_id AND x.payment_status = 'COMPLETED')                  AS freelancer_net,
       a.payment_status,
       a.status                                           AS assignment_status,
       (SELECT MAX(x.paid_at) FROM payments x
         WHERE x.assignment_id = a.assignment_id AND x.payment_status = 'COMPLETED')                  AS last_payment_at
  FROM assignments a
  JOIN proposals pr ON pr.proposal_id = a.proposal_id
  JOIN projects p   ON p.project_id   = pr.project_id
  JOIN clients c    ON c.client_id    = p.client_id
  JOIN users cu     ON cu.user_id     = c.client_id
  JOIN users fu     ON fu.user_id     = pr.freelancer_id;

-- -------------------------------------------------------------------------------------
-- vw_category_report — one row per AI category (manager Services/Categories tab, chart).
-- -------------------------------------------------------------------------------------
CREATE OR REPLACE VIEW vw_category_report AS
SELECT cat.category_id,
       cat.category_name,
       (SELECT COUNT(*) FROM ai_services s WHERE s.category_id = cat.category_id) AS services_count,
       (SELECT COUNT(*) FROM skills k WHERE k.category_id = cat.category_id)      AS skills_count,
       (SELECT COUNT(DISTINCT fv.freelancer_id)
          FROM freelancer_services fv JOIN ai_services s ON s.service_id = fv.service_id
         WHERE s.category_id = cat.category_id)                                   AS freelancers_count,
       (SELECT COUNT(*) FROM projects p JOIN ai_services s ON s.service_id = p.service_id
         WHERE s.category_id = cat.category_id)                                   AS projects_count,
       (SELECT COUNT(*) FROM projects p JOIN ai_services s ON s.service_id = p.service_id
         WHERE s.category_id = cat.category_id AND p.status = 'COMPLETED')        AS projects_completed,
       (SELECT COALESCE(SUM(p.budget), 0) FROM projects p JOIN ai_services s ON s.service_id = p.service_id
         WHERE s.category_id = cat.category_id)                                   AS project_value,
       (SELECT COALESCE(SUM(pay.platform_fee), 0)
          FROM payments pay
          JOIN assignments a ON a.assignment_id = pay.assignment_id
          JOIN proposals pr  ON pr.proposal_id  = a.proposal_id
          JOIN projects p    ON p.project_id    = pr.project_id
          JOIN ai_services s ON s.service_id    = p.service_id
         WHERE s.category_id = cat.category_id AND pay.payment_status = 'COMPLETED') AS platform_revenue
  FROM ai_categories cat;


SET SESSION sql_mode = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET NAMES utf8mb4;
USE hiremind_db;

-- password_hash('Password@123', PASSWORD_DEFAULT), generated once with XAMPP's PHP 8.2
SET @demo_hash = '$2y$10$r1u2iBigu30LTpW.5.L9Aee3bhzbDcpaX5v6Mzl5/B6vs9bwg3yOq';

-- -------------------------------------------------------------------------------------
-- 1. AI categories (10)
-- -------------------------------------------------------------------------------------
INSERT INTO ai_categories (category_id, category_name, description) VALUES
 (1,  'Machine Learning',            'Classical models: regression, classification, clustering'),
 (2,  'Deep Learning',               'Neural networks and training frameworks'),
 (3,  'Natural Language Processing', 'Text, language and conversational systems'),
 (4,  'Computer Vision',             'Images, video and document scanning'),
 (5,  'Generative AI',               'Large language models, retrieval and content generation'),
 (6,  'Data Analytics',              'Dashboards, forecasting and business intelligence'),
 (7,  'Speech & Audio',              'Speech recognition, voice synthesis and audio analysis'),
 (8,  'Recommender Systems',         'Personalised ranking and recommendations'),
 (9,  'MLOps & Deployment',          'Packaging, serving and monitoring models in production'),
 (10, 'Reinforcement Learning',      'Sequential decision making and optimisation');

-- -------------------------------------------------------------------------------------
-- 2. Skills (32)
-- -------------------------------------------------------------------------------------
INSERT INTO skills (skill_id, category_id, skill_name) VALUES
 (1, 1, 'Python'), (2, 1, 'scikit-learn'), (3, 1, 'Feature engineering'), (4, 1, 'XGBoost'),
 (5, 2, 'PyTorch'), (6, 2, 'TensorFlow'), (7, 2, 'Keras'),
 (8, 3, 'Transformers'), (9, 3, 'Sentiment analysis'), (10, 3, 'Named entity recognition'), (11, 3, 'Intent classification'),
 (12, 4, 'Image classification'), (13, 4, 'Object detection'), (14, 4, 'OCR'), (15, 4, 'Image segmentation'),
 (16, 5, 'LangChain'), (17, 5, 'Prompt engineering'), (18, 5, 'Vector databases'), (19, 5, 'Fine-tuning LLMs'),
 (20, 6, 'SQL'), (21, 6, 'Power BI'), (22, 6, 'Time series'), (23, 6, 'Pandas'),
 (24, 7, 'Speech recognition'), (25, 7, 'Text-to-speech'),
 (26, 8, 'Collaborative filtering'), (27, 8, 'Ranking models'),
 (28, 9, 'Docker'), (29, 9, 'MLflow'), (30, 9, 'FastAPI'),
 (31, 10, 'Reinforcement learning'), (32, 10, 'Operations research');

-- -------------------------------------------------------------------------------------
-- 3. AI services (15) — Speech-to-Text is hidden (is_active = 0) to show the flag in use
-- -------------------------------------------------------------------------------------
INSERT INTO ai_services (service_id, category_id, service_name, description, is_active) VALUES
 (1,  1,  'Predictive Modelling',             'Models that predict an outcome from historical data', 1),
 (2,  1,  'Customer Churn Analysis',          'Find customers likely to leave and explain why', 1),
 (3,  2,  'Deep Learning Model Development',  'Custom neural networks for text, images or signals', 1),
 (4,  3,  'Sentiment Analysis',               'Positive, negative and neutral classification of text', 1),
 (5,  3,  'Chatbot Development',              'Conversational assistants for web and messaging apps', 1),
 (6,  3,  'Text Classification',              'Sort documents, tickets or messages into categories', 1),
 (7,  4,  'Image Classification',             'Label images, including defect and disease detection', 1),
 (8,  4,  'Object Detection',                 'Find and count objects in images and video', 1),
 (9,  4,  'Document OCR & Extraction',        'Read scanned documents and extract fields', 1),
 (10, 5,  'RAG & LLM Applications',           'Question answering over your own documents', 1),
 (11, 6,  'Forecasting & BI',                 'Demand and sales forecasts with dashboards', 1),
 (12, 7,  'Speech-to-Text',                   'Transcription of recorded speech', 0),
 (13, 8,  'Recommendation Engines',           'Personalised product and content recommendations', 1),
 (14, 9,  'Model Deployment & MLOps',         'APIs, containers and monitoring for trained models', 1),
 (15, 10, 'Optimisation & Scheduling',        'Timetables, routes and resource allocation', 1);

-- -------------------------------------------------------------------------------------
-- 4. Users (24): 10 freelancers, 10 clients, 2 admins, 2 managers
-- -------------------------------------------------------------------------------------
INSERT INTO users (user_id, full_name, email, password_hash, phone, role, account_status, created_at) VALUES
 (1,  'Kavindu Jayasinghe',     'freelancer1@hiremind.test', @demo_hash, '+94 77 120 4401', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 270 DAY + INTERVAL 10 HOUR),
 (2,  'Tharushi Wickramaratne', 'freelancer2@hiremind.test', @demo_hash, '+94 71 553 2190', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 250 DAY + INTERVAL 11 HOUR),
 (3,  'Malsha Gunawardena',     'freelancer3@hiremind.test', @demo_hash, '+94 76 884 3012', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 300 DAY + INTERVAL 9 HOUR),
 (4,  'Ishara Bandara',         'freelancer4@hiremind.test', @demo_hash, '+94 70 221 7745', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 200 DAY + INTERVAL 14 HOUR),
 (5,  'Hiruni Dissanayake',     'freelancer5@hiremind.test', @demo_hash, '+94 77 610 9922', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 230 DAY + INTERVAL 15 HOUR),
 (6,  'Nethmi Silva',           'freelancer6@hiremind.test', @demo_hash, '+61 4 1200 3344', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 180 DAY + INTERVAL 8 HOUR),
 (7,  'Sahan Rathnayake',       'freelancer7@hiremind.test', @demo_hash, NULL,              'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 140 DAY + INTERVAL 13 HOUR),
 (8,  'Dineth Karunaratne',     'freelancer8@hiremind.test', @demo_hash, '+44 7700 900412', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 210 DAY + INTERVAL 16 HOUR),
 (9,  'Ayesha Rahman',          'freelancer9@hiremind.test', @demo_hash, '+880 1711 500200','FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 120 DAY + INTERVAL 12 HOUR),
 (10, 'Ravindu Senanayake',     'freelancer10@hiremind.test',@demo_hash, '+94 75 330 1180', 'FREELANCER', 'ACTIVE', CURDATE() - INTERVAL 260 DAY + INTERVAL 10 HOUR),
 (11, 'Dilini Fernando',        'client1@hiremind.test',     @demo_hash, '+94 11 245 7700', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 290 DAY + INTERVAL 9 HOUR),
 (12, 'Roshan Abeysekara',      'client2@hiremind.test',     @demo_hash, '+94 81 222 3456', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 220 DAY + INTERVAL 10 HOUR),
 (13, 'Chamari Wijeratne',      'client3@hiremind.test',     @demo_hash, '+94 11 290 1234', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 240 DAY + INTERVAL 11 HOUR),
 (14, 'Nuwan Herath',           'client4@hiremind.test',     @demo_hash, '+94 52 223 4567', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 280 DAY + INTERVAL 8 HOUR),
 (15, 'Sanduni Peiris',         'client5@hiremind.test',     @demo_hash, '+94 11 273 8899', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 260 DAY + INTERVAL 14 HOUR),
 (16, 'Kasun Mendis',           'client6@hiremind.test',     @demo_hash, '+94 11 755 0000', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 230 DAY + INTERVAL 15 HOUR),
 (17, 'Anura Wijesinghe',       'client7@hiremind.test',     @demo_hash, '+94 77 990 1122', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 150 DAY + INTERVAL 16 HOUR),
 (18, 'Priya Nadarajah',        'client8@hiremind.test',     @demo_hash, '+94 21 222 5566', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 190 DAY + INTERVAL 9 HOUR),
 (19, 'Thilina Gamage',         'client9@hiremind.test',     @demo_hash, '+94 71 456 7890', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 160 DAY + INTERVAL 17 HOUR),
 (20, 'Shehani Liyanage',       'client10@hiremind.test',    @demo_hash, '+94 11 268 4411', 'CLIENT',     'ACTIVE', CURDATE() - INTERVAL 320 DAY + INTERVAL 10 HOUR),
 (21, 'Ruwan Silva',            'admin1@hiremind.test',      @demo_hash, '+94 11 200 1001', 'ADMIN',      'ACTIVE', CURDATE() - INTERVAL 365 DAY + INTERVAL 9 HOUR),
 (22, 'Malini Jayawardena',     'admin2@hiremind.test',      @demo_hash, '+94 11 200 1002', 'ADMIN',      'ACTIVE', CURDATE() - INTERVAL 360 DAY + INTERVAL 9 HOUR),
 (23, 'Nimali Perera',          'manager1@hiremind.test',    @demo_hash, '+94 11 200 2001', 'MANAGER',    'ACTIVE', CURDATE() - INTERVAL 365 DAY + INTERVAL 10 HOUR),
 (24, 'Gayan Fonseka',          'manager2@hiremind.test',    @demo_hash, '+94 11 200 2002', 'MANAGER',    'ACTIVE', CURDATE() - INTERVAL 340 DAY + INTERVAL 10 HOUR);

-- -------------------------------------------------------------------------------------
-- 5. Freelancer profiles (10) — user_role defaults to 'FREELANCER'
-- -------------------------------------------------------------------------------------
INSERT INTO freelancers (freelancer_id, headline, bio, hourly_rate, experience_years, country, availability) VALUES
 (1,  'NLP engineer for Sinhala and Tamil text',   'Builds sentiment, intent and search models for local-language text. Former data scientist at a retail group.', 35.00, 6, 'Sri Lanka',      'AVAILABLE'),
 (2,  'Conversational AI developer',               'WhatsApp and web chatbots with rule-based flows and LLM fallback.',                                          30.00, 4, 'Sri Lanka',      'AVAILABLE'),
 (3,  'Data scientist for retail and finance',     'Churn, segmentation and credit-risk models with clear explanations for business teams.',                     32.00, 5, 'Sri Lanka',      'BUSY'),
 (4,  'Document AI and OCR specialist',            'Extracts fields from invoices, delivery notes and forms, including handwritten text.',                        28.00, 3, 'Sri Lanka',      'AVAILABLE'),
 (5,  'Computer vision engineer',                  'Detection and segmentation models for retail shelves, agriculture and product photos.',                     38.00, 7, 'Sri Lanka',      'AVAILABLE'),
 (6,  'LLM and RAG engineer',                      'Retrieval-augmented assistants over company documents, with evaluation and guardrails.',                    45.00, 5, 'Australia',      'AVAILABLE'),
 (7,  'Full-stack ML engineer',                    'Small end-to-end ML apps: model, API and simple web front end.',                                            25.00, 2, 'Sri Lanka',      'UNAVAILABLE'),
 (8,  'MLOps and recommender systems engineer',    'Deploys and monitors models; builds ranking and recommendation services.',                                 40.00, 6, 'United Kingdom', 'AVAILABLE'),
 (9,  'Speech recognition researcher',             'Speech-to-text for low-resource languages, including Sinhala and Bengali.',                                42.00, 8, 'Bangladesh',     'AVAILABLE'),
 (10, 'Optimisation and reinforcement learning',   'Scheduling, routing and timetabling with OR solvers and RL.',                                               36.00, 4, 'Sri Lanka',      'AVAILABLE');

-- -------------------------------------------------------------------------------------
-- 6. Client profiles (10) — user_role defaults to 'CLIENT'
-- -------------------------------------------------------------------------------------
INSERT INTO clients (client_id, client_type, organization_name, industry, website, country) VALUES
 (11, 'ORGANIZATION', 'Ceylon Fresh Mart (Pvt) Ltd',      'Retail',              'https://ceylonfreshmart.example',   'Sri Lanka'),
 (12, 'ORGANIZATION', 'Kandy Freight Lines',              'Logistics',           'https://kandyfreight.example',      'Sri Lanka'),
 (13, 'ORGANIZATION', 'Lakeview Institute of Technology', 'Education',           'https://lakeview-tech.example',     'Sri Lanka'),
 (14, 'ORGANIZATION', 'GreenLeaf Tea Estates',            'Agriculture',         'https://greenleaftea.example',      'Sri Lanka'),
 (15, 'ORGANIZATION', 'Serendib Bakers',                  'Food & Beverage',     'https://serendibbakers.example',    'Sri Lanka'),
 (16, 'ORGANIZATION', 'Islandlink Mobile',                'Telecommunications',  'https://islandlink.example',        'Sri Lanka'),
 (17, 'INDIVIDUAL',   NULL,                               'Retail consulting',   NULL,                                'Sri Lanka'),
 (18, 'ORGANIZATION', 'Northern Health Clinics',          'Healthcare',          'https://northernhealth.example',    'Sri Lanka'),
 (19, 'INDIVIDUAL',   NULL,                               'E-commerce',          'https://thilinastore.example',      'Sri Lanka'),
 (20, 'ORGANIZATION', 'Lanka Microfinance Trust',         'Finance',             'https://lankamicrofinance.example', 'Sri Lanka');

-- -------------------------------------------------------------------------------------
-- 7. Freelancer skills (53) and services (16)
-- -------------------------------------------------------------------------------------
INSERT INTO freelancer_skills (freelancer_id, skill_id, proficiency, years_experience) VALUES
 (1, 1, 'EXPERT', 6), (1, 8, 'EXPERT', 3), (1, 9, 'INTERMEDIATE', 2), (1, 11, 'EXPERT', 3), (1, 22, 'INTERMEDIATE', 2), (1, 16, 'BEGINNER', 1), (1, 5, 'INTERMEDIATE', 2),
 (2, 1, 'INTERMEDIATE', 3), (2, 11, 'EXPERT', 4), (2, 16, 'INTERMEDIATE', 2), (2, 17, 'EXPERT', 2), (2, 30, 'INTERMEDIATE', 3),
 (3, 1, 'EXPERT', 5), (3, 2, 'EXPERT', 5), (3, 3, 'EXPERT', 4), (3, 4, 'INTERMEDIATE', 3), (3, 20, 'EXPERT', 5), (3, 21, 'INTERMEDIATE', 2), (3, 22, 'INTERMEDIATE', 3), (3, 23, 'EXPERT', 5),
 (4, 1, 'INTERMEDIATE', 3), (4, 6, 'INTERMEDIATE', 2), (4, 10, 'INTERMEDIATE', 2), (4, 14, 'EXPERT', 3), (4, 30, 'BEGINNER', 1),
 (5, 5, 'EXPERT', 6), (5, 12, 'EXPERT', 6), (5, 13, 'EXPERT', 5), (5, 15, 'INTERMEDIATE', 3), (5, 28, 'INTERMEDIATE', 2),
 (6, 1, 'EXPERT', 5), (6, 8, 'EXPERT', 4), (6, 11, 'INTERMEDIATE', 2), (6, 16, 'EXPERT', 2), (6, 18, 'EXPERT', 2), (6, 19, 'INTERMEDIATE', 1),
 (7, 1, 'INTERMEDIATE', 2), (7, 7, 'BEGINNER', 1), (7, 30, 'INTERMEDIATE', 2),
 (8, 1, 'EXPERT', 6), (8, 26, 'EXPERT', 4), (8, 27, 'INTERMEDIATE', 3), (8, 28, 'EXPERT', 5), (8, 29, 'EXPERT', 4), (8, 30, 'EXPERT', 4),
 (9, 1, 'EXPERT', 8), (9, 5, 'EXPERT', 5), (9, 24, 'EXPERT', 7), (9, 25, 'INTERMEDIATE', 3),
 (10, 1, 'EXPERT', 4), (10, 2, 'INTERMEDIATE', 3), (10, 31, 'EXPERT', 3), (10, 32, 'EXPERT', 4);

INSERT INTO freelancer_services (freelancer_id, service_id, starting_price, delivery_days, description) VALUES
 (1, 4,  800.00, 14, 'Sinhala, Tamil and English review classification with a labelled test set'),
 (1, 11, 1200.00, 10, 'Weekly forecasts with a Power BI dashboard'),
 (2, 5,  1500.00, 21, 'WhatsApp and web chatbot with human handover'),
 (3, 1,  1000.00, 14, 'Predictive model with feature importance report'),
 (3, 2,  1400.00, 18, 'Churn model, drivers and a weekly scored list'),
 (3, 11,  900.00, 10, 'Sales or demand forecast in Python'),
 (4, 9,  1100.00, 14, 'Invoice and form field extraction to CSV or API'),
 (5, 7,  1800.00, 21, 'Image classifier trained on your photos'),
 (5, 8,  2500.00, 30, 'Object detection and counting, exported for edge devices'),
 (6, 10, 2200.00, 21, 'RAG assistant over your documents, with an evaluation set'),
 (6, 5,  2000.00, 18, 'LLM-powered support chatbot'),
 (7, 3,   700.00, 14, 'Small neural network projects end to end'),
 (8, 14, 1300.00, 10, 'Dockerised model API with monitoring'),
 (8, 13, 2400.00, 28, 'Product recommendations with offline evaluation'),
 (9, 12, 1600.00, 21, 'Speech-to-text for low-resource languages'),
 (10, 15, 1700.00, 20, 'Timetabling and route optimisation');

-- -------------------------------------------------------------------------------------
-- 8. Projects (19) — all inserted as OPEN with past posted_at; status changes later go
--    through the triggers. (The app creates projects with sp_create_project, which also
--    requires a future deadline; seed rows are historical, so they are inserted directly.)
-- -------------------------------------------------------------------------------------
INSERT INTO projects (project_id, client_id, service_id, title, description, budget, deadline, posted_at) VALUES
 (1,  11, 4,  'Sinhala sentiment analysis for product reviews', 'Classify about 40,000 customer reviews written in Sinhala, English and mixed script into positive, negative and neutral, and show weekly trends per product line.', 2400.00, CURDATE() + INTERVAL 18 DAY,  CURDATE() - INTERVAL 40 DAY + INTERVAL 10 HOUR),
 (2,  12, 9,  'Invoice OCR and field extraction', 'Read scanned supplier invoices and delivery notes and extract supplier, date, totals and line items into our accounting system.', 1250.00, CURDATE() + INTERVAL 5 DAY,   CURDATE() - INTERVAL 30 DAY + INTERVAL 11 HOUR),
 (3,  15, 11, 'Sales forecasting dashboard', 'Monthly sales forecasts for our five largest product groups with a simple dashboard for the management team.', 1750.00, CURDATE() - INTERVAL 80 DAY,  CURDATE() - INTERVAL 125 DAY + INTERVAL 9 HOUR),
 (4,  16, 2,  'Customer churn prediction', 'Proof of concept: predict which postpaid customers will leave within 60 days using billing and usage data.', 900.00, CURDATE() - INTERVAL 70 DAY,  CURDATE() - INTERVAL 100 DAY + INTERVAL 14 HOUR),
 (5,  11, 1,  'Loyalty card customer segmentation', 'Group loyalty-card customers by shopping behaviour so marketing can target offers.', 1900.00, CURDATE() - INTERVAL 120 DAY, CURDATE() - INTERVAL 160 DAY + INTERVAL 10 HOUR),
 (6,  13, 15, 'Exam timetable optimiser', 'Produce clash-free exam timetables for 4,000 students and 120 modules, respecting room capacities.', 3000.00, CURDATE() + INTERVAL 10 DAY,  CURDATE() - INTERVAL 45 DAY + INTERVAL 15 HOUR),
 (7,  14, 11, 'Estate yield forecasting', 'Forecast monthly green-leaf yield per estate division from rainfall and plucking records.', 2200.00, CURDATE() - INTERVAL 140 DAY, CURDATE() - INTERVAL 180 DAY + INTERVAL 8 HOUR),
 (8,  17, 8,  'Shelf stock counting for supermarkets', 'Count products on shelves from fixed cameras and alert staff when a shelf is nearly empty.', 4000.00, CURDATE() - INTERVAL 20 DAY,  CURDATE() - INTERVAL 70 DAY + INTERVAL 16 HOUR),
 (9,  18, 1,  'Patient appointment no-show prediction', 'Predict which patients are likely to miss appointments so clinics can send reminders.', 1600.00, CURDATE() - INTERVAL 55 DAY,  CURDATE() - INTERVAL 90 DAY + INTERVAL 9 HOUR),
 (10, 19, 7,  'Product image background removal', 'Remove backgrounds from 2,000 product photos for an online store.', 650.00, CURDATE() - INTERVAL 40 DAY,  CURDATE() - INTERVAL 55 DAY + INTERVAL 18 HOUR),
 (11, 20, 1,  'Loan default risk model', 'Score micro-loan applications for default risk with an explanation for each decision.', 5500.00, CURDATE() - INTERVAL 150 DAY, CURDATE() - INTERVAL 210 DAY + INTERVAL 10 HOUR),
 (12, 18, 12, 'Sinhala voice note transcription for clinics', 'Transcribe doctors'' Sinhala voice notes into text for patient records.', 1400.00, CURDATE() + INTERVAL 20 DAY,  CURDATE() - INTERVAL 15 DAY + INTERVAL 11 HOUR),
 (13, 13, 10, 'RAG chatbot for university FAQs', 'A chatbot that answers student questions from the handbook, timetable notices and admission FAQs, citing the source page.', 1800.00, CURDATE() + INTERVAL 12 DAY,  CURDATE() - INTERVAL 5 DAY + INTERVAL 9 HOUR),
 (14, 15, 11, 'Weekly sales forecasting for a bakery chain', 'Forecast weekly sales per product for 12 outlets using two years of POS data, holidays and weather, with a Power BI dashboard.', 1500.00, CURDATE() + INTERVAL 9 DAY,   CURDATE() - INTERVAL 9 DAY + INTERVAL 14 HOUR),
 (15, 14, 7,  'Tea-leaf disease detection from phone photos', 'Detect blister blight and grey blight from photos taken by supervisors; must run offline on mid-range Android phones.', 3200.00, CURDATE() + INTERVAL 20 DAY,  CURDATE() - INTERVAL 3 DAY + INTERVAL 10 HOUR),
 (16, 11, 5,  'Customer support chatbot in Sinhala and English', 'Website and WhatsApp chatbot for delivery, returns and loyalty questions, with handover to a person when unsure.', 2800.00, CURDATE() + INTERVAL 22 DAY,  CURDATE() - INTERVAL 2 DAY + INTERVAL 15 HOUR),
 (17, 16, 2,  'Prepaid customer churn prediction', 'Predict which prepaid subscribers will stop topping up in the next 30 days and explain the main drivers.', 6500.00, CURDATE() + INTERVAL 46 DAY,  CURDATE() - INTERVAL 1 DAY + INTERVAL 9 HOUR),
 (18, 12, 15, 'Delivery route optimisation', 'Plan daily delivery routes for 25 lorries to reduce distance and late deliveries.', 2600.00, CURDATE() - INTERVAL 10 DAY,  CURDATE() - INTERVAL 50 DAY + INTERVAL 13 HOUR),
 (19, 19, 13, 'Personalised product recommendations for an online store', '"Customers also bought" and personalised home-page recommendations for about 3,000 products.', 2000.00, CURDATE() - INTERVAL 35 DAY,  CURDATE() - INTERVAL 75 DAY + INTERVAL 12 HOUR);

INSERT INTO project_skills (project_id, skill_id) VALUES
 (1, 1), (1, 8), (1, 9),        (2, 1), (2, 10), (2, 14),     (3, 1), (3, 21), (3, 22),
 (4, 2), (4, 3), (4, 4),        (5, 2), (5, 20), (5, 23),     (6, 1), (6, 31), (6, 32),
 (7, 22), (7, 23),              (8, 5), (8, 13), (8, 28),     (9, 2), (9, 3),
 (10, 5), (10, 15),             (11, 3), (11, 4), (11, 20),   (12, 5), (12, 24),
 (13, 1), (13, 16), (13, 18),   (14, 1), (14, 21), (14, 22),  (15, 5), (15, 12),
 (16, 8), (16, 11), (16, 16),   (17, 1), (17, 2),             (18, 1), (18, 32),
 (19, 26), (19, 27), (19, 30);

INSERT INTO project_requirements (project_id, req_no, requirement_text, is_mandatory) VALUES
 (1, 1, 'Handle Sinhala, English and mixed-script (Singlish) reviews', 1),
 (1, 2, 'At least 85% accuracy on a held-out labelled sample', 1),
 (1, 3, 'Weekly sentiment trend chart per product line', 0),
 (2, 1, 'Extract supplier, invoice date, total and line items', 1),
 (2, 2, 'Export results as CSV and through a REST endpoint', 1),
 (3, 1, 'Monthly forecast for the next 6 months per product group', 1),
 (3, 2, 'Dashboard the management team can refresh themselves', 1),
 (4, 1, 'Report the top drivers of churn in plain language', 1),
 (4, 2, 'Scored customer list in Excel', 0),
 (5, 1, 'Between 4 and 8 clearly described customer segments', 1),
 (5, 2, 'Profile sheet for each segment with spend and visit frequency', 1),
 (6, 1, 'No student may have two exams at the same time', 1),
 (6, 2, 'Respect room capacities and invigilator availability', 1),
 (6, 3, 'Export timetables per student as PDF', 0),
 (7, 1, 'Forecast per estate division for the next 3 months', 1),
 (7, 2, 'Explain the effect of rainfall on yield', 0),
 (8, 1, 'Detect empty or nearly empty shelf sections', 1),
 (8, 2, 'Run on the existing store cameras without new hardware', 1),
 (9, 1, 'Risk score for every booked appointment one week ahead', 1),
 (9, 2, 'No personal identifiers leave the clinic network', 1),
 (10, 1, 'Clean edges on hair, glass and transparent packaging', 1),
 (10, 2, 'White and transparent background versions of every image', 1),
 (11, 1, 'Explain each score with the top three reasons', 1),
 (11, 2, 'Model documentation suitable for the risk committee', 1),
 (12, 1, 'Word error rate below 20% on clinic recordings', 1),
 (12, 2, 'Medical terms in English kept as written', 0),
 (13, 1, 'Answers cite the handbook page or notice they come from', 1),
 (13, 2, 'Says "I don''t know" instead of guessing', 1),
 (14, 1, 'Forecast per product and outlet for the next 7 days, refreshed weekly', 1),
 (14, 2, 'Mean absolute percentage error below 15% on the last 8 weeks', 1),
 (14, 3, 'Power BI dashboard with an outlet filter and a short user guide', 0),
 (15, 1, 'Detect blister blight and grey blight separately', 1),
 (15, 2, 'Works offline on Android phones with 3 GB of RAM', 1),
 (16, 1, 'Answers in Sinhala and English, chosen from the customer''s message', 1),
 (16, 2, 'Hands over to a human agent when confidence is low', 1),
 (16, 3, 'WhatsApp Business integration', 0),
 (17, 1, 'Weekly scored list of subscribers at risk', 1),
 (17, 2, 'Top drivers of churn explained for the marketing team', 1),
 (18, 1, 'Routes respect lorry capacity and delivery time windows', 1),
 (18, 2, 'Daily route sheet printable for drivers', 0),
 (19, 1, '"Customers also bought" list on every product page', 1),
 (19, 2, 'Offline evaluation report comparing at least two models', 1);

-- -------------------------------------------------------------------------------------
-- 9. Proposals (40) — every row passes through trg_proposals_bi (project OPEN, deadline not
--    passed at submission, freelancer ACTIVE). Status is forced to PENDING by the trigger.
-- -------------------------------------------------------------------------------------
INSERT INTO proposals (proposal_id, project_id, freelancer_id, bid_amount, estimated_days, cover_letter, submitted_at) VALUES
 (1,  1,  1,  2350.00, 30, 'I have built Sinhala sentiment models before and can start this week with a labelled sample from your reviews.', CURDATE() - INTERVAL 38 DAY + INTERVAL 10 HOUR),
 (2,  1,  2,  2600.00, 35, 'I can deliver a multilingual classifier and a small dashboard for trends.', CURDATE() - INTERVAL 37 DAY + INTERVAL 15 HOUR),
 (3,  1,  6,  2900.00, 28, 'I will fine-tune a multilingual transformer and report accuracy per language.', CURDATE() - INTERVAL 36 DAY + INTERVAL 9 HOUR),
 (4,  2,  4,  1250.00, 20, 'Invoice extraction is my main work; I will start with 50 of your scans to measure accuracy.', CURDATE() - INTERVAL 28 DAY + INTERVAL 11 HOUR),
 (5,  2,  7,  1100.00, 25, 'I can build an OCR pipeline with Tesseract and a simple web upload page.', CURDATE() - INTERVAL 27 DAY + INTERVAL 14 HOUR),
 (6,  3,  1,  1750.00, 28, 'I will compare seasonal models per product group and hand over a refreshable dashboard.', CURDATE() - INTERVAL 122 DAY + INTERVAL 10 HOUR),
 (7,  3,  3,  1900.00, 30, 'Forecasting with Prophet and gradient boosting, with a Power BI report.', CURDATE() - INTERVAL 121 DAY + INTERVAL 16 HOUR),
 (8,  4,  3,  900.00,  21, 'Churn is my speciality; I will explain the drivers in plain language for your team.', CURDATE() - INTERVAL 98 DAY + INTERVAL 9 HOUR),
 (9,  4,  10, 950.00,  25, 'I can build and explain a gradient-boosting churn model.', CURDATE() - INTERVAL 97 DAY + INTERVAL 13 HOUR),
 (10, 5,  3,  1900.00, 28, 'I segmented loyalty data for two retailers; I will give marketing a profile for each group.', CURDATE() - INTERVAL 157 DAY + INTERVAL 10 HOUR),
 (11, 5,  8,  2100.00, 30, 'Clustering plus a small API so your CRM can read each customer''s segment.', CURDATE() - INTERVAL 156 DAY + INTERVAL 12 HOUR),
 (12, 6,  10, 3000.00, 40, 'I build exam timetables with constraint programming; clash-free is guaranteed by the model.', CURDATE() - INTERVAL 42 DAY + INTERVAL 11 HOUR),
 (13, 6,  7,  2500.00, 45, 'I can try a genetic algorithm for the timetable.', CURDATE() - INTERVAL 41 DAY + INTERVAL 17 HOUR),
 (14, 7,  1,  2200.00, 28, 'Yield forecasting with rainfall features; I will show how much rain explains.', CURDATE() - INTERVAL 176 DAY + INTERVAL 9 HOUR),
 (15, 7,  3,  2300.00, 30, 'Time-series forecasting per division with clear accuracy reporting.', CURDATE() - INTERVAL 175 DAY + INTERVAL 15 HOUR),
 (16, 8,  5,  4000.00, 40, 'Shelf detection is close to my last retail project; I will reuse your current cameras.', CURDATE() - INTERVAL 66 DAY + INTERVAL 10 HOUR),
 (17, 8,  4,  3800.00, 45, 'I can label your images and train a detector.', CURDATE() - INTERVAL 65 DAY + INTERVAL 14 HOUR),
 (18, 9,  10, 1600.00, 24, 'I will build a no-show model that runs inside the clinic network.', CURDATE() - INTERVAL 86 DAY + INTERVAL 9 HOUR),
 (19, 9,  3,  1500.00, 20, 'Logistic regression and gradient boosting, compared on your data.', CURDATE() - INTERVAL 85 DAY + INTERVAL 16 HOUR),
 (20, 10, 5,  650.00,   9, 'Segmentation model fine-tuned on products like yours; samples within two days.', CURDATE() - INTERVAL 53 DAY + INTERVAL 11 HOUR),
 (21, 10, 7,  600.00,  12, 'I can remove backgrounds with an open-source model.', CURDATE() - INTERVAL 52 DAY + INTERVAL 18 HOUR),
 (22, 11, 3,  5500.00, 45, 'Credit risk with explanations per decision, documented for your risk committee.', CURDATE() - INTERVAL 205 DAY + INTERVAL 10 HOUR),
 (23, 11, 8,  5800.00, 50, 'Risk model plus deployment and monitoring.', CURDATE() - INTERVAL 204 DAY + INTERVAL 13 HOUR),
 (24, 12, 9,  1400.00, 30, 'I have trained Sinhala speech recognition and will adapt it to clinic vocabulary.', CURDATE() - INTERVAL 14 DAY + INTERVAL 10 HOUR),
 (25, 19, 8,  2000.00, 30, 'Collaborative filtering plus a ranking model, evaluated offline before launch.', CURDATE() - INTERVAL 70 DAY + INTERVAL 9 HOUR),
 (26, 19, 6,  2300.00, 25, 'I can add LLM-generated product descriptions to the recommendations.', CURDATE() - INTERVAL 69 DAY + INTERVAL 15 HOUR),
 (27, 18, 10, 2500.00, 30, 'Vehicle routing with time windows using OR-Tools.', CURDATE() - INTERVAL 45 DAY + INTERVAL 10 HOUR),
 (28, 13, 6,  1750.00, 18, 'RAG is my main work; I will include an evaluation set of real student questions.', CURDATE() - INTERVAL 4 DAY + INTERVAL 9 HOUR),
 (29, 13, 2,  1700.00, 20, 'Chatbot with retrieval over your handbook and a fallback to the help desk.', CURDATE() - INTERVAL 4 DAY + INTERVAL 14 HOUR),
 (30, 13, 1,  1800.00, 15, 'I will index the handbook and notices and make every answer cite its page.', CURDATE() - INTERVAL 3 DAY + INTERVAL 10 HOUR),
 (31, 13, 7,  1500.00, 21, 'I can build a simple FAQ chatbot.', CURDATE() - INTERVAL 3 DAY + INTERVAL 16 HOUR),
 (32, 14, 3,  1450.00, 10, 'Weekly forecasts per outlet with holiday effects and a Power BI report.', CURDATE() - INTERVAL 8 DAY + INTERVAL 11 HOUR),
 (33, 14, 1,  1450.00,  8, 'I built a similar weekly forecast for a supermarket chain (MAPE 11%).', CURDATE() - INTERVAL 7 DAY + INTERVAL 9 HOUR),
 (34, 15, 5,  3100.00, 25, 'I will train a leaf-disease classifier and export it with TensorFlow Lite.', CURDATE() - INTERVAL 2 DAY + INTERVAL 10 HOUR),
 (35, 15, 1,  3000.00, 28, 'I can train the image model and keep it small enough for offline use.', CURDATE() - INTERVAL 1 DAY + INTERVAL 15 HOUR),
 (36, 16, 1,  2650.00, 18, 'I already know your review data; I will add retrieval over your FAQ pages and a handover threshold.', CURDATE() - INTERVAL 1 DAY + INTERVAL 9 HOUR),
 (37, 16, 2,  2400.00, 21, 'I built WhatsApp bots for two retailers and can include the integration.', CURDATE() - INTERVAL 1 DAY + INTERVAL 11 HOUR),
 (38, 16, 7,  2300.00, 20, 'Simple chatbot with intent matching.', CURDATE() - INTERVAL 1 DAY + INTERVAL 17 HOUR),
 (39, 16, 6,  2900.00, 20, 'LLM-based assistant with guardrails and Sinhala support.', CURDATE() + INTERVAL 0 DAY + INTERVAL 8 HOUR),
 (40, 17, 3,  6200.00, 40, 'Second churn model for your prepaid base, with weekly scoring automated.', CURDATE() + INTERVAL 0 DAY + INTERVAL 7 HOUR);

-- Withdrawn proposals (freelancer changed their mind)
UPDATE proposals SET status = 'WITHDRAWN' WHERE proposal_id IN (31, 38);

-- -------------------------------------------------------------------------------------
-- 10. Assignments (13) — created with the real procedure, so trg_assignments_ai moves each
--     project to IN_PROGRESS, accepts the proposal and rejects the others.
--     CALL sp_accept_proposal(proposal, client, start_date, due_date, agreed_amount)
-- -------------------------------------------------------------------------------------
CALL sp_accept_proposal(1,  11, CURDATE() - INTERVAL 25 DAY,  CURDATE() + INTERVAL 18 DAY,  2400.00);  -- A1  Kavindu  · sentiment analysis
CALL sp_accept_proposal(4,  12, CURDATE() - INTERVAL 22 DAY,  CURDATE() + INTERVAL 5 DAY,   1250.00);  -- A2  Ishara   · invoice OCR
CALL sp_accept_proposal(6,  15, CURDATE() - INTERVAL 110 DAY, CURDATE() - INTERVAL 80 DAY,  1750.00);  -- A3  Kavindu  · sales forecasting
CALL sp_accept_proposal(8,  16, CURDATE() - INTERVAL 95 DAY,  CURDATE() - INTERVAL 70 DAY,   900.00);  -- A4  Malsha   · churn PoC
CALL sp_accept_proposal(10, 11, CURDATE() - INTERVAL 150 DAY, CURDATE() - INTERVAL 120 DAY, 1900.00);  -- A5  Malsha   · segmentation
CALL sp_accept_proposal(12, 13, CURDATE() - INTERVAL 35 DAY,  CURDATE() + INTERVAL 10 DAY,  3000.00);  -- A6  Ravindu  · timetable
CALL sp_accept_proposal(14, 14, CURDATE() - INTERVAL 170 DAY, CURDATE() - INTERVAL 140 DAY, 2200.00);  -- A7  Kavindu  · yield forecast
CALL sp_accept_proposal(16, 17, CURDATE() - INTERVAL 60 DAY,  CURDATE() - INTERVAL 20 DAY,  4000.00);  -- A8  Hiruni   · shelf counting
CALL sp_accept_proposal(18, 18, CURDATE() - INTERVAL 80 DAY,  CURDATE() - INTERVAL 55 DAY,  1600.00);  -- A9  Ravindu  · no-show model
CALL sp_accept_proposal(20, 19, CURDATE() - INTERVAL 50 DAY,  CURDATE() - INTERVAL 40 DAY,   650.00);  -- A10 Hiruni   · background removal
CALL sp_accept_proposal(22, 20, CURDATE() - INTERVAL 200 DAY, CURDATE() - INTERVAL 150 DAY, 5500.00);  -- A11 Malsha   · loan default
CALL sp_accept_proposal(24, 18, CURDATE() - INTERVAL 12 DAY,  CURDATE() + INTERVAL 20 DAY,  1400.00);  -- A12 Ayesha   · voice notes
CALL sp_accept_proposal(25, 19, CURDATE() - INTERVAL 65 DAY,  CURDATE() - INTERVAL 35 DAY,  2000.00);  -- A13 Dineth   · recommendations

-- Work in progress
UPDATE assignments SET progress_percent = 60 WHERE assignment_id = 1;
UPDATE assignments SET progress_percent = 45 WHERE assignment_id = 6;
UPDATE assignments SET progress_percent = 30 WHERE assignment_id IN (8, 12);
UPDATE assignments SET status = 'SUBMITTED', progress_percent = 100 WHERE assignment_id = 2;

-- Completed work: freelancer submits, then the client approves (trg_assignments_au completes the project).
-- Direct UPDATEs are used here (not sp_complete_assignment) so completed_at can be a past date.
UPDATE assignments SET status = 'SUBMITTED', progress_percent = 100 WHERE assignment_id IN (3, 4, 5, 7, 9, 10, 11, 13);
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 82 DAY  + INTERVAL 16 HOUR WHERE assignment_id = 3;
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 72 DAY  + INTERVAL 15 HOUR WHERE assignment_id = 4;
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 121 DAY + INTERVAL 11 HOUR WHERE assignment_id = 5;
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 142 DAY + INTERVAL 10 HOUR WHERE assignment_id = 7;
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 56 DAY  + INTERVAL 17 HOUR WHERE assignment_id = 9;
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 41 DAY  + INTERVAL 12 HOUR WHERE assignment_id = 10;
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 152 DAY + INTERVAL 14 HOUR WHERE assignment_id = 11;
UPDATE assignments SET status = 'COMPLETED', completed_at = CURDATE() - INTERVAL 36 DAY  + INTERVAL 16 HOUR WHERE assignment_id = 13;

-- A client cancels an OPEN project (trg_projects_au logs it and rejects its pending proposal)
UPDATE projects SET status = 'CANCELLED' WHERE project_id = 18;

-- -------------------------------------------------------------------------------------
-- 11. Payments (18) — trg_payments_bi sets platform_fee; trg_payments_ai refreshes the balance.
--     Reference format used by the app: HM-YYYYMMDD-<6-digit id>.
-- -------------------------------------------------------------------------------------
INSERT INTO payments (payment_id, assignment_id, amount, payment_method, payment_status, transaction_ref, paid_at) VALUES
 (1,  3,   875.00, 'CARD',          'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 100 DAY, '%Y%m%d'), '-000001'), CURDATE() - INTERVAL 100 DAY + INTERVAL 10 HOUR),
 (2,  3,   875.00, 'CARD',          'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 81 DAY,  '%Y%m%d'), '-000002'), CURDATE() - INTERVAL 81 DAY  + INTERVAL 11 HOUR),
 (3,  4,   900.00, 'BANK_TRANSFER', 'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 71 DAY,  '%Y%m%d'), '-000003'), CURDATE() - INTERVAL 71 DAY  + INTERVAL 9 HOUR),
 (4,  5,   950.00, 'PAYPAL',        'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 140 DAY, '%Y%m%d'), '-000004'), CURDATE() - INTERVAL 140 DAY + INTERVAL 14 HOUR),
 (5,  5,   950.00, 'PAYPAL',        'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 120 DAY, '%Y%m%d'), '-000005'), CURDATE() - INTERVAL 120 DAY + INTERVAL 15 HOUR),
 (6,  7,  2200.00, 'BANK_TRANSFER', 'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 141 DAY, '%Y%m%d'), '-000006'), CURDATE() - INTERVAL 141 DAY + INTERVAL 10 HOUR),
 (7,  9,   800.00, 'CARD',          'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 70 DAY,  '%Y%m%d'), '-000007'), CURDATE() - INTERVAL 70 DAY  + INTERVAL 16 HOUR),
 (8,  9,   800.00, 'CARD',          'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 55 DAY,  '%Y%m%d'), '-000008'), CURDATE() - INTERVAL 55 DAY  + INTERVAL 10 HOUR),
 (9,  10,  650.00, 'CARD',          'FAILED',    CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 41 DAY,  '%Y%m%d'), '-000009'), CURDATE() - INTERVAL 41 DAY  + INTERVAL 13 HOUR),
 (10, 10,  650.00, 'WALLET',        'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 40 DAY,  '%Y%m%d'), '-000010'), CURDATE() - INTERVAL 40 DAY  + INTERVAL 9 HOUR),
 (11, 11, 2750.00, 'BANK_TRANSFER', 'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 180 DAY, '%Y%m%d'), '-000011'), CURDATE() - INTERVAL 180 DAY + INTERVAL 11 HOUR),
 (12, 11, 2750.00, 'BANK_TRANSFER', 'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 151 DAY, '%Y%m%d'), '-000012'), CURDATE() - INTERVAL 151 DAY + INTERVAL 10 HOUR),
 (13, 13, 1000.00, 'PAYPAL',        'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 50 DAY,  '%Y%m%d'), '-000013'), CURDATE() - INTERVAL 50 DAY  + INTERVAL 12 HOUR),
 (14, 13, 1000.00, 'PAYPAL',        'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 35 DAY,  '%Y%m%d'), '-000014'), CURDATE() - INTERVAL 35 DAY  + INTERVAL 10 HOUR),
 (15, 1,   960.00, 'CARD',          'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 6 DAY,   '%Y%m%d'), '-000015'), CURDATE() - INTERVAL 6 DAY   + INTERVAL 14 HOUR),
 (16, 6,  1000.00, 'BANK_TRANSFER', 'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 20 DAY,  '%Y%m%d'), '-000016'), CURDATE() - INTERVAL 20 DAY  + INTERVAL 10 HOUR),
 (17, 6,   300.00, 'CARD',          'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 18 DAY,  '%Y%m%d'), '-000017'), CURDATE() - INTERVAL 18 DAY  + INTERVAL 15 HOUR),
 (18, 8,  1200.00, 'BANK_TRANSFER', 'COMPLETED', CONCAT('HM-', DATE_FORMAT(CURDATE() - INTERVAL 45 DAY,  '%Y%m%d'), '-000018'), CURDATE() - INTERVAL 45 DAY  + INTERVAL 11 HOUR);

-- An admin refunds a mistaken payment: trg_payments_au lowers the assignment balance again.
UPDATE payments SET payment_status = 'REFUNDED' WHERE payment_id = 17;

-- -------------------------------------------------------------------------------------
-- 12. Disputes (10) — raised by a party of the assignment; closed ones name the admin.
-- -------------------------------------------------------------------------------------
INSERT INTO disputes (dispute_id, assignment_id, raised_by, reason, description, status, resolution, resolved_by, raised_at, resolved_at) VALUES
 (1,  8,  17, 'DEADLINE',      'The due date has passed. No update for three weeks and the shared repository has not changed.', 'RESOLVED',
      'The freelancer did not respond within 5 days. The assignment is cancelled; the $1,200 already paid stays with the freelancer for the work delivered.', 21,
      CURDATE() - INTERVAL 15 DAY + INTERVAL 10 HOUR, CURDATE() - INTERVAL 10 DAY + INTERVAL 16 HOUR),
 (2,  6,  10, 'PAYMENT',       'The first milestone was delivered two weeks ago but only part of it has been paid.', 'OPEN', NULL, NULL,
      CURDATE() - INTERVAL 4 DAY + INTERVAL 9 HOUR, NULL),
 (3,  10, 19, 'QUALITY',       'About 150 images still show a grey halo around transparent bottles.', 'UNDER_REVIEW', NULL, NULL,
      CURDATE() - INTERVAL 38 DAY + INTERVAL 14 HOUR, NULL),
 (4,  9,  18, 'COMMUNICATION', 'Weekly updates stopped for ten days in the middle of the project.', 'RESOLVED',
      'Both sides agreed on a fixed weekly call. No change to payment.', 22,
      CURDATE() - INTERVAL 65 DAY + INTERVAL 11 HOUR, CURDATE() - INTERVAL 60 DAY + INTERVAL 15 HOUR),
 (5,  1,  1,  'COMMUNICATION', 'The labelled review sample promised in week one has not been shared yet.', 'OPEN', NULL, NULL,
      CURDATE() - INTERVAL 3 DAY + INTERVAL 16 HOUR, NULL),
 (6,  2,  12, 'QUALITY',       'Line items on handwritten delivery notes are often missed.', 'OPEN', NULL, NULL,
      CURDATE() - INTERVAL 1 DAY + INTERVAL 10 HOUR, NULL),
 (7,  4,  3,  'PAYMENT',       'The final payment was delayed by two weeks after approval.', 'RESOLVED',
      'The client paid the full amount; the delay was a bank holiday issue.', 21,
      CURDATE() - INTERVAL 75 DAY + INTERVAL 9 HOUR, CURDATE() - INTERVAL 71 DAY + INTERVAL 12 HOUR),
 (8,  11, 20, 'QUALITY',       'The model approves too many risky applications.', 'REJECTED',
      'The evaluation report shows the agreed accuracy was met; the threshold can be changed by the client.', 22,
      CURDATE() - INTERVAL 160 DAY + INTERVAL 10 HOUR, CURDATE() - INTERVAL 155 DAY + INTERVAL 14 HOUR),
 (9,  13, 8,  'PAYMENT',       'The second milestone shows as paid twice in my statement.', 'RESOLVED',
      'Checked the payment records: only one payment was completed; the statement view was corrected.', 21,
      CURDATE() - INTERVAL 35 DAY + INTERVAL 12 HOUR, CURDATE() - INTERVAL 33 DAY + INTERVAL 10 HOUR),
 (10, 12, 9,  'OTHER',         'I cannot access the clinic audio files from outside the clinic network.', 'UNDER_REVIEW', NULL, NULL,
      CURDATE() - INTERVAL 2 DAY + INTERVAL 11 HOUR, NULL);

-- The admin's decision on dispute 1 cancels the assignment (D-015):
-- trg_assignments_au cancels the project, trg_projects_au logs it.
UPDATE assignments SET status = 'CANCELLED' WHERE assignment_id = 8;

-- -------------------------------------------------------------------------------------
-- 13. Reviews (16) — both directions for the 8 completed assignments (trg_reviews_bi checks
--     that each assignment is COMPLETED).
-- -------------------------------------------------------------------------------------
INSERT INTO reviews (assignment_id, reviewer_role, rating, comment, created_at) VALUES
 (3,  'CLIENT',     5, 'Clear communication and a well-documented model.',                     CURDATE() - INTERVAL 80 DAY  + INTERVAL 10 HOUR),
 (3,  'FREELANCER', 5, 'Fast answers and clean historical data.',                               CURDATE() - INTERVAL 80 DAY  + INTERVAL 12 HOUR),
 (4,  'CLIENT',     5, 'Explained the churn drivers in a way our managers understood.',         CURDATE() - INTERVAL 70 DAY  + INTERVAL 9 HOUR),
 (4,  'FREELANCER', 4, 'Good brief; data access took a few days.',                              CURDATE() - INTERVAL 70 DAY  + INTERVAL 11 HOUR),
 (5,  'CLIENT',     4, 'Useful segments; the first draft needed more detail.',                  CURDATE() - INTERVAL 119 DAY + INTERVAL 15 HOUR),
 (5,  'FREELANCER', 5, 'Quick feedback and clear requirements.',                                CURDATE() - INTERVAL 119 DAY + INTERVAL 16 HOUR),
 (7,  'CLIENT',     4, 'Accurate forecasts; delivered two days late.',                          CURDATE() - INTERVAL 140 DAY + INTERVAL 10 HOUR),
 (7,  'FREELANCER', 4, 'Helpful estate team.',                                                  CURDATE() - INTERVAL 140 DAY + INTERVAL 14 HOUR),
 (9,  'CLIENT',     4, 'Good model; updates were irregular for a while.',                       CURDATE() - INTERVAL 54 DAY  + INTERVAL 9 HOUR),
 (9,  'FREELANCER', 5, 'Very organised clinic team.',                                           CURDATE() - INTERVAL 54 DAY  + INTERVAL 10 HOUR),
 (10, 'CLIENT',     3, 'Most images were good; transparent products needed rework.',           CURDATE() - INTERVAL 39 DAY  + INTERVAL 18 HOUR),
 (10, 'FREELANCER', 2, 'Requirements changed after delivery.',                                  CURDATE() - INTERVAL 39 DAY  + INTERVAL 19 HOUR),
 (11, 'CLIENT',     5, 'Excellent documentation for our risk committee.',                       CURDATE() - INTERVAL 150 DAY + INTERVAL 10 HOUR),
 (11, 'FREELANCER', 4, 'Professional team, long approval process.',                             CURDATE() - INTERVAL 150 DAY + INTERVAL 13 HOUR),
 (13, 'CLIENT',     5, 'Recommendations increased basket size in the first week.',             CURDATE() - INTERVAL 34 DAY  + INTERVAL 11 HOUR),
 (13, 'FREELANCER', 4, 'Clear goals; product data needed some cleaning.',                      CURDATE() - INTERVAL 34 DAY  + INTERVAL 12 HOUR);

-- -------------------------------------------------------------------------------------
-- 14. Final account state: one freelancer is suspended (after his proposals were sent)
-- -------------------------------------------------------------------------------------
UPDATE users SET account_status = 'SUSPENDED' WHERE user_id = 7;

-- -------------------------------------------------------------------------------------
-- 15. Seed-only clean-up: the status log was written by trg_projects_au at import time.
--     Move each entry to the date the change really happened in the story above.
-- -------------------------------------------------------------------------------------
UPDATE project_status_log l
  JOIN proposals   pr ON pr.project_id = l.project_id AND pr.status = 'ACCEPTED'
  JOIN assignments a  ON a.proposal_id = pr.proposal_id
   SET l.changed_at = CASE l.new_status
                          WHEN 'IN_PROGRESS' THEN a.start_date + INTERVAL 9 HOUR
                          WHEN 'COMPLETED'   THEN a.completed_at
                          ELSE l.changed_at
                      END;
UPDATE project_status_log SET changed_at = CURDATE() - INTERVAL 10 DAY + INTERVAL 16 HOUR WHERE project_id = 8  AND new_status = 'CANCELLED';
UPDATE project_status_log SET changed_at = CURDATE() - INTERVAL 40 DAY + INTERVAL 10 HOUR WHERE project_id = 18 AND new_status = 'CANCELLED';



-- Both host names, because PHP on Windows may connect as 'localhost' or '127.0.0.1'.
CREATE USER IF NOT EXISTS 'hiremind_app'@'localhost' IDENTIFIED BY 'HireMind@Local1';
CREATE USER IF NOT EXISTS 'hiremind_app'@'127.0.0.1' IDENTIFIED BY 'HireMind@Local1';

GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON hiremind_db.* TO 'hiremind_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON hiremind_db.* TO 'hiremind_app'@'127.0.0.1';

FLUSH PRIVILEGES;
