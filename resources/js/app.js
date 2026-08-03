import './bootstrap';
import 'bootstrap';

const roleLabels = {
    manager: {
        subtitle: 'Cluster IT Manager',
        name: 'Cluster IT Manager',
        avatar: 'CM',
    },
    support: {
        subtitle: 'Tim IT Support',
        name: 'Tim IT Support',
        avatar: 'IT',
    },
    employee: {
        subtitle: 'Karyawan Unit Hotel',
        name: 'Karyawan Hotel',
        avatar: 'KH',
    },
};

const sidebarToggle = document.querySelector('#sidebarToggle');
const roleSubtitle = document.querySelector('#roleSubtitle');
const roleName = document.querySelector('#roleName');
const roleAvatar = document.querySelector('#roleAvatar');

function setSidebarExpanded(isExpanded) {
    document.body.classList.toggle('sidebar-expanded', isExpanded);
    document.body.classList.toggle('sidebar-collapsed', !isExpanded);
    sidebarToggle?.setAttribute('aria-expanded', String(isExpanded));
    sidebarToggle?.setAttribute('aria-label', isExpanded ? 'Tutup menu' : 'Buka menu');
}

function setActiveRole(role) {
    const data = roleLabels[role] ?? roleLabels.manager;
    document.body.dataset.activeRole = role;
    document.querySelectorAll('[data-role-menu]').forEach((menu) => {
        menu.classList.toggle('active', menu.dataset.roleMenu === role);
    });
    if (roleSubtitle) roleSubtitle.textContent = data.subtitle;
    if (roleName) roleName.textContent = data.name;
    if (roleAvatar && roleAvatar.dataset.hasPhoto !== 'true') roleAvatar.textContent = data.avatar;
}

sidebarToggle?.addEventListener('click', () => {
    setSidebarExpanded(!document.body.classList.contains('sidebar-expanded'));
});

document.querySelectorAll('[data-role]').forEach((tab) => {
    tab.addEventListener('shown.bs.tab', (event) => {
        setActiveRole(event.target.dataset.role);
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        setSidebarExpanded(false);
    }
});

const confirmDialog = document.querySelector('#confirmDialog');
const confirmTitle = document.querySelector('#confirmTitle');
const confirmMessage = document.querySelector('#confirmMessage');
const confirmYes = document.querySelector('#confirmYes');
const confirmNo = document.querySelector('#confirmNo');
let confirmAction = null;

function closeConfirmDialog() {
    if (!confirmDialog) return;
    confirmDialog.hidden = true;
    confirmAction = null;
}

function openConfirmDialog(trigger) {
    if (!confirmDialog || !confirmTitle || !confirmMessage || !confirmYes || !confirmNo) return;

    confirmTitle.textContent = trigger.dataset.confirmTitle || 'Konfirmasi';
    confirmMessage.textContent = trigger.dataset.confirmMessage || '';
    confirmYes.textContent = trigger.dataset.confirmYes || 'Ya';
    confirmNo.textContent = trigger.dataset.confirmNo || 'Tidak';
    confirmDialog.hidden = false;

    confirmAction = () => {
        const form = trigger.closest('form') || (trigger.getAttribute('form') ? document.getElementById(trigger.getAttribute('form')) : null);

        if (form) {
            syncTicketActionNote(form);
            form.submit();
            return;
        }

        const href = trigger.getAttribute('href');
        if (href && href !== '#') {
            window.location.href = href;
            return;
        }

        closeConfirmDialog();
    };
}

document.querySelectorAll('[data-confirm]').forEach((trigger) => {
    trigger.addEventListener('click', (event) => {
        event.preventDefault();
        openConfirmDialog(trigger);
    });
});

confirmYes?.addEventListener('click', () => {
    const action = confirmAction;
    closeConfirmDialog();
    action?.();
});

confirmNo?.addEventListener('click', closeConfirmDialog);
confirmDialog?.addEventListener('click', (event) => {
    if (event.target === confirmDialog) {
        closeConfirmDialog();
    }
});

document.querySelectorAll('[data-plot-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const modal = document.getElementById(button.dataset.plotOpen);
        if (modal) modal.hidden = false;
    });
});

