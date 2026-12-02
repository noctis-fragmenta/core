<?php
/* ── DB + shared helpers (must load BEFORE anything below calls them) ── */
require_once __DIR__ . '/config/db-connection.php';
foreach ([__DIR__ . '/app-access-helper.php', __DIR__ . '/config/app-access-helper.php'] as $p) {
    if (is_file($p)) { require_once $p; break; }
}
if (empty($pdo)) { http_response_code(500); exit('Database unavailable.'); }

/* Replaces the WordPress-era helper; keeps every chards_admin_db() call below working */
if (!function_exists('chards_admin_db')) {
    function chards_admin_db(?PDO $set = null): PDO { static $db = null; if ($set) $db = $set; return $db; }
}
chards_admin_db($pdo);

/* Fail closed: never render the admin page if the access gate is missing */
if (!function_exists('chards_require_app_access')) {
    http_response_code(500);
    exit('Admin page cannot load: chards_require_app_access() not found (app-access-helper.php).');
}
chards_require_app_access('admin');

/* CSRF token for admin-actions.php (session is started by the access helper) */
if (empty($_SESSION['chards_admin_csrf'])) $_SESSION['chards_admin_csrf'] = bin2hex(random_bytes(32));

/* Null-safe escape (htmlspecialchars(null) is deprecated in PHP 8.1+) */
function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

/* ── ACTIVE TAB ── */
$active_tab = (isset($_GET['tab']) && $_GET['tab'] === 'fragmenta') ? 'fragmenta' : 'cards';

/* ── FETCH SHARED DATA ── */
$chapters = chards_admin_db()->query("SELECT * FROM chards_chapters ORDER BY id ASC")->fetchAll();
$rarities = chards_admin_db()->query("SELECT * FROM chards_rarities ORDER BY sort_order ASC")->fetchAll();

/* ── CARDS TAB DATA ── */
$filter_chapter = isset($_GET['chapter']) ? (int)$_GET['chapter'] : (int)($chapters[0]['id'] ?? 0);
$cards = [];
if ($filter_chapter) {
    $stmt = chards_admin_db()->prepare("
        SELECT c.*, r.label AS rarity_label, r.color_hex
        FROM chards_cards c
        JOIN chards_rarities r ON r.id = c.rarity_id
        WHERE c.card_type = 'story' AND c.chapter_id = ?
        ORDER BY c.panel_page, c.panel_number
    ");
    $stmt->execute([$filter_chapter]);
    $cards = $stmt->fetchAll();
}
$editing = null;
if (isset($_GET['edit'])) {
    $stmt = chards_admin_db()->prepare("SELECT * FROM chards_cards WHERE id = ? AND card_type = 'story'");
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}
$editing_collectible = null;
$editing_tiers = [];
if (isset($_GET['edit_coll'])) {
    $base_id = (int)$_GET['edit_coll'];
    $row = chards_admin_db()->prepare("SELECT * FROM chards_cards WHERE id = ?");
    $row->execute([$base_id]);
    $card_row = $row->fetch();
    if ($card_row) {
        $root_id = $card_row['base_card_id'] ?: $card_row['id'];
        $tier_stmt = chards_admin_db()->prepare("
            SELECT c.*, r.label AS rarity_label, r.color_hex, r.sort_order AS rarity_order
            FROM chards_cards c
            JOIN chards_rarities r ON r.id = c.rarity_id
            WHERE (c.id = ? OR c.base_card_id = ?) AND c.card_type = 'collectible'
            ORDER BY r.sort_order ASC
        ");
        $tier_stmt->execute([$root_id, $root_id]);
        $editing_tiers = $tier_stmt->fetchAll();
        $editing_collectible = $editing_tiers[0] ?? null;
    }
}

/* ── FRAGMENTA TAB DATA ── */
$frag_types = chards_admin_db()->query("
    SELECT ft.*
    FROM chards_fragmenta_types ft
    ORDER BY ft.id ASC
")->fetchAll();

$fragmenta = chards_admin_db()->query("
    SELECT f.*, ft.name AS type_name, u.username AS owner_name
    FROM chards_fragmenta f
    LEFT JOIN chards_fragmenta_types ft ON ft.id = f.type_id
    LEFT JOIN chards_users u            ON u.id  = f.owner_user_id
    ORDER BY f.id DESC
")->fetchAll();

$editing_type = null;
if (isset($_GET['edit_type'])) {
    $stmt = chards_admin_db()->prepare("SELECT * FROM chards_fragmenta_types WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_type']]);
    $editing_type = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chards Admin</title>
<meta name="csrf-token" content="<?= h($_SESSION['chards_admin_csrf']) ?>">
</head>
<body style="margin:0;background:#0d0b09">
<style>
#chards-admin *, #chards-admin *::before, #chards-admin *::after { box-sizing: border-box; }
#chards-admin {
  --bg:        #0d0b09;
  --surface:   #151210;
  --surface2:  #1e1a16;
  --border:    rgba(201,168,76,0.15);
  --border-hi: rgba(201,168,76,0.4);
  --gold:      #c9a84c;
  --gold-dim:  #7a5f28;
  --parch:     #e8dcc8;
  --muted:     rgba(232,220,200,0.45);
  --ok:        #4a8c5c;
  --err:       #8c4a4a;
  --inp:       #0f0d0a;
  --r:         6px;
  font-family: 'Crimson Pro', Georgia, serif;
  font-size: 16px;
  color: var(--parch);
  background: var(--bg);
  min-height: 80vh;
  padding: 32px 24px;
}
#chards-admin .ca-layout {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 32px;
  max-width: 1100px;
  margin: 0 auto;
}
@media(max-width:700px){ #chards-admin .ca-layout { grid-template-columns: 1fr; } }

/* sidebar */
#chards-admin .ca-sidebar {
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 8px; padding: 20px 0;
  align-self: start; position: sticky; top: 80px;
}
#chards-admin .ca-logo {
  font-family: 'Cinzel Decorative', serif; font-size: 13px; color: var(--gold);
  padding: 0 16px 16px; border-bottom: 1px solid var(--border);
  margin-bottom: 12px; letter-spacing:.05em;
}
#chards-admin .ca-logo span { display:block; font-family:'Crimson Pro',serif; font-size:11px; color:var(--muted); margin-top:2px; }
#chards-admin .ca-slabel { font-size:10px; letter-spacing:.12em; text-transform:uppercase; color:var(--gold-dim); padding:0 16px; margin-bottom:4px; }
#chards-admin .ca-slink {
  display:block; width:100%; padding:7px 16px;
  font-family:'Crimson Pro',serif; font-size:14px;
  color:var(--parch); background:transparent; border:none;
  cursor:pointer; text-align:left; text-decoration:none;
  opacity:.75; transition:background .15s,color .15s,opacity .15s;
  border-left: 2px solid transparent;
}
#chards-admin .ca-slink:hover,
#chards-admin .ca-slink.active { background:rgba(201,168,76,.1); color:var(--gold); opacity:1; border-left-color:var(--gold); }

/* tab switcher */
#chards-admin .ca-tabs {
  display: flex; gap: 4px;
  border-bottom: 1px solid var(--border);
  margin-bottom: 28px;
}
#chards-admin .ca-tab {
  font-family: 'Cinzel Decorative', serif; font-size: 11px;
  letter-spacing: .06em; color: var(--muted);
  padding: 10px 18px; border: none; background: transparent;
  cursor: pointer; border-bottom: 2px solid transparent;
  margin-bottom: -1px; transition: color .15s, border-color .15s;
  text-decoration: none; display: inline-block;
}
#chards-admin .ca-tab:hover { color: var(--parch); }
#chards-admin .ca-tab.active { color: var(--gold); border-bottom-color: var(--gold); }

