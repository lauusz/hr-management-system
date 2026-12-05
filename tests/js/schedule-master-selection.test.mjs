import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

// Menjalankan skrip asli /hr/schedules (pilihan karyawan, penghitung, Daftar Master Absensi) pada DOM tiruan.
// "Server" tiruan memfilter karyawan aktif seperti ScheduleController (q, master=in/out terhadap daftar tersimpan).
const NAMES = { 1: 'Andi', 2: 'Budi', 3: 'Citra', 4: 'Dodi', 5: 'Eka', 6: 'Dewi', 7: 'Fajar', 8: 'Gita' };
const ALL = Object.keys(NAMES).map(Number);
// Atribut filter per karyawan: PT A = 1-4, PT B = 5-8; jabatan, shift, dan lokasi bervariasi.
const ATTR = {
    pt_id: (id) => (id <= 4 ? 'A' : 'B'),
    position_id: (id) => (id % 2 ? 'staff' : 'spv'),
    shift_id: (id) => (id % 3 === 0 ? 'none' : 'pagi'),
    location_mode: (id) => (id <= 2 || id === 5 ? 'flexible' : 'all'),
};
const SELECTS = ['pt_id', 'position_id', 'shift_id', 'location_mode', 'master'];

function loadScript(savedMasterIds) {
    const template = readFileSync('resources/views/hr/schedules/index.blade.php', 'utf8');
    const script = [...template.matchAll(/<script>\s*([\s\S]*?)\s*<\/script>/g)].map((m) => m[1]).join('\n');
    assert.ok(script.includes('function syncSelection()'), 'Skrip pilihan jadwal harus tersedia');

    return script
        .replace('@json($attendanceMasterIdStrings)', JSON.stringify(savedMasterIds))
        .replace('@json(csrf_token())', '"token"')
        .replace(/@if\(\$errors->any\(\)\)[\s\S]*?@endif/, '');
}

function serverRows(url, saved) {
    const params = new URL(url).searchParams;
    const q = (params.get('q') ?? '').toLowerCase();
    const master = params.get('master') ?? '';
    return ALL.filter((id) => NAMES[id].toLowerCase().includes(q))
        .filter((id) => Object.keys(ATTR).every((name) => !params.get(name) || ATTR[name](id) === params.get(name)))
        .filter((id) => (master === 'in' ? saved.includes(id) : master === 'out' ? !saved.includes(id) : true));
}

