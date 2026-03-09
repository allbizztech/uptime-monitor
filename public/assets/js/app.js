// Dashboard State
const state = {
    selected: {
        servers: new Set(),
        databases: new Set(),
        switches: new Set(),
        aps: new Set(),
        storages: new Set(),
        cameras: new Set(),
        fingerprints: new Set()
    },
    data: {
        servers: [],
        databases: [],
        switches: [],
        aps: [],
        storages: [],
        cameras: [],
        fingerprints: []
    }
};

function formatBytes(bytes) {
    if (bytes === null || bytes === undefined || bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}



const pluralMap = {
    server: 'servers',
    db: 'databases',
    switch: 'switches',
    ap: 'aps',
    storage: 'storages',
    camera: 'cameras',
    fingerprint: 'fingerprints'
};

// Load saved filters from localStorage
function loadFilterState() {
    Object.keys(state.selected).forEach(key => {
        const saved = localStorage.getItem(`selected_${key}`);
        if (saved) {
            state.selected[key] = new Set(JSON.parse(saved));
        }
    });
}

// Save filters to localStorage
function saveFilterState() {
    Object.keys(state.selected).forEach(key => {
        localStorage.setItem(`selected_${key}`, JSON.stringify([...state.selected[key]]));
    });
}

// Order persistence
function saveMonitorOrder(type, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    const order = Array.from(container.children).map(child => {
        return parseInt(child.id.replace(`${type}-card-`, ''));
    });

    fetch('save_order.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: type, order: order })
    }).then(res => res.json()).then(data => {
        if (!data.success) console.error('Failed to save order:', data.message);
    }).catch(err => console.error('Error saving order:', err));
}

// Generic Filter Population
function populateFilter(items, type, menuId, applyFunc) {
    const menu = document.getElementById(menuId);
    if (!menu) return;

    const selectedSet = state.selected[type];
    if (selectedSet.size === 0 && items.length > 0) {
        items.forEach(i => selectedSet.add(parseInt(i.id)));
    }

    menu.innerHTML = items.map(i => `
        <div class="form-check">
            <input class="form-check-input ${type}-checkbox" type="checkbox" 
                   value="${i.id}" ${selectedSet.has(i.id) ? 'checked' : ''}>
            <label class="form-check-label">${i.name}</label>
        </div>
    `).join('');

    menu.querySelectorAll(`.${type}-checkbox`).forEach(cb => {
        cb.addEventListener('change', (e) => {
            const id = parseInt(e.target.value);
            if (e.target.checked) selectedSet.add(id);
            else selectedSet.delete(id);
            saveFilterState();
            applyFunc();
        });
    });
}

// Generic Filter Apply
function applyFilter(type) {
    const plural = pluralMap[type];
    const rows = document.querySelectorAll(`[id^="${type}-card-"]`);
    const selectedSet = state.selected[plural];
    if (!selectedSet) return;

    let up = 0, down = 0, total = 0;
    let totalSizeMb = 0;

    rows.forEach(row => {
        const id = parseInt(row.id.replace(`${type}-card-`, ''));
        const show = selectedSet.has(id);
        row.style.display = show ? '' : 'none';

        if (show) {
            total++;
            const statusCell = document.getElementById(`${type}-status-${id}`);
            if (statusCell) {
                const text = statusCell.textContent.toUpperCase();
                // Special case for DB which uses ONLINE/OFFLINE
                if (text.includes('UP') || text.includes('ONLINE')) up++;
                else if (text.includes('DOWN') || text.includes('OFFLINE')) down++;
            }

            if (type === 'db') {
                const item = state.data.databases.find(d => d.id == id);
                if (item && item.lastMetrics && item.lastMetrics.size_mb !== undefined) {
                    totalSizeMb += parseFloat(item.lastMetrics.size_mb);
                }
            }
        }
    });

    const totalEl = document.getElementById(`total-${plural}`);
    const upEl = document.getElementById(`up-${plural}`);
    const downEl = document.getElementById(`down-${plural}`);

    if (totalEl) totalEl.innerText = total;
    if (upEl) upEl.innerText = up;
    if (downEl) downEl.innerText = down;

    if (type === 'db') {
        const sizeEl = document.getElementById('total-db-size');
        if (sizeEl) {
            if (totalSizeMb >= 1024) {
                sizeEl.innerText = (totalSizeMb / 1024).toFixed(2) + ' GB';
            } else {
                sizeEl.innerText = totalSizeMb.toFixed(2) + ' MB';
            }
        }
    }
}

// Specific Apply Wrappers
const applyFuncs = {
    server: () => applyFilter('server'),
    db: () => applyFilter('db'),
    switch: () => applyFilter('switch'),
    ap: () => applyFilter('ap'),
    storage: () => applyFilter('storage'),
    camera: () => applyFilter('camera'),
    fingerprint: () => applyFilter('fingerprint')
};

