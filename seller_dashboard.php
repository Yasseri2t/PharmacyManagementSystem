<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'seller'){ header("Location: index.php"); exit; }

$uid = $_SESSION['id'];

// ── Handle Sale Submission ──
$sale_message = '';
if(isset($_POST['sell'])){
    $items = $_POST['med'] ?? [];
    $qtes  = $_POST['qte'] ?? [];
    $ok = true; $errors = []; $lines = [];

    foreach($items as $i => $med_id){
        $med_id = (int)$med_id;
        $qte    = (int)$qtes[$i];
        if(!$med_id || $qte <= 0) continue;
        $d = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM medicaments WHERE id=$med_id"));
        if(!$d){ $errors[] = "Medicine not found."; $ok = false; }
        elseif($d['stock'] < $qte){ $errors[] = "Not enough stock for <strong>{$d['nom']}</strong>. Available: {$d['stock']}"; $ok = false; }
        else { $lines[] = ['med'=>$d,'qte'=>$qte,'total'=>$d['prix']*$qte]; }
    }

    if(empty($lines) && empty($errors)){ $errors[] = "Add at least one medicine."; $ok = false; }

    if($ok && !empty($lines)){
        mysqli_query($conn,"INSERT INTO ventes (user_id,date) VALUES ($uid,CURDATE())");
        $vid = mysqli_insert_id($conn);
        foreach($lines as $line){
            $mid = $line['med']['id'];
            $q   = $line['qte'];
            mysqli_query($conn,"INSERT INTO vente_items (vente_id,med_id,quantite,prix_unitaire,total) VALUES ($vid,$mid,$q,{$line['med']['prix']},{$line['total']})");
            $rem = $q;
            $bs  = mysqli_query($conn,"SELECT * FROM stocks WHERE med_id=$mid AND quantite>0 ORDER BY date_expiration ASC, date_ajout ASC");
            while($rem > 0 && $b = mysqli_fetch_assoc($bs)){
                if($b['quantite'] <= $rem){ $rem -= $b['quantite']; mysqli_query($conn,"UPDATE stocks SET quantite=0 WHERE id={$b['id']}"); }
                else { mysqli_query($conn,"UPDATE stocks SET quantite=quantite-$rem WHERE id={$b['id']}"); $rem = 0; }
            }
            mysqli_query($conn,"UPDATE medicaments SET stock=stock-$q WHERE id=$mid");
        }
        $total = array_sum(array_column($lines,'total'));
        $sale_message = '<div class="sd-alert sd-alert-success">✅ Sale confirmed — Total: <strong>'.number_format($total,2).' DA</strong></div>';
    } else {
        foreach($errors as $e) $sale_message .= '<div class="sd-alert sd-alert-error">❌ '.$e.'</div>';
    }
}

// ── Stats ──
$my = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(vi.total),0) as revenue, COUNT(DISTINCT v.id) as sales_count,
            COALESCE(SUM(vi.quantite),0) as items_sold
     FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id
     WHERE v.user_id=$uid AND v.date=CURDATE()"));

// ── Today's Sales ──
$ventes_today = [];
$r = mysqli_query($conn,"SELECT * FROM ventes WHERE user_id=$uid AND date=CURDATE() ORDER BY id DESC");
while($v = mysqli_fetch_assoc($r)){
    $items_r = mysqli_query($conn,"SELECT vi.*,m.nom FROM vente_items vi JOIN medicaments m ON m.id=vi.med_id WHERE vi.vente_id={$v['id']}");
    $v_items = [];
    $v_total = 0;
    while($item = mysqli_fetch_assoc($items_r)){ $v_items[] = $item; $v_total += $item['total']; }
    $ventes_today[] = ['sale'=>$v,'items'=>$v_items,'total'=>$v_total];
}

// ── Medicines for select ──
$meds_arr = [];
$r2 = mysqli_query($conn,"SELECT * FROM medicaments WHERE stock>0 ORDER BY nom");
while($m = mysqli_fetch_assoc($r2)) $meds_arr[] = $m;

// ── Last sold medicine for "quick sell" suggestion ──
$last_med_id = 0;
$lr = mysqli_query($conn,"SELECT vi.med_id FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id WHERE v.user_id=$uid ORDER BY v.id DESC LIMIT 1");
if($lr && $lrow = mysqli_fetch_assoc($lr)) $last_med_id = $lrow['med_id'];
?>

