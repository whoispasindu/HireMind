<?php
/**
 * HireMind — includes/data/accounts.php
 * Purpose : Data access for users, freelancer and client profiles, and the admin user list.
 *           Tables: users, freelancers, clients (and disputes from P6).
 * Owner   : Area A. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

function find_user_by_email(PDO $db, string $email): ?array
{
    $stmt = $db->prepare('SELECT user_id, full_name, email, password_hash, role, account_status FROM users WHERE email = ?');
    $stmt->execute([$email]);
    return $stmt->fetch() ?: null;
}

/**
 * Creates the user row and the matching subtype row in ONE transaction, so there is never a
 * user without a profile. The composite FK (D-011) guarantees the profile matches the role.
 * Returns the new user's ID. Throws PDOException on any rule violation.
 */
function register_account(PDO $db, string $role, array $data): int
{
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO users (full_name, email, password_hash, phone, role) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $data['full_name'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['phone'] !== '' ? $data['phone'] : null,
            $role,
        ]);
        $userId = (int) $db->lastInsertId();

        if ($role === 'FREELANCER') {
            $stmt = $db->prepare('INSERT INTO freelancers (freelancer_id, headline, hourly_rate, experience_years, country) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$userId, $data['headline'], $data['hourly_rate'], $data['experience_years'], $data['country']]);
        } else {
            $stmt = $db->prepare('INSERT INTO clients (client_id, client_type, organization_name, industry, country) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $userId,
                $data['client_type'],
                $data['organization_name'] !== '' ? $data['organization_name'] : null,
                $data['industry'] !== '' ? $data['industry'] : null,
                $data['country'],
            ]);
        }
        $db->commit();
        return $userId;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function fetch_freelancer_profile(PDO $db, int $freelancerId): ?array
{
    $stmt = $db->prepare(
        'SELECT u.user_id, u.full_name, u.email, u.phone, u.created_at,
                f.headline, f.bio, f.hourly_rate, f.experience_years, f.country, f.availability
           FROM users u JOIN freelancers f ON f.freelancer_id = u.user_id
          WHERE u.user_id = ?'
    );
    $stmt->execute([$freelancerId]);
    return $stmt->fetch() ?: null;
}

