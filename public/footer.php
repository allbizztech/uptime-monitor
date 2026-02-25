<?php
/**
 * System Footer - Shared across all pages.
 .
 */
// "© 2026 UpTime Monitor by IzzDefenders" in Base64
$signed = base64_decode('wqkgMjAyNiBVcFRpbWUgTW9uaXRvciBieSBJenpEZWZlbmRlcnM=');
?>
<footer class="system-footer mt-auto py-3 text-center">
    <div class="container">
        <span class="text-muted small" style="opacity: 0.7; letter-spacing: 0.5px;">
            <?= htmlspecialchars($signed) ?>
        </span>
    </div>
</footer>

<style>
    .system-footer {
        background: transparent;
        user-select: none;
        -webkit-user-select: none;
        pointer-events: none;
        border-top: 1px solid rgba(0, 0, 0, 0.05);
    }
</style>