function setup({ savedMasterIds = [], confirmAnswer = true, initialRows = ALL } = {}) {
    const serverSaved = savedMasterIds.map(Number);
    const listeners = {};
    const confirms = [];
    const pending = [];
    const fetched = [];
    let timer = null;

    const el = (props = {}) => ({
        hidden: false, disabled: false, checked: false, indeterminate: false, value: '', textContent: '', dataset: {},
        attrs: [], classNames: [], children: [], listeners: {},
        classList: {
            contains(name) { return this.owner.classNames.includes(name); },
            toggle() {}, add() {}, remove() {},
        },
        addEventListener(name, fn) { this.listeners[name] = fn; },
        setAttribute() {},
        replaceChildren(...children) { this.children = children; },
        closest(selector) {
            if (selector === 'tr') return this.tr ?? null;
            const attr = selector.match(/^\[([\w-]+)\]$/)?.[1];
            return attr && this.attrs.includes(attr) ? this : null;
        },
        ...props,
    });
    const make = (props) => { const e = el(props); e.classList.owner = e; return e; };

    // Isi [data-schedule-results] hasil render server: checkbox tidak tercentang, penghitung "0 karyawan dipilih".
    const buildRegion = (ids) => ({
        label: make({ id: 'selected-users-label', textContent: '0 karyawan dipilih' }),
        selectAll: make({ id: 'select-all-users' }),
        openModal: make({ id: 'open-bulk-schedule-modal', disabled: true }),
        load: make({ attrs: ['data-attendance-master-load'] }),
        showSelected: make({ attrs: ['data-attendance-master-show-selected'], hidden: true }),
        cancel: make({ attrs: ['data-attendance-master-cancel'], hidden: true }),
        save: make({ attrs: ['data-attendance-master-save'] }),
        banner: make({ attrs: ['data-attendance-master-banner'], hidden: true }),
        empty: make({ attrs: ['data-attendance-master-empty'], hidden: true }),
        rows: ids.map((id) => make({ value: String(id), classNames: ['user-schedule-checkbox'], tr: make() })),
    });

    let region = buildRegion(initialRows);
    const staleLabels = [];
    const results = make();
    Object.defineProperty(results, 'innerHTML', {
        get() { return ''; },
        set(key) { staleLabels.push(region.label); region = buildRegion(JSON.parse(key)); },
    });

    const searchInput = make();
    const selects = Object.fromEntries(SELECTS.map((name) => [name, make({ name, value: '' })]));
    const masterSelect = selects.master;
    const filterForm = make({
        action: 'https://example.test/hr/schedules',
        querySelector: () => searchInput,
        querySelectorAll: (s) => (s === 'select' ? Object.values(selects) : []),
    });
    const resetLink = make({ attrs: ['data-schedule-filter-reset'], hidden: true });
    const badge = make({ hidden: true });
    const loadError = make({ hidden: true });
    const bulkIds = make({ id: 'selected-user-ids' });
    const modalLabel = make({ id: 'selected-users-modal-label' });
    const clear = make({ value: '0' });
    const mode = make({ value: 'add' });
    const masterIds = make();
    const baseIds = make();
    const formParts = {
        '[data-attendance-master-clear]': clear, '[data-attendance-master-mode]': mode,
        '[data-attendance-master-ids]': masterIds, '[data-attendance-master-base]': baseIds,
    };
    const masterForm = make({
        id: 'attendance-master-form',
        submitted: 0,
        querySelector: (s) => formParts[s],
        // Meniru AttendanceMasterMemberController: add = tambah; edit = keluarkan base yang dilepas lalu tambah.
        submit() {
            this.submitted++;
            const ids = masterIds.children.map((c) => Number(c.value));
            if (mode.value === 'add') {
                if (ids.length === 0) return;
            } else {
                if (ids.length === 0 && clear.value !== '1') return;
                const removed = baseIds.children.map((c) => Number(c.value)).filter((id) => !ids.includes(id));
                serverSaved.splice(0, serverSaved.length, ...serverSaved.filter((id) => !removed.includes(id)));
            }
            ids.forEach((id) => { if (!serverSaved.includes(id)) serverSaved.push(id); });
            serverSaved.sort((a, b) => a - b);
        },
    });
    const statics = {
        'selected-user-ids': bulkIds, 'selected-users-modal-label': modalLabel, 'attendance-master-form': masterForm,
        'bulk-location-options': make(), 'bulk-select-all-locations': null,
        'schedule-filter-toggle': null, 'schedule-filter-panel': make(), 'bulk-schedule-modal': make(),
    };

    const one = { load: 'load', 'show-selected': 'showSelected', cancel: 'cancel', banner: 'banner', empty: 'empty' };
    const document = {
        body: { style: {} },
        addEventListener(name, fn) { (listeners[name] ??= []).push(fn); },
        getElementById(id) {
            const r = { 'selected-users-label': region.label, 'select-all-users': region.selectAll, 'open-bulk-schedule-modal': region.openModal };
            return r[id] ?? statics[id] ?? null;
        },
        querySelector(s) {
            if (s === '.schedule-filter-form') return filterForm;
            if (s === '[data-schedule-results]') return results;
            if (s === '[data-schedule-filter-reset]') return resetLink;
            if (s === '[data-schedule-filter-badge]') return badge;
            if (s === '[data-schedule-load-error]') return loadError;
            return null;
        },
        querySelectorAll(s) {
            if (s === '.user-schedule-checkbox') return region.rows;
            if (s === '.user-schedule-checkbox:checked') return region.rows.filter((r) => r.checked);
            const key = s.match(/^\[data-attendance-master-([\w-]+)\]$/)?.[1];
            return key && one[key] ? [region[one[key]]] : [];
        },
        createElement: () => make(),
    };

    const context = {
        document, console, URL, URLSearchParams, AbortController, Array, Set, JSON, String,
        FormData: class { constructor() { return [['q', searchInput.value], ...SELECTS.map((name) => [name, selects[name].value])]; } },
        DOMParser: class { parseFromString(key) { return { querySelector: () => ({ innerHTML: key }) }; } },
        window: {
            location: { origin: 'https://example.test' },
            history: { replaceState() {} },
            confirm(message) { confirms.push(message); return confirmAnswer; },
        },
        setTimeout(fn) { timer = fn; return 1; },
        clearTimeout() { timer = null; },
        fetch(url) {
            fetched.push(String(url));
            return new Promise((resolve) => pending.push({ url: String(url), resolve }));
        },
    };
    vm.runInNewContext(loadScript(savedMasterIds), context);
    listeners.DOMContentLoaded.forEach((fn) => fn());

    const flush = async () => { for (let i = 0; i < 5; i++) await new Promise((r) => setImmediate(r)); };
    // Jawab permintaan AJAX terakhir (yang lama dibatalkan oleh skrip) dengan hasil server tiruan.
    const respond = async () => {
        const request = pending.pop();
        pending.length = 0;
        request.resolve({ ok: true, text: async () => JSON.stringify(serverRows(request.url, serverSaved)) });
        await flush();
    };
    // Jawab permintaan tertentu (urutan bebas) untuk menguji respons lama yang datang terlambat atau gagal.
    const respondTo = async (index, { ok = true } = {}) => {
        const request = pending[index];
        request.resolve({ ok, text: async () => JSON.stringify(serverRows(request.url, serverSaved)) });
        await flush();
    };
    const row = (id) => region.rows.find((r) => r.value === String(id));
    const toggle = (id, checked) => { const r = row(id); r.checked = checked; listeners.change.forEach((fn) => fn({ target: r })); };
    const selectAll = (checked) => { region.selectAll.checked = checked; listeners.change.forEach((fn) => fn({ target: region.selectAll })); };
    const click = (name) => listeners.click.forEach((fn) => fn({ target: region[name] }));
    const search = async (q) => {
        searchInput.value = q;
        searchInput.listeners.input();
        timer();
        await respond();
    };
    // Ubah filter (string = Master Absensi) lalu tekan Terapkan Filter / Enter.
    const applyFilter = async (values, { wait = true } = {}) => {
        Object.entries(typeof values === 'string' ? { master: values } : values).forEach(([name, value]) => { selects[name].value = value; });
        let prevented = false;
        filterForm.listeners.submit?.({ preventDefault() { prevented = true; } });
        if (prevented && wait) await respond();
        return prevented;
    };
    const reset = async () => {
        let prevented = false;
        listeners.click.forEach((fn) => fn({ target: resetLink, preventDefault() { prevented = true; } }));
        await respond();
        return prevented;
    };

    return {
        region: () => region, staleLabels, row, toggle, selectAll, click, search, respond, applyFilter, confirms, masterForm, clear,
        searchInput, masterSelect, selects, fetched, serverSaved, pending, respondTo, reset, resetLink, badge, loadError,
        label: () => region.label.textContent,
        visible: () => region.rows.filter((r) => !r.tr.hidden).map((r) => Number(r.value)),
        checked: () => region.rows.filter((r) => r.checked).map((r) => Number(r.value)),
        savedIds: () => masterIds.children.map((c) => c.value),
        mode: () => mode.value,
        baseIds: () => baseIds.children.map((c) => c.value),
        bulkIds: () => bulkIds.children.map((c) => c.value),
        modalLabel,
    };
}

