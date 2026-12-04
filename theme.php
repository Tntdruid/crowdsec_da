<?php
// Look of the admin page, modelled on the Evolution skin (same design as
// the radicale_dav plugin, with the rd- prefix renamed to cs-).
?>
<style>
  /* Look of the Evolution skin. The --ui-* values are copied from the panel by
     the script below, so the page follows the colors of every installation. */
  /* The wrapper of the panel shrinks or grows with its content, which would
     widen the whole page as soon as a long text is opened. */
  #iframe-container { width: 100%; min-width: 0; }
  .cs-page { box-sizing: border-box; width: 100%; max-width: 980px; margin: 0 auto; padding: 16px; font-family: var(--cs-font, Montserrat, "Segoe UI", sans-serif); font-size: 12px; line-height: 1.67; color: #34383c; text-align: left;
    --cs-primary: rgb(var(--ui-primary-600, 37 99 235)); --cs-primary-hover: rgb(var(--ui-primary-700, 29 78 216)); --cs-line: #e5e7eb; --cs-zebra: #f9fafb; --cs-muted: #4b5563; --cs-bg: #fff; }
  .cs-page * { box-sizing: border-box; }
  .cs-page h2 { margin: 0 0 12px; padding-bottom: 8px; border-bottom: 1px solid var(--cs-line); font-size: 24px; font-weight: 500; line-height: 1.35; }
  .cs-page h3 { margin: 28px 0 4px; font-size: 16px; font-weight: 500; }
  .cs-page p { margin: 6px 0; }
  /* Running text is larger than table data, on the user and the admin page alike. */
  .cs-page p, .cs-page li { font-size: 14px; }
  .cs-page p code, .cs-page li code { font-size: 13px; }
  .cs-page .cs-hint p { font-size: inherit; }
  .cs-page.cs-admin { padding-bottom: 32px; }
  .cs-page .cs-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; justify-content: space-between; margin: 16px 0 12px; }
  .cs-page label { display: block; margin-bottom: 4px; font-weight: 700; color: var(--cs-muted); }
  .cs-page select, .cs-page input { height: 36px; min-width: 360px; max-width: 100%; padding: 0 10px; border: 1px solid var(--cs-line); border-radius: 4px; background: var(--cs-bg); color: inherit; font: inherit; font-size: 14px; }
  .cs-page select:focus, .cs-page input:focus { outline: 2px solid var(--cs-primary); outline-offset: -1px; }
  .cs-page .cs-btn { display: inline-block; padding: 6px 14px; border: 1px solid var(--cs-primary); border-radius: 4px; background: var(--cs-primary); color: #fff; font: inherit; font-weight: 500; text-transform: uppercase; text-decoration: none; cursor: pointer; }
  .cs-page .cs-btn:hover { background: var(--cs-primary-hover); border-color: var(--cs-primary-hover); }
  .cs-page .cs-btn.cs-light { background: transparent; color: var(--cs-primary); text-transform: none; padding: 3px 12px; }
  .cs-page .cs-btn.cs-light:hover { background: var(--cs-primary); color: #fff; }
  .cs-page .cs-muted { color: var(--cs-muted); }
  /* Status pills: white symbol disc on a colored gradient */
  .cs-page .cs-badge { display: inline-flex; align-items: center; gap: 5px; padding: 1px 9px 1px 2px; font-size: 11px; line-height: 16px; border-radius: 999px; color: #fff; font-weight: 700; white-space: nowrap; box-shadow: 0 1px 2px rgba(0, 0, 0, .16); }
  .cs-page .cs-badge::before { content: ""; flex: none; width: 13px; height: 13px; border-radius: 50%; background: #fff center / 9px 9px no-repeat; }
  .cs-page .cs-ok { background: linear-gradient(180deg, #27b45a, #178a40); }
  .cs-page .cs-ok::before { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath d='M2 6.4l2.7 2.7L10 3.6' fill='none' stroke='%23178a40' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E"); }
  .cs-page .cs-fail { background: linear-gradient(180deg, #e0463b, #b3261e); }
  .cs-page .cs-fail::before { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath d='M3 3l6 6M9 3l-6 6' fill='none' stroke='%23b3261e' stroke-width='2.2' stroke-linecap='round'/%3E%3C/svg%3E"); }
  .cs-page .cs-warn { background: linear-gradient(180deg, #f0a421, #cf8200); }
  .cs-page .cs-warn::before { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath d='M6 2.4v4.4M6 9.4v.2' fill='none' stroke='%23cf8200' stroke-width='2.2' stroke-linecap='round'/%3E%3C/svg%3E"); }
  .cs-page td.cs-state { width: 1%; }
  /* Radicale status: badge on the left, what was checked on the right */
  .cs-page .cs-status { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 10px 14px; border: 1px solid var(--cs-line); border-radius: 4px; }
  .cs-page .cs-probe { display: inline-flex; align-items: stretch; border: 1px solid var(--cs-line); border-radius: 4px; overflow: hidden; white-space: nowrap; }
  .cs-page .cs-probe span { padding: 3px 10px; background: var(--cs-zebra); border-right: 1px solid var(--cs-line); color: var(--cs-muted); font-weight: 700; }
  .cs-page .cs-probe code { padding: 3px 10px; background: var(--cs-bg); }
  .cs-page a:not(.cs-btn) { color: var(--cs-primary); }
  .cs-page pre { padding: 10px 14px; border: 1px solid var(--cs-line); border-radius: 4px; background: var(--cs-zebra); overflow: auto; }
  .cs-page .cs-actions { display: flex; flex-wrap: wrap; gap: 5px; }
  .cs-page .cs-hint { margin-top: 12px; padding: 34px 20px; border: 1px dashed var(--cs-line); border-radius: 4px; background: var(--cs-zebra); text-align: center; font-size: 17px; font-weight: 500; line-height: 1.5; }
  .cs-page .cs-hint .cs-btn { margin-top: 10px; font-size: 13px; padding: 8px 20px; }
  /* display rules above would otherwise override the hidden attribute */
  .cs-page [hidden] { display: none !important; }
  .cs-page table { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid var(--cs-line); border-radius: 4px; }
  .cs-page td { padding: 8px 14px; vertical-align: middle; border-top: 1px solid var(--cs-line); }
  .cs-page tr:first-child td { border-top: 0; }
  .cs-page tr:nth-child(even) td { background: var(--cs-zebra); }
  .cs-page td:first-child { width: 160px; font-weight: 700; color: var(--cs-muted); white-space: nowrap; }
  .cs-page .cs-copy { width: 1%; text-align: right; white-space: nowrap; }
  .cs-page code { font-family: Consolas, Menlo, monospace; font-size: 12px; word-break: break-all; }
  .cs-page details { margin: 8px 0; border: 1px solid var(--cs-line); border-radius: 4px; }
  .cs-page summary { padding: 9px 14px; cursor: pointer; font-weight: 700; color: var(--cs-muted); }
  .cs-page details[open] summary { border-bottom: 1px solid var(--cs-line); }
  .cs-page details > p, .cs-page details > ol { margin: 10px 14px; }
  .cs-page details > ol { padding-left: 18px; }
  :root[data-mode="dark"] body { background: #18181b; }
  :root[data-mode="dark"] .cs-page { color: #e4e4e7; --cs-line: #3f3f46; --cs-zebra: #27272a; --cs-muted: #a1a1aa; --cs-bg: #18181b; }
  @media (max-width: 640px) {
    .cs-page select, .cs-page input { min-width: 0; width: 100%; }
    .cs-page td { display: block; width: auto !important; text-align: left !important; border-top: 0; }
  }

  /* ---- CrowdSec additions (not in radicale_dav) ---- */
  .cs-page { max-width: 1120px; }
  .cs-page .cs-titlebar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid var(--cs-line); }
  .cs-page .cs-titlebar h2 { margin: 0; padding: 0; border: 0; }
  .cs-page .cs-titlebar small { margin-left: 8px; color: var(--cs-muted); }
  /* Tabs */
  .cs-page .cs-tabs { display: flex; flex-wrap: wrap; gap: 2px; margin: 18px 0 0; border-bottom: 1px solid var(--cs-line); }
  .cs-page .cs-tab { margin-bottom: -1px; padding: 8px 16px; border: 1px solid transparent; border-bottom: 0; border-radius: 4px 4px 0 0; background: none; color: var(--cs-muted); font: inherit; font-size: 13px; font-weight: 500; cursor: pointer; }
  .cs-page .cs-tab:hover { color: var(--cs-primary); }
  .cs-page .cs-tab[aria-selected="true"] { border-color: var(--cs-line); background: var(--cs-bg); color: var(--cs-primary); }
  .cs-page .cs-count { margin-left: 6px; padding: 0 7px; border: 1px solid var(--cs-line); border-radius: 999px; background: var(--cs-zebra); color: var(--cs-muted); font-size: 11px; font-weight: 700; }
  .cs-page .cs-svcs { display: flex; flex-wrap: wrap; gap: 8px 22px; }
  .cs-page .cs-svc { display: inline-flex; gap: 8px; align-items: center; }
  /* Summary cards */
  .cs-page .cs-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin: 16px 0 0; }
  .cs-page .cs-card { padding: 10px 14px; border: 1px solid var(--cs-line); border-radius: 4px; }
  .cs-page .cs-card span { display: block; color: var(--cs-muted); font-weight: 700; }
  .cs-page .cs-card strong { font-size: 22px; font-weight: 500; font-variant-numeric: tabular-nums; }
  /* Section heading with a filter or note on the right */
  .cs-page .cs-head { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; justify-content: space-between; margin: 26px 0 8px; }
  .cs-page .cs-head h3 { margin: 0; }
  .cs-page input.cs-filter { width: 240px; min-width: 0; height: 32px; }
  /* Data tables: a header row, no label column */
  .cs-page .cs-scroll { overflow-x: auto; }
  .cs-page table.cs-data th { padding: 8px 14px; border-bottom: 1px solid var(--cs-line); background: var(--cs-zebra); color: var(--cs-muted); font-weight: 700; text-align: left; white-space: nowrap; }
  .cs-page table.cs-data td:first-child { width: auto; font-weight: inherit; color: inherit; white-space: normal; }
  .cs-page table.cs-data tbody tr:nth-child(even) td { background: var(--cs-zebra); }
  .cs-page table.cs-data tbody tr:nth-child(odd) td { background: var(--cs-bg); }
  .cs-page table.cs-data .cs-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .cs-page table.cs-data td.cs-ip code { white-space: nowrap; word-break: normal; }
  .cs-page table.cs-data td.cs-act { width: 1%; text-align: right; white-space: nowrap; }
  .cs-page .cs-trunc { display: inline-block; max-width: 14em; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
  .cs-page .cs-empty { padding: 14px; border: 1px dashed var(--cs-line); border-radius: 4px; color: var(--cs-muted); font-size: 14px; }
  .cs-page .cs-desc { display: block; color: var(--cs-muted); font-size: 11px; }
  /* Small grey pill next to a value; amber for simulation */
  .cs-page .cs-tag { display: inline-block; margin-left: 6px; padding: 0 7px; border: 1px solid var(--cs-line); border-radius: 999px; background: var(--cs-zebra); color: var(--cs-muted); font-size: 11px; font-weight: 700; line-height: 16px; white-space: nowrap; }
  .cs-page .cs-tag.cs-sim { border-color: #f0c674; background: #fff7e6; color: #8a5a00; }
  .cs-page .cs-tag.cs-alert { border-color: #efb7b2; background: #fdeeed; color: #9b231b; }
  /* Result of an allowlist change */
  .cs-page .cs-notice { margin: 16px 0 0; padding: 10px 14px; border: 1px solid; border-radius: 4px; font-size: 14px; }
  .cs-page .cs-notice code { white-space: pre-wrap; }
  .cs-page .cs-notice.cs-good { border-color: #b8ddc5; background: #eff8f1; color: #1d6b3a; }
  .cs-page .cs-notice.cs-bad { border-color: #efb7b2; background: #fdeeed; color: #9b231b; }
  /* Allowlist form */
  .cs-page form.cs-allow { display: grid; grid-template-columns: minmax(170px, 1.1fr) minmax(130px, .7fr) minmax(200px, 2fr) auto; gap: 10px; align-items: end; padding: 12px 14px; border: 1px solid var(--cs-line); border-radius: 4px; background: var(--cs-zebra); }
  .cs-page form.cs-allow input, .cs-page form.cs-allow select { width: 100%; min-width: 0; }
  .cs-page form.cs-allow .cs-btn { height: 36px; }
  .cs-page .cs-myip { margin: 8px 0 0; font-size: 13px; }
  .cs-page .cs-link { padding: 0; border: 0; background: none; color: var(--cs-primary); font: inherit; text-decoration: underline; cursor: pointer; }
  .cs-page form.cs-inline { display: inline; margin: 0; }
  .cs-page .cs-btn.cs-danger { border-color: #b3261e; background: transparent; color: #b3261e; text-transform: none; padding: 3px 12px; }
  .cs-page .cs-btn.cs-danger:hover { background: #b3261e; color: #fff; }
  .cs-page pre code { word-break: normal; }
  /* Rules tab: collapsible groups with compact one-line rows */
  .cs-page .cs-status .cs-svcs { gap: 8px; }
  .cs-page .cs-rulebar { margin-top: 10px; align-items: center; }
  .cs-page label.cs-check { display: inline-flex; gap: 8px; align-items: center; margin: 0; color: inherit; font-size: 13px; font-weight: 500; cursor: pointer; }
  .cs-page label.cs-check input { width: 16px; min-width: 0; height: 16px; margin: 0; accent-color: var(--cs-primary); }
  .cs-page details.cs-group { margin: 10px 0 0; background: var(--cs-bg); }
  .cs-page details.cs-group summary { display: flex; gap: 8px; align-items: center; color: inherit; font-size: 14px; font-weight: 500; }
  .cs-page details.cs-group summary .cs-count, .cs-page details.cs-group summary .cs-tag { margin-left: 0; }
  .cs-page details.cs-group table { border: 0; border-radius: 0; }
  /* Fixed columns, so every group's table lines up with the others. */
  .cs-page table.cs-rules { table-layout: fixed; min-width: 640px; }
  .cs-page table.cs-rules th:nth-child(1) { width: 34%; }
  .cs-page table.cs-rules th:nth-child(3) { width: 80px; }
  .cs-page table.cs-rules th:nth-child(4) { width: 170px; }
  .cs-page table.cs-rules td { padding-top: 5px; padding-bottom: 5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .cs-page table.cs-rules td.cs-rule code { word-break: normal; }
  .cs-page table.cs-rules td.cs-tags { white-space: nowrap; }
  .cs-page table.cs-rules td.cs-tags .cs-tag:first-child { margin-left: 0; }
  :root[data-mode="dark"] .cs-page .cs-tag.cs-sim { border-color: #7a5a14; background: #3a2c0b; color: #f3c969; }
  :root[data-mode="dark"] .cs-page .cs-tag.cs-alert, :root[data-mode="dark"] .cs-page .cs-notice.cs-bad { border-color: #7f2a24; background: #3b1715; color: #f2a29b; }
  :root[data-mode="dark"] .cs-page .cs-notice.cs-good { border-color: #24603a; background: #12301e; color: #8fd8a8; }
  @media (max-width: 640px) {
    .cs-page table.cs-data td { display: table-cell; border-top: 1px solid var(--cs-line); }
    .cs-page form.cs-allow { grid-template-columns: 1fr; }
    .cs-page input.cs-filter { width: 100%; }
  }
</style>
<script>
  // The page runs in a frame of the panel (same origin): take over its theme.
  (function () {
    try {
      var panel = window.parent.document;
      if (panel === document) {
        return;
      }
      var from = panel.documentElement;
      var to   = document.documentElement;
      for (var i = 0; i < from.style.length; i++) {
        if (from.style[i].indexOf('--ui-') === 0) {
          to.style.setProperty(from.style[i], from.style.getPropertyValue(from.style[i]));
        }
      }
      if (from.getAttribute('data-mode')) {
        to.setAttribute('data-mode', from.getAttribute('data-mode'));
      }
      to.style.setProperty('--cs-font', window.parent.getComputedStyle(panel.body).fontFamily);
      var faces = document.createElement('style');
      Array.prototype.forEach.call(panel.styleSheets, function (sheet) {
        Array.prototype.forEach.call(sheet.cssRules, function (rule) {
          if (rule.type === CSSRule.FONT_FACE_RULE) {
            faces.textContent += rule.cssText;
          }
        });
      });
      document.head.appendChild(faces);
    } catch (e) {
      // No access to the panel: the fallback values above apply.
    }
  }());
</script>
