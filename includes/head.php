<?php
/**
 * HireMind — includes/head.php
 * Purpose : The <head> of every page: fonts, Tailwind (pinned CDN, D-024), the @theme design
 *           tokens copied verbatim from the approved prototype (D-023), and app.js.
 * Expects : $pageTitle (string). Optional $useCharts (bool) loads Chart.js.
 * Owner   : Area A (shared). AI note: generated with Claude Code (Opus 5.5); reviewed by the team.
 */
declare(strict_types=1);
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ?? '') !== '' ? $pageTitle . ' · ' . APP_NAME : APP_NAME) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Plus+Jakarta+Sans:wght@600;700;800&amp;display=swap">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.11"></script>
<?php if (!empty($useCharts)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
<?php endif; ?>
<style type="text/tailwindcss">
/* HireMind theme tokens (D-023) — identical to design/prototype. */
@theme {
  --font-sans: "Inter", ui-sans-serif, system-ui, sans-serif;
  --font-display: "Plus Jakarta Sans", "Inter", ui-sans-serif, sans-serif;
  --color-page: #F1F5F9;
  --color-card: #FFFFFF;
  --color-subtle: #F8FAFC;
  --color-line: #E2E8F0;
  --color-ink: #0F172A;
  --color-ink-2: #1E293B;
  --color-ink-3: #334155;
  --color-body: #475569;
  --color-muted: #64748B;
  --color-side-text: #CBD5E1;
  --color-side-muted: #94A3B8;
  --color-brand: #0F766E;
  --color-brand-hover: #115E59;
  --color-brand-ink: #134E4A;
  --color-brand-soft: #CCFBF1;
  --color-brand-mid: #99F6E4;
  --color-brand-glow: #5EEAD4;
  --radius-card: 1.25rem;
}
@layer base {
  html { color-scheme: light; }
  h1, h2, h3 { font-family: var(--font-display); letter-spacing: -0.02em; text-wrap: balance; }
  :focus-visible { outline: 2px solid var(--color-brand); outline-offset: 2px; }
  [hidden] { display: none !important; }
  details > summary { list-style: none; }
  details > summary::-webkit-details-marker { display: none; }
}
</style>
<link rel="stylesheet" href="<?= e(url('assets/css/print.css')) ?>" media="print">
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
<?php if (!empty($useCharts)): ?>
<script src="<?= e(url('assets/js/charts.js')) ?>" defer></script>
<?php endif; ?>