function updateViewModeDropdown() {
    const viewSelector = document.getElementById('dashboard-view');
    if (!viewSelector) return;

    const visibility = JSON.parse(localStorage.getItem('menuVisibility')) || {};
    const order = JSON.parse(localStorage.getItem('menuOrder')) || Object.values(pluralMap);
    const currentValue = viewSelector.value;

    const baseOptions = [
        { value: 'servers', label: 'Servers Only', type: 'servers' },
        { value: 'databases', label: 'Databases Only', type: 'databases' },
        { value: 'switches', label: 'Switches Only', type: 'switches' },
        { value: 'aps', label: 'AP Only', type: 'aps' },
        { value: 'storages', label: 'Storage Only', type: 'storages' },
        { value: 'cameras', label: 'Camera Only', type: 'cameras' },
        { value: 'fingerprints', label: 'Fingerprint Only', type: 'fingerprints' }
    ];

    // Sort options based on saved order and filter visible items
    const sortedOptions = order
        .map(type => baseOptions.find(opt => opt.type === type))
        .filter(opt => {
            // Check if module is permitted (via injected PHP constant) AND user hasn't hidden it via menu settings
            const isPermitted = (typeof PERMITTED_MODULES !== 'undefined') ? PERMITTED_MODULES.includes(opt.type) : true;
            return opt && isPermitted && visibility[opt.type] !== false;
        });

    // Add 'Show All' at the beginning
    viewSelector.innerHTML = '<option value="all">Show All</option>' +
        sortedOptions.map(opt => `<option value="${opt.value}">${opt.label}</option>`).join('');

    // Restore value if still exists, else default to all
    if (Array.from(viewSelector.options).some(opt => opt.value === currentValue)) {
        viewSelector.value = currentValue;
    } else {
        viewSelector.value = 'all';
        applyViewMode('all');
    }
}

function reorderDashboardSections() {
    const order = JSON.parse(localStorage.getItem('menuOrder'));
    if (!order) return;

    const container = document.getElementById('dashboard-sections');
    if (!container) return;

    order.forEach(type => {
        const key = Object.keys(pluralMap).find(k => pluralMap[k] === type);
        if (key) {
            const section = document.getElementById(`${key}-section`);
            if (section) container.appendChild(section);
        }
    });
}

// Management Menu Logic
function initManagementMenu() {
    const menu = document.getElementById('management-menu');
    if (!menu) return;

    // Load Title
    const savedTitle = localStorage.getItem('dashboardTitle');
    const titleText = document.getElementById('dashboard-title-text');
    const titleInput = document.getElementById('dashboard-title-input');
    if (savedTitle) {
        if (titleText) titleText.innerText = savedTitle;
        if (titleInput) titleInput.value = savedTitle;
    }

    // Load Visibility
    const visibility = JSON.parse(localStorage.getItem('menuVisibility')) || {};
    Object.keys(pluralMap).forEach(key => {
        const type = pluralMap[key];
        const item = menu.querySelector(`[data-type="${type}"]`);
        const checkbox = document.getElementById(`toggle-${type}`);
        const sectionId = `${key}-section`;
        const section = document.getElementById(sectionId);

        const isVisible = visibility[type] !== false;
        if (item) item.style.display = isVisible ? '' : 'none';
        if (checkbox) checkbox.checked = isVisible;
        if (section && !isVisible) section.style.display = 'none';
    });

    updateViewModeDropdown();

    // Load Order
    const order = JSON.parse(localStorage.getItem('menuOrder'));
    if (order) {
        order.forEach(type => {
            const item = menu.querySelector(`[data-type="${type}"]`);
            if (item) menu.appendChild(item);
        });
    }
    reorderDashboardSections();

    // Initialize Sortable
    new Sortable(menu, {
        animation: 150,
        ghostClass: 'sortable-ghost-menu',
        onEnd: () => {
            const newOrder = Array.from(menu.children).map(c => c.dataset.type);
            localStorage.setItem('menuOrder', JSON.stringify(newOrder));
            reorderDashboardSections();
            updateViewModeDropdown();
        }
    });

    // Save Settings
    const saveBtn = document.getElementById('save-menu-settings');
    if (saveBtn) {
        saveBtn.addEventListener('click', () => {
            // Save Title (Dashboard Local Title)
            if (titleInput && titleText) {
                const newTitle = titleInput.value.trim() || 'Monitoring Dashboard';
                localStorage.setItem('dashboardTitle', newTitle);
                titleText.innerText = newTitle;
            }

            // Save Global Settings (Admin Only) via AJAX
            const systemNameInput = document.getElementById('system-name-input');
            const googleEnabled = document.getElementById('google-auth-enabled');
            const googleId = document.getElementById('google-client-id');
            const googleSecret = document.getElementById('google-client-secret');

            // New Alert Settings
            const fpAlertEnabled = document.getElementById('fingerprint-alerts-enabled');
            const alertEmail = document.getElementById('alert-email-recipient');
            const smtpHost = document.getElementById('smtp-host');
            const smtpPort = document.getElementById('smtp-port');
            const smtpUser = document.getElementById('smtp-user');
            const smtpPass = document.getElementById('smtp-pass');

            if (systemNameInput) {
                const settingsData = {
                    system_name: systemNameInput.value.trim(),
                };

                if (googleEnabled) {
                    settingsData.google_auth_enabled = googleEnabled.checked ? '1' : '0';
                    settingsData.google_client_id = googleId.value.trim();
                    settingsData.google_client_secret = googleSecret.value.trim();
                }

                if (fpAlertEnabled) {
                    // Note: alerts enabled is now handled by individual change events
                    // But we still save other fields here
                    const emailValue = alertEmail.value.trim();
                    if (emailValue) {
                        settingsData.alert_email_recipient = emailValue;
                    }

                    const senderEmail = document.getElementById('alert-email-sender');
                    const senderName = document.getElementById('alert-email-sender-name');
                    if (senderEmail) {
                        settingsData.alert_email_sender = senderEmail.value.trim();
                    }
                    if (senderName) {
                        settingsData.alert_email_sender_name = senderName.value.trim();
                    }

                    const tmceKey = document.getElementById('tinymce-api-key');
                    settingsData.smtp_host = smtpHost.value.trim();
                    settingsData.smtp_port = smtpPort.value.trim();
                    settingsData.smtp_user = smtpUser.value.trim();
                    settingsData.smtp_pass = smtpPass.value.trim();
                    settingsData.tinymce_api_key = tmceKey.value.trim();
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                fetch('api_save_settings.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        settings: settingsData,
                        csrf_token: csrfToken
                    })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // Update dynamic elements if needed
                        } else {
                            console.error('Failed to save settings:', data.message);
                        }
                    })
                    .catch(err => console.error('Error saving settings:', err));
            }

            const newVisibility = {};
            document.querySelectorAll('#visibility-controls input').forEach(cb => {
                const type = cb.dataset.type;
                const isChecked = cb.checked;
                newVisibility[type] = isChecked;

                const item = menu.querySelector(`[data-type="${type}"]`);
                if (item) item.style.display = isChecked ? '' : 'none';

                // Find section prefix from pluralMap
                const prefix = Object.keys(pluralMap).find(k => pluralMap[k] === type);
                if (prefix) {
                    const sectionId = `${prefix}-section`;
                    const section = document.getElementById(sectionId);
                    if (section) {
                        const viewMode = document.getElementById('dashboard-view').value;
                        if (isChecked) {
                            if (viewMode === 'all' || viewMode === type) {
                                section.style.display = 'block';
                            }
                        } else {
                            section.style.display = 'none';
                        }
                    }
                }
            });
            localStorage.setItem('menuVisibility', JSON.stringify(newVisibility));
            updateViewModeDropdown();

            // Close modal
            const modalEl = document.getElementById('menuSettingsModal');
            let modal = bootstrap.Modal.getInstance(modalEl);
            if (!modal) modal = new bootstrap.Modal(modalEl);
            modal.hide();
        });
    }
}