document.querySelectorAll('[data-plot-modal]').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal || event.target.closest('[data-plot-close]')) {
            modal.hidden = true;
        }
    });
});

document.querySelectorAll('[data-guide-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const panel = document.querySelector(`#${button.dataset.guideToggle}`);
        if (!panel) return;

        const isOpen = !panel.hidden;
        panel.hidden = isOpen;
        button.setAttribute('aria-expanded', String(!isOpen));
    });
});

document.querySelectorAll('.js-flash').forEach((alert) => {
    window.setTimeout(() => {
        alert.classList.add('is-hiding');
        window.setTimeout(() => alert.remove(), 300);
    }, 3500);
});

function hideToast(toast) {
    toast?.classList.add('is-hiding');
    window.setTimeout(() => toast?.remove(), 300);
}

document.querySelectorAll('.js-toast').forEach((toast) => {
    window.setTimeout(() => hideToast(toast), 4200);
});

document.querySelectorAll('[data-toast-close]').forEach((button) => {
    button.addEventListener('click', () => hideToast(button.closest('.js-toast')));
});

function syncTicketActionNote(form) {
    const card = form.closest('.action-card');
    const note = card?.querySelector('[data-ticket-action-note]');
    if (!note) return;

    card.querySelectorAll('[data-ticket-action-note-target]').forEach((input) => {
        input.value = note.value;
    });
}

document.querySelectorAll('.action-card form').forEach((form) => {
    form.addEventListener('submit', () => syncTicketActionNote(form));
});

document.querySelectorAll('[data-profile-form]').forEach((form) => {
    const page = form.closest('.employee-profile-page');
    const editButton = page?.querySelector('[data-profile-edit]');
    const cancelButton = page?.querySelector('[data-profile-cancel]');
    const saveButton = page?.querySelector('[data-profile-save]');
    const inputs = [...form.querySelectorAll('[data-profile-input]')];
    const photoAction = page?.querySelector('[data-profile-photo-action]');
    const photoInput = form.querySelector('[data-profile-photo-input]');
    const photoStatus = page?.querySelector('[data-profile-photo-status]');
    const photoFrame = page?.querySelector('.profile-photo');
    let previewUrl = null;

    const setEditing = (isEditing) => {
        inputs.forEach((input) => {
            input.readOnly = !isEditing;
            if (!isEditing && input.type === 'password') {
                input.value = '';
            }
        });
        if (photoAction) photoAction.hidden = !isEditing;
        if (photoInput) photoInput.disabled = !isEditing;

        if (editButton) editButton.hidden = isEditing;
        if (cancelButton) cancelButton.hidden = !isEditing;
        if (saveButton) saveButton.hidden = !isEditing;
        form.classList.toggle('is-editing', isEditing);
    };

    setEditing(form.dataset.profileEditing === 'true');
    editButton?.addEventListener('click', () => setEditing(true));
    photoInput?.addEventListener('change', () => {
        const file = photoInput.files?.[0];
        if (!file) return;

        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);

        if (photoFrame) {
            const image = photoFrame.querySelector('img') ?? document.createElement('img');
            image.src = previewUrl;
            image.alt = 'Preview foto profil';
            photoFrame.replaceChildren(image);
        }

        if (photoStatus) {
            photoStatus.textContent = 'Foto siap diupload. Klik Simpan untuk menyimpan.';
            photoStatus.hidden = false;
            photoStatus.classList.remove('is-success');
            photoStatus.classList.add('is-pending');
        }
    });
});

document.querySelectorAll('[data-activity-select]').forEach((select) => {
    const form = select.closest('form');
    const otherField = form?.querySelector('[data-activity-other]');
    const otherInput = otherField?.querySelector('input');

    const syncActivityOther = () => {
        const isOther = select.value === '__other';
        if (otherField) otherField.hidden = !isOther;
        if (otherInput) otherInput.required = isOther;
    };

    select.addEventListener('change', syncActivityOther);
    syncActivityOther();
});

document.querySelectorAll('[data-auto-reset-search]').forEach((input) => {
    let hadValue = input.value.trim().length > 0;
    let timer = null;

    input.addEventListener('input', () => {
        const hasValue = input.value.trim().length > 0;

        if (hadValue && !hasValue) {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => input.form?.submit(), 180);
        }

        hadValue = hasValue;
    });
});

