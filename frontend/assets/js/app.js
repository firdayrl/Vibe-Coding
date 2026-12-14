"use strict";

const dummyEvents = [
  {
    id: 1,
    title: "Seminar AI untuk Masa Depan",
    category: "Seminar",
    date: "18 Desember 2026",
    time: "09.00–12.00 WITA",
    location: "Aula Utama Kampus",
    quota: 120,
    remainingQuota: 34,
    status: "Aktif",
    accent: "bg-blue-600",
    description:
      "Memahami pemanfaatan kecerdasan buatan untuk riset, pengembangan produk, dan kehidupan kampus melalui sesi bersama praktisi teknologi.",
  },
  {
    id: 2,
    title: "Festival Musik Kampus",
    category: "Budaya",
    date: "21 Desember 2026",
    time: "16.00–21.00 WITA",
    location: "Lapangan Serbaguna",
    quota: 300,
    remainingQuota: 95,
    status: "Aktif",
    accent: "bg-violet-600",
    description:
      "Pentas musik lintas komunitas mahasiswa dengan penampilan band, solo, dan kolaborasi seni yang terbuka untuk seluruh civitas kampus.",
  },
  {
    id: 3,
    title: "Workshop Desain Produk",
    category: "Workshop",
    date: "23 Desember 2026",
    time: "13.00–16.30 WITA",
    location: "Lab Multimedia A",
    quota: 40,
    remainingQuota: 8,
    status: "Aktif",
    accent: "bg-emerald-600",
    description:
      "Belajar proses merancang produk digital dari riset pengguna hingga prototipe interaktif melalui latihan langsung dan diskusi terbimbing.",
  },
  {
    id: 4,
    title: "Kompetisi Coding Camp",
    category: "Kompetisi",
    date: "27 Desember 2026",
    time: "08.00–17.00 WITA",
    location: "Gedung Informatika",
    quota: 80,
    remainingQuota: 0,
    status: "Kuota Habis",
    accent: "bg-amber-500",
    description:
      "Ajang kompetisi pemrograman tim untuk menguji kemampuan algoritma, pemecahan masalah, dan kolaborasi dalam batas waktu tertentu.",
  },
  {
    id: 5,
    title: "Bazar UMKM Mahasiswa",
    category: "Bazar",
    date: "30 Desember 2026",
    time: "10.00–18.00 WITA",
    location: "Koridor Fakultas",
    quota: 150,
    remainingQuota: 62,
    status: "Aktif",
    accent: "bg-rose-500",
    description:
      "Menunjukkan karya dan produk UMKM mahasiswa melalui pameran stand, demo produk, serta kesempatan bertemu pelaku bisnis kampus.",
  },
  {
    id: 6,
    title: "Class Meeting Olahraga",
    category: "Olahraga",
    date: "4 Januari 2027",
    time: "07.30–16.00 WITA",
    location: "Gelanggang Olahraga",
    quota: 200,
    remainingQuota: 110,
    status: "Aktif",
    accent: "bg-cyan-600",
    description:
      "Kegiatan olahraga antarangkatan yang memadukan pertandingan beregu, pertandingan lapangan, dan kebersamaan komunitas kampus.",
  },
];

const eventGrid = document.querySelector("#event-grid");
const searchInput = document.querySelector("#event-search");
const filterContainer = document.querySelector("#event-filters");
const resultCount = document.querySelector("#result-count");
const emptyState = document.querySelector("#empty-state");

let activeCategory = "Semua";

function escapeHtml(value) {
  const element = document.createElement("span");
  element.textContent = value;
  return element.innerHTML;
}

function getStatusClasses(status) {
  if (status === "Kuota Habis") {
    return "bg-rose-50 text-rose-700";
  }

  return "bg-emerald-50 text-emerald-700";
}