const itemTimers = {};
let globalCheckInterval = null;

function stopGlobalChecks() {
    if (globalCheckInterval) clearInterval(globalCheckInterval);
}

function startGlobalChecks() {
    stopGlobalChecks();
    // Run every 5 seconds to catch all intervals
    globalCheckInterval = setInterval(processBatchChecks, 5000);
}

function processBatchChecks() {
    const itemsToCheck = [];
    const sectionCollapsedStates = JSON.parse(localStorage.getItem('sectionCollapsedStates')) || {};
    const visibility = JSON.parse(localStorage.getItem('menuVisibility')) || {};
    const currentViewMode = document.getElementById('dashboard-view')?.value || 'all';

    Object.keys(pluralMap).forEach(key => {
        const type = pluralMap[key];
        const items = state.data[type];
        const isMenuVisible = visibility[type] !== false;
        const isSectionCollapsed = sectionCollapsedStates[`result-${type}`] === true;
        const isViewModeVisible = currentViewMode === 'all' || currentViewMode === type;

        // Smart Pinging: Only check if visible and not collapsed
        if (isMenuVisible && isViewModeVisible && !isSectionCollapsed) {
            items.forEach(item => {
                const iv = parseInt(item.check_interval);
                if (iv <= 0) return;

                // Check if it's time to check based on interval
                const lastCheck = item.lastCheckTime || 0;
                const now = Date.now();
                if (now - lastCheck >= (iv * 1000) - 500) { // 500ms buffer
                    itemsToCheck.push({ id: item.id, type: key });
                    item.lastCheckTime = now;
                }
            });
        }
    });

    if (itemsToCheck.length > 0) {
        // Limit batch size to 10 for better concurrency
        for (let i = 0; i < itemsToCheck.length; i += 10) {
            const batch = itemsToCheck.slice(i, i + 10);
            fetchBatchResults(batch);
        }
    }
}

