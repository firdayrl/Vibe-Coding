import QRCode from 'qrcode';

const APP_BASE_PATH = document.querySelector('meta[name="app-base-path"]')?.content?.replace(/\/$/, '') || '';
const API_BASE = `${APP_BASE_PATH}/api/v1`;
const authKey = 'campusevent.auth';

function appPath(path) {
    return `${APP_BASE_PATH}${path.startsWith('/') ? path : `/${path}`}`;
}

function getAuth() {
    try {
        return JSON.parse(sessionStorage.getItem(authKey) || 'null');
    } catch {
        return null;
    }
}

function setAuth(auth) {
    sessionStorage.setItem(authKey, JSON.stringify(auth));
}

function clearAuth() {
    sessionStorage.removeItem(authKey);
}

async function api(path, options = {}, base = API_BASE) {
    const auth = getAuth();
    const headers = { Accept: 'application/json', ...(options.headers || {}) };

    if (!(options.body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
    }

    if (base === '') {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        if (csrfToken) headers['X-CSRF-TOKEN'] = csrfToken;
    }

    if (auth?.token) {
        headers.Authorization = `Bearer ${auth.token}`;
    }

    const requestBase = base === '' ? APP_BASE_PATH : base;
    const response = await fetch(`${requestBase}${path}`, { ...options, headers });
    const payload = await response.json().catch(() => ({
        success: false,
        message: 'Respons server tidak dapat dibaca.',
        error_code: 'SERVER_ERROR',
    }));

    if (response.status === 401) {
        clearAuth();
        if (!['/login', '/register'].includes(location.pathname)) {
            location.href = appPath('/login');
        }
    }

    if (!response.ok) {
        const error = new Error(payload.message || 'Permintaan gagal.');
        error.payload = payload;
        error.status = response.status;
        throw error;
    }

    return payload;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function formatDate(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Makassar',
    }).format(date);
}

function dateTimeLocalInWita(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';

    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-CA', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
        timeZone: 'Asia/Makassar',
    }).formatToParts(date).map(({ type, value: partValue }) => [type, partValue]));

    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

function ticketStatusLabel(status) {
    const labels = {
        aktif: 'Aktif',
        sudah_check_in: 'Sudah Check-in',
        tidak_berlaku: 'Tidak Berlaku',
    };

    return labels[status] || status || 'Tidak tersedia';
}

async function logout() {
    try { await api('/logout', { method: 'POST' }, ''); } catch {}
    clearAuth();
    location.href = appPath('/');
}

function alertMarkup(message, type = 'error') {
    const style = type === 'success'
        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
        : 'border-red-200 bg-red-50 text-red-800';
    return `<div class="alert ${style}" role="alert">${escapeHtml(message)}</div>`;
}

function buttonLoading(button, loadingText) {
    if (!button.dataset.originalText) button.dataset.originalText = button.textContent;
    button.disabled = true;
    button.textContent = loadingText;
    return () => {
        button.disabled = false;
        button.textContent = button.dataset.originalText;
    };
}

function renderNavAuth() {
    const container = document.querySelector('#nav-auth');
    if (!container) return;
    const mobileContainer = document.querySelector('#nav-mobile-auth');

    const auth = getAuth();
    if (!auth?.user) {
        container.innerHTML = `
            <a href="${appPath('/login')}" class="inline-flex min-h-10 items-center rounded-xl border border-[#B9A4F5]/45 px-3 py-2 text-sm font-bold text-white transition hover:border-[#B9A4F5] hover:bg-[#6638C8]/45 hover:text-[#B9A4F5] focus-visible:ring-offset-[#25134D]">Masuk</a>
            <a href="${appPath('/register')}" class="inline-flex min-h-10 items-center rounded-xl bg-[#6638C8] px-3 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-[#452080] focus-visible:ring-offset-[#25134D]">Daftar</a>
        `;
        if (mobileContainer) {
            mobileContainer.innerHTML = `
                <a href="${appPath('/login')}" class="block rounded-xl border border-[#B9A4F5]/40 px-3 py-2.5 font-bold text-white transition hover:bg-[#6638C8] hover:text-[#B9A4F5]">Masuk</a>
                <a href="${appPath('/register')}" class="block rounded-xl bg-[#6638C8] px-3 py-2.5 font-bold text-white transition hover:bg-[#452080]">Daftar</a>
            `;
        }
        return;
    }

    const dashboard = auth.user.role === 'admin'
        ? appPath('/admin')
        : auth.user.role === 'panitia'
            ? appPath('/panitia')
            : appPath('/dashboard');

    container.innerHTML = `
        <a href="${dashboard}" title="${escapeHtml(auth.user.name)}" class="hidden min-h-9 max-w-40 items-center truncate rounded-full border border-white/10 bg-white/5 px-3 py-2 text-xs font-bold text-white/90 transition hover:border-[#B9A4F5]/50 hover:text-[#B9A4F5] sm:inline-flex">${escapeHtml(auth.user.name)}</a>
        <button class="global-logout inline-flex min-h-9 items-center rounded-xl border border-[#B9A4F5]/45 bg-[#6638C8] px-3 py-2 text-xs font-bold text-white transition hover:border-[#B9A4F5] hover:bg-[#452080] focus-visible:ring-offset-[#25134D]" type="button">Keluar</button>
    `;

    if (mobileContainer) {
        mobileContainer.innerHTML = `
            <p title="${escapeHtml(auth.user.name)}" class="truncate px-3 py-2 text-xs font-semibold text-[#B9A4F5]">Masuk sebagai ${escapeHtml(auth.user.name)}</p>
            <a href="${dashboard}" class="block rounded-xl px-3 py-2.5 font-bold text-white transition hover:bg-[#6638C8] hover:text-[#B9A4F5]">Dashboard</a>
            <button class="global-logout block w-full rounded-xl border border-[#B9A4F5]/40 px-3 py-2.5 text-left font-bold text-white transition hover:bg-[#6638C8] hover:text-[#B9A4F5]" type="button">Keluar</button>
        `;
    }

    document.querySelectorAll('.global-logout').forEach((button) => {
        button.addEventListener('click', logout);
    });
}

function requireRole(role) {
    const auth = getAuth();
    if (!auth?.token) {
        location.href = appPath('/login');
        return false;
    }
    if (role && auth.user?.role !== role) {
        const route = auth.user?.role === 'admin'
            ? appPath('/admin')
            : auth.user?.role === 'panitia'
                ? appPath('/panitia')
                : appPath('/dashboard');
        location.href = route;
        return false;
    }
    return true;
}

function eventInitials(name) {
    const words = String(name || 'Campus Event')
        .trim()
        .split(/\s+/)
        .filter(Boolean);

    return words.slice(0, 2).map((word) => word[0]).join('').toUpperCase();
}