test('penghitung mengikuti seluruh pilihan setelah hasil AJAX diganti dan tombol simpan langsung mengirim form', async () => {
    const page = setup();

    page.toggle(1, true); page.toggle(2, true); page.toggle(3, true);
    assert.equal(page.label(), '3 karyawan dipilih');

    await page.search('dewi');
    assert.deepEqual(page.visible(), [6]);
    assert.equal(page.label(), '3 karyawan dipilih', 'elemen penghitung baru harus ikut diperbarui');
    page.toggle(6, true);
    assert.equal(page.label(), '4 karyawan dipilih');
    assert.notEqual(page.staleLabels[0], page.region().label);

    await page.search('budi');
    assert.equal(page.row(2).checked, true);
    assert.equal(page.label(), '4 karyawan dipilih');
    page.toggle(2, false);
    assert.equal(page.label(), '3 karyawan dipilih');

    page.click('save');
    assert.deepEqual(page.confirms, []);
    assert.equal(page.masterForm.submitted, 1);
    assert.equal(page.mode(), 'add', 'daftar biasa menambahkan, bukan mengganti');
    assert.deepEqual(page.baseIds(), []);
    assert.equal(page.clear.value, '0');
    assert.deepEqual([...page.savedIds()].sort(), ['1', '3', '6']);
    assert.equal(page.region().save.disabled, true, 'tombol dinonaktifkan agar tidak terkirim ganda');

    // Di luar mode edit pilihan tetap menjadi target Atur Jadwal Terpilih; filter kini diterapkan lewat AJAX.
    assert.deepEqual([...page.bulkIds()].sort(), ['1', '3', '6']);
    assert.equal(page.modalLabel.textContent, 3);
    assert.equal(page.region().openModal.disabled, false);
    assert.equal(await page.applyFilter('in'), true, 'Terapkan Filter tidak memuat ulang halaman');
});

