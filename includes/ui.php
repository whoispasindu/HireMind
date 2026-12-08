<?php
/**
 * HireMind — includes/ui.php
 * Purpose : Shared UI building blocks so pages do not repeat long Tailwind class lists.
 *           Every class string comes from the approved prototype (design/prototype/components.html);
 *           colours and fonts come from the @theme block in head.php.
 * Owner   : Area A (shared). AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);

// ---------------------------------------------------------------- class constants
const BTN_PRIMARY   = 'inline-flex h-11 items-center justify-center gap-2 rounded-full bg-brand px-5 font-semibold text-white hover:bg-brand-hover';
const BTN_SECONDARY = 'inline-flex h-11 items-center justify-center gap-2 rounded-full border border-line bg-card px-5 font-semibold text-ink hover:bg-subtle';
const BTN_DARK      = 'inline-flex h-11 items-center justify-center gap-2 rounded-full bg-ink px-5 font-semibold text-white hover:bg-ink-2';
const BTN_DANGER    = 'inline-flex h-11 items-center justify-center gap-2 rounded-full border border-rose-300 bg-card px-5 font-semibold text-rose-700 hover:bg-rose-50';
const BTN_SMALL     = 'inline-flex h-9 items-center justify-center rounded-full border border-line bg-card px-4 text-[13px] font-semibold hover:bg-subtle';
const BTN_LINK      = 'rounded-full px-3 py-1.5 text-[13px] font-semibold text-brand hover:bg-brand-soft/40';
const BTN_LINK_DANGER = 'rounded-full px-3 py-1.5 text-[13px] font-semibold text-rose-700 hover:bg-rose-50';
const LINK          = 'font-semibold text-brand hover:text-brand-hover';

const LABEL    = 'mb-1.5 block text-[13px] font-semibold text-ink-3';
const INPUT    = 'h-11 w-full rounded-xl border border-line bg-card px-3.5 text-ink placeholder:text-muted focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-soft';
const SELECT   = 'h-11 w-full rounded-xl border border-line bg-card px-3 text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-soft';
const TEXTAREA = 'w-full rounded-xl border border-line bg-card px-3.5 py-2.5 leading-relaxed text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand-soft';
const HINT     = 'mt-1 text-xs text-muted';

const CARD       = 'rounded-card border border-line bg-card';
const CARD_DARK  = 'rounded-card bg-ink text-side-text';
const H1         = 'text-[26px] font-extrabold';
const H2         = 'text-[17px] font-bold';
// Wide tables scroll inside their own box. `relative` keeps sr-only header text inside it
// (lesson from the P2 prototype: an unpositioned wrapper let it escape and widen the page).
const TABLE_WRAP = 'relative overflow-x-auto';
const TABLE      = 'w-full min-w-[640px] border-collapse';
const THEAD_ROW  = 'bg-subtle text-left text-xs font-semibold uppercase tracking-wide text-muted';
const TH         = 'px-3 py-2.5';
const TH_FIRST   = 'px-6 py-2.5';
const TR         = 'border-t border-page';
const TD         = 'px-3 py-3';
const TD_FIRST   = 'px-6 py-3';
const CHIP       = 'rounded-full bg-page px-2.5 py-0.5 text-xs font-semibold text-body';
const SKILL_TAG  = 'rounded-lg bg-brand-soft px-2 py-0.5 text-xs font-medium text-brand-ink';

// ---------------------------------------------------------------- icons (24×24 stroke paths)
const ICONS = [
    'home'   => 'M3 11l9-7 9 7v9a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1z',
    'search' => 'M11 4a7 7 0 100 14 7 7 0 000-14zM20 20l-3.5-3.5',
    'send'   => 'M22 2L11 13M22 2l-7 20-4-9-9-4z',
    'brief'  => 'M4 7h16v12H4zM9 7V5h6v2',
    'star'   => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z',
    'wallet' => 'M3 7h18v12H3zM16 13h2M3 7l3-3h12',
    'user'   => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
    'users'  => 'M9 11a4 4 0 100-8 4 4 0 000 8zM2 21a7 7 0 0114 0M16 3.5a4 4 0 010 7.5M22 21a7 7 0 00-4.5-6.5',
    'plus'   => 'M12 5v14M5 12h14',
    'folder' => 'M3 6h6l2 2h10v11H3z',
    'grid'   => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
    'flag'   => 'M5 21V4M5 4h11l-2 4 2 4H5',
    'chart'  => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
    'logout' => 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h11',
    'bell'   => 'M6 8a6 6 0 1112 0c0 7 3 8 3 8H3s3-1 3-8M10 20a2 2 0 004 0',
    'check'  => 'M5 12l4 4 10-10',
    'clock'  => 'M12 7v5l3 2M12 21a9 9 0 110-18 9 9 0 010 18z',
    'x'      => 'M6 6l12 12M18 6L6 18',
    'alert'  => 'M12 8v5M12 16h.01M12 21a9 9 0 110-18 9 9 0 010 18z',
    'info'   => 'M12 11v5M12 8h.01M12 21a9 9 0 110-18 9 9 0 010 18z',
    'warn'   => 'M12 3l9 16H3zM12 10v4M12 17h.01',
];

function icon(string $name, string $class = 'size-[18px]'): string
{
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . (ICONS[$name] ?? '') . '"/></svg>';
}

/** HireMind logo mark (three connected nodes). */
function logo_mark(string $boxClass = 'size-9 bg-brand-glow', string $stroke = '#0F172A'): string
{
    return '<span class="flex shrink-0 items-center justify-center rounded-xl ' . e($boxClass) . '">'
         . '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="' . e($stroke) . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . '<circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="12" cy="18" r="2.5"/><path d="M8 7.5l3 8M16 7.5l-3 8M8.5 6h7"/></svg></span>';
}

