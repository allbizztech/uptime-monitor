<?php
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require_permission('manage_databases');

$edit_db = null;

/* ADD DATABASE */
if (isset($_POST['add'])) {
    if (!validate_csrf($_POST['csrf_token'])) { die("CSRF token validation failed"); }
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $dbname = trim($_POST['dbname']);
    $interval = (int) $_POST['check_interval'];
    if ($name && $host && $dbname) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $stmt = $conn->prepare("INSERT INTO `databases` (name, host, username, password, dbname, check_interval) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $name, $host, $username, $password, $dbname, $interval);
        $stmt->execute();
    }
    header("Location: databases.php");
    exit;
}

/* UPDATE DATABASE */
if (isset($_POST['update'])) {
    if (!validate_csrf($_POST['csrf_token'])) { die("CSRF token validation failed"); }
    $id = (int) $_POST['id'];
    $name = trim($_POST['name']);
    $host = trim($_POST['host']);
    $dbname = trim($_POST['dbname']);
    $interval = (int) $_POST['check_interval'];
    if ($name && $host && $dbname) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $stmt = $conn->prepare("UPDATE `databases` SET name = ?, host = ?, username = ?, password = ?, dbname = ?, check_interval = ? WHERE id = ?");
        $stmt->bind_param("sssssii", $name, $host, $username, $password, $dbname, $interval, $id);
        $stmt->execute();
    }
    header("Location: databases.php");
    exit;
}

/* DELETE DATABASE (POST-based with CSRF) */
if (isset($_POST['delete_id'])) {
    if (!validate_csrf($_POST['csrf_token'])) { die("CSRF token validation failed"); }
    $id = (int) $_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM `databases` WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: databases.php");
    exit;
}

/* EDIT MODE */
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM `databases` WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit_db = $stmt->get_result()->fetch_assoc();
}

$databases = $conn->query("SELECT * FROM `databases` ORDER BY id DESC");
$db_list = [];
while ($row = $databases->fetch_assoc()) { $db_list[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Databases</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/custom.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="assets/js/darkmode.js"></script>
    <style>
        .db-status-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:700;letter-spacing:.5px}
        .db-status-badge.online{background:rgba(16,185,129,.12);color:var(--success-color)}
        .db-status-badge.offline{background:rgba(239,68,68,.12);color:var(--danger-color)}
        .db-status-badge.checking{background:rgba(107,114,128,.12);color:var(--text-secondary)}
        .db-status-badge .dot{width:7px;height:7px;border-radius:50%;display:inline-block}
        .db-status-badge.online .dot{background:var(--success-color);box-shadow:0 0 6px var(--success-color)}
        .db-status-badge.offline .dot{background:var(--danger-color);box-shadow:0 0 6px var(--danger-color)}
        .db-status-badge.checking .dot{background:var(--text-secondary);animation:pulse-dot 1.4s ease-in-out infinite}
        @keyframes pulse-dot{0%,100%{opacity:.4;transform:scale(.8)}50%{opacity:1;transform:scale(1.2)}}
        .btn-test{width:28px;height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;font-size:.8rem}
        .btn-test:hover{transform:rotate(180deg) scale(1.1)!important}
        .btn-test.spinning i{animation:spin .8s linear infinite}
        .response-pill{display:inline-block;padding:2px 8px;border-radius:12px;font-size:.7rem;font-weight:600;background:rgba(79,70,229,.08);color:var(--primary-color)}
        .ver-badge{display:inline-block;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:600;background:rgba(59,130,246,.1);color:var(--info-color)}
        .conn-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:600;background:rgba(245,158,11,.1);color:var(--warning-color)}
        .size-badge{display:inline-block;padding:2px 8px;border-radius:6px;font-size:.7rem;font-weight:600;background:rgba(139,92,246,.1);color:#8b5cf6}
        .pw-mask{font-family:monospace;letter-spacing:2px;color:var(--text-secondary);font-size:.8rem}

        /* Analytics Modal Styles */
        #analyticsModal .modal-dialog{max-width:960px}
        #analyticsModal .modal-header{background:linear-gradient(135deg,#6366f1,#8b5cf6);border:0}
        #analyticsModal .modal-header .modal-title{color:#fff;font-weight:700}
        #analyticsModal .modal-header .btn-close{filter:brightness(0) invert(1)}
        #analyticsModal .modal-body{background:var(--bg-color,#f8f9fa);padding:1.5rem}
        .analytics-card{border:0;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.06);transition:transform .2s}
        .analytics-card:hover{transform:translateY(-2px)}
        .forecast-critical{border-left:4px solid var(--danger-color)!important}
        .forecast-warning{border-left:4px solid var(--warning-color)!important}
        .forecast-healthy{border-left:4px solid var(--success-color)!important}
        .growth-up{color:var(--danger-color)}.growth-down{color:var(--success-color)}.growth-neutral{color:var(--text-secondary)}
        .chart-container{position:relative;height:280px}
        .table-clickable tbody tr{cursor:pointer;transition:background .15s}
        .table-clickable tbody tr:hover{background:rgba(79,70,229,.04)!important}
    </style>