test('Lihat & Edit langsung menampilkan anggota terpilih, mengikuti penambahan/penghapusan, dan Batal membuang perubahan', async () => {
    // Daftar utama sedang menampilkan hasil pencarian lain dengan satu pilihan jadwal massal.
    const page = setup({ savedMasterIds: ['1', '2', '3', '4'], initialRows: [8] });
    page.searchInput.value = 'gita';
    page.masterSelect.value = 'out';
    page.toggle(8, true);
    assert.deepEqual(page.bulkIds(), ['8']);

    page.click('load');
    assert.deepEqual(page.visible(), [], 'baris yang tidak terpilih langsung disembunyikan');
    assert.equal(page.searchInput.value, '');
    assert.equal(page.masterSelect.value, '');
    await page.respond();
    assert.equal(new URL(page.fetched.at(-1)).search, '', 'tampilan anggota terpilih tidak memakai pencarian/filter sebelumnya');
    assert.deepEqual(page.visible(), [1, 2, 3, 4]);
    assert.deepEqual(page.checked(), [1, 2, 3, 4]);
    assert.equal(page.label(), '4 karyawan dipilih');
    assert.equal(page.region().banner.hidden, false);
    assert.equal(page.region().showSelected.hidden, true);
    assert.equal(page.region().openModal.disabled, true);
    assert.deepEqual(page.bulkIds(), [], 'pilihan mode edit tidak diteruskan ke Atur Jadwal Terpilih');

    page.toggle(2, false);
    assert.deepEqual(page.visible(), [1, 3, 4], 'baris yang dilepas langsung hilang');
    assert.equal(page.label(), '3 karyawan dipilih');

    page.click('cancel');
    await page.respond();
    assert.deepEqual(page.visible(), [1, 2, 3, 4, 5, 6, 7, 8], 'keluar dari tampilan anggota terpilih');
    assert.deepEqual(page.checked(), [8]);
    assert.deepEqual(page.bulkIds(), ['8']);
    assert.equal(page.label(), '1 karyawan dipilih');
    assert.equal(page.region().banner.hidden, true);
    assert.equal(page.masterForm.submitted, 0);
    assert.deepEqual(page.serverSaved, [1, 2, 3, 4], 'daftar tersimpan tetap 4');
});

