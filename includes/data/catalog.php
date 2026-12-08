<?php
/**
 * HireMind — includes/data/catalog.php
 * Purpose : AI categories, skills and services (admin catalogue) and each freelancer's
 *           skills and service offers. Tables: ai_categories, skills, ai_services,
 *           freelancer_skills, freelancer_services.
 * Owner   : Area B. AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

// ---------------------------------------------------------------- categories

function fetch_categories(PDO $db): array
{
    return $db->query(
        'SELECT c.category_id, c.category_name, c.description,
                (SELECT COUNT(*) FROM skills s WHERE s.category_id = c.category_id)      AS skills_count,
                (SELECT COUNT(*) FROM ai_services v WHERE v.category_id = c.category_id) AS services_count
           FROM ai_categories c ORDER BY c.category_name'
    )->fetchAll();
}

function save_category(PDO $db, ?int $categoryId, string $name, string $description): void
{
    $description = $description !== '' ? $description : null;
    if ($categoryId === null) {
        $db->prepare('INSERT INTO ai_categories (category_name, description) VALUES (?, ?)')->execute([$name, $description]);
    } else {
        $db->prepare('UPDATE ai_categories SET category_name = ?, description = ? WHERE category_id = ?')->execute([$name, $description, $categoryId]);
    }
}

/** FK RESTRICT stops deleting a category that still has skills or services (error 1451). */
function delete_category(PDO $db, int $categoryId): void
{
    $db->prepare('DELETE FROM ai_categories WHERE category_id = ?')->execute([$categoryId]);
}

// ---------------------------------------------------------------- skills

function fetch_skills(PDO $db): array
{
    return $db->query(
        'SELECT s.skill_id, s.skill_name, s.category_id, c.category_name,
                (SELECT COUNT(*) FROM freelancer_skills fs WHERE fs.skill_id = s.skill_id) AS freelancer_count,
                (SELECT COUNT(*) FROM project_skills ps WHERE ps.skill_id = s.skill_id)    AS project_count
           FROM skills s JOIN ai_categories c ON c.category_id = s.category_id
          ORDER BY c.category_name, s.skill_name'
    )->fetchAll();
}

function save_skill(PDO $db, ?int $skillId, string $name, int $categoryId): void
{
    if ($skillId === null) {
        $db->prepare('INSERT INTO skills (skill_name, category_id) VALUES (?, ?)')->execute([$name, $categoryId]);
    } else {
        $db->prepare('UPDATE skills SET skill_name = ?, category_id = ? WHERE skill_id = ?')->execute([$name, $categoryId, $skillId]);
    }
}

function delete_skill(PDO $db, int $skillId): void
{
    $db->prepare('DELETE FROM skills WHERE skill_id = ?')->execute([$skillId]);
}

// ---------------------------------------------------------------- services

function fetch_services(PDO $db, bool $activeOnly = false): array
{
    return $db->query(
        'SELECT v.service_id, v.service_name, v.description, v.is_active, v.category_id, c.category_name,
                (SELECT COUNT(*) FROM freelancer_services fv WHERE fv.service_id = v.service_id) AS freelancer_count,
                (SELECT COUNT(*) FROM projects p WHERE p.service_id = v.service_id)              AS project_count
           FROM ai_services v JOIN ai_categories c ON c.category_id = v.category_id'
        . ($activeOnly ? ' WHERE v.is_active = 1' : '')
        . ' ORDER BY c.category_name, v.service_name'
    )->fetchAll();
}

function save_service(PDO $db, ?int $serviceId, string $name, int $categoryId, string $description): void
{
    $description = $description !== '' ? $description : null;
    if ($serviceId === null) {
        $db->prepare('INSERT INTO ai_services (service_name, category_id, description) VALUES (?, ?, ?)')->execute([$name, $categoryId, $description]);
    } else {
        $db->prepare('UPDATE ai_services SET service_name = ?, category_id = ?, description = ? WHERE service_id = ?')
           ->execute([$name, $categoryId, $description, $serviceId]);
    }
}

/** Hidden services stay on old projects but cannot be chosen for new ones (sp_create_project). */
function set_service_active(PDO $db, int $serviceId, bool $active): void
{
    $db->prepare('UPDATE ai_services SET is_active = ? WHERE service_id = ?')->execute([$active ? 1 : 0, $serviceId]);
}