function update_freelancer_profile(PDO $db, int $freelancerId, array $d): void
{
    $db->beginTransaction();
    try {
        $db->prepare('UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?')
           ->execute([$d['full_name'], $d['phone'] !== '' ? $d['phone'] : null, $freelancerId]);
        $db->prepare('UPDATE freelancers SET headline = ?, bio = ?, hourly_rate = ?, experience_years = ?, country = ?, availability = ?
                       WHERE freelancer_id = ?')
           ->execute([$d['headline'], $d['bio'] !== '' ? $d['bio'] : null, $d['hourly_rate'], $d['experience_years'],
                      $d['country'], $d['availability'], $freelancerId]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function fetch_client_profile(PDO $db, int $clientId): ?array
{
    $stmt = $db->prepare(
        'SELECT u.user_id, u.full_name, u.email, u.phone, u.created_at,
                c.client_type, c.organization_name, c.industry, c.website, c.country
           FROM users u JOIN clients c ON c.client_id = u.user_id
          WHERE u.user_id = ?'
    );
    $stmt->execute([$clientId]);
    return $stmt->fetch() ?: null;
}

function update_client_profile(PDO $db, int $clientId, array $d): void
{
    $db->beginTransaction();
    try {
        $db->prepare('UPDATE users SET full_name = ?, phone = ? WHERE user_id = ?')
           ->execute([$d['full_name'], $d['phone'] !== '' ? $d['phone'] : null, $clientId]);
        $db->prepare('UPDATE clients SET client_type = ?, organization_name = ?, industry = ?, website = ?, country = ? WHERE client_id = ?')
           ->execute([$d['client_type'], $d['organization_name'] !== '' ? $d['organization_name'] : null,
                      $d['industry'] !== '' ? $d['industry'] : null, $d['website'] !== '' ? $d['website'] : null,
                      $d['country'], $clientId]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * Staff (admin/manager) profile. Staff have no subtype table (D-011), so this reads `users` only.
 * `disputes_decided` counts the RESOLVES relationship (disputes.resolved_by); it is 0 for managers.
 */
function fetch_staff_profile(PDO $db, int $userId): ?array
{
    $stmt = $db->prepare(
        "SELECT u.user_id, u.full_name, u.email, u.phone, u.role, u.account_status, u.created_at,
                (SELECT COUNT(*) FROM disputes d WHERE d.resolved_by = u.user_id) AS disputes_decided
           FROM users u
          WHERE u.user_id = ? AND u.role IN ('ADMIN', 'MANAGER')"
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function update_staff_profile(PDO $db, int $userId, string $fullName, string $phone): void
{
    $db->prepare("UPDATE users SET full_name = ?, phone = ? WHERE user_id = ? AND role IN ('ADMIN', 'MANAGER')")
       ->execute([$fullName, $phone !== '' ? $phone : null, $userId]);
}

// ---------------------------------------------------------------- admin: user management (AD-1)

/** Users filtered by search text, role and status. Organisation name shown for clients. */
function fetch_users(PDO $db, string $search, string $role, string $status): array
{
    $sql = 'SELECT u.user_id, u.full_name, u.email, u.role, u.account_status, u.created_at, c.organization_name
              FROM users u LEFT JOIN clients c ON c.client_id = u.user_id
             WHERE 1 = 1';
    $params = [];
    if ($search !== '') {
        $sql .= ' AND (u.full_name LIKE :q1 OR u.email LIKE :q2 OR c.organization_name LIKE :q3)';
        $params[':q1'] = $params[':q2'] = $params[':q3'] = '%' . $search . '%';
    }
    if ($role !== '') {
        $sql .= ' AND u.role = :role';
        $params[':role'] = $role;
    }
    if ($status !== '') {
        $sql .= ' AND u.account_status = :status';
        $params[':status'] = $status;
    }
    $sql .= ' ORDER BY FIELD(u.role, "FREELANCER", "CLIENT", "ADMIN", "MANAGER"), u.full_name';
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function count_users(PDO $db): array
{
    return $db->query(
        "SELECT SUM(role = 'FREELANCER') AS freelancers, SUM(role = 'CLIENT') AS clients,
                SUM(role IN ('ADMIN', 'MANAGER')) AS staff, SUM(account_status = 'SUSPENDED') AS suspended
           FROM users"
    )->fetch();
}

/**
 * Suspend or reactivate a freelancer/client account. Staff accounts cannot be changed here,
 * and the WHERE clause makes that rule part of the UPDATE itself.
 * Returns false when nothing was changed (unknown user or a staff account).
 */
function set_account_status(PDO $db, int $userId, string $status): bool
{
    $stmt = $db->prepare("UPDATE users SET account_status = ? WHERE user_id = ? AND role IN ('FREELANCER', 'CLIENT')");
    $stmt->execute([$status, $userId]);
    return $stmt->rowCount() > 0;
}

function fetch_recent_users(PDO $db, int $limit): array
{
    $stmt = $db->prepare('SELECT user_id, full_name, email, role, account_status, created_at FROM users ORDER BY created_at DESC LIMIT ?');
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// ---------------------------------------------------------------- disputes (raised in P5, resolved in P6)

const DISPUTE_REASONS = ['QUALITY' => 'Quality of work', 'DEADLINE' => 'Missed deadline', 'PAYMENT' => 'Payment',
                         'COMMUNICATION' => 'Communication', 'OTHER' => 'Something else'];

/**
 * A party of the assignment reports a problem. The page has already checked that $userId is the
 * assignment's client or freelancer (the database cannot express that rule — see Known issues).
 */
function raise_dispute(PDO $db, int $assignmentId, int $userId, string $reason, string $description): void
{
    $db->prepare('INSERT INTO disputes (assignment_id, raised_by, reason, description) VALUES (?, ?, ?, ?)')
       ->execute([$assignmentId, $userId, $reason, $description]);
}

function fetch_assignment_disputes(PDO $db, int $assignmentId): array
{
    $stmt = $db->prepare(
        'SELECT d.*, u.full_name AS raised_by_name, r.full_name AS resolved_by_name
           FROM disputes d JOIN users u ON u.user_id = d.raised_by LEFT JOIN users r ON r.user_id = d.resolved_by
          WHERE d.assignment_id = ? ORDER BY d.raised_at DESC'
    );
    $stmt->execute([$assignmentId]);
    return $stmt->fetchAll();
}

/** All disputes for the admin list, newest first, optionally one status. */
function fetch_disputes(PDO $db, string $status): array
{
    $stmt = $db->prepare(
        "SELECT d.dispute_id, d.reason, d.status, d.raised_at, d.resolved_at, u.role AS raised_by_role,
                u.full_name AS raised_by_name, p.title AS project_title
           FROM disputes d
           JOIN users u       ON u.user_id = d.raised_by
           JOIN assignments a ON a.assignment_id = d.assignment_id
           JOIN proposals pr  ON pr.proposal_id = a.proposal_id
           JOIN projects p    ON p.project_id = pr.project_id
          WHERE (:s1 = '' OR d.status = :s2)
          ORDER BY FIELD(d.status, 'OPEN', 'UNDER_REVIEW', 'RESOLVED', 'REJECTED'), d.raised_at DESC"
    );
    $stmt->execute([':s1' => $status, ':s2' => $status]);
    return $stmt->fetchAll();
}

/** One dispute with its assignment, project and both parties. */
function fetch_dispute(PDO $db, int $disputeId): ?array
{
    $stmt = $db->prepare(
        "SELECT d.*, u.full_name AS raised_by_name, u.role AS raised_by_role, r.full_name AS resolved_by_name,
                a.status AS assignment_status, a.progress_percent, a.agreed_amount, a.amount_paid, a.due_date,
                p.project_id, p.title AS project_title, p.status AS project_status,
                COALESCE(c.organization_name, cu.full_name) AS client_name, fu.full_name AS freelancer_name
           FROM disputes d
           JOIN users u       ON u.user_id = d.raised_by
           LEFT JOIN users r  ON r.user_id = d.resolved_by
           JOIN assignments a ON a.assignment_id = d.assignment_id
           JOIN proposals pr  ON pr.proposal_id = a.proposal_id
           JOIN projects p    ON p.project_id = pr.project_id
           JOIN clients c     ON c.client_id = p.client_id
           JOIN users cu      ON cu.user_id = c.client_id
           JOIN users fu      ON fu.user_id = pr.freelancer_id
          WHERE d.dispute_id = ?"
    );
    $stmt->execute([$disputeId]);
    return $stmt->fetch() ?: null;
}

/**
 * Admin decision on a dispute (AD-5). Closing it (RESOLVED/REJECTED) records the resolution, the
 * admin and the time — chk_disputes_resolution requires all three. Optionally cancels the
 * assignment (D-015): trg_assignments_au then cancels the project and trg_projects_au logs it.
 * Everything happens in one transaction.
 */
function resolve_dispute(PDO $db, int $disputeId, int $adminId, string $status, string $resolution, bool $cancelAssignment): void
{
    $closing = in_array($status, ['RESOLVED', 'REJECTED'], true);
    $db->beginTransaction();
    try {
        $db->prepare('UPDATE disputes SET status = ?, resolution = ?, resolved_by = ?, resolved_at = ? WHERE dispute_id = ?')
           ->execute([$status, $resolution !== '' ? $resolution : null, $closing ? $adminId : null,
                      $closing ? date('Y-m-d H:i:s') : null, $disputeId]);
        if ($cancelAssignment) {
            // Look the ID up first and keep the UPDATE single-table (the trigger chain that follows
            // must not meet a table this statement is still using — error 1442).
            $stmt = $db->prepare('SELECT assignment_id FROM disputes WHERE dispute_id = ?');
            $stmt->execute([$disputeId]);
            $db->prepare("UPDATE assignments SET status = 'CANCELLED' WHERE assignment_id = ? AND status IN ('ACTIVE', 'SUBMITTED')")
               ->execute([(int) $stmt->fetchColumn()]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/** Open and under-review disputes with project and people (admin dashboard). */
function fetch_active_disputes(PDO $db, int $limit): array
{
    $stmt = $db->prepare(
        "SELECT d.dispute_id, d.reason, d.status, d.raised_at, u.full_name AS raised_by_name, p.title AS project_title
           FROM disputes d
           JOIN users u        ON u.user_id = d.raised_by
           JOIN assignments a  ON a.assignment_id = d.assignment_id
           JOIN proposals pr   ON pr.proposal_id = a.proposal_id
           JOIN projects p     ON p.project_id = pr.project_id
          WHERE d.status IN ('OPEN', 'UNDER_REVIEW')
          ORDER BY d.raised_at DESC
          LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