<style>
/* ─── SELLER DASHBOARD OVERRIDES ─── */
:root {
  --sd-bg: #070d18;
  --sd-surface: #0d1a2e;
  --sd-surface2: #102040;
  --sd-border: #1a3050;
  --sd-cyan: #00c9e0;
  --sd-cyan-dim: rgba(0,201,224,0.12);
  --sd-green: #22d97a;
  --sd-green-dim: rgba(34,217,122,0.12);
  --sd-blue: #3b82f6;
  --sd-orange: #f59e0b;
  --sd-red: #ef4444;
  --sd-text: #e2eaf6;
  --sd-muted: #5a7394;
  --sd-radius: 12px;
}

body { background: var(--sd-bg); }

.sd-layout {
  display: grid;
  grid-template-columns: 1fr 340px;
  grid-template-rows: auto 1fr;
  gap: 18px;
  max-width: 1280px;
  margin: 24px auto;
  padding: 0 20px;
  min-height: calc(100vh - 100px);
}

/* ── HEADER ROW ── */
.sd-header {
  grid-column: 1 / -1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
}
.sd-greeting { font-size: 1.4rem; font-weight: 700; color: var(--sd-text); }
.sd-greeting span { color: var(--sd-cyan); }
.sd-stats-strip {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}
.sd-stat {
  background: var(--sd-surface);
  border: 1px solid var(--sd-border);
  border-radius: 10px;
  padding: 10px 18px;
  text-align: center;
  min-width: 110px;
}
.sd-stat .sv { font-size: 1.5rem; font-weight: 800; color: var(--sd-text); line-height: 1; }
.sd-stat .sl { font-size: .72rem; color: var(--sd-muted); margin-top: 3px; text-transform: uppercase; letter-spacing: .05em; }
.sd-stat.cyan .sv { color: var(--sd-cyan); }
.sd-stat.green .sv { color: var(--sd-green); }
.sd-stat.orange .sv { color: var(--sd-orange); }

/* ── MAIN SELL PANEL ── */
.sd-main {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.sd-panel {
  background: var(--sd-surface);
  border: 1px solid var(--sd-border);
  border-radius: var(--sd-radius);
  overflow: hidden;
}
.sd-panel-header {
  padding: 14px 20px;
  background: var(--sd-surface2);
  border-bottom: 1px solid var(--sd-border);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.sd-panel-title {
  font-weight: 700;
  font-size: .95rem;
  color: var(--sd-text);
  display: flex;
  align-items: center;
  gap: 8px;
}
.sd-panel-title .dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  background: var(--sd-cyan);
  box-shadow: 0 0 8px var(--sd-cyan);
}
.sd-panel-body { padding: 16px 20px; }

/* ── SEARCH BAR ── */
.sd-search-wrap {
  position: relative;
  margin-bottom: 14px;
}
.sd-search-icon {
  position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
  color: var(--sd-muted); font-size: 1rem; pointer-events: none;
}
#medSearch {
  width: 100%;
  padding: 10px 14px 10px 40px;
  background: var(--sd-bg);
  border: 1.5px solid var(--sd-border);
  border-radius: 8px;
  color: var(--sd-text);
  font-size: .9rem;
  transition: border-color .2s, box-shadow .2s;
}
#medSearch:focus { outline: none; border-color: var(--sd-cyan); box-shadow: 0 0 0 3px var(--sd-cyan-dim); }
#medSearch::placeholder { color: var(--sd-muted); }

/* ── QUICK MEDS GRID ── */
.sd-meds-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 8px;
  max-height: 180px;
  overflow-y: auto;
  margin-bottom: 14px;
  padding-right: 4px;
}
.sd-meds-grid::-webkit-scrollbar { width: 5px; }
.sd-meds-grid::-webkit-scrollbar-track { background: transparent; }
.sd-meds-grid::-webkit-scrollbar-thumb { background: var(--sd-border); border-radius: 10px; }

