(() => {
    const configEl = document.getElementById('offline-sync-config');
    if (!configEl) {
        return;
    }

    const userId = configEl.dataset.userId;
    const hasTasksAccess = configEl.dataset.hasTasks === '1';
    const snapshotUrl = configEl.dataset.snapshotUrl;
    const syncUrl = configEl.dataset.syncUrl;

    if (!userId || !hasTasksAccess) {
        return;
    }

    const QUEUE_KEY = `yans_offline_queue_${userId}`;
    const MODE_KEY = `yans_offline_mode_${userId}`;

    let isSyncing = false;
    let syncTimer = null;

    function getQueue() {
        try {
            const raw = localStorage.getItem(QUEUE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch {
            return [];
        }
    }

    function saveQueue(queue) {
        localStorage.setItem(QUEUE_KEY, JSON.stringify(queue));
        renderBanner();
        applyPendingQueueToDom();
    }

    function isManualOffline() {
        return localStorage.getItem(MODE_KEY) === '1';
    }

    function setManualOffline(enabled) {
        localStorage.setItem(MODE_KEY, enabled ? '1' : '0');
        renderBanner();
        if (!enabled && navigator.onLine) {
            syncPendingQueue();
        }
    }

    function isEffectivelyOffline() {
        return !navigator.onLine || isManualOffline();
    }

    function generateOpId() {
        return `op_${Date.now()}_${Math.random().toString(36).slice(2, 9)}`;
    }

    function enqueueOperation(type, targetKey, summary, payload) {
        const queue = getQueue();
        // Ganti operasi sebelumnya untuk target yang sama agar antrean tetap ringkas dan selalu memuat data terbaru
        const filtered = queue.filter((op) => !(op.type === type && op.target_key === targetKey));
        filtered.push({
            client_op_id: generateOpId(),
            type,
            target_key: targetKey,
            summary,
            queued_at: new Date().toISOString(),
            payload,
        });
        saveQueue(filtered);
    }

    function showToast(message, variant = 'amber') {
        const container = document.getElementById('offline-toast-container');
        if (!container) {
            return;
        }

        const styles =
            variant === 'emerald'
                ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                : variant === 'red'
                  ? 'bg-red-50 border-red-200 text-red-900'
                  : 'bg-amber-50 border-amber-300 text-amber-950';

        const el = document.createElement('div');
        el.className = `mb-4 flex items-center justify-between gap-3 rounded-xl border p-4 text-sm shadow-xs ${styles}`;
        el.innerHTML = `<span></span><button type="button" class="text-lg leading-none opacity-70 hover:opacity-100">&times;</button>`;
        el.querySelector('span').textContent = message;
        el.querySelector('button').addEventListener('click', () => el.remove());

        container.innerHTML = '';
        container.appendChild(el);
    }

    function renderBanner() {
        const banner = document.getElementById('offline-status-banner');
        if (!banner) {
            return;
        }

        const queue = getQueue();
        const manual = isManualOffline();
        const offline = isEffectivelyOffline();

        const dot = banner.querySelector('[data-status-dot]');
        const title = banner.querySelector('[data-status-title]');
        const subtitle = banner.querySelector('[data-status-subtitle]');
        const syncBtn = banner.querySelector('[data-sync-now-btn]');
        const modeToggle = banner.querySelector('[data-offline-toggle]');
        const badge = banner.querySelector('[data-pending-badge]');

        if (modeToggle) {
            modeToggle.checked = manual;
        }

        if (badge) {
            if (queue.length > 0) {
                badge.textContent = `${queue.length} menunggu sinkron`;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }

        banner.classList.remove(
            'bg-emerald-50',
            'border-emerald-200',
            'bg-amber-50',
            'border-amber-300',
            'bg-sky-50',
            'border-sky-200'
        );

        if (isSyncing) {
            banner.classList.add('bg-sky-50', 'border-sky-200');
            if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-sky-500 animate-ping shrink-0';
            if (title) title.textContent = 'Menyinkronkan data ke database...';
            if (subtitle) subtitle.textContent = `Mengirim ${queue.length} pembaruan yang tersimpan saat offline.`;
            if (syncBtn) syncBtn.classList.add('hidden');
            return;
        }

        if (offline) {
            banner.classList.add('bg-amber-50', 'border-amber-300');
            if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse shrink-0';
            if (title) {
                title.textContent = manual
                    ? 'Mode Offline Aktif (Manual)'
                    : 'Tidak Ada Sinyal · Mode Offline Aktif';
            }
            if (subtitle) {
                subtitle.textContent =
                    queue.length > 0
                        ? `${queue.length} pembaruan tersimpan di perangkat ini dan akan otomatis dikirim ke database saat online.`
                        : 'Anda tetap bisa mencentang barang & mengubah status tugas. Perubahan disimpan di perangkat lalu otomatis dikirim saat sinyal kembali.';
            }
            if (syncBtn) {
                if (queue.length > 0 && navigator.onLine && !manual) {
                    syncBtn.classList.remove('hidden');
                } else {
                    syncBtn.classList.add('hidden');
                }
            }
            return;
        }

        // Online
        if (queue.length > 0) {
            banner.classList.add('bg-amber-50', 'border-amber-300');
            if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0';
            if (title) title.textContent = 'Online · Ada Data Offline Belum Tersinkron';
            if (subtitle) subtitle.textContent = `${queue.length} pembaruan siap dikirim ke database.`;
            if (syncBtn) syncBtn.classList.remove('hidden');
        } else {
            banner.classList.add('bg-emerald-50', 'border-emerald-200');
            if (dot) dot.className = 'w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0';
            if (title) title.textContent = 'Online · Siap Mode Offline';
            if (subtitle) subtitle.textContent = 'Data tersinkron dengan database. Aktifkan Mode Offline jika berada di lokasi susah sinyal.';
            if (syncBtn) syncBtn.classList.add('hidden');
        }
    }

    function serializeDivisionTaskProgress(form) {
        const taskId = Number(form.dataset.taskId);
        const status = form.querySelector('[name="status"]')?.value || 'belum_mulai';
        const divisionNotes = form.querySelector('[name="division_notes"]')?.value || '';
        const itemMap = new Map();

        form.querySelectorAll('input[name^="items["]').forEach((input) => {
            const match = input.name.match(/^items\[(\d+)\]\[(\w+)\]$/);
            if (!match) {
                return;
            }
            const itemId = Number(match[1]);
            const field = match[2];
            if (!itemMap.has(itemId)) {
                itemMap.set(itemId, { id: itemId, is_prepared: false, notes: '' });
            }
            const entry = itemMap.get(itemId);
            if (field === 'is_prepared' && input.type === 'checkbox') {
                entry.is_prepared = input.checked;
            } else if (field === 'notes') {
                entry.notes = input.value;
            }
        });

        return {
            type: 'division_task_progress',
            targetKey: `division_task_${taskId}`,
            summary: form.dataset.taskTitle || `Tugas #${taskId}`,
            payload: {
                task_id: taskId,
                status,
                division_notes: divisionNotes,
                items: Array.from(itemMap.values()),
            },
        };
    }

    function serializeWeddingTaskStatus(form) {
        const weddingTaskId = Number(form.dataset.weddingTaskId);
        const status = form.querySelector('[name="status"]')?.value || 'belum_mulai';
        return {
            type: 'wedding_task_status',
            targetKey: `wedding_task_${weddingTaskId}`,
            summary: form.dataset.taskTitle || `Tugas Wedding #${weddingTaskId}`,
            payload: {
                wedding_task_id: weddingTaskId,
                status,
            },
        };
    }

    function serializeWeddingInventoryBatch(form) {
        const itemMap = new Map();

        form.querySelectorAll('input[name^="items["]').forEach((input) => {
            const match = input.name.match(/^items\[(\d+)\]\[(\w+)\]$/);
            if (!match) {
                return;
            }
            const itemId = Number(match[1]);
            const field = match[2];
            if (!itemMap.has(itemId)) {
                itemMap.set(itemId, { id: itemId, is_brought: false, notes: '' });
            }
            const entry = itemMap.get(itemId);
            if (field === 'is_brought' && input.type === 'checkbox') {
                entry.is_brought = input.checked;
            } else if (field === 'notes') {
                entry.notes = input.value;
            }
        });

        return {
            type: 'wedding_inventory_batch',
            targetKey: 'wedding_inventory_batch',
            summary: 'Checklist Barang Event Wedding',
            payload: {
                items: Array.from(itemMap.values()),
            },
        };
    }

    function serializeForm(form) {
        const kind = form.dataset.offlineForm;
        if (kind === 'division_task_progress') {
            return serializeDivisionTaskProgress(form);
        }
        if (kind === 'wedding_task_status') {
            return serializeWeddingTaskStatus(form);
        }
        if (kind === 'wedding_inventory_batch') {
            return serializeWeddingInventoryBatch(form);
        }
        return null;
    }

    function applyPendingQueueToDom() {
        const queue = getQueue();
        const pendingBadgeMap = new Map();

        queue.forEach((op) => {
            if (op.type === 'division_task_progress' && op.payload?.task_id) {
                pendingBadgeMap.set(Number(op.payload.task_id), op);
            }
        });

        // Tandai kartu tugas pada halaman index yang memiliki perubahan offline
        document.querySelectorAll('[data-task-card-id]').forEach((card) => {
            const taskId = Number(card.dataset.taskCardId);
            const badge = card.querySelector('[data-task-pending-badge]');
            const pendingOp = pendingBadgeMap.get(taskId);
            if (badge) {
                if (pendingOp) {
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
        });

        // Terapkan perubahan offline pada halaman detail tugas (/admin/tasks/{id})
        const progressForm = document.querySelector('form[data-offline-form="division_task_progress"]');
        if (progressForm) {
            const taskId = Number(progressForm.dataset.taskId);
            const pendingOp = pendingBadgeMap.get(taskId);
            if (pendingOp && pendingOp.payload) {
                const statusSelect = progressForm.querySelector('[name="status"]');
                const notesTextarea = progressForm.querySelector('[name="division_notes"]');
                if (statusSelect && pendingOp.payload.status) {
                    statusSelect.value = pendingOp.payload.status;
                }
                if (notesTextarea && pendingOp.payload.division_notes !== undefined) {
                    notesTextarea.value = pendingOp.payload.division_notes || '';
                }
                if (Array.isArray(pendingOp.payload.items)) {
                    let preparedCount = 0;
                    const total = pendingOp.payload.items.length;
                    pendingOp.payload.items.forEach((item) => {
                        const cb = progressForm.querySelector(
                            `input[type="checkbox"][name="items[${item.id}][is_prepared]"]`
                        );
                        const noteInput = progressForm.querySelector(`input[name="items[${item.id}][notes]"]`);
                        if (cb) {
                            cb.checked = Boolean(item.is_prepared);
                        }
                        if (noteInput && item.notes !== undefined) {
                            noteInput.value = item.notes || '';
                        }
                        if (item.is_prepared) {
                            preparedCount++;
                        }
                    });
                    const summaryEl = document.querySelector('[data-task-progress-summary]');
                    const barEl = document.querySelector('[data-task-progress-bar]');
                    if (summaryEl && total > 0) {
                        const pct = Math.round((preparedCount / total) * 100);
                        summaryEl.textContent = `${preparedCount} / ${total} siap (${pct}%) · Menunggu sinkron`;
                    }
                    if (barEl && total > 0) {
                        const pct = Math.round((preparedCount / total) * 100);
                        barEl.style.width = `${pct}%`;
                    }
                }
            }
        }

        // Terapkan perubahan offline pada tugas & barang wedding di index
        queue.forEach((op) => {
            if (op.type === 'wedding_task_status' && op.payload?.wedding_task_id) {
                const form = document.querySelector(
                    `form[data-offline-form="wedding_task_status"][data-wedding-task-id="${op.payload.wedding_task_id}"]`
                );
                const select = form?.querySelector('[name="status"]');
                if (select && op.payload.status) {
                    select.value = op.payload.status;
                }
            }

            if (op.type === 'wedding_inventory_batch' && Array.isArray(op.payload?.items)) {
                const invForm = document.querySelector('form[data-offline-form="wedding_inventory_batch"]');
                if (invForm) {
                    op.payload.items.forEach((item) => {
                        const cb = invForm.querySelector(
                            `input[type="checkbox"][name="items[${item.id}][is_brought]"]`
                        );
                        const noteInput = invForm.querySelector(`input[name="items[${item.id}][notes]"]`);
                        if (cb) cb.checked = Boolean(item.is_brought);
                        if (noteInput && item.notes !== undefined) noteInput.value = item.notes || '';
                    });
                }
            }
        });
    }

    async function refreshSnapshotAndCachePages() {
        if (!snapshotUrl || isEffectivelyOffline()) {
            return null;
        }

        try {
            const response = await fetch(snapshotUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                return null;
            }
            const data = await response.json();
            if (data.csrf_token) {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) {
                    meta.setAttribute('content', data.csrf_token);
                }
                document.querySelectorAll('input[name="_token"]').forEach((input) => {
                    input.value = data.csrf_token;
                });
            }

            if (Array.isArray(data.task_urls) && navigator.serviceWorker?.controller) {
                navigator.serviceWorker.controller.postMessage({
                    type: 'CACHE_TASK_PAGES',
                    urls: data.task_urls,
                });
            }

            return data;
        } catch {
            return null;
        }
    }

    async function syncPendingQueue() {
        if (isSyncing || isEffectivelyOffline() || !syncUrl) {
            return;
        }

        const queue = getQueue();
        if (queue.length === 0) {
            return;
        }

        isSyncing = true;
        renderBanner();

        try {
            const snapshot = await refreshSnapshotAndCachePages();
            if (!snapshot) {
                isSyncing = false;
                renderBanner();
                return;
            }

            const csrfToken =
                snapshot.csrf_token ||
                document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                '';

            const response = await fetch(syncUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    operations: queue.map((op) => ({
                        client_op_id: op.client_op_id,
                        type: op.type,
                        queued_at: op.queued_at,
                        payload: op.payload,
                    })),
                }),
            });

            if (response.status === 401 || response.status === 419) {
                isSyncing = false;
                renderBanner();
                showToast(
                    'Sesi login habis. Perubahan offline Anda tetap tersimpan aman — silakan login ulang untuk menyinkronkan ke database.',
                    'amber'
                );
                return;
            }

            if (!response.ok) {
                isSyncing = false;
                renderBanner();
                showToast('Gagal menyinkronkan beberapa pembaruan. Akan dicoba ulang otomatis.', 'red');
                return;
            }

            const result = await response.json();
            const syncedIds = Array.isArray(result.synced_op_ids) ? result.synced_op_ids : [];
            const remaining = getQueue().filter((op) => !syncedIds.includes(op.client_op_id));
            localStorage.setItem(QUEUE_KEY, JSON.stringify(remaining));

            isSyncing = false;
            renderBanner();
            showToast(
                `${syncedIds.length} pembaruan offline berhasil disinkronkan ke database!`,
                'emerald'
            );

            if (window.location.pathname.startsWith('/admin/tasks')) {
                setTimeout(() => {
                    window.location.reload();
                }, 900);
            }
        } catch {
            isSyncing = false;
            renderBanner();
        }
    }

    function bindOfflineForms() {
        document.querySelectorAll('form[data-offline-form]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                const serialized = serializeForm(form);
                if (!serialized) {
                    return;
                }

                // Jika offline atau Mode Offline manual aktif, langsung simpan ke antrean lokal
                if (isEffectivelyOffline()) {
                    event.preventDefault();
                    enqueueOperation(
                        serialized.type,
                        serialized.targetKey,
                        serialized.summary,
                        serialized.payload
                    );
                    showToast(
                        'Perubahan disimpan di perangkat (Mode Offline). Akan otomatis masuk ke database saat sinyal online.',
                        'amber'
                    );
                    return;
                }

                // Saat online: gunakan fetch dengan timeout 8 detik agar jika sinyal putus mendadak tidak kehilangan data
                event.preventDefault();
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 8000);

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: new FormData(form),
                        signal: controller.signal,
                    });
                    clearTimeout(timeoutId);

                    if (response.status === 401 || response.status === 419) {
                        enqueueOperation(
                            serialized.type,
                            serialized.targetKey,
                            serialized.summary,
                            serialized.payload
                        );
                        showToast(
                            'Sesi login habis saat mengirim. Perubahan sudah diamankan di perangkat — silakan login ulang untuk sinkronisasi.',
                            'amber'
                        );
                        return;
                    }

                    if (response.ok) {
                        window.location.href = response.url || window.location.href;
                        return;
                    }

                    // Jika error server/validasi, fallback ke submit biasa
                    form.submit();
                } catch {
                    clearTimeout(timeoutId);
                    enqueueOperation(
                        serialized.type,
                        serialized.targetKey,
                        serialized.summary,
                        serialized.payload
                    );
                    showToast(
                        'Koneksi terputus atau sinyal lemah. Perubahan otomatis disimpan offline dan akan disinkronkan saat online.',
                        'amber'
                    );
                }
            });
        });
    }

    function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) {
            return;
        }

        navigator.serviceWorker
            .register('/sw.js', { scope: '/' })
            .then(() => {
                if (window.location.pathname.startsWith('/admin/tasks')) {
                    refreshSnapshotAndCachePages();
                }
            })
            .catch(() => {
                // Abaikan jika browser memblokir Service Worker (misal non-HTTPS selain localhost)
            });

        // Bersihkan cache HTML Service Worker saat logout
        document.querySelectorAll('form[action$="/logout"]').forEach((logoutForm) => {
            logoutForm.addEventListener('submit', () => {
                if (navigator.serviceWorker?.controller) {
                    navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_CACHE' });
                }
            });
        });
    }

    function init() {
        renderBanner();
        applyPendingQueueToDom();
        bindOfflineForms();
        registerServiceWorker();

        const toggle = document.querySelector('[data-offline-toggle]');
        if (toggle) {
            toggle.addEventListener('change', (e) => {
                setManualOffline(e.target.checked);
            });
        }

        const syncBtn = document.querySelector('[data-sync-now-btn]');
        if (syncBtn) {
            syncBtn.addEventListener('click', () => {
                syncPendingQueue();
            });
        }

        window.addEventListener('online', () => {
            renderBanner();
            syncPendingQueue();
        });

        window.addEventListener('offline', () => {
            renderBanner();
        });

        // Coba sinkronisasi otomatis saat halaman dimuat & berkala tiap 15 detik
        if (navigator.onLine && !isManualOffline() && getQueue().length > 0) {
            syncPendingQueue();
        }

        syncTimer = setInterval(() => {
            if (navigator.onLine && !isManualOffline() && getQueue().length > 0) {
                syncPendingQueue();
            }
        }, 15000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