function eventPoster(event) {
    const palettes = [
        ['#25134D', '#6638C8', '#B9A4F5'],
        ['#452080', '#6638C8', '#FF895C'],
        ['#25134D', '#452080', '#B9A4F5'],
        ['#6638C8', '#452080', '#FF895C'],
        ['#301665', '#6638C8', '#B9A4F5'],
    ];
    const name = String(event.name || 'Campus Event');
    const hash = [...name].reduce((total, character) => total + character.charCodeAt(0), 0);
    const palette = palettes[hash % palettes.length];
    const day = event.starts_at
        ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', timeZone: 'Asia/Makassar' }).format(new Date(event.starts_at))
        : '--';
    const month = event.starts_at
        ? new Intl.DateTimeFormat('id-ID', { month: 'short', timeZone: 'Asia/Makassar' }).format(new Date(event.starts_at)).toUpperCase()
        : 'EVENT';

    return `
        <div class="relative h-44 overflow-hidden" style="background:linear-gradient(135deg, ${palette[0]} 0%, ${palette[1]} 70%, ${palette[2]} 140%)">
            <div class="absolute -right-10 -top-12 size-36 rounded-full border-[18px] border-white/10"></div>
            <div class="absolute -bottom-16 -left-10 size-40 rounded-full bg-white/10"></div>
            <div class="absolute left-5 top-5 flex items-center gap-2 rounded-full bg-white/95 px-3 py-1.5 shadow-sm">
                <span class="size-2 rounded-full" style="background:${palette[1]}"></span>
                <span class="text-[11px] font-black uppercase tracking-[0.16em] text-campus-900">CampusEvent</span>
            </div>
            <div class="absolute inset-x-5 bottom-5 flex items-end justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-white/75">${escapeHtml(month)}</p>
                    <p class="mt-1 max-w-[230px] text-xl font-black leading-tight text-white drop-shadow-sm">${escapeHtml(eventInitials(event.name))}</p>
                </div>
                <div class="grid size-16 shrink-0 place-items-center rounded-2xl border border-white/30 bg-white/15 text-center backdrop-blur-sm">
                    <div>
                        <p class="text-2xl font-black leading-none text-white">${escapeHtml(day)}</p>
                        <p class="mt-1 text-[10px] font-bold uppercase text-white/75">${escapeHtml(month)}</p>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function eventCardArtwork(event) {
    const startsAt = event.starts_at ? new Date(event.starts_at) : null;
    const hasValidStart = startsAt && !Number.isNaN(startsAt.getTime());
    const day = hasValidStart
        ? new Intl.DateTimeFormat('id-ID', { day: '2-digit', timeZone: 'Asia/Makassar' }).format(startsAt)
        : '--';
    const month = hasValidStart
        ? new Intl.DateTimeFormat('id-ID', { month: 'short', timeZone: 'Asia/Makassar' }).format(startsAt).toUpperCase()
        : 'TBD';

    return `
        <div class="relative h-44 overflow-hidden bg-gradient-to-br from-[#25134D] via-[#452080] to-[#6638C8]">
            <div class="pointer-events-none absolute -right-10 -top-12 size-36 rounded-full border-[18px] border-white/10" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 left-[28%] size-40 rounded-full bg-white/10" aria-hidden="true"></div>
            <div class="pointer-events-none absolute right-24 top-16 size-14 rounded-full border border-white/10" aria-hidden="true"></div>
            <div class="relative flex h-full flex-col justify-between p-5">
                <div class="flex items-start justify-between gap-3">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/95 px-3 py-1.5 shadow-sm">
                        <span class="size-2 rounded-full bg-coral-500" aria-hidden="true"></span>
                        <span class="text-[10px] font-black uppercase tracking-[0.16em] text-campus-900">Campus Event</span>
                    </span>
                    <div class="grid size-[4.5rem] shrink-0 place-items-center rounded-2xl border border-white/35 bg-white/20 text-center shadow-lg shadow-violet-950/10 backdrop-blur-sm">
                        <div>
                            <p class="text-[1.7rem] font-black leading-none text-white">${escapeHtml(day)}</p>
                            <p class="mt-1 text-[11px] font-bold uppercase tracking-wide text-white/90">${escapeHtml(month)}</p>
                        </div>
                    </div>
                </div>
                <p class="pointer-events-none text-5xl font-black leading-none tracking-tighter text-white/[0.12] sm:text-6xl" aria-hidden="true">${escapeHtml(eventInitials(event.name))}</p>
            </div>
        </div>
    `;
}

function ticketPoster(event) {
    const name = String(event?.name || 'Event Kampus');

    return `
        <div class="relative aspect-[16/9] overflow-hidden bg-gradient-to-br from-[#25134D] via-[#452080] to-[#6638C8]">
            <div class="pointer-events-none absolute -right-14 -top-20 size-64 rounded-full border-[30px] border-white/[0.06]"></div>
            <div class="pointer-events-none absolute -bottom-24 left-[38%] size-56 rounded-full bg-coral-500/15 blur-2xl"></div>
            <div class="pointer-events-none absolute bottom-5 right-[26%] size-20 rounded-full border border-white/10"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-8 left-4 text-[9rem] font-black leading-none tracking-tighter text-white/[0.055] sm:left-6 sm:text-[11rem]">
                ${escapeHtml(eventInitials(name))}
            </div>
            <div class="relative flex h-full flex-col justify-between p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-black/15 px-3 py-1.5 text-[9px] font-black uppercase tracking-[0.16em] text-violet-100 backdrop-blur-sm">
                                <span class="size-1.5 rounded-full bg-coral-500"></span>
                        CampusEvent · Artwork
                    </span>
                            <span class="rounded-full border border-white/15 bg-black/15 px-3 py-1.5 text-[9px] font-bold uppercase tracking-[0.14em] text-violet-100/80 backdrop-blur-sm">
                        Digital ticket
                    </span>
                </div>
                <p class="max-w-[85%] text-sm font-bold leading-snug text-white/90 sm:text-base">${escapeHtml(name)}</p>
            </div>
        </div>
    `;
}

function eventCard(event) {
    const label = event.label_katalog || event.status;
    const labelStyle = label === 'Dibatalkan'
        ? 'border-red-200 bg-red-50 text-red-700'
        : label === 'Kuota Penuh'
            ? 'border-amber-200 bg-amber-50 text-amber-700'
            : 'border-emerald-200 bg-emerald-50 text-emerald-700';

    return `
        <article class="group overflow-hidden rounded-3xl border border-[#e9e1f8] bg-white shadow-[0_16px_38px_rgba(37,19,77,0.09)] transition duration-300 hover:-translate-y-1 hover:border-campus-100 hover:shadow-[0_22px_48px_rgba(37,19,77,0.16)]">
            ${eventCardArtwork(event)}
            <div class="bg-gradient-to-b from-white to-[#F1ECFF]/45 p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="badge border ${labelStyle}">${escapeHtml(label)}</span>
                    <span class="rounded-full border border-[#B9A4F5]/45 bg-campus-50 px-3 py-1.5 text-xs font-bold text-campus-700">${escapeHtml(event.remaining_quota ?? '-')} / ${escapeHtml(event.quota ?? '-')} kuota</span>
                </div>
                <h3 class="mt-4 min-h-14 text-xl font-black leading-7 tracking-tight text-campus-900">${escapeHtml(event.name)}</h3>
                <dl class="mt-4 space-y-3 text-sm text-slate-500">
                    <div class="flex gap-3">
                        <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl border border-[#B9A4F5]/40 bg-[#F1ECFF] text-campus-600" aria-hidden="true">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3.5" y="5" width="17" height="16" rx="2.5"/><path stroke-linecap="round" d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17"/></svg>
                        </span>
                        <div class="min-w-0"><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Tanggal &amp; waktu</dt><dd class="mt-0.5 break-words font-semibold text-campus-900">${escapeHtml(formatDate(event.starts_at))}</dd></div>
                    </div>
                    <div class="flex gap-3">
                        <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl border border-[#B9A4F5]/40 bg-[#F1ECFF] text-campus-600" aria-hidden="true">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10c0 5-7.5 11-7.5 11S4.5 15 4.5 10a7.5 7.5 0 1 1 15 0Z"/><circle cx="12" cy="10" r="2.3"/></svg>
                        </span>
                        <div class="min-w-0"><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Lokasi</dt><dd class="mt-0.5 break-words font-semibold text-campus-900">${escapeHtml(event.location)}</dd></div>
                    </div>
                    <div class="flex gap-3">
                        <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl border border-[#B9A4F5]/40 bg-[#F1ECFF] text-campus-600" aria-hidden="true">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3.25"/><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 20v-1.5A5.5 5.5 0 0 1 9 13h.5a5.5 5.5 0 0 1 5.5 5.5V20M16 5.2a3.3 3.3 0 0 1 0 6.4m1.5 2a5 5 0 0 1 3 4.6V20"/></svg>
                        </span>
                        <div class="min-w-0"><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Penyelenggara</dt><dd class="mt-0.5 break-words font-semibold text-campus-900">${escapeHtml(event.organizer)}</dd></div>
                    </div>
                </dl>
                <a href="${appPath(`/events/${encodeURIComponent(event.id)}`)}" class="btn-coral mt-5 w-full">Lihat Detail</a>
            </div>
        </article>
    `;
}

async function initLanding() {
    const container = document.querySelector('#landing-events');
    if (!container) return;

    try {
        const payload = await api('/events');
        const events = payload.data || [];
        document.querySelector('#landing-event-count')?.replaceChildren(String(events.length));
        container.innerHTML = events.slice(0, 6).map(eventCard).join('') || `
            <div class="card col-span-full px-6 py-12 text-center md:col-span-2 lg:col-span-3">
                <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-campus-50 text-2xl font-black text-campus-600">CE</div>
                <h3 class="mt-5 text-xl font-black text-campus-900">Belum ada event kampus</h3>
                <p class="mt-2 text-sm text-slate-500">Event yang dibuat admin akan tampil otomatis di sini.</p>
                <a href="${appPath('/login')}" class="btn-primary mt-5">Masuk sebagai Admin</a>
            </div>
        `;
    } catch (error) {
        container.innerHTML = `<div class="alert border-red-200 bg-red-50 text-red-700">${escapeHtml(error.message)}</div>`;
    }
}

async function initEventsPage() {
    const grid = document.querySelector('#events-grid');
    if (!grid) return;

    let events = [];
    const resultCount = document.querySelector('#event-result-count');
    try {
        const payload = await api('/events');
        events = payload.data || [];
        renderEvents(events);
    } catch (error) {
        grid.innerHTML = `<div class="alert border-red-200 bg-red-50 text-red-700">${escapeHtml(error.message)}</div>`;
    }

    document.querySelector('#event-search')?.addEventListener('input', (event) => {
        const term = event.target.value.toLowerCase();
        const filtered = events.filter((item) =>
            item.name?.toLowerCase().includes(term)
            || item.location?.toLowerCase().includes(term)
            || item.organizer?.toLowerCase().includes(term)
        );
        renderEvents(filtered, term);
    });

    function renderEvents(items, searchTerm = '') {
        const isSingleResult = items.length === 1;
        grid.classList.toggle('md:grid-cols-2', !isSingleResult);
        grid.classList.toggle('lg:grid-cols-3', !isSingleResult);
        grid.classList.toggle('max-w-xl', isSingleResult);
        grid.classList.toggle('mx-auto', isSingleResult);

        if (resultCount) {
            resultCount.textContent = items.length
                ? `${items.length} event ditemukan`
                : searchTerm
                    ? 'Tidak ada event yang cocok'
                    : '0 event tersedia';
        }

        if (items.length) {
            grid.innerHTML = items.map(eventCard).join('');
            return;
        }

        if (searchTerm && events.length > 0) {
            grid.innerHTML = `
                <div class="card col-span-full px-6 py-14 text-center md:col-span-2 lg:col-span-3">
                    <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-campus-50 text-2xl font-black text-campus-600">CE</div>
                    <h2 class="mt-5 text-xl font-black text-campus-900">Event tidak ditemukan</h2>
                    <p class="mt-2 text-sm text-slate-500">Coba kata kunci nama, lokasi, atau penyelenggara yang lain.</p>
                </div>
            `;
            return;
        }

        grid.innerHTML = `
            <div class="card col-span-full px-6 py-14 text-center md:col-span-2 lg:col-span-3">
                <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-campus-50 text-2xl font-black text-campus-600">CE</div>
                <h2 class="mt-5 text-xl font-black text-campus-900">Belum ada event kampus</h2>
                <p class="mt-2 text-sm text-slate-500">Event akan muncul setelah admin membuatnya melalui dashboard admin.</p>
                <a href="${appPath('/login')}" class="btn-primary mt-5">Masuk sebagai Admin</a>
            </div>
        `;
    }
}

async function initEventDetail() {
    const detail = document.querySelector('#event-detail');
    if (!detail) return;

    const eventId = detail.dataset.eventId;
    try {
        const payload = await api(`/events/${eventId}`);
        const event = payload.data;
        const auth = getAuth();
        const quota = Number(event.quota);
        const remainingQuota = Number(event.remaining_quota);
        const availabilityPercent = Number.isFinite(quota) && quota > 0 && Number.isFinite(remainingQuota)
            ? Math.max(0, Math.min(100, (remainingQuota / quota) * 100))
            : 0;

        detail.innerHTML = `
            <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(18rem,.7fr)]">
                <article class="card min-w-0 overflow-hidden">
                    ${eventPoster(event)}
                    <div class="p-5 sm:p-8">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge border border-campus-100 bg-campus-50 text-campus-700">${escapeHtml(event.label_katalog)}</span>
                            <span class="text-xs font-semibold text-slate-400">Event kampus</span>
                        </div>
                        <h1 class="mt-4 break-words text-3xl font-black leading-tight tracking-tight text-campus-900 sm:text-4xl">${escapeHtml(event.name)}</h1>
                        <p class="mt-4 leading-7 text-slate-500">${escapeHtml(event.description)}</p>
                        <dl class="mt-7 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl bg-[#F1ECFF] p-4"><dt class="text-[11px] font-black uppercase tracking-wide text-campus-500">Penyelenggara</dt><dd class="mt-1 font-bold text-campus-900">${escapeHtml(event.organizer)}</dd></div>
                            <div class="rounded-2xl bg-[#fff3ec] p-4"><dt class="text-[11px] font-black uppercase tracking-wide text-[#d66b43]">Lokasi</dt><dd class="mt-1 font-bold text-campus-900">${escapeHtml(event.location)}</dd></div>
                            <div class="rounded-2xl border border-[#e9e1f8] bg-white p-4"><dt class="text-[11px] font-black uppercase tracking-wide text-slate-400">Mulai</dt><dd class="mt-1 font-bold text-campus-900">${escapeHtml(formatDate(event.starts_at))}</dd></div>
                            <div class="rounded-2xl border border-[#e9e1f8] bg-white p-4"><dt class="text-[11px] font-black uppercase tracking-wide text-slate-400">Selesai</dt><dd class="mt-1 font-bold text-campus-900">${escapeHtml(formatDate(event.ends_at))}</dd></div>
                        </dl>
                    </div>
                </article>
                <aside class="card h-fit overflow-hidden">
                    <div class="bg-gradient-to-br from-campus-900 to-campus-700 p-5 text-white sm:p-6">
                        <p class="text-xs font-black uppercase tracking-[0.18em] text-violet-200">Kuota tersedia</p>
                        <p class="mt-2 text-4xl font-black">${event.remaining_quota}<span class="text-base font-bold text-violet-200"> / ${event.quota}</span></p>
                        <div class="mt-4 h-2 overflow-hidden rounded-full bg-white/15">
                            <div class="h-full rounded-full bg-coral-500" style="width:${availabilityPercent}%"></div>
                        </div>
                    </div>
                    <div class="p-5 sm:p-6">
                    <p class="text-sm leading-6 text-slate-500">Amankan tempatmu dan simpan tiket digital setelah pendaftaran berhasil.</p>
                    <div id="register-event-alert" class="mt-5"></div>
                    <button id="register-event-button" class="btn-coral mt-4 w-full" type="button">
                        Daftar Event
                    </button>
                    </div>
                </aside>
            </div>
        `;

        const button = document.querySelector('#register-event-button');
        const canRegister = event.status === 'aktif'
            && event.deleted_at === null
            && event.remaining_quota > 0
            && new Date(event.starts_at).getTime() > Date.now();

        if (!canRegister) {
            button.disabled = true;
            button.textContent = event.label_katalog === 'Dibatalkan'
                ? 'Event Dibatalkan'
                : 'Pendaftaran Ditutup';
        }

        button.addEventListener('click', async () => {
            if (!auth?.token) {
                location.href = appPath('/login');
                return;
            }
            if (auth.user?.role !== 'mahasiswa') {
                document.querySelector('#register-event-alert').innerHTML =
                    alertMarkup('Hanya akun mahasiswa yang dapat mendaftar event.');
                return;
            }

            const restore = buttonLoading(button, 'Memproses...');
            try {
                const result = await api(`/events/${eventId}/registrations`, { method: 'POST', body: '{}' });
                restore();
                const ticketId = result.data.ticket.id;
                location.href = appPath(`/tickets/${ticketId}`);
            } catch (error) {
                restore();
                document.querySelector('#register-event-alert').innerHTML =
                    alertMarkup(error.payload?.message || error.message);
            }
        });
    } catch (error) {
        detail.innerHTML = `<div class="alert border-red-200 bg-red-50 text-red-700">${escapeHtml(error.message)}</div>`;
    }
}

async function initLogin() {
    const form = document.querySelector('#login-form');
    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const restore = buttonLoading(button, 'Memproses...');
        const data = Object.fromEntries(new FormData(form));

        try {
            const payload = await api('/login', {
                method: 'POST',
                body: JSON.stringify(data),
            }, '');
            setAuth({ token: payload.data.token, user: payload.data.user });
            restore();

            const route = payload.data.user.role === 'admin'
                ? appPath('/admin')
                : payload.data.user.role === 'panitia'
                    ? appPath('/panitia')
                    : appPath('/dashboard');
            location.href = route;
        } catch (error) {
            restore();
            const message = error.status === 429
                ? 'Permintaan terlalu sering. Demi keamanan akun, silakan tunggu beberapa saat sebelum mencoba login kembali.'
                : error.payload?.message || error.message;
            document.querySelector('#login-alert').innerHTML =
                alertMarkup(message);
        }
    });
}

async function initRegister() {
    const form = document.querySelector('#register-form');
    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const restore = buttonLoading(button, 'Memproses...');
        const data = Object.fromEntries(new FormData(form));
        data.nim = String(data.nim || '').trim();
        data.name = String(data.name || '').trim();

        if (!/^[A-Za-z0-9]+$/.test(data.nim)) {
            restore();
            document.querySelector('#register-alert').innerHTML =
                alertMarkup('NIM hanya boleh memuat huruf dan angka.');
            return;
        }

        if (data.password.length < 6) {
            restore();
            document.querySelector('#register-alert').innerHTML =
                alertMarkup('Password minimal 6 karakter.');
            return;
        }

        if (data.password !== data.password_confirmation) {
            restore();
            document.querySelector('#register-alert').innerHTML =
                alertMarkup('Konfirmasi password tidak sama.');
            return;
        }

        try {
            await api('/auth/register', {
                method: 'POST',
                body: JSON.stringify(data),
            });
            restore();
            document.querySelector('#register-alert').innerHTML =
                alertMarkup('Registrasi berhasil. Silakan masuk.', 'success');
            setTimeout(() => { location.href = appPath('/login'); }, 900);
        } catch (error) {
            restore();
            const payload = error.payload;
            const message = payload?.errors
                ? Object.values(payload.errors).flat().join(' ')
                : payload?.message || error.message;
            document.querySelector('#register-alert').innerHTML = alertMarkup(message);
        }
    });
}

async function initStudentDashboard() {
    const container = document.querySelector('#student-registrations');
    if (!container) return;
    if (!requireRole('mahasiswa')) return;

    const auth = getAuth();
    document.querySelector('#student-greeting').textContent =
        `Halo, ${auth.user.name}`;

    document.querySelector('#logout-button')?.addEventListener('click', logout);

    try {
        const payload = await api('/me/registrations');
        const registrations = payload.data || [];
        document.querySelector('#student-registration-count').textContent = registrations.length;

        container.innerHTML = registrations.length
            ? registrations.map((registration) => `
                <article class="flex flex-col gap-3 rounded-2xl border border-[#e9e1f8] bg-gradient-to-r from-white to-[#F1ECFF]/45 p-4 shadow-sm transition hover:border-campus-100 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-black text-campus-900">${escapeHtml(registration.event?.name || 'Event')}</p>
                        <p class="mt-1 text-sm text-slate-500">${escapeHtml(formatDate(registration.registered_at))}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="badge ${registration.status_tampilan === 'tidak_berlaku' ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'}">
                            ${escapeHtml(ticketStatusLabel(registration.status_tampilan))}
                        </span>
                        ${registration.ticket_id ? `<a class="text-sm font-bold text-campus-600 hover:text-campus-800" href="${appPath(`/tickets/${encodeURIComponent(registration.ticket_id)}`)}">Lihat tiket QR</a>` : ''}
                    </div>
                </article>
            `).join('')
            : '<p class="rounded-2xl border border-dashed border-campus-100 bg-[#F1ECFF]/50 p-6 text-center text-sm text-slate-500">Belum ada pendaftaran event.</p>';
    } catch (error) {
        container.innerHTML = alertMarkup(error.payload?.message || error.message);
    }
}

function filterParticipants(participants, searchTerm) {
    const term = String(searchTerm || '').trim().toLowerCase();
    if (!term) return participants;

    return participants.filter((participant) =>
        String(participant.name || '').toLowerCase().includes(term)
        || String(participant.nim || '').toLowerCase().includes(term)
    );
}

function participantListMarkup(participants, filteredParticipants) {
    if (!participants.length) {
        return '<p class="rounded-2xl border border-dashed border-campus-100 bg-[#F1ECFF]/50 p-6 text-center text-sm text-slate-500">Belum ada peserta terdaftar pada event ini.</p>';
    }

    if (!filteredParticipants.length) {
        return '<p class="rounded-2xl border border-dashed border-campus-100 bg-[#F1ECFF]/50 p-6 text-center text-sm text-slate-500">Tidak ada peserta yang cocok dengan pencarian nama atau NIM.</p>';
    }

    return `
        <div class="overflow-x-auto rounded-2xl border border-[#e9e1f8]">
            <table class="w-full min-w-[72rem] text-left text-sm">
                <thead class="border-b border-[#e9e1f8] bg-[#F1ECFF] text-xs uppercase text-campus-700">
                    <tr>
                        <th class="px-4 py-3">Nama Mahasiswa</th>
                        <th class="px-4 py-3">NIM</th>
                        <th class="px-4 py-3">Event</th>
                        <th class="px-4 py-3">Tanggal Pendaftaran</th>
                        <th class="px-4 py-3">Status Pendaftaran</th>
                        <th class="px-4 py-3">Status Check-in</th>
                        <th class="px-4 py-3">Waktu Check-in</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    ${filteredParticipants.map((participant) => {
                        const checkedIn = participant.check_in_status === 'sudah_check_in'
                            || participant.ticket_status === 'sudah_check_in';
                        const registrationStatus = participant.registration_status === 'terdaftar'
                            ? 'Terdaftar'
                            : 'Tidak tersedia';

                        return `
                            <tr>
                                <td class="px-4 py-3 font-semibold text-campus-900">${escapeHtml(participant.name || '-')}</td>
                                <td class="px-4 py-3 text-slate-600">${escapeHtml(participant.nim || '-')}</td>
                                <td class="px-4 py-3 text-slate-600">${escapeHtml(participant.event_name || '-')}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">${escapeHtml(formatDate(participant.registered_at))}</td>
                                <td class="px-4 py-3"><span class="badge border border-emerald-200 bg-emerald-50 text-emerald-700">${escapeHtml(registrationStatus)}</span></td>
                                <td class="px-4 py-3"><span class="badge border ${checkedIn ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-[#B9A4F5]/50 bg-[#F1ECFF] text-campus-700'}">${checkedIn ? 'Sudah Check-in' : 'Belum Check-in'}</span></td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">${escapeHtml(participant.checked_in_at ? formatDate(participant.checked_in_at) : '-')}</td>
                            </tr>
                        `;
                    }).join('')}
                </tbody>
            </table>
        </div>
    `;
}

function initAdminParticipants(initialEvents) {
    const eventSelect = document.querySelector('#admin-participant-event');
    const searchInput = document.querySelector('#admin-participant-search');
    const count = document.querySelector('#admin-participant-count');
    const participantsContainer = document.querySelector('#admin-participants');
    if (!eventSelect || !searchInput || !count || !participantsContainer) return () => {};

    let participants = [];
    let requestVersion = 0;
    let isLoading = false;

    const renderParticipants = () => {
        if (isLoading) return;

        const filtered = filterParticipants(participants, searchInput.value);
        count.textContent = participants.length
            ? `${filtered.length} dari ${participants.length} peserta`
            : '0 peserta';
        participantsContainer.innerHTML = participantListMarkup(participants, filtered);
    };

    const loadParticipants = async (eventId) => {
        if (!eventId) {
            requestVersion++;
            isLoading = false;
            participants = [];
            count.textContent = '0 peserta';
            participantsContainer.innerHTML = '<p class="text-sm text-slate-500">Pilih event untuk memuat daftar peserta.</p>';
            return;
        }

        const version = ++requestVersion;
        const selectedEventId = String(eventId);
        isLoading = true;
        participants = [];
        count.textContent = '';
        participantsContainer.innerHTML = '<p class="text-sm text-slate-500">Memuat daftar peserta...</p>';

        try {
            const payload = await api(`/events/${encodeURIComponent(selectedEventId)}/participants`);
            if (version !== requestVersion || eventSelect.value !== selectedEventId) return;
            isLoading = false;
            participants = payload.data || [];
            renderParticipants();
        } catch (error) {
            if (version !== requestVersion || eventSelect.value !== selectedEventId) return;
            isLoading = false;
            participantsContainer.innerHTML = alertMarkup(error.payload?.message || error.message);
        }
    };

    const updateEvents = (events) => {
        const previousEventId = eventSelect.value;
        eventSelect.innerHTML = events.length
            ? '<option value="">Pilih event</option>' + events.map((event) =>
                `<option value="${escapeHtml(event.id)}">${escapeHtml(event.name)}</option>`
            ).join('')
            : '<option value="">Belum ada event</option>';

        const selectedEventId = events.some((event) => String(event.id) === previousEventId)
            ? previousEventId
            : String(events[0]?.id || '');
        eventSelect.value = selectedEventId;

        if (selectedEventId) {
            loadParticipants(selectedEventId);
            return;
        }

        requestVersion++;
        isLoading = false;
        participants = [];
        count.textContent = '0 peserta';
        participantsContainer.innerHTML = '<p class="text-sm text-slate-500">Belum ada event untuk ditampilkan.</p>';
    };

    eventSelect.addEventListener('change', () => {
        searchInput.value = '';
        loadParticipants(eventSelect.value);
    });
    searchInput.addEventListener('input', renderParticipants);
    updateEvents(initialEvents);

    return updateEvents;
}

async function initAdminDashboard() {
    const container = document.querySelector('#admin-events');
    if (!container) return;
    if (!requireRole('admin')) return;

    document.querySelector('#admin-logout')?.addEventListener('click', logout);

    let events = [];
    let updateParticipantEvents = null;
    const editDialog = document.querySelector('#admin-edit-event-dialog');
    const editForm = document.querySelector('#admin-edit-event-form');
    const showEventMessage = (message, type = 'error') => {
        const alert = document.querySelector('#admin-event-alert');
        if (alert) alert.innerHTML = alertMarkup(message, type);
    };
    const requestErrorMessage = (error) => {
        const payload = error.payload;
        return payload?.errors
            ? Object.values(payload.errors).flat().join(' ')
            : payload?.message || error.message;
    };

    const loadEvents = async () => {
        container.innerHTML = '<p class="text-sm text-slate-500">Memuat event...</p>';
        try {
            const payload = await api('/events');
            events = payload.data || [];
            const availableQuota = events.reduce((total, event) => {
                const remaining = Number(event.remaining_quota);
                return total + (Number.isFinite(remaining) ? remaining : 0);
            }, 0);
            document.querySelector('#admin-stat-total')?.replaceChildren(String(events.length));
            document.querySelector('#admin-stat-active')?.replaceChildren(String(events.filter((event) => event.status === 'aktif').length));
            document.querySelector('#admin-stat-quota')?.replaceChildren(String(availableQuota));
            updateParticipantEvents?.(events);
            container.innerHTML = events.length
                ? events.map((event) => {
                    const hasParticipants = Number(event.registrations_count) > 0;
                    const alreadyCancelled = event.status === 'dibatalkan';

                    return `
                        <article class="rounded-xl border border-[#e9e1f8] bg-gradient-to-r from-white to-[#F1ECFF]/60 p-4 shadow-sm">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-black text-campus-900">${escapeHtml(event.name)}</p>
                                    <p class="mt-1 text-sm text-slate-500">${escapeHtml(formatDate(event.starts_at))} - ${escapeHtml(event.location)}</p>
                                    <p class="mt-2 text-xs font-bold text-campus-500">Kuota ${event.remaining_quota}/${event.quota} · ${Number(event.registrations_count) || 0} peserta · ${escapeHtml(event.status)}</p>
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-2">
                                    <button class="btn-secondary admin-event-edit" type="button" data-id="${event.id}">Edit Event</button>
                                    ${hasParticipants && alreadyCancelled
                                        ? '<button class="btn-secondary" type="button" disabled>Sudah Dibatalkan</button>'
                                        : `<button class="${hasParticipants ? 'btn-secondary' : 'btn-coral'} admin-event-remove" type="button" data-id="${event.id}">
                                            ${hasParticipants ? 'Batalkan Event' : 'Hapus Event'}
                                        </button>`}
                                </div>
                            </div>
                        </article>
                    `;
                }).join('')
                : '<p class="text-sm text-slate-500">Belum ada event.</p>';

            container.querySelectorAll('.admin-event-edit').forEach((button) => {
                button.addEventListener('click', async () => {
                    const restore = buttonLoading(button, 'Memuat...');
                    try {
                        const payload = await api(`/events/${encodeURIComponent(button.dataset.id)}`);
                        const event = payload.data;
                        editForm.dataset.eventId = event.id;
                        editForm.querySelector('[name="name"]').value = event.name;
                        editForm.querySelector('[name="description"]').value = event.description;
                        editForm.querySelector('[name="organizer"]').value = event.organizer;
                        editForm.querySelector('[name="location"]').value = event.location;
                        editForm.querySelector('[name="starts_at"]').value = dateTimeLocalInWita(event.starts_at);
                        editForm.querySelector('[name="ends_at"]').value = dateTimeLocalInWita(event.ends_at);
                        editForm.querySelector('[name="quota"]').value = event.quota;
                        editForm.querySelector('#admin-edit-event-alert').replaceChildren();
                        editDialog.showModal();
                    } catch (error) {
                        showEventMessage(requestErrorMessage(error));
                    } finally {
                        restore();
                    }
                });
            });

            container.querySelectorAll('.admin-event-remove').forEach((button) => {
                button.addEventListener('click', async () => {
                    const event = events.find((item) => String(item.id) === button.dataset.id);
                    if (!event) return;

                    const hasParticipants = Number(event.registrations_count) > 0;
                    const action = hasParticipants ? 'membatalkan' : 'menghapus';
                    const message = hasParticipants
                        ? `Event "${event.name}" memiliki ${event.registrations_count} peserta. Event akan dibatalkan; data peserta dan tiket tetap dipertahankan. Lanjutkan?`
                        : `Hapus event "${event.name}"? Event akan dihapus dari katalog dan tidak dapat didaftarkan lagi. Lanjutkan?`;

                    if (!confirm(message)) return;

                    const restore = buttonLoading(button, hasParticipants ? 'Membatalkan...' : 'Menghapus...');
                    try {
                        if (hasParticipants) {
                            await api(`/events/${event.id}`, {
                                method: 'PATCH',
                                body: JSON.stringify({ status: 'dibatalkan' }),
                            });
                        } else {
                            await api(`/events/${event.id}`, { method: 'DELETE' });
                        }
                        showEventMessage(`Event berhasil ${action}.`, 'success');
                        await loadEvents();
                    } catch (error) {
                        showEventMessage(requestErrorMessage(error));
                        await loadEvents();
                    } finally {
                        restore();
                    }
                });
            });
        } catch (error) {
            container.innerHTML = alertMarkup(error.payload?.message || error.message);
        }
    };

    document.querySelector('#admin-refresh')?.addEventListener('click', loadEvents);
    await loadEvents();
    updateParticipantEvents = initAdminParticipants(events);
    initConcurrencyDemo();

    editDialog?.querySelectorAll('.admin-edit-event-close').forEach((button) => {
        button.addEventListener('click', () => editDialog.close());
    });
    editDialog?.addEventListener('click', (event) => {
        if (event.target === editDialog) editDialog.close();
    });

    editForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = editForm.querySelector('button[type="submit"]');
        const restore = buttonLoading(button, 'Menyimpan...');
        const data = Object.fromEntries(new FormData(editForm));
        data.quota = Number(data.quota);

        try {
            await api(`/events/${encodeURIComponent(editForm.dataset.eventId)}`, {
                method: 'PATCH',
                body: JSON.stringify(data),
            });
            editDialog.close();
            showEventMessage('Perubahan event berhasil disimpan.', 'success');
            await loadEvents();
        } catch (error) {
            editForm.querySelector('#admin-edit-event-alert').innerHTML =
                alertMarkup(requestErrorMessage(error));
        } finally {
            restore();
        }
    });

    const form = document.querySelector('#admin-event-form');
    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const restore = buttonLoading(button, 'Menyimpan...');
        const data = Object.fromEntries(new FormData(form));
        data.quota = Number(data.quota);

        try {
            await api('/events', {
                method: 'POST',
                body: JSON.stringify(data),
            });
            restore();
            showEventMessage('Event berhasil dibuat.', 'success');
            form.reset();
            await loadEvents();
        } catch (error) {
            restore();
            showEventMessage(requestErrorMessage(error));
        }
    });
}

function initConcurrencyDemo() {
    const button = document.querySelector('#run-concurrency-demo');
    const resultsContainer = document.querySelector('#concurrency-demo-results');
    const alertContainer = document.querySelector('#concurrency-demo-alert');
    const totalSummary = document.querySelector('#concurrency-demo-total');
    const quotaSummary = document.querySelector('#concurrency-demo-quota');
    if (!button || !resultsContainer || !alertContainer || !totalSummary || !quotaSummary) return;

    let isRunning = false;
    button.addEventListener('click', async () => {
        if (isRunning || button.disabled) return;
        if (!confirm('Simulasi akan membuat 100 akun sementara dan satu event khusus. Data tersebut akan dibersihkan setelah pengujian. Lanjutkan?')) {
            return;
        }

        const restore = buttonLoading(button, 'Menjalankan 100 request paralel...');
        isRunning = true;
        alertContainer.innerHTML = '';
        totalSummary.textContent = 'Sedang diuji';
        quotaSummary.textContent = 'Menunggu hasil';
        resultsContainer.innerHTML = '<p class="text-sm text-slate-500">Menyiapkan data sementara, mengirim request ke API, memverifikasi database, lalu membersihkan data...</p>';

        try {
            const payload = await api('/admin/concurrency-demo', {
                method: 'POST',
                body: '{}',
            });
            const result = payload.data;
            const testQuota = Number.isFinite(result.registrations_created) && Number.isFinite(result.remaining_quota)
                ? result.registrations_created + result.remaining_quota
                : null;
            totalSummary.textContent = result.total_requests ?? 'Tidak terverifikasi';
            quotaSummary.textContent = testQuota ?? 'Tidak terverifikasi';
            alertContainer.innerHTML = alertMarkup(payload.message, result.passed ? 'success' : 'error');
            const workerCounts = Object.entries(result.requests_per_worker || {})
                .map(([port, count]) => `${escapeHtml(port)}: ${escapeHtml(count)}`)
                .join(' · ');
            const cleanupSucceeded = Boolean(result.cleanup?.success);

            resultsContainer.innerHTML = `
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Total request</p><p class="mt-2 text-2xl font-black text-campus-900">${escapeHtml(result.total_requests ?? '—')}</p></div>
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/70 p-4 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Berhasil · HTTP 201</p><p class="mt-2 text-2xl font-black text-emerald-900">${escapeHtml(result.successful ?? '—')}</p></div>
                    <div class="rounded-2xl border border-amber-100 bg-amber-50/70 p-4 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-amber-700">Ditolak · HTTP 409</p><p class="mt-2 text-2xl font-black text-amber-900">${escapeHtml(result.rejected ?? '—')}</p></div>
                    <div class="rounded-2xl border border-[#e7dcfa] bg-[#F1ECFF] p-4 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-campus-700">Sisa kuota</p><p class="mt-2 text-2xl font-black text-campus-900">${escapeHtml(result.remaining_quota ?? 'Tidak terverifikasi')}</p></div>
                    <div class="rounded-2xl border border-[#f9ddcf] bg-[#fff3ec] p-4 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-[#d66b43]">Tiket dibuat</p><p class="mt-2 text-2xl font-black text-campus-900">${escapeHtml(result.tickets_created ?? 'Tidak terverifikasi')}</p></div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="badge border ${result.overselling ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'}">
                        Overselling · ${result.overselling ? 'TERJADI' : 'TIDAK TERJADI'}
                    </span>
                    <span class="badge border ${cleanupSucceeded ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700'}">
                        Cleanup · ${cleanupSucceeded ? 'Berhasil' : 'Perlu ditindaklanjuti'}
                    </span>
                </div>
                <div class="mt-4 grid gap-3 rounded-2xl border border-[#e9e1f8] bg-[#faf8ff] p-4 text-xs sm:grid-cols-2 lg:grid-cols-3">
                    <div><p class="font-bold uppercase tracking-wide text-slate-400">Waktu request</p><p class="mt-1 font-semibold text-campus-900">${escapeHtml(result.duration_ms ?? '—')} ms</p></div>
                    <div><p class="font-bold uppercase tracking-wide text-slate-400">p95 / p99</p><p class="mt-1 font-semibold text-campus-900">${escapeHtml(result.p95_ms ?? '—')} / ${escapeHtml(result.p99_ms ?? '—')} ms</p></div>
                    <div><p class="font-bold uppercase tracking-wide text-slate-400">Respons tak terduga</p><p class="mt-1 font-semibold text-campus-900">${escapeHtml(result.unexpected_responses ?? '—')}</p></div>
                    <div><p class="font-bold uppercase tracking-wide text-slate-400">Pendaftaran</p><p class="mt-1 font-semibold text-campus-900">${escapeHtml(result.registrations_created ?? '—')}</p></div>
                    <div><p class="font-bold uppercase tracking-wide text-slate-400">Pendaftaran ganda</p><p class="mt-1 font-semibold text-campus-900">${escapeHtml(result.duplicate_registrations ?? '—')}</p></div>
                    <div><p class="font-bold uppercase tracking-wide text-slate-400">Token QR unik</p><p class="mt-1 font-semibold text-campus-900">${escapeHtml(result.unique_qr_tokens ?? '—')}</p></div>
                    <div><p class="font-bold uppercase tracking-wide text-slate-400">Kuota negatif</p><p class="mt-1 font-semibold text-campus-900">${escapeHtml(result.negative_remaining_quota ?? '—')}</p></div>
                    <div class="sm:col-span-2"><p class="font-bold uppercase tracking-wide text-slate-400">Distribusi worker</p><p class="mt-1 break-words font-semibold text-campus-900">${workerCounts || '—'}</p></div>
                    <div class="sm:col-span-2 lg:col-span-3"><p class="font-bold uppercase tracking-wide text-slate-400">Run ID</p><p class="mt-1 break-all font-mono text-campus-900">${escapeHtml(result.run_id ?? '—')}</p></div>
                </div>
                <details class="mt-4 overflow-hidden rounded-2xl border border-slate-200">
                    <summary class="cursor-pointer bg-slate-50 px-4 py-3 text-sm font-bold text-campus-900 transition hover:bg-campus-50">Rincian seluruh respons HTTP</summary>
                    <div class="max-h-80 overflow-auto border-t border-slate-200">
                        <table class="w-full min-w-[38rem] text-left text-xs">
                            <thead class="sticky top-0 bg-[#F1ECFF] text-campus-700"><tr><th class="px-4 py-2">Request</th><th class="px-4 py-2">Worker</th><th class="px-4 py-2">HTTP</th><th class="px-4 py-2">Kode</th><th class="px-4 py-2">Durasi</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                ${result.responses.map((response) => `
                                    <tr>
                                        <td class="px-4 py-2">${escapeHtml(response.student_number)}</td>
                                        <td class="px-4 py-2">${escapeHtml(response.worker_port ?? '-')}</td>
                                        <td class="px-4 py-2">${escapeHtml(response.status ?? 'Gagal transport')}</td>
                                        <td class="px-4 py-2">${escapeHtml(response.error_code || '-')}</td>
                                        <td class="px-4 py-2">${escapeHtml(response.duration_ms ?? '-')} ms</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </details>
            `;
        } catch (error) {
            totalSummary.textContent = 'Tidak tersedia';
            quotaSummary.textContent = 'Tidak tersedia';
            resultsContainer.innerHTML = '';
            alertContainer.innerHTML = alertMarkup(error.payload?.message || error.message);
        } finally {
            restore();
            isRunning = false;
        }
    });
}

async function initPanitiaDashboard() {
    const container = document.querySelector('#panitia-events');
    const select = document.querySelector('#check-in-event');
    const searchInput = document.querySelector('#panitia-participant-search');
    const participantCount = document.querySelector('#panitia-participant-count');
    const participantsContainer = document.querySelector('#panitia-participants');
    const form = document.querySelector('#check-in-form');
    const tokenInput = document.querySelector('#check-in-token');
    const verifyButton = document.querySelector('#check-in-verify');
    const confirmButton = document.querySelector('#check-in-confirm');
    const previewContainer = document.querySelector('#check-in-preview');
    const alertContainer = document.querySelector('#check-in-alert');
    if (!container || !select || !searchInput || !participantCount || !participantsContainer
        || !form || !tokenInput || !verifyButton || !confirmButton || !previewContainer || !alertContainer) return;
    if (!requireRole('panitia')) return;

    document.querySelector('#panitia-logout')?.addEventListener('click', logout);

    let participants = [];
    let requestVersion = 0;
    let isLoading = false;
    let validatedToken = null;
    let validatedEventId = null;
    let tokenValidationVersion = 0;
    let isConfirmingCheckIn = false;
    const clearTokenValidation = () => {
        tokenValidationVersion++;
        validatedToken = null;
        validatedEventId = null;
        previewContainer.replaceChildren();
        previewContainer.classList.add('hidden');
        confirmButton.hidden = true;
        confirmButton.disabled = true;
    };

    tokenInput.addEventListener('input', () => {
        clearTokenValidation();
        alertContainer.replaceChildren();
    });

    const renderParticipants = () => {
        if (isLoading) return;

        const filtered = filterParticipants(participants, searchInput.value);
        participantCount.textContent = participants.length
            ? `${filtered.length} dari ${participants.length} peserta`
            : '0 peserta';
        participantsContainer.innerHTML = participantListMarkup(participants, filtered);
    };

    const loadParticipants = async (eventId) => {
        if (!eventId) {
            requestVersion++;
            isLoading = false;
            participants = [];
            participantCount.textContent = '';
            participantsContainer.innerHTML =
                '<p class="text-sm text-slate-500">Pilih event yang ditugaskan untuk melihat peserta dan status check-in.</p>';
            return;
        }

        const version = ++requestVersion;
        const selectedEventId = String(eventId);
        isLoading = true;
        participants = [];
        participantCount.textContent = '';
        participantsContainer.innerHTML = '<p class="text-sm text-slate-500">Memuat peserta...</p>';
        try {
            const payload = await api(`/events/${encodeURIComponent(selectedEventId)}/participants`);
            if (version !== requestVersion || select.value !== selectedEventId) return;
            isLoading = false;
            participants = payload.data || [];
            renderParticipants();
        } catch (error) {
            if (version !== requestVersion || select.value !== selectedEventId) return;
            isLoading = false;
            participantsContainer.innerHTML = alertMarkup(error.payload?.message || error.message);
        }
    };

    searchInput.addEventListener('input', renderParticipants);
    select.addEventListener('change', () => {
        searchInput.value = '';
        clearTokenValidation();
        alertContainer.replaceChildren();
        loadParticipants(select.value);
    });

    try {
        const payload = await api('/me/committees');
        const committees = payload.data || [];
        container.innerHTML = committees.length
            ? committees.map((committee) => `
                <button class="w-full rounded-xl border border-[#e9e1f8] bg-white p-3 text-left transition hover:border-campus-500 hover:bg-campus-50" type="button" data-event-id="${committee.event_id}">
                    <p class="font-bold text-campus-900">${escapeHtml(committee.event?.name || 'Event')}</p>
                    <p class="mt-1 text-xs text-slate-500">${escapeHtml(formatDate(committee.event?.starts_at))}</p>
                </button>
            `).join('')
            : '<p class="text-sm text-slate-500">Belum ada penugasan event.</p>';

        select.innerHTML = '<option value="">Pilih event</option>' + committees.map((committee) =>
            `<option value="${committee.event_id}">${escapeHtml(committee.event?.name || `Event ${committee.event_id}`)}</option>`
        ).join('');

        container.querySelectorAll('[data-event-id]').forEach((button) => {
            button.addEventListener('click', () => {
                select.value = button.dataset.eventId;
                select.dispatchEvent(new Event('change'));
            });
        });
    } catch (error) {
        container.innerHTML = alertMarkup(error.payload?.message || error.message);
    }

    verifyButton.addEventListener('click', async () => {
        if (isConfirmingCheckIn) return;

        clearTokenValidation();
        alertContainer.replaceChildren();

        if (!form.reportValidity()) return;

        const eventId = select.value;
        const qrToken = tokenInput.value.trim();
        tokenInput.value = qrToken;

        if (!/^[a-f0-9]{64}$/.test(qrToken)) {
            alertContainer.innerHTML = alertMarkup('Kode token harus terdiri dari 64 karakter hexadecimal huruf kecil.');
            return;
        }

        const restore = buttonLoading(verifyButton, 'Memeriksa...');
        const validationVersion = tokenValidationVersion;
        try {
            const payload = await api(`/events/${encodeURIComponent(eventId)}/check-ins/validate`, {
                method: 'POST',
                body: JSON.stringify({ qr_token: qrToken }),
            });
            if (validationVersion !== tokenValidationVersion
                || select.value !== eventId
                || tokenInput.value.trim() !== qrToken) return;

            const ticket = payload.data;
            validatedToken = qrToken;
            validatedEventId = eventId;
            previewContainer.innerHTML = `
                <p class="text-sm font-black text-campus-900">Token valid — periksa peserta sebelum konfirmasi.</p>
                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs font-bold text-slate-500">Nama mahasiswa</dt><dd class="font-semibold text-campus-900">${escapeHtml(ticket.participant?.name || '-')}</dd></div>
                    <div><dt class="text-xs font-bold text-slate-500">NIM</dt><dd class="font-mono font-semibold text-campus-900">${escapeHtml(ticket.participant?.nim || '-')}</dd></div>
                    <div><dt class="text-xs font-bold text-slate-500">Event</dt><dd class="font-semibold text-campus-900">${escapeHtml(ticket.event?.name || '-')}</dd></div>
                    <div><dt class="text-xs font-bold text-slate-500">Status pendaftaran</dt><dd class="font-semibold text-campus-900">${ticket.registration_status === 'terdaftar' ? 'Terdaftar' : escapeHtml(ticket.registration_status || 'Terdaftar')}</dd></div>
                </dl>
            `;
            previewContainer.classList.remove('hidden');
            confirmButton.hidden = false;
            confirmButton.disabled = false;
        } catch (error) {
            alertContainer.innerHTML = alertMarkup(error.payload?.message || error.message);
        } finally {
            restore();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const eventId = select.value;
        const qrToken = tokenInput.value.trim();

        if (validatedToken !== qrToken || validatedEventId !== eventId) {
            clearTokenValidation();
            alertContainer.innerHTML = alertMarkup('Periksa kembali token dan event sebelum melakukan check-in.');
            return;
        }

        isConfirmingCheckIn = true;
        verifyButton.disabled = true;
        const restore = buttonLoading(confirmButton, 'Memproses...');
        try {
            const payload = await api(`/events/${encodeURIComponent(eventId)}/check-ins`, {
                method: 'POST',
                body: JSON.stringify({ qr_token: qrToken }),
            });
            alertContainer.innerHTML =
                alertMarkup(`Check-in berhasil untuk ${payload.data.participant?.name || 'peserta'}.`, 'success');
            form.reset();
            select.value = eventId;
            clearTokenValidation();
            await loadParticipants(eventId);
        } catch (error) {
            clearTokenValidation();
            alertContainer.innerHTML = alertMarkup(error.payload?.message || error.message);
        } finally {
            restore();
            verifyButton.disabled = false;
            isConfirmingCheckIn = false;
        }
    });
}

async function initTicketPage() {
    const container = document.querySelector('#ticket-detail');
    if (!container) return;
    if (!requireRole('mahasiswa')) return;

    const ticketId = container.dataset.ticketId;
    try {
        const payload = await api(`/me/tickets/${ticketId}`);
        const ticket = payload.data;
        const event = ticket.event || {};
        const participant = ticket.participant || {};
        const isInvalid = ticket.status_tampilan === 'tidak_berlaku';
        const isCheckedIn = ticket.status_tampilan === 'sudah_check_in';
        const qrToken = isInvalid ? null : ticket.qr_token;
        const statusLabel = isCheckedIn ? 'Sudah Digunakan' : ticketStatusLabel(ticket.status_tampilan);
        const statusStyle = isInvalid
            ? 'border-red-200/20 bg-red-400/10 text-red-200'
            : isCheckedIn
                ? 'border-violet-200/20 bg-violet-300/10 text-violet-100'
                : 'border-emerald-200/20 bg-emerald-300/10 text-emerald-100';
        const startsAt = event.starts_at ? new Date(event.starts_at) : null;
        const validStart = startsAt && !Number.isNaN(startsAt.getTime());
        const eventDate = validStart
            ? new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                timeZone: 'Asia/Makassar',
            }).format(startsAt)
            : '-';
        const eventTime = validStart
            ? new Intl.DateTimeFormat('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                timeZone: 'Asia/Makassar',
            }).format(startsAt)
            : '-';
        const checkInHint = ticket.checked_in_at
            ? `Sudah digunakan · ${formatDate(ticket.checked_in_at)}`
            : isInvalid
                ? 'Tiket ini tidak dapat digunakan.'
                : 'Tunjukkan QR ini kepada panitia saat tiba.';

        container.innerHTML = `
            <article class="overflow-hidden rounded-[1.75rem] border border-violet-200/10 bg-[#25134D] text-white shadow-[0_28px_90px_rgba(37,19,77,0.45)]">
                ${ticketPoster(event)}
                <div class="px-5 pb-5 pt-5 sm:px-6 sm:pb-6">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-violet-100/60">Event ticket</p>
                            <h1 class="mt-1 text-xl font-black leading-tight text-white sm:text-2xl">${escapeHtml(event.name || 'Event Kampus')}</h1>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1.5 text-[10px] font-black ${statusStyle}">
                            <span class="size-1.5 rounded-full ${isInvalid ? 'bg-red-300' : isCheckedIn ? 'bg-violet-200' : 'bg-emerald-300'}"></span>
                            ${escapeHtml(statusLabel)}
                        </span>
                    </div>

                    <div class="mt-3 flex items-center gap-2 text-sm text-violet-100/80">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-violet-300/15 text-[10px] font-black text-violet-100" aria-hidden="true">${escapeHtml(eventInitials(participant.name || 'Peserta'))}</span>
                        <span class="min-w-0 truncate font-semibold">${escapeHtml(participant.name || 'Peserta')}</span>
                        <span class="text-violet-100/40">·</span>
                        <span class="shrink-0 font-mono text-xs">${escapeHtml(participant.nim || '-')}</span>
                    </div>

                    <div class="mt-5 grid grid-cols-[1fr_auto] items-center gap-3 rounded-2xl bg-coral-500 px-4 py-3.5 text-campus-900 shadow-lg shadow-violet-950/20">
                        <div class="min-w-0">
                            <p class="text-[9px] font-black uppercase tracking-[0.18em] text-campus-700">Tanggal acara</p>
                            <p class="mt-1 text-sm font-black leading-tight">${escapeHtml(eventDate)}</p>
                        </div>
                        <div class="border-l border-campus-900/20 pl-3 text-right">
                            <p class="text-[9px] font-black uppercase tracking-[0.18em] text-campus-700">Waktu</p>
                            <p class="mt-1 whitespace-nowrap text-base font-black">${escapeHtml(eventTime)}</p>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-white/10 bg-white/[0.06] px-3.5 py-3">
                            <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-violet-100/60">Lokasi</p>
                            <p class="mt-1 text-xs font-bold leading-snug text-violet-50">${escapeHtml(event.location || '-')}</p>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/[0.06] px-3.5 py-3">
                            <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-violet-100/60">Penyelenggara</p>
                            <p class="mt-1 text-xs font-bold leading-snug text-violet-50">${escapeHtml(event.organizer || '-')}</p>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/[0.06] px-3.5 py-3">
                            <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-violet-100/60">Berakhir</p>
                            <p class="mt-1 text-xs font-bold leading-snug text-violet-50">${escapeHtml(formatDate(event.ends_at))}</p>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/[0.06] px-3.5 py-3">
                            <p class="text-[9px] font-bold uppercase tracking-[0.16em] text-violet-100/60">Check-in</p>
                            <p class="mt-1 text-xs font-bold leading-snug text-violet-50">${escapeHtml(checkInHint)}</p>
                        </div>
                    </div>
                </div>

                <div class="relative flex items-center py-1">
                    <span class="-ml-3 size-6 shrink-0 rounded-full bg-[#25134D]"></span>
                    <div class="mx-2 flex-1 border-t-2 border-dashed border-violet-100/25"></div>
                    <span class="-mr-3 size-6 shrink-0 rounded-full bg-[#25134D]"></span>
                </div>

                <div class="px-5 pb-6 pt-4 sm:px-6">
                    <div class="rounded-2xl border border-violet-100 bg-white px-4 py-5 text-center shadow-inner">
                        <p class="text-[10px] font-black uppercase tracking-[0.22em] text-[#25134D]">Tunjukkan tiket ini kepada panitia</p>
                        ${qrToken
                            ? `<div class="mx-auto mt-4 grid min-h-[13.5rem] w-full max-w-[15rem] place-items-center rounded-2xl border border-violet-100 bg-white p-3"><canvas id="ticket-qr" aria-label="QR Code tiket" class="mx-auto block max-w-full"></canvas></div>`
                            : '<div class="mx-auto mt-4 grid min-h-48 w-full max-w-[15rem] place-items-center rounded-2xl border border-red-200 bg-red-50 p-4 text-center text-xs font-semibold leading-5 text-red-700">QR tidak tersedia karena tiket tidak berlaku.</div>'}
                        <div class="mt-4 text-left">
                            <div class="flex items-center justify-between gap-3">
                                <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-campus-600">Kode tiket</p>
                                ${qrToken ? '<button id="copy-ticket-token" class="rounded-lg border border-violet-200 px-3 py-1.5 text-xs font-bold text-campus-700 transition hover:bg-violet-50" type="button">Salin kode</button>' : ''}
                            </div>
                            <p class="mt-1 break-all font-mono text-[10px] leading-5 text-[#25134D]">${qrToken ? escapeHtml(qrToken) : 'Tidak tersedia'}</p>
                            <p id="ticket-copy-status" class="mt-1 min-h-4 text-[10px] font-semibold text-campus-600" aria-live="polite"></p>
                        </div>
                    </div>
                </div>
            </article>
        `;

        if (qrToken) {
            await QRCode.toCanvas(document.querySelector('#ticket-qr'), qrToken, {
                width: 216,
                margin: 2,
                color: { dark: '#25134D', light: '#ffffff' },
            });

            document.querySelector('#copy-ticket-token')?.addEventListener('click', async () => {
                const status = document.querySelector('#ticket-copy-status');
                try {
                    if (!navigator.clipboard?.writeText) {
                        throw new Error('Clipboard tidak tersedia.');
                    }

                    await navigator.clipboard.writeText(qrToken);
                    status.textContent = 'Kode tiket berhasil disalin.';
                } catch {
                    status.textContent = 'Salin kode tiket secara manual dari teks di atas.';
                }
            });
        }
    } catch (error) {
        container.innerHTML = alertMarkup(error.payload?.message || error.message);
    }
}

async function initStandaloneCheckIn() {
    const form = document.querySelector('#check-in-page-form');
    if (!form) return;
    if (!requireRole()) return;

    const auth = getAuth();
    if (!['admin', 'panitia'].includes(auth?.user?.role)) {
        location.href = auth?.user?.role === 'mahasiswa' ? appPath('/dashboard') : appPath('/login');
        return;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const restore = buttonLoading(button, 'Memproses...');
        const data = Object.fromEntries(new FormData(form));

        try {
            const payload = await api(`/events/${data.event_id}/check-ins`, {
                method: 'POST',
                body: JSON.stringify({ qr_token: data.qr_token }),
            });
            restore();
            document.querySelector('#standalone-check-in-alert').innerHTML =
                alertMarkup(`Check-in berhasil: ${payload.data.participant?.name || 'Peserta'}`, 'success');
        } catch (error) {
            restore();
            document.querySelector('#standalone-check-in-alert').innerHTML =
                alertMarkup(error.payload?.message || error.message);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    renderNavAuth();
    initLanding();
    initEventsPage();
    initEventDetail();
    initLogin();
    initRegister();
    initStudentDashboard();
    initAdminDashboard();
    initPanitiaDashboard();
    initTicketPage();
    initStandaloneCheckIn();
});
