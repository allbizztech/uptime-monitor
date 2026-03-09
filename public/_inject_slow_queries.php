<?php
/**
 * Injects slow queries HTML table into databases.php and index.php modals
 * Run once: php _inject_slow_queries.php
 */

$slowQueriesCard = '
                    <!-- Slow Queries -->
                    <div class="card analytics-card mt-3">
                        <div class="card-header" style="background:linear-gradient(135deg,#ef4444,#f97316);color:#fff;border:0;border-radius:12px 12px 0 0;font-weight:600"><i class="bi bi-lightning-charge-fill me-2"></i>Top 10 Slow Queries</div>
                        <div class="card-body p-0"><div class="table-responsive"><table class="table table-sm table-hover mb-0" style="font-size:.8rem">
                            <thead class="table-light"><tr><th width="35">#</th><th>Query</th><th width="75" class="text-end">Avg</th><th width="75" class="text-end">Max</th><th width="55" class="text-end">Calls</th><th width="75" class="text-end">Rows</th><th width="100">Last Seen</th></tr></thead>
                            <tbody id="TBODY_ID"><tr><td colspan="7" class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm me-2"></div>Loading...</td></tr></tbody>
                        </table></div></div>
                    </div>';

// ============================
// 1. DATABASES.PHP
// ============================
$dbFile = __DIR__ . '/databases.php';
$dbContent = file_get_contents($dbFile);

// Check if slow queries HTML already exists
if (strpos($dbContent, 'slow-queries-body') !== false && strpos($dbContent, '<tbody id="slow-queries-body"') !== false) {
    echo "databases.php: slow queries HTML already exists\n";
}
else {
    // Find the closing of the charts row: </div></div></div> before </div> (analytics-content close)
    // Insert after chart-history canvas container
    $marker = '<canvas id="chart-history"></canvas>';
    $pos = strpos($dbContent, $marker);
    if ($pos !== false) {
        // Find the end of the charts row (3 closing divs after chart-history's card)
        // Pattern: chart-history canvas -> </div></div> (chart-container + card-body) -> </div></div> (card + col-lg-6) -> </div> (row)
        $searchFrom = $pos + strlen($marker);
        // Count 5 closing </div> tags to find end of row
        $closeDivCount = 0;
        $insertPos = $searchFrom;
        for ($i = $searchFrom; $i < strlen($dbContent) && $closeDivCount < 5; $i++) {
            if (substr($dbContent, $i, 6) === '</div>') {
                $closeDivCount++;
                $insertPos = $i + 6;
            }
        }

        $card = str_replace('TBODY_ID', 'slow-queries-body', $slowQueriesCard);
        $dbContent = substr($dbContent, 0, $insertPos) . $card . substr($dbContent, $insertPos);
        file_put_contents($dbFile, $dbContent);
        echo "databases.php: slow queries HTML injected at position $insertPos\n";
    }
    else {
        echo "databases.php: ERROR - chart-history marker not found\n";
    }
}

// ============================
// 2. INDEX.PHP
// ============================
$idxFile = __DIR__ . '/index.php';
$idxContent = file_get_contents($idxFile);

if (strpos($idxContent, 'db-slow-queries-body') !== false && strpos($idxContent, '<tbody id="db-slow-queries-body"') !== false) {
    echo "index.php: slow queries HTML already exists\n";
}
else {
    $marker2 = '<canvas id="db-chart-history"></canvas>';
    $pos2 = strpos($idxContent, $marker2);
    if ($pos2 !== false) {
        $searchFrom2 = $pos2 + strlen($marker2);
        $closeDivCount2 = 0;
        $insertPos2 = $searchFrom2;
        for ($i = $searchFrom2; $i < strlen($idxContent) && $closeDivCount2 < 5; $i++) {
            if (substr($idxContent, $i, 6) === '</div>') {
                $closeDivCount2++;
                $insertPos2 = $i + 6;
            }
        }

        $card2 = str_replace('TBODY_ID', 'db-slow-queries-body', $slowQueriesCard);
        // Use same styling but with border-0 shadow-sm instead of analytics-card
        $card2 = str_replace('analytics-card', 'border-0 shadow-sm', $card2);
        $idxContent = substr($idxContent, 0, $insertPos2) . $card2 . substr($idxContent, $insertPos2);
        file_put_contents($idxFile, $idxContent);
        echo "index.php: slow queries HTML injected at position $insertPos2\n";
    }
    else {
        echo "index.php: ERROR - db-chart-history marker not found\n";
    }
}

echo "Done!\n";