test('kandidat dari pencarian dan filter ikut tampil saat kembali ke anggota terpilih, lalu tersimpan', async () => {
    const page = setup({ savedMasterIds: ['1', '2', '3', '4'] });

    page.click('load');
    await page.respond();
    assert.deepEqual(page.visible(), [1, 2, 3, 4]);

    // Pencarian manual membuka pencarian kandidat; semua hasil tampil, pilihan tetap.
    await page.search('eka');
    assert.deepEqual(page.visible(), [5]);
    assert.equal(page.region().showSelected.hidden, false);
    page.toggle(5, true);
    assert.equal(page.label(), '5 karyawan dipilih');

    page.click('showSelected');
    await page.respond();
    assert.deepEqual(page.visible(), [1, 2, 3, 4, 5]);
    assert.deepEqual(page.checked(), [1, 2, 3, 4, 5]);
    assert.equal(page.label(), '5 karyawan dipilih');

    // Filter "Di Luar Daftar" diterapkan lewat AJAX (tanpa muat ulang) dan tetap menampilkan pilihan sementara.
    assert.equal(await page.applyFilter('out'), true);
    assert.deepEqual(page.visible(), [5, 6, 7, 8]);
    assert.deepEqual(page.checked(), [5]);
    page.toggle(7, true);
    assert.equal(page.label(), '6 karyawan dipilih');

    page.click('showSelected');
    await page.respond();
    assert.deepEqual(page.visible(), [1, 2, 3, 4, 5, 7]);
    page.toggle(2, false);
    assert.deepEqual(page.visible(), [1, 3, 4, 5, 7]);
    assert.equal(page.label(), '5 karyawan dipilih');
    assert.deepEqual(page.bulkIds(), []);

    page.click('save');
    assert.deepEqual(page.confirms, []);
    assert.equal(page.mode(), 'edit');
    assert.deepEqual(page.baseIds(), ['1', '2', '3', '4'], 'server hanya mengeluarkan anggota awal yang dilepas');
    assert.deepEqual([...page.savedIds()].sort(), ['1', '3', '4', '5', '7']);
    assert.deepEqual(page.serverSaved, [1, 3, 4, 5, 7]);

    // Buka ulang halaman dengan daftar baru.
    const reopened = setup({ savedMasterIds: page.serverSaved.map(String) });
    reopened.click('load');
    await reopened.respond();
    assert.deepEqual(reopened.visible(), [1, 3, 4, 5, 7]);
    assert.equal(reopened.label(), '5 karyawan dipilih');
});

test('tampilan anggota terpilih kosong memberi petunjuk dan pengosongan tetap eksplisit', async () => {
    const page = setup({ savedMasterIds: ['1'], confirmAnswer: false });
    page.click('load');
    await page.respond();
    page.toggle(1, false);
    assert.deepEqual(page.visible(), []);
    assert.equal(page.region().empty.hidden, false);
    assert.equal(page.label(), '0 karyawan dipilih');

    page.click('save');
    assert.equal(page.confirms.length, 1);
    assert.equal(page.masterForm.submitted, 0, 'batal konfirmasi tidak mengirim apa pun');

    const accepted = setup({ savedMasterIds: ['1'], confirmAnswer: true });
    accepted.click('load');
    await accepted.respond();
    accepted.toggle(1, false);
    accepted.click('save');
    assert.equal(accepted.masterForm.submitted, 1);
    assert.equal(accepted.mode(), 'edit');
    assert.equal(accepted.clear.value, '1');
    assert.deepEqual(accepted.savedIds(), []);
    assert.deepEqual(accepted.serverSaved, []);

    // Daftar biasa tanpa pilihan: tanpa dialog, dikirim sebagai add sehingga server menolak dan daftar tetap.
    const regular = setup({ savedMasterIds: ['1', '2'] });
    regular.click('save');
    assert.deepEqual(regular.confirms, []);
    assert.equal(regular.mode(), 'add');
    assert.equal(regular.clear.value, '0');
    assert.deepEqual(regular.serverSaved, [1, 2]);
});

test('simpan dari daftar biasa menambah ke daftar tersimpan, termasuk pilihan lintas pencarian', async () => {
    const page = setup({ savedMasterIds: ['1', '2', '3', '4'] });

    page.toggle(5, true);
    assert.equal(page.label(), '1 karyawan dipilih');
    page.click('save');
    assert.equal(page.mode(), 'add');
    assert.deepEqual(page.savedIds(), ['5']);
    assert.deepEqual(page.serverSaved, [1, 2, 3, 4, 5]);

    // Halaman dimuat ulang setelah simpan: F dan G dari dua pencarian berbeda.
    const next = setup({ savedMasterIds: page.serverSaved.map(String) });
    await next.search('fajar');
    next.toggle(7, true);
    await next.search('gita');
    next.toggle(8, true);
    assert.equal(next.label(), '2 karyawan dipilih');
    next.click('save');
    assert.deepEqual([...next.savedIds()].sort(), ['7', '8']);
    assert.deepEqual(next.serverSaved, [1, 2, 3, 4, 5, 7, 8]);
});

