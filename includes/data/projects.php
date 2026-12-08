<?php
/**
 * HireMind — includes/data/projects.php
 * Purpose : Projects: posting (sp_create_project + requirements in one transaction), browsing
 *           (vw_open_projects + fn_skill_match_percent), detail, a client's own list, cancelling.
 * Owner   : Area B. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

const BUDGET_BANDS = [
    'lt1000' => ['Up to $1,000', 'v.budget <= 1000'],
    '1to5'   => ['$1,000 – $5,000', 'v.budget > 1000 AND v.budget <= 5000'],
    'gt5000' => ['Over $5,000', 'v.budget > 5000'],
];
const PROJECT_SORTS = [
    'match'    => ['Best skill match', 'match_percent DESC, v.deadline'],
    'newest'   => ['Newest first', 'v.posted_at DESC'],
    'deadline' => ['Deadline soonest', 'v.deadline'],
    'budget'   => ['Highest budget', 'v.budget DESC'],
];

/**
 * Open projects for the browse page, with this freelancer's skill match.
 * $f keys: q, category (int|null), skill (int|null), budget (BUDGET_BANDS key), sort (PROJECT_SORTS key).
 * Only fixed SQL fragments from the constants above are concatenated; user values are bound.
 * Returns ['rows' => [...], 'total' => int].
 */