</head>
<body>
<div class="container"><div class="main-content">
    <div class="page-header"><div class="d-flex justify-content-between align-items-center">
        <h3><i class="bi bi-database me-2"></i>Manage Databases</h3>
        <div>
            <button class="btn btn-outline-light btn-sm me-2 border-0 text-white" id="dark-mode-toggle" title="Toggle Dark Mode"><i class="bi bi-moon-stars-fill"></i></button>
            <a href="index.php" class="btn btn-light btn-sm me-2"><i class="bi bi-arrow-left me-1"></i>Dashboard</a>
            <a href="logout.php" class="btn btn-light btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
        </div>
    </div></div>

    <!-- SUMMARY STATS -->
    <div class="row mb-4 g-3">
        <div class="col-6 col-md-3"><div class="card text-white bg-info stats-card"><div class="card-body d-flex align-items-center"><i class="bi bi-database fs-1 me-3"></i><div><h6 class="card-title mb-1">Total</h6><h2 class="mb-0" id="stat-total"><?= count($db_list) ?></h2></div></div></div></div>
        <div class="col-6 col-md-3"><div class="card text-white bg-success stats-card"><div class="card-body d-flex align-items-center"><i class="bi bi-database-check fs-1 me-3"></i><div><h6 class="card-title mb-1">Online</h6><h2 class="mb-0" id="stat-online"><span class="spinner-border spinner-border-sm"></span></h2></div></div></div></div>
        <div class="col-6 col-md-3"><div class="card text-white bg-danger stats-card"><div class="card-body d-flex align-items-center"><i class="bi bi-database-x fs-1 me-3"></i><div><h6 class="card-title mb-1">Offline</h6><h2 class="mb-0" id="stat-offline"><span class="spinner-border spinner-border-sm"></span></h2></div></div></div></div>
        <div class="col-6 col-md-3"><div class="card text-white bg-secondary stats-card"><div class="card-body d-flex align-items-center"><i class="bi bi-hdd-fill fs-1 me-3"></i><div><h6 class="card-title mb-1">Total Size</h6><h2 class="mb-0" id="stat-size"><span class="spinner-border spinner-border-sm"></span></h2></div></div></div></div>
    </div>

    <!-- FORM -->
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-<?= $edit_db ? 'pencil' : 'plus-circle' ?> me-2"></i><?= $edit_db ? 'Edit Database' : 'Add New Database' ?></div>
        <div class="card-body"><form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <?php if ($edit_db): ?><input type="hidden" name="id" value="<?= $edit_db['id'] ?>"><?php endif; ?>
            <div class="col-md-3"><label class="form-label"><i class="bi bi-tag me-1"></i>Name</label><input class="form-control" name="name" required value="<?= $edit_db ? htmlspecialchars($edit_db['name']) : '' ?>"></div>
            <div class="col-md-3"><label class="form-label"><i class="bi bi-globe me-1"></i>Host</label><input class="form-control" name="host" required value="<?= $edit_db ? htmlspecialchars($edit_db['host']) : '' ?>"></div>
            <div class="col-md-3"><label class="form-label"><i class="bi bi-database me-1"></i>DB Name</label><input class="form-control" name="dbname" required value="<?= $edit_db ? htmlspecialchars($edit_db['dbname']) : '' ?>"></div>
            <div class="col-md-3"><label class="form-label"><i class="bi bi-person me-1"></i>Username</label><input class="form-control" name="username" value="<?= $edit_db ? htmlspecialchars($edit_db['username']) : '' ?>"></div>
            <div class="col-md-3"><label class="form-label"><i class="bi bi-key me-1"></i>Password</label><input class="form-control" name="password" type="password" value="<?= $edit_db ? htmlspecialchars($edit_db['password']) : '' ?>"></div>
            <div class="col-md-3"><label class="form-label"><i class="bi bi-clock-history me-1"></i>Interval</label>
                <select class="form-select" name="check_interval">
                    <option value="0" <?= ($edit_db && $edit_db['check_interval'] == 0) ? 'selected' : '' ?>>Off</option>
                    <option value="5" <?= ($edit_db && $edit_db['check_interval'] == 5) ? 'selected' : '' ?>>5s</option>
                    <option value="15" <?= ($edit_db && $edit_db['check_interval'] == 15) ? 'selected' : '' ?>>15s</option>
                    <option value="30" <?= ($edit_db && $edit_db['check_interval'] == 30) ? 'selected' : '' ?>>30s</option>
                    <option value="60" <?= (!$edit_db || $edit_db['check_interval'] == 60) ? 'selected' : '' ?>>1m</option>
                    <option value="300" <?= ($edit_db && $edit_db['check_interval'] == 300) ? 'selected' : '' ?>>5m</option>
                    <option value="1200" <?= ($edit_db && $edit_db['check_interval'] == 1200) ? 'selected' : '' ?>>20m</option>
                    <option value="3600" <?= ($edit_db && $edit_db['check_interval'] == 3600) ? 'selected' : '' ?>>1h</option>
                </select>
            </div>
            <div class="col-12">
                <?php if ($edit_db): ?>
                    <button class="btn btn-warning" name="update"><i class="bi bi-check-circle me-1"></i>Update</button>
                    <a href="databases.php" class="btn btn-secondary"><i class="bi bi-x-circle me-1"></i>Cancel</a>
                <?php else: ?>
                    <button class="btn btn-primary" name="add"><i class="bi bi-plus-circle me-1"></i>Add Database</button>
                <?php endif; ?>
            </div>
        </form></div>
    </div>

    <!-- DATABASE TABLE -->
    <div class="table-container"><div class="table-responsive">
    <table class="table table-striped table-hover table-clickable mb-0">
        <thead><tr>
            <th width="45">#</th><th>Name</th><th>Host</th><th>DB</th><th>Credentials</th>
            <th width="70">Interval</th><th width="110">Status</th><th width="75">Latency</th><th>Metrics</th><th width="120">Action</th>
        </tr></thead>
        <tbody>
            <?php if (empty($db_list)): ?>
            <tr><td colspan="10" class="text-center text-muted py-4"><i class="bi bi-database-add fs-1 d-block mb-2 opacity-50"></i>No databases configured yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($db_list as $d): ?>
            <tr id="db-row-<?= $d['id'] ?>" onclick="openAnalytics(<?= $d['id'] ?>, '<?= htmlspecialchars(addslashes($d['name']), ENT_QUOTES) ?>')">
                <td class="fw-bold text-muted"><?= $d['id'] ?></td>
                <td class="fw-semibold"><?= htmlspecialchars($d['name']) ?></td>
                <td><code class="small"><?= htmlspecialchars($d['host']) ?></code></td>
                <td><code class="small"><?= htmlspecialchars($d['dbname']) ?></code></td>
                <td><span class="small text-muted"><?= htmlspecialchars($d['username']) ?></span><span class="pw-mask ms-1">&bull;&bull;&bull;&bull;&bull;</span></td>
                <td><?php $iv=$d['check_interval']; if($iv==0) echo '<span class="badge bg-light text-muted">Off</span>'; elseif($iv<60) echo '<span class="badge bg-light text-primary">'.$iv.'s</span>'; elseif($iv<3600) echo '<span class="badge bg-light text-primary">'.($iv/60).'m</span>'; else echo '<span class="badge bg-light text-primary">'.($iv/3600).'h</span>'; ?></td>
                <td id="db-status-<?= $d['id'] ?>"><span class="db-status-badge checking"><span class="dot"></span>Checking...</span></td>
                <td id="db-time-<?= $d['id'] ?>"><span class="text-muted small">&mdash;</span></td>
                <td id="db-metrics-<?= $d['id'] ?>"><span class="text-muted small">&mdash;</span></td>
                <td onclick="event.stopPropagation()"><div class="d-flex align-items-center gap-1">
                    <button class="btn btn-sm btn-outline-primary btn-test" onclick="testConn(<?= $d['id'] ?>)" title="Test"><i class="bi bi-arrow-repeat"></i></button>
                    <a href="?edit=<?= $d['id'] ?>" class="btn btn-sm btn-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                    <button class="btn btn-sm btn-danger" title="Delete" onclick="confirmDel(<?= $d['id'] ?>,'<?= htmlspecialchars(addslashes($d['name']), ENT_QUOTES) ?>')"><i class="bi bi-trash"></i></button>
                </div></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div></div>

