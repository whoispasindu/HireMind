<?php
/**
 * HireMind — includes/data/reports.php
 * Purpose : Reads the summary views and platform totals for the dashboards (P4) and the
 *           manager reports (P6). Views: vw_freelancer_summary, vw_client_summary,
 *           vw_category_report; table reviews.
 * Owner   : Area D. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

function fetch_freelancer_summary(PDO $db, int $freelancerId): ?array
{
    $stmt = $db->prepare('SELECT * FROM vw_freelancer_summary WHERE freelancer_id = ?');
    $stmt->execute([$freelancerId]);
    return $stmt->fetch() ?: null;
}

function fetch_client_summary(PDO $db, int $clientId): ?array
{
    $stmt = $db->prepare('SELECT * FROM vw_client_summary WHERE client_id = ?');
    $stmt->execute([$clientId]);
    return $stmt->fetch() ?: null;
}

/** Most recent review written about a freelancer (by a client) or a client (by a freelancer). */
function fetch_latest_review_about(PDO $db, string $aboutRole, int $userId): ?array
{
    if ($aboutRole === 'FREELANCER') {
        $sql = "SELECT r.rating, r.comment, r.created_at, COALESCE(c.organization_name, u.full_name) AS author
                  FROM reviews r
                  JOIN assignments a ON a.assignment_id = r.assignment_id
                  JOIN proposals pr  ON pr.proposal_id = a.proposal_id
                  JOIN projects p    ON p.project_id = pr.project_id
                  JOIN clients c     ON c.client_id = p.client_id
                  JOIN users u       ON u.user_id = c.client_id
                 WHERE pr.freelancer_id = ? AND r.reviewer_role = 'CLIENT' AND r.comment IS NOT NULL
                 ORDER BY r.created_at DESC LIMIT 1";
    } else {
        $sql = "SELECT r.rating, r.comment, r.created_at, u.full_name AS author
                  FROM reviews r
                  JOIN assignments a ON a.assignment_id = r.assignment_id
                  JOIN proposals pr  ON pr.proposal_id = a.proposal_id
                  JOIN projects p    ON p.project_id = pr.project_id
                  JOIN users u       ON u.user_id = pr.freelancer_id
                 WHERE p.client_id = ? AND r.reviewer_role = 'FREELANCER' AND r.comment IS NOT NULL
                 ORDER BY r.created_at DESC LIMIT 1";
    }
    $stmt = $db->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

/** Platform-wide figures for the admin and manager dashboards. */
function fetch_platform_totals(PDO $db): array
{
    return $db->query(
        "SELECT (SELECT COUNT(*) FROM projects)                                     AS projects_total,
                (SELECT COUNT(*) FROM projects WHERE status = 'OPEN')               AS projects_open,
                (SELECT COUNT(*) FROM projects WHERE status = 'IN_PROGRESS')        AS projects_in_progress,
                (SELECT COUNT(*) FROM projects WHERE status = 'COMPLETED')          AS projects_completed,
                (SELECT COUNT(*) FROM proposals)                                    AS proposals_total,
                (SELECT COUNT(*) FROM disputes WHERE status IN ('OPEN', 'UNDER_REVIEW')) AS disputes_active,
                (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'COMPLETED')       AS gross_volume,
                (SELECT COALESCE(SUM(platform_fee), 0) FROM payments WHERE payment_status = 'COMPLETED') AS platform_revenue,
                (SELECT COUNT(*) FROM payments WHERE payment_status = 'COMPLETED')  AS payment_count,
                (SELECT COUNT(*) FROM users WHERE role = 'FREELANCER' AND account_status = 'ACTIVE') AS active_freelancers,
                (SELECT COUNT(*) FROM users WHERE role = 'FREELANCER')              AS all_freelancers"
    )->fetch();
}

function fetch_top_freelancers(PDO $db, int $limit): array
{
    $stmt = $db->prepare('SELECT * FROM vw_freelancer_summary ORDER BY total_earned DESC, rating DESC LIMIT ?');
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_category_report(PDO $db): array
{
    return $db->query('SELECT * FROM vw_category_report ORDER BY projects_count DESC, category_name')->fetchAll();
}

// ---------------------------------------------------------------- manager reports (MG-2, MG-3)

/** Monthly payments, gross volume, platform revenue, freelancer earnings (sp_revenue_report). */
function fetch_revenue_report(PDO $db, string $from, string $to): array
{
    $stmt = $db->prepare('CALL sp_revenue_report(?, ?)');
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();
    $stmt->closeCursor();
    return $rows;
}

/** Projects posted in the period with client, category, status and hired freelancer. */
function fetch_projects_report(PDO $db, string $from, string $to): array
{
    $stmt = $db->prepare(
        "SELECT p.project_id, p.title, p.status, p.budget, p.posted_at, c.category_name,
                COALESCE(cl.organization_name, u.full_name) AS client_name,
                (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id AND pr.status <> 'WITHDRAWN') AS proposals,
                (SELECT fu.full_name FROM proposals pr JOIN users fu ON fu.user_id = pr.freelancer_id
                  WHERE pr.project_id = p.project_id AND pr.status = 'ACCEPTED') AS freelancer_name
           FROM projects p
           JOIN ai_services v   ON v.service_id = p.service_id
           JOIN ai_categories c ON c.category_id = v.category_id
           JOIN clients cl      ON cl.client_id = p.client_id
           JOIN users u         ON u.user_id = cl.client_id
          WHERE p.posted_at >= ? AND p.posted_at < ? + INTERVAL 1 DAY
          ORDER BY p.posted_at DESC"
    );
    $stmt->execute([$from, $to]);
    return $stmt->fetchAll();
}

/** Completed payments in the period, newest first. */
function fetch_payments_in_period(PDO $db, string $from, string $to): array
{
    $stmt = $db->prepare(
        "SELECT pay.paid_at, pay.amount, pay.platform_fee, pay.payment_method, pay.transaction_ref, p.title, fu.full_name AS freelancer_name
           FROM payments pay
           JOIN assignments a ON a.assignment_id = pay.assignment_id
           JOIN proposals pr  ON pr.proposal_id = a.proposal_id
           JOIN projects p    ON p.project_id = pr.project_id
           JOIN users fu      ON fu.user_id = pr.freelancer_id
          WHERE pay.payment_status = 'COMPLETED' AND pay.paid_at >= ? AND pay.paid_at < ? + INTERVAL 1 DAY
          ORDER BY pay.paid_at DESC"
    );
    $stmt->execute([$from, $to]);
    return $stmt->fetchAll();
}

/**
 * Data for the three manager charts (MG-3): monthly revenue (sp_revenue_report), project status mix,
 * projects per AI category (vw_category_report). Returned as plain arrays for json_encode.
 */
function fetch_chart_data(PDO $db, string $from, string $to): array
{
    $revenue = fetch_revenue_report($db, $from, $to);
    $status = ['OPEN' => 0, 'IN_PROGRESS' => 0, 'COMPLETED' => 0, 'CANCELLED' => 0];
    foreach ($db->query('SELECT status, COUNT(*) AS n FROM projects GROUP BY status') as $row) {
        $status[$row['status']] = (int) $row['n'];
    }
    $categories = array_values(array_filter(fetch_category_report($db), fn($c) => (int) $c['projects_count'] > 0));
    return [
        'revenue'  => [
            'labels' => array_map(fn($r) => date('M Y', strtotime($r['month'] . '-01')), $revenue),
            'gross'  => array_map(fn($r) => (float) $r['gross_volume'], $revenue),
            'fees'   => array_map(fn($r) => (float) $r['platform_revenue'], $revenue),
        ],
        'status'   => ['labels' => ['Open', 'In progress', 'Completed', 'Cancelled'], 'values' => array_values($status)],
        'category' => ['labels' => array_column($categories, 'category_name'), 'values' => array_map('intval', array_column($categories, 'projects_count'))],
    ];
}

/** Chart data as a JSON block that is safe inside HTML (no </script> breakout). */
function chart_json(array $data): string
{
    return '<script type="application/json" id="chart-data">'
         . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR)
         . '</script>';
}

function fetch_freelancer_report(PDO $db): array
{
    return $db->query('SELECT * FROM vw_freelancer_summary ORDER BY total_earned DESC, full_name')->fetchAll();
}

function fetch_client_report(PDO $db): array
{
    return $db->query('SELECT * FROM vw_client_summary ORDER BY total_spent DESC, display_name')->fetchAll();
}

// ---------------------------------------------------------------- reviews (FR-7, CL-7, DB-14)

/** Reviews of one assignment keyed by reviewer_role ('CLIENT' / 'FREELANCER'). */
function fetch_assignment_reviews(PDO $db, int $assignmentId): array
{
    $stmt = $db->prepare('SELECT reviewer_role, rating, comment, created_at FROM reviews WHERE assignment_id = ?');
    $stmt->execute([$assignmentId]);
    $byRole = [];
    foreach ($stmt->fetchAll() as $row) {
        $byRole[$row['reviewer_role']] = $row;
    }
    return $byRole;
}

/**
 * trg_reviews_bi allows reviews only on COMPLETED assignments; uq_reviews_assignment_role allows
 * one per direction; chk_reviews_rating keeps 1–5. The page passes the role from the session.
 */
function add_review(PDO $db, int $assignmentId, string $reviewerRole, int $rating, string $comment): void
{
    $db->prepare('INSERT INTO reviews (assignment_id, reviewer_role, rating, comment) VALUES (?, ?, ?, ?)')
       ->execute([$assignmentId, $reviewerRole, $rating, $comment !== '' ? $comment : null]);
}