function fetchBatchResults(items, live = false) {
    fetch('api_check_batch.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items: items, live: live })
    })
        .then(res => res.json())
        .then(results => {
            results.forEach(res => {
                const cardId = `${res.type}-card-${res.id}`;
                const statusCell = document.getElementById(`${res.type}-status-${res.id}`);
                const timeCell = document.getElementById(`${res.type}-time-${res.id}`);

                if (statusCell) {
                    statusCell.innerHTML = `<span class="status-dot bg-${res.color}"></span><span class="status-text">${res.status}</span>`;
                }
                if (timeCell) timeCell.innerText = `${res.time} ms`;

                // Handle Metrics Popover for Servers
                if (res.type === 'server' && res.metrics) {
                    const card = document.getElementById(cardId);
                    if (card) {
                        const m = res.metrics;
                        const diskInfo = (m.disk !== null) ? `${m.disk}%` : 'N/A';
                        const cpuInfo = (m.cpu !== null) ? `${m.cpu}%` : 'N/A';
                        const ramInfo = (m.ram !== null) ? `${m.ram}%` : 'N/A';

                        // Format Uptime
                        let uptimeStr = 'N/A';
                        if (m.uptime) {
                            const ticks = parseInt(m.uptime); // 1/100s
                            const seconds = Math.floor(ticks / 100);
                            const d = Math.floor(seconds / (3600 * 24));
                            const h = Math.floor(seconds % (3600 * 24) / 3600);
                            const min = Math.floor(seconds % 3600 / 60);
                            uptimeStr = `${d}d ${h}h ${min}m`;
                        }

                        const ramPct = (m.ram !== null) ? parseFloat(m.ram) : 0;
                        const diskPct = (m.disk !== null) ? parseFloat(m.disk) : 0;

                        const getBarColor = (pct) => {
                            if (pct >= 90) return 'bg-danger';
                            if (pct >= 75) return 'bg-warning';
                            return 'bg-success';
                        };

                        let absRamHtml = '';
                        let absDiskHtml = '';

                        if (m.ram_total && m.disk_total) {
                            absRamHtml = `
                                <div class="mt-2 text-start">
                                    <div class="mb-1" style="font-size: 0.70rem;">
                                        <strong>RAM:</strong> ${formatBytes(m.ram_used)} / ${formatBytes(m.ram_total)} (${ramPct}%)
                                    </div>
                                    <div class="progress" style="height: 5px; background-color: rgba(0,0,0,0.1);">
                                        <div class="progress-bar ${getBarColor(ramPct)}" role="progressbar" style="width: ${ramPct}%" aria-valuenow="${ramPct}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            `;

                            absDiskHtml = `
                                <div class="mt-2 mb-2 text-start">
                                    <div class="mb-1" style="font-size: 0.70rem;">
                                        <strong>Disk:</strong> ${formatBytes(m.disk_used)} / ${formatBytes(m.disk_total)} (${diskPct}%)
                                    </div>
                                    <div class="progress" style="height: 5px; background-color: rgba(0,0,0,0.1);">
                                        <div class="progress-bar ${getBarColor(diskPct)}" role="progressbar" style="width: ${diskPct}%" aria-valuenow="${diskPct}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            `;
                        } else {
                            // Fallback if no absolute sizes available
                            absRamHtml = `<div class="d-flex justify-content-between mb-0"><span>RAM:</span> <strong>${ramInfo}</strong></div>`;
                            absDiskHtml = `<div class="d-flex justify-content-between mb-0"><span>Disk:</span> <strong>${diskInfo}</strong></div>`;
                        }

                        const content = `
                            <div class="small">
                                <div class="d-flex justify-content-between mb-1"><span>CPU:</span> <strong>${cpuInfo}</strong></div>
                                ${absRamHtml}
                                ${absDiskHtml}
                                <div class="d-flex justify-content-between mb-1 mt-2"><span>Uptime:</span> <strong>${uptimeStr}</strong></div>
                                <div class="d-flex justify-content-between"><span>Last Check:</span> <span class="text-muted">${m.last_check}</span></div>
                            </div>
                        `;

                        updatePopover(card, `<i class="bi bi-activity me-2"></i>System Metrics`, content);
                    }
                }

                // Handle Metrics Popover for Databases
                if (res.type === 'db' && res.metrics) {
                    const card = document.getElementById(cardId);
                    if (card) {
                        const m = res.metrics;
                        // Store metrics in state for aggregation
                        const dbItem = state.data.databases.find(d => d.id == res.id);
                        if (dbItem) dbItem.lastMetrics = m;

                        const sizeInfo = (m.size_mb !== undefined) ? (m.size_mb >= 1024 ? (m.size_mb / 1024).toFixed(2) + ' GB' : m.size_mb + ' MB') : 'N/A';
                        const content = `
                            <div class="small">
                                <div class="d-flex justify-content-between mb-1"><span>MySQL Version:</span> <strong>${m.version}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Active Connections:</span> <strong>${m.connections}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Database Size:</span> <strong>${sizeInfo}</strong></div>
                                <div class="d-flex justify-content-between"><span>Status:</span> <strong class="text-success">Healthy</strong></div>
                            </div>
                        `;
                        updatePopover(card, `<i class="bi bi-database me-2"></i>Database Metrics`, content);
                    }
                }
            });

            function updatePopover(card, title, content) {
                let popover = bootstrap.Popover.getInstance(card);
                if (!popover) {
                    popover = new bootstrap.Popover(card, {
                        trigger: 'hover',
                        html: true,
                        title: title,
                        content: content,
                        placement: 'auto',
                        delay: { "show": 200, "hide": 100 } // Slight delay for premium feel
                    });
                } else {
                    popover.setContent({
                        '.popover-body': content
                    });
                }

                // Add visual indicator that metrics are available
                if (!card.querySelector('.metrics-indicator')) {
                    const ind = document.createElement('div');
                    ind.className = 'metrics-indicator position-absolute top-0 end-0 p-2';
                    ind.innerHTML = '<i class="bi bi-info-circle-fill text-primary"></i>'; // Removed opacity-50 for more "vibrance"
                    const monitorCard = card.querySelector('.monitor-card');
                    if (monitorCard) {
                        monitorCard.classList.add('position-relative');
                        monitorCard.appendChild(ind);
                    }
                }
            }

            // Update summary counts
            Object.keys(pluralMap).forEach(key => applyFuncs[key]());
        })
        .catch(err => console.error("Batch check failed:", err));
}