function fetch_open_projects(PDO $db, array $f, int $freelancerId, int $limit, int $offset): array
{
    $where = ['1 = 1'];
    $params = [];
    if ($f['q'] !== '') {
        $where[] = '(v.title LIKE :q1 OR v.description LIKE :q2 OR v.required_skills LIKE :q3 OR v.client_name LIKE :q4)';
        $params[':q1'] = $params[':q2'] = $params[':q3'] = $params[':q4'] = '%' . $f['q'] . '%';
    }
    if ($f['category'] !== null) {
        $where[] = 'v.category_id = :cat';
        $params[':cat'] = $f['category'];
    }
    if ($f['skill'] !== null) {
        $where[] = 'FIND_IN_SET(:skill, v.skill_ids) > 0';
        $params[':skill'] = $f['skill'];
    }
    if (isset(BUDGET_BANDS[$f['budget']])) {
        $where[] = BUDGET_BANDS[$f['budget']][1];
    }
    $whereSql = implode(' AND ', $where);

    $count = $db->prepare("SELECT COUNT(*) FROM vw_open_projects v WHERE $whereSql");
    $count->execute($params);

    $order = PROJECT_SORTS[$f['sort']][1] ?? PROJECT_SORTS['match'][1];
    $stmt = $db->prepare(
        "SELECT v.*, fn_skill_match_percent(:me, v.project_id) AS match_percent
           FROM vw_open_projects v
          WHERE $whereSql
          ORDER BY $order
          LIMIT :lim OFFSET :off"
    );
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':me', $freelancerId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return ['rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
}

/** Open projects ranked by how well they match this freelancer's skills (dashboard). */
function fetch_matching_open_projects(PDO $db, int $freelancerId, int $limit): array
{
    $stmt = $db->prepare(
        'SELECT v.*, fn_skill_match_percent(:f1, v.project_id) AS match_percent
           FROM vw_open_projects v
          WHERE fn_skill_match_percent(:f2, v.project_id) > 0
          ORDER BY match_percent DESC, v.deadline
          LIMIT :lim'
    );
    $stmt->bindValue(':f1', $freelancerId, PDO::PARAM_INT);
    $stmt->bindValue(':f2', $freelancerId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function count_open_projects(PDO $db): int
{
    return (int) $db->query('SELECT COUNT(*) FROM vw_open_projects')->fetchColumn();
}

/** One project with its client, service and category (any status). */
function fetch_project(PDO $db, int $projectId): ?array
{
    $stmt = $db->prepare(
        'SELECT p.*, v.service_name, c.category_name, cl.client_type,
                COALESCE(cl.organization_name, u.full_name) AS client_name,
                (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id AND pr.status <> "WITHDRAWN") AS proposal_count,
                (SELECT rating_received FROM vw_client_summary s WHERE s.client_id = p.client_id) AS client_rating,
                DATEDIFF(p.deadline, CURDATE()) AS days_left
           FROM projects p
           JOIN ai_services v   ON v.service_id = p.service_id
           JOIN ai_categories c ON c.category_id = v.category_id
           JOIN clients cl      ON cl.client_id = p.client_id
           JOIN users u         ON u.user_id = cl.client_id
          WHERE p.project_id = ?'
    );
    $stmt->execute([$projectId]);
    return $stmt->fetch() ?: null;
}

function fetch_project_requirements(PDO $db, int $projectId): array
{
    $stmt = $db->prepare('SELECT req_no, requirement_text, is_mandatory FROM project_requirements WHERE project_id = ? ORDER BY req_no');
    $stmt->execute([$projectId]);
    return $stmt->fetchAll();
}

/** Required skills; when a freelancer is given, also whether they have each one and at what level. */
function fetch_project_skills(PDO $db, int $projectId, ?int $freelancerId = null): array
{
    $stmt = $db->prepare(
        'SELECT s.skill_id, s.skill_name, fs.proficiency
           FROM project_skills ps
           JOIN skills s ON s.skill_id = ps.skill_id
           LEFT JOIN freelancer_skills fs ON fs.skill_id = ps.skill_id AND fs.freelancer_id = ?
          WHERE ps.project_id = ?
          ORDER BY s.skill_name'
    );
    $stmt->execute([$freelancerId ?? 0, $projectId]);
    return $stmt->fetchAll();
}

/** Required skill names per project, keyed by project ID (one query for many projects). */
function fetch_skill_names_for_projects(PDO $db, array $projectIds): array
{
    if ($projectIds === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($projectIds), '?'));
    $stmt = $db->prepare(
        "SELECT ps.project_id, s.skill_name FROM project_skills ps JOIN skills s ON s.skill_id = ps.skill_id
          WHERE ps.project_id IN ($placeholders) ORDER BY s.skill_name"
    );
    $stmt->execute(array_values($projectIds));
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[(int) $row['project_id']][] = $row['skill_name'];
    }
    return $result;
}

/**
 * Posts a project (CL-2, CL-3). sp_create_project validates and inserts the project and its
 * skills; the numbered requirements are inserted here. Both happen in ONE transaction, so a
 * project never exists without its requirements. (The procedure has no transaction of its own,
 * because a START TRANSACTION inside it would commit this one.)
 * $requirements: list of ['text' => string, 'mandatory' => bool]. Returns the new project ID.
 */
function create_project(PDO $db, int $clientId, array $d, array $skillIds, array $requirements): int
{
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('CALL sp_create_project(?, ?, ?, ?, ?, ?, ?, @new_project_id)');
        $stmt->execute([$clientId, $d['title'], $d['description'], $d['service_id'], $d['budget'], $d['deadline'],
                        implode(',', array_map('intval', $skillIds))]);
        $stmt->closeCursor();
        $projectId = (int) $db->query('SELECT @new_project_id')->fetchColumn();

        $req = $db->prepare('INSERT INTO project_requirements (project_id, req_no, requirement_text, is_mandatory) VALUES (?, ?, ?, ?)');
        $no = 0;
        foreach ($requirements as $r) {
            $req->execute([$projectId, ++$no, $r['text'], $r['mandatory'] ? 1 : 0]);
        }
        $db->commit();
        return $projectId;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

/**
 * A client cancels one of their OPEN projects. trg_projects_bu allows OPEN → CANCELLED;
 * trg_projects_au logs it and rejects the pending proposals. Returns false if nothing changed.
 */
function cancel_open_project(PDO $db, int $clientId, int $projectId): bool
{
    $stmt = $db->prepare("UPDATE projects SET status = 'CANCELLED' WHERE project_id = ? AND client_id = ? AND status = 'OPEN'");
    $stmt->execute([$projectId, $clientId]);
    return $stmt->rowCount() > 0;
}

// ---------------------------------------------------------------- admin monitoring (AD-3)

/** Every project for the admin monitor, filtered by status and by title/client text. */
function fetch_all_projects(PDO $db, string $q, string $status): array
{
    $stmt = $db->prepare(
        "SELECT p.project_id, p.title, p.status, p.budget, p.deadline, p.posted_at, v.service_name,
                COALESCE(c.organization_name, u.full_name) AS client_name,
                (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposals_total,
                (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id AND pr.status = 'PENDING') AS proposals_pending,
                (SELECT fu.full_name FROM proposals pr JOIN users fu ON fu.user_id = pr.freelancer_id
                  WHERE pr.project_id = p.project_id AND pr.status = 'ACCEPTED') AS freelancer_name,
                (SELECT MAX(l.changed_at) FROM project_status_log l WHERE l.project_id = p.project_id) AS last_change
           FROM projects p
           JOIN ai_services v ON v.service_id = p.service_id
           JOIN clients c     ON c.client_id = p.client_id
           JOIN users u       ON u.user_id = c.client_id
          WHERE (:s1 = '' OR p.status = :s2)
            AND (:q1 = '' OR p.title LIKE :q2 OR c.organization_name LIKE :q3 OR u.full_name LIKE :q4)
          ORDER BY p.posted_at DESC"
    );
    $like = '%' . $q . '%';
    $stmt->execute([':s1' => $status, ':s2' => $status, ':q1' => $q, ':q2' => $like, ':q3' => $like, ':q4' => $like]);
    return $stmt->fetchAll();
}

function count_projects_by_status(PDO $db): array
{
    $counts = ['OPEN' => 0, 'IN_PROGRESS' => 0, 'COMPLETED' => 0, 'CANCELLED' => 0];
    foreach ($db->query('SELECT status, COUNT(*) AS n FROM projects GROUP BY status') as $row) {
        $counts[$row['status']] = (int) $row['n'];
    }
    return $counts;
}

/** Audit trail written by trg_projects_au. */
function fetch_project_status_log(PDO $db, int $projectId): array
{
    $stmt = $db->prepare('SELECT old_status, new_status, changed_at FROM project_status_log WHERE project_id = ? ORDER BY changed_at, log_id');
    $stmt->execute([$projectId]);
    return $stmt->fetchAll();
}

/** A client's projects, with the pending-proposal count, hired freelancer and assignment. */
function fetch_client_projects(PDO $db, int $clientId, int $limit = 100, string $status = ''): array
{
    $stmt = $db->prepare(
        "SELECT p.project_id, p.title, p.status, p.budget, p.deadline, p.posted_at, v.service_name,
                (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id AND pr.status = 'PENDING') AS pending_proposals,
                (SELECT u.full_name FROM proposals pr JOIN users u ON u.user_id = pr.freelancer_id
                  WHERE pr.project_id = p.project_id AND pr.status = 'ACCEPTED') AS freelancer_name,
                (SELECT a.assignment_id FROM assignments a JOIN proposals pr ON pr.proposal_id = a.proposal_id
                  WHERE pr.project_id = p.project_id) AS assignment_id
           FROM projects p JOIN ai_services v ON v.service_id = p.service_id
          WHERE p.client_id = :c AND (:s1 = '' OR p.status = :s2)
          ORDER BY FIELD(p.status, 'OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'), p.posted_at DESC
          LIMIT :lim"
    );
    $stmt->bindValue(':c', $clientId, PDO::PARAM_INT);
    $stmt->bindValue(':s1', $status);
    $stmt->bindValue(':s2', $status);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