.med-chip {
  background: var(--sd-bg);
  border: 1.5px solid var(--sd-border);
  border-radius: 8px;
  padding: 8px 10px;
  cursor: pointer;
  transition: border-color .15s, background .15s, transform .1s;
  display: flex;
  flex-direction: column;
  gap: 2px;
}
.med-chip:hover { border-color: var(--sd-cyan); background: var(--sd-cyan-dim); transform: translateY(-1px); }
.med-chip.low-stock { border-color: rgba(239,68,68,.35); }
.med-chip.low-stock:hover { border-color: var(--sd-red); }
.med-chip .mc-name { font-size: .8rem; font-weight: 600; color: var(--sd-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.med-chip .mc-price { font-size: .75rem; color: var(--sd-cyan); font-weight: 700; }
.med-chip .mc-stock { font-size: .68rem; color: var(--sd-muted); }
.med-chip .mc-stock.warn { color: var(--sd-orange); }
.med-chip.hidden { display: none; }

/* ── SELL ITEMS TABLE ── */
.sd-sell-items { display: flex; flex-direction: column; gap: 8px; }
.sd-sell-row {
  display: grid;
  grid-template-columns: 1fr 90px 80px auto;
  gap: 8px;
  align-items: center;
  background: var(--sd-bg);
  border: 1px solid var(--sd-border);
  border-radius: 8px;
  padding: 8px 12px;
  animation: rowIn .2s ease;
}
@keyframes rowIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }
.sd-sell-row select,
.sd-sell-row input[type=number] {
  background: var(--sd-surface);
  border: 1px solid var(--sd-border);
  border-radius: 6px;
  color: var(--sd-text);
  padding: 7px 10px;
  font-size: .85rem;
  width: 100%;
  transition: border-color .15s;
}
.sd-sell-row select:focus,
.sd-sell-row input:focus { outline: none; border-color: var(--sd-cyan); }
.sd-row-line { font-size: .8rem; color: var(--sd-cyan); font-weight: 700; white-space: nowrap; }
.sd-rm-btn {
  background: rgba(239,68,68,.15);
  border: 1px solid rgba(239,68,68,.3);
  color: var(--sd-red);
  border-radius: 6px;
  width: 30px; height: 30px;
  cursor: pointer;
  font-size: .85rem;
  display: flex; align-items: center; justify-content: center;
  transition: background .15s;
}
.sd-rm-btn:hover { background: rgba(239,68,68,.3); }

.sd-sell-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 12px;
  gap: 12px;
  flex-wrap: wrap;
}
.sd-total-badge {
  background: var(--sd-cyan-dim);
  border: 1px solid rgba(0,201,224,.25);
  border-radius: 8px;
  padding: 8px 18px;
  font-size: 1.05rem;
  font-weight: 800;
  color: var(--sd-cyan);
}
.sd-sell-actions { display: flex; gap: 10px; }