</div></div>

<!-- ============ ANALYTICS MODAL ============ -->
<div class="modal fade" id="analyticsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;overflow:hidden">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-graph-up me-2"></i><span id="analytics-title">Database Analytics</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Loading -->
                <div id="analytics-loading" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-muted mt-2">Loading analytics...</p>
                </div>
                <!-- Content -->
                <div id="analytics-content" style="display:none">
                    <!-- Growth / Forecast / Daily Growth cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><div class="card analytics-card h-100" id="growth-card"><div class="card-body text-center">
                            <h6 class="text-muted mb-2"><i class="bi bi-graph-up-arrow me-1"></i>Growth</h6>
                            <h2 id="growth-percent" class="mb-1">&mdash;</h2>
                            <p class="small text-muted mb-0" id="growth-detail">&mdash;</p>
                        </div></div></div>
                        <div class="col-md-4"><div class="card analytics-card h-100" id="forecast-card"><div class="card-body text-center">
                            <h6 class="text-muted mb-2"><i class="bi bi-calendar-event me-1"></i>Disk Full Forecast</h6>
                            <h2 id="forecast-days" class="mb-1">&mdash;</h2>
                            <p class="small text-muted mb-0" id="forecast-detail">&mdash;</p>
                        </div></div></div>
                        <div class="col-md-4"><div class="card analytics-card h-100"><div class="card-body text-center">
                            <h6 class="text-muted mb-2"><i class="bi bi-speedometer me-1"></i>Daily Growth</h6>
                            <h2 id="daily-growth" class="mb-1">&mdash;</h2>
                            <p class="small text-muted mb-0">Average MB/day</p>
                        </div></div></div>
                    </div>
                    <!-- Charts -->
                    <div class="row g-3">
                        <div class="col-lg-6"><div class="card analytics-card">
                            <div class="card-header"><i class="bi bi-bar-chart me-2"></i>Top 10 Tables by Size</div>
                            <div class="card-body"><div class="chart-container"><canvas id="chart-tables"></canvas></div></div>
                        </div></div>
                        <div class="col-lg-6"><div class="card analytics-card">
                            <div class="card-header"><i class="bi bi-graph-up me-2"></i>Size History (90 Days)</div>
                            <div class="card-body"><div class="chart-container"><canvas id="chart-history"></canvas></div></div>
                        </div></div>
                    </div>
                    <!-- Slow Queries -->
                    <div class="card analytics-card mt-3">
                        <div class="card-header" style="background:linear-gradient(135deg,#ef4444,#f97316);color:#fff;border:0;border-radius:12px 12px 0 0;font-weight:600"><i class="bi bi-lightning-charge-fill me-2"></i>Top 10 Slow Queries</div>
                        <div class="card-body p-0"><div class="table-responsive"><table class="table table-sm table-hover mb-0" style="font-size:.8rem">
                            <thead class="table-light"><tr><th width="35">#</th><th>Query</th><th width="75" class="text-end">Avg</th><th width="75" class="text-end">Max</th><th width="55" class="text-end">Calls</th><th width="75" class="text-end">Rows</th><th width="100">Last Seen</th></tr></thead>
                            <tbody id="slow-queries-body"><tr><td colspan="7" class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm me-2"></div>Loading...</td></tr></tbody>
                        </table></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============ DELETE MODAL ============ -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content border-0 shadow-lg">
        <div class="modal-header bg-danger text-white border-0"><h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Delete</h6><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
        <div class="modal-body text-center py-4"><i class="bi bi-database-x text-danger" style="font-size:2.5rem"></i><p class="mt-3 mb-0">Delete <strong id="del-name"></strong>?</p><p class="text-muted small">Cannot be undone.</p></div>
        <div class="modal-footer border-0 justify-content-center"><button type="button" class="btn btn-light btn-sm px-4" data-bs-dismiss="modal">Cancel</button><form method="post" class="d-inline"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>"><input type="hidden" name="delete_id" id="del-id"><button type="submit" class="btn btn-danger btn-sm px-4"><i class="bi bi-trash me-1"></i>Delete</button></form></div>
    </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php include "footer.php"; ?>