/** Groups rows by category_name for <optgroup> lists. */
function group_by_category(array $rows): array
{
    $groups = [];
    foreach ($rows as $row) {
        $groups[$row['category_name']][] = $row;
    }
    return $groups;
}

// ---------------------------------------------------------------- one freelancer's skills and services

function fetch_freelancer_skills(PDO $db, int $freelancerId): array
{
    $stmt = $db->prepare(
        'SELECT fs.skill_id, s.skill_name, c.category_name, fs.proficiency, fs.years_experience
           FROM freelancer_skills fs
           JOIN skills s        ON s.skill_id = fs.skill_id
           JOIN ai_categories c ON c.category_id = s.category_id
          WHERE fs.freelancer_id = ?
          ORDER BY FIELD(fs.proficiency, "EXPERT", "INTERMEDIATE", "BEGINNER"), s.skill_name'
    );
    $stmt->execute([$freelancerId]);
    return $stmt->fetchAll();
}

/** Skills the freelancer does not have yet (for the "add a skill" list). */
function fetch_skills_not_held(PDO $db, int $freelancerId): array
{
    $stmt = $db->prepare(
        'SELECT s.skill_id, s.skill_name, c.category_name
           FROM skills s JOIN ai_categories c ON c.category_id = s.category_id
          WHERE s.skill_id NOT IN (SELECT skill_id FROM freelancer_skills WHERE freelancer_id = ?)
          ORDER BY c.category_name, s.skill_name'
    );
    $stmt->execute([$freelancerId]);
    return $stmt->fetchAll();
}

function add_freelancer_skill(PDO $db, int $freelancerId, int $skillId, string $proficiency, int $years): void
{
    $db->prepare('INSERT INTO freelancer_skills (freelancer_id, skill_id, proficiency, years_experience) VALUES (?, ?, ?, ?)')
       ->execute([$freelancerId, $skillId, $proficiency, $years]);
}

/** The freelancer ID in the WHERE clause comes from the session, so only one's own rows can go. */
function remove_freelancer_skill(PDO $db, int $freelancerId, int $skillId): void
{
    $db->prepare('DELETE FROM freelancer_skills WHERE freelancer_id = ? AND skill_id = ?')->execute([$freelancerId, $skillId]);
}

function fetch_freelancer_services(PDO $db, int $freelancerId): array
{
    $stmt = $db->prepare(
        'SELECT fv.service_id, v.service_name, c.category_name, fv.starting_price, fv.delivery_days, fv.description, v.is_active
           FROM freelancer_services fv
           JOIN ai_services v   ON v.service_id = fv.service_id
           JOIN ai_categories c ON c.category_id = v.category_id
          WHERE fv.freelancer_id = ?
          ORDER BY v.service_name'
    );
    $stmt->execute([$freelancerId]);
    return $stmt->fetchAll();
}

function fetch_services_not_offered(PDO $db, int $freelancerId): array
{
    $stmt = $db->prepare(
        'SELECT v.service_id, v.service_name, c.category_name
           FROM ai_services v JOIN ai_categories c ON c.category_id = v.category_id
          WHERE v.is_active = 1
            AND v.service_id NOT IN (SELECT service_id FROM freelancer_services WHERE freelancer_id = ?)
          ORDER BY c.category_name, v.service_name'
    );
    $stmt->execute([$freelancerId]);
    return $stmt->fetchAll();
}

function add_freelancer_service(PDO $db, int $freelancerId, int $serviceId, string $price, int $days, string $description): void
{
    $db->prepare('INSERT INTO freelancer_services (freelancer_id, service_id, starting_price, delivery_days, description) VALUES (?, ?, ?, ?, ?)')
       ->execute([$freelancerId, $serviceId, $price, $days, $description !== '' ? $description : null]);
}

function remove_freelancer_service(PDO $db, int $freelancerId, int $serviceId): void
{
    $db->prepare('DELETE FROM freelancer_services WHERE freelancer_id = ? AND service_id = ?')->execute([$freelancerId, $serviceId]);
}