function renderEvents(events) {
  eventGrid.innerHTML = events
    .map(
      (event) => `
        <article class="event-card" aria-label="${escapeHtml(event.title)}">
          <div class="${event.accent} h-2 w-full"></div>
          <div class="flex flex-1 flex-col p-5 sm:p-6">
            <div class="mb-4 flex items-start justify-between gap-3">
              <span class="rounded-lg bg-campus-sky px-3 py-1.5 text-xs font-bold text-campus-blue">
                ${escapeHtml(event.category)}
              </span>
              <span class="status-badge ${getStatusClasses(event.status)}">
                ${escapeHtml(event.status)}
              </span>
            </div>

            <h2 class="text-xl font-bold leading-snug text-campus-navy">
              ${escapeHtml(event.title)}
            </h2>

            <dl class="mt-5 space-y-3 text-sm text-slate-600">
              <div class="flex items-start gap-3">
                <span class="mt-0.5 text-campus-blue" aria-hidden="true">◆</span>
                <div>
                  <dt class="sr-only">Tanggal</dt>
                  <dd>${escapeHtml(event.date)}</dd>
                </div>
              </div>
              <div class="flex items-start gap-3">
                <span class="mt-0.5 text-campus-blue" aria-hidden="true">◷</span>
                <div>
                  <dt class="sr-only">Waktu</dt>
                  <dd>${escapeHtml(event.time)}</dd>
                </div>
              </div>
              <div class="flex items-start gap-3">
                <span class="mt-0.5 text-campus-blue" aria-hidden="true">●</span>
                <div>
                  <dt class="sr-only">Lokasi</dt>
                  <dd>${escapeHtml(event.location)}</dd>
                </div>
              </div>
            </dl>

            <div class="mt-auto pt-6">
              <div class="mb-2 flex items-center justify-between text-sm">
                <span class="font-medium text-slate-500">Sisa kuota</span>
                <span class="font-bold text-campus-navy">${event.remainingQuota} / ${event.quota}</span>
              </div>
              <div class="h-2 overflow-hidden rounded-full bg-slate-100" aria-label="${event.remainingQuota} dari ${event.quota} kuota tersisa">
                <div class="${event.remainingQuota === 0 ? "bg-rose-500" : "bg-campus-blue"} h-full rounded-full" style="width: ${Math.round((event.remainingQuota / event.quota) * 100)}%"></div>
              </div>
              <a class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-campus-blue px-4 py-2 text-sm font-bold text-white transition hover:bg-blue-700" href="./detail-event.html?id=${event.id}">
                Lihat detail
              </a>
            </div>
          </div>
        </article>
      `,
    )
    .join("");

  const eventText = events.length === 1 ? "event" : "event";
  resultCount.textContent = `${events.length} ${eventText} ditemukan`;
  emptyState.hidden = events.length !== 0;
  eventGrid.hidden = events.length === 0;
}

function getFilteredEvents() {
  const query = searchInput.value.trim().toLowerCase();

  return dummyEvents.filter((event) => {
    const matchesCategory =
      activeCategory === "Semua" || event.category === activeCategory;
    const searchableText =
      `${event.title} ${event.category} ${event.location} ${event.date}`.toLowerCase();

    return matchesCategory && searchableText.includes(query);
  });
}

function applyFilters() {
  renderEvents(getFilteredEvents());
}

if (eventGrid && searchInput && filterContainer && resultCount && emptyState) {
  searchInput.addEventListener("input", applyFilters);

  filterContainer.addEventListener("click", (event) => {
    const button = event.target.closest("[data-category]");
    if (!button) {
      return;
    }

    activeCategory = button.dataset.category;

    filterContainer.querySelectorAll("[data-category]").forEach((filterButton) => {
      filterButton.setAttribute(
        "aria-pressed",
        String(filterButton === button),
      );
    });

    applyFilters();
  });

  renderEvents(dummyEvents);
}

const detailContainer = document.querySelector("#event-detail");
if (detailContainer) {
  const eventId = Number(new URLSearchParams(window.location.search).get("id"));
  const event = dummyEvents.find((item) => item.id === eventId);

  if (!event) {
    document.querySelector("#detail-not-found").hidden = false;
    detailContainer.hidden = true;
  } else {
    document.title = `${event.title} — CampusEvent`;
    document.querySelector("#detail-category").textContent = event.category;
    document.querySelector("#detail-status").textContent = event.status;
    document.querySelector("#detail-status").className =
      `status-badge ${getStatusClasses(event.status)}`;
    document.querySelector("#detail-title").textContent = event.title;
    document.querySelector("#detail-date").textContent = event.date;
    document.querySelector("#detail-time").textContent = event.time;
    document.querySelector("#detail-location").textContent = event.location;
    document.querySelector("#detail-description").textContent = event.description;
    document.querySelector("#detail-quota").textContent =
      `${event.remainingQuota} dari ${event.quota}`;
    document.querySelector("#detail-quota-bar").style.width =
      `${Math.round((event.remainingQuota / event.quota) * 100)}%`;
    document.querySelector("#detail-accent").className =
      `${event.accent} h-2 w-full`;
  }
}