/* main */
#chards-admin .ca-main { min-width: 0; }
#chards-admin .ca-title { font-family:'Cinzel Decorative',serif; font-size:17px; color:var(--gold); margin-bottom:2px; }
#chards-admin .ca-sub   { font-size:13px; color:var(--muted); margin-bottom:24px; }

/* message */
#chards-admin .ca-msg { padding:10px 14px; border-radius:var(--r); font-size:14px; margin-bottom:18px; border-left:3px solid; }
#chards-admin .ca-msg.ok   { background:rgba(74,140,92,.12);  border-color:var(--ok);  color:#8fcc9f; }
#chards-admin .ca-msg.err  { background:rgba(140,74,74,.12);  border-color:var(--err); color:#cc8f8f; }
#chards-admin .ca-msg.info { background:rgba(60,60,100,.12);  border-color:#5555aa;   color:#aaaadd; }

/* progress */
#chards-admin .ca-progress { display:flex; align-items:center; gap:10px; font-size:13px; color:var(--muted); margin-bottom:18px; }
#chards-admin .ca-pbar     { flex:1; height:4px; background:var(--surface2); border-radius:2px; overflow:hidden; }
#chards-admin .ca-pfill    { height:100%; background:linear-gradient(90deg,var(--gold-dim),var(--gold)); border-radius:2px; }

/* card grid */
#chards-admin .ca-grid { display:grid; grid-template-columns:repeat(3,1fr); grid-auto-flow:row; gap:8px; max-width:480px; margin-bottom:32px; } /* 3 columns x 4 rows per page, read left→right, top→bottom */
#chards-admin .ca-thumb { background:var(--surface2); border:1px solid var(--border); border-radius:var(--r); overflow:hidden; cursor:pointer; transition:border-color .2s,transform .2s; position:relative; text-decoration:none; display:block; }
#chards-admin .ca-thumb:hover { border-color:var(--border-hi); transform:translateY(-2px); }
#chards-admin .ca-thumb.editing { border-color:var(--gold); }
#chards-admin .ca-thumb img { width:100%; aspect-ratio:3/4; object-fit:cover; display:block; }
#chards-admin .ca-thumb-empty { width:100%; aspect-ratio:3/4; background:var(--inp); display:flex; align-items:center; justify-content:center; font-family:'Cinzel Decorative',serif; font-size:18px; color:var(--surface2); }
#chards-admin .ca-thumb-info { padding:5px 7px; }
#chards-admin .ca-thumb-slot { font-size:10px; color:var(--gold-dim); font-family:monospace; }
#chards-admin .ca-thumb-name { font-size:11px; color:var(--parch); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
#chards-admin .ca-badge { position:absolute; top:4px; right:4px; font-size:9px; padding:2px 5px; border-radius:10px; font-family:monospace; }
#chards-admin .badge-found   { background:rgba(74,140,92,.85);  color:#cfffd8; }
#chards-admin .badge-missing { background:rgba(20,16,12,.85);   color:var(--muted); }