// ---------------------------------------------------------------- components

/** Status badge. One colour per status, the same everywhere (component sheet). */
function badge(string $status, ?string $text = null): string
{
    $styles = [
        'OPEN'         => 'bg-brand-soft text-brand-ink',
        'IN_PROGRESS'  => 'bg-blue-100 text-blue-800',
        'ACTIVE'       => 'bg-blue-100 text-blue-800',
        'SUBMITTED'    => 'bg-violet-100 text-violet-800',
        'UNDER_REVIEW' => 'bg-violet-100 text-violet-800',
        'COMPLETED'    => 'bg-emerald-100 text-emerald-800',
        'ACCEPTED'     => 'bg-emerald-100 text-emerald-800',
        'PAID'         => 'bg-emerald-100 text-emerald-800',
        'RESOLVED'     => 'bg-emerald-100 text-emerald-800',
        'PENDING'      => 'bg-sky-100 text-sky-800',
        'PARTIAL'      => 'bg-amber-100 text-amber-800',
        'REFUNDED'     => 'bg-amber-100 text-amber-800',
        'REJECTED'     => 'bg-rose-100 text-rose-800',
        'FAILED'       => 'bg-rose-100 text-rose-800',
        'SUSPENDED'    => 'bg-rose-100 text-rose-800',
        'EXPERT'       => 'bg-brand-soft text-brand-ink',
        'INTERMEDIATE' => 'bg-sky-100 text-sky-800',
    ];
    $class = $styles[$status] ?? 'bg-slate-200 text-slate-700';   // CANCELLED, WITHDRAWN, UNPAID, BEGINNER …
    return '<span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide '
         . $class . '">' . e($text ?? label($status)) . '</span>';
}

/** Dispute statuses use their own colours (OPEN = amber, not the teal of an OPEN project). */
function dispute_badge(string $status): string
{
    $map = ['OPEN' => 'PARTIAL', 'UNDER_REVIEW' => 'UNDER_REVIEW', 'RESOLVED' => 'RESOLVED', 'REJECTED' => 'CANCELLED'];
    return badge($map[$status] ?? $status, label($status));
}

/** Account status: ACTIVE = green, SUSPENDED = red (an ACTIVE assignment is blue). */
function account_badge(string $status): string
{
    return badge($status === 'ACTIVE' ? 'COMPLETED' : 'SUSPENDED', label($status));
}

