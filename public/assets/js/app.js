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

// Profile Update Handler
const profileForm = document.getElementById('profile-form');
if (profileForm) {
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
        }
    });

    const totalEl = document.getElementById(`total-${plural}`);
    const upEl = document.getElementById(`up-${plural}`);
    const downEl = document.getElementById(`down-${plural}`);

    if (totalEl) totalEl.innerText = total;
    if (upEl) upEl.innerText = up;
    if (downEl) downEl.innerText = down;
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

function fetchBatchResults(items) {
    fetch('api_check_batch.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items: items })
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

                        const content = `
                            <div class="small">
                                <div class="d-flex justify-content-between mb-1"><span>CPU:</span> <strong>${cpuInfo}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>RAM:</span> <strong>${ramInfo}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Disk:</span> <strong>${diskInfo}</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span>Uptime:</span> <strong>${uptimeStr}</strong></div>
                                <div class="d-flex justify-content-between"><span>Last Check:</span> <span class="text-muted">${m.last_check}</span></div>
                            </div>
                        `;

                        // Initialize or Update Popover
                        let popover = bootstrap.Popover.getInstance(card);
                        if (!popover) {
                            popover = new bootstrap.Popover(card, {
                                trigger: 'hover',
                                html: true,
                                title: `<i class="bi bi-activity me-2"></i>System Metrics`,
                                content: content,
                                placement: 'auto'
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
                            ind.innerHTML = '<i class="bi bi-info-circle-fill text-primary opacity-50"></i>';
                            card.querySelector('.monitor-card').classList.add('position-relative');
                            card.querySelector('.monitor-card').appendChild(ind);
                        }
                    }
                }
            });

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
                                    <div class="monitor-card" ${type === 'server' ? `onclick="openServerHistory(${item.id})"` : ''} style="${type === 'server' ? 'cursor: pointer;' : ''}">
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
                    if (batch.length > 0) fetchBatchResults(batch);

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
            loadMonitors().finally(() => {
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

    // Unified Fingerprint Alert Sync & Save
    const fpAlertToggle = document.getElementById('fingerprint-alert-toggle-btn');
    const modalAlertSwitch = document.getElementById('fingerprint-alerts-enabled');

    const handleAlertToggle = (e) => {
        const isChecked = e.target.checked;
        const enabled = isChecked ? '1' : '0';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        console.log('Fingerprint Alert Toggle Changed:', enabled);

        // Sync both UI instantly (programmatic check does NOT trigger another 'change' event)
        if (fpAlertToggle) fpAlertToggle.checked = isChecked;
        if (modalAlertSwitch) modalAlertSwitch.checked = isChecked;

        // Visual feedback on dashboard toggle
        const container = fpAlertToggle?.closest('.alert-box-premium');
        if (container) container.style.opacity = '0.5';

        fetch('api_save_settings.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                settings: { fingerprint_alerts_enabled: enabled },
                csrf_token: csrfToken
            })
        })
            .then(res => res.json())
            .then(data => {
                if (container) container.style.opacity = '1';
                console.log('Alert save result:', data);
                if (!data.success) console.error('Failed to save alert setting:', data.message);
            })
            .catch(err => {
                if (container) container.style.opacity = '1';
                console.error('Error saving alert setting:', err);
            });
    };

    if (fpAlertToggle) fpAlertToggle.addEventListener('change', handleAlertToggle);
    if (modalAlertSwitch) modalAlertSwitch.addEventListener('change', handleAlertToggle);
});

// Chart Instances
let historyCharts = {
    cpu: null,
    ram: null,
    disk: null,
    latency: null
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