function loadMonitors() {
    return fetch("api_monitors.php")
        .then(res => res.json())
        .then(data => {
            // Clear existing timers when loading fresh list
            for (const key in itemTimers) {
                clearInterval(itemTimers[key]);
                delete itemTimers[key];
            }

            Object.keys(pluralMap).forEach(type => {
                const plural = pluralMap[type];
                if (data[plural]) {
                    state.data[plural] = data[plural];
                    populateFilter(data[plural], plural, `${type}-filter-menu`, applyFuncs[type]);

                    const resId = `result-${plural}`;
                    const container = document.getElementById(resId);
                    if (container) {
                        container.innerHTML = data[plural].map(item => {
                            const iv = parseInt(item.check_interval);
                            const ivText = iv === 0 ? 'Off' : (iv < 60 ? iv + 's' : (iv < 3600 ? (iv / 60) + 'm' : (iv / 3600) + 'h'));
                            return `
                                <div class="col-xxl-1-5 col-xl-2 col-lg-3 col-md-4 col-6 mb-3" id="${type}-card-${item.id}">
                                    <div class="monitor-card" ${type === 'server' ? `onclick="openServerHistory(${item.id})"` : (type === 'db' ? `onclick="openDbAnalytics(${item.id}, '${item.name}')"` : '')} style="${(type === 'server' || type === 'db') ? 'cursor: pointer;' : ''}">
                                        <div class="card-title" title="${item.name}">${item.name}</div>
                                        <div class="card-subtitle">
                                            ${type === 'db' ? `${item.host} | ${item.dbname}` : item.host}
                                            <span class="badge bg-light text-muted fw-normal ms-1" style="font-size: 0.65rem;">${ivText}</span>
                                        </div>
                                        <div class="status-indicator" id="${type}-status-${item.id}">
                                            <span class="status-dot bg-secondary"></span>
                                            <span class="status-text">Checking...</span>
                                        </div>
                                        <div class="response-time">
                                            <i class="bi bi-clock"></i>
                                            <span id="${type}-time-${item.id}">-</span>
                                        </div>
                                    </div>
                                </div>
                            `}).join('');
                    }
                    applyFuncs[type]();

                    // Initial check
                    const batch = data[plural].map(item => ({ id: item.id, type: type }));
                    if (batch.length > 0) fetchBatchResults(batch, true); // Initial load is live

                    if (container) {
                        new Sortable(container, {
                            animation: 150, ghostClass: 'sortable-ghost',
                            onEnd: () => saveMonitorOrder(type, resId)
                        });
                    }
                }
            });
            startGlobalChecks();
        }).catch(err => console.error("Failed to load monitors:", err));
}

function checkItem(type, id, onResult) {
    // Legacy support or manual individual check
    fetchBatchResults([{ id: id, type: type }]);
}

function applyViewMode(mode) {
    const visibility = JSON.parse(localStorage.getItem('menuVisibility')) || {};

    Object.keys(pluralMap).forEach(s => {
        const type = pluralMap[s];
        const isMenuVisible = visibility[type] !== false;
        const el = document.getElementById(`${s}-section`);

        if (el) {
            let show = isMenuVisible && (mode === 'all' || mode === type);
            el.style.display = show ? 'block' : 'none';
        }
    });
}

function initSectionToggles() {
    const states = JSON.parse(localStorage.getItem('sectionCollapsedStates')) || {};

    document.querySelectorAll('.section-toggle').forEach(btn => {
        const targetId = btn.dataset.target;
        const targetEl = document.getElementById(targetId);
        if (!targetEl) return;

        // Apply initial state
        if (states[targetId]) {
            targetEl.style.display = 'none';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.remove('bi-chevron-up');
                icon.classList.add('bi-chevron-down');
            }
        }

        btn.addEventListener('click', () => {
            const isCurrentlyHidden = targetEl.style.display === 'none';
            const willBeHidden = !isCurrentlyHidden;

            targetEl.style.display = willBeHidden ? 'none' : '';

            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-chevron-up', !willBeHidden);
                icon.classList.toggle('bi-chevron-down', willBeHidden);
            }

            // Save state
            states[targetId] = willBeHidden;
            localStorage.setItem('sectionCollapsedStates', JSON.stringify(states));
        });
    });
}