/** Flash / inline message box. $type: success | error | warning | info */
function alert(string $type, string $message, bool $dismissible = true): string
{
    $map = [
        'success' => ['border-emerald-200 bg-emerald-50 text-emerald-800', 'check', 'status'],
        'error'   => ['border-rose-200 bg-rose-50 text-rose-800', 'alert', 'alert'],
        'warning' => ['border-amber-200 bg-amber-50 text-amber-900', 'warn', 'status'],
        'info'    => ['border-sky-200 bg-sky-50 text-sky-900', 'info', 'status'],
    ];
    [$class, $iconName, $role] = $map[$type] ?? $map['info'];
    $close = $dismissible
        ? '<button type="button" data-dismiss class="rounded-md p-0.5 opacity-70 hover:opacity-100" aria-label="Dismiss">' . icon('x', 'size-4') . '</button>'
        : '';
    return '<div role="' . $role . '" class="flex items-start gap-3 rounded-xl border px-4 py-3 ' . $class . '">'
         . '<span class="mt-0.5 shrink-0">' . icon($iconName) . '</span><p class="flex-1">' . e($message) . '</p>' . $close . '</div>';
}

/** All pending flash messages, rendered. */
function render_flashes(): string
{
    $html = '';
    foreach (take_flashes() as $f) {
        $html .= alert($f['type'], $f['message']);
    }
    return $html === '' ? '' : '<div class="flex flex-col gap-2.5">' . $html . '</div>';
}

/** KPI tile. $chip: background class for the icon box. */
function stat_card(string $label, string $value, string $note = '', ?string $iconName = null, string $chip = 'bg-brand-soft'): string
{
    $iconHtml = $iconName
        ? '<span class="flex size-[34px] items-center justify-center rounded-[10px] ' . e($chip) . '">' . icon($iconName) . '</span>'
        : '';
    return '<div class="flex flex-col gap-2.5 rounded-[18px] border border-line bg-card px-5 py-[18px]">'
         . '<span class="flex items-center justify-between gap-2"><span class="text-[13px] font-semibold text-muted">' . e($label) . '</span>' . $iconHtml . '</span>'
         . '<span class="font-display text-[28px] font-extrabold tracking-tight tabular-nums">' . e($value) . '</span>'
         . ($note !== '' ? '<span class="text-xs text-body">' . e($note) . '</span>' : '')
         . '</div>';
}

/** Friendly "nothing here yet" box with an optional action. */
function empty_state(string $iconName, string $title, string $text, ?string $actionLabel = null, ?string $actionUrl = null): string
{
    $action = ($actionLabel && $actionUrl)
        ? '<a href="' . e($actionUrl) . '" class="mt-1 inline-flex h-10 items-center rounded-full bg-brand px-4 font-semibold text-white hover:bg-brand-hover">' . e($actionLabel) . '</a>'
        : '';
    return '<div class="flex flex-col items-center justify-center gap-2 rounded-card border border-dashed border-line bg-card px-6 py-10 text-center">'
         . '<span class="flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand-ink">' . icon($iconName, 'size-6') . '</span>'
         . '<p class="font-display text-base font-bold">' . e($title) . '</p>'
         . '<p class="max-w-sm text-[13px] text-body">' . e($text) . '</p>' . $action . '</div>';
}

/** Progress bar with a percentage label. */
function progress_bar(int $percent, string $barClass = 'bg-brand'): string
{
    $percent = max(0, min(100, $percent));
    return '<div class="flex items-center gap-3"><div class="h-2 flex-1 rounded-full bg-line" role="progressbar" aria-valuenow="' . $percent
         . '" aria-valuemin="0" aria-valuemax="100" aria-label="Progress"><div class="h-2 rounded-full ' . e($barClass) . '" style="width: ' . $percent
         . '%"></div></div><span class="text-xs font-bold tabular-nums">' . $percent . '%</span></div>';
}

/** Five stars, filled to the nearest whole star. */
function stars(?float $rating, string $empty = '#334155'): string
{
    $html = '<span class="flex gap-1" role="img" aria-label="' . ($rating === null ? 'No rating yet' : e(number_format($rating, 1)) . ' out of 5 stars') . '">';
    for ($i = 1; $i <= 5; $i++) {
        $fill = ($rating !== null && $i <= round($rating)) ? '#F59E0B' : $empty;
        $html .= '<svg class="size-5" viewBox="0 0 24 24" fill="' . $fill . '" aria-hidden="true"><path d="' . ICONS['star'] . '"/></svg>';
    }
    return $html . '</span>';
}

/** Small POST form with one button (suspend, remove, …). $confirm adds a confirmation dialog. */
function post_button(string $action, array $fields, string $text, string $class, ?string $confirm = null): string
{
    $html = '<form method="post" action="' . e($action) . '" class="inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    return $html . '<button type="submit" class="' . e($class) . '">' . e($text) . '</button></form>';
}