document.querySelectorAll('[data-live-search]').forEach((input) => {
    let timer = null;

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => input.form?.submit(), 320);
    });
});

document.querySelectorAll('[data-table-search]').forEach((input) => {
    const target = document.querySelector(input.dataset.target);
    const rows = [...(target?.querySelectorAll('[data-table-search-row]') ?? [])];
    const empty = target?.querySelector('[data-table-search-empty]');

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });

    input.addEventListener('input', () => {
        const keyword = input.value.trim().toLowerCase();
        let visibleRows = 0;

        rows.forEach((row) => {
            const isVisible = row.textContent.toLowerCase().includes(keyword);
            row.hidden = !isVisible;
            if (isVisible) visibleRows += 1;
        });

        if (empty) empty.hidden = visibleRows > 0;
    });
});

document.querySelectorAll('[data-account-search]').forEach((input) => {
    const target = document.querySelector(input.dataset.target);
    const rows = [...(target?.querySelectorAll('[data-account-row]') ?? [])];
    const empty = target?.querySelector('[data-account-empty]');

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });

    input.addEventListener('input', () => {
        const keyword = input.value.trim().toLowerCase();
        let visibleRows = 0;

        rows.forEach((row) => {
            const isVisible = row.textContent.toLowerCase().includes(keyword);
            row.hidden = !isVisible;
            if (isVisible) visibleRows += 1;
        });

        if (empty) empty.hidden = visibleRows > 0;
    });
});

document.querySelectorAll('[data-account-filter-form]').forEach((form) => {
    const roleSelect = form.querySelector('[data-account-filter-role]');
    const hotelField = form.querySelector('[data-account-filter-hotel]');
    const hotelSelect = form.querySelector('[data-account-filter-hotel-select]');

    const syncHotelFilter = () => {
        const isSupport = roleSelect?.value === 'support';
        if (hotelField) hotelField.hidden = isSupport;
        if (hotelSelect) {
            hotelSelect.disabled = isSupport;
            if (isSupport) hotelSelect.value = 'all';
        }
    };

    roleSelect?.addEventListener('change', () => {
        syncHotelFilter();
        form.submit();
    });

    hotelSelect?.addEventListener('change', () => {
        form.submit();
    });

    syncHotelFilter();
});