function initHeaderToggle() {
    const btn = document.getElementById('toggle-header-controls');
    const controls = document.getElementById('dashboard-header-controls');
    if (!btn || !controls) return;

    const savedState = localStorage.getItem('headerControlsVisible');

    // Initial State (default visible if not set)
    if (savedState === 'false') {
        controls.classList.add('d-none');
        btn.querySelector('i').classList.remove('bi-eye-fill');
        btn.querySelector('i').classList.add('bi-eye-slash-fill');
    }

    btn.addEventListener('click', () => {
        const isHidden = controls.classList.toggle('d-none');
        localStorage.setItem('headerControlsVisible', !isHidden);

        const icon = btn.querySelector('i');
        if (icon) {
            icon.classList.toggle('bi-eye-fill', !isHidden);
            icon.classList.toggle('bi-eye-slash-fill', isHidden);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    loadFilterState();
    loadMonitors();
    initManagementMenu();
    initSectionToggles();
    initHeaderToggle();

    // Profile Update Handler
    const profileForm = document.getElementById('profile-form');
    if (profileForm) {
        console.log('Profile form found and listener attached');
        profileForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const username = document.getElementById('profile-username').value.trim();
            const email = document.getElementById('profile-email').value.trim();
            const password = document.getElementById('profile-password').value;
            const msgDiv = document.getElementById('profile-msg');
            const saveBtn = profileForm.querySelector('button[type="submit"]');

            msgDiv.className = 'alert alert-info py-2 small';
            msgDiv.innerText = 'Saving...';
            msgDiv.classList.remove('d-none');
            saveBtn.disabled = true;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            fetch('api_update_profile.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    username,
                    email,
                    password,
                    csrf_token: csrfToken
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        msgDiv.className = 'alert alert-success py-2 small';
                        msgDiv.innerText = 'Profile updated! Refreshing...';
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        msgDiv.className = 'alert alert-danger py-2 small';
                        msgDiv.innerText = data.message || 'Update failed';
                        saveBtn.disabled = false;
                    }
                })
                .catch(err => {
                    msgDiv.className = 'alert alert-danger py-2 small';
                    msgDiv.innerText = 'Error saving profile';
                    saveBtn.disabled = false;
                    console.error(err);
                });
        });
    }

    // Explicit Profile Modal Trigger (Backup)
    const profileBtn = document.querySelector('[data-bs-target="#profileModal"]');
    if (profileBtn) {
        console.log('Profile button found');
        profileBtn.addEventListener('click', (e) => {
            console.log('Profile button clicked');
            const targetModal = document.getElementById('profileModal');
            if (targetModal) {
                const modal = bootstrap.Modal.getOrCreateInstance(targetModal);
                modal.show();
            } else {
                console.error('Profile modal element not found');
            }
        });
    }

    const viewSelector = document.getElementById('dashboard-view');
    if (viewSelector) {
        const savedView = localStorage.getItem('dashboardView') || 'all';
        viewSelector.value = savedView;
        applyViewMode(savedView);
        viewSelector.addEventListener('change', (e) => {
            localStorage.setItem('dashboardView', e.target.value);
            applyViewMode(e.target.value);
        });
    }

    const refreshIcon = document.getElementById('refresh-icon');
    if (refreshIcon) {
        refreshIcon.style.cursor = 'pointer';
        refreshIcon.addEventListener('click', () => {
            refreshIcon.classList.add('spin');
            // Re-fetch monitor list and do a LIVE check for all
            fetch("api_monitors.php")
                .then(res => res.json())
                .then(data => {
                    Object.keys(pluralMap).forEach(type => {
                        const plural = pluralMap[type];
                        if (data[plural]) {
                            const batch = data[plural].map(item => ({ id: item.id, type: type }));
                            if (batch.length > 0) fetchBatchResults(batch, true); // Explicitly LIVE
                        }
                    });
                })
                .finally(() => {
                    setTimeout(() => refreshIcon.classList.remove('spin'), 1000);
                });
        });
    }

    const setupFilterBtns = (type) => {
        const plural = pluralMap[type];
        const sel = document.getElementById(`select-all-${plural}`);
        const desel = document.getElementById(`deselect-all-${plural}`);

        if (sel) {
            sel.addEventListener('click', () => {
                state.data[plural].forEach(item => state.selected[plural].add(parseInt(item.id)));
                document.querySelectorAll(`.${plural}-checkbox`).forEach(cb => cb.checked = true);
                saveFilterState();
                applyFuncs[type]();
            });
        }

        if (desel) {
            desel.addEventListener('click', () => {
                state.selected[plural].clear();
                document.querySelectorAll(`.${plural}-checkbox`).forEach(cb => cb.checked = false);
                saveFilterState();
                applyFuncs[type]();
            });
        }
    };

    Object.keys(pluralMap).forEach(setupFilterBtns);

    // Unified Alert Sync & Save Function
    const setupAlertToggle = (type, settingKey, dashboardId, modalId) => {
        const dashboardToggle = document.getElementById(dashboardId);
        const modalToggle = document.getElementById(modalId);

        const handleToggle = (e) => {
            const isChecked = e.target.checked;
            const enabled = isChecked ? '1' : '0';
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            console.log(`${type} Alert Toggle Changed:`, enabled);

            // Sync both UI elements
            if (dashboardToggle) dashboardToggle.checked = isChecked;
            if (modalToggle) modalToggle.checked = isChecked;

            // Visual feedback
            const container = dashboardToggle?.closest('.alert-box-premium');
            if (container) container.style.opacity = '0.5';

            fetch('api_save_settings.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    settings: { [settingKey]: enabled },
                    csrf_token: csrfToken
                })
            })
                .then(res => res.json())
                .then(data => {
                    if (container) container.style.opacity = '1';
                    if (!data.success) console.error(`Failed to save ${type} alert setting:`, data.message);
                })
                .catch(err => {
                    if (container) container.style.opacity = '1';
                    console.error(`Error saving ${type} alert setting:`, err);
                });
        };

        if (dashboardToggle) dashboardToggle.addEventListener('change', handleToggle);
        if (modalToggle) modalToggle.addEventListener('change', handleToggle);
    };

    // Initialize all alert toggles
    setupAlertToggle('Fingerprint', 'fingerprint_alerts_enabled', 'fingerprint-alert-toggle-btn', 'fingerprint-alerts-enabled');
    setupAlertToggle('Server', 'server_alerts_enabled', 'server-alert-toggle-btn', 'server-alerts-enabled');
    setupAlertToggle('Database', 'db_alerts_enabled', 'db-alert-toggle-btn', 'db-alerts-enabled');
    setupAlertToggle('Switch', 'switch_alerts_enabled', 'switch-alert-toggle-btn', 'switch-alerts-enabled');
    setupAlertToggle('AP', 'ap_alerts_enabled', 'ap-alert-toggle-btn', 'ap-alerts-enabled');
    setupAlertToggle('Storage', 'storage_alerts_enabled', 'storage-alert-toggle-btn', 'storage-alerts-enabled');
    setupAlertToggle('Camera', 'camera_alerts_enabled', 'camera-alert-toggle-btn', 'camera-alerts-enabled');
});

// Chart Instances
let historyCharts = {
    cpu: null,
    ram: null,
    disk: null,
    latency: null
};

// DB Analytics Chart Instances
let dbAnalyticsCharts = {
    topTables: null,
    sizeHistory: null
};

