<?php
/**
 * Generates api_db_analytics.php with slow queries support
 * Run once: php _generate_analytics_api.php
 */
$target = __DIR__ . '/api_db_analytics.php';
$content = <<<'PHPFILE'
<?php
/**
 * Database Analytics API
 * Returns: Top 10 tables, size history, weekly growth %, forecast, slow queries
 * Also records today's size snapshot into db_size_history
 */
require "../config/db.php";
if (!isset($_SESSION['login'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$database_id = (int) ($_GET['database_id'] ?? 0);
if ($database_id <= 0) {
    echo json_encode(['error' => 'Missing database_id']);
    exit;
}

// Fetch database info
$stmt = $conn->prepare("SELECT * FROM `databases` WHERE id = ?");
$stmt->bind_param("i", $database_id);
$stmt->execute();
$db_info = $stmt->get_result()->fetch_assoc();

if (!$db_info) {
    echo json_encode(['error' => 'Database not found']);
    exit;
}

$result = [
    'database_id' => $database_id,
    'database_name' => $db_info['name'],
    'top_tables' => [],
    'history' => [],
    'growth' => null,
    'forecast' => null,
    'slow_queries' => []
];

// Connect to target database
$db_host = $db_info['host'];
$db_user = $db_info['username'];
$db_pass = $db_info['password'];
$db_name = $db_info['dbname'];
$db_port = (int) ($db_info['port'] ?? 3306);
if ($db_port <= 0) $db_port = 3306;

if (strpos($db_host, ':') !== false) {
    $parts = explode(':', $db_host);
    $db_host = $parts[0];
    $db_port = (int) $parts[1];
}

$tmp = mysqli_init();
mysqli_options($tmp, MYSQLI_OPT_CONNECT_TIMEOUT, 5);
$connected = @mysqli_real_connect($tmp, $db_host, $db_user, $db_pass, $db_name, $db_port);

if (!$connected) {
    echo json_encode(['error' => 'Cannot connect to target database', 'detail' => mysqli_connect_error()]);
    exit;
}

// ============================================================
// 1. TOP 10 TABLES BY SIZE
// ============================================================
$sql_tables = "SELECT 
    table_name AS tbl,
    ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb,
    table_rows AS row_count
FROM information_schema.TABLES 
WHERE table_schema = ?
ORDER BY (data_length + index_length) DESC 
LIMIT 10";

$t_stmt = $tmp->prepare($sql_tables);
$t_stmt->bind_param("s", $db_name);
$t_stmt->execute();
$t_res = $t_stmt->get_result();
while ($row = $t_res->fetch_assoc()) {
    $result['top_tables'][] = [
        'table' => $row['tbl'],
        'size_mb' => (float) $row['size_mb'],
        'rows' => (int) $row['row_count']
    ];
}

// ============================================================
// 2. GET CURRENT TOTAL SIZE & RECORD SNAPSHOT
// ============================================================
$s_res = $tmp->query("SELECT SUM(data_length + index_length) / 1024 / 1024 AS total_mb FROM information_schema.TABLES WHERE table_schema = '" . $tmp->real_escape_string($db_name) . "'");
$current_size = 0;
if ($s_res) {
    $s_row = $s_res->fetch_assoc();
    $current_size = round((float) ($s_row['total_mb'] ?? 0), 2);
}

// ============================================================
// 3. TOP 10 SLOW QUERIES (performance_schema)
// ============================================================
$slow_queries = [];

// Try performance_schema first (most reliable)
$sq_res = @$tmp->query("SELECT 
    DIGEST_TEXT AS query_text,
    COUNT_STAR AS exec_count,
    ROUND(AVG_TIMER_WAIT / 1000000000, 2) AS avg_time_ms,
    ROUND(SUM_TIMER_WAIT / 1000000000, 2) AS total_time_ms,
    ROUND(MAX_TIMER_WAIT / 1000000000, 2) AS max_time_ms,
    SUM_ROWS_EXAMINED AS rows_examined,
    SUM_ROWS_SENT AS rows_sent,
    FIRST_SEEN AS first_seen,
    LAST_SEEN AS last_seen
FROM performance_schema.events_statements_summary_by_digest
WHERE SCHEMA_NAME = '" . $tmp->real_escape_string($db_name) . "'
    AND DIGEST_TEXT IS NOT NULL
    AND DIGEST_TEXT NOT LIKE 'SHOW%'
    AND DIGEST_TEXT NOT LIKE 'SET%'
    AND DIGEST_TEXT NOT LIKE 'SELECT @@%'
ORDER BY AVG_TIMER_WAIT DESC
LIMIT 10");

if ($sq_res && $sq_res->num_rows > 0) {
    while ($row = $sq_res->fetch_assoc()) {
        $query_preview = $row['query_text'];
        if (strlen($query_preview) > 120) {
            $query_preview = substr($query_preview, 0, 117) . '...';
        }
        $slow_queries[] = [
            'query' => $query_preview,
            'exec_count' => (int) $row['exec_count'],
            'avg_ms' => (float) $row['avg_time_ms'],
            'total_ms' => (float) $row['total_time_ms'],
            'max_ms' => (float) $row['max_time_ms'],
            'rows_examined' => (int) $row['rows_examined'],
            'rows_sent' => (int) $row['rows_sent'],
            'first_seen' => $row['first_seen'],
            'last_seen' => $row['last_seen']
        ];
    }
} else {
    // Fallback: try mysql.slow_log if available
    $sl_res = @$tmp->query("SELECT 
        sql_text AS query_text,
        query_time,
        lock_time,
        rows_examined,
        rows_sent,
        start_time
    FROM mysql.slow_log
    WHERE db = '" . $tmp->real_escape_string($db_name) . "'
    ORDER BY query_time DESC
    LIMIT 10");
    
    if ($sl_res && $sl_res->num_rows > 0) {
        while ($row = $sl_res->fetch_assoc()) {
            $query_preview = $row['query_text'];
            if (strlen($query_preview) > 120) {
                $query_preview = substr($query_preview, 0, 117) . '...';
            }
            // Parse TIME format to ms
            $time_parts = explode(':', $row['query_time']);
            $total_seconds = (count($time_parts) === 3) 
                ? ($time_parts[0] * 3600 + $time_parts[1] * 60 + floatval($time_parts[2]))
                : floatval($row['query_time']);
            
            $slow_queries[] = [
                'query' => $query_preview,
                'exec_count' => 1,
                'avg_ms' => round($total_seconds * 1000, 2),
                'total_ms' => round($total_seconds * 1000, 2),
                'max_ms' => round($total_seconds * 1000, 2),
                'rows_examined' => (int) $row['rows_examined'],
                'rows_sent' => (int) $row['rows_sent'],
                'first_seen' => $row['start_time'],
                'last_seen' => $row['start_time']
            ];
        }
    }
}
$result['slow_queries'] = $slow_queries;

// Log slow queries snapshot to db_slow_query_log if table exists
$log_check = $conn->query("SHOW TABLES LIKE 'db_slow_query_log'");
if ($log_check && $log_check->num_rows > 0 && !empty($slow_queries)) {
    $today = date('Y-m-d');
    // Check if we already logged today
    $log_exists = $conn->prepare("SELECT id FROM db_slow_query_log WHERE database_id = ? AND recorded_at = ? LIMIT 1");
    $log_exists->bind_param("is", $database_id, $today);
    $log_exists->execute();
    if ($log_exists->get_result()->num_rows === 0) {
        $log_data = json_encode($slow_queries);
        $log_stmt = $conn->prepare("INSERT INTO db_slow_query_log (database_id, queries_json, recorded_at) VALUES (?, ?, ?)");
        $log_stmt->bind_param("iss", $database_id, $log_data, $today);
        $log_stmt->execute();
    }
}

$tmp->close();

// Upsert today's size snapshot
$today = date('Y-m-d');
$upsert = $conn->prepare("INSERT INTO db_size_history (database_id, total_size_mb, recorded_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE total_size_mb = VALUES(total_size_mb)");
$upsert->bind_param("ids", $database_id, $current_size, $today);
$upsert->execute();

// ============================================================
// 4. SIZE HISTORY (last 90 days)
// ============================================================
$h_stmt = $conn->prepare("SELECT recorded_at, total_size_mb FROM db_size_history WHERE database_id = ? AND recorded_at >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) ORDER BY recorded_at ASC");
$h_stmt->bind_param("i", $database_id);
$h_stmt->execute();
$h_res = $h_stmt->get_result();
$history_data = [];
while ($row = $h_res->fetch_assoc()) {
    $history_data[] = ['date' => $row['recorded_at'], 'size_mb' => (float) $row['total_size_mb']];
    $result['history'][] = $row;
}

// ============================================================
// 5. WEEKLY GROWTH %
// ============================================================
$g_stmt = $conn->prepare("SELECT total_size_mb FROM db_size_history WHERE database_id = ? AND recorded_at = DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$g_stmt->bind_param("i", $database_id);
$g_stmt->execute();
$week_ago = $g_stmt->get_result()->fetch_assoc();

if ($week_ago && $week_ago['total_size_mb'] > 0) {
    $old_size = (float) $week_ago['total_size_mb'];
    $result['growth'] = [
        'percent' => round((($current_size - $old_size) / $old_size) * 100, 2),
        'mb_change' => round($current_size - $old_size, 2),
        'period' => '7 days',
        'old_size' => $old_size,
        'new_size' => $current_size
    ];
} else {
    $oldest_stmt = $conn->prepare("SELECT total_size_mb, recorded_at, DATEDIFF(CURDATE(), recorded_at) as days_ago FROM db_size_history WHERE database_id = ? ORDER BY recorded_at ASC LIMIT 1");
    $oldest_stmt->bind_param("i", $database_id);
    $oldest_stmt->execute();
    $oldest = $oldest_stmt->get_result()->fetch_assoc();
    if ($oldest && $oldest['total_size_mb'] > 0 && $oldest['days_ago'] > 0) {
        $old_size = (float) $oldest['total_size_mb'];
        $result['growth'] = [
            'percent' => round((($current_size - $old_size) / $old_size) * 100, 2),
            'mb_change' => round($current_size - $old_size, 2),
            'period' => $oldest['days_ago'] . ' days',
            'old_size' => $old_size,
            'new_size' => $current_size
        ];
    } else {
        $result['growth'] = ['percent' => 0, 'mb_change' => 0, 'period' => 'Insufficient data', 'old_size' => $current_size, 'new_size' => $current_size];
    }
}

// ============================================================
// 6. AUTO FORECAST DISK FULL DATE
// ============================================================
$result['forecast'] = ['days_until_full' => null, 'estimated_date' => null, 'daily_growth_mb' => 0, 'confidence' => 'low', 'message' => 'Insufficient data for forecast'];

if (count($history_data) >= 2) {
    $n = count($history_data);
    $sum_x = 0; $sum_y = 0; $sum_xy = 0; $sum_xx = 0;
    $base_date = strtotime($history_data[0]['date']);
    for ($i = 0; $i < $n; $i++) {
        $x = (strtotime($history_data[$i]['date']) - $base_date) / 86400;
        $y = $history_data[$i]['size_mb'];
        $sum_x += $x; $sum_y += $y; $sum_xy += $x * $y; $sum_xx += $x * $x;
    }
    $denominator = ($n * $sum_xx - $sum_x * $sum_x);
    if ($denominator != 0) {
        $slope = ($n * $sum_xy - $sum_x * $sum_y) / $denominator;
        $daily_growth_mb = round($slope, 4);
        $disk_capacity_mb = 100 * 1024;
        if (in_array($db_host, ['localhost', '127.0.0.1', '::1'])) {
            $total_disk = @disk_total_space("C:\\");
            if (!$total_disk) $total_disk = @disk_total_space("/");
            if ($total_disk) $disk_capacity_mb = round($total_disk / 1024 / 1024, 2);
        }
        $result['forecast']['daily_growth_mb'] = $daily_growth_mb;
        $result['forecast']['disk_capacity_mb'] = round($disk_capacity_mb, 2);
        $result['forecast']['current_size_mb'] = $current_size;
        if ($daily_growth_mb > 0.01) {
            $remaining_mb = $disk_capacity_mb - $current_size;
            $days_until_full = ceil($remaining_mb / $daily_growth_mb);
            $estimated_date = date('Y-m-d', strtotime("+{$days_until_full} days"));
            $result['forecast']['days_until_full'] = $days_until_full;
            $result['forecast']['estimated_date'] = $estimated_date;
            $result['forecast']['confidence'] = ($n >= 14) ? 'high' : (($n >= 7) ? 'medium' : 'low');
            if ($days_until_full <= 30) $result['forecast']['message'] = "CRITICAL: Disk full in ~{$days_until_full} days ({$estimated_date})";
            elseif ($days_until_full <= 90) $result['forecast']['message'] = "WARNING: Disk full in ~{$days_until_full} days ({$estimated_date})";
            elseif ($days_until_full <= 365) $result['forecast']['message'] = "Monitor: Disk full in ~{$days_until_full} days ({$estimated_date})";
            else { $years = round($days_until_full / 365, 1); $result['forecast']['message'] = "Healthy: ~{$years} years remaining"; }
        } else {
            $result['forecast']['confidence'] = ($n >= 7) ? 'high' : 'medium';
            $result['forecast']['message'] = "Healthy - No significant growth detected";
        }
    }
}

echo json_encode($result);
PHPFILE;

file_put_contents($target, $content);
echo "api_db_analytics.php generated successfully (" . strlen($content) . " bytes)\n";