document.querySelectorAll('[data-account-role-select]').forEach((select) => {
    const form = select.closest('form');
    const hotelSelect = form?.querySelector('[data-account-hotel-select]');
    const supportHotel = form?.querySelector('[data-account-support-hotel]');
    const departmentInput = form?.querySelector('[data-account-department]');
    const previousDepartment = departmentInput?.value || '';

    const syncAccountHotel = () => {
        const isSupport = select.value === 'support';
        if (hotelSelect) {
            hotelSelect.hidden = isSupport;
            hotelSelect.required = !isSupport;
            hotelSelect.disabled = isSupport;
        }
        if (supportHotel) {
            supportHotel.hidden = !isSupport;
        }
        if (departmentInput) {
            departmentInput.value = isSupport ? 'IT Support' : (departmentInput.value === 'IT Support' ? previousDepartment : departmentInput.value);
            departmentInput.readOnly = isSupport;
        }
    };

    select.addEventListener('change', syncAccountHotel);
    syncAccountHotel();
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const field = button.closest('.password-field');
    const input = field?.querySelector('input[type="password"], input[type="text"]');

    if (!input) return;

    button.addEventListener('click', () => {
        const isHidden = input.type === 'password';
        const icon = button.querySelector('use');
        input.type = isHidden ? 'text' : 'password';
        button.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        button.setAttribute('title', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
        icon?.setAttribute('href', isHidden ? '#icon-eye-off' : '#icon-eye');
    });
});

document.querySelectorAll('[data-notification-period]').forEach((select) => {
    const panel = select.closest('.board-panel');
    const list = panel?.querySelector('[data-notification-list]');
    const url = select.dataset.url;

    if (!list || !url) return;

    const renderNotifications = (notifications) => {
        list.replaceChildren();

        if (!notifications.length) {
            const empty = document.createElement('div');
            empty.className = 'empty-message';
            empty.textContent = 'Belum ada notifikasi.';
            list.append(empty);
            return;
        }

        notifications.forEach((notification) => {
            const item = document.createElement('p');
            item.textContent = notification.body;

            const time = document.createElement('span');
            time.className = 'notice-time';
            time.textContent = notification.time;
            item.append(time);

            list.append(item);
        });
    };

    select.addEventListener('change', async () => {
        const requestUrl = new URL(url, window.location.origin);
        requestUrl.searchParams.set('period', select.value);
        list.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(requestUrl, {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) throw new Error('Gagal memuat notifikasi');

            const data = await response.json();
            renderNotifications(data.notifications ?? []);
        } catch {
            renderNotifications([{ body: 'Notifikasi gagal dimuat.', time: '' }]);
        } finally {
            list.removeAttribute('aria-busy');
        }
    });
});

document.querySelectorAll('[data-dashboard-period]').forEach((select) => {
    const url = select.dataset.url;
    const hotelSelect = document.querySelector('[data-dashboard-hotel]');
    if (!url) return;

    const loadDashboardSummary = async () => {
        const activePane = document.querySelector('.tab-pane.show.active');
        const requestUrl = new URL(url, window.location.origin);
        requestUrl.searchParams.set('period', select.value);
        if (hotelSelect && hotelSelect.value !== 'all') {
            requestUrl.searchParams.set('hotel', hotelSelect.value);
        }
        select.setAttribute('aria-busy', 'true');
        hotelSelect?.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(requestUrl, {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) throw new Error('Gagal memuat statistik tiket');

            const data = await response.json();

            Object.entries(data.stats ?? {}).forEach(([key, value]) => {
                activePane?.querySelectorAll(`[data-dashboard-stat="${key}"]`).forEach((target) => {
                    target.textContent = value;
                });
            });

            Object.entries(data.labels ?? {}).forEach(([key, value]) => {
                activePane?.querySelectorAll(`[data-dashboard-label="${key}"]`).forEach((target) => {
                    target.textContent = value;
                });
            });

        } catch {
            select.value = select.value === 'week' ? 'month' : 'week';
        } finally {
            select.removeAttribute('aria-busy');
            hotelSelect?.removeAttribute('aria-busy');
        }
    };

    select.addEventListener('change', loadDashboardSummary);
    hotelSelect?.addEventListener('change', loadDashboardSummary);
});

document.querySelectorAll('[data-support-filter-toggle]').forEach((button) => {
    button.addEventListener('click', (event) => {
        event.stopPropagation();
        const menu = button.closest('.support-filter-menu');
        const panel = menu?.querySelector('[data-support-filter-panel]');
        if (!panel) return;

        document.querySelectorAll('[data-support-filter-panel]').forEach((openPanel) => {
            if (openPanel !== panel) {
                openPanel.hidden = true;
            }
        });

        panel.hidden = !panel.hidden;
        button.setAttribute('aria-expanded', String(!panel.hidden));
    });
});

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function showNotificationBadge() {
    document.querySelectorAll('.notification-wrapper').forEach((wrapper) => {
        const button = wrapper.querySelector('[data-notification-toggle]');
        let badge = wrapper.querySelector('.notification-badge');

        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger notification-badge';
            badge.textContent = '0';
            button?.append(badge);
        }

        badge.textContent = String(Number(badge.textContent || 0) + 1);
    });
}

function showChatUnreadDot() {
    document.querySelectorAll('[data-chat-nav-link]').forEach((link) => {
        if (link.querySelector('.chat-unread-dot')) return;

        const dot = document.createElement('b');
        dot.className = 'chat-unread-dot';
        dot.setAttribute('aria-label', 'Chat belum dibaca');
        link.querySelector('span')?.before(dot);
    });
}