/* form card */
#chards-admin .ca-form { background:var(--surface); border:1px solid var(--border); border-radius:8px; padding:24px 28px; margin-bottom:32px; }
#chards-admin .ca-form-title { font-family:'Cinzel Decorative',serif; font-size:12px; color:var(--gold); margin-bottom:18px; padding-bottom:10px; border-bottom:1px solid var(--border); }
#chards-admin .ca-fgrid { display:grid; grid-template-columns:1fr 1fr; gap:12px 18px; }
#chards-admin .ca-fgrid .full { grid-column:1/-1; }
@media(max-width:600px){ #chards-admin .ca-fgrid { grid-template-columns:1fr; } #chards-admin .ca-fgrid .full { grid-column:1; } }
#chards-admin .ca-field { display:flex; flex-direction:column; gap:4px; }
#chards-admin .ca-field label { font-size:10px; letter-spacing:.1em; text-transform:uppercase; color:var(--gold-dim); }
#chards-admin .ca-field input,
#chards-admin .ca-field select,
#chards-admin .ca-field textarea { background:var(--inp); border:1px solid var(--border); border-radius:var(--r); padding:7px 11px; color:var(--parch); font-family:'Crimson Pro',serif; font-size:15px; outline:none; width:100%; transition:border-color .15s; }
#chards-admin .ca-field input:focus,
#chards-admin .ca-field select:focus,
#chards-admin .ca-field textarea:focus { border-color:var(--border-hi); }
#chards-admin .ca-field textarea { resize:vertical; min-height:65px; }
#chards-admin .ca-field select option { background:var(--surface2); }

/* image preview */
#chards-admin .ca-preview { margin-top:6px; width:72px; height:96px; border-radius:4px; overflow:hidden; border:1px solid var(--border); background:var(--inp); display:flex; align-items:center; justify-content:center; }
#chards-admin .ca-preview img { width:100%; height:100%; object-fit:cover; display:block; }
#chards-admin .ca-preview-empty { font-size:9px; color:var(--muted); text-align:center; padding:4px; }

/* checkbox */
#chards-admin .ca-check { display:flex; align-items:center; gap:8px; padding:10px 0; }
#chards-admin .ca-check input { width:16px; height:16px; accent-color:var(--gold); cursor:pointer; }
#chards-admin .ca-check label { font-size:14px; color:var(--parch); cursor:pointer; }

/* buttons */
#chards-admin .ca-btn-row { display:flex; gap:8px; margin-top:18px; flex-wrap:wrap; }
#chards-admin .ca-btn { padding:9px 22px; border-radius:var(--r); cursor:pointer; border:none; font-family:'Cinzel Decorative',serif; font-size:11px; letter-spacing:.04em; transition:background .2s; text-decoration:none; display:inline-block; }
#chards-admin .ca-btn-primary  { background:var(--gold); color:var(--bg); }
#chards-admin .ca-btn-primary:hover { background:#d4b560; }
#chards-admin .ca-btn-ghost    { background:transparent; border:1px solid var(--border); color:var(--muted); font-family:'Crimson Pro',serif; font-size:14px; }
#chards-admin .ca-btn-ghost:hover { border-color:var(--border-hi); color:var(--parch); }
#chards-admin .ca-btn-danger   { background:transparent; border:1px solid rgba(140,74,74,0.5); color:rgba(204,143,143,0.8); font-family:'Crimson Pro',serif; font-size:13px; padding:7px 16px; }
#chards-admin .ca-btn-danger:hover { border-color:rgba(140,74,74,0.9); color:#cc8f8f; }
#chards-admin .ca-btn-lock     { background:transparent; border:1px solid rgba(85,85,170,0.5); color:rgba(170,170,220,0.8); font-family:'Crimson Pro',serif; font-size:13px; padding:7px 16px; }
#chards-admin .ca-btn-lock:hover { border-color:rgba(85,85,170,0.9); color:#aaaadd; }

/* Fragmenta table */
#chards-admin .ca-table { width:100%; border-collapse:collapse; font-size:14px; margin-bottom:8px; }
#chards-admin .ca-table th { font-family:'Cinzel Decorative',serif; font-size:9px; letter-spacing:.1em; color:var(--gold-dim); text-transform:uppercase; padding:8px 10px; border-bottom:1px solid var(--border); text-align:left; }
#chards-admin .ca-table td { padding:10px 10px; border-bottom:1px solid rgba(201,168,76,0.06); vertical-align:middle; }
#chards-admin .ca-table tr:last-child td { border-bottom:none; }
#chards-admin .ca-table tr:hover td { background:rgba(201,168,76,0.03); }
#chards-admin .ca-uid { font-family:monospace; font-size:13px; color:var(--gold); letter-spacing:.04em; }
#chards-admin .ca-pill { display:inline-block; font-size:10px; font-family:monospace; padding:2px 7px; border-radius:10px; }
#chards-admin .pill-locked   { background:rgba(140,74,74,.2);  color:#cc8f8f; }
#chards-admin .pill-unlocked { background:rgba(74,140,92,.2);  color:#8fcc9f; }
#chards-admin .pill-unowned  { background:rgba(60,50,30,.4);   color:var(--muted); }

/* Log drawer */
#chards-admin .ca-log { background:var(--surface2); border:1px solid var(--border); border-radius:var(--r); padding:14px 16px; margin-top:8px; font-size:13px; display:none; }
#chards-admin .ca-log.open { display:block; }
#chards-admin .ca-log-row { display:flex; gap:12px; padding:5px 0; border-bottom:1px solid var(--border); }
#chards-admin .ca-log-row:last-child { border-bottom:none; }
#chards-admin .ca-log-time { color:var(--muted); font-family:monospace; font-size:11px; flex-shrink:0; }
#chards-admin .ca-log-empty { color:var(--muted); font-style:italic; }
</style>

<link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@400;700&family=Crimson+Pro:ital,wght@0,300;0,400;1,300&display=swap" rel="stylesheet">

<div id="chards-admin">
<div class="ca-layout">

  <!-- ── Sidebar ── -->
  <aside class="ca-sidebar">
    <div class="ca-logo">Chards <span>Admin Panel</span></div>

    <?php if ($active_tab === 'cards'): ?>
    <div style="padding:0 0 8px">
      <div class="ca-slabel">Chapters</div>
      <?php foreach ($chapters as $ch): ?>
        <a href="?tab=cards&chapter=<?= $ch['id'] ?>"
           class="ca-slink <?= (int)$ch['id'] === $filter_chapter ? 'active' : '' ?>">
          <?= h($ch['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
    <div style="padding:8px 0 0; border-top:1px solid var(--border); margin-top:8px">
      <div class="ca-slabel">Actions</div>
      <a href="#ca-add-card"        class="ca-slink">+ Add Story Card</a>
      <a href="#ca-add-collectible" class="ca-slink">+ Add Collectible / Event</a>
      <a href="#ca-add-chapter"     class="ca-slink">+ Add Chapter</a>
    </div>
    <?php elseif ($active_tab === 'fragmenta'): ?>
    <div style="padding:0 0 8px">
      <div class="ca-slabel">Fragmenta</div>
      <a href="#ca-frag-list"      class="ca-slink">NFC Cards</a>
      <a href="#ca-register-frag"  class="ca-slink">+ Register Card</a>
      <a href="#ca-frag-types"     class="ca-slink">Types</a>
      <a href="#ca-add-frag-type"  class="ca-slink">+ Add Type</a>
    </div>
    <?php endif; ?>
  </aside>

  <!-- ── Main ── -->
  <main class="ca-main">

    <!-- Tab switcher -->
    <div class="ca-tabs">
      <a href="?tab=cards&chapter=<?= $filter_chapter ?>"
         class="ca-tab <?= $active_tab === 'cards' ? 'active' : '' ?>">Story &amp; Cards</a>
      <a href="?tab=fragmenta"
         class="ca-tab <?= $active_tab === 'fragmenta' ? 'active' : '' ?>">Fragmenta</a>
    </div>


    <?php if ($active_tab === 'cards'): /* ════════════ CARDS TAB ════════════ */ ?>

      <!-- Card grid -->
      <?php if ($filter_chapter && !empty($chapters)):
        $ch_name = '';
        foreach ($chapters as $ch) if ((int)$ch['id'] === $filter_chapter) $ch_name = $ch['name'];
        $found_count = count(array_filter($cards, fn($c) => !$c['is_available']));
        $pct         = count($cards) ? round($found_count / count($cards) * 100) : 0;
      ?>
        <div class="ca-title"><?= h($ch_name) ?></div>
        <div class="ca-sub">Story Cards &mdash; <?= count($cards) ?> total</div>
        <div class="ca-progress">
          <span><?= $found_count ?> / <?= count($cards) ?> found</span>
          <div class="ca-pbar"><div class="ca-pfill" style="width:<?= $pct ?>%"></div></div>
          <span><?= $pct ?>%</span>
          <form method="POST" action="" style="margin:0">
            <input type="hidden" name="action" value="reset_finds">
            <input type="hidden" name="reset_chapter_id" value="<?= $filter_chapter ?>">
            <button type="button" data-ca-reset="1" class="ca-btn ca-btn-danger" style="font-size:12px;padding:4px 12px">
              ↺ Reset Finds
            </button>
          </form>
        </div>

        <div class="ca-grid">
          <?php foreach ($cards as $card):
            $is_coll   = $card['card_type'] === 'collectible';
            $edit_url  = $is_coll
              ? "?tab=cards&chapter={$filter_chapter}&edit_coll={$card['id']}#ca-edit-tiers"
              : "?tab=cards&chapter={$filter_chapter}&edit={$card['id']}#ca-edit-card";
            $is_editing = ($is_coll && isset($editing_collectible['id']) && ($card['id'] == $editing_collectible['id'] || $card['base_card_id'] == ($editing_collectible['base_card_id'] ?: $editing_collectible['id'])))
              || (!$is_coll && isset($editing['id']) && (int)$editing['id'] === (int)$card['id']);
          ?>
          <a href="<?= $edit_url ?>" class="ca-thumb <?= $is_editing ? 'editing' : '' ?>">
            <?php if ($card['image_url']): ?>
              <img src="<?= h($card['image_url']) ?>" alt="Panel" loading="lazy">
            <?php else: ?>
              <div class="ca-thumb-empty"><?= $card['panel_number'] ?></div>
            <?php endif; ?>
            <span class="ca-badge <?= $card['is_available'] ? 'badge-missing' : 'badge-found' ?>">
              <?= $card['is_available'] ? 'OPEN' : 'FOUND' ?>
            </span>
            <div class="ca-thumb-info">
              <div class="ca-thumb-slot">P<?= $card['panel_page'] ?>&middot;<?= str_pad($card['panel_number'],2,'0',STR_PAD_LEFT) ?></div>
              <div class="ca-thumb-name"><?= h($card['name']) ?></div>
            </div>
          </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Edit story card -->
      <?php if ($editing): ?>
      <div class="ca-form" id="ca-edit-card">
        <div class="ca-form-title">Edit Story Card &mdash; #<?= $editing['id'] ?></div>
        <form method="POST" action="" id="ca-form-edit-story">
          <input type="hidden" name="action"  value="edit_card">
          <input type="hidden" name="card_id" value="<?= $editing['id'] ?>">
          <div class="ca-fgrid">
            <div class="ca-field full"><label>Card Name</label><input type="text" name="name" value="<?= h($editing['name']) ?>" required></div>
            <div class="ca-field full"><label>Description</label><textarea name="description"><?= h($editing['description']) ?></textarea></div>
            <div class="ca-field full"><label>Flavour Text</label><textarea name="flavour_text" style="min-height:50px"><?= h($editing['flavour_text']) ?></textarea></div>
            <div class="ca-field">
              <label>Chapter</label>
              <select name="chapter_id">
                <?php foreach ($chapters as $ch): ?>
                  <option value="<?= $ch['id'] ?>" <?= (int)$ch['id'] === (int)$editing['chapter_id'] ? 'selected' : '' ?>><?= h($ch['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="ca-field">
              <label>Rarity</label>
              <select name="rarity_id">
                <?php foreach ($rarities as $r): ?>
                  <option value="<?= $r['id'] ?>" <?= (int)$r['id'] === (int)$editing['rarity_id'] ? 'selected' : '' ?>><?= h($r['label']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="ca-field"><label>Card Number</label><input type="number" name="card_number" value="<?= $editing['card_number'] ?>" min="1"></div>
            <div class="ca-field"><label>Artist</label><input type="text" name="artist" value="<?= h($editing['artist'] ?? '') ?>"></div>
            <div class="ca-field"><label>Panel Page</label><input type="number" name="panel_page" value="<?= $editing['panel_page'] ?>" min="1"></div>
            <div class="ca-field"><label>Panel Number (1–12)</label><input type="number" name="panel_number" value="<?= $editing['panel_number'] ?>" min="1" max="12"></div>
            <div class="ca-field full">
              <label>Image URL</label>
              <input type="url" name="image_url" id="edit-img-url" value="<?= h($editing['image_url']) ?>">
              <div class="ca-preview">
                <?php if ($editing['image_url']): ?><img src="<?= h($editing['image_url']) ?>" id="edit-img-preview"><?php else: ?><span class="ca-preview-empty">No image</span><?php endif; ?>
              </div>
            </div>
            <div class="ca-field full">
              <div class="ca-check">
                <input type="checkbox" name="is_active" id="edit-active" value="1" <?= $editing['is_active'] ? 'checked' : '' ?>>
                <label for="edit-active">Active (visible in pack pool)</label>
              </div>
            </div>
          </div>
          <div class="ca-btn-row">
            <button type="button" class="ca-btn ca-btn-primary" data-ca-submit="ca-form-edit-story" data-ca-sub="edit_card" data-ca-msg="edit-story-msg">Save Changes</button>
            <a href="?tab=cards&chapter=<?= $filter_chapter ?>" class="ca-btn ca-btn-ghost">Cancel</a>
          </div>
          <div class="ca-msg" id="edit-story-msg" style="display:none"></div>
        </form>
      </div>
      <?php endif; ?>

      <!-- Add story card -->
      <div class="ca-form" id="ca-add-card">
        <div class="ca-form-title">Add New Story Card</div>
        <form method="POST" action="" id="ca-form-add-story">
          <input type="hidden" name="action" value="add_card">
          <div class="ca-fgrid">
            <div class="ca-field full"><label>Card Name</label><input type="text" name="name" placeholder="e.g. The Nightfall — Page 1, Panel 3" required></div>
            <div class="ca-field full"><label>Description</label><textarea name="description" placeholder="What is depicted in this panel?"></textarea></div>
            <div class="ca-field full"><label>Flavour Text</label><textarea name="flavour_text" style="min-height:50px" placeholder="A quote or atmospheric line…"></textarea></div>
            <div class="ca-field">
              <label>Chapter</label>
              <select name="chapter_id">
                <?php foreach ($chapters as $ch): ?><option value="<?= $ch['id'] ?>" <?= (int)$ch['id'] === $filter_chapter ? 'selected' : '' ?>><?= h($ch['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="ca-field">
              <label>Rarity</label>
              <select name="rarity_id">
                <?php foreach ($rarities as $r): ?><option value="<?= $r['id'] ?>"><?= h($r['label']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="ca-field"><label>Card Number</label><input type="number" name="card_number" placeholder="1" min="1"></div>
            <div class="ca-field"><label>Artist</label><input type="text" name="artist" placeholder="Optional"></div>
            <div class="ca-field"><label>Panel Page</label><input type="number" name="panel_page" placeholder="1" min="1" required></div>
            <div class="ca-field"><label>Panel Number (1–12)</label><input type="number" name="panel_number" placeholder="1" min="1" max="12" required></div>
            <div class="ca-field full">
              <label>Image URL</label>
              <input type="url" name="image_url" id="add-img-url" placeholder="https://..." required>
              <div class="ca-preview" id="add-preview-wrap"><span class="ca-preview-empty">Preview</span></div>
            </div>
          </div>
          <div class="ca-btn-row">
            <button type="button" class="ca-btn ca-btn-primary" data-ca-submit="ca-form-add-story" data-ca-sub="add_card" data-ca-msg="add-story-msg">Add Card</button>
          </div>
          <div class="ca-msg" id="add-story-msg" style="display:none"></div>
        </form>
      </div>

      <!-- Tier editor -->
      <?php if ($editing_collectible && !empty($editing_tiers)): ?>
      <div class="ca-form" id="ca-edit-tiers">
        <div class="ca-form-title">Edit Tiers — <?= h($editing_collectible['name']) ?></div>
        <div style="display:grid; gap:16px;">
          <?php foreach ($editing_tiers as $tier): ?>
          <div style="background:var(--surface2);border:1px solid var(--border);border-radius:var(--r);padding:16px;border-left:3px solid <?= h($tier['color_hex'] ?? '#c9a84c') ?>">
            <div style="display:flex;gap:16px;align-items:flex-start;">
              <div style="flex-shrink:0">
                <div class="ca-preview" id="tier-preview-<?= $tier['id'] ?>" style="width:60px;height:80px">
                  <?php if ($tier['image_url']): ?><img src="<?= h($tier['image_url']) ?>" id="tier-img-<?= $tier['id'] ?>"><?php else: ?><span class="ca-preview-empty">No art</span><?php endif; ?>
                </div>
              </div>
              <form method="POST" action="" id="ca-tier-form-<?= $tier['id'] ?>" style="flex:1;display:grid;grid-template-columns:1fr 1fr;gap:10px 16px;">
                <input type="hidden" name="action"  value="update_tier">
                <input type="hidden" name="tier_id" value="<?= $tier['id'] ?>">
                <div style="grid-column:1/-1;display:flex;align-items:center;gap:10px;margin-bottom:4px">
                  <span style="font-family:'Cinzel Decorative',serif;font-size:11px;color:<?= h($tier['color_hex'] ?? '#c9a84c') ?>"><?= h($tier['rarity_label']) ?></span>
                  <?php if (!$tier['is_active']): ?><span style="font-size:10px;color:var(--muted);font-family:monospace">PLACEHOLDER</span><?php else: ?><span style="font-size:10px;color:#8fcc9f;font-family:monospace">ACTIVE</span><?php endif; ?>
                </div>
                <div class="ca-field" style="grid-column:1/-1">
                  <label>Image URL</label>
                  <input type="url" name="image_url" id="tier-url-<?= $tier['id'] ?>" value="<?= h($tier['image_url']) ?>" placeholder="https://...">
                </div>
                <div style="grid-column:1/-1;display:flex;align-items:center;justify-content:space-between">
                  <div class="ca-check">
                    <input type="checkbox" name="is_active" id="tier-active-<?= $tier['id'] ?>" value="1" <?= $tier['is_active'] ? 'checked' : '' ?>>
                    <label for="tier-active-<?= $tier['id'] ?>">Active in pack pool</label>
                  </div>
                  <button type="button" class="ca-btn ca-btn-primary" style="padding:6px 16px;font-size:10px"
                          data-ca-submit="ca-tier-form-<?= $tier['id'] ?>" data-ca-sub="update_tier" data-ca-msg="tier-msg-<?= $tier['id'] ?>">Save</button>
                </div>
                <div class="ca-msg" id="tier-msg-<?= $tier['id'] ?>" style="display:none;grid-column:1/-1;margin-top:4px"></div>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="ca-btn-row" style="margin-top:16px">
          <a href="?tab=cards&chapter=<?= $filter_chapter ?>" class="ca-btn ca-btn-ghost">Close</a>
        </div>
      </div>
      <?php endif; ?>

      <!-- Add collectible / event -->
      <div class="ca-form" id="ca-add-collectible">
        <div class="ca-form-title">Add Collectible / Event Card</div>
        <form method="POST" action="" id="ca-form-add-coll">
          <input type="hidden" name="action" value="add_collectible">
          <div class="ca-fgrid">
            <div class="ca-field full"><label>Card Name</label><input type="text" name="name" placeholder="e.g. Kael, the Fragment Bearer" required></div>
            <div class="ca-field full"><label>Description</label><textarea name="description" placeholder="Who or what is depicted?"></textarea></div>
            <div class="ca-field full"><label>Flavour Text</label><textarea name="flavour_text" style="min-height:50px" placeholder="An atmospheric quote…"></textarea></div>
            <div class="ca-field">
              <label>Card Type</label>
              <select name="card_type" id="coll-type">
                <option value="collectible">Collectible</option>
                <option value="event">Event</option>
              </select>
            </div>
            <div class="ca-field">
              <label>Chapter</label>
              <select name="chapter_id">
                <?php foreach ($chapters as $ch): ?><option value="<?= $ch['id'] ?>" <?= (int)$ch['id'] === $filter_chapter ? 'selected' : '' ?>><?= h($ch['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="ca-field">
              <label>Rarity</label>
              <select name="rarity_id">
                <?php foreach ($rarities as $r): ?><option value="<?= $r['id'] ?>" style="color:<?= h($r['color_hex'] ?? '#e8dcc8') ?>"><?= h($r['label']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="ca-field"><label>Card Number (optional)</label><input type="number" name="card_number" placeholder="e.g. 42" min="1"></div>
            <div class="ca-field"><label>Print Run (blank = unlimited)</label><input type="number" name="print_run" placeholder="Leave blank for unlimited" min="1"></div>
            <div class="ca-field"><label>Artist</label><input type="text" name="artist" placeholder="Optional"></div>
            <div class="ca-field full">
              <label>Image URL</label>
              <input type="url" name="image_url" id="coll-img-url" placeholder="https://..." required>
              <div class="ca-preview" id="coll-preview-wrap"><span class="ca-preview-empty">Preview</span></div>
            </div>
          </div>
          <div class="ca-btn-row">
            <button type="button" class="ca-btn ca-btn-primary" data-ca-submit="ca-form-add-coll" data-ca-sub="add_collectible" data-ca-msg="add-coll-msg">Add Card</button>
          </div>
          <div class="ca-msg" id="add-coll-msg" style="display:none"></div>
        </form>
      </div>

      <!-- Add chapter -->
      <div class="ca-form" id="ca-add-chapter">
        <div class="ca-form-title">Add New Chapter</div>
        <form method="POST" action="" id="ca-form-add-chapter">
          <input type="hidden" name="action" value="add_chapter">
          <div class="ca-fgrid">
            <div class="ca-field full"><label>Chapter Name</label><input type="text" name="chapter_name" placeholder="e.g. Chapter 1: The Nightfall" required></div>
            <div class="ca-field"><label>Release Date</label><input type="date" name="release_date"></div>
            <div class="ca-field">
              <div class="ca-check" style="padding-top:22px">
                <input type="checkbox" name="is_active" id="ch-active" value="1">
                <label for="ch-active">Active (packs available now)</label>
              </div>
            </div>
          </div>
          <div class="ca-btn-row">
            <button type="button" class="ca-btn ca-btn-primary" data-ca-submit="ca-form-add-chapter" data-ca-sub="add_chapter" data-ca-msg="add-chapter-msg">Add Chapter</button>
          </div>
          <div class="ca-msg" id="add-chapter-msg" style="display:none"></div>
        </form>
      </div>


    <?php elseif ($active_tab === 'fragmenta'): /* ════════════ FRAGMENTA TAB ════════════ */ ?>

      <div class="ca-title">Fragmenta</div>
      <div class="ca-sub">NFC Cards &amp; Types &mdash; <?= count($fragmenta) ?> registered</div>

      <!-- ── Fragmenta list ── -->
      <div class="ca-form" id="ca-frag-list">
        <div class="ca-form-title">Registered Fragmenta</div>
        <?php if (empty($fragmenta)): ?>
          <p style="color:var(--muted);font-size:14px">No Fragmenta registered yet.</p>
        <?php else: ?>
        <div style="overflow-x:auto">
          <table class="ca-table">
            <thead>
              <tr>
                <th>UID</th>
                <th>Type</th>
                <th>Owner</th>
                <th>Status</th>
                <th>Last Used</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($fragmenta as $f): ?>
              <tr id="frag-row-<?= $f['id'] ?>">
                <td><span class="ca-uid"><?= h($f['uid']) ?></span></td>
                <td style="font-size:13px"><?= h($f['type_name'] ?? '—') ?></td>
                <td style="font-size:13px;color:var(--muted)"><?= $f['owner_name'] ? h($f['owner_name']) : '<span style="opacity:.5">Unassigned</span>' ?></td>
                <td>
                  <span class="ca-pill <?= $f['is_locked'] ? 'pill-locked' : 'pill-unlocked' ?>"
                        id="frag-status-<?= $f['id'] ?>">
                    <?= $f['is_locked'] ? 'Locked' : 'Active' ?>
                  </span>
                </td>
                <td style="font-size:12px;font-family:monospace;color:var(--muted)">
                  <?= $f['last_used_at'] ? h($f['last_used_at']) : '—' ?>
                </td>
                <td>
                  <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <button class="ca-btn ca-btn-lock"
                            onclick="toggleLock(<?= $f['id'] ?>, this)"
                            id="frag-lock-btn-<?= $f['id'] ?>">
                      <?= $f['is_locked'] ? 'Unlock' : 'Lock' ?>
                    </button>
                    <button class="ca-btn ca-btn-ghost" style="font-size:12px;padding:5px 12px"
                            onclick="toggleLog(<?= $f['id'] ?>)">
                      Log
                    </button>
                    <button class="ca-btn ca-btn-danger"
                            onclick="deleteFragmenta(<?= $f['id'] ?>, '<?= h(addslashes($f['uid'])) ?>')">
                      Delete
                    </button>
                  </div>
                  <!-- inline log drawer -->
                  <div class="ca-log" id="frag-log-<?= $f['id'] ?>">
                    <div style="font-size:11px;color:var(--gold-dim);margin-bottom:8px;font-family:'Cinzel Decorative',serif;letter-spacing:.06em">PACK OPEN LOG</div>
                    <div id="frag-log-body-<?= $f['id'] ?>">
                      <span class="ca-log-empty">Loading…</span>
                    </div>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- ── Register new Fragmenta ── -->
      <div class="ca-form" id="ca-register-frag">
        <div class="ca-form-title">Register New Fragmenta</div>
        <form method="POST" action="" id="ca-form-register-frag">
          <input type="hidden" name="action" value="register_fragmenta">
          <div class="ca-fgrid">
            <div class="ca-field full">
			  <label>NFC UID</label>
			  <div style="display:flex;gap:8px;align-items:flex-start;flex-direction:column;width:100%">
				<div style="display:flex;gap:8px;width:100%">
				  <input type="text" name="uid" id="frag-uid-input"
						 placeholder="e.g. 04:A3:B2:1F or tap Generate"
						 required style="font-family:monospace;flex:1">
				  <button type="button" class="ca-btn ca-btn-ghost"
						  style="flex-shrink:0;white-space:nowrap"
							id="frag-uid-generate">⟳ Generate</button>
					<button type="button" class="ca-btn ca-btn-ghost"
							id="frag-uid-copy"
							style="flex-shrink:0;white-space:nowrap;display:none">⎘ Copy</button>
				</div>
			  </div>
			</div>
            <div class="ca-field full">
              <label>Fragmenta Type</label>
              <select name="type_id" required>
                <option value="">— Select type —</option>
                <?php foreach ($frag_types as $ft): ?>
                  <option value="<?= $ft['id'] ?>">
                    <?= h($ft['name']) ?>
                    (<?= $ft['cooldown_minutes'] ?>min · <?= $ft['cards_per_pack'] ?> cards · <?= round($ft['story_chance'] * 100, 1) ?>% story)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="ca-btn-row">
            <button type="button" class="ca-btn ca-btn-primary"
                    data-ca-submit="ca-form-register-frag" data-ca-sub="register_fragmenta" data-ca-msg="register-frag-msg">
              Register
            </button>
          </div>
          <div class="ca-msg" id="register-frag-msg" style="display:none"></div>
        </form>
      </div>

      <!-- ── Fragmenta Types list ── -->
      <div class="ca-form" id="ca-frag-types">
        <div class="ca-form-title">Fragmenta Types</div>
        <?php if (empty($frag_types)): ?>
          <p style="color:var(--muted);font-size:14px">No types defined yet.</p>
        <?php else: ?>
        <div style="overflow-x:auto">
          <table class="ca-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Cooldown</th>
                <th>Cards / Pack</th>
                <th>Story Chance</th>
                <th>Min Rarity</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($frag_types as $ft): ?>
              <tr id="type-row-<?= $ft['id'] ?>">
                <td style="font-weight:600"><?= h($ft['name']) ?></td>
                <td style="font-family:monospace;font-size:13px"><?= $ft['cooldown_minutes'] ?>m</td>
                <td style="font-family:monospace;font-size:13px"><?= $ft['cards_per_pack'] ?></td>
                <td style="font-family:monospace;font-size:13px"><?= round($ft['story_chance'] * 100, 1) ?>%</td>
                <td style="font-size:13px;color:var(--muted)"><?= h($ft['minimum_rarity'] ?? '—') ?></td>
                <td>
                  <div style="display:flex;gap:6px">
                    <a href="?tab=fragmenta&edit_type=<?= $ft['id'] ?>#ca-add-frag-type"
                       class="ca-btn ca-btn-ghost" style="font-size:12px;padding:5px 12px">Edit</a>
                    <button class="ca-btn ca-btn-danger"
                            onclick="deleteType(<?= $ft['id'] ?>, '<?= h(addslashes($ft['name'])) ?>')">
                      Delete
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- ── Add / Edit Fragmenta Type ── -->
      <div class="ca-form" id="ca-add-frag-type">
        <div class="ca-form-title">
          <?= $editing_type ? 'Edit Type — ' . h($editing_type['name']) : 'Add Fragmenta Type' ?>
        </div>
        <form method="POST" action="" id="ca-form-frag-type">
          <input type="hidden" name="action" value="<?= $editing_type ? 'edit_fragmenta_type' : 'add_fragmenta_type' ?>">
          <?php if ($editing_type): ?>
            <input type="hidden" name="type_id" value="<?= $editing_type['id'] ?>">
          <?php endif; ?>
          <div class="ca-fgrid">
            <div class="ca-field full">
              <label>Type Name</label>
              <input type="text" name="type_name"
                     value="<?= h($editing_type['name'] ?? '') ?>"
                     placeholder="e.g. Standard, Premium, Founder" required>
            </div>
            <div class="ca-field">
              <label>Cooldown (minutes)</label>
              <input type="number" name="cooldown_minutes" min="1"
                     value="<?= $editing_type['cooldown_minutes'] ?? 420 ?>"
                     placeholder="420" required>
            </div>
            <div class="ca-field">
              <label>Cards per Pack</label>
              <input type="number" name="cards_per_pack" min="1" max="20"
                     value="<?= $editing_type['cards_per_pack'] ?? 5 ?>"
                     placeholder="5" required>
            </div>
            <div class="ca-field">
              <label>Story Chance (0–1, e.g. 0.10 = 10%)</label>
              <input type="number" name="story_chance" min="0" max="1" step="0.01"
                     value="<?= $editing_type['story_chance'] ?? 0.10 ?>"
                     placeholder="0.10" required>
            </div>
           <div class="ca-field">
			  <label>Minimum Rarity (integer threshold)</label>
			  <input type="number" name="minimum_rarity" min="0"
					 value="<?= $editing_type['minimum_rarity'] ?? 0 ?>"
					 placeholder="0 = no minimum">
			</div>
          </div>
          <div class="ca-btn-row">
            <button type="button" class="ca-btn ca-btn-primary"
                    data-ca-submit="ca-form-frag-type"
                    data-ca-sub="<?= $editing_type ? 'edit_fragmenta_type' : 'add_fragmenta_type' ?>"
                    data-ca-msg="frag-type-msg">
              <?= $editing_type ? 'Save Changes' : 'Add Type' ?>
            </button>
            <?php if ($editing_type): ?>
              <a href="?tab=fragmenta" class="ca-btn ca-btn-ghost">Cancel</a>
            <?php endif; ?>
          </div>
          <div class="ca-msg" id="frag-type-msg" style="display:none"></div>
        </form>
      </div>

    <?php endif; /* end tab switch */ ?>

  </main>
</div>
</div>
<script src="admin.js"></script>
</body>
</html>