window.openDbAnalytics = function (dbId, dbName) {
    // Set modal header
    const title = document.getElementById('dbAnalyticsTitle');
    const subtitle = document.getElementById('dbAnalyticsSubtitle');
    const body = document.getElementById('dbAnalyticsBody');

    if (title) title.textContent = `${dbName} — Analytics`;
    if (subtitle) subtitle.textContent = 'Loading...';

    // Show loading spinner
    if (body) {
        body.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="text-muted mt-3">Fetching analytics data...</p>
            </div>
        `;
    }

    // Open modal
    const modalEl = document.getElementById('dbAnalyticsModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();

    // Destroy existing charts
    if (dbAnalyticsCharts.topTables) { dbAnalyticsCharts.topTables.destroy(); dbAnalyticsCharts.topTables = null; }
    if (dbAnalyticsCharts.sizeHistory) { dbAnalyticsCharts.sizeHistory.destroy(); dbAnalyticsCharts.sizeHistory = null; }

    // Fetch analytics
    fetch(`api_db_analytics.php?database_id=${dbId}`)
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                if (body) body.innerHTML = `<div class="alert alert-danger m-4"><i class="bi bi-exclamation-triangle me-2"></i>${data.error}</div>`;
                if (subtitle) subtitle.textContent = 'Error loading data';
                return;
            }

            if (subtitle) subtitle.textContent = `Host: ${data.database_name || dbName}`;

            // Build growth badge
            const growth = data.growth;
            let growthHtml = '<span class="text-muted small">Insufficient data</span>';
            if (growth && growth.period !== 'Insufficient data') {
                const pct = growth.percent;
                const color = pct > 5 ? 'danger' : (pct > 0 ? 'warning' : 'success');
                const arrow = pct > 0 ? '↑' : (pct < 0 ? '↓' : '→');
                growthHtml = `<span class="badge bg-${color} fs-6">${arrow} ${pct}%</span>
                    <span class="text-muted small ms-2">+${growth.mb_change} MB over ${growth.period}</span>`;
            }

            // Build forecast badge
            const forecast = data.forecast;
            let forecastColor = 'success';
            let forecastIcon = 'bi-check-circle-fill';
            if (forecast) {
                if (forecast.message && forecast.message.startsWith('CRITICAL')) { forecastColor = 'danger'; forecastIcon = 'bi-exclamation-octagon-fill'; }
                else if (forecast.message && forecast.message.startsWith('WARNING')) { forecastColor = 'warning'; forecastIcon = 'bi-exclamation-triangle-fill'; }
            }
            const forecastMsg = forecast ? forecast.message : 'Insufficient data for forecast';
            const avgMbDay = forecast ? (forecast.daily_growth_mb || 0).toFixed(2) : '0';
            const currentSizeMb = forecast ? (forecast.current_size_mb || 0) : 0;
            const currentSizeStr = currentSizeMb >= 1024 ? (currentSizeMb / 1024).toFixed(2) + ' GB' : currentSizeMb + ' MB';

            // Slow queries table
            let slowQueriesHtml = '<p class="text-muted text-center py-3 small">No slow query data available.</p>';
            if (data.slow_queries && data.slow_queries.length > 0) {
                slowQueriesHtml = `
                    <div class="table-responsive" style="max-height: 280px; overflow-y: auto;">
                        <table class="table table-sm table-hover small mb-0">
                            <thead class="table-dark sticky-top">
                                <tr>
                                    <th style="min-width:200px;">Query</th>
                                    <th class="text-end">Avg (ms)</th>
                                    <th class="text-end">Max (ms)</th>
                                    <th class="text-end">Exec #</th>
                                    <th class="text-end">Rows Exam.</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.slow_queries.map(q => `
                                    <tr>
                                        <td class="text-truncate" style="max-width:260px;" title="${q.query}">${q.query}</td>
                                        <td class="text-end fw-bold text-${q.avg_ms > 1000 ? 'danger' : (q.avg_ms > 200 ? 'warning' : 'success')}">${q.avg_ms}</td>
                                        <td class="text-end">${q.max_ms}</td>
                                        <td class="text-end">${q.exec_count}</td>
                                        <td class="text-end">${q.rows_examined?.toLocaleString() ?? '-'}</td>
                                    </tr>`).join('')}
                            </tbody>
                        </table>
                    </div>`;
            }

            // Render full modal body
            if (body) {
                body.innerHTML = `
                    <!-- Summary KPI Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; border-radius:0.75rem;">
                                <div class="card-body p-3 d-flex align-items-center gap-3">
                                    <i class="bi bi-arrow-up-right-circle-fill fs-2 opacity-75"></i>
                                    <div>
                                        <div class="small opacity-75 fw-semibold text-uppercase">Weekly Growth</div>
                                        <div>${growthHtml}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg,#0ea5e9,#38bdf8); color:#fff; border-radius:0.75rem;">
                                <div class="card-body p-3 d-flex align-items-center gap-3">
                                    <i class="bi bi-check-circle-fill fs-2 opacity-75"></i>
                                    <div>
                                        <div class="small opacity-75 fw-semibold text-uppercase">Forecast</div>
                                        <div class="small fw-bold">${forecastMsg}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg,#14b8a6,#06b6d4); color:#fff; border-radius:0.75rem;">
                                <div class="card-body p-3 d-flex align-items-center gap-3">
                                    <i class="bi bi-hdd-fill fs-2 opacity-75"></i>
                                    <div>
                                        <div class="small opacity-75 fw-semibold text-uppercase">Total DB Size</div>
                                        <div class="fs-5 fw-bold">${currentSizeStr}</div>
                                        <div class="small opacity-75">${avgMbDay} MB/day avg</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Charts Row -->
                    <div class="row g-3 mb-4">
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm" style="border-radius:0.75rem;">
                                <div class="card-header border-0 fw-bold small text-uppercase" style="background:linear-gradient(90deg,#4f46e5,#7c3aed); color:#fff; border-radius:0.75rem 0.75rem 0 0;">
                                    <i class="bi bi-bar-chart-fill me-2"></i>Top 10 Tables by Size
                                </div>
                                <div class="card-body p-3" style="height:260px;">
                                    <canvas id="dbTopTablesChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm" style="border-radius:0.75rem;">
                                <div class="card-header border-0 fw-bold small text-uppercase" style="background:linear-gradient(90deg,#0284c7,#0ea5e9); color:#fff; border-radius:0.75rem 0.75rem 0 0;">
                                    <i class="bi bi-graph-up me-2"></i>Size History (90 Days)
                                </div>
                                <div class="card-body p-3" style="height:260px;">
                                    <canvas id="dbSizeHistoryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Slow Queries -->
                    <div class="card border-0 shadow-sm" style="border-radius:0.75rem; overflow:hidden;">
                        <div class="card-header border-0 fw-bold small text-uppercase" style="background:linear-gradient(90deg,#dc2626,#f97316); color:#fff;">
                            <i class="bi bi-lightning-fill me-2"></i>Top 10 Slow Queries
                        </div>
                        <div class="card-body p-0">
                            ${slowQueriesHtml}
                        </div>
                    </div>
                `;

                // Render Top Tables Chart
                const topTablesCtx = document.getElementById('dbTopTablesChart')?.getContext('2d');
                if (topTablesCtx && data.top_tables && data.top_tables.length > 0) {
                    dbAnalyticsCharts.topTables = new Chart(topTablesCtx, {
                        type: 'bar',
                        data: {
                            labels: data.top_tables.map(t => t.table.length > 18 ? t.table.substring(0, 17) + '…' : t.table),
                            datasets: [{
                                label: 'Size (MB)',
                                data: data.top_tables.map(t => t.size_mb),
                                backgroundColor: 'rgba(99,102,241,0.7)',
                                borderColor: 'rgba(99,102,241,1)',
                                borderWidth: 1,
                                borderRadius: 4
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: { callbacks: { label: ctx => ` ${ctx.raw} MB` } }
                            },
                            scales: {
                                x: { beginAtZero: true, ticks: { font: { size: 9 } }, grid: { color: 'rgba(0,0,0,0.05)' } },
                                y: { ticks: { font: { size: 9 } }, grid: { display: false } }
                            },
                            layout: { padding: { right: 10 } }
                        }
                    });
                }

                // Render Size History Chart
                const histCtx = document.getElementById('dbSizeHistoryChart')?.getContext('2d');
                if (histCtx && data.history && data.history.length > 0) {
                    dbAnalyticsCharts.sizeHistory = new Chart(histCtx, {
                        type: 'line',
                        data: {
                            labels: data.history.map(h => h.recorded_at),
                            datasets: [{
                                label: 'Size (MB)',
                                data: data.history.map(h => parseFloat(h.total_size_mb)),
                                borderColor: 'rgba(14,165,233,1)',
                                backgroundColor: 'rgba(14,165,233,0.12)',
                                fill: true,
                                tension: 0.4,
                                pointRadius: 3,
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: { callbacks: { label: ctx => ` ${ctx.raw} MB` } }
                            },
                            scales: {
                                x: { ticks: { maxTicksLimit: 6, font: { size: 9 }, maxRotation: 0 }, grid: { display: false } },
                                y: { beginAtZero: false, ticks: { font: { size: 9 } } }
                            },
                            layout: { padding: 5 }
                        }
                    });
                }
            }
        })
        .catch(err => {
            console.error('DB Analytics error:', err);
            if (body) body.innerHTML = `<div class="alert alert-danger m-4"><i class="bi bi-exclamation-triangle me-2"></i>Failed to load analytics data.</div>`;
            if (subtitle) subtitle.textContent = 'Error';
        });
};

window.openServerHistory = function (serverId) {
    const server = state.data.servers.find(s => parseInt(s.id) === parseInt(serverId));
    if (!server) return;

    document.getElementById('history-server-name').innerText = server.name;
    const modal = new bootstrap.Modal(document.getElementById('historyModal'));
    modal.show();

    fetch(`api_metrics_history.php?server_id=${serverId}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            renderHistoryCharts(data);
        });
};