function appendNotification(notification) {
    if (notification.type === 'chat') return;

    showNotificationBadge();

    document.querySelectorAll('[data-notification-panel]').forEach((panel) => {
        panel.querySelector('.notification-empty')?.remove();

        const item = document.createElement('div');
        item.className = 'notification-item';

        const title = document.createElement('strong');
        title.textContent = notification.title;

        const body = document.createElement('p');
        body.textContent = notification.body;

        const time = document.createElement('span');
        time.textContent = notification.time;

        item.append(title, body, time);
        panel.querySelector('.notification-panel-title')?.after(item);
    });

    document.querySelectorAll('[data-notification-list]').forEach((list) => {
        list.querySelector('.empty-message')?.remove();

        const item = document.createElement('p');
        item.textContent = notification.body;

        const time = document.createElement('span');
        time.className = 'notice-time';
        time.textContent = notification.time;

        item.append(time);
        list.prepend(item);
    });
}

document.querySelectorAll('[data-notification-toggle]').forEach((button) => {
    button.addEventListener('click', (event) => {
        event.stopPropagation();
        const wrapper = button.closest('.notification-wrapper');
        const panel = wrapper?.querySelector('[data-notification-panel]');
        if (!panel) return;

        document.querySelectorAll('[data-notification-panel]').forEach((openPanel) => {
            if (openPanel !== panel) {
                openPanel.hidden = true;
            }
        });

        panel.hidden = !panel.hidden;

        if (!panel.hidden) {
            wrapper?.querySelector('.notification-badge')?.remove();

            if (button.dataset.readUrl) {
                fetch(button.dataset.readUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        Accept: 'application/json',
                    },
                }).catch(() => {});
            }
        }
    });
});

document.addEventListener('click', (event) => {
    if (!event.target.closest('.support-filter-menu')) {
        document.querySelectorAll('[data-support-filter-panel]').forEach((panel) => {
            panel.hidden = true;
        });
        document.querySelectorAll('[data-support-filter-toggle]').forEach((button) => {
            button.setAttribute('aria-expanded', 'false');
        });
    }

    if (event.target.closest('.notification-wrapper')) return;

    document.querySelectorAll('[data-notification-panel]').forEach((panel) => {
        panel.hidden = true;
    });
});