<script>
const dbList=<?= json_encode(array_map(function($d){return['id'=>$d['id'],'name'=>$d['name']];}, $db_list)) ?>;
let checksCompleted=0, tablesChart=null, historyChart=null, analyticsModalEl=null, analyticsModalInstance=null;

function confirmDel(id,name){document.getElementById('del-id').value=id;document.getElementById('del-name').textContent=name;new bootstrap.Modal(document.getElementById('deleteModal')).show();}

function testConn(id){
    const btn=document.querySelector('#db-row-'+id+' .btn-test');
    if(btn){btn.classList.add('spinning');btn.disabled=true;}
    const s=document.getElementById('db-status-'+id);
    if(s)s.innerHTML='<span class="db-status-badge checking"><span class="dot"></span>Checking...</span>';
    fetch('api_check_batch.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({items:[{id:id,type:'db'}]})})
    .then(r=>r.json()).then(res=>{res.forEach(r=>updateRow(r));updateStats();})
    .catch(e=>{console.error(e);if(s)s.innerHTML='<span class="db-status-badge offline"><span class="dot"></span>ERROR</span>';})
    .finally(()=>{if(btn){btn.classList.remove('spinning');btn.disabled=false;}});
}

function updateRow(res){
    const s=document.getElementById('db-status-'+res.id),t=document.getElementById('db-time-'+res.id),m=document.getElementById('db-metrics-'+res.id);
    if(s){const up=res.status==='UP';s.innerHTML='<span class="db-status-badge '+(up?'online':'offline')+'"><span class="dot"></span>'+(up?'ONLINE':'OFFLINE')+'</span>';}
    if(t){t.innerHTML=res.time>0?'<span class="response-pill">'+res.time+' ms</span>':'<span class="text-muted small">&mdash;</span>';}
    if(m&&res.metrics){const mt=res.metrics,sz=mt.size_mb>=1024?(mt.size_mb/1024).toFixed(2)+' GB':mt.size_mb+' MB';
        m.innerHTML='<div class="d-flex flex-wrap gap-1"><span class="ver-badge"><i class="bi bi-code-slash me-1"></i>'+mt.version+'</span><span class="conn-badge"><i class="bi bi-people-fill"></i>'+mt.connections+'</span><span class="size-badge"><i class="bi bi-hdd me-1"></i>'+sz+'</span></div>';
        m.dataset.sizeMb=mt.size_mb||0;}
    else if(m&&res.status==='DOWN'){m.innerHTML='<span class="text-muted small">Unavailable</span>';m.dataset.sizeMb=0;}
}

function updateStats(){
    let on=0,off=0,sz=0;
    dbList.forEach(db=>{const s=document.getElementById('db-status-'+db.id);if(s){const t=s.textContent.toUpperCase();if(t.includes('ONLINE'))on++;else if(t.includes('OFFLINE')||t.includes('ERROR'))off++;}const m=document.getElementById('db-metrics-'+db.id);if(m&&m.dataset.sizeMb)sz+=parseFloat(m.dataset.sizeMb);});
    document.getElementById('stat-online').textContent=on;document.getElementById('stat-offline').textContent=off;
    document.getElementById('stat-size').textContent=sz>=1024?(sz/1024).toFixed(2)+' GB':sz.toFixed(2)+' MB';
}

/* ====== ANALYTICS MODAL ====== */
function openAnalytics(id,name){
    if(!analyticsModalEl){
        analyticsModalEl=document.getElementById('analyticsModal');
        analyticsModalInstance=new bootstrap.Modal(analyticsModalEl);
        // Destroy charts when modal is hidden to prevent canvas reuse issues
        analyticsModalEl.addEventListener('hidden.bs.modal', function(){
            if(tablesChart){tablesChart.destroy();tablesChart=null;}
            if(historyChart){historyChart.destroy();historyChart=null;}
        });
    }
    document.getElementById('analytics-title').textContent=name+' \u2014 Analytics';
    document.getElementById('analytics-loading').style.display='block';
    document.getElementById('analytics-loading').innerHTML='<div class="spinner-border text-primary"></div><p class="text-muted mt-2">Loading analytics...</p>';
    document.getElementById('analytics-content').style.display='none';
    // Reset cards
    document.getElementById('growth-percent').innerHTML='&mdash;';
    document.getElementById('growth-detail').innerHTML='&mdash;';
    document.getElementById('forecast-days').innerHTML='&mdash;';
    document.getElementById('forecast-detail').innerHTML='&mdash;';
    document.getElementById('daily-growth').innerHTML='&mdash;';
    document.getElementById('forecast-card').className='card analytics-card h-100';

    analyticsModalInstance.show();

    fetch('api_db_analytics.php?database_id='+id)
    .then(r=>r.json())
    .then(data=>{if(data.error){document.getElementById('analytics-loading').innerHTML='<div class="alert alert-warning mb-0"><i class="bi bi-exclamation-triangle me-2"></i>'+data.error+'</div>';return;}renderAnalytics(data);})
    .catch(e=>{document.getElementById('analytics-loading').innerHTML='<div class="alert alert-danger mb-0">Failed to load analytics</div>';console.error(e);});
}

function renderAnalytics(data){
    document.getElementById('analytics-loading').style.display='none';
    document.getElementById('analytics-content').style.display='block';

    // Growth
    const g=data.growth;if(g){
        const arrow=g.percent>0?'\u2191':(g.percent<0?'\u2193':'\u2192'),cls=g.percent>5?'growth-up':(g.percent<0?'growth-down':'growth-neutral');
        document.getElementById('growth-percent').innerHTML='<span class="'+cls+'">'+arrow+' '+Math.abs(g.percent)+'%</span>';
        document.getElementById('growth-detail').textContent=(g.mb_change>=0?'+':'')+g.mb_change+' MB over '+g.period;
    }

    // Forecast
    const f=data.forecast,fCard=document.getElementById('forecast-card');
    fCard.className='card analytics-card h-100';
    if(f){
        document.getElementById('forecast-detail').textContent=f.message;
        if(f.days_until_full!==null){
            if(f.days_until_full<=30){document.getElementById('forecast-days').innerHTML='<span class="text-danger fw-bold">'+f.days_until_full+' days</span>';fCard.classList.add('forecast-critical');}
            else if(f.days_until_full<=90){document.getElementById('forecast-days').innerHTML='<span class="text-warning fw-bold">'+f.days_until_full+' days</span>';fCard.classList.add('forecast-warning');}
            else{const y=(f.days_until_full/365).toFixed(1);document.getElementById('forecast-days').innerHTML='<span class="text-success fw-bold">~'+y+' yrs</span>';fCard.classList.add('forecast-healthy');}
        }else{document.getElementById('forecast-days').innerHTML='<span class="text-success"><i class="bi bi-check-circle-fill fs-3"></i></span>';fCard.classList.add('forecast-healthy');}
        document.getElementById('daily-growth').textContent=(f.daily_growth_mb>0?'+':'')+f.daily_growth_mb+' MB';
    }

    // Top 10 Tables (wait for modal to be fully visible for canvas sizing)
    setTimeout(()=>{
        if(tablesChart){tablesChart.destroy();tablesChart=null;}
        const tables=data.top_tables||[];
        const colors=['#6366f1','#8b5cf6','#a855f7','#c084fc','#d8b4fe','#3b82f6','#60a5fa','#93c5fd','#818cf8','#a5b4fc'];
        tablesChart=new Chart(document.getElementById('chart-tables'),{
            type:'bar',data:{labels:tables.map(t=>t.table.length>20?t.table.substr(0,18)+'...':t.table),datasets:[{label:'Size (MB)',data:tables.map(t=>t.size_mb),backgroundColor:colors.slice(0,tables.length),borderRadius:6,barThickness:18}]},
            options:{indexAxis:'y',responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>c.parsed.x>=1024?(c.parsed.x/1024).toFixed(2)+' GB':c.parsed.x+' MB'}}},scales:{x:{title:{display:true,text:'Size (MB)'},grid:{color:'rgba(0,0,0,0.05)'}},y:{grid:{display:false}}}}
        });

        if(historyChart){historyChart.destroy();historyChart=null;}
        const hist=data.history||[];
        historyChart=new Chart(document.getElementById('chart-history'),{
            type:'line',data:{labels:hist.map(h=>h.recorded_at),datasets:[{label:'DB Size (MB)',data:hist.map(h=>parseFloat(h.total_size_mb)),borderColor:'#6366f1',backgroundColor:'rgba(99,102,241,0.1)',fill:true,tension:.4,pointRadius:hist.length>30?0:3,pointBackgroundColor:'#6366f1',borderWidth:2}]},
            options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>c.parsed.y>=1024?(c.parsed.y/1024).toFixed(2)+' GB':c.parsed.y.toFixed(2)+' MB'}}},scales:{x:{grid:{color:'rgba(0,0,0,0.05)'},ticks:{maxTicksLimit:10}},y:{title:{display:true,text:'Size (MB)'},grid:{color:'rgba(0,0,0,0.05)'}}}}
        });
    }, 200);
    // Slow Queries
    var sqBody=document.getElementById('slow-queries-body');
    var sq=data.slow_queries||[];
    if(sq.length===0){sqBody.innerHTML='<tr><td colspan="7" class="text-center text-muted py-3"><i class="bi bi-check-circle text-success me-1"></i>No slow queries detected</td></tr>';}
    else{sqBody.innerHTML=sq.map(function(q,i){var severity=q.avg_ms>1000?'text-danger fw-bold':(q.avg_ms>100?'text-warning fw-bold':'');var fmtMs=function(v){return v>=1000?(v/1000).toFixed(2)+'s':v.toFixed(0)+'ms';};return '<tr><td class="text-muted">'+(i+1)+'</td><td><code style="font-size:.75rem;word-break:break-all">'+q.query.replace(/</g,'&lt;')+'</code></td><td class="'+severity+'">'+fmtMs(q.avg_ms)+'</td><td>'+fmtMs(q.max_ms)+'</td><td>'+q.exec_count.toLocaleString()+'</td><td>'+q.rows_examined.toLocaleString()+'</td><td class="text-muted" style="font-size:.7rem">'+q.last_seen+'</td></tr>';}).join('');}
}

// Auto-check on load
document.addEventListener('DOMContentLoaded',()=>{
    if(!dbList.length){document.getElementById('stat-online').textContent='0';document.getElementById('stat-offline').textContent='0';document.getElementById('stat-size').textContent='0 MB';return;}
    const items=dbList.map(db=>({id:db.id,type:'db'}));
    for(let i=0;i<items.length;i+=5){const batch=items.slice(i,i+5);
        fetch('api_check_batch.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({items:batch})})
        .then(r=>r.json()).then(res=>{res.forEach(r=>updateRow(r));checksCompleted+=batch.length;if(checksCompleted>=items.length)updateStats();})
        .catch(e=>console.error('Batch check failed:',e));
    }
});
</script>
</body>
</html>