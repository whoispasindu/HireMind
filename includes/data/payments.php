<?php
declare(strict_types=1);

const PAYMENT_METHODS = ['CARD' => 'Card', 'BANK_TRANSFER' => 'Bank transfer', 'PAYPAL' => 'PayPal', 'WALLET' => 'Wallet'];


function platform_fee_rate(PDO $db, string $agreedAmount): float
{
    $stmt = $db->prepare('SELECT fn_platform_fee(100, ?)');
    $stmt->execute([$agreedAmount]);
    return (float) $stmt->fetchColumn() / 100;
}

function make_payment(PDO $db, int $clientId, int $assignmentId, string $amount, string $method): string
{
    $stmt = $db->prepare(
        'SELECT 1 FROM assignments a JOIN proposals pr ON pr.proposal_id = a.proposal_id
           JOIN projects p ON p.project_id = pr.project_id
          WHERE a.assignment_id = ? AND p.client_id = ?'
    );
    $stmt->execute([$assignmentId, $clientId]);
    if (!$stmt->fetchColumn()) {
        throw new RuntimeException('Assignment not found.');
    }
    $ref = 'HM-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $db->prepare('INSERT INTO payments (assignment_id, amount, payment_method, transaction_ref) VALUES (?, ?, ?, ?)')
       ->execute([$assignmentId, $amount, $method, $ref]);
    return $ref;
}

function fetch_assignment_payments(PDO $db, int $assignmentId): array
{
    $stmt = $db->prepare('SELECT * FROM payments WHERE assignment_id = ? ORDER BY paid_at DESC, payment_id DESC');
    $stmt->execute([$assignmentId]);
    return $stmt->fetchAll();
}
function fetch_payment_summaries(PDO $db, string $side, int $userId): array
{
    $column = $side === 'client' ? 'client_id' : 'freelancer_id';
    $stmt = $db->prepare("SELECT * FROM vw_project_payment_summary WHERE $column = ?
                          ORDER BY FIELD(payment_status, 'PARTIAL', 'UNPAID', 'PAID'), last_payment_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function fetch_payment_history(PDO $db, string $side, int $userId): array
{
    $where = $side === 'client' ? 'p.client_id = ?' : 'pr.freelancer_id = ?';
    $stmt = $db->prepare(
        "SELECT pay.*, pay.amount - pay.platform_fee AS net, a.assignment_id, p.title
           FROM payments pay
           JOIN assignments a ON a.assignment_id = pay.assignment_id
           JOIN proposals pr  ON pr.proposal_id = a.proposal_id
           JOIN projects p    ON p.project_id = pr.project_id
          WHERE $where
          ORDER BY pay.paid_at DESC, pay.payment_id DESC"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function fetch_all_payments(PDO $db, string $q, string $status): array
{
    $stmt = $db->prepare(
        "SELECT pay.*, a.assignment_id, a.agreed_amount, a.amount_paid, a.payment_status AS balance_status, a.status AS assignment_status,
                p.title, COALESCE(c.organization_name, cu.full_name) AS client_name, fu.full_name AS freelancer_name
           FROM payments pay
           JOIN assignments a ON a.assignment_id = pay.assignment_id
           JOIN proposals pr  ON pr.proposal_id = a.proposal_id
           JOIN projects p    ON p.project_id = pr.project_id
           JOIN clients c     ON c.client_id = p.client_id
           JOIN users cu      ON cu.user_id = c.client_id
           JOIN users fu      ON fu.user_id = pr.freelancer_id
          WHERE (:s1 = '' OR pay.payment_status = :s2)
            AND (:q1 = '' OR p.title LIKE :q2 OR pay.transaction_ref LIKE :q3 OR fu.full_name LIKE :q4 OR cu.full_name LIKE :q5 OR c.organization_name LIKE :q6)
          ORDER BY pay.paid_at DESC, pay.payment_id DESC"
    );
    $like = '%' . $q . '%';
    $stmt->execute([':s1' => $status, ':s2' => $status, ':q1' => $q, ':q2' => $like, ':q3' => $like, ':q4' => $like, ':q5' => $like, ':q6' => $like]);
    return $stmt->fetchAll();
}

function admin_set_payment_status(PDO $db, int $paymentId, string $newStatus): bool
{
    $allowedFrom = ['REFUNDED' => ['COMPLETED'], 'FAILED' => ['COMPLETED', 'PENDING']][$newStatus] ?? [];
    if ($allowedFrom === []) {
        return false;
    }
    $in = implode(',', array_fill(0, count($allowedFrom), '?'));
    $stmt = $db->prepare("UPDATE payments SET payment_status = ? WHERE payment_id = ? AND payment_status IN ($in)");
    $stmt->execute(array_merge([$newStatus, $paymentId], $allowedFrom));
    return $stmt->rowCount() > 0;
}

function fetch_freelancer_recent_payments(PDO $db, int $freelancerId, int $limit): array
{
    $stmt = $db->prepare(
        "SELECT pay.payment_id, pay.amount, pay.platform_fee, pay.amount - pay.platform_fee AS net, pay.paid_at, p.title
           FROM payments pay
           JOIN assignments a ON a.assignment_id = pay.assignment_id
           JOIN proposals pr  ON pr.proposal_id = a.proposal_id
           JOIN projects p    ON p.project_id = pr.project_id
          WHERE pr.freelancer_id = :f AND pay.payment_status = 'COMPLETED'
          ORDER BY pay.paid_at DESC
          LIMIT :lim"
    );
    $stmt->bindValue(':f', $freelancerId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_client_outstanding(PDO $db, int $clientId): string
{
    $stmt = $db->prepare("SELECT COALESCE(SUM(outstanding), 0) FROM vw_project_payment_summary WHERE client_id = ? AND assignment_status <> 'CANCELLED'");
    $stmt->execute([$clientId]);
    return (string) $stmt->fetchColumn();
}