document.querySelectorAll('[data-maintenance-root]').forEach((root) => {
    const toggle = root.querySelector('[data-maintenance-toggle]');
    const list = root.querySelector('[data-maintenance-list]');
    const picker = root.querySelector('[data-maintenance-picker]');
    const form = root.querySelector('[data-maintenance-form]');
    const title = root.querySelector('[data-maintenance-title]');
    const sparepartButton = root.querySelector('[data-maintenance-sparepart]');
    const sparepartPanel = document.querySelector('[data-maintenance-sparepart-panel]');
    const hotelSelect = root.querySelector('[data-maintenance-hotel]');
    const maintenanceSearch = root.querySelector('[data-maintenance-search]');
    const backButton = root.querySelector('[data-maintenance-back]');
    const picked = root.querySelector('[data-maintenance-sparepart-picked]');

    const filterDevices = () => {
        const selectedHotel = hotelSelect?.value || '';
        if (list) list.hidden = false;
        root.querySelectorAll('[data-maintenance-hotel-group]').forEach((group) => {
            group.hidden = Boolean(selectedHotel) && group.dataset.maintenanceHotelGroup !== selectedHotel;
        });
        const keyword = (maintenanceSearch?.value || '').trim().toLowerCase();
        root.querySelectorAll('[data-maintenance-device]').forEach((button) => {
            const matchHotel = !selectedHotel || button.dataset.maintenanceHotelValue === selectedHotel;
            const matchSearch = !keyword || button.textContent.toLowerCase().includes(keyword) || (button.dataset.maintenanceDevice || '').toLowerCase().includes(keyword);
            button.hidden = !matchHotel || !matchSearch;
        });
    };

    toggle?.addEventListener('click', () => {
        if (!list) return;

        list.hidden = !list.hidden;
        toggle.setAttribute('aria-expanded', String(!list.hidden));
    });

    hotelSelect?.addEventListener('change', () => {
        if (picker) picker.hidden = false;
        if (form) form.hidden = true;
        filterDevices();
    });
    maintenanceSearch?.addEventListener('input', filterDevices);
    filterDevices();

    root.querySelectorAll('[data-maintenance-device]').forEach((button) => {
        button.addEventListener('click', () => {
            if (title) title.textContent = button.dataset.maintenanceDevice || 'Perangkat';
            const payload = JSON.parse(button.dataset.maintenancePayload || '{}');
            Object.entries(payload).forEach(([key, value]) => {
                const field = form?.querySelector(`[data-maintenance-field="${key}"]`);
                if (field) field.value = value ?? '';
            });
            if (picker) picker.hidden = true;
            if (form) form.hidden = false;
        });
    });

    backButton?.addEventListener('click', (event) => {
        event.preventDefault();
        if (picker) picker.hidden = false;
        if (form) form.hidden = true;
    });

    sparepartButton?.addEventListener('click', () => {
        if (!sparepartPanel) return;

        const panelHotel = sparepartPanel.querySelector('[data-maintenance-sparepart-hotel]');
        if (panelHotel && hotelSelect?.value) {
            panelHotel.value = hotelSelect.value;
            panelHotel.dispatchEvent(new Event('change'));
        }
        sparepartPanel.hidden = false;
    });

    sparepartPanel?.querySelector('[data-maintenance-sparepart-use]')?.addEventListener('click', () => {
        const selected = [...sparepartPanel.querySelectorAll('[data-maintenance-sparepart-row]')]
            .map((row) => {
                const input = row.querySelector('input[type="number"]');
                return { row, quantity: Number(input?.value || 0) };
            })
            .filter((item) => item.quantity > 0);

        if (!picked) return;
        picked.innerHTML = selected.map(({ row, quantity }) => (
            `<span>${row.dataset.name} <b>${quantity} ${row.dataset.unit || ''}</b><button type="button" aria-label="Batalkan ${row.dataset.name}" data-maintenance-sparepart-remove="${row.dataset.sparepartId}">x</button></span>`
        )).join('');
        picked.hidden = selected.length === 0;
        sparepartPanel.hidden = true;
    });

    picked?.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-maintenance-sparepart-remove]');
        if (!removeButton || !sparepartPanel) return;

        const row = [...sparepartPanel.querySelectorAll('[data-maintenance-sparepart-row]')]
            .find((item) => item.dataset.sparepartId === removeButton.dataset.maintenanceSparepartRemove);
        const input = row?.querySelector('input[type="number"]');
        if (input) input.value = '0';
        removeButton.closest('span')?.remove();
        picked.hidden = picked.children.length === 0;
        sparepartPanel.querySelector('[data-maintenance-sparepart-use]')?.toggleAttribute('disabled', ![...sparepartPanel.querySelectorAll('[data-maintenance-sparepart-row] input[type="number"]')].some((input) => Number(input.value || 0) > 0));
    });
});

document.querySelectorAll('[data-qty-adjust]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.closest('span')?.querySelector('input[type="number"]');
        if (!input) return;

        const nextValue = Number(input.value || 0) + Number(button.dataset.qtyAdjust || 0);
        input.value = String(Math.max(Number(input.min || 0), nextValue));
    });
});

document.querySelectorAll('[data-status-select]').forEach((select) => {
    const syncStatus = () => {
        select.classList.toggle('online', select.value === 'Online');
        select.classList.toggle('offline', select.value === 'Offline');
    };

    select.addEventListener('change', syncStatus);
    syncStatus();
});

