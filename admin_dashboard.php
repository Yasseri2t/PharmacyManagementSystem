<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'admin'){ header("Location: index.php"); exit; }

// ── Stats ──
$tot_today = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(vi.total),0) as t, COUNT(DISTINCT v.id) as nb
     FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id WHERE v.date=CURDATE()"));

$tot_month = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(vi.total),0) as t
     FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id
     WHERE MONTH(v.date)=MONTH(CURDATE()) AND YEAR(v.date)=YEAR(CURDATE())"));

$low_stock = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM medicaments WHERE stock<=stock_min AND stock>0"))['n'];

$out_stock = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM medicaments WHERE stock=0"))['n'];

$nb_sellers = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM users WHERE role='seller'"))['n'];

$nb_meds = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM medicaments"))['n'];

// ── Recent sales (last 6) ──
$recent_sales = [];
$rs = mysqli_query($conn,
    "SELECT v.id, v.date, u.username, SUM(vi.total) as total, COUNT(vi.id) as items
     FROM ventes v
     JOIN users u ON u.id=v.user_id
     JOIN vente_items vi ON vi.vente_id=v.id
     GROUP BY v.id ORDER BY v.id DESC LIMIT 6");
while($r = mysqli_fetch_assoc($rs)) $recent_sales[] = $r;

// ── Top selling medicines this month ──
$top_meds = [];
$tm = mysqli_query($conn,
    "SELECT m.nom, SUM(vi.quantite) as qty, SUM(vi.total) as rev
     FROM vente_items vi
     JOIN ventes v ON v.id=vi.vente_id
     JOIN medicaments m ON m.id=vi.med_id
     WHERE MONTH(v.date)=MONTH(CURDATE()) AND YEAR(v.date)=YEAR(CURDATE())
     GROUP BY vi.med_id ORDER BY qty DESC LIMIT 5");
while($r = mysqli_fetch_assoc($tm)) $top_meds[] = $r;
$max_qty = $top_meds[0]['qty'] ?? 1;

// ── Low stock alerts ──
$low_meds = [];
$lm = mysqli_query($conn,
    "SELECT nom, stock, stock_min FROM medicaments WHERE stock<=stock_min ORDER BY stock ASC LIMIT 5");
while($r = mysqli_fetch_assoc($lm)) $low_meds[] = $r;

// ── Per-seller today ──
$sellers_today = [];
$st = mysqli_query($conn,
    "SELECT u.username, COALESCE(SUM(vi.total),0) as rev, COUNT(DISTINCT v.id) as nb
     FROM users u
     LEFT JOIN ventes v ON v.user_id=u.id AND v.date=CURDATE()
     LEFT JOIN vente_items vi ON vi.vente_id=v.id
     WHERE u.role='seller'
     GROUP BY u.id ORDER BY rev DESC");
while($r = mysqli_fetch_assoc($st)) $sellers_today[] = $r;

// ── Daily revenue last 7 days ──
$daily = [];
$dr = mysqli_query($conn,
    "SELECT v.date, COALESCE(SUM(vi.total),0) as t
     FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id
     WHERE v.date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY v.date ORDER BY v.date ASC");
while($r = mysqli_fetch_assoc($dr)) $daily[$r['date']] = $r['t'];
// fill missing days
$daily_full = [];
for($i=6; $i>=0; $i--){
    $d = date('Y-m-d', strtotime("-$i days"));
    $daily_full[] = ['date'=>$d, 'label'=>date('D', strtotime($d)), 't'=>$daily[$d] ?? 0];
}
$max_rev = max(array_column($daily_full,'t') ?: [1]);
?>
<style>
:root {
  --ad-bg: #060c16;
  --ad-surface: #0b1628;
  --ad-surface2: #0e1e35;
  --ad-border: #162840;
  --ad-cyan: #00c9e0;
  --ad-cyan-dim: rgba(0,201,224,0.1);
  --ad-green: #22d97a;
  --ad-green-dim: rgba(34,217,122,0.1);
  --ad-blue: #4f8ef7;
  --ad-blue-dim: rgba(79,142,247,0.1);
  --ad-orange: #f5a623;
  --ad-orange-dim: rgba(245,166,35,0.1);
  --ad-red: #ef4444;
  --ad-red-dim: rgba(239,68,68,0.1);
  --ad-purple: #a78bfa;
  --ad-text: #dce8f8;
  --ad-muted: #4a6585;
  --ad-radius: 12px;
}

body { background: var(--ad-bg); }

/* ── LAYOUT ── */
.ad-wrap {
  max-width: 1360px;
  margin: 24px auto;
  padding: 0 20px;
}

.ad-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 22px;
  flex-wrap: wrap;
  gap: 12px;
}
.ad-title {
  font-size: 1.35rem;
  font-weight: 800;
  color: var(--ad-text);
}
.ad-title span { color: var(--ad-cyan); }
.ad-date {
  font-size: .8rem;
  color: var(--ad-muted);
  background: var(--ad-surface);
  border: 1px solid var(--ad-border);
  padding: 6px 14px;
  border-radius: 20px;
}

/* ── STAT CARDS ROW ── */
.ad-stats {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 12px;
  margin-bottom: 20px;
}
.ad-stat {
  background: var(--ad-surface);
  border: 1px solid var(--ad-border);
  border-radius: var(--ad-radius);
  padding: 16px;
  position: relative;
  overflow: hidden;
  transition: border-color .2s, transform .15s;
}
.ad-stat:hover { transform: translateY(-2px); }
.ad-stat::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 3px;
  border-radius: var(--ad-radius) var(--ad-radius) 0 0;
}
.ad-stat.cyan::before  { background: var(--ad-cyan); }
.ad-stat.green::before { background: var(--ad-green); }
.ad-stat.blue::before  { background: var(--ad-blue); }
.ad-stat.orange::before{ background: var(--ad-orange); }
.ad-stat.red::before   { background: var(--ad-red); }
.ad-stat.purple::before{ background: var(--ad-purple); }
.ad-stat:hover.cyan   { border-color: rgba(0,201,224,.35); }
.ad-stat:hover.green  { border-color: rgba(34,217,122,.35); }
.ad-stat:hover.blue   { border-color: rgba(79,142,247,.35); }
.ad-stat:hover.orange { border-color: rgba(245,166,35,.35); }
.ad-stat:hover.red    { border-color: rgba(239,68,68,.35); }

.ad-stat .as-icon { font-size: 1.4rem; margin-bottom: 8px; }
.ad-stat .as-val {
  font-size: 1.55rem;
  font-weight: 900;
  color: var(--ad-text);
  line-height: 1;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ad-stat.cyan  .as-val { color: var(--ad-cyan); }
.ad-stat.green .as-val { color: var(--ad-green); }
.ad-stat.blue  .as-val { color: var(--ad-blue); }
.ad-stat.orange .as-val { color: var(--ad-orange); }
.ad-stat.red   .as-val { color: var(--ad-red); }
.ad-stat.purple .as-val { color: var(--ad-purple); }
.ad-stat .as-lbl { font-size: .7rem; color: var(--ad-muted); text-transform: uppercase; letter-spacing: .07em; margin-top: 5px; }

/* ── QUICK NAV ── */
.ad-nav {
  display: grid;
  grid-template-columns: repeat(4,1fr);
  gap: 12px;
  margin-bottom: 20px;
}
.ad-nav-btn {
  background: var(--ad-surface);
  border: 1px solid var(--ad-border);
  border-radius: var(--ad-radius);
  padding: 14px 16px;
  text-decoration: none;
  color: var(--ad-text);
  display: flex;
  align-items: center;
  gap: 12px;
  transition: background .15s, border-color .15s, transform .15s;
  font-weight: 600;
  font-size: .88rem;
}
.ad-nav-btn:hover { background: var(--ad-surface2); transform: translateY(-2px); }
.ad-nav-btn.cyan:hover   { border-color: var(--ad-cyan); }
.ad-nav-btn.blue:hover   { border-color: var(--ad-blue); }
.ad-nav-btn.orange:hover { border-color: var(--ad-orange); }
.ad-nav-btn.green:hover  { border-color: var(--ad-green); }
.ad-nav-icon {
  width: 38px; height: 38px;
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem;
  flex-shrink: 0;
}
.ad-nav-btn.cyan   .ad-nav-icon { background: var(--ad-cyan-dim); }
.ad-nav-btn.blue   .ad-nav-icon { background: var(--ad-blue-dim); }
.ad-nav-btn.orange .ad-nav-icon { background: var(--ad-orange-dim); }
.ad-nav-btn.green  .ad-nav-icon { background: var(--ad-green-dim); }
.ad-nav-sub { font-size: .72rem; color: var(--ad-muted); font-weight: 400; margin-top: 2px; }

/* ── GRID BODY ── */
.ad-grid {
  display: grid;
  grid-template-columns: 1fr 1fr 340px;
  gap: 16px;
}

/* ── PANEL ── */
.ad-panel {
  background: var(--ad-surface);
  border: 1px solid var(--ad-border);
  border-radius: var(--ad-radius);
  overflow: hidden;
}
.ad-panel-head {
  padding: 13px 18px;
  background: var(--ad-surface2);
  border-bottom: 1px solid var(--ad-border);
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.ad-panel-title {
  font-size: .88rem;
  font-weight: 700;
  color: var(--ad-text);
  display: flex;
  align-items: center;
  gap: 8px;
}
.ad-dot { width:7px; height:7px; border-radius:50%; flex-shrink:0; }
.ad-dot.cyan   { background:var(--ad-cyan);   box-shadow:0 0 7px var(--ad-cyan); }
.ad-dot.green  { background:var(--ad-green);  box-shadow:0 0 7px var(--ad-green); }
.ad-dot.orange { background:var(--ad-orange); box-shadow:0 0 7px var(--ad-orange); }
.ad-dot.red    { background:var(--ad-red);    box-shadow:0 0 7px var(--ad-red); }
.ad-panel-sub { font-size:.72rem; color:var(--ad-muted); }
.ad-panel-body { padding: 14px 18px; }

/* ── BAR CHART ── */
.ad-chart {
  display: flex;
  align-items: flex-end;
  gap: 8px;
  height: 110px;
  padding-bottom: 22px;
  position: relative;
}
.ad-bar-wrap {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  height: 100%;
  justify-content: flex-end;
  gap: 4px;
}
.ad-bar {
  width: 100%;
  border-radius: 5px 5px 0 0;
  background: linear-gradient(180deg, var(--ad-cyan), rgba(0,201,224,.4));
  min-height: 3px;
  position: relative;
  transition: opacity .2s;
  cursor: pointer;
}
.ad-bar:hover { opacity: .8; }
.ad-bar-today {
  background: linear-gradient(180deg, var(--ad-green), rgba(34,217,122,.4));
}
.ad-bar-label { font-size: .65rem; color: var(--ad-muted); white-space: nowrap; }
.ad-bar-tip {
  position: absolute;
  bottom: 100%;
  left: 50%;
  transform: translateX(-50%);
  background: var(--ad-surface2);
  border: 1px solid var(--ad-border);
  color: var(--ad-text);
  font-size: .68rem;
  font-weight: 700;
  padding: 3px 7px;
  border-radius: 5px;
  white-space: nowrap;
  opacity: 0;
  pointer-events: none;
  transition: opacity .15s;
  margin-bottom: 4px;
}
.ad-bar:hover .ad-bar-tip { opacity: 1; }

/* ── RECENT SALES TABLE ── */
.ad-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
.ad-table th {
  padding: 8px 12px;
  text-align: left;
  color: var(--ad-muted);
  font-size: .68rem;
  text-transform: uppercase;
  letter-spacing: .06em;
  border-bottom: 1px solid var(--ad-border);
  font-weight: 600;
}
.ad-table td {
  padding: 9px 12px;
  border-bottom: 1px solid rgba(22,40,64,.6);
  color: var(--ad-text);
  vertical-align: middle;
}
.ad-table tr:last-child td { border-bottom: none; }
.ad-table tr:hover td { background: rgba(14,30,53,.6); }
.ad-seller-tag {
  display: inline-block;
  background: var(--ad-blue-dim);
  color: var(--ad-blue);
  border-radius: 20px;
  padding: 2px 9px;
  font-size: .72rem;
  font-weight: 700;
}

/* ── TOP MEDS BARS ── */
.ad-med-row { margin-bottom: 10px; }
.ad-med-row:last-child { margin-bottom: 0; }
.ad-med-info { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: .8rem; }
.ad-med-name { color: var(--ad-text); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 60%; }
.ad-med-stat { color: var(--ad-cyan); font-weight: 700; font-size: .75rem; white-space: nowrap; }
.ad-med-bar-track { background: var(--ad-border); border-radius: 4px; height: 5px; overflow: hidden; }
.ad-med-bar-fill { height: 100%; border-radius: 4px; background: linear-gradient(90deg, var(--ad-cyan), var(--ad-blue)); transition: width .6s ease; }

/* ── ALERTS ── */
.ad-alert-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 9px 12px;
  border-radius: 8px;
  margin-bottom: 8px;
  font-size: .82rem;
}
.ad-alert-row:last-child { margin-bottom: 0; }
.ad-alert-row.low { background: rgba(245,166,35,.08); border: 1px solid rgba(245,166,35,.2); }
.ad-alert-row.out { background: var(--ad-red-dim); border: 1px solid rgba(239,68,68,.2); }
.ad-alert-name { color: var(--ad-text); font-weight: 600; }
.ad-alert-stock { font-size: .75rem; }
.ad-alert-row.low .ad-alert-stock { color: var(--ad-orange); }
.ad-alert-row.out .ad-alert-stock { color: var(--ad-red); }

/* ── SELLER PERF ── */
.ad-seller-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 9px 0;
  border-bottom: 1px solid var(--ad-border);
  font-size: .82rem;
}
.ad-seller-row:last-child { border-bottom: none; }
.ad-seller-avatar {
  width: 32px; height: 32px;
  border-radius: 50%;
  background: var(--ad-blue-dim);
  border: 1px solid var(--ad-border);
  display: flex; align-items: center; justify-content: center;
  font-size: .75rem;
  color: var(--ad-blue);
  font-weight: 700;
  flex-shrink: 0;
}
.ad-seller-name { color: var(--ad-text); font-weight: 600; flex: 1; }
.ad-seller-rev { color: var(--ad-green); font-weight: 800; font-size: .85rem; }
.ad-seller-nb { color: var(--ad-muted); font-size: .72rem; }

/* ── EMPTY ── */
.ad-empty { text-align: center; padding: 24px; color: var(--ad-muted); font-size: .82rem; }

/* ── RESPONSIVE ── */
@media(max-width: 1100px) {
  .ad-stats { grid-template-columns: repeat(3,1fr); }
  .ad-grid  { grid-template-columns: 1fr 1fr; }
}
@media(max-width: 760px) {
  .ad-stats { grid-template-columns: repeat(2,1fr); }
  .ad-nav   { grid-template-columns: repeat(2,1fr); }
  .ad-grid  { grid-template-columns: 1fr; }
}

/* Light theme */
body.light {
  --ad-bg: #f0f4f8;
  --ad-surface: #ffffff;
  --ad-surface2: #e8f0fb;
  --ad-border: #d4e0ee;
  --ad-cyan: #0056d6;
  --ad-cyan-dim: rgba(0,86,214,0.08);
  --ad-blue: #1976d2;
  --ad-blue-dim: rgba(25,118,210,0.08);
  --ad-green: #059669;
  --ad-green-dim: rgba(5,150,105,0.08);
  --ad-orange: #d97706;
  --ad-orange-dim: rgba(217,119,6,0.08);
  --ad-red: #dc2626;
  --ad-red-dim: rgba(220,38,38,0.08);
  --ad-text: #1e293b;
  --ad-muted: #64748b;
}
</style>

<div class="ad-wrap">

  <!-- ── HEADER ── -->
  <div class="ad-header">
    <div class="ad-title">👑 Admin <span>Dashboard</span></div>
    <div class="ad-date">📅 <?= date('l, d F Y') ?></div>
  </div>

  <!-- ── STAT CARDS ── -->
  <div class="ad-stats">
    <div class="ad-stat cyan">
      <div class="as-icon">💰</div>
      <div class="as-val"><?= number_format($tot_today['t'],0) ?> DA</div>
      <div class="as-lbl">Revenue Today</div>
    </div>
    <div class="ad-stat green">
      <div class="as-icon">🧾</div>
      <div class="as-val"><?= $tot_today['nb'] ?></div>
      <div class="as-lbl">Sales Today</div>
    </div>
    <div class="ad-stat blue">
      <div class="as-icon">📅</div>
      <div class="as-val"><?= number_format($tot_month['t'],0) ?> DA</div>
      <div class="as-lbl">Revenue This Month</div>
    </div>
    <div class="ad-stat orange">
      <div class="as-icon">💊</div>
      <div class="as-val"><?= $nb_meds ?></div>
      <div class="as-lbl">Medicines</div>
    </div>
    <div class="ad-stat <?= $low_stock>0 ? 'red' : 'orange' ?>">
      <div class="as-icon"><?= $low_stock>0 ? '⚠️' : '📦' ?></div>
      <div class="as-val"><?= $low_stock ?></div>
      <div class="as-lbl">Low Stock</div>
    </div>
    <div class="ad-stat purple">
      <div class="as-icon">👥</div>
      <div class="as-val"><?= $nb_sellers ?></div>
      <div class="as-lbl">Sellers</div>
    </div>
  </div>

  <!-- ── QUICK NAV ── -->
  <div class="ad-nav">
    <a class="ad-nav-btn cyan" href="stock.php">
      <div class="ad-nav-icon">💊</div>
      <div><div>Stock</div><div class="ad-nav-sub">Manage medicines</div></div>
    </a>
    <a class="ad-nav-btn blue" href="report.php">
      <div class="ad-nav-icon">📈</div>
      <div><div>Sales Report</div><div class="ad-nav-sub">View & export</div></div>
    </a>
    <a class="ad-nav-btn orange" href="addseller.php">
      <div class="ad-nav-icon">➕</div>
      <div><div>Add Seller</div><div class="ad-nav-sub">Create account</div></div>
    </a>
    <a class="ad-nav-btn green" href="sellers.php">
      <div class="ad-nav-icon">👥</div>
      <div><div>Sellers</div><div class="ad-nav-sub"><?= $nb_sellers ?> active</div></div>
    </a>
  </div>

  <!-- ── MAIN GRID ── -->
  <div class="ad-grid">

    <!-- Revenue Chart -->
    <div class="ad-panel">
      <div class="ad-panel-head">
        <div class="ad-panel-title"><span class="ad-dot cyan"></span> Revenue — Last 7 Days</div>
        <div class="ad-panel-sub">in DA</div>
      </div>
      <div class="ad-panel-body">
        <div class="ad-chart">
          <?php foreach($daily_full as $day):
            $pct = $max_rev > 0 ? ($day['t'] / $max_rev) * 88 : 0;
            $isToday = $day['date'] === date('Y-m-d');
          ?>
          <div class="ad-bar-wrap">
            <div class="ad-bar <?= $isToday ? 'ad-bar-today' : '' ?>" style="height:<?= max(3, $pct) ?>%">
              <div class="ad-bar-tip"><?= number_format($day['t'],0) ?> DA</div>
            </div>
            <div class="ad-bar-label"><?= $isToday ? '<strong style="color:var(--ad-green)">Now</strong>' : $day['label'] ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Recent Sales -->
    <div class="ad-panel">
      <div class="ad-panel-head">
        <div class="ad-panel-title"><span class="ad-dot green"></span> Recent Sales</div>
        <a href="report.php" style="font-size:.72rem;color:var(--ad-cyan);text-decoration:none">View all →</a>
      </div>
      <div class="ad-panel-body" style="padding:0">
        <?php if(empty($recent_sales)): ?>
        <div class="ad-empty">No sales yet today.</div>
        <?php else: ?>
        <table class="ad-table">
          <tr><th>#</th><th>Seller</th><th>Items</th><th>Total</th></tr>
          <?php foreach($recent_sales as $s): ?>
          <tr>
            <td style="color:var(--ad-muted)">#<?= $s['id'] ?></td>
            <td><span class="ad-seller-tag"><?= htmlspecialchars($s['username']) ?></span></td>
            <td style="color:var(--ad-muted)"><?= $s['items'] ?> item<?= $s['items']!=1?'s':'' ?></td>
            <td style="color:var(--ad-green);font-weight:800"><?= number_format($s['total'],2) ?> DA</td>
          </tr>
          <?php endforeach; ?>
        </table>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right column -->
    <div style="display:flex;flex-direction:column;gap:16px">

      <!-- Seller Performance Today -->
      <div class="ad-panel">
        <div class="ad-panel-head">
          <div class="ad-panel-title"><span class="ad-dot blue"></span> Sellers Today</div>
        </div>
        <div class="ad-panel-body">
          <?php if(empty($sellers_today)): ?>
          <div class="ad-empty">No sellers found.</div>
          <?php else: foreach($sellers_today as $s): ?>
          <div class="ad-seller-row">
            <div class="ad-seller-avatar"><?= strtoupper(substr($s['username'],0,2)) ?></div>
            <div style="flex:1;min-width:0">
              <div class="ad-seller-name"><?= htmlspecialchars($s['username']) ?></div>
              <div class="ad-seller-nb"><?= $s['nb'] ?> sale<?= $s['nb']!=1?'s':'' ?></div>
            </div>
            <div class="ad-seller-rev"><?= number_format($s['rev'],0) ?> DA</div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>

      <!-- Stock Alerts -->
      <?php if(!empty($low_meds)): ?>
      <div class="ad-panel">
        <div class="ad-panel-head">
          <div class="ad-panel-title"><span class="ad-dot red"></span> Stock Alerts</div>
          <a href="stock.php" style="font-size:.72rem;color:var(--ad-cyan);text-decoration:none">Fix →</a>
        </div>
        <div class="ad-panel-body">
          <?php foreach($low_meds as $m): ?>
          <div class="ad-alert-row <?= $m['stock']==0 ? 'out' : 'low' ?>">
            <span class="ad-alert-name"><?= htmlspecialchars($m['nom']) ?></span>
            <span class="ad-alert-stock"><?= $m['stock']==0 ? 'OUT' : $m['stock'].' / '.$m['stock_min'] ?></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

    </div>

    <!-- Top Medicines -->
    <div class="ad-panel" style="grid-column: 1 / 3">
      <div class="ad-panel-head">
        <div class="ad-panel-title"><span class="ad-dot orange"></span> 🏆 Top Medicines This Month</div>
        <div class="ad-panel-sub">by units sold</div>
      </div>
      <div class="ad-panel-body">
        <?php if(empty($top_meds)): ?>
        <div class="ad-empty">No sales data this month.</div>
        <?php else: foreach($top_meds as $m):
          $pct = $max_qty > 0 ? ($m['qty']/$max_qty)*100 : 0; ?>
        <div class="ad-med-row">
          <div class="ad-med-info">
            <span class="ad-med-name"><?= htmlspecialchars($m['nom']) ?></span>
            <span class="ad-med-stat"><?= $m['qty'] ?> units — <?= number_format($m['rev'],0) ?> DA</span>
          </div>
          <div class="ad-med-bar-track">
            <div class="ad-med-bar-fill" style="width:<?= $pct ?>%"></div>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

  </div>
</div>

</body></html>
