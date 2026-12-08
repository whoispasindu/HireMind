<?php
/**
 * HireMind — includes/data/proposals.php
 * Purpose : Proposals and assignments: sending (trg_proposals_bi), withdrawing, listing,
 *           suggested freelancers (sp_find_freelancers_by_skills), accepting (sp_accept_proposal →
 *           trg_assignments_ai), progress and submission, requesting changes, completing
 *           (sp_complete_assignment → trg_assignments_au).
 * Owner   : Area C. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

// ---------------------------------------------------------------- proposals (freelancer side)

/** The freelancer's own proposal for a project, if any. */
function fetch_freelancer_proposal_for_project(PDO $db, int $freelancerId, int $projectId): ?array
{
    $stmt = $db->prepare('SELECT * FROM proposals WHERE freelancer_id = ? AND project_id = ?');
    $stmt->execute([$freelancerId, $projectId]);
    return $stmt->fetch() ?: null;
}

/** trg_proposals_bi checks OPEN project, deadline and ACTIVE account; UNIQUE stops duplicates. */
function submit_proposal(PDO $db, int $freelancerId, int $projectId, string $bid, int $days, string $letter): void
{
    $db->prepare('INSERT INTO proposals (project_id, freelancer_id, bid_amount, estimated_days, cover_letter) VALUES (?, ?, ?, ?, ?)')
       ->execute([$projectId, $freelancerId, $bid, $days, $letter]);
}

/** Only the owner can withdraw, and only while it is PENDING. Returns false if nothing changed. */
function withdraw_proposal(PDO $db, int $freelancerId, int $proposalId): bool
{
    $stmt = $db->prepare("UPDATE proposals SET status = 'WITHDRAWN' WHERE proposal_id = ? AND freelancer_id = ? AND status = 'PENDING'");
    $stmt->execute([$proposalId, $freelancerId]);
    return $stmt->rowCount() > 0;
}

function fetch_freelancer_proposals(PDO $db, int $freelancerId): array
{
    $stmt = $db->prepare(
        "SELECT pr.*, p.title, p.status AS project_status, p.budget, p.deadline,
                COALESCE(c.organization_name, u.full_name) AS client_name,
                (SELECT a.assignment_id FROM assignments a WHERE a.proposal_id = pr.proposal_id) AS assignment_id
           FROM proposals pr
           JOIN projects p ON p.project_id = pr.project_id
           JOIN clients c  ON c.client_id = p.client_id
           JOIN users u    ON u.user_id = c.client_id
          WHERE pr.freelancer_id = ?
          ORDER BY FIELD(pr.status, 'PENDING', 'ACCEPTED', 'REJECTED', 'WITHDRAWN'), pr.submitted_at DESC"
    );
    $stmt->execute([$freelancerId]);
    return $stmt->fetchAll();
}

function fetch_pending_proposal_totals(PDO $db, int $freelancerId): array
{
    $stmt = $db->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(bid_amount), 0) AS total FROM proposals WHERE freelancer_id = ? AND status = 'PENDING'");
    $stmt->execute([$freelancerId]);
    return $stmt->fetch();
}

// ---------------------------------------------------------------- proposals (client side)

/** All proposals for a project with the freelancer's rating and skill match (CL-4). */
function fetch_project_proposals(PDO $db, int $projectId): array
{
    $stmt = $db->prepare(
        "SELECT pr.*, u.full_name, u.account_status, f.headline, f.availability,
                fn_freelancer_rating(pr.freelancer_id) AS rating,
                (SELECT COUNT(*) FROM reviews r JOIN assignments a ON a.assignment_id = r.assignment_id
                   JOIN proposals x ON x.proposal_id = a.proposal_id
                  WHERE x.freelancer_id = pr.freelancer_id AND r.reviewer_role = 'CLIENT') AS reviews_count,
                fn_skill_match_percent(pr.freelancer_id, pr.project_id) AS match_percent
           FROM proposals pr
           JOIN users u       ON u.user_id = pr.freelancer_id
           JOIN freelancers f ON f.freelancer_id = pr.freelancer_id
          WHERE pr.project_id = ?
          ORDER BY FIELD(pr.status, 'ACCEPTED', 'PENDING', 'REJECTED', 'WITHDRAWN'), match_percent DESC, pr.submitted_at"
    );
    $stmt->execute([$projectId]);
    return $stmt->fetchAll();
}

/** Ranked suggestions from the stored procedure. closeCursor() frees the connection for the next query. */
function fetch_suggested_freelancers(PDO $db, int $projectId): array
{
    $stmt = $db->prepare('CALL sp_find_freelancers_by_skills(?)');
    $stmt->execute([$projectId]);
    $rows = $stmt->fetchAll();
    $stmt->closeCursor();
    return $rows;
}

/**
 * The client chooses a freelancer (CL-5). The procedure checks ownership, PENDING and OPEN in its
 * own transaction; trg_assignments_ai then starts the project and rejects the other proposals.
 */
function accept_proposal(PDO $db, int $proposalId, int $clientId, string $start, string $due, string $amount): void
{
    $stmt = $db->prepare('CALL sp_accept_proposal(?, ?, ?, ?, ?)');
    $stmt->execute([$proposalId, $clientId, $start, $due, $amount]);
    $stmt->closeCursor();
}

// ---------------------------------------------------------------- assignments

/** The assignment created from a proposal (RESULTS_IN is 1:1), or 0 if none yet. */
function assignment_id_for_proposal(PDO $db, int $proposalId): int
{
    $stmt = $db->prepare('SELECT assignment_id FROM assignments WHERE proposal_id = ?');
    $stmt->execute([$proposalId]);
    return (int) $stmt->fetchColumn();
}