.sd-btn {
  padding: 9px 20px;
  border-radius: 8px;
  font-size: .88rem;
  font-weight: 700;
  cursor: pointer;
  border: none;
  transition: opacity .15s, transform .1s;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.sd-btn:hover { opacity: .85; transform: translateY(-1px); }
.sd-btn:active { transform: translateY(0); }
.sd-btn-confirm { background: var(--sd-cyan); color: #070d18; }
.sd-btn-add { background: none; border: 2px dashed var(--sd-border); color: var(--sd-muted); padding: 8px 16px; width: 100%; justify-content: center; margin-top: 10px; border-radius: 8px; cursor: pointer; font-size: .85rem; transition: border-color .15s, color .15s; }
.sd-btn-add:hover { border-color: var(--sd-cyan); color: var(--sd-cyan); }
.sd-btn-reset { background: rgba(239,68,68,.12); color: var(--sd-red); border: 1px solid rgba(239,68,68,.25); }

/* ── ALERTS ── */
.sd-alert {
  padding: 11px 16px;
  border-radius: 8px;
  margin-bottom: 14px;
  font-size: .88rem;
  font-weight: 600;
  border: 1px solid;
}
.sd-alert-success { background: rgba(34,217,122,.1); border-color: rgba(34,217,122,.3); color: #6ee7b7; }
.sd-alert-error   { background: rgba(239,68,68,.1); border-color: rgba(239,68,68,.3); color: #fca5a5; }

/* ── RIGHT PANEL: TODAY'S SALES ── */
.sd-sidebar {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.sd-sales-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  max-height: 480px;
  overflow-y: auto;
  padding-right: 4px;
}
.sd-sales-list::-webkit-scrollbar { width: 5px; }
.sd-sales-list::-webkit-scrollbar-thumb { background: var(--sd-border); border-radius: 10px; }

.sd-sale-card {
  background: var(--sd-bg);
  border: 1px solid var(--sd-border);
  border-radius: 8px;
  overflow: hidden;
  transition: border-color .15s;
}
.sd-sale-card:hover { border-color: var(--sd-cyan); }
.sd-sale-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 9px 12px;
  cursor: pointer;
  background: var(--sd-surface2);
}
.sd-sale-id { font-size: .78rem; font-weight: 700; color: var(--sd-muted); }
.sd-sale-amount { font-size: .85rem; font-weight: 800; color: var(--sd-green); }
.sd-sale-toggle { color: var(--sd-muted); font-size: .75rem; transition: transform .2s; }
.sd-sale-body { padding: 0 12px; max-height: 0; overflow: hidden; transition: max-height .25s ease, padding .25s; }
.sd-sale-body.open { max-height: 300px; padding: 10px 12px; }
.sd-sale-item-row {
  display: flex;
  justify-content: space-between;
  font-size: .78rem;
  color: var(--sd-muted);
  padding: 4px 0;
  border-bottom: 1px solid var(--sd-border);
}
.sd-sale-item-row:last-child { border-bottom: none; }
.sd-sale-item-row .iname { color: var(--sd-text); font-weight: 500; flex: 1; }
.sd-sale-item-row .iqty { color: var(--sd-muted); margin: 0 10px; }
.sd-sale-item-row .itotal { color: var(--sd-cyan); font-weight: 700; white-space: nowrap; }

.sd-empty {
  text-align: center;
  padding: 32px 20px;
  color: var(--sd-muted);
  font-size: .85rem;
}
.sd-empty .big { font-size: 2rem; margin-bottom: 8px; }

/* ── TOTAL REVENUE BOX ── */
.sd-revenue-box {
  background: linear-gradient(135deg, rgba(0,201,224,.12), rgba(0,201,224,.04));
  border: 1px solid rgba(0,201,224,.25);
  border-radius: var(--sd-radius);
  padding: 16px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.sd-rev-label { font-size: .78rem; color: var(--sd-muted); text-transform: uppercase; letter-spacing: .06em; margin-bottom: 4px; }
.sd-rev-value { font-size: 1.6rem; font-weight: 900; color: var(--sd-cyan); }

/* ── RESPONSIVE ── */
@media(max-width: 860px) {
  .sd-layout { grid-template-columns: 1fr; }
  .sd-sidebar { order: -1; }
  .sd-stats-strip { justify-content: stretch; }
  .sd-stat { flex: 1; }
}
@media(max-width: 560px) {
  .sd-sell-row { grid-template-columns: 1fr 70px auto; }
  .sd-row-line { display: none; }
  .sd-layout { padding: 0 12px; margin: 14px auto; gap: 12px; }
}

/* Light theme compatibility */
body.light {
  --sd-bg: #f0f4f8;
  --sd-surface: #ffffff;
  --sd-surface2: #e8f0fe;
  --sd-border: #d1dce9;
  --sd-cyan: #0056d6;
  --sd-cyan-dim: rgba(0,86,214,0.08);
  --sd-green: #059669;
  --sd-green-dim: rgba(5,150,105,0.1);
  --sd-text: #1e293b;
  --sd-muted: #64748b;
}
body.light .sd-sell-row select,
body.light .sd-sell-row input { background: #f8fafc; color: #1e293b; }
body.light .med-chip { background: #f8fafc; }
body.light #medSearch { background: #f8fafc; color: #1e293b; }
</style>

<div class="sd-layout">

  <!-- ── HEADER ── -->
  <div class="sd-header">
    <div class="sd-greeting">
      🏪 Welcome, <span><?= htmlspecialchars($_SESSION['username']) ?></span>
    </div>
    <div class="sd-stats-strip">
      <div class="sd-stat cyan">
        <div class="sv"><?= $my['sales_count'] ?></div>
        <div class="sl">Sales Today</div>
      </div>
      <div class="sd-stat green">
        <div class="sv"><?= number_format($my['revenue'],2) ?></div>
        <div class="sl">Revenue (DA)</div>
      </div>
      <div class="sd-stat orange">
        <div class="sv"><?= $my['items_sold'] ?></div>
        <div class="sl">Items Sold</div>
      </div>
    </div>
  </div>

  <!-- ── MAIN: NEW SALE ── -->
  <div class="sd-main">

    <?= $sale_message ?>

    <div class="sd-panel">
      <div class="sd-panel-header">
        <div class="sd-panel-title">
          <span class="dot"></span>
          💊 New Sale
        </div>
        <span style="font-size:.75rem;color:var(--sd-muted)"><?= count($meds_arr) ?> medicines available</span>
      </div>
      <div class="sd-panel-body">

        <!-- Search Bar -->
        <div class="sd-search-wrap">
          <span class="sd-search-icon">🔍</span>
          <input type="text" id="medSearch" placeholder="Search medicine name..." oninput="filterMeds(this.value)" autocomplete="off">
        </div>

        <!-- Quick-click medicine chips -->
        <div class="sd-meds-grid" id="medsGrid">
          <?php foreach($meds_arr as $m): ?>
          <div class="med-chip <?= $m['stock'] <= $m['stock_min'] ? 'low-stock' : '' ?>"
               data-name="<?= strtolower(htmlspecialchars($m['nom'])) ?>"
               onclick="addRowWithMed(<?= $m['id'] ?>, <?= htmlspecialchars(json_encode($m['nom'])) ?>, <?= $m['prix'] ?>, <?= $m['stock'] ?>)">
            <div class="mc-name"><?= htmlspecialchars($m['nom']) ?></div>
            <div class="mc-price"><?= number_format($m['prix'],2) ?> DA</div>
            <div class="mc-stock <?= $m['stock'] <= $m['stock_min'] ? 'warn' : '' ?>">
              Stock: <?= $m['stock'] ?><?= $m['stock'] <= $m['stock_min'] ? ' ⚠️' : '' ?>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if(empty($meds_arr)): ?>
          <div style="grid-column:1/-1;color:var(--sd-muted);font-size:.85rem;padding:20px 0;">No medicines in stock.</div>
          <?php endif; ?>
        </div>

        <!-- Sell Form -->
        <form method="POST" id="sellForm">
          <div class="sd-sell-items" id="sellItems"></div>

          <button type="button" class="sd-btn-add" onclick="addRow()">+ Add Medicine</button>

          <div class="sd-sell-footer">
            <div class="sd-total-badge" id="totalBadge">Total: 0.00 DA</div>
            <div class="sd-sell-actions">
              <button type="button" class="sd-btn sd-btn-reset" onclick="clearAll()">🗑 Clear</button>
              <button type="submit" name="sell" class="sd-btn sd-btn-confirm">✅ Confirm Sale</button>
            </div>
          </div>
        </form>

      </div>
    </div>
  </div>

  <!-- ── SIDEBAR: TODAY'S SALES ── -->
  <div class="sd-sidebar">

    <!-- Revenue box -->
    <div class="sd-revenue-box">
      <div>
        <div class="sd-rev-label">📊 Total Revenue Today</div>
        <div class="sd-rev-value"><?= number_format($my['revenue'],2) ?> DA</div>
      </div>
      <span style="font-size:2rem;">💰</span>
    </div>

    <!-- Sales list -->
    <div class="sd-panel" style="flex:1">
      <div class="sd-panel-header">
        <div class="sd-panel-title">
          <span class="dot" style="background:var(--sd-green);box-shadow:0 0 8px var(--sd-green)"></span>
          📋 My Sales Today
        </div>
        <span style="font-size:.75rem;color:var(--sd-muted)"><?= count($ventes_today) ?> sale<?= count($ventes_today)!=1?'s':'' ?></span>
      </div>
      <div class="sd-panel-body" style="padding:12px 14px">
        <?php if(empty($ventes_today)): ?>
        <div class="sd-empty">
          <div class="big">🛒</div>
          No sales yet today.<br>Make your first sale!
        </div>
        <?php else: ?>
        <div class="sd-sales-list" id="salesList">
          <?php foreach($ventes_today as $idx => $vs): ?>
          <div class="sd-sale-card">
            <div class="sd-sale-head" onclick="toggleSale(this)">
              <span class="sd-sale-id"># <?= $vs['sale']['id'] ?></span>
              <div style="display:flex;align-items:center;gap:8px">
                <span class="sd-sale-amount"><?= number_format($vs['total'],2) ?> DA</span>
                <span class="sd-sale-toggle">▼</span>
              </div>
            </div>
            <div class="sd-sale-body <?= $idx===0?'open':'' ?>">
              <?php foreach($vs['items'] as $it): ?>
              <div class="sd-sale-item-row">
                <span class="iname"><?= htmlspecialchars($it['nom']) ?></span>
                <span class="iqty">×<?= $it['quantite'] ?></span>
                <span class="itotal"><?= number_format($it['total'],2) ?> DA</span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<script>
const meds = <?= json_encode($meds_arr) ?>;
let rowCount = 0;

function buildOptions(selectedId = 0) {
  let h = '<option value="">— Select medicine —</option>';
  meds.forEach(m => {
    const sel = m.id == selectedId ? ' selected' : '';
    h += `<option value="${m.id}" data-prix="${m.prix}" data-stock="${m.stock}"${sel}>${m.nom} (stock:${m.stock}) — ${parseFloat(m.prix).toFixed(2)} DA</option>`;
  });
  return h;
}

function addRow(selectedId = 0) {
  rowCount++;
  const id = 'r' + rowCount;
  const div = document.createElement('div');
  div.className = 'sd-sell-row';
  div.id = id;
  div.innerHTML = `
    <select name="med[]" class="med-sel" onchange="calc()" style="width:100%">
      ${buildOptions(selectedId)}
    </select>
    <input type="number" name="qte[]" value="1" min="1" onchange="calc()" oninput="calc()">
    <span class="sd-row-line" id="line_${rowCount}">0.00 DA</span>
    <button type="button" class="sd-rm-btn" onclick="removeRow('${id}')">✕</button>
  `;
  document.getElementById('sellItems').appendChild(div);
  calc();
  // auto-scroll
  div.scrollIntoView({behavior:'smooth',block:'nearest'});
}

function addRowWithMed(id, name, prix, stock) {
  // check if that med already has a row, just bump qty
  const existing = document.querySelector(`.med-sel`);
  const allSels = document.querySelectorAll('.med-sel');
  for(let s of allSels){
    if(parseInt(s.value) === id){
      const qInput = s.parentElement.querySelector('input[type=number]');
      qInput.value = parseInt(qInput.value || 1) + 1;
      qInput.classList.add('bump');
      setTimeout(() => qInput.classList.remove('bump'), 300);
      calc();
      return;
    }
  }
  addRow(id);
}

function removeRow(id) {
  const el = document.getElementById(id);
  if(el){ el.style.opacity='0'; el.style.transform='translateX(-10px)'; el.style.transition='.15s'; setTimeout(()=>{el.remove();calc();},150); }
}

function clearAll() {
  document.getElementById('sellItems').innerHTML = '';
  calc();
}

function calc() {
  let t = 0;
  document.querySelectorAll('.sd-sell-row').forEach((row, i) => {
    const sel = row.querySelector('.med-sel');
    const opt = sel.options[sel.selectedIndex];
    const q = parseInt(row.querySelector('input[type=number]').value) || 0;
    const prix = parseFloat(opt?.dataset?.prix || 0);
    const line = prix * q;
    t += line;
    const lSpan = row.querySelector('[id^="line_"]');
    if(lSpan) lSpan.textContent = line.toFixed(2) + ' DA';
  });
  document.getElementById('totalBadge').innerHTML = 'Total: <strong>' + t.toFixed(2) + ' DA</strong>';
}

function filterMeds(q) {
  q = q.toLowerCase().trim();
  document.querySelectorAll('.med-chip').forEach(chip => {
    const name = chip.dataset.name || '';
    chip.classList.toggle('hidden', q !== '' && !name.includes(q));
  });
}

function toggleSale(headEl) {
  const body = headEl.nextElementSibling;
  const arrow = headEl.querySelector('.sd-sale-toggle');
  body.classList.toggle('open');
  arrow.style.transform = body.classList.contains('open') ? 'rotate(180deg)' : '';
}

// Start with one row
addRow(<?= $last_med_id ?>);
</script>

</body></html>
