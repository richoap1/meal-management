@extends('layouts.app')

@section('content')
<div id="vnCalendar" class="vn-calendar"
     data-events-url="{{ route('calendar.events') }}"
     data-entry-url="{{ url('/calendar/entries') }}">
    <header class="vn-cal-pagehead">
        <div>
            <h1>Kalender makanan</h1>
            <p>Atur jadwal, lihat resep, dan rencanakan makanan Anda.</p>
        </div>
        <a class="vn-cal-button vn-cal-primary" href="{{ route('planner.index') }}">
            <span aria-hidden="true">＋</span> Buat meal plan
        </a>
    </header>

    <div class="vn-cal-summary" aria-label="Ringkasan jadwal">
        <div class="vn-cal-stat">
            <span class="vn-cal-stat-icon vn-cal-stat-green" aria-hidden="true">▦</span>
            <div><small>Menu pada periode ini</small><strong id="vnStatMeals">—</strong></div>
        </div>
        <div class="vn-cal-stat">
            <span class="vn-cal-stat-icon vn-cal-stat-gold" aria-hidden="true">✓</span>
            <div><small>Hari terjadwal</small><strong id="vnStatDays">—</strong></div>
        </div>
        <div class="vn-cal-stat">
            <span class="vn-cal-stat-icon vn-cal-stat-blue" aria-hidden="true">◷</span>
            <div><small>Menu hari dipilih</small><strong id="vnStatSelected">—</strong></div>
        </div>
    </div>

    <div class="vn-cal-feedback" role="status" id="vnCalFeedback" hidden>
        <span id="vnCalFeedbackText"></span>
        <button type="button" class="vn-cal-link" id="vnCalRetry" hidden>Coba lagi</button>
    </div>

    <div class="vn-cal-layout">
        <section class="vn-cal-panel vn-cal-main" aria-label="Kalender makanan">
            <div class="vn-cal-toolbar">
                <div class="vn-cal-navigation">
                    <button type="button" id="vnCalPrev" class="vn-cal-icon-button" aria-label="Periode sebelumnya">‹</button>
                    <h2 id="vnCalPeriod" aria-live="polite"></h2>
                    <button type="button" id="vnCalNext" class="vn-cal-icon-button" aria-label="Periode berikutnya">›</button>
                    <button type="button" id="vnCalToday" class="vn-cal-button vn-cal-outline">Hari ini</button>
                </div>
                <div class="vn-cal-switch" aria-label="Tampilan kalender">
                    <button type="button" data-view="month" aria-pressed="true">Bulan</button>
                    <button type="button" data-view="week" aria-pressed="false">Minggu</button>
                </div>
            </div>
            <div class="vn-cal-filters">
                <div class="vn-cal-filter-list" aria-label="Filter waktu makan">
                    <button type="button" data-meal-filter="all" aria-pressed="true">Semua</button>
                    <button type="button" data-meal-filter="breakfast" aria-pressed="false"><i class="vn-cal-dot vn-cal-breakfast" aria-hidden="true"></i>Sarapan</button>
                    <button type="button" data-meal-filter="lunch" aria-pressed="false"><i class="vn-cal-dot vn-cal-lunch" aria-hidden="true"></i>Siang</button>
                    <button type="button" data-meal-filter="dinner" aria-pressed="false"><i class="vn-cal-dot vn-cal-dinner" aria-hidden="true"></i>Malam</button>
                    <button type="button" data-meal-filter="other" aria-pressed="false"><i class="vn-cal-dot vn-cal-other" aria-hidden="true"></i>Lainnya</button>
                </div>
                <label class="vn-cal-search">
                    <span aria-hidden="true">⌕</span>
                    <input type="search" id="vnCalSearch" placeholder="Cari menu..." aria-label="Cari nama menu">
                </label>
            </div>
            <div class="vn-cal-weekdays" aria-hidden="true">
                <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
            </div>
            <div id="vnCalGrid" class="vn-cal-grid" aria-label="Pilih tanggal" aria-busy="true"></div>
            <div class="vn-cal-foot">
                <span>Klik tanggal untuk melihat seluruh menu.</span>
                <span><i class="vn-cal-today-dot" aria-hidden="true"></i> Hari ini</span>
            </div>
        </section>

        <aside class="vn-cal-panel vn-cal-agenda" aria-label="Jadwal hari dipilih">
            <div class="vn-cal-agenda-head">
                <p id="vnAgendaWeekday"></p>
                <h2 id="vnAgendaDate"></h2>
                <span class="vn-cal-count" id="vnAgendaCount">—</span>
            </div>
            <div id="vnAgendaNutrition" class="vn-cal-daily-summary" hidden></div>
            <div id="vnAgendaList" class="vn-cal-agenda-list" aria-live="polite"></div>
            <div class="vn-cal-agenda-foot">
                <a href="{{ route('planner.index') }}">Tambah meal plan <span aria-hidden="true">→</span></a>
            </div>
        </aside>
    </div>

    <dialog id="mealModal" class="vn-cal-dialog" aria-labelledby="modalTitle">
        <div class="vn-cal-modal-inner">
            <header class="vn-cal-modal-header">
                <div><p id="vnModalMeta"></p><h2 id="modalTitle">Detail resep</h2></div>
                <button type="button" class="vn-cal-icon-button" id="closeModal" aria-label="Tutup detail resep">×</button>
            </header>
            <div id="modalBody" class="vn-cal-modal-body"></div>
            <footer class="vn-cal-modal-actions">
                <div id="vnCalEditPanel" class="vn-cal-edit-panel" hidden>
                    <form id="vnCalMoveForm">
                        <label for="vnCalMoveDate">Tanggal baru</label>
                        <div class="vn-cal-move-row">
                            <input type="date" id="vnCalMoveDate" required>
                            <button class="vn-cal-button vn-cal-primary" id="vnCalMoveSave" type="submit">Simpan</button>
                            <button class="vn-cal-button vn-cal-outline" id="vnCalMoveCancel" type="button">Batal</button>
                        </div>
                    </form>
                </div>
                <div id="vnCalDeleteConfirm" class="vn-cal-delete-confirm" hidden>
                    <p>Hapus menu ini dari kalender? Resep aslinya tidak akan dihapus.</p>
                    <button class="vn-cal-button vn-cal-danger" id="vnCalDeleteYes" type="button">Ya, hapus jadwal</button>
                    <button class="vn-cal-button vn-cal-outline" id="vnCalDeleteCancel" type="button">Batal</button>
                </div>
                <p id="vnCalModalStatus" class="vn-cal-action-status" role="status" hidden></p>
                <div class="vn-cal-action-row">
                    <button type="button" class="vn-cal-button vn-cal-outline" id="vnCalMoveShow">Pindah tanggal</button>
                    <button type="button" class="vn-cal-button vn-cal-danger-soft" id="vnCalDeleteShow">Hapus jadwal</button>
                </div>
            </footer>
        </div>
    </dialog>
</div>
@endsection

@push('scripts')
    @vite(['resources/css/calendar.css', 'resources/js/calendar.js'])
@endpush