function renderHistoryCharts(data) {
    const labels = data.map(m => new Date(m.time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));

    const chartConfigs = {
        cpu: { label: 'CPU (%)', color: 'rgb(255, 99, 132)', data: data.map(m => m.cpu) },
        ram: { label: 'RAM (%)', color: 'rgb(54, 162, 235)', data: data.map(m => m.ram) },
        disk: { label: 'Disk (%)', color: 'rgb(75, 192, 192)', data: data.map(m => m.disk) },
        latency: { label: 'Ping (ms)', color: 'rgb(255, 159, 64)', data: data.map(m => m.latency) }
    };

    Object.keys(chartConfigs).forEach(key => {
        const config = chartConfigs[key];
        const ctx = document.getElementById(`chart-${key}`).getContext('2d');

        if (historyCharts[key]) {
            historyCharts[key].destroy();
        }

        historyCharts[key] = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: config.label,
                    data: config.data,
                    borderColor: config.color,
                    backgroundColor: config.color.replace('rgb', 'rgba').replace(')', ', 0.1)'),
                    fill: true,
                    tension: 0.4,
                    pointRadius: 1,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true, position: 'top', align: 'end', labels: { boxWidth: 10, font: { size: 10 } } },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 6, font: { size: 9 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { font: { size: 9 } } }
                },
                layout: { padding: 5 }
            }
        });
    });
}
