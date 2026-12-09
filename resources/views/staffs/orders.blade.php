<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $siteName }} — Sales Records</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --red:        #2D7A2D;
  --red-h:      #256625;
  --red-light:  #e0f0e0;
  --green:      #CC1F1F;
  --green-light:#f5e0e0;
  --orange:     #e07b00;
  --orange-light:#fef3e2;
  --blue:       #1877f2;
  --blue-light: #e7f0fd;
  --white:      #ffffff;
  --bg:         #f0f2f5;
  --surface:    #ffffff;
  --surface2:   #f7f8fa;
  --card:       #ffffff;
  --hover:      rgba(0,0,0,.03);
  --border:     #dddfe2;
  --text:       #1c1e21;
  --muted:      #65676b;
  --subtle:     #a0a3a7;
  --input-bg:   #ffffff;
  --focus:      rgba(45,122,45,0.12);
  --sidebar-w:  240px;
  --header-h:   60px;
  --shadow-sm:  0 1px 3px rgba(0,0,0,.08), 0 1px 2px rgba(0,0,0,.06);
  --shadow-md:  0 2px 8px rgba(0,0,0,.08), 0 4px 16px rgba(0,0,0,.06);
}

[data-theme="dark"] {
  --bg:         #18191a;
  --surface:    #242526;
  --surface2:   #1e1f20;
  --card:       #242526;
  --hover:      rgba(255,255,255,.04);
  --border:     #3a3b3c;
  --text:       #e4e6eb;
  --muted:      #b0b3b8;
  --subtle:     #6a6b6c;
  --input-bg:   #3a3b3c;
  --focus:      rgba(45,122,45,0.18);
  --red-light:  rgba(45,122,45,0.15);
  --green-light:rgba(204,31,31,0.15);
  --orange-light:rgba(224,123,0,0.15);
  --blue-light: rgba(24,119,242,0.15);
  --shadow-sm:  0 1px 3px rgba(0,0,0,.3);
  --shadow-md:  0 2px 8px rgba(0,0,0,.4);
}

html, body { height: 100%; font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); transition: background .3s, color .3s; overflow-x: hidden; }

/* ── Overlay for mobile ── */
.overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 90; }
.overlay.on { display: block; }

/* ── SIDEBAR ── */
.sidebar {
  position: fixed;
  top: 0; left: 0;
  width: var(--sidebar-w);
  height: 100vh;
  background: var(--surface);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  z-index: 100;
  transition: transform .3s ease, background .3s;
  overflow-y: auto;
}

.sidebar-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  height: var(--header-h);
  padding: 0 16px;
  border-bottom: 1px solid var(--border);
  flex-shrink: 0;
  text-decoration: none;
  box-sizing: border-box;
}
.sidebar-logo-icon {
  width: 36px; height: 36px;
  background: var(--red);
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
  overflow: hidden;
}
.sidebar-logo-icon img { width: 36px; height: 36px; object-fit: cover; border-radius: 8px; }
.sidebar-logo-text { line-height: 1.2; }
.sidebar-logo-text strong {
  display: block;
  font-size: 14px; font-weight: 700;
  color: var(--text);
}
.sidebar-logo-text span {
  font-size: 11px;
  color: var(--muted);
}

.sidebar-section-label {
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--subtle);
  padding: 18px 16px 6px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 9px 14px;
  margin: 1px 8px;
  border-radius: 7px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 500;
  color: var(--muted);
  transition: background .15s, color .15s;
  text-decoration: none;
  user-select: none;
}
.nav-item:hover { background: var(--bg); color: var(--text); }
.nav-item.active { background: var(--red-light); color: var(--red); font-weight: 600; }
.nav-item svg { width: 17px; height: 17px; flex-shrink: 0; }
.nav-badge {
  margin-left: auto;
  background: var(--red);
  color: #fff;
  font-size: 10px; font-weight: 700;
  border-radius: 10px;
  padding: 1px 6px;
  min-width: 18px;
  text-align: center;
}

.sidebar-bottom {
  margin-top: auto;
  padding: 12px 8px;
  border-top: 1px solid var(--border);
}
.user-chip {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border-radius: 7px;
  cursor: pointer;
  transition: background .15s;
}
.user-chip:hover { background: var(--bg); }
.user-avatar {
  width: 32px; height: 32px;
  border-radius: 50%;
  background: var(--red);
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700;
  flex-shrink: 0;
  overflow: hidden;
}
.user-avatar img {
  width: 100%; height: 100%;
  object-fit: cover;
  display: block;
}
.user-info { flex: 1; min-width: 0; }
.user-name { font-size: 13px; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-role { font-size: 11px; color: var(--muted); }

/* ── HEADER ── */
.header {
  position: fixed;
  top: 0;
  left: var(--sidebar-w);
  right: 0;
  height: var(--header-h);
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 0 20px;
  z-index: 80;
  transition: left .3s, background .3s;
}

.hamburger {
  display: none;
  background: none; border: none;
  cursor: pointer;
  padding: 6px;
  border-radius: 6px;
  color: var(--muted);
  transition: background .15s, color .15s;
}
.hamburger:hover { background: var(--bg); color: var(--text); }

.header-title {
  font-size: 17px;
  font-weight: 700;
  color: var(--text);
  flex: 1;
}

.header-search {
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--bg);
  border: 1.5px solid var(--border);
  border-radius: 7px;
  padding: 0 12px;
  height: 36px;
  transition: border-color .2s;
}
.header-search:focus-within { border-color: var(--red); }
.header-search svg { width: 14px; height: 14px; color: var(--subtle); flex-shrink: 0; }
.header-search input {
  border: none; background: none; outline: none;
  font-family: 'Inter', sans-serif;
  font-size: 14px; color: var(--text);
  width: 180px;
}
.header-search input::placeholder { color: var(--subtle); }