document.querySelectorAll('[data-ticket-sparepart-toggle]').forEach((button) => {
    const card = button.closest('.action-card');
    const popover = card?.querySelector('[data-ticket-sparepart-popover]');
    const hotelSelect = card?.querySelector('[data-ticket-sparepart-hotel]');
    const searchInput = card?.querySelector('[data-ticket-sparepart-search]');
    const picked = card?.querySelector('[data-ticket-sparepart-picked]');
    const useButton = card?.querySelector('[data-ticket-sparepart-use]');
    const rows = [...(card?.querySelectorAll('[data-ticket-sparepart-row]') ?? [])];

    const selectedRows = () => rows
        .map((row) => {
            const input = row.querySelector('input[type="number"]');
            return { row, input, quantity: Number(input?.value || 0) };
        })
        .filter((item) => item.quantity > 0);

    const syncUseButton = () => {
        if (useButton) useButton.disabled = selectedRows().length === 0;
    };

    const renderPicked = () => {
        if (!picked) return;
        const selected = selectedRows();

        picked.innerHTML = selected.map(({ row, quantity }) => (
            `<span>${row.dataset.name} <b>${quantity} ${row.dataset.unit || ''}</b><button type="button" aria-label="Batalkan ${row.dataset.name}" data-ticket-sparepart-remove="${row.dataset.sparepartId}">x</button></span>`
        )).join('');
        picked.hidden = selected.length === 0;
        syncUseButton();
    };

    const filterRows = () => {
        const hotel = hotelSelect?.value || '';
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        rows.forEach((row) => {
            const matchHotel = !hotel || row.dataset.hotel === hotel;
            const matchSearch = !keyword || (row.dataset.name || '').toLowerCase().includes(keyword);
            row.hidden = !matchHotel || !matchSearch;
        });
    };

    button.addEventListener('click', () => {
        if (!popover) return;
        popover.hidden = !popover.hidden;
        filterRows();
    });

    hotelSelect?.addEventListener('change', filterRows);
    searchInput?.addEventListener('input', filterRows);

    card?.querySelectorAll('[data-ticket-sparepart-step]').forEach((stepButton) => {
        stepButton.addEventListener('click', () => {
            const input = stepButton.parentElement?.querySelector('input[type="number"]');
            if (!input) return;
            const max = Number(input.max || 999);
            const nextValue = Number(input.value || 0) + Number(stepButton.dataset.ticketSparepartStep || 0);
            input.value = String(Math.min(max, Math.max(0, nextValue)));
            syncUseButton();
        });
    });

    rows.forEach((row) => {
        const input = row.querySelector('input[type="number"]');
        input?.addEventListener('input', syncUseButton);
        input?.addEventListener('change', syncUseButton);
    });

    card?.querySelector('[data-ticket-sparepart-close]')?.addEventListener('click', () => {
        if (popover) popover.hidden = true;
    });

    card?.querySelector('[data-ticket-sparepart-use]')?.addEventListener('click', () => {
        renderPicked();
        if (popover) popover.hidden = true;
    });

    picked?.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-ticket-sparepart-remove]');
        if (!removeButton) return;

        const row = rows.find((item) => item.dataset.sparepartId === removeButton.dataset.ticketSparepartRemove);
        const input = row?.querySelector('input[type="number"]');
        if (input) input.value = '0';
        renderPicked();
    });

    syncUseButton();
});

document.querySelectorAll('[data-maintenance-sparepart-close]').forEach((button) => {
    button.addEventListener('click', () => {
        const panel = button.closest('[data-maintenance-sparepart-panel]');
        if (panel) panel.hidden = true;
    });
});

document.querySelectorAll('[data-maintenance-sparepart-panel]').forEach((panel) => {
    const hotelSelect = panel.querySelector('[data-maintenance-sparepart-hotel]');
    const searchInput = panel.querySelector('[data-maintenance-sparepart-search]');
    const useButton = panel.querySelector('[data-maintenance-sparepart-use]');
    const rows = [...panel.querySelectorAll('[data-maintenance-sparepart-row]')];

    const syncUseButton = () => {
        if (!useButton) return;
        useButton.disabled = !rows.some((row) => Number(row.querySelector('input[type="number"]')?.value || 0) > 0);
    };

    const filterRows = () => {
        const hotel = hotelSelect?.value || '';
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        rows.forEach((row) => {
            const matchHotel = !hotel || row.dataset.hotel === hotel;
            const matchSearch = !keyword || (row.dataset.name || '').toLowerCase().includes(keyword);
            row.hidden = !matchHotel || !matchSearch;
        });
    };

    hotelSelect?.addEventListener('change', filterRows);
    searchInput?.addEventListener('input', filterRows);
    filterRows();

    panel.querySelectorAll('[data-maintenance-sparepart-step]').forEach((stepButton) => {
        stepButton.addEventListener('click', () => {
            const input = stepButton.parentElement?.querySelector('input[type="number"]');
            if (!input) return;
            const max = Number(input.max || 999);
            const nextValue = Number(input.value || 0) + Number(stepButton.dataset.maintenanceSparepartStep || 0);
            input.value = String(Math.min(max, Math.max(0, nextValue)));
            syncUseButton();
        });
    });

    rows.forEach((row) => {
        const input = row.querySelector('input[type="number"]');
        input?.addEventListener('input', syncUseButton);
        input?.addEventListener('change', syncUseButton);
    });

    syncUseButton();
});