test('Terapkan Filter di tampilan biasa memakai AJAX dan pilihan bertahan lintas PT (kriteria penerimaan)', async () => {
    const page = setup({ savedMasterIds: ['6'] });

    // PT A: centang 2 karyawan.
    assert.equal(await page.applyFilter({ pt_id: 'A' }), true);
    assert.equal(new URL(page.fetched.at(-1)).searchParams.get('pt_id'), 'A');
    assert.deepEqual(page.visible(), [1, 2, 3, 4]);
    page.toggle(1, true); page.toggle(2, true);
    assert.equal(page.badge.hidden, false);
    assert.equal(page.badge.textContent, 1);
    assert.equal(page.resetLink.hidden, false);

    // PT B: dua pilihan PT A tidak terlihat, tetapi tetap dihitung.
    await page.applyFilter({ pt_id: 'B' });
    assert.deepEqual(page.visible(), [5, 6, 7, 8]);
    assert.deepEqual(page.checked(), []);
    page.toggle(7, true);
    assert.equal(page.label(), '3 karyawan dipilih');

    // Kembali ke PT A: kedua checkbox tercentang kembali; lepas satu -> 2.
    await page.applyFilter({ pt_id: 'A' });
    assert.deepEqual(page.checked(), [1, 2]);
    assert.equal(page.label(), '3 karyawan dipilih');
    page.toggle(2, false);
    assert.equal(page.label(), '2 karyawan dipilih');

    page.click('save');
    assert.equal(page.mode(), 'add');
    assert.deepEqual([...page.savedIds()].sort(), ['1', '7'], 'pilihan yang tersembunyi filter ikut dikirim');
    assert.deepEqual(page.serverSaved, [1, 6, 7], 'anggota tersimpan sebelumnya tetap terdaftar');
    assert.deepEqual([...page.bulkIds()].sort(), ['1', '7'], 'tampilan biasa tetap menjadi target Atur Jadwal Terpilih');
});

test('kombinasi Jabatan, Shift, Lokasi, Master Absensi, dan pencarian nama mempertahankan pilihan, termasuk hasil kosong', async () => {
    const page = setup({ savedMasterIds: ['1', '2'] });

    await page.applyFilter({ position_id: 'spv' });
    assert.deepEqual(page.visible(), [2, 4, 6, 8]);
    page.toggle(4, true); page.toggle(8, true);

    await page.applyFilter({ shift_id: 'none' });
    assert.deepEqual(page.visible(), [6]);
    page.toggle(6, true);
    assert.equal(page.label(), '3 karyawan dipilih');

    // Hasil kosong: pilihan tidak berubah.
    await page.applyFilter({ location_mode: 'flexible' });
    assert.deepEqual(page.visible(), []);
    assert.equal(page.label(), '3 karyawan dipilih');
    assert.equal(page.badge.textContent, 3);

    await page.applyFilter({ position_id: '', shift_id: '', master: 'in' });
    assert.deepEqual(page.visible(), [1, 2]);
    page.toggle(1, true);

    // Pencarian nama digabung dengan filter aktif.
    await page.applyFilter({ location_mode: '', master: 'out' });
    await page.search('d');
    assert.equal(new URL(page.fetched.at(-1)).searchParams.get('master'), 'out');
    assert.deepEqual(page.visible(), [4, 6]);
    assert.deepEqual(page.checked(), [4, 6]);
    assert.equal(page.label(), '4 karyawan dipilih');

    // Checkbox judul hanya berlaku untuk baris terlihat (4, 6); pilihan tersembunyi (1, 8) tetap.
    page.selectAll(false);
    assert.deepEqual(page.checked(), []);
    assert.equal(page.label(), '2 karyawan dipilih');
    page.selectAll(true);
    assert.equal(page.label(), '4 karyawan dipilih');
    page.selectAll(false);

    // Reset: kriteria kosong, pilihan tetap.
    assert.equal(await page.reset(), true);
    assert.equal(page.searchInput.value, '');
    assert.ok(Object.values(page.selects).every((select) => select.value === ''));
    assert.equal(new URL(page.fetched.at(-1)).search.replace(/[?&]?\w+=(?=&|$)/g, ''), '');
    assert.deepEqual(page.checked(), [1, 8]);
    assert.equal(page.label(), '2 karyawan dipilih');
    assert.equal(page.resetLink.hidden, true);
    assert.equal(page.badge.hidden, true);
});

