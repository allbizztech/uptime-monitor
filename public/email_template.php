<?php
require "../config/db.php";

// Access Control
if (!isset($_SESSION['login']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$type = $_GET['type'] ?? 'down';
$suffix = ($type === 'up') ? '_up' : '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $error_msg = "Invalid security token. Please try again.";
    } else {
        $subject = $_POST['alert_email_subject'] ?? '';
        $body = $_POST['alert_email_body'] ?? '';

        $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $key_subj = 'alert_email_subject' . $suffix;
        $stmt->bind_param("ss", $subject, $key_subj);
        $stmt->execute();

        $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $key_body = 'alert_email_body' . $suffix;
        $stmt->bind_param("ss", $body, $key_body);
        $stmt->execute();

        $success_msg = "Email template (" . strtoupper($type) . ") has been updated successfully!";
    }
}

// Fetch Current Settings
$subject = get_setting('alert_email_subject' . $suffix);
$body = get_setting('alert_email_body' . $suffix);
$tmce_key = get_setting('tinymce_api_key', 'no-api-key');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Email Template | Uptime Monitor</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- TinyMCE -->
    <script src="https://cdn.tiny.cloud/1/<?= $tmce_key ?>/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
            --accent-color: #6366f1;
            --bg-body: #f8fafc;
            --card-border: rgba(0, 0, 0, 0.08);
            --placeholder-bg: #f1f5f9;
            --placeholder-text: #475569;
        }

        body {
            background-color: var(--bg-body);
            font-family: 'Inter', sans-serif;
            color: #1e293b;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }

        /* Navbar */
        .navbar {
            background: #ffffff !important;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 0.75rem 0;
            z-index: 1000;
        }

        .navbar-brand {
            color: #0f172a !important;
            font-weight: 800;
            font-size: 1.25rem;
            letter-spacing: -0.5px;
        }

        .navbar-brand i {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Full Width Container */
        .main-wrapper {
            width: 100%;
            height: calc(100vh - 65px);
            /* Full height minus navbar */
            display: flex;
            flex-direction: column;
            padding: 20px;
        }

        /* Form Layout */
        form {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        /* Header Area */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .btn-back {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #fff;
            border: 1px solid var(--card-border);
            color: #64748b;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-back:hover {
            color: var(--accent-color);
            border-color: var(--accent-color);
            background: var(--placeholder-bg);
        }

        /* Content Card */
        .editor-container {
            background: #fff;
            border-radius: 16px;
            border: 1px solid var(--card-border);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            padding: 24px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            min-height: 500px;
        }

        /* Subject Field */
        .subject-group label {
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            margin-bottom: 8px;
            display: block;
        }

        .subject-input {
            width: 100%;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 20px;
            transition: all 0.2s;
        }

        .subject-input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        /* TinyMCE wrapper */
        .tox-tinymce {
            border-radius: 12px !important;
            border: 2px solid #e2e8f0 !important;
            flex-grow: 1 !important;
        }

        /* Placeholder bar */
        .tag-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 15px 0;
            padding: 10px;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px dashed #cbd5e1;
        }

        .tag-item {
            padding: 6px 12px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            transition: all 0.2s;
            user-select: none;
        }

        .tag-item:hover {
            border-color: var(--accent-color);
            color: var(--accent-color);
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .tag-item i {
            margin-right: 6px;
            opacity: 0.5;
        }

        /* Action Bar */
        .action-bar {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-save {
            background: var(--primary-gradient);
            border: none;
            border-radius: 12px;
            padding: 12px 30px;
            font-weight: 700;
            color: #fff;
            box-shadow: 0 4px 6px -1px rgba(99, 102, 241, 0.4);
            transition: all 0.2s;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.5);
            color: #fff;
        }

        /* Mobile Adjustments */
        @media (max-width: 768px) {
            .main-wrapper {
                padding: 10px;
            }

            .editor-container {
                padding: 16px;
                border-radius: 12px;
            }

            .action-bar .btn-save {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="container-fluid px-4">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="bi bi-activity me-2"></i>
                UPTIME MONITOR
            </a>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-light text-muted fw-normal border">ADMIN PANEL</span>
            </div>
        </div>
    </nav>

    <div class="main-wrapper">
        <form action="" method="POST" id="template-form">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf() ?>">

            <div class="page-header">
                <div class="d-flex align-items-center">
                    <a href="index.php" class="btn-back me-3">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <h4 class="fw-bold mb-0">Custom Email Template</h4>
                </div>

                <div class="btn-group shadow-sm bg-white p-1 rounded-3" role="group"
                    style="border: 1px solid var(--card-border);">
                    <a href="?type=down"
                        class="btn btn-sm px-3 rounded-2 fw-bold <?= $type === 'down' ? 'btn-primary' : 'btn-light' ?>">
                        <i class="bi bi-arrow-down-circle me-1"></i> DOWN
                    </a>
                    <a href="?type=up"
                        class="btn btn-sm px-3 rounded-2 fw-bold <?= $type === 'up' ? 'btn-primary' : 'btn-light' ?>">
                        <i class="bi bi-arrow-up-circle me-1"></i> UP
                    </a>
                </div>

                <!-- Desktop Save -->
                <div class="d-none d-md-block">
                    <button type="submit" class="btn btn-save">
                        <i class="bi bi-save2-fill me-2"></i> Save Changes
                    </button>
                </div>
            </div>

            <?php if (isset($success_msg) && $success_msg): ?>
                <div class="alert alert-success border-0 shadow-sm mb-3 rounded-4 py-3 fade show">
                    <div class="container-fluid d-flex align-items-center">
                        <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                        <span><?= $success_msg ?></span>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                </div>
            <?php endif; ?>

            <div class="editor-container">
                <div class="subject-group">
                    <div class="d-flex justify-content-between">
                        <label>Email Subject (<?= strtoupper($type) ?>)</label>
                        <span
                            class="badge bg-light text-muted fw-normal mb-2"><?= $type === 'down' ? 'Triggered when device goes DOWN' : 'Triggered when device is back UP' ?></span>
                    </div>
                    <input type="text" name="alert_email_subject" id="tpl-subject" class="subject-input"
                        value="<?= htmlspecialchars($subject) ?>" placeholder="Enter email subject line..." required>
                </div>

                <div class="tag-bar">
                    <div class="tag-item" data-tag="{DEVICE_NAME}"><i class="bi bi-tag-fill"></i>Device Name</div>
                    <div class="tag-item" data-tag="{HOST}"><i class="bi bi-globe"></i>Host IP/Domain</div>
                    <div class="tag-item" data-tag="{STATUS}"><i class="bi bi-activity"></i>Status</div>
                    <div class="tag-item" data-tag="{TIME}"><i class="bi bi-clock"></i>Timestamp</div>
                    <?php if ($type === 'up'): ?>
                        <div class="tag-item bg-success-subtle border-success-subtle text-success" data-tag="{START_TIME}">
                            <i class="bi bi-calendar-check"></i>Incident Start</div>
                        <div class="tag-item bg-success-subtle border-success-subtle text-success" data-tag="{END_TIME}"><i
                                class="bi bi-calendar-x"></i>Resolved At</div>
                        <div class="tag-item bg-success-subtle border-success-subtle text-success" data-tag="{DURATION}"><i
                                class="bi bi-hourglass-split"></i>Duration</div>
                    <?php endif; ?>
                </div>

                <textarea name="alert_email_body" id="tpl-body"><?= htmlspecialchars($body) ?></textarea>

                <!-- Mobile Save -->
                <div class="action-bar d-md-none">
                    <button type="submit" class="btn btn-save w-100">
                        <i class="bi bi-save2-fill me-2"></i> Save Template
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Scripts -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize TinyMCE
        tinymce.init({
            selector: '#tpl-body',
            height: '100%',
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'help', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
                'bold italic backcolor | alignleft aligncenter ' +
                'alignright alignjustify | link image | bullist numlist outdent indent | ' +
                'removeformat | help',
            content_style: 'body { font-family:Inter,Helvetica,Arial,sans-serif; font-size:16px; line-height:1.6; color:#1e293b; }',
            promotion: false,
            branding: false,
            setup: function (editor) {
                editor.on('init', function () {
                    editor.getContainer().style.transition = "border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out";
                });
            }
        });

        // Tag insertion
        document.querySelectorAll('.tag-item').forEach(tag => {
            tag.addEventListener('click', () => {
                const tagValue = tag.dataset.tag;
                const subjectField = document.getElementById('tpl-subject');

                // If subject field is focused, insert there
                if (document.activeElement === subjectField) {
                    const start = subjectField.selectionStart;
                    const end = subjectField.selectionEnd;
                    const text = subjectField.value;
                    subjectField.value = text.substring(0, start) + tagValue + text.substring(end);
                    subjectField.focus();
                } else {
                    // Otherwise insert into TinyMCE
                    tinymce.get('tpl-body').insertContent(tagValue);
                }
            });
        });

        // Auto-close alerts
        setTimeout(() => {
            const alert = document.querySelector('.alert');
            if (alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 4000);
    </script>
</body>

</html>