/* ── HEADER SEARCH SUGGESTIONS ── */
.header-search { position: relative; }
.search-panel {
  position: absolute; top: calc(100% + 8px); right: 0;
  width: 380px; max-width: 90vw; max-height: 70vh; overflow-y: auto;
  background: var(--card); border: 1px solid var(--border);
  border-radius: 12px; box-shadow: 0 12px 32px rgba(0,0,0,.14);
  z-index: 60;
}
.search-panel[hidden] { display: none; }
.sp-label { padding: 10px 14px 4px; font-size: 11.5px; font-weight: 700; color: var(--subtle); }
.sp-item {
  display: flex; align-items: center; gap: 10px;
  padding: 8px 14px; color: var(--text); text-decoration: none; cursor: pointer;
}
.sp-item:hover, .sp-item.active { background: var(--red-light); }
.sp-thumb, .sp-avatar {
  width: 34px; height: 34px; flex-shrink: 0; overflow: hidden;
  display: flex; align-items: center; justify-content: center;
}
.sp-thumb { border-radius: 8px; background: #fff; border: 1px solid var(--border); font-size: 11px; font-weight: 700; color: var(--muted); }
.sp-thumb img { width: 100%; height: 100%; object-fit: contain; }
.sp-avatar { border-radius: 50%; color: #fff; font-size: 12px; font-weight: 700; }
.sp-avatar img { width: 100%; height: 100%; object-fit: cover; }
.sp-tone-1 { background: linear-gradient(135deg,#3b82f6,#1d4ed8); }
.sp-tone-2 { background: linear-gradient(135deg,#10b981,#047857); }
.sp-tone-3 { background: linear-gradient(135deg,#f59e0b,#b45309); }
.sp-tone-4 { background: linear-gradient(135deg,#ec4899,#be185d); }
.sp-tone-5 { background: linear-gradient(135deg,#8b5cf6,#6d28d9); }
.sp-tone-6 { background: linear-gradient(135deg,#06b6d4,#0e7490); }
.sp-text { min-width: 0; flex: 1; }
.sp-name { font-size: 13px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.sp-meta { font-size: 11.5px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.search-panel mark { background: transparent; color: var(--red); font-weight: 700; }
.sp-foot {
  display: block; padding: 11px 14px; margin-top: 6px;
  border-top: 1px solid var(--border);
  font-size: 12.5px; font-weight: 600; color: var(--red); text-decoration: none;
}
.sp-foot:hover { background: var(--red-light); }
.sp-state { padding: 18px 14px; font-size: 13px; color: var(--muted); text-align: center; }



.header-actions { display: flex; align-items: center; gap: 8px; }

.icon-btn {
  width: 36px; height: 36px;
  background: var(--bg);
  border: 1.5px solid var(--border);
  border-radius: 7px;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; color: var(--muted);
  transition: border-color .2s, color .2s, background .2s;
  position: relative;
}
.icon-btn:hover { border-color: var(--red); color: var(--text); }
.icon-btn svg { width: 16px; height: 16px; }
.icon-btn .dot {
  position: absolute;
  top: 6px; right: 6px;
  width: 7px; height: 7px;
  background: var(--red);
  border-radius: 50%;
  border: 1.5px solid var(--surface);
}

/* ── NOTIFICATIONS ── */
.notif-dropdown {
  display: none; position: absolute; top: calc(100% + 10px); right: 0;
  width: 360px; max-width: 88vw;
  background: var(--card, #fff); border: 1px solid var(--border, #e5e7eb);
  border-radius: 12px; box-shadow: 0 12px 32px rgba(0,0,0,.14);
  z-index: 50; overflow: hidden;
}
.notif-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e5e7eb); }
.notif-head-title { font-size: 13px; font-weight: 700; color: var(--text, #111); }
.notif-pill { font-size: 11px; font-weight: 600; color: var(--red); background: var(--red-light); padding: 2px 8px; border-radius: 20px; }
.notif-link-btn { background: none; border: none; cursor: pointer; font: inherit; font-size: 11.5px; font-weight: 600; color: var(--muted, #666); padding: 0; }
.notif-link-btn:hover { color: var(--red); }
.notif-list { max-height: 400px; overflow-y: auto; }
.notif-section { padding: 7px 16px; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--muted, #666); background: var(--surface2, #f7f8fa); border-bottom: 1px solid var(--border, #e5e7eb); }
.notif-section.important { color: #CC1F1F; }
.notif-item { display: flex; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--border, #e5e7eb); cursor: pointer; border-left: 3px solid transparent; position: relative; }
.notif-item:hover { background: var(--hover, rgba(0,0,0,.03)); }
.notif-item.important { border-left-color: var(--tone); background: color-mix(in srgb, var(--tone) 5%, transparent); }
.notif-item.read:not(.important) { opacity: .6; }
.notif-ico { width: 36px; height: 36px; flex-shrink: 0; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--tone); background: color-mix(in srgb, var(--tone) 13%, transparent); }
.notif-body { flex: 1; min-width: 0; }
.notif-title { font-size: 12.5px; font-weight: 600; color: var(--text, #111); display: flex; align-items: center; gap: 6px; }
.notif-unread { width: 7px; height: 7px; border-radius: 50%; background: var(--red); flex-shrink: 0; }
.notif-msg { font-size: 11.5px; color: var(--muted, #666); margin-top: 2px; line-height: 1.4; }
.notif-time { font-size: 10.5px; color: var(--subtle, #999); margin-top: 4px; }
.notif-empty { padding: 28px 16px; text-align: center; font-size: 12.5px; color: var(--muted, #666); }
.notif-foot { padding: 10px 16px; text-align: center; border-top: 1px solid var(--border, #e5e7eb); }
.notif-more { display: block; width: 100%; padding: 11px 16px; background: none; border: none; border-top: 1px solid var(--border, #e5e7eb); cursor: pointer; font: inherit; font-size: 12px; font-weight: 600; color: var(--red); }
.notif-more:hover { background: var(--hover, rgba(0,0,0,.03)); }

/* ── MAIN CONTENT ── */
.main {
  margin-left: var(--sidebar-w);
  margin-top: var(--header-h);
  min-height: calc(100vh - var(--header-h));
  padding: 24px;
  transition: margin-left .3s;
}

/* ── STAT CARDS ── */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  margin-bottom: 24px;
}

.stat-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 18px 20px;
  box-shadow: var(--shadow-sm);
  transition: background .3s, box-shadow .2s;
  cursor: default;
}
.stat-card:hover { box-shadow: var(--shadow-md); }

.stat-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 14px;
}
.stat-icon {
  width: 42px; height: 42px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
}
.stat-icon svg { width: 20px; height: 20px; }
.stat-icon.red   { background: var(--red-light);    color: var(--red); }
.stat-icon.green { background: var(--green-light);  color: var(--green); }
.stat-icon.orange{ background: var(--orange-light); color: var(--orange); }
.stat-icon.blue  { background: var(--blue-light);   color: var(--blue); }

.stat-trend {
  font-size: 11px; font-weight: 600;
  padding: 3px 8px;
  border-radius: 20px;
  display: flex; align-items: center; gap: 3px;
}
.stat-trend.up   { background: var(--green-light);  color: var(--green); }
.stat-trend.down { background: var(--red-light);    color: var(--red); }

.stat-value {
  font-size: 26px;
  font-weight: 800;
  color: var(--text);
  line-height: 1;
  margin-bottom: 4px;
}
.stat-label {
  font-size: 13px;
  color: var(--muted);
}

/* ── CONTENT GRID ── */
.content-grid {
  display: grid;
  grid-template-columns: 1fr 340px;
  gap: 20px;
  margin-bottom: 24px;
}

/* ── CARD ── */
.card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  box-shadow: var(--shadow-sm);
  transition: background .3s;
  overflow: hidden;
}

.card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid var(--border);
}
.card-head h3 {
  font-size: 15px;
  font-weight: 700;
  color: var(--text);
}
.card-head-right { display: flex; align-items: center; gap: 8px; }

.btn-sm {
  padding: 5px 12px;
  border-radius: 6px;
  font-size: 12px; font-weight: 600;
  font-family: 'Inter', sans-serif;
  cursor: pointer;
  border: 1.5px solid var(--border);
  background: none;
  color: var(--muted);
  transition: border-color .2s, color .2s, background .2s;
}
.btn-sm:hover { border-color: var(--red); color: var(--red); }
.btn-sm.primary {
  background: var(--red); border-color: var(--red); color: #fff;
}
.btn-sm.primary:hover { background: var(--red-h); border-color: var(--red-h); }

/* ── TABLE ── */
.table-wrap { overflow-x: hidden; }
table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
thead th {
  padding: 10px 16px;
  text-align: left;
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .5px;
  color: var(--subtle);
  background: var(--surface2);
  border-bottom: 1px solid var(--border);
  white-space: nowrap;
}
tbody tr { transition: background .1s; }
tbody tr:hover { background: var(--bg); }
tbody td {
  padding: 12px 16px;
  border-bottom: 1px solid var(--border);
  color: var(--text);
  vertical-align: middle;
}
tbody tr:last-child td { border-bottom: none; }

.med-name { font-weight: 600; }
.med-category {
  font-size: 11px;
  color: var(--muted);
  margin-top: 1px;
}

.stock-bar-wrap { display: flex; align-items: center; gap: 8px; min-width: 100px; }
.stock-bar-bg {
  flex: 1; height: 5px;
  background: var(--border);
  border-radius: 3px;
  overflow: hidden;
}
.stock-bar-fill { height: 100%; border-radius: 3px; }
.stock-count { font-size: 12px; font-weight: 600; color: var(--text); width: 28px; text-align: right; }

.pill {
  display: inline-flex; align-items: center; gap: 4px;
  font-size: 11px; font-weight: 600;
  padding: 3px 8px;
  border-radius: 20px;
}
.pill.ok      { background: var(--green-light); color: var(--green); }
.pill.warning { background: var(--orange-light); color: var(--orange); }
.pill.danger  { background: var(--red-light);   color: var(--red); }
.pill.blue    { background: var(--blue-light);  color: var(--blue); }
.pill::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: currentColor; }

/* ── ALERT LIST ── */
.alert-list { padding: 8px 0; }
.alert-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 20px;
  border-bottom: 1px solid var(--border);
  transition: background .1s;
  cursor: default;
}
.alert-item:last-child { border-bottom: none; }
.alert-item:hover { background: var(--bg); }
.alert-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.alert-dot.red    { background: var(--red); }
.alert-dot.orange { background: var(--orange); }
.alert-info { flex: 1; min-width: 0; }
.alert-name { font-size: 13px; font-weight: 600; color: var(--text); }
.alert-detail { font-size: 11px; color: var(--muted); margin-top: 1px; }
.alert-qty {
  font-size: 13px; font-weight: 700;
  color: var(--red);
  flex-shrink: 0;
}

/* ── SALES CHART (CSS bars) ── */
.chart-wrap { padding: 20px; }
.chart-bars {
  display: flex;
  align-items: flex-end;
  gap: 6px;
  height: 120px;
  padding-bottom: 24px;
  position: relative;
  border-bottom: 2px solid var(--border);
}
.chart-bar-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  height: 100%;
  justify-content: flex-end;
  position: relative;
}
.chart-bar {
  width: 100%;
  max-width: 36px;
  border-radius: 4px 4px 0 0;
  cursor: pointer;
  transition: opacity .2s;
  background: var(--red);
  opacity: 0.7;
  position: relative;
}
.chart-bar.today { opacity: 1; }
.chart-bar:hover { opacity: 1; }
.chart-bar-label {
  position: absolute;
  bottom: -22px;
  font-size: 10px;
  color: var(--subtle);
  font-weight: 500;
  white-space: nowrap;
}
.chart-bar-col.today .chart-bar-label { color: var(--red); font-weight: 700; }
.chart-legend {
  display: flex;
  gap: 16px;
  padding: 12px 20px;
  border-top: 1px solid var(--border);
}
.legend-item { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); }
.legend-dot { width: 8px; height: 8px; border-radius: 50%; }

/* ── RECENT TRANSACTIONS ── */
.tx-list { padding: 4px 0; }
.tx-item {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 20px;
  border-bottom: 1px solid var(--border);
  transition: background .1s;
}
.tx-item:last-child { border-bottom: none; }
.tx-item:hover { background: var(--bg); }
.tx-icon {
  width: 36px; height: 36px;
  border-radius: 8px;
  background: var(--green-light);
  color: var(--green);
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.tx-icon svg { width: 16px; height: 16px; }
.tx-icon.out { background: var(--red-light); color: var(--red); }
.tx-info { flex: 1; min-width: 0; }
.tx-name { font-size: 13px; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tx-time { font-size: 11px; color: var(--muted); margin-top: 1px; }
.tx-amount { font-size: 14px; font-weight: 700; color: var(--text); flex-shrink: 0; }
.tx-amount.plus  { color: var(--green); }
.tx-amount.minus { color: var(--red); }

/* ── QUICK ACTIONS ── */
.quick-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
  margin-bottom: 24px;
}
.quick-btn {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
  padding: 14px 12px;
  display: flex; flex-direction: column; align-items: center; gap: 8px;
  cursor: pointer;
  font-size: 12px; font-weight: 600;
  color: var(--muted);
  text-align: center;
  transition: border-color .2s, color .2s, box-shadow .2s, background .2s;
  box-shadow: var(--shadow-sm);
}
.quick-btn:hover { border-color: var(--red); color: var(--red); box-shadow: var(--shadow-md); }
.quick-icon {
  width: 38px; height: 38px;
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
}
.quick-icon svg { width: 18px; height: 18px; }

/* ── BOTTOM GRID ── */
.bottom-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 24px;
}

/* ── EXPIRY TABLE ── */
.expiry-row td:first-child { font-weight: 600; }

/* ── TOAST ── */
.toast {
  position: fixed;
  bottom: 24px; right: 24px;
  background: var(--green);
  color: #fff;
  padding: 12px 18px;
  border-radius: 8px;
  font-size: 13px; font-weight: 600;
  box-shadow: 0 4px 16px rgba(0,0,0,.2);
  transform: translateY(20px);
  opacity: 0;
  transition: opacity .3s, transform .3s;
  pointer-events: none;
  z-index: 200;
  display: flex; align-items: center; gap: 8px;
}
.toast.on { opacity: 1; transform: translateY(0); }
.toast svg { width: 16px; height: 16px; }

/* ── MODAL ── */
.modal-bg {
  display: none;
  position: fixed; inset: 0;
  background: rgba(0,0,0,.5);
  z-index: 150;
  align-items: center;
  justify-content: center;
  padding: 24px;
}
.modal-bg.on { display: flex; }
.modal {
  background: var(--surface);
  border-radius: 12px;
  box-shadow: 0 8px 40px rgba(0,0,0,.2);
  width: 100%;
  max-width: 440px;
  animation: fadeUp .25s ease both;
}
.modal-head {
  padding: 18px 20px 16px;
  border-bottom: 1px solid var(--border);
  display: flex; align-items: center; justify-content: space-between;
}
.modal-head h3 { font-size: 16px; font-weight: 700; color: var(--text); }
.modal-close {
  background: none; border: none; cursor: pointer;
  color: var(--muted); padding: 4px; border-radius: 5px;
  transition: color .15s, background .15s;
}
.modal-close:hover { color: var(--text); background: var(--bg); }
.modal-body { padding: 20px; }
.field { margin-bottom: 14px; }
.field label {
  display: block;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .5px;
  color: var(--muted);
  margin-bottom: 6px;
}
.field input, .field select, .field textarea {
  width: 100%;
  padding: 0 12px;
  height: 42px;
  background: var(--input-bg);
  border: 1.5px solid var(--border);
  border-radius: 7px;
  font-family: 'Inter', sans-serif;
  font-size: 14px; color: var(--text);
  outline: none;
  transition: border-color .2s, background .3s;
}
.field input:focus, .field select:focus, .field textarea:focus { border-color: var(--red); }
.field textarea { height: 70px; padding: 10px 12px; resize: none; }
.row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.modal-foot {
  padding: 14px 20px;
  border-top: 1px solid var(--border);
  display: flex; justify-content: flex-end; gap: 8px;
}

.btn {
  padding: 9px 18px;
  border-radius: 7px;
  font-size: 14px; font-weight: 600;
  font-family: 'Inter', sans-serif;
  cursor: pointer;
  border: 1.5px solid var(--border);
  background: none; color: var(--muted);
  transition: all .2s;
}
.btn:hover { border-color: var(--red); color: var(--red); }
.btn.primary {
  background: var(--red); border-color: var(--red); color: #fff;
}
.btn.primary:hover { background: var(--red-h); border-color: var(--red-h); }

@keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

/* ── RESPONSIVE ── */
@media (max-width: 1100px) {
  .stats-grid { grid-template-columns: repeat(2, 1fr); }
  .content-grid { grid-template-columns: 1fr; }
  .bottom-grid { grid-template-columns: 1fr; }
  .quick-grid { grid-template-columns: repeat(4, 1fr); }
}

@media (max-width: 768px) {
  .sidebar { transform: translateX(calc(-1 * var(--sidebar-w))); }
  .sidebar.open { transform: translateX(0); }
  .header { left: 0; }
  .main { margin-left: 0; padding: 16px; }
  .hamburger { display: flex; }
  .header { padding: 0 12px; gap: 8px; }
  .header > .header-title { flex: 0 1 auto; min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
  .header > .header-search {
    display: flex;
    margin-left: auto;
    flex: 0 1 150px;
    min-width: 0;
    width: 150px;
    max-width: 150px;
    padding: 0 10px;
    gap: 6px;
  }
  .header > .header-search input { width: 100%; min-width: 0; font-size: 13px; }
  .header > .header-actions { flex-shrink: 0; gap: 6px; }
  /* suggestions panel: span the screen under the header instead of hanging off the narrow search box */
  .header .search-panel {
    position: fixed;
    top: calc(var(--header-h) + 6px);
    left: 8px; right: 8px;
    width: auto; max-width: none;
  }
  .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
  .quick-grid { grid-template-columns: repeat(2, 1fr); }
  .content-grid { grid-template-columns: 1fr; }
  .bottom-grid { grid-template-columns: 1fr; }
  .stat-value { font-size: 22px; }
}

@media (max-width: 480px) {
  .stats-grid { grid-template-columns: 1fr 1fr; gap: 10px; }
  .stat-card { padding: 14px; }
  .quick-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>
<style>
  /* ── Modal Backdrop ── */
  .modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }
  .modal-backdrop.open { display: flex; }
  /* Prescription gallery/zoom open on top of the details or receipt modal */
  #prescriptionModal { z-index: 1100; }
  #prescriptionZoomModal { z-index: 1200; }

  /* ── Modal Box ── */
  .modal {
    background: var(--card, #fff);
    border-radius: 16px;
    width: 100%;
    max-width: 480px;
    max-height: 90vh;
    box-shadow: 0 24px 60px rgba(0,0,0,0.18);
    overflow: hidden;
    animation: modalIn .22s ease;
    display: flex;
    flex-direction: column;
  }
  @keyframes modalIn {
    from { opacity:0; transform: translateY(18px) scale(.97); }
    to   { opacity:1; transform: none; }
  }

  .modal-header {
    padding: 20px 24px 16px;
    border-bottom: 1px solid var(--border, #e8eaf0);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
  }
  .modal-header h3 { font-size: 16px; font-weight: 700; margin: 0; color: var(--text); }
  .modal-close {
    background: none; border: none; cursor: pointer;
    color: var(--muted); padding: 4px; line-height: 1;
    border-radius: 6px; transition: background .15s;
  }
  .modal-close:hover { background: var(--surface, #f4f5f8); }

  .modal-body { padding: 20px 24px; overflow-y: auto; flex: 1 1 auto; }

  /* ── Receipt inside modal ── */
  .receipt-header {
    text-align: center;
    padding-bottom: 16px;
    border-bottom: 1px dashed var(--border, #e8eaf0);
    margin-bottom: 16px;
  }
  .receipt-header .rx-logo {
    font-size: 18px; font-weight: 800; color: var(--text);
  }
  .receipt-header .rx-sub {
    font-size: 11px; color: var(--muted); margin-top: 2px;
  }

  .receipt-meta {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px 12px;
    font-size: 12px;
    margin-bottom: 16px;
  }
  .receipt-meta .rm-label { color: var(--muted); }
  .receipt-meta .rm-value { color: var(--text); font-weight: 600; text-align: right; }

  .receipt-items {
    width: 100%;
    font-size: 12px;
    border-collapse: collapse;
    margin-bottom: 12px;
  }
  .receipt-items thead th {
    font-size: 10px; text-transform: uppercase;
    letter-spacing: .05em; color: var(--muted);
    padding: 4px 0; border-bottom: 1px solid var(--border, #e8eaf0);
    text-align: left;
  }
  .receipt-items thead th:last-child { text-align: right; }
  .receipt-items tbody td {
    padding: 7px 0;
    border-bottom: 1px solid var(--border, #e8eaf0);
    color: var(--text);
  }
  .receipt-items tbody td:last-child { text-align: right; font-weight: 600; }
  .receipt-items tfoot td {
    padding: 8px 0 2px;
    font-size: 13px; font-weight: 700; color: var(--text);
  }
  .receipt-items tfoot td:last-child { text-align: right; }

  /* ── Payment waiting banner ── */
  .payment-input-group {
    margin-top: 16px;
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .payment-input-group label {
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .05em;
  }
  .payment-input-group input {
    width: 100%;
    border: 1.5px solid var(--border, #e8eaf0);
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 14px;
    background: var(--card, #fff);
    color: var(--text);
  }
  .payment-input-group input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, .15);
  }

  .receipt-summary {
    margin-top: 14px;
    border-top: 1px dashed var(--border, #e8eaf0);
    padding-top: 12px;
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .receipt-summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    color: var(--muted);
  }
  .receipt-summary-row.total {
    font-size: 15px;
    font-weight: 800;
    color: var(--text);
    margin-top: 4px;
  }
  .receipt-status {
    margin-top: 12px;
    padding: 10px 12px;
    border-radius: 10px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 13px;
    font-weight: 600;
  }

  .modal-footer {
    padding: 14px 24px 20px;
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    border-top: 1px solid var(--border, #e8eaf0);
    flex-shrink: 0;
  }

  /* ── Confirm modal (approve step) ── */
  .confirm-icon {
    width: 52px; height: 52px;
    border-radius: 50%;
    background: #fef2f2;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 14px;
  }
  .confirm-icon svg { color: #ef4444; }
  .confirm-text { text-align: center; }
  .confirm-text h4 { font-size: 15px; font-weight: 700; color: var(--text); margin: 0 0 6px; }
  .confirm-text p  { font-size: 13px; color: var(--muted); margin: 0; line-height: 1.5; }

  /* ── Order row status badges ── */
  .pill.warn { background: #fffbeb; color: #92400e; }
  .pill.paid { background: #fef2f2; color: #b91c1c; }

  /* ── Approve / View / Detail Buttons ── */
  .btn-approve {
    font-size: 12px; font-weight: 600;
    background: #ef4444; color: #fff;
    border: none; border-radius: 7px;
    padding: 5px 13px; cursor: pointer;
    transition: background .15s, transform .1s;
  }
  .btn-approve:hover { background: #dc2626; }
  .btn-approve:active { transform: scale(.96); }
  .btn-approve:disabled, .btn-sm:disabled {
    opacity: .45; cursor: not-allowed; pointer-events: auto;
  }
  .btn-approve:disabled:hover { background: #ef4444; }
  .btn-approve:disabled:active { transform: none; }

  .btn-view {
    font-size: 12px; font-weight: 600;
    background: var(--surface, #f4f5f8); color: var(--text);
    border: 1.5px solid var(--border, #e8eaf0); border-radius: 7px;
    padding: 5px 13px; cursor: pointer;
    transition: background .15s;
  }
  .btn-view:hover { background: var(--border, #e8eaf0); }

  /* ── Detail button ── */
  .btn-detail {
    font-size: 12px; font-weight: 600;
    background: #effcf0; color: #16a34a;
    border: 1.5px solid #bbf7d0; border-radius: 7px;
    padding: 5px 13px; cursor: pointer;
    transition: background .15s, border-color .15s;
  }
  .btn-detail:hover { background: #dcfce7; border-color: #86efac; }

  /* ── Refund button ── */
  .btn-refund {
    font-size: 12px; font-weight: 600;
    background: #f97316; color: #fff;
    border: none; border-radius: 7px;
    padding: 5px 13px; cursor: pointer;
    transition: background .15s, transform .1s;
  }
  .btn-refund:hover { background: #ea6a0c; }
  .btn-refund:active { transform: scale(.96); }

  @media (max-width: 768px) {
    /* title on the left; Add Order on the right */
    .card-head .oh-left h3 { margin-right: auto; }
    .card-head .oh-left { gap: 8px !important; }
  }

  /* ── Action cell ── */
  .action-cell { display: flex; gap: 6px; align-items: center; flex-wrap: nowrap; white-space: nowrap; }
  .action-cell > * { flex-shrink: 0; white-space: nowrap; }

  /* ── Detail modal ── */
  .detail-modal { max-width: 520px; }

  .detail-order-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
    flex-wrap: wrap;
    gap: 8px;
  }
  .detail-order-id {
    font-size: 18px; font-weight: 800; color: var(--text);
  }
  .detail-order-meta {
    font-size: 12px; color: var(--muted); margin-top: 3px;
  }

  /* ── Cart items list ── */
  .cart-item-list { display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px; }
  .cart-item {
    display: flex;
    align-items: center;
    gap: 12px;
    background: var(--surface, #f4f5f8);
    border-radius: 10px;
    padding: 12px 14px;
    transition: background .15s;
  }
  .cart-item:hover { background: var(--border, #e8eaf0); }
  .cart-item-icon {
    width: 48px; height: 48px;
    border-radius: 9px;
    background: #dbeafe;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    font-size: 16px;
    overflow: hidden;
  }
  .cart-item-icon img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .cart-item-info { flex: 1; min-width: 0; }
  .cart-item-name {
    font-size: 13px; font-weight: 700; color: var(--text);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  }
  .cart-item-qty {
    font-size: 11px; color: var(--muted); margin-top: 2px;
  }
  .cart-item-price {
    font-size: 13px; font-weight: 700; color: var(--text);
    text-align: right;
    flex-shrink: 0;
  }
  .cart-item-unit-price {
    font-size: 10px; color: var(--muted); text-align: right; margin-top: 2px;
  }

  /* ── Detail total summary ── */
  .detail-summary {
    border-top: 1.5px dashed var(--border, #e8eaf0);
    padding-top: 14px;
    display: flex;
    flex-direction: column;
    gap: 6px;
  }
  .detail-summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    color: var(--muted);
  }
  .detail-summary-row.total {
    font-size: 15px;
    font-weight: 800;
    color: var(--text);
    margin-top: 4px;
  }

  /* ── Proof of payment (detail modal) ── */
  .detail-proof {
    margin-top: 16px;
  }
  .detail-proof-label {
    font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: .06em; color: var(--muted); margin-bottom: 8px;
  }
  .detail-proof-img-wrap {
    width: 100%;
    max-width: 220px;
    margin: 0 auto;
    border: 1.5px solid var(--border, #e8eaf0);
    border-radius: 12px;
    overflow: hidden;
    background: var(--surface, #f4f5f8);
  }
  .detail-proof-img-wrap img {
    display: block;
    width: 100%;
    height: auto;
    aspect-ratio: 9 / 16;
    object-fit: cover;
  }
  .detail-proof-note {
    text-align: center;
    font-size: 11px;
    color: var(--muted);
    margin-top: 6px;
  }

  /* ── Prescription requirement (detail modal) ── */
  .rx-view-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: var(--blue-light);
    color: var(--blue);
    border: 1.5px solid var(--blue);
    border-radius: 8px;
    padding: 9px 14px;
    font-size: 12.5px;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: background .15s, color .15s;
  }
  .rx-view-btn:hover { background: var(--blue); color: #fff; }
  .rx-view-btn svg { flex-shrink: 0; }

  .prescription-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
    gap: 12px;
  }
  .prescription-card {
    border: 1.5px solid var(--border, #e8eaf0);
    border-radius: 10px;
    overflow: hidden;
    background: var(--surface, #f4f5f8);
    cursor: pointer;
    transition: border-color .15s, transform .1s;
  }
  .prescription-card:hover { border-color: var(--blue); transform: translateY(-2px); }
  .prescription-card img {
    display: block;
    width: 100%;
    height: 130px;
    object-fit: cover;
    background: var(--surface2, #eef0f3);
  }
  .prescription-card-label {
    padding: 7px 9px;
    font-size: 11px;
    font-weight: 700;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  /* ── Detail customer chip ── */
  .detail-customer-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: var(--surface, #f4f5f8);
    border-radius: 30px;
    padding: 6px 12px 6px 6px;
  }
  .detail-customer-avatar {
    width: 26px; height: 26px;
    border-radius: 50%;
    background: linear-gradient(135deg, #3b82f6, #8b5cf6);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    display: flex; align-items: center; justify-content: center;
    overflow: hidden; flex-shrink: 0;
  }
  .detail-customer-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .detail-customer-name {
    font-size: 12px; font-weight: 700; color: var(--text);
  }


  /* ── Orders table: fixed layout, long text is cut with "…" (no scrolling) ── */
  #ordersTable { table-layout: fixed; width: 100%; }
  #ordersTable thead th,
  #ordersTable tbody td {
    padding-left: 8px; padding-right: 8px;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  #ordersTable thead th:first-child, #ordersTable tbody td:first-child { padding-left: 14px; }
  #ordersTable .c-id      { width: 13%; }
  #ordersTable .c-phone   { width: 10%; }
  #ordersTable .c-items   { width: 7%; }
  #ordersTable .c-total   { width: 9%; }
  #ordersTable .c-date    { width: 10%; }
  #ordersTable .c-pay     { width: 7%; }
  #ordersTable .c-status  { width: 11%; }
  #ordersTable .c-action  { width: 22%; }
  /* Customer / Due Date / Cancelation Reason share whatever space is left */
  #ordersTable tbody td.col-action { overflow: visible; }
  #ordersTable .btn-approve, #ordersTable .btn-view,
  #ordersTable .btn-detail,  #ordersTable .btn-refund { padding: 5px 10px; white-space: nowrap; }

  /* Very small screens: buttons can't sit side by side in a squeezed table,
     so keep a minimum width there (scrolls sideways on phones only). */
  @media (max-width: 900px) {
    .table-wrap { overflow-x: auto; }
    #ordersTable { min-width: 860px; }
  }

  /* ── Order search bar (2nd search: order #, customer, product) ── */
  .order-search-bar {
    display: flex; align-items: center; gap: 12px; flex-wrap: wrap;
    padding: 12px 20px;
    border-bottom: 1px solid var(--border);
    background: var(--surface2);
  }
  .order-search {
    position: relative; flex: 1 1 320px; max-width: 360px;
    margin-left: auto;              /* pushes the search box to the right */
    display: flex; align-items: center;
    background: var(--input-bg);
    border: 1.5px solid var(--border);
    border-radius: 7px;
    height: 36px; padding: 0 10px; gap: 8px;
    transition: border-color .2s, box-shadow .2s;
  }
  .order-search:focus-within { border-color: var(--red); box-shadow: 0 0 0 3px var(--focus); }
  .order-search svg { width: 14px; height: 14px; color: var(--subtle); flex-shrink: 0; }
  .order-search input {
    flex: 1; min-width: 0; border: none; background: none; outline: none;
    font-family: 'Inter', sans-serif; font-size: 13.5px; color: var(--text);
  }
  .order-search input::placeholder { color: var(--subtle); }
  .order-search-clear {
    display: none; background: none; border: none; cursor: pointer;
    color: var(--muted); font-size: 18px; line-height: 1; padding: 0 2px; border-radius: 4px;
  }
  .order-search-clear:hover { color: var(--red); }
  .order-search.has-value .order-search-clear { display: block; }
  .order-search-meta { font-size: 12px; color: var(--muted); order: -1; }  /* match count sits on the left */
  .order-search-meta a { color: var(--red); font-weight: 600; cursor: pointer; text-decoration: none; }
  .order-search-meta a:hover { text-decoration: underline; }
  #ordersBody tr.no-results td { text-align: center; color: var(--muted); padding: 28px 16px; white-space: normal; }
  @media (max-width: 768px) {
    .order-search-bar { padding: 12px; }
    .order-search { flex-basis: 100%; max-width: none; margin-left: 0; }
    .order-search-meta { order: 0; }
  }

  /* dark-mode patches */
  [data-theme="dark"] .confirm-icon { background: #450a0a; }
  [data-theme="dark"] .modal { background: var(--card, #1e2130); }
  [data-theme="dark"] .receipt-header .rx-logo,
  [data-theme="dark"] .confirm-text h4 { color: #f1f5f9; }
  [data-theme="dark"] .btn-detail { background: #14532d; border-color: #22c55e; }
  [data-theme="dark"] .btn-detail:hover { background: #16a34a; }
  [data-theme="dark"] .cart-item { background: rgba(255,255,255,.05); }
  [data-theme="dark"] .cart-item:hover { background: rgba(255,255,255,.09); }
  [data-theme="dark"] .cart-item-icon { background: #1e3a5f; }
  [data-theme="dark"] .detail-customer-chip { background: rgba(255,255,255,.07); }
  [data-theme="dark"] .payment-input-group input { background: rgba(255,255,255,.05); color: #f1f5f9; }
  [data-theme="dark"] .receipt-status { background: #450a0a; color: #fee2e2; }
</style>
</head>
<body>

<!-- ═══════════════ TOAST ═══════════════ -->
<div class="toast" id="toast">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
  <span id="toastMsg">Done.</span>
</div>

<div class="overlay" id="overlay"></div>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<aside class="sidebar" id="sidebar">
  @php $staff = $staff ?? auth('staff')->user(); @endphp
  <a class="sidebar-logo" href="{{ route('staff.dashboard') }}">
    <div class="sidebar-logo-icon">
      <img src="{{ $logo2 ? asset($logo2) : '' }}" alt="{{ $siteName }}">
    </div>
    <div class="sidebar-logo-text">
      <strong>{{ $siteName }}</strong>
      <span>Staff Portal</span>
    </div>
  </a>

  <div class="sidebar-section-label">Main</div>
  <a class="nav-item" href="{{ route('staff.dashboard') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
    Dashboard
  </a>
  <a class="nav-item" href="{{ route('staff.inventory') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
    Inventory
  </a>
  <a class="nav-item active" href="{{ route('staff.orders') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
    Orders
  </a>

  <div class="sidebar-section-label">Manage</div>
  <a class="nav-item" href="{{ route('staff.stocks') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
    Stocks
  </a>
  <a class="nav-item" href="{{ route('staff.reports') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
    Reports
  </a>
  <a class="nav-item" href="{{ route('staff.expiry') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    Expiry Tracking
  </a>

        <a class="nav-item" href="{{ route('staff.settings') }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
    Settings
  </a>

  <a href = "{{ route('staff.profile') }}" style = "text-decoration: none;">
  <div class="sidebar-bottom">
      @csrf
      <button type="submit" class="user-chip" style="width:100%;border:none;cursor:pointer;font:inherit;text-align:left;background:transparent;">
        <div class="user-avatar">
          @if(auth('staff')->user()->profile_picture)
            <img src="{{ asset(auth('staff')->user()->profile_picture) }}" alt="{{ auth('staff')->user()->first_name ?? 'Staff' }} {{ auth('staff')->user()->last_name ?? 'User' }}" />
          @else
            {{ strtoupper(substr(auth('staff')->user()->first_name ?? 'S', 0, 1)) }}{{ strtoupper(substr(auth('staff')->user()->last_name ?? 'T', 0, 1)) }}
          @endif
        </div>
        <div class="user-info">
          <div class="user-name">{{ auth('staff')->user()->first_name ?? 'Staff' }} {{ auth('staff')->user()->last_name ?? 'User' }}</div>
          <div class="user-role">Pharmacy Staff</div>
        </div>
      </button>
  </div>
</a>

</aside>

<!-- ═══════════════ HEADER ═══════════════ -->
<header class="header">
  <button class="hamburger" id="hamburger" aria-label="Toggle sidebar">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  </button>
  <div class="header-title">Sales Records</div>
  <form class="header-search" id="staffSearch" action="{{ route('staff.search') }}" method="GET" role="search" autocomplete="off">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" name="q" id="staffSearchInput" placeholder="Search products or orders…" value="{{ $q ?? '' }}" maxlength="100" aria-label="Search products or orders" aria-controls="staffSearchPanel" aria-expanded="false">
    <div class="search-panel" id="staffSearchPanel" role="listbox" hidden></div>
  </form>
  <div class="header-actions">
    <div style="position:relative;">
      <button class="icon-btn" id="notifBtn" title="Notifications">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <div class="dot" id="notifDot" style="display:none;"></div>
      </button>

      <div id="notifDropdown" class="notif-dropdown">
        <div class="notif-head">
          <span class="notif-head-title">Notifications</span>
          <span style="display:flex;align-items:center;gap:10px;">
            <button type="button" class="notif-link-btn" id="notifReadAll" style="display:none;">Mark all read</button>
            <span class="notif-pill" id="notifCount" style="display:none;"></span>
          </span>
        </div>

        <div class="notif-list" id="notifList">
          <div class="notif-empty">Loading…</div>
        </div>

        <div class="notif-foot">
          <button type="button" class="notif-link-btn" id="notifMore" style="color:var(--red);font-size:12px;">View all notifications</button>
        </div>
      </div>
    </div>


    <button class="icon-btn" id="themeBtn" title="Toggle dark mode">
      <span id="themeIco"></span>
    </button>
  </div>
</header>

<!-- ═══════════════ MAIN ═══════════════ -->
<main class="main">

  <div style="margin-bottom:20px;">
    <div style="font-size:20px;font-weight:800;color:var(--text);">Sales Records</div>
    <div style="font-size:13px;color:var(--muted);margin-top:3px;">Review and approve incoming customer orders.</div>
  </div>

  <!-- Stats -->
  <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
    <div class="stat-card">
      <div class="stat-top"><div class="stat-icon" style="background:#fff7ed;color:#f97316;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      </div></div>
      <div class="stat-value" id="pendingCount">5</div>
      <div class="stat-label">Pending Approval</div>
    </div>
    <div class="stat-card">
      <div class="stat-top"><div class="stat-icon blue">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><polyline points="20 6 9 17 4 12"/></svg>
      </div></div>
      <div class="stat-value" id="approvedCount">0</div>
      <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card">
      <div class="stat-top"><div class="stat-icon green">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
      </div></div>
      <div class="stat-value" id="awaitingPayCount">0</div>
      <div class="stat-label">Awaiting Payment</div>
    </div>
  </div>

  <!-- Orders Table -->
  <div class="card">
    <div class="card-head">
      <div class="oh-left" style="display:flex;gap:12px;align-items:center;">
        <h3>Incoming Orders</h3>
        <button class="btn-sm primary" type="button" onclick="openAddOrderModal()">+ Add Order</button>
      </div>
      <div class="oh-tabs" style="display:flex;gap:8px;align-items:center;">
        <span style="font-size:12px;color:var(--muted);" id="tabPending" class="tab-link active-tab" onclick="filterTable('pending')" style="cursor:pointer;">Pending</span>
        <span style="font-size:12px;color:var(--muted);cursor:pointer;" id="tabConfirmed" class="tab-link" onclick="filterTable('confirmed')">Confirmed</span>
        <span style="font-size:12px;color:var(--muted);cursor:pointer;" id="tabApproved" class="tab-link" onclick="filterTable('approved')">For Pick Up</span>
        <span style="font-size:12px;color:var(--muted);cursor:pointer;" id="tabCompleted" class="tab-link" onclick="filterTable('completed')">Completed</span>
        <span style="font-size:12px;color:var(--muted);cursor:pointer;" id="tabCancelled" class="tab-link" onclick="filterTable('cancelled')">Cancelled</span>
      </div>
    </div>
    <style>
      .tab-link { cursor:pointer; padding:4px 10px; border-radius:6px; font-weight:600; transition:background .15s,color .15s; }
      .tab-link:hover { background:var(--surface,#f4f5f8); color:var(--text); }
      .tab-link.active-tab { background:var(--primary,#2D7A2D); color:#fff !important; }

      /* Mobile only: title + Add Order on one row, status tabs on their own row, all fitting the width */
      @media (max-width: 768px) {
        .card-head { flex-wrap: wrap; row-gap: 12px; padding: 14px 12px; }
        .card-head .oh-left { width: 100%; justify-content: space-between; }
        .card-head .oh-left h3 { white-space: nowrap; }
        .card-head .oh-left .btn-sm { white-space: nowrap; flex-shrink: 0; }
        .card-head .oh-tabs { width: 100%; gap: 4px !important; justify-content: space-between; }
        .card-head .oh-tabs .tab-link {
          flex: 1 1 auto; min-width: 0;
          padding: 6px 4px; text-align: center;
          font-size: 11px !important; white-space: nowrap;
        }
      }
      @media (max-width: 380px) {
        .card-head .oh-tabs { gap: 2px !important; }
        .card-head .oh-tabs .tab-link { padding: 6px 2px; font-size: 10px !important; }
      }
    </style>
    <!-- Order search: matches order number, customer name, or any product in the order -->
    <div class="order-search-bar">
      <div class="order-search" id="orderSearchBox">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="orderSearchInput" placeholder="Search by order number, customer, phone or product…" maxlength="100" autocomplete="off" aria-label="Search orders by order number, customer or product">
        <button type="button" class="order-search-clear" id="orderSearchClear" aria-label="Clear search" title="Clear">&times;</button>
      </div>
      <div class="order-search-meta" id="orderSearchMeta"></div>
    </div>

    <div class="table-wrap">
      <table id="ordersTable">
        <thead>
          <tr>
            <th class="c-id">#</th>
            <th class="c-customer">Customer</th>
            <th class="c-phone">Phone Number</th>
            <th class="c-items">Items</th>
            <th class="c-total">Total</th>
            <th class="c-date">Date</th>
            <th id="dueDateHeader" style="display:none;">Due Date</th>
            <th id="cancelReasonHeader" style="display:none;">Cancelation Reason</th>
            <th class="c-pay">Payment</th>
            <th class="c-status">Status</th>
            <th class="c-action">Action</th>
          </tr>
        </thead>
        <tbody id="ordersBody">
          <!-- injected by JS -->
        </tbody>
      </table>
    </div>
  </div>

</main>

<!-- ═══════════════ ORDER DETAIL MODAL ═══════════════ -->
<div class="modal-backdrop" id="detailModal">
  <div class="modal detail-modal">
    <div class="modal-header">
      <h3>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right:6px;vertical-align:-2px;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        Order Details
      </h3>
      <button class="modal-close" onclick="closeModal('detailModal')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body" style="max-height:70vh;overflow-y:auto;">

      <!-- Order top info -->
      <div class="detail-order-info">
        <div>
          <div class="detail-order-id" id="dOrderId">—</div>
          <div class="detail-order-meta" id="dOrderMeta">—</div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <span id="dStatusBadge" class="pill warn">Pending</span>
          <span id="dPaymentBadge" class="pill ok">Cash</span>
        </div>
      </div>

      <!-- Customer chip -->
      <div style="margin-bottom:18px;">
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:6px;">Customer</div>
        <div class="detail-customer-chip">
          <div class="detail-customer-avatar" id="dCustomerInitials">—</div>
          <div class="detail-customer-name" id="dCustomerName">—</div>
        </div>
      </div>

      <!-- Items in cart -->
      <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:8px;">
        Items in Order (<span id="dItemCount">0</span>)
      </div>
      <div class="cart-item-list" id="dCartItems">
        <!-- injected -->
      </div>

      <!-- Prescriptions (only shown when the order contains prescription-required items) -->
      <div class="detail-proof" id="dPrescriptionSection" style="display:none;margin-bottom:18px;">
        <div class="detail-proof-label">Prescription Requirement</div>
        <button class="rx-view-btn" onclick="openPrescriptions()">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="15" x2="15" y2="15"/><line x1="9" y1="11" x2="12" y2="11"/></svg>
          View Prescriptions (<span id="dPrescriptionCount">0</span>)
        </button>
      </div>

      <!-- Summary -->
      <div class="detail-summary">
        <div class="detail-summary-row total">
          <span>Total Due</span>
          <span id="dTotal">—</span>
        </div>
      </div>

      <!-- Proof of payment (shown for online app orders — image if uploaded, notice if not) -->
      <div class="detail-proof" id="dProofSection" style="display:none;">
        <div class="detail-proof-label">Proof of Payment</div>
        <div class="detail-proof-img-wrap" id="dProofImgWrap">
          <img id="dProofImage" src="" alt="Proof of payment">
        </div>
        <div class="detail-proof-note" id="dProofNote">Customer already paid via online app — awaiting approval.</div>
        <!-- Stand-in for the customer-side upload (demo) -->
        <div id="dProofUploadWrap" style="display:none;text-align:center;margin-top:10px;">
          <input type="file" id="dProofUploadInput" accept="image/*" onchange="handleProofUpload(event)" style="font-size:12px;max-width:100%;">
        </div>
      </div>

      <!-- Proof of refund (only shown once a cancelled online-paid order has been refunded) -->
      <div class="detail-proof" id="dRefundProofSection" style="display:none;">
        <div class="detail-proof-label">Proof of Refund</div>
        <div class="detail-proof-img-wrap">
          <img id="dRefundProofImage" src="" alt="Proof of refund">
        </div>
        <div class="detail-proof-note">Refund has been processed for this order.</div>
      </div>

    </div>
    <div class="modal-footer">
      <button class="btn-sm" onclick="closeModal('detailModal')" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Close</button>
      <button class="btn-sm" id="detailApproveBtn" onclick="approveFromDetail()" style="background:#ef4444;color:#fff;border:none;">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;vertical-align:-2px;"><polyline points="20 6 9 17 4 12"/></svg>
        <span id="detailApproveBtnLabel">Approve Order</span>
      </button>
    </div>
  </div>
</div>

<!-- ═══════════════ CONFIRM APPROVE MODAL ═══════════════ -->
<div class="modal-backdrop" id="confirmModal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="confirmModalHeader">Confirm Approval</h3>
      <button class="modal-close" onclick="closeModal('confirmModal')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div class="confirm-icon">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      </div>
      <div class="confirm-text">
        <h4 id="confirmTitle">Approve Order #1042?</h4>
        <p id="confirmSub">This will generate a receipt and send a payment link to the customer.</p>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-sm" onclick="closeModal('confirmModal')" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Cancel</button>
      <button class="btn-sm primary" id="confirmApproveBtn" onclick="doApprove()">Approve & Generate Receipt</button>
    </div>
  </div>
</div>

<!-- ═══════════════ CANCEL ORDER MODAL ═══════════════ -->
<div class="modal-backdrop" id="cancelModal">
  <div class="modal">
    <div class="modal-header">
      <h3>Cancel Order</h3>
      <button class="modal-close" onclick="closeModal('cancelModal')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <p style="font-size:13px;color:var(--muted);margin-bottom:14px;" id="cancelModalSub">Cancel Order #1042?</p>
      <div class="field">
        <label for="cancelReasonSelect">Cancelation Reason</label>
        <select id="cancelReasonSelect" onchange="toggleOtherCancelReason()">
          <option value="Cancelled">Cancelled</option>
          <option value="Session Expired">Session Expired</option>
          <option value="Customer Request">Customer Request</option>
          <option value="Out of Stock">Out of Stock</option>
          <option value="Payment Failed">Payment Failed</option>
          <option value="Other">Other</option>
        </select>
      </div>
      <div class="field" id="cancelReasonOtherField" style="display:none;">
        <label for="cancelReasonOther">Specify Reason</label>
        <input type="text" id="cancelReasonOther" placeholder="Enter reason">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-sm" onclick="closeModal('cancelModal')" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Back</button>
      <button class="btn-sm" onclick="confirmCancelOrder()" style="background:var(--red);border-color:var(--red);color:#fff;">Cancel Order</button>
    </div>
  </div>
</div>

<!-- ═══════════════ REFUND MODAL ═══════════════ -->
<div class="modal-backdrop" id="refundModal">
  <div class="modal">
    <div class="modal-header">
      <h3>Process Refund</h3>
      <button class="modal-close" onclick="closeModal('refundModal')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <p style="font-size:13px;color:var(--muted);margin-bottom:14px;" id="refundModalSub">Refund Order #1037?</p>
      <div class="field">
        <label for="refundProofInput">Refund Proof</label>
        <input type="file" id="refundProofInput" accept="image/*" onchange="handleRefundProofSelect(event)">
      </div>
      <div id="refundProofPreviewWrap" style="display:none;margin-top:10px;">
        <img id="refundProofPreview" src="" alt="Refund proof preview" style="max-width:100%;border-radius:8px;border:1px solid var(--border);">
      </div>
      <p id="refundProofError" style="display:none;font-size:12px;color:var(--red);margin-top:8px;">Please upload a proof of refund before continuing.</p>
    </div>
    <div class="modal-footer">
      <button class="btn-sm" onclick="closeModal('refundModal')" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Cancel</button>
      <button class="btn-sm" onclick="confirmRefund()" style="background:#f97316;border-color:#f97316;color:#fff;">Confirm Refund</button>
    </div>
  </div>
</div>

<!-- ═══════════════ ADD ORDER (MANUAL) MODAL ═══════════════ -->
<style>
  #addOrderModal .modal { max-width:640px; border-radius:8px; box-shadow:0 10px 30px rgba(0,0,0,.18); animation:none; }
  #addOrderModal .modal-header { padding:16px 24px; }
  #addOrderModal .modal-header h3 { font-size:15px; font-weight:600; }
  #addOrderModal .modal-body { padding:20px 24px; }
  #addOrderModal .modal-footer { padding:14px 24px; background:var(--surface2); }
  #addOrderModal .field { margin-bottom:14px; }
  #addOrderModal .field label { font-size:12.5px; font-weight:500; text-transform:none; letter-spacing:0; color:var(--text); margin-bottom:5px; }
  #addOrderModal .field input, #addOrderModal .field select { height:38px; border:1px solid var(--border); border-radius:6px; font-size:13.5px; }
  #addOrderModal .field input:focus, #addOrderModal .field select:focus { border-color:#6b7280; box-shadow:0 0 0 3px rgba(107,114,128,.15); }
  #addOrderModal .field input[type=file] { height:auto; padding:7px 10px; font-size:12.5px; }

  .ao-intro { font-size:13px; color:var(--muted); margin:0 0 18px; line-height:1.5; }
  .ao-grid { display:grid; grid-template-columns:1fr 1fr; gap:0 16px; }
  .ao-grid .full { grid-column:1 / -1; }
  .ao-section { font-size:13px; font-weight:600; color:var(--text); padding-bottom:8px; margin:0 0 14px; border-bottom:1px solid var(--border); }
  .ao-divider { height:0; margin:22px 0 18px; }
  .ao-item { margin-bottom:8px; }
  .ao-row { display:grid; grid-template-columns:1fr 76px 96px 30px; gap:8px; align-items:center; }
  .ao-row select, .ao-row input { width:100%; height:38px; padding:0 10px; border:1px solid var(--border); border-radius:6px; background:var(--input-bg); color:var(--text); font-size:13px; font-family:inherit; outline:none; }
  .ao-row select:focus, .ao-row input:focus { border-color:#6b7280; box-shadow:0 0 0 3px rgba(107,114,128,.15); }
  .ao-prod { min-width:0; }
  .ao-prod input[type=text] { text-overflow:ellipsis; }
  .ao-prod-panel { display:none; position:fixed; z-index:2000; background:var(--surface); border:1px solid var(--border); border-radius:6px; box-shadow:0 8px 24px rgba(0,0,0,.16); max-height:260px; overflow-y:auto; }
  .ao-prod-item { padding:8px 12px; font-size:13px; color:var(--text); cursor:pointer; }
  .ao-prod-item + .ao-prod-item { border-top:1px solid var(--border); }
  .ao-prod-item:hover, .ao-prod-item.active { background:var(--surface2); }
  .ao-prod-item.disabled { opacity:.5; cursor:not-allowed; }
  .ao-prod-item.disabled:hover { background:transparent; }
  .ao-prod-name { font-weight:500; }
  .ao-prod-meta { font-size:12px; color:var(--muted); margin-top:2px; }
  .ao-prod-empty { padding:10px 12px; font-size:13px; color:var(--muted); }
  .ao-line-total { font-size:13px; font-weight:500; text-align:right; }
  .ao-remove { width:30px; height:30px; border:none; border-radius:6px; background:transparent; color:var(--muted); cursor:pointer; font-size:18px; line-height:1; }
  .ao-remove:hover { background:var(--surface2); color:var(--text); }
  .ao-upload { margin-top:6px; padding:10px 12px; border:1px solid var(--border); border-radius:6px; background:var(--surface2); }
  .ao-upload label { display:block; font-size:12.5px; font-weight:500; color:var(--text); margin-bottom:5px; }
  .ao-upload input[type=file] { width:100%; font-size:12.5px; color:var(--text); }
  .ao-add-btn { margin-top:4px; padding:6px 12px; font-size:12.5px; font-weight:500; border:1px solid var(--border); border-radius:6px; background:var(--surface); color:var(--text); cursor:pointer; font-family:inherit; }
  .ao-add-btn:hover { background:var(--surface2); border-color:#9ca3af; }
  .ao-total { display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border); margin-top:14px; padding-top:12px; font-size:14px; font-weight:600; }
  .ao-hint { font-size:12px; color:var(--muted); margin:2px 0 0; line-height:1.5; }
  #addOrderModal .field.ao-suggest-host { position:relative; }
  .ao-suggest { display:none; position:absolute; left:0; right:0; top:100%; margin-top:4px; z-index:30; background:var(--surface); border:1px solid var(--border); border-radius:6px; box-shadow:0 8px 24px rgba(0,0,0,.16); max-height:240px; overflow-y:auto; }
  .ao-suggest-item { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:9px 12px; font-size:13px; color:var(--text); cursor:pointer; }
  .ao-suggest-item + .ao-suggest-item { border-top:1px solid var(--border); }
  .ao-suggest-item:hover, .ao-suggest-item.active { background:var(--surface2); }
  .ao-suggest-phone { font-size:12px; color:var(--muted); white-space:nowrap; }
  #addOrderModal .field input.ao-locked { background:var(--surface2); color:var(--muted); cursor:not-allowed; }
  .ao-error { display:none; font-size:12.5px; color:var(--green); background:var(--green-light); border:1px solid var(--green); border-radius:6px; padding:8px 12px; margin-top:14px; }
  .ao-btn { padding:8px 16px; font-size:13px; font-weight:500; font-family:inherit; border-radius:6px; cursor:pointer; border:1px solid var(--border); background:var(--surface); color:var(--text); }
  .ao-btn:hover { background:var(--surface2); border-color:#9ca3af; }
  .ao-btn.primary { background:#1f2937; border-color:#1f2937; color:#fff; }
  .ao-btn.primary:hover { background:#111827; border-color:#111827; }
  .ao-btn:disabled { opacity:.55; cursor:not-allowed; }
  [data-theme="dark"] .ao-btn.primary { background:#e5e7eb; border-color:#e5e7eb; color:#111827; }
  [data-theme="dark"] .ao-btn.primary:hover { background:#fff; border-color:#fff; }
  @media (max-width:560px) { .ao-grid { grid-template-columns:1fr; } .ao-row { grid-template-columns:1fr 70px 30px; } .ao-line-total { display:none; } }
</style>
<div class="modal-backdrop" id="addOrderModal">
  <div class="ao-prod-panel" id="aoProdPanel" role="listbox"></div>
  <div class="modal">
    <div class="modal-header">
      <h3>Add Order (Manual)</h3>
      <button class="modal-close" onclick="closeModal('addOrderModal')" aria-label="Close">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <p class="ao-intro">Records an already-paid, picked-up sale. It is saved as <strong>Completed</strong> and the stock is deducted.</p>

      <!-- ── ORDER ── -->
      <div class="ao-section">Order details</div>
      <div class="ao-grid">
        <div class="field">
          <label for="aoPayment">Payment method</label>
          <select id="aoPayment" onchange="aoPaymentChanged()"><option value="cash">Cash</option><option value="app">App (online)</option></select>
        </div>
        <div class="field"><label for="aoDate">Order date &amp; time</label><input type="datetime-local" id="aoDate"></div>
      </div>
      <div class="ao-upload" id="aoProofWrap" style="display:none;margin:-2px 0 4px;">
        <label for="aoProof">Proof of payment * (image, max 5 MB)</label>
        <input type="file" id="aoProof" accept="image/*" onchange="aoCheckFile(this)">
      </div>

      <div class="ao-divider"></div>

      <div class="ao-section">Products</div>
      <div id="aoRows"></div>
      <button class="ao-add-btn" type="button" onclick="addOrderRow()">Add product</button>
      <div class="ao-total"><span>Total</span><span id="aoTotal">₱0.00</span></div>

      <!-- Cash only: money received from the customer (app payments are paid in full online) -->
      <div id="aoCashWrap" style="margin-top:14px;">
        <div class="field" style="margin-bottom:8px;">
          <label for="aoPaymentAmount">Payment amount *</label>
          <input type="number" id="aoPaymentAmount" min="0" step="0.01" placeholder="Enter amount received" oninput="aoUpdateChange()">
        </div>
        <div class="ao-total" style="border-top:none;margin-top:0;padding-top:0;font-weight:500;">
          <span>Change</span><span id="aoChange">—</span>
        </div>
      </div>

      <div class="ao-divider"></div>

      <!-- ── CUSTOMER ── -->
      <div class="ao-section">Customer information</div>
      <div class="ao-grid">
        <div class="field ao-suggest-host"><label for="aoFirst">First name</label><input type="text" id="aoFirst" maxlength="255" autocomplete="off" placeholder="Optional" role="combobox" aria-autocomplete="list" aria-controls="aoSuggest"><div class="ao-suggest" id="aoSuggest" role="listbox"></div></div>
        <div class="field"><label for="aoLast">Last name</label><input type="text" id="aoLast" maxlength="255" autocomplete="off" placeholder="Optional"></div>
        <div class="field"><label for="aoEmail">Email</label><input type="email" id="aoEmail" maxlength="255" autocomplete="off" placeholder="Optional"></div>
        <div class="field"><label for="aoPhone">Contact number</label><input type="text" id="aoPhone" maxlength="20" autocomplete="off" placeholder="09171589782"><p class="ao-hint" id="aoPhoneNote">Leave blank to use the default number 09171589782.</p></div>
        <div class="field full"><label for="aoAddress">Address</label><input type="text" id="aoAddress" maxlength="500" autocomplete="off" placeholder="Optional"></div>
        <div class="field"><label for="aoPassword">Password</label><input type="password" id="aoPassword" maxlength="255" autocomplete="new-password" value="admin123"></div>
        <div class="field"><label for="aoProfile">Profile picture <span style="font-weight:400;color:var(--muted);">(optional)</span></label><input type="file" id="aoProfile" accept="image/*" onchange="aoCheckFile(this)"><p class="ao-hint" id="aoProfileNote" style="display:none;">The registered profile picture is kept.</p></div>
      </div>

      <p id="aoError" class="ao-error"></p>
    </div>
    <div class="modal-footer">
      <button class="ao-btn" type="button" onclick="closeModal('addOrderModal')">Cancel</button>
      <button class="ao-btn primary" type="button" id="aoSubmit" onclick="submitAddOrder()">Add Order</button>
    </div>
  </div>
</div>

<!-- ═══════════════ PRESCRIPTIONS MODAL ═══════════════ -->
<div class="modal-backdrop" id="prescriptionModal">
  <div class="modal detail-modal">
    <div class="modal-header">
      <h3>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right:6px;vertical-align:-2px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="15" x2="15" y2="15"/><line x1="9" y1="11" x2="12" y2="11"/></svg>
        Prescription Files
      </h3>
      <button class="modal-close" onclick="closeModal('prescriptionModal')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body" style="max-height:70vh;overflow-y:auto;">
      <p style="font-size:12px;color:var(--muted);margin-bottom:14px;" id="presModalSub">—</p>
      <div class="prescription-grid" id="prescriptionGrid">
        <!-- injected -->
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn-sm" onclick="closeModal('prescriptionModal')" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Close</button>
    </div>
  </div>
</div>

<!-- ═══════════════ PRESCRIPTION ZOOM MODAL ═══════════════ -->
<div class="modal-backdrop" id="prescriptionZoomModal">
  <div class="modal" style="max-width:480px;">
    <div class="modal-header">
      <h3 id="presZoomLabel">Prescription</h3>
      <button class="modal-close" onclick="closeModal('prescriptionZoomModal')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body" style="text-align:center;">
      <img id="presZoomImage" src="" alt="Prescription" style="max-width:100%;border-radius:10px;border:1px solid var(--border);">
    </div>
    <div class="modal-footer">
      <button class="btn-sm" onclick="closeModal('prescriptionZoomModal')" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Close</button>
    </div>
  </div>
</div>

<!-- ═══════════════ RECEIPT MODAL ═══════════════ -->
<div class="modal-backdrop" id="receiptModal">
  <div class="modal">
    <div class="modal-header">
      <h3>Order Receipt — <span id="receiptOrderId"></span></h3>
      <button class="modal-close" onclick="closeModal('receiptModal')">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">

      <!-- Receipt header -->
      <div class="receipt-header">
        <div class="rx-logo">💊 {{ $siteName }}</div>
        <div class="rx-sub">Official Sales Receipt</div>
      </div>

      <!-- Meta -->
      <div class="receipt-meta">
        <span class="rm-label">Customer</span><span class="rm-value" id="rCustomer">—</span>
        <span class="rm-label">Order #</span><span class="rm-value" id="rOrderId">—</span>
        <span class="rm-label">Date</span><span class="rm-value" id="rDate">—</span>
        <span class="rm-label">Payment</span><span class="rm-value" id="rMethod">—</span>
      </div>

      <!-- Items -->
      <table class="receipt-items">
        <thead>
          <tr><th>Item</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr>
        </thead>
        <tbody id="rItemsBody"></tbody>
        <tfoot>
          <tr>
            <td colspan="3">Total</td>
            <td id="rTotal">—</td>
          </tr>
        </tfoot>
      </table>

      <!-- Prescriptions (only shown when the order contains prescription-required items) -->
      <div class="detail-proof" id="rPrescriptionSection" style="display:none;margin-bottom:18px;">
        <div class="detail-proof-label">Prescription Requirement</div>
        <button class="rx-view-btn" onclick="openPrescriptions(currentReceiptId)">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="15" x2="15" y2="15"/><line x1="9" y1="11" x2="12" y2="11"/></svg>
          View Prescriptions (<span id="rPrescriptionCount">0</span>)
        </button>
      </div>

      <!-- Proof of payment (online app orders — image if uploaded, notice if not; stays visible after completion) -->
      <div class="detail-proof" id="rProofSection" style="display:none;">
        <div class="detail-proof-label">Proof of Payment</div>
        <div class="detail-proof-img-wrap" id="rProofImgWrap">
          <img id="rProofImage" src="" alt="Proof of payment">
        </div>
        <div class="detail-proof-note" id="rProofNote">Customer already paid via online app.</div>
      </div>

      <div class="receipt-summary">
        <div class="receipt-summary-row">
          <span>Payment</span>
          <span id="rPayment">—</span>
        </div>
        <div class="receipt-summary-row" id="rChangeRow" style="display:none;">
          <span>Change</span>
          <span id="rChange">—</span>
        </div>
      </div>

      <div class="payment-input-group" id="paymentInputGroup">
        <label for="paymentAmountInput">Payment Amount</label>
        <input type="number" id="paymentAmountInput" min="0" step="0.01" placeholder="Enter amount" oninput="updateChangePreview()">
      </div>

      <div class="receipt-status" id="receiptStatus" style="display:none;">Transaction completed.</div>

    </div>
    <div class="modal-footer" id="receiptFooterActions"></div>
  </div>
</div>

<script>
// ── Theme ──────────────────────────────────────────────
const html = document.documentElement;
const themeBtn = document.getElementById('themeBtn');
const themeIco = document.getElementById('themeIco');
const MOON = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>`;
const SUN  = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>`;

const setTheme = dark => {
  html.setAttribute('data-theme', dark ? 'dark' : 'light');
  themeIco.innerHTML = dark ? SUN : MOON;
  localStorage.setItem('theme', dark ? 'dark' : 'light');
};
const saved = localStorage.getItem('theme');
setTheme(saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches);
themeBtn.addEventListener('click', () => setTheme(html.getAttribute('data-theme') !== 'dark'));

// ── Sidebar (mobile) ────────────────────────────────────
const sidebar   = document.getElementById('sidebar');
const overlay   = document.getElementById('overlay');
const hamburger = document.getElementById('hamburger');

hamburger.addEventListener('click', () => {
  sidebar.classList.toggle('open');
  overlay.classList.toggle('on');
});
overlay.addEventListener('click', () => {
  sidebar.classList.remove('open');
  overlay.classList.remove('on');
});
</script>
<script>
/* ─── Order Data (loaded from StaffOrdersController@data) ─── */
let ORDERS = [];

const CSRF   = document.querySelector('meta[name="csrf-token"]').content;
const ROUTES = {
  data: @json(route('staff.orders.data')),
  base: @json(url('/staff/orders')),
  products: @json(route('staff.orders.products')),
  customers: @json(route('staff.orders.customers')),
  byPhone: @json(route('staff.orders.customers.byPhone')),
  store: @json(route('staff.orders.store')),
};

// Orders sit in "For Pick Up" for 5 hours; the server auto-cancels them after
// that with the reason "Order expired". Re-poll so the table catches it live.
const ORDERS_POLL_MS = 60 * 1000;

async function orderApi(method, path, body = null) {
  // FormData (file uploads) must NOT get a manual Content-Type — the browser
  // adds the multipart boundary itself.
  const isForm = body instanceof FormData;
  const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF };
  if (!isForm) headers['Content-Type'] = 'application/json';
  const res = await fetch(ROUTES.base + path, {
    method,
    headers,
    body: body ? (isForm ? body : JSON.stringify(body)) : null,
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.message || 'Something went wrong.');
  return data;
}

async function loadOrders(silent = false) {
  try {
    const res = await fetch(ROUTES.data, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('Failed to load orders.');
    const data = await res.json();
    ORDERS = data.orders;
    renderTable(currentFilter);
    if (data.expired_count > 0) {
      showToast(data.expired_count + ' order' + (data.expired_count > 1 ? 's' : '') + ' expired and cancelled.');
    }
  } catch (e) {
    if (!silent) showToast(e.message);
  }
}

/* helpers */
function orderTotal(order) {
  return order.items.reduce((s, i) => s + i.qty * i.price, 0);
}
function esc(v) { return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function fmt(n) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
function paymentLabel(order) { return order.payment === 'online' ? 'App' : 'Cash'; }
function paymentPill(order)  { return `<span class="pill ${order.payment === 'online' ? 'blue' : 'ok'}">${paymentLabel(order)}</span>`; }
// Online-app orders can't be reserved until the customer has uploaded proof of payment
function canReserve(order) { return order.payment !== 'online' || !!order.proofImage; }
function genRef() { return Math.random().toString(36).slice(2,10).toUpperCase(); }
function initials(name) {
  return name.split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
}

/* ─── Current filter & pending action ─── */
let currentFilter = 'pending';
let pendingApproveId = null;
let detailOrderId = null;
let currentReceiptId = null;

/* ─── Render table ─── */
function renderTable(filter) {
  currentFilter = filter;
  const body = document.getElementById('ordersBody');
  let filtered = [];
  if (filter === 'pending') {
    filtered = ORDERS.filter(o => o.status === 'pending');
  } else if (filter === 'confirmed') {
    filtered = ORDERS.filter(o => o.status === 'confirmed');
  } else if (filter === 'approved') {
    filtered = ORDERS.filter(o => o.status === 'approved');
  } else if (filter === 'completed') {
    filtered = ORDERS.filter(o => o.status === 'completed');
  } else if (filter === 'cancelled') {
    filtered = ORDERS.filter(o => o.status === 'cancelled');
  } else {
    filtered = ORDERS;
  }
  // 2nd search bar: narrow the current tab by order #, customer or product
  filtered = filtered.filter(matchesOrderSearch);
  body.innerHTML = '';
  if (!filtered.length && orderSearchTerms().length) {
    const cols = 9 + (filter === 'approved' ? 1 : 0) + (filter === 'cancelled' ? 1 : 0);
    body.innerHTML = `<tr class="no-results"><td colspan="${cols}">No orders in this tab match “${esc(document.getElementById('orderSearchInput').value.trim())}”.</td></tr>`;
  }
  filtered.forEach(order => {
    const total = orderTotal(order);
    const isPending = order.status === 'pending';
    const isConfirmed = order.status === 'confirmed';
    const isApproved = order.status === 'approved'
    const isCompleted = order.status === 'completed';
    const isCancelled = order.status === 'cancelled';
    const tr = document.createElement('tr');

    const dueDate = order.dueDate || '—';

    tr.id = 'row-' + order.id.replace('#','');
    tr.innerHTML = `
      <td style="color:var(--muted);font-size:12px;" title="${esc(order.id)}">${esc(order.id)}</td>
      <td title="${esc(order.customer)}">${esc(order.customer)}</td>
      <td style="font-size:12px;color:var(--muted);" title="${esc(order.customerPhone || '—')}">${esc(order.customerPhone || '—')}</td>
      <td>${order.items.length} item${order.items.length > 1 ? 's' : ''}</td>
      <td style="font-weight:700;">${fmt(total)}</td>
      <td style="font-size:12px;color:var(--muted);" title="${esc(order.date)}">${esc(order.date)}</td>
      ${isApproved ? `<td style="font-size:12px;color:var(--muted);" title="${esc(dueDate)}">${esc(dueDate)}</td>` : ''}
      ${isCancelled ? `<td style="font-size:12px;color:var(--muted);" title="${esc(order.cancelReason || '—')}">${esc(order.cancelReason || '—')}</td>` : ''}
      <td>${paymentPill(order)}</td>
      <td>
        ${isCompleted
          ? '<span class="pill paid">Completed</span>'
          : isCancelled
            ? '<span class="pill danger">Cancelled</span>'
            : isPending
            ? `<span class="pill ${order.paidOnline ? 'blue' : 'warn'}">Pending</span>`
            : isConfirmed
              ? `<span class="pill blue">Confirmed</span>`
              : isApproved
                ? `<span class="pill ${order.paidOnline ? 'paid' : 'blue'}">For Pick Up</span>`
                : '<span class="pill ok">Completed</span>'}
      </td>
      <td class="col-action">
        <div class="action-cell">
          ${isCompleted
            ? `<button class="btn-detail" onclick="deleteCurrentReceiptOrder('${order.id}')">Delete</button> 
               <button class="btn-view" onclick="openReceipt('${order.id}')">Receipt</button>`
            : isCancelled
              ? `<div style="display:flex;align-items:center;gap:6px;flex-wrap:nowrap;"><button class="btn-view" onclick="openDetail('${order.id}')">Details</button>${order.paidOnline
                    ? (order.refunded
                        ? '<span class="pill ok">Refunded</span>'
                        : `<button class="btn-refund" onclick="openRefundModal('${order.id}')">Refund</button>`)
                    : ''}</div>`
              : isPending
                ? `<button class="btn-detail" onclick="rejectOrder('${order.id}')">Reject</button>
                   <button class="btn-view" onclick="openDetail('${order.id}')">Details</button>
                   <button class="btn-approve" onclick="openConfirm('${order.id}', 'confirm')">Approve</button>`
                : isConfirmed
                  ? `<button class="btn-view" onclick="openDetail('${order.id}')">Details</button>
                     <button class="btn-detail" onclick="openCancelModal('${order.id}')">Cancel</button>
                     <button class="btn-approve" onclick="openConfirm('${order.id}', 'reserve')" ${canReserve(order) ? '' : 'disabled title="Waiting for the customer to upload proof of payment"'}>Reserve</button>`
                  : isApproved
                    ? `<button class="btn-detail" onclick="openCancelModal('${order.id}')">Cancel</button>
                       <button class="btn-view" onclick="openReceipt('${order.id}')">Receipt</button>`
                    : ''
          }
        </div>
      </td>
    `;
    body.appendChild(tr);
  });

  const dueDateHeader = document.getElementById('dueDateHeader');
  if (dueDateHeader) dueDateHeader.style.display = filter === 'approved' ? '' : 'none';

  const cancelReasonHeader = document.getElementById('cancelReasonHeader');
  if (cancelReasonHeader) cancelReasonHeader.style.display = filter === 'cancelled' ? '' : 'none';

  updateStats();
  updateTabs();
  applySearch();
  updateOrderSearchMeta();
}

function filterTable(f) { renderTable(f); }

function updateStats() {
  document.getElementById('pendingCount').textContent  = ORDERS.filter(o => o.status === 'pending').length;
  document.getElementById('approvedCount').textContent = ORDERS.filter(o => o.status === 'completed').length;
  document.getElementById('awaitingPayCount').textContent = ORDERS.filter(o => o.status === 'approved').length;
}

function updateTabs() {
  ['pending','confirmed','approved','completed','cancelled'].forEach(f => {
    const el = document.getElementById('tab' + f.charAt(0).toUpperCase() + f.slice(1));
    el.classList.toggle('active-tab', f === currentFilter);
  });
}

/* ─── Detail modal ─── */
function openDetail(id) {
  const order = ORDERS.find(o => o.id === id);
  if (!order) return;
  detailOrderId = id;

  document.getElementById('dOrderId').textContent   = order.id;
  document.getElementById('dOrderMeta').textContent = order.date;
  const avatarEl = document.getElementById('dCustomerInitials');
  if (order.customerPhoto) {
    avatarEl.innerHTML = `<img src="${esc(order.customerPhoto)}" alt="" data-initials="${esc(initials(order.customer))}" onerror="this.parentNode.textContent=this.dataset.initials">`;
  } else {
    avatarEl.textContent = initials(order.customer);
  }
  document.getElementById('dCustomerName').textContent     = order.customer;
  document.getElementById('dItemCount').textContent  = order.items.length;

  // status & payment method badges
  const sBadge = document.getElementById('dStatusBadge');
  sBadge.textContent = order.status === 'pending' ? 'Pending' : order.status === 'confirmed' ? 'Confirmed' : order.status === 'approved' ? 'For Pick Up' : order.status === 'cancelled' ? 'Cancelled' : 'Completed';
  sBadge.className   = 'pill ' + (order.status === 'pending' ? (order.paidOnline ? 'blue' : 'warn') : order.status === 'confirmed' ? 'blue' : order.status === 'approved' ? (order.paidOnline ? 'paid' : 'blue') : order.status === 'cancelled' ? 'danger' : 'ok');

  const pBadge = document.getElementById('dPaymentBadge');
  pBadge.textContent = paymentLabel(order);
  pBadge.className   = 'pill ' + (order.payment === 'online' ? 'blue' : 'ok');

  // cart items
  const cartEl = document.getElementById('dCartItems');
  cartEl.innerHTML = '';
  order.items.forEach(item => {
    const subtotal = item.qty * item.price;
    const div = document.createElement('div');
    div.className = 'cart-item';
    div.innerHTML = `
      <div class="cart-item-icon">${item.image
          ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" onerror="this.style.visibility='hidden'">`
          : ''}</div>
      <div class="cart-item-info">
        <div class="cart-item-name">${item.name}${item.requiresPrescription ? ' <span class="pill blue" style="font-size:9px;padding:1px 6px;vertical-align:1px;">Rx</span>' : ''}</div>
        <div class="cart-item-qty">Qty: ${item.qty} &nbsp;·&nbsp; ${fmt(item.price)} each</div>
      </div>
      <div>
        <div class="cart-item-price">${fmt(subtotal)}</div>
        <div class="cart-item-unit-price">subtotal</div>
      </div>
    `;
    cartEl.appendChild(div);
  });

  // summary
  document.getElementById('dTotal').textContent = fmt(orderTotal(order));

  // proof of payment (online app orders only — image if uploaded, notice if not)
  const proofSection = document.getElementById('dProofSection');
  const proofImgWrap = document.getElementById('dProofImgWrap');
  const proofNote    = document.getElementById('dProofNote');
  const uploadWrap   = document.getElementById('dProofUploadWrap');
  uploadWrap.style.display = 'none';
  document.getElementById('dProofUploadInput').value = '';
  if (order.proofImage) {
    document.getElementById('dProofImage').src = order.proofImage;
    proofImgWrap.style.display = '';
    proofSection.style.display = '';
    proofNote.textContent = order.status === 'cancelled'
      ? (order.refunded ? 'Customer already paid via online app — refund has been processed.' : 'Customer already paid via online app — refund pending.')
      : order.status === 'confirmed'
        ? 'Customer already paid via online app — ready to reserve.'
        : 'Customer already paid via online app — awaiting approval.';
  } else if (order.payment === 'online') {
    proofImgWrap.style.display = 'none';
    proofSection.style.display = '';
    proofNote.textContent = 'No proof of payment uploaded yet.' + (order.status === 'confirmed' ? ' The order can be reserved once the customer uploads it.' : '');
    if (order.status === 'pending' || order.status === 'confirmed') uploadWrap.style.display = '';
  } else {
    proofSection.style.display = 'none';
  }

  const refundProofSection = document.getElementById('dRefundProofSection');
  if (order.refunded && order.refundProof) {
    document.getElementById('dRefundProofImage').src = order.refundProof;
    refundProofSection.style.display = '';
  } else {
    refundProofSection.style.display = 'none';
  }

  // prescriptions — only shown when at least one item in the order requires one
  const rxItems = order.items.filter(i => i.requiresPrescription);
  const prescriptionSection = document.getElementById('dPrescriptionSection');
  if (rxItems.length > 0) {
    document.getElementById('dPrescriptionCount').textContent = rxItems.length;
    prescriptionSection.style.display = '';
  } else {
    prescriptionSection.style.display = 'none';
  }

  // show/hide approve/reserve button in footer
  const approveBtn = document.getElementById('detailApproveBtn');
  const approveBtnLabel = document.getElementById('detailApproveBtnLabel');
  if (order.status === 'pending') {
    approveBtn.style.display = '';
    approveBtnLabel.textContent = 'Approve Order';
  } else if (order.status === 'confirmed') {
    approveBtn.style.display = '';
    approveBtnLabel.textContent = 'Reserve Order';
  } else {
    approveBtn.style.display = 'none';
  }
  const blocked = order.status === 'confirmed' && !canReserve(order);
  approveBtn.disabled = blocked;
  approveBtn.title    = blocked ? 'Waiting for the customer to upload proof of payment' : '';
  approveBtn.style.opacity = blocked ? '.45' : '';
  approveBtn.style.cursor  = blocked ? 'not-allowed' : '';

  openModal('detailModal');
}

/* ─── Prescriptions gallery (opened from the details modal) ─── */
function openPrescriptions(orderId = detailOrderId) {
  const order = ORDERS.find(o => o.id === orderId);
  if (!order) return;

  const rxItems = order.items.filter(i => i.requiresPrescription);
  document.getElementById('presModalSub').textContent =
    `${rxItems.length} prescription file${rxItems.length > 1 ? 's' : ''} attached to Order ${order.id}`;

  const grid = document.getElementById('prescriptionGrid');
  grid.innerHTML = '';
  rxItems.forEach(item => {
    const card = document.createElement('div');
    card.className = 'prescription-card';
    card.onclick = () => openPrescriptionZoom(item.prescriptionImage, item.name);
    card.innerHTML = `
      <img src="${item.prescriptionImage}" alt="Prescription for ${item.name}">
      <div class="prescription-card-label">${item.name}</div>
    `;
    grid.appendChild(card);
  });

  openModal('prescriptionModal');
}

function openPrescriptionZoom(src, name) {
  document.getElementById('presZoomImage').src = src;
  document.getElementById('presZoomLabel').textContent = name;
  openModal('prescriptionZoomModal');
}

function handleProofUpload(event) {
  const file = event.target.files && event.target.files[0];
  const order = ORDERS.find(o => o.id === detailOrderId);
  if (!file || !order) return;
  const reader = new FileReader();
  reader.onload = e => {
    order.proofImage = e.target.result;
    order.paidOnline = true;
    renderTable(currentFilter);
    openDetail(order.id);
    showToast('Proof of payment uploaded for order ' + order.id + '.');
  };
  reader.readAsDataURL(file);
}

function approveFromDetail() {
  const order = ORDERS.find(o => o.id === detailOrderId);
  if (!order) return;
  if (order.status === 'confirmed' && !canReserve(order)) return;
  const type = order.status === 'confirmed' ? 'reserve' : 'confirm';
  closeModal('detailModal');
  setTimeout(() => openConfirm(detailOrderId, type), 200);
}

async function rejectOrder(id) {
  const order = ORDERS.find(o => o.id === id);
  if (!order) return;
  try {
    await orderApi('PUT', `/${order.dbId}/cancel`, { reason: 'Rejected by pharmacy' });
    await loadOrders(true);
    showToast('Order ' + id + ' has been rejected.');
  } catch (e) { showToast(e.message); }
}

let pendingCancelId = null;

function openCancelModal(id) {
  const order = ORDERS.find(o => o.id === id);
  if (!order) return;
  pendingCancelId = id;
  document.getElementById('cancelModalSub').textContent = `Cancel Order ${id}?`;
  document.getElementById('cancelReasonSelect').value = 'Cancelled';
  document.getElementById('cancelReasonOtherField').style.display = 'none';
  document.getElementById('cancelReasonOther').value = '';
  openModal('cancelModal');
}

function toggleOtherCancelReason() {
  const sel = document.getElementById('cancelReasonSelect').value;
  document.getElementById('cancelReasonOtherField').style.display = sel === 'Other' ? '' : 'none';
}

async function confirmCancelOrder() {
  const order = ORDERS.find(o => o.id === pendingCancelId);
  if (!order) return;
  const selected = document.getElementById('cancelReasonSelect').value;
  const reason = selected === 'Other'
    ? (document.getElementById('cancelReasonOther').value.trim() || 'Other')
    : selected;

  closeModal('cancelModal');
  try {
    await orderApi('PUT', `/${order.dbId}/cancel`, { reason });
    await loadOrders(true);
    showToast('Order ' + order.id + ' cancelled — ' + reason + '.');
  } catch (e) { showToast(e.message); }
}

let pendingRefundId = null;      // order_number shown in the UI (e.g. ORD-20260926-00001)
let pendingRefundFile = null;    // the File chosen in the modal
let refundSubmitting = false;

const REFUND_MAX_BYTES = 5 * 1024 * 1024; // keep in sync with StaffOrdersController@refund

function resetRefundModal() {
  pendingRefundFile = null;
  refundSubmitting = false;
  document.getElementById('refundProofInput').value = '';
  document.getElementById('refundProofPreviewWrap').style.display = 'none';
  document.getElementById('refundProofPreview').src = '';
  const err = document.getElementById('refundProofError');
  err.style.display = 'none';
  err.textContent = 'Please upload a proof of refund before continuing.';
  setRefundBusy(false);
}

function setRefundBusy(busy) {
  const btn = document.querySelector('#refundModal .btn-sm[onclick="confirmRefund()"]');
  if (!btn) return;
  btn.disabled = busy;
  btn.textContent = busy ? 'Processing…' : 'Confirm Refund';
}

function showRefundError(msg) {
  const err = document.getElementById('refundProofError');
  err.textContent = msg;
  err.style.display = '';
}

function openRefundModal(id) {
  const order = ORDERS.find(o => o.id === id);
  if (!order) return;
  if (order.refunded) { showToast('This order has already been refunded.'); return; }
  pendingRefundId = id;
  resetRefundModal();
  document.getElementById('refundModalSub').textContent =
    `Refund Order ${id} (${fmt(orderTotal(order))})?`;
  openModal('refundModal');
}

function handleRefundProofSelect(event) {
  const file = event.target.files && event.target.files[0];
  if (!file) {
    pendingRefundFile = null;
    document.getElementById('refundProofPreviewWrap').style.display = 'none';
    return;
  }
  if (!file.type.startsWith('image/')) {
    pendingRefundFile = null;
    event.target.value = '';
    document.getElementById('refundProofPreviewWrap').style.display = 'none';
    showRefundError('Please choose an image file.');
    return;
  }
  if (file.size > REFUND_MAX_BYTES) {
    pendingRefundFile = null;
    event.target.value = '';
    document.getElementById('refundProofPreviewWrap').style.display = 'none';
    showRefundError('Image is too large (max 5 MB).');
    return;
  }
  pendingRefundFile = file;
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('refundProofPreview').src = e.target.result;
    document.getElementById('refundProofPreviewWrap').style.display = '';
    document.getElementById('refundProofError').style.display = 'none';
  };
  reader.readAsDataURL(file);
}

async function confirmRefund() {
  if (refundSubmitting) return;
  const order = ORDERS.find(o => o.id === pendingRefundId);
  if (!order) return;

  if (!pendingRefundFile) {
    showRefundError('Please upload a proof of refund before continuing.');
    return;
  }

  refundSubmitting = true;
  setRefundBusy(true);

  try {
    const form = new FormData();
    form.append('proof_of_refund', pendingRefundFile);
    // POST (not PUT): PHP doesn't parse multipart bodies on PUT requests.
    await orderApi('POST', `/${order.dbId}/refund`, form);

    const refundedId = pendingRefundId;
    closeModal('refundModal');
    resetRefundModal();
    await loadOrders(true);   // pulls refunded + refundProof from the server
    showToast('Refund processed for order ' + refundedId + '.');
  } catch (e) {
    refundSubmitting = false;
    setRefundBusy(false);
    showRefundError(e.message);
  }
}

/* ─── Confirm modal ─── */
let pendingActionType = null; // 'confirm' (pending → confirmed) or 'reserve' (confirmed → for pick up)

function openConfirm(id, type) {
  const guard = ORDERS.find(o => o.id === id);
  if (type === 'reserve' && guard && !canReserve(guard)) return;
  pendingApproveId = id;
  pendingActionType = type;
  const order = ORDERS.find(o => o.id === id);
  const headerEl = document.getElementById('confirmModalHeader');
  const titleEl  = document.getElementById('confirmTitle');
  const subEl    = document.getElementById('confirmSub');
  const btnEl    = document.getElementById('confirmApproveBtn');

  if (type === 'reserve') {
    headerEl.textContent = 'Confirm Reservation';
    titleEl.textContent  = `Reserve Order ${id}?`;
    subEl.textContent    = `This will generate a receipt for ${order.customer} and send a payment link.`;
    btnEl.textContent    = 'Reserve & Generate Receipt';
  } else {
    headerEl.textContent = 'Confirm Approval';
    titleEl.textContent  = `Approve Order ${id}?`;
    subEl.textContent    = `This will confirm the order for ${order.customer} and prepare it for reservation.`;
    btnEl.textContent    = 'Approve';
  }
  openModal('confirmModal');
}

async function doApprove() {
  const order = ORDERS.find(o => o.id === pendingApproveId);
  if (!order) return;
  const isReserve = pendingActionType === 'reserve';
  closeModal('confirmModal');

  try {
    await orderApi('PUT', `/${order.dbId}/${isReserve ? 'ready' : 'confirm'}`);
    await loadOrders(true);
    if (isReserve) {
      showToast('Order ' + order.id + ' reserved — now for pick up!');
      setTimeout(() => openReceipt(order.id), 400);
    } else {
      showToast('Order ' + order.id + ' confirmed!');
    }
  } catch (e) { showToast(e.message); }
}

/* ─── Receipt modal ─── */
function updateReceiptFooter(order) {
  const footer = document.getElementById('receiptFooterActions');
  if (!footer) return;

  if (order.status === 'completed') {
    footer.innerHTML = `
      <button class="btn-sm" onclick="deleteCurrentReceiptOrder()" style="background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;">Delete</button>
      <button class="btn-sm" onclick="printReceipt()" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Print Receipt</button>
      `;
  } else {
    footer.innerHTML = `
      <button class="btn-sm" onclick="closeModal('receiptModal')" style="background:var(--surface,#f4f5f8);color:var(--text);border:1.5px solid var(--border,#e8eaf0);">Close</button>
      <button class="btn-sm primary" onclick="submitReceipt()">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;vertical-align:-2px;"><polyline points="20 6 9 17 4 12"/></svg>
        Submit
      </button>
    `;
  }
}

function openReceipt(id) {
  const order = ORDERS.find(o => o.id === id);
  if (!order) return;
  currentReceiptId = id;
  document.getElementById('receiptOrderId').textContent = order.id;
  document.getElementById('rCustomer').textContent = order.customer;
  document.getElementById('rOrderId').textContent   = order.id;
  document.getElementById('rDate').textContent      = order.date;
  document.getElementById('rMethod').textContent    = paymentLabel(order);

  const tbody = document.getElementById('rItemsBody');
  tbody.innerHTML = '';
  order.items.forEach(item => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${item.name}</td>
      <td>${item.qty}</td>
      <td>${fmt(item.price)}</td>
      <td>${fmt(item.qty * item.price)}</td>
    `;
    tbody.appendChild(tr);
  });

  document.getElementById('rTotal').textContent = fmt(orderTotal(order));

  // prescriptions — only shown when at least one item in the order requires one
  const rxItems = order.items.filter(i => i.requiresPrescription);
  const rPrescriptionSection = document.getElementById('rPrescriptionSection');
  if (rxItems.length > 0) {
    document.getElementById('rPrescriptionCount').textContent = rxItems.length;
    rPrescriptionSection.style.display = '';
  } else {
    rPrescriptionSection.style.display = 'none';
  }

  // proof of payment — online app orders only, for every status (incl. completed)
  const rProofSection = document.getElementById('rProofSection');
  const rProofImgWrap = document.getElementById('rProofImgWrap');
  const rProofNote    = document.getElementById('rProofNote');
  if (order.proofImage) {
    document.getElementById('rProofImage').src = order.proofImage;
    rProofImgWrap.style.display = '';
    rProofNote.textContent = 'Customer already paid via online app.';
    rProofSection.style.display = '';
  } else if (order.payment === 'online') {
    rProofImgWrap.style.display = 'none';
    rProofNote.textContent = 'No proof of payment uploaded.';
    rProofSection.style.display = '';
  } else {
    rProofSection.style.display = 'none';
  }

  const paymentInputGroup = document.getElementById('paymentInputGroup');
  const receiptStatus = document.getElementById('receiptStatus');
  const paymentInput = document.getElementById('paymentAmountInput');
  paymentInput.value = '';
  if (order.status === 'completed') {
    // Saved values come from the server (orders.payment; change = payment − total)
    paymentInputGroup.style.display = 'none';
    receiptStatus.style.display = '';
    receiptStatus.textContent = 'Transaction completed.';
    document.getElementById('rPayment').textContent = order.paymentAmount == null ? '—' : fmt(order.paymentAmount);
    document.getElementById('rChangeRow').style.display = order.change > 0 ? '' : 'none';
    document.getElementById('rChange').textContent = fmt(order.change || 0);
  } else if (order.payment === 'online') {
    // Already paid through the app — nothing to collect at the counter
    paymentInputGroup.style.display = 'none';
    receiptStatus.style.display = 'none';
    document.getElementById('rPayment').textContent = fmt(orderTotal(order));
    document.getElementById('rChangeRow').style.display = 'none';
    document.getElementById('rChange').textContent = '—';
  } else {
    // Cash order waiting for pick up: staff enters the money received
    paymentInputGroup.style.display = '';
    receiptStatus.style.display = 'none';
    document.getElementById('rPayment').textContent = '—';
    document.getElementById('rChangeRow').style.display = 'none';
    document.getElementById('rChange').textContent = '—';
  }

  updateReceiptFooter(order);
  openModal('receiptModal');
}

/* Live "Payment" / "Change" preview while the amount is being typed (cash orders) */
function updateChangePreview() {
  const order = ORDERS.find(o => o.id === currentReceiptId);
  if (!order) return;
  const value = parseFloat(document.getElementById('paymentAmountInput').value);
  const rPayment   = document.getElementById('rPayment');
  const rChangeRow = document.getElementById('rChangeRow');
  const rChange    = document.getElementById('rChange');

  if (Number.isNaN(value) || value < 0) {
    rPayment.textContent = '—';
    rChangeRow.style.display = 'none';
    return;
  }
  const change = Math.round((value - orderTotal(order)) * 100) / 100;
  rPayment.textContent = fmt(value);
  rChangeRow.style.display = '';
  rChange.textContent = change >= 0 ? fmt(change) : 'Short by ' + fmt(-change);
}

async function submitReceipt() {
  const order = ORDERS.find(o => o.id === currentReceiptId);
  if (!order) return;
  const total = orderTotal(order);
  let body = null;

  // Cash orders must record the money received; app orders were paid online.
  if (order.payment !== 'online') {
    const paymentValue = parseFloat(document.getElementById('paymentAmountInput').value);
    if (Number.isNaN(paymentValue) || paymentValue < 0) {
      showToast('Enter a valid payment amount.');
      return;
    }
    if (Math.round(paymentValue * 100) < Math.round(total * 100)) {
      showToast('Payment is less than the order total (' + fmt(total) + ').');
      return;
    }
    body = { payment: paymentValue };
  }

  try {
    await orderApi('PUT', `/${order.dbId}/complete`, body);
    await loadOrders(true);
  } catch (e) {
    // e.g. the order expired while the receipt was open
    showToast(e.message);
    closeModal('receiptModal');
    await loadOrders(true);
    return;
  }

  // paymentAmount / change now come back from the server with the reloaded order
  const done = ORDERS.find(o => o.id === currentReceiptId);
  if (!done) return;

  document.getElementById('paymentInputGroup').style.display = 'none';
  const receiptStatus = document.getElementById('receiptStatus');
  receiptStatus.style.display = '';
  receiptStatus.textContent = 'Transaction completed.';
  document.getElementById('rPayment').textContent = done.paymentAmount == null ? '—' : fmt(done.paymentAmount);
  document.getElementById('rChangeRow').style.display = done.change > 0 ? '' : 'none';
  document.getElementById('rChange').textContent = fmt(done.change || 0);

  updateReceiptFooter(done);
  renderTable('completed');
  showToast('Transaction completed.');
}

async function deleteCurrentReceiptOrder(id = currentReceiptId) {
  const order = ORDERS.find(o => o.id === id);
  if (!order) return;
  try {
    await orderApi('DELETE', `/${order.dbId}`);
    closeModal('receiptModal');
    await loadOrders(true);
    showToast(`Order ${order.id} deleted.`);
  } catch (e) { showToast(e.message); }
}

function printReceipt() {
  window.print();
}

/* ─── Add Order (manual, completed) ─── */
let AO_PRODUCTS = [];
let aoSubmitting = false;
const AO_MAX_BYTES = 5 * 1024 * 1024; // keep in sync with StaffOrdersController@store

/* ─── Add Order: registered-customer suggestions (by first name) ───
   Picking a suggestion fills + locks every customer field except First name.
   Editing / clearing First name releases the lock and empties those fields.
   The password is hashed server-side, so a masked value is shown and it is
   never sent; the order is attached to the existing user via customer[id]. */
const AO_LOCKABLE = ['aoLast', 'aoEmail', 'aoPhone', 'aoAddress', 'aoPassword', 'aoProfile'];
let aoSelectedCustomer = null;
let aoSuggestList = [];
let aoSuggestActive = -1;
let aoSuggestTimer = null;
let aoSuggestCtrl = null;

/* ─── Add Order: phone number is the customer key ───
   Blank phone → the default walk-in number below. If the number already
   belongs to a registered account, the order is attached to that account and
   NOTHING typed in the other customer fields is saved. */
const AO_DEFAULT_PHONE = '09171589782';
const AO_PHONE_HINT    = 'Leave blank to use the default number ' + AO_DEFAULT_PHONE + '.';
let aoPhoneTimer = null;
let aoPhoneCtrl  = null;

/* Same rule as registration: strip spaces/dashes/dots/brackets, keep digits and a leading "+". */
function aoNormalizePhone(raw) {
  raw = (raw || '').trim();
  return (raw.startsWith('+') ? '+' : '') + raw.replace(/\D+/g, '');
}

/* Returns the registered account for a phone number, or null. Throws on a failed request. */
async function aoLookupPhone(phone, signal) {
  const res = await fetch(ROUTES.byPhone + '?phone=' + encodeURIComponent(phone), {
    headers: { 'Accept': 'application/json' }, signal,
  });
  if (!res.ok) throw new Error('Could not check the contact number. Please try again.');
  const data = await res.json();
  return data.found ? data : null;
}

function aoSetPhoneNote(text, isError = false) {
  const el = document.getElementById('aoPhoneNote');
  el.textContent = text;
  el.style.color = isError ? 'var(--green)' : '';
}

function aoResetPhoneNote() {
  clearTimeout(aoPhoneTimer);
  if (aoPhoneCtrl) aoPhoneCtrl.abort();
  aoSetPhoneNote(AO_PHONE_HINT);
}

function aoPhoneNoteFor(acct) {
  if (!acct) return ['A new account will be created with this number.', false];
  if (!acct.usable) return ['This number belongs to a deactivated account. Use a different number.', true];
  return ['Registered account: ' + (acct.full_name || 'Customer') + '. The order will be recorded under it; the details typed here will not be saved.', false];
}

async function aoCheckPhoneLive() {
  const phone = aoNormalizePhone(document.getElementById('aoPhone').value) || AO_DEFAULT_PHONE;
  if (aoPhoneCtrl) aoPhoneCtrl.abort();
  aoPhoneCtrl = new AbortController();
  try {
    const acct = await aoLookupPhone(phone, aoPhoneCtrl.signal);
    aoSetPhoneNote(...aoPhoneNoteFor(acct));
  } catch (e) { if (e.name !== 'AbortError') aoSetPhoneNote(AO_PHONE_HINT); }
}

(function aoInitPhone() {
  document.getElementById('aoPhone').addEventListener('input', () => {
    if (aoSelectedCustomer) return;                       // locked to a picked customer
    clearTimeout(aoPhoneTimer);
    if (!document.getElementById('aoPhone').value.trim()) { aoResetPhoneNote(); return; }
    aoPhoneTimer = setTimeout(aoCheckPhoneLive, 350);
  });
})();


function aoHideSuggest() {
  const box = document.getElementById('aoSuggest');
  box.style.display = 'none'; box.innerHTML = '';
  aoSuggestList = []; aoSuggestActive = -1;
}

function aoSetLocked(locked) {
  AO_LOCKABLE.forEach(id => {
    const el = document.getElementById(id);
    el.disabled = locked;
    el.classList.toggle('ao-locked', locked);
  });
  document.getElementById('aoProfileNote').style.display = locked ? '' : 'none';
}

/* Back to a normal "new customer" form (First name is left as typed). */
function aoResetCustomerLock() {
  clearTimeout(aoSuggestTimer);
  if (aoSuggestCtrl) aoSuggestCtrl.abort();
  aoSelectedCustomer = null;
  aoSetLocked(false);
  aoHideSuggest();
  ['aoLast', 'aoEmail', 'aoPhone', 'aoAddress'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('aoPassword').value = 'admin123';
  document.getElementById('aoProfile').value = '';
  aoResetPhoneNote();
}

function aoSelectCustomer(c) {
  aoSelectedCustomer = c;
  document.getElementById('aoFirst').value    = c.first_name || '';
  document.getElementById('aoLast').value     = c.last_name || '';
  document.getElementById('aoEmail').value    = c.email || '';
  document.getElementById('aoPhone').value    = c.contact_number || '';
  document.getElementById('aoAddress').value  = c.address || '';
  document.getElementById('aoPassword').value = '••••••••';   // masked; the real hash is never exposed
  document.getElementById('aoProfile').value  = '';
  aoSetLocked(true);
  aoHideSuggest();
}

function aoRenderSuggest(list) {
  const box = document.getElementById('aoSuggest');
  aoSuggestList = list; aoSuggestActive = -1;
  if (!list.length) { aoHideSuggest(); return; }
  box.innerHTML = list.map((c, i) => `
    <div class="ao-suggest-item" role="option" data-i="${i}">
      <span>${esc(c.full_name)}</span>
      <span class="ao-suggest-phone">${esc(c.contact_number || 'No phone')}</span>
    </div>`).join('');
  box.style.display = 'block';
}

async function aoFetchSuggest(q) {
  if (aoSuggestCtrl) aoSuggestCtrl.abort();
  aoSuggestCtrl = new AbortController();
  try {
    const res = await fetch(ROUTES.customers + '?q=' + encodeURIComponent(q), {
      headers: { 'Accept': 'application/json' }, signal: aoSuggestCtrl.signal,
    });
    if (!res.ok) return;
    const list = (await res.json()).customers || [];
    // Ignore stale answers (typed on, cleared, or already picked).
    if (aoSelectedCustomer || document.getElementById('aoFirst').value.trim() !== q) return;
    aoRenderSuggest(list);
  } catch (e) { /* aborted or offline: no suggestions */ }
}

(function aoInitSuggest() {
  const first = document.getElementById('aoFirst');
  const box   = document.getElementById('aoSuggest');

  first.addEventListener('input', () => {
    // Any edit of First name releases a previously selected customer.
    if (aoSelectedCustomer) aoResetCustomerLock();
    clearTimeout(aoSuggestTimer);
    const q = first.value.trim();
    if (!q) { aoResetCustomerLock(); return; }
    aoSuggestTimer = setTimeout(() => aoFetchSuggest(q), 200);
  });

  first.addEventListener('keydown', e => {
    if (box.style.display !== 'block') return;
    const items = box.querySelectorAll('.ao-suggest-item');
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      aoSuggestActive = (aoSuggestActive + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
      items.forEach((el, i) => el.classList.toggle('active', i === aoSuggestActive));
    } else if (e.key === 'Enter' && aoSuggestActive >= 0) {
      e.preventDefault();
      aoSelectCustomer(aoSuggestList[aoSuggestActive]);
    } else if (e.key === 'Escape') {
      aoHideSuggest();
    }
  });

  first.addEventListener('blur', aoHideSuggest);

  // mousedown (not click) fires before blur, so the pick isn't lost.
  box.addEventListener('mousedown', e => {
    e.preventDefault();
    const item = e.target.closest('.ao-suggest-item');
    if (item) aoSelectCustomer(aoSuggestList[Number(item.dataset.i)]);
  });
})();

async function openAddOrderModal() {
  aoResetCustomerLock();
  ['aoFirst','aoLast','aoEmail','aoPhone','aoAddress'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('aoPassword').value = 'admin123';
  document.getElementById('aoProfile').value = '';
  document.getElementById('aoProof').value = '';
  document.getElementById('aoPaymentAmount').value = '';
  document.getElementById('aoPayment').value = 'cash';
  aoPaymentChanged();
  const now = new Date(); now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
  const nowLocal = now.toISOString().slice(0, 16);
  const dt = document.getElementById('aoDate');
  dt.value = nowLocal; dt.max = nowLocal;
  aoProdHide();
  document.getElementById('aoRows').innerHTML = '';
  document.getElementById('aoError').style.display = 'none';
  aoSubmitting = false; setAoBusy(false);
  openModal('addOrderModal');

  try {
    const res = await fetch(ROUTES.products, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('Failed to load products.');
    AO_PRODUCTS = (await res.json()).products;
  } catch (e) { AO_PRODUCTS = []; showAoError(e.message); }
  addOrderRow();
}

/* Proof of payment only appears for app payments. */
function aoPaymentChanged() {
  const isApp = document.getElementById('aoPayment').value === 'app';
  document.getElementById('aoProofWrap').style.display = isApp ? '' : 'none';
  if (!isApp) document.getElementById('aoProof').value = '';
  // Payment amount / change only apply to cash sales
  document.getElementById('aoCashWrap').style.display = isApp ? 'none' : '';
  if (isApp) document.getElementById('aoPaymentAmount').value = '';
  aoUpdateChange();
}

/* Live change = payment amount − total (cash only) */
let aoTotalValue = 0;
function aoUpdateChange() {
  const el = document.getElementById('aoChange');
  const paid = parseFloat(document.getElementById('aoPaymentAmount').value);
  if (Number.isNaN(paid) || paid < 0) { el.textContent = '—'; return; }
  const change = Math.round((paid - aoTotalValue) * 100) / 100;
  el.textContent = change >= 0 ? fmt(change) : 'Short by ' + fmt(-change);
}

/* Reject non-images / oversize files as soon as they are picked. */
function aoCheckFile(input) {
  const f = input.files && input.files[0];
  if (!f) return;
  if (!f.type.startsWith('image/')) { input.value = ''; showAoError('Please choose an image file.'); return; }
  if (f.size > AO_MAX_BYTES)        { input.value = ''; showAoError('Image is too large (max 5 MB).'); return; }
  document.getElementById('aoError').style.display = 'none';
}

/* ─── Product combobox: type to search, pick from suggestions ───
   Each row has a text input (.ao-prod-input) and a hidden input (.ao-pid)
   holding the chosen product id. One shared panel (#aoProdPanel) is
   positioned under whichever input is active. */
let aoProdInput = null;     // text input the panel is currently attached to
let aoProdList = [];        // products currently listed in the panel
let aoProdActive = -1;

function aoProdMatches(q) {
  const words = q.toLowerCase().split(/\s+/).filter(Boolean);
  return AO_PRODUCTS.filter(p => {
    const hay = (p.name + ' ' + (p.code || '')).toLowerCase();
    return words.every(w => hay.includes(w));
  });
}

function aoProdTakenIds(exceptInput) {
  const ids = new Set();
  document.querySelectorAll('#aoRows .ao-item').forEach(item => {
    const inp = item.querySelector('.ao-prod-input');
    const id = item.querySelector('.ao-pid').value;
    if (id && inp !== exceptInput) ids.add(id);
  });
  return ids;
}

function aoProdHide() {
  const panel = document.getElementById('aoProdPanel');
  panel.style.display = 'none'; panel.innerHTML = '';
  aoProdList = []; aoProdActive = -1; aoProdInput = null;
}

function aoProdPosition() {
  if (!aoProdInput) return;
  const panel = document.getElementById('aoProdPanel');
  const r = aoProdInput.getBoundingClientRect();
  const below = window.innerHeight - r.bottom;
  panel.style.left = r.left + 'px';
  panel.style.width = r.width + 'px';
  if (below < 180 && r.top > below) {            // not enough room below: open upwards
    panel.style.maxHeight = Math.min(260, r.top - 12) + 'px';
    panel.style.top = ''; panel.style.bottom = (window.innerHeight - r.top + 4) + 'px';
  } else {
    panel.style.maxHeight = Math.min(260, below - 12) + 'px';
    panel.style.bottom = ''; panel.style.top = (r.bottom + 4) + 'px';
  }
}

function aoProdRender(input) {
  const panel = document.getElementById('aoProdPanel');
  aoProdInput = input;
  const taken = aoProdTakenIds(input);
  aoProdList = aoProdMatches(input.value.trim()).slice(0, 50);
  aoProdActive = -1;
  if (!AO_PRODUCTS.length) {
    panel.innerHTML = '<div class="ao-prod-empty">No products available.</div>';
  } else if (!aoProdList.length) {
    panel.innerHTML = '<div class="ao-prod-empty">No products match “' + esc(input.value.trim()) + '”.</div>';
  } else {
    panel.innerHTML = aoProdList.map((p, i) => {
      const out = p.stock <= 0, dup = taken.has(String(p.id));
      const note = out ? 'out of stock' : dup ? 'already added' : p.stock + ' in stock';
      return `<div class="ao-prod-item${out || dup ? ' disabled' : ''}" role="option" data-i="${i}">`
        + `<div class="ao-prod-name">${esc(p.name)}${p.code ? ' <span style="font-weight:400;color:var(--muted)">(' + esc(p.code) + ')</span>' : ''}</div>`
        + `<div class="ao-prod-meta">${fmt(p.price)} · ${note}${p.requiresPrescription ? ' · Rx' : ''}</div></div>`;
    }).join('');
  }
  panel.style.display = 'block';
  aoProdPosition();
}

function aoProdPick(p) {
  const input = aoProdInput;
  if (!input || !p || p.stock <= 0) return;
  if (aoProdTakenIds(input).has(String(p.id))) return;
  const item = input.closest('.ao-item');
  input.value = p.name + (p.code ? ' (' + p.code + ')' : '');
  item.querySelector('.ao-pid').value = p.id;
  aoProdHide();
  aoRowChanged(item);
}

function aoProdBind(input) {
  const item = input.closest('.ao-item');
  const pid  = item.querySelector('.ao-pid');

  input.addEventListener('focus', () => { input.select(); aoProdRender(input); });
  input.addEventListener('input', () => {
    if (pid.value) { pid.value = ''; aoRowChanged(item); }   // editing releases the chosen product
    aoProdRender(input);
  });
  input.addEventListener('keydown', e => {
    const panel = document.getElementById('aoProdPanel');
    const open = panel.style.display === 'block' && aoProdInput === input;
    if (e.key === 'Escape') { if (open) { e.stopPropagation(); aoProdHide(); } return; }
    if (!open) { if (e.key === 'ArrowDown') aoProdRender(input); return; }
    const els = panel.querySelectorAll('.ao-prod-item');
    if (!els.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      const dir = e.key === 'ArrowDown' ? 1 : -1;
      let i = aoProdActive;
      for (let k = 0; k < els.length; k++) {           // skip disabled rows
        i = (i + dir + els.length) % els.length;
        if (!els[i].classList.contains('disabled')) break;
      }
      aoProdActive = i;
      els.forEach((el, j) => el.classList.toggle('active', j === i));
      els[i].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter') {
      e.preventDefault();
      if (aoProdActive >= 0) aoProdPick(aoProdList[aoProdActive]);
      else {                                            // Enter with one pickable match selects it
        const ok = aoProdList.filter(p => p.stock > 0 && !aoProdTakenIds(input).has(String(p.id)));
        if (ok.length === 1) aoProdPick(ok[0]);
      }
    }
  });
  input.addEventListener('blur', () => {
    if (aoProdInput === input) aoProdHide();
    if (!pid.value) input.value = '';                   // free text that wasn't picked is discarded
  });
}

(function aoInitProdPanel() {
  const panel = document.getElementById('aoProdPanel');
  // mousedown (not click) fires before blur, so the pick isn't lost.
  panel.addEventListener('mousedown', e => {
    e.preventDefault();
    const el = e.target.closest('.ao-prod-item');
    if (el && !el.classList.contains('disabled')) aoProdPick(aoProdList[Number(el.dataset.i)]);
  });
  window.addEventListener('resize', aoProdHide);
  document.querySelector('#addOrderModal .modal-body').addEventListener('scroll', aoProdHide);
})();

function addOrderRow() {
  const item = document.createElement('div');
  item.className = 'ao-item';
  item.innerHTML = `
    <div class="ao-row">
      <div class="ao-prod">
        <input type="text" class="ao-prod-input" placeholder="Search product by name or code…" autocomplete="off" aria-label="Product" role="combobox" aria-autocomplete="list">
        <input type="hidden" class="ao-pid" value="">
      </div>
      <input type="number" class="ao-qty" min="1" step="1" value="1" oninput="aoRecalc()">
      <div class="ao-line-total">₱0.00</div>
      <button type="button" class="ao-remove" title="Remove" onclick="aoProdHide(); this.closest('.ao-item').remove(); aoRecalc();">×</button>
    </div>
    <div class="ao-upload ao-rx" style="display:none;">
      <label>Prescription * (required for this product — image, max 5 MB)</label>
      <input type="file" accept="image/*" onchange="aoCheckFile(this)">
    </div>`;
  document.getElementById('aoRows').appendChild(item);
  aoProdBind(item.querySelector('.ao-prod-input'));
  aoRecalc();
}

/* Show the prescription upload only when the chosen product needs one. */
function aoRowChanged(item) {
  const p = AO_PRODUCTS.find(x => String(x.id) === item.querySelector('.ao-pid').value);
  const rx = item.querySelector('.ao-rx');
  rx.style.display = p && p.requiresPrescription ? '' : 'none';
  if (!(p && p.requiresPrescription)) rx.querySelector('input').value = '';
  aoRecalc();
}

function aoRecalc() {
  let total = 0;
  document.querySelectorAll('#aoRows .ao-item').forEach(item => {
    const p   = AO_PRODUCTS.find(x => String(x.id) === item.querySelector('.ao-pid').value);
    const qty = parseInt(item.querySelector('.ao-qty').value, 10) || 0;
    const line = p ? p.price * qty : 0;
    item.querySelector('.ao-line-total').textContent = fmt(line);
    total += line;
  });
  document.getElementById('aoTotal').textContent = fmt(total);
  aoTotalValue = total;
  aoUpdateChange();
}

function showAoError(msg) {
  const el = document.getElementById('aoError');
  el.textContent = msg; el.style.display = 'block';
  el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

function setAoBusy(busy) {
  const btn = document.getElementById('aoSubmit');
  btn.disabled = busy;
  btn.textContent = busy ? 'Saving…' : 'Add Order';
}

async function submitAddOrder() {
  if (aoSubmitting) return;
  document.getElementById('aoError').style.display = 'none';

  const val = id => document.getElementById(id).value.trim();
  const payment = document.getElementById('aoPayment').value;
  const proof   = document.getElementById('aoProof').files[0];
  if (payment === 'app' && !proof) { showAoError('Please upload the proof of payment.'); return; }

  // Cash sales must record the money received (checked against the total below)
  const paidAmount = parseFloat(document.getElementById('aoPaymentAmount').value);
  if (payment === 'cash' && (Number.isNaN(paidAmount) || paidAmount < 0)) {
    showAoError('Please enter the payment amount received.'); return;
  }

  const form = new FormData();
  const seen = new Set();
  let n = 0;

  for (const item of document.querySelectorAll('#aoRows .ao-item')) {
    const pid = item.querySelector('.ao-pid').value;
    if (!pid) continue;
    const qty = parseInt(item.querySelector('.ao-qty').value, 10);
    const p   = AO_PRODUCTS.find(x => String(x.id) === pid);
    if (!qty || qty < 1)  { showAoError('Quantities must be at least 1.'); return; }
    if (seen.has(pid))    { showAoError('The same product is listed more than once.'); return; }
    if (p && qty > p.stock) { showAoError(`Only ${p.stock} of "${p.name}" in stock.`); return; }

    const rxFile = item.querySelector('.ao-rx input').files[0];
    if (p && p.requiresPrescription && !rxFile) { showAoError(`Please upload the prescription for "${p.name}".`); return; }

    seen.add(pid);
    form.append(`items[${n}][product_id]`, pid);
    form.append(`items[${n}][quantity]`, qty);
    if (rxFile) form.append(`items[${n}][prescription_file]`, rxFile);
    n++;
  }
  if (!n) { showAoError('Add at least one product.'); return; }
  if (payment === 'cash' && Math.round(paidAmount * 100) < Math.round(aoTotalValue * 100)) {
    showAoError('Payment is less than the order total (' + fmt(aoTotalValue) + ').'); return;
  }

  if (aoSelectedCustomer) {
    // Registered customer picked from the suggestions: send only the id, so
    // the server reuses that account and creates / updates nothing.
    form.append('customer[id]', aoSelectedCustomer.id);
  } else {
    // Phone is the only required detail; blank falls back to the default number.
    const phone = aoNormalizePhone(val('aoPhone')) || AO_DEFAULT_PHONE;
    if (!/^\+?[0-9]{7,15}$/.test(phone)) { showAoError('Please enter a valid phone number (e.g. 09XXXXXXXXX).'); return; }

    aoSubmitting = true; setAoBusy(true);
    let acct;
    try { acct = await aoLookupPhone(phone); }
    catch (e) { aoSubmitting = false; setAoBusy(false); showAoError(e.message); return; }

    if (acct && !acct.usable) {
      aoSubmitting = false; setAoBusy(false);
      showAoError('This contact number belongs to a deactivated account. Please use a different number.');
      return;
    }

    if (acct) {
      // Number already registered: use that account. Nothing typed in the
      // other customer fields is sent, so nothing on the account changes.
      form.append('customer[id]', acct.id);
    } else {
      // New account. The server requires names when no id is sent, so blank
      // names fall back to placeholders. Email/address/photo stay optional.
      form.append('customer[first_name]', val('aoFirst') || 'Customer');
      form.append('customer[last_name]',  val('aoLast')  || 'Walk-in');
      if (val('aoEmail'))   form.append('customer[email]', val('aoEmail'));
      form.append('customer[contact_number]', phone);
      if (val('aoAddress')) form.append('customer[address]', val('aoAddress'));
      form.append('customer[password]', document.getElementById('aoPassword').value || 'admin123');
      const photo = document.getElementById('aoProfile').files[0];
      if (photo) form.append('customer[profile_picture]', photo);
    }
  }
  form.append('payment_method', payment);
  if (payment === 'cash') form.append('payment', paidAmount);
  if (payment === 'app' && proof) form.append('proof_of_payment', proof);
  if (document.getElementById('aoDate').value) form.append('order_date', document.getElementById('aoDate').value);

  aoSubmitting = true; setAoBusy(true);
  try {
    // POST (not PUT) so PHP parses the multipart body.
    const data = await orderApi('POST', '', form);
    closeModal('addOrderModal');
    await loadOrders(true);
    filterTable('completed');
    showToast(data.message);
  } catch (e) {
    aoSubmitting = false; setAoBusy(false);
    showAoError(e.message);
  }
}

/* ─── Modal helpers ─── */
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

/* ─── Toast ─── */
function showToast(msg) {
  const t = document.getElementById('toast');
  document.getElementById('toastMsg').textContent = msg;
  t.classList.add('on');
  setTimeout(() => t.classList.remove('on'), 2800);
}

/* ─── Order search (order #, customer, product) ─── */
function orderSearchTerms() {
  const el = document.getElementById('orderSearchInput');
  return el ? el.value.toLowerCase().split(/\s+/).filter(Boolean) : [];
}

// Every typed word must appear in the order number, customer name, or a product name.
function matchesOrderSearch(order, terms = orderSearchTerms()) {
  if (!terms.length) return true;
  const hay = [
    order.id,
    order.customer,
    order.customerPhone,
    ...order.items.map(i => i.name),
  ].join(' ').toLowerCase();
  return terms.every(t => hay.includes(t));
}

const TAB_LABELS = { pending: 'Pending', confirmed: 'Confirmed', approved: 'For Pick Up', completed: 'Completed', cancelled: 'Cancelled' };

function updateOrderSearchMeta() {
  const meta  = document.getElementById('orderSearchMeta');
  const box   = document.getElementById('orderSearchBox');
  const terms = orderSearchTerms();
  box.classList.toggle('has-value', document.getElementById('orderSearchInput').value.length > 0);
  if (!terms.length) { meta.textContent = ''; return; }

  const inTab   = ORDERS.filter(o => o.status === currentFilter && matchesOrderSearch(o, terms)).length;
  const others  = {};
  ORDERS.forEach(o => {
    if (o.status !== currentFilter && matchesOrderSearch(o, terms)) others[o.status] = (others[o.status] || 0) + 1;
  });
  const otherKeys = Object.keys(others);

  let html = `${inTab} match${inTab === 1 ? '' : 'es'} in ${TAB_LABELS[currentFilter] || 'this tab'}`;
  if (otherKeys.length) {
    html += ' · also in ' + otherKeys.map(k => `<a onclick="filterTable('${k}')">${TAB_LABELS[k]} (${others[k]})</a>`).join(', ');
  }
  meta.innerHTML = html;
}

(function () {
  const input = document.getElementById('orderSearchInput');
  const clear = document.getElementById('orderSearchClear');
  input.addEventListener('input', () => renderTable(currentFilter));
  input.addEventListener('keydown', e => {
    if (e.key === 'Escape' && input.value) { input.value = ''; renderTable(currentFilter); }
  });
  clear.addEventListener('click', () => { input.value = ''; renderTable(currentFilter); input.focus(); });
})();

/* ─── Search ─── */
function applySearch() {
  const q = document.getElementById('staffSearchInput').value.toLowerCase();
  document.querySelectorAll('#ordersBody tr:not(.no-results)').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
document.getElementById('staffSearchInput').addEventListener('input', applySearch);

/* ─── Close modals on backdrop click ─── */
document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
  backdrop.addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('open');
  });
});

/* ─── Init ─── */
renderTable('pending');            // paint the empty shell immediately
loadOrders();                     // fetch (and sweep expired pickups)
setInterval(() => loadOrders(true), ORDERS_POLL_MS);
</script>

<script>
// ── Notifications (data comes from StaffNotificationsController) ─────────────
(function () {
  const btn      = document.getElementById('notifBtn');
  const dropdown = document.getElementById('notifDropdown');
  if (!btn || !dropdown) return;

  const listEl    = document.getElementById('notifList');
  const dotEl     = document.getElementById('notifDot');
  const countEl   = document.getElementById('notifCount');
  const readAllEl = document.getElementById('notifReadAll');
  const moreEl    = document.getElementById('notifMore');

  const URLS = {
    list:    @json(route('staff.notifications')),
    all:     @json(route('staff.notifications.all')),
    readAll: @json(route('staff.notifications.readAll')),
    read:    @json(route('staff.notifications.read', ['notification' => '__ID__'])),
  };
  const CSRF = @json(csrf_token());
  const POLL_MS = 60000;
  const LIMIT = 15;
  const PER_PAGE = 20;

  let items = [];
  let expanded = false;     // false = latest 15 · true = full paginated list ("View all")
  let nextPage = null;

  const TONES = { danger: '#CC1F1F', warning: '#e07b00', info: '#2563eb', success: '#2D7A2D', neutral: '#65676b' };
  const svg = p => `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${p}</svg>`;
  const ICONS = {
    box:    svg('<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>'),
    alert:  svg('<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>'),
    clock:  svg('<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>'),
    order:  svg('<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>'),
    check:  svg('<polyline points="20 6 9 17 4 12"/>'),
    x:      svg('<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>'),
    money:  svg('<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'),
    file:   svg('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>'),
    user:   svg('<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'),
    bell:   svg('<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>'),
  };
  const TYPE_ICON = {
    out_of_stock: 'box', low_stock: 'alert', expired_stock: 'x', expiring_stock: 'clock',
    order_pending: 'order', order_confirmed: 'order', order_ready: 'check',
    refund_pending: 'money', payment_proof: 'money', prescription_uploaded: 'file',
    order_completed: 'check', order_cancelled: 'x', new_customer: 'user',
  };

  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  async function api(url, method = 'GET') {
    const res = await fetch(url, {
      method,
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CSRF },
      credentials: 'same-origin',
      keepalive: true,
    });
    if (!res.ok) throw new Error(`${url} → ${res.status}`);
    return res.json();
  }

  function itemHtml(n) {
    const tone = TONES[n.tone] || TONES.neutral;
    return `
      <div class="notif-item ${n.important ? 'important' : ''} ${n.is_read ? 'read' : ''}" data-id="${n.id}" style="--tone:${tone}">
        <div class="notif-ico">${ICONS[TYPE_ICON[n.type]] || ICONS.bell}</div>
        <div class="notif-body">
          <div class="notif-title">${esc(n.title)}${n.is_read ? '' : '<span class="notif-unread"></span>'}</div>
          <div class="notif-msg">${esc(n.message)}</div>
          <div class="notif-time">${esc(n.time)}</div>
        </div>
      </div>`;
  }

  function render(data) {
    items = data.items || [];

    // Badge / dot / header
    const unread = data.unread || 0, important = data.important || 0;
    dotEl.style.display = (unread > 0 || important > 0) ? '' : 'none';
    countEl.style.display = unread > 0 ? '' : 'none';
    countEl.textContent = `${unread} New`;
    readAllEl.style.display = unread > 0 ? '' : 'none';
    moreEl.textContent = expanded ? 'Show recent only' : 'View all notifications';

    if (!items.length) {
      listEl.innerHTML = '<div class="notif-empty">You\'re all caught up 🎉</div>';
      return;
    }

    // Important (unhandled) ones are pinned in their own section at the top.
    const pinned = items.filter(n => n.important);
    const rest   = items.filter(n => !n.important);
    let html = '';
    if (pinned.length) {
      html += `<div class="notif-section important">Needs attention · ${pinned.length}</div>` + pinned.map(itemHtml).join('');
    }
    if (rest.length) {
      if (pinned.length) html += '<div class="notif-section">Recent activity</div>';
      html += rest.map(itemHtml).join('');
    }
    if (expanded && nextPage) html += '<button type="button" class="notif-more" id="notifLoadMore">Load more</button>';
    listEl.innerHTML = html;
  }

  async function load(append = false) {
    try {
      if (!expanded) {
        render(await api(`${URLS.list}?limit=${LIMIT}`));
        return;
      }
      const page = append ? nextPage : 1;
      const data = await api(`${URLS.all}?page=${page}&per_page=${PER_PAGE}`);
      nextPage = data.has_more ? data.next_page : null;
      if (append) data.items = items.concat(data.items || []);
      render(data);
    } catch (err) {
      console.error(err);
      if (dropdown.style.display === 'block') listEl.innerHTML = '<div class="notif-empty">Couldn\'t load notifications.</div>';
    }
  }

  // Click a notification → mark it read, then go to the related page.
  listEl.addEventListener('click', async (e) => {
    if (e.target.closest('#notifLoadMore')) { load(true); return; }
    const row = e.target.closest('.notif-item');
    if (!row) return;
    const n = items.find(x => String(x.id) === row.dataset.id);
    if (!n) return;
    try { if (!n.is_read) await api(URLS.read.replace('__ID__', n.id), 'PUT'); } catch (err) { console.error(err); }
    if (n.link) window.location.href = n.link; else load();
  });

  readAllEl.addEventListener('click', async () => {
    try { await api(URLS.readAll, 'PUT'); } catch (err) { console.error(err); }
    load();
  });

  // "View all notifications" ⇄ "Show recent only": staff have no Settings page,
  // so the full paginated list is shown right inside the bell.
  moreEl.addEventListener('click', () => {
    expanded = !expanded;
    nextPage = null;
    listEl.scrollTop = 0;
    load();
  });

  // Open / close
  function openDropdown() { dropdown.style.display = 'block'; load(); }
  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    if (dropdown.style.display === 'block') dropdown.style.display = 'none';
    else openDropdown();
  });
  document.addEventListener('click', (e) => {
    if (dropdown.style.display === 'block' && !dropdown.contains(e.target) && !btn.contains(e.target)) {
      dropdown.style.display = 'none';
    }
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') dropdown.style.display = 'none'; });

  // Initial load + keep the badge fresh (the expanded list is not auto-refreshed).
  load();
  setInterval(() => { if (!document.hidden && !expanded) load(); }, POLL_MS);

  // /staff/notifications/view → dashboard?open=notifications → bell opens on the full list.
  if (new URLSearchParams(window.location.search).get('open') === 'notifications') {
    expanded = true;
    openDropdown();
  }
})();
</script>

<script>
/* ══════════════════════════════════════════════════════
   HEADER SEARCH — products
   • Typing shows live suggestions (StaffSearchController@suggest).
   • Clicking a suggestion opens that product's information modal
     on the inventory page (?open={id}).
   • Pressing Enter, or "See all results", goes to the results page.
   ══════════════════════════════════════════════════════ */
(function () {
  const form  = document.getElementById('staffSearch');
  if (!form) return;
  const input = document.getElementById('staffSearchInput');
  const panel = document.getElementById('staffSearchPanel');
  const SUGGEST_URL = "{{ route('staff.search.suggest') }}";

  let timer = null, controller = null, links = [], active = -1;

  const esc = s => String(s ?? '').replace(/[&<>"']/g,
    c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // Split the raw text on the match and escape every piece, so user text can never
  // inject markup and a search like "amp" can't cut through an &amp; entity.
  const hl = (text, q) => {
    text = String(text ?? '');
    if (!q) return esc(text);
    const re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    return text.split(re).map((part, i) => i % 2 ? '<mark>' + esc(part) + '</mark>' : esc(part)).join('');
  };

  const open  = () => { panel.hidden = false; input.setAttribute('aria-expanded', 'true'); };
  const close = () => { panel.hidden = true;  input.setAttribute('aria-expanded', 'false'); setActive(-1); };

  function setActive(i) {
    links.forEach(a => a.classList.remove('active'));
    active = i;
    if (i >= 0 && links[i]) {
      links[i].classList.add('active');
      links[i].scrollIntoView({ block: 'nearest' });
    }
  }

  const productRow = (p, q) => `
    <a class="sp-item" role="option" href="${esc(p.url)}">
      <span class="sp-thumb">${p.image
        ? `<img src="${esc(p.image)}" alt="">`
        : esc(p.name.slice(0, 2).toUpperCase())}</span>
      <div class="sp-text">
        <div class="sp-name">${hl(p.name, q)}</div>
        <div class="sp-meta">${hl(p.meta, q)}</div>
      </div>
    </a>`;

  function render(data) {
    const q = data.query;
    if (!data.products.length) {
      panel.innerHTML = `<div class="sp-state">No products match “${esc(q)}”.</div>`;
    } else {
      panel.innerHTML =
        `<div class="sp-label">Products</div>${data.products.map(p => productRow(p, q)).join('')}` +
        `<a class="sp-foot" href="${esc(data.results_url)}">See all results for “${esc(q)}”</a>`;
    }
    links = Array.from(panel.querySelectorAll('.sp-item'));
    setActive(-1);
    open();
  }

  async function fetchSuggestions() {
    const q = input.value.trim();
    if (!q) { close(); return; }

    if (controller) controller.abort();
    controller = new AbortController();

    try {
      const res = await fetch(`${SUGGEST_URL}?q=${encodeURIComponent(q)}`, {
        signal: controller.signal,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) throw new Error('Suggestions unavailable');
      const data = await res.json();
      if (input.value.trim() !== q) return;   // a newer keystroke already superseded this
      render(data);
    } catch (err) {
      if (err.name !== 'AbortError') close();  // Enter still works without suggestions
    }
  }

  input.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(fetchSuggestions, 180);
  });

  input.addEventListener('focus', () => {
    if (input.value.trim() && panel.innerHTML) open();
  });

  input.addEventListener('keydown', e => {
    if (e.key === 'Escape') { close(); return; }
    if (panel.hidden || !links.length) return;

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      setActive(active + 1 >= links.length ? 0 : active + 1);
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      setActive(active <= 0 ? links.length - 1 : active - 1);
    } else if (e.key === 'Enter' && active >= 0) {
      e.preventDefault();                       // a highlighted suggestion wins over the results page
      window.location.href = links[active].href;
    }
  });

  form.addEventListener('submit', e => {
    if (!input.value.trim()) e.preventDefault();
  });

  document.addEventListener('click', e => {
    if (!form.contains(e.target)) close();
  });
})();
</script>

</body>
</html>