/** One assignment with project, client and freelancer — used for ownership checks on both sides. */
function fetch_assignment(PDO $db, int $assignmentId): ?array
{
    $stmt = $db->prepare(
        "SELECT a.*, pr.freelancer_id, pr.bid_amount, pr.project_id, p.title, p.client_id, p.status AS project_status,
                fu.full_name AS freelancer_name, COALESCE(c.organization_name, cu.full_name) AS client_name,
                DATEDIFF(a.due_date, CURDATE()) AS days_left
           FROM assignments a
           JOIN proposals pr ON pr.proposal_id = a.proposal_id
           JOIN projects p   ON p.project_id = pr.project_id
           JOIN clients c    ON c.client_id = p.client_id
           JOIN users cu     ON cu.user_id = c.client_id
           JOIN users fu     ON fu.user_id = pr.freelancer_id
          WHERE a.assignment_id = ?"
    );
    $stmt->execute([$assignmentId]);
    return $stmt->fetch() ?: null;
}

/** All of a freelancer's assignments, open ones first (FR-5). */
function fetch_freelancer_assignments(PDO $db, int $freelancerId, bool $openOnly = false): array
{
    $stmt = $db->prepare(
        "SELECT a.assignment_id, a.status, a.progress_percent, a.start_date, a.due_date, a.completed_at,
                a.agreed_amount, a.amount_paid, a.payment_status,
                p.project_id, p.title, COALESCE(c.organization_name, u.full_name) AS client_name
           FROM assignments a
           JOIN proposals pr ON pr.proposal_id = a.proposal_id
           JOIN projects p   ON p.project_id = pr.project_id
           JOIN clients c    ON c.client_id = p.client_id
           JOIN users u      ON u.user_id = c.client_id
          WHERE pr.freelancer_id = ?" . ($openOnly ? " AND a.status IN ('ACTIVE', 'SUBMITTED')" : '') . "
          ORDER BY FIELD(a.status, 'ACTIVE', 'SUBMITTED', 'COMPLETED', 'CANCELLED'), a.due_date"
    );
    $stmt->execute([$freelancerId]);
    return $stmt->fetchAll();
}

/** Dashboard list: ACTIVE and SUBMITTED only. */
function fetch_freelancer_open_assignments(PDO $db, int $freelancerId): array
{
    return fetch_freelancer_assignments($db, $freelancerId, true);
}

/**
 * The freelancer reports progress, and can mark the work as submitted (progress 100).
 * Ownership and status are checked first, then a single-table UPDATE runs (no JOIN, so the
 * assignment triggers never meet a table that is still in use — see error 1442 in section 3).
 * Returns an error message, or null on success.
 */
function update_assignment_progress(PDO $db, int $freelancerId, int $assignmentId, int $progress, bool $submit): ?string
{
    $a = fetch_assignment($db, $assignmentId);
    if ($a === null || (int) $a['freelancer_id'] !== $freelancerId) {
        return 'Assignment not found.';
    }
    if (!in_array($a['status'], ['ACTIVE', 'SUBMITTED'], true)) {
        return 'This assignment is ' . strtolower($a['status']) . ' and can no longer be changed.';
    }
    $db->prepare('UPDATE assignments SET progress_percent = ?, status = ? WHERE assignment_id = ?')
       ->execute([$submit ? 100 : $progress, $submit ? 'SUBMITTED' : 'ACTIVE', $assignmentId]);
    return null;
}

/** The client sends submitted work back for changes (SUBMITTED → ACTIVE, D-016). */
function request_changes(PDO $db, int $clientId, int $assignmentId): bool
{
    $a = fetch_assignment($db, $assignmentId);
    if ($a === null || (int) $a['client_id'] !== $clientId || $a['status'] !== 'SUBMITTED') {
        return false;
    }
    $db->prepare("UPDATE assignments SET status = 'ACTIVE' WHERE assignment_id = ?")->execute([$assignmentId]);
    return true;
}

/** The client approves submitted work; the procedure checks ownership and SUBMITTED status. */
function complete_assignment(PDO $db, int $assignmentId, int $clientId): void
{
    $stmt = $db->prepare('CALL sp_complete_assignment(?, ?)');
    $stmt->execute([$assignmentId, $clientId]);
    $stmt->closeCursor();
}

/** Things a client should act on: submitted work to approve and new proposals to review. */
function fetch_client_attention(PDO $db, int $clientId): array
{
    $stmt = $db->prepare(
        "SELECT 'submitted' AS kind, a.assignment_id AS ref_id, p.project_id, p.title, u.full_name AS person, NULL AS n
           FROM assignments a
           JOIN proposals pr ON pr.proposal_id = a.proposal_id
           JOIN projects p   ON p.project_id = pr.project_id
           JOIN users u      ON u.user_id = pr.freelancer_id
          WHERE p.client_id = :c1 AND a.status = 'SUBMITTED'
         UNION ALL
         SELECT 'proposals', p.project_id, p.project_id, p.title, NULL, COUNT(*)
           FROM projects p JOIN proposals pr ON pr.project_id = p.project_id
          WHERE p.client_id = :c2 AND p.status = 'OPEN' AND pr.status = 'PENDING'
          GROUP BY p.project_id, p.title"
    );
    $stmt->execute([':c1' => $clientId, ':c2' => $clientId]);
    return $stmt->fetchAll();
}