document.querySelectorAll('[data-sparepart-search]').forEach((input) => {
    const target = document.querySelector(input.dataset.target);
    const rows = [...(target?.querySelectorAll('[data-sparepart-row]') ?? [])];
    const empty = target?.querySelector('[data-sparepart-empty]');

    input.addEventListener('input', () => {
        const keyword = input.value.trim().toLowerCase();
        let visibleRows = 0;

        rows.forEach((row) => {
            const isVisible = row.textContent.toLowerCase().includes(keyword);
            row.hidden = !isVisible;
            if (isVisible) visibleRows += 1;
        });

        if (empty) empty.hidden = visibleRows > 0;
    });
});

const chatMessages = document.querySelector('.chat-messages[data-chat-focus-ticket]');
const focusTicket = chatMessages?.dataset.chatFocusTicket;

if (chatMessages) {
    window.requestAnimationFrame(() => {
        const marker = focusTicket ? document.getElementById(`ticket-chat-${focusTicket}`) : null;

        if (marker) {
            chatMessages.scrollTop = Math.max(0, marker.offsetTop - chatMessages.offsetTop - 16);
            return;
        }

        chatMessages.scrollTop = chatMessages.scrollHeight;
    });
}

const realtimeChat = document.querySelector('[data-chat-realtime]');
const realtimeUserId = document.body.dataset.realtimeUserId;

function isCurrentChatConversation(event) {
    if (!realtimeChat) return false;

    const currentMode = realtimeChat.dataset.chatMode;
    const currentContactId = realtimeChat.dataset.chatContactId;
    const currentTicket = realtimeChat.dataset.chatTicket;

    return event.mode === currentMode
        && (event.mode === 'support'
            ? String(event.sender_id) === currentContactId
            : event.ticket_code === currentTicket);
}

function appendIncomingChatMessage(event) {
    if (!chatMessages) return;

    chatMessages.querySelector('.chat-empty')?.remove();

    if (event.mode === 'support') {
        const markers = chatMessages.querySelectorAll('.chat-date-marker');
        const lastMarker = markers[markers.length - 1];

        if (!lastMarker || lastMarker.textContent.trim() !== event.date) {
            const marker = document.createElement('div');
            marker.className = 'chat-date-marker';
            marker.textContent = event.date;
            chatMessages.append(marker);
        }
    }

    if (event.ticket_code && !document.getElementById(`ticket-chat-${event.ticket_code}`)) {
        const marker = document.createElement('div');
        marker.className = 'chat-ticket-marker';
        marker.id = `ticket-chat-${event.ticket_code}`;
        marker.textContent = `#${event.ticket_code} - ${event.ticket_report ?? ''}`;

        const date = document.createElement('span');
        date.textContent = event.ticket_reported_date ?? '';
        marker.append(date);
        chatMessages.append(marker);
    }

    const bubble = document.createElement('div');
    bubble.className = 'bubble left';
    bubble.textContent = event.message;

    const time = document.createElement('time');
    time.textContent = event.time;
    bubble.append(time);

    chatMessages.append(bubble);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

function markCurrentChatRead() {
    if (!realtimeChat?.dataset.chatReadUrl) return;

    fetch(realtimeChat.dataset.chatReadUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            Accept: 'application/json',
        },
        body: JSON.stringify({
            mode: realtimeChat.dataset.chatMode,
            ticket: realtimeChat.dataset.chatTicket || null,
        }),
    }).catch(() => {});
}

if (realtimeUserId && window.Echo) {
    window.Echo.private(`users.${realtimeUserId}.notifications`)
        .listen('.helpdesk.notification.created', appendNotification);

    window.Echo.private(`users.${realtimeUserId}.chat`)
        .listen('.chat.message.created', (event) => {
            if (isCurrentChatConversation(event)) {
                appendIncomingChatMessage(event);
                markCurrentChatRead();
                return;
            }

            showChatUnreadDot();
        });
}