test('respons lama tidak menimpa hasil terbaru dan pemuatan gagal mempertahankan pilihan', async () => {
    const page = setup();
    page.toggle(1, true);

    // Pencarian nama lalu langsung Terapkan Filter: dua permintaan berjalan.
    page.searchInput.value = 'a';
    page.searchInput.listeners.input();
    await page.applyFilter({ pt_id: 'B' }, { wait: false });
    assert.equal(page.pending.length, 1, 'pencarian tertunda dibatalkan oleh Terapkan Filter');
    page.searchInput.value = 'e';
    await page.applyFilter({ pt_id: 'B' }, { wait: false });
    assert.equal(page.pending.length, 2);

    await page.respondTo(1);
    assert.deepEqual(page.visible(), [5, 6]);
    await page.respondTo(0);
    assert.deepEqual(page.visible(), [5, 6], 'respons lama datang terlambat dan diabaikan');

    page.toggle(6, true);
    await page.applyFilter({ pt_id: 'A' }, { wait: false });
    await page.respondTo(2, { ok: false });
    assert.equal(page.loadError.hidden, false);
    assert.deepEqual(page.visible(), [5, 6], 'hasil sebelumnya tetap tampil');
    assert.equal(page.label(), '2 karyawan dipilih');

    page.searchInput.value = '';
    await page.applyFilter({ pt_id: 'A' });
    assert.equal(page.loadError.hidden, true);
    assert.deepEqual(page.checked(), [1]);
    assert.equal(page.label(), '2 karyawan dipilih');
});

test('mode edit: filter lewat AJAX, Pilih semua, Batal Edit, dan isolasi dari jadwal massal', async () => {
    const page = setup({ savedMasterIds: ['1', '2'] });
    await page.applyFilter({ pt_id: 'B' });
    page.toggle(5, true);
    assert.deepEqual(page.bulkIds(), ['5']);

    page.click('load');
    await page.respond();
    assert.deepEqual(page.visible(), [1, 2]);
    assert.deepEqual(page.bulkIds(), []);

    await page.applyFilter({ pt_id: 'B', position_id: 'spv' });
    assert.deepEqual(page.visible(), [6, 8]);
    page.selectAll(true);
    assert.equal(page.label(), '4 karyawan dipilih');
    assert.deepEqual(page.bulkIds(), [], 'pilihan mode edit tidak menjadi target jadwal massal');
    assert.equal(page.region().openModal.disabled, true);

    await page.applyFilter({ pt_id: 'A', position_id: '' });
    assert.deepEqual(page.checked(), [1, 2]);
    assert.equal(page.label(), '4 karyawan dipilih');

    page.click('save');
    assert.equal(page.mode(), 'edit');
    assert.deepEqual([...page.savedIds()].sort(), ['1', '2', '6', '8']);
    assert.deepEqual(page.baseIds(), ['1', '2']);

    // Batal Edit (halaman lain): pilihan jadwal massal sebelum edit dipulihkan.
    const other = setup({ savedMasterIds: ['1'] });
    other.toggle(3, true);
    other.click('load');
    await other.respond();
    await other.applyFilter({ pt_id: 'B' });
    other.toggle(7, true);
    other.click('cancel');
    await other.respond();
    assert.deepEqual(other.bulkIds(), ['3']);
    assert.equal(other.label(), '1 karyawan dipilih');
    assert.deepEqual(other.serverSaved, [1]);
});
