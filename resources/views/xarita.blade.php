@extends('layout')
@section('title', 'Xarita')

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.css">
<style>
    .xarita-oyna { display: flex; height: calc(100vh - 56px); }
    #map { flex: 1; }
    .panel { width: 370px; overflow-y: auto; background: #fff; border-left: 1px solid #dee2e6; padding: 1rem; }
    .kontur-yorliq { background: transparent; border: 0; box-shadow: none; color: #fff; font-weight: 600;
                     text-shadow: 0 0 3px #000, 0 0 3px #000; font-size: 12px; }
    .kontur-yorliq::before { display: none; }
    @media (max-width: 768px) { .xarita-oyna { flex-direction: column; } .panel { width: 100%; height: 45vh; } }
</style>
@endpush

@section('content')
<div class="xarita-oyna">
    <div id="map"></div>

    <div class="panel">
        {{-- ===== Filtr ===== --}}
        <div id="filtr">
            <h6>Filtr</h6>
            <select id="f-tuman" class="form-select form-select-sm mb-2">
                @if ($tumanlar->count() > 1)<option value="">Barcha tumanlar</option>@endif
                @foreach ($tumanlar as $t)
                    <option value="{{ $t->id }}">{{ $t->nomi }}</option>
                @endforeach
            </select>
            <select id="f-fermer" class="form-select form-select-sm mb-2">
                <option value="">Barcha fermerlar</option>
                @foreach ($fermerlar as $f)
                    <option value="{{ $f->id }}" @selected(request('fermer_id') == $f->id)>{{ $f->nomi }}</option>
                @endforeach
            </select>
            <div class="input-group input-group-sm mb-2">
                <input id="f-q" class="form-control" placeholder="Kontur raqami">
                <input id="f-ekin" class="form-control" placeholder="Ekin turi">
                <button id="f-qidir" class="btn btn-outline-secondary">Izlash</button>
            </div>
            <div class="form-check form-switch small mb-2">
                <input class="form-check-input" type="checkbox" id="f-yorliq" checked>
                <label class="form-check-label" for="f-yorliq">Kontur raqamlarini ko'rsatish</label>
            </div>
            <div id="jami" class="small text-muted"></div>

            @can('maydon.tahrir')
                <hr>
                <div id="chizish-xabar" class="alert alert-warning small py-2 d-none"></div>
                <p class="small text-muted mb-0">
                    <b>Yangi kontur chizish:</b> xaritaning chap tomonidagi <b>poligon</b> tugmasini bosing,
                    dala chegarasini nuqtama-nuqta belgilang va oxirgi nuqtani birinchisiga ulang.
                    Kontur raqami ro'yxatda bo'lsa (masalan, Excel'dan import qilingan), chegara o'sha yozuvga biriktiriladi.
                </p>
            @endcan
        </div>

        {{-- ===== Kontur formasi ===== --}}
        @can('maydon.tahrir')
        <form id="forma" class="d-none" autocomplete="off">
            <h6 id="forma-sarlavha">Yangi kontur</h6>
            <div id="forma-info" class="alert alert-info py-1 small mb-2"></div>
            <div id="forma-ogoh" class="alert alert-warning py-1 small mb-2 d-none"></div>

            <label class="form-label small mb-0">Tuman *</label>
            <select name="tuman_id" class="form-select form-select-sm mb-2" required>
                @if ($tumanlar->count() > 1)<option value="">— tanlang —</option>@endif
                @foreach ($tumanlar as $t)
                    <option value="{{ $t->id }}">{{ $t->nomi }}</option>
                @endforeach
            </select>

            <label class="form-label small mb-0">Kontur raqami *</label>
            <input name="kontur_raqami" list="chizilmaganlar" class="form-control form-control-sm" required>
            <datalist id="chizilmaganlar"></datalist>
            <div id="kontur-izoh" class="form-text mb-2"></div>

            <label class="form-label small mb-0">Massiv / MFY</label>
            <input name="massiv" class="form-control form-control-sm mb-2">

            <label class="form-label small mb-0">Fermer</label>
            <select name="fermer_id" class="form-select form-select-sm mb-2"></select>

            <div class="row g-2 mb-2">
                <div class="col">
                    <label class="form-label small mb-0">Ekin turi</label>
                    <input name="ekin_turi" list="ekinlar" class="form-control form-control-sm">
                    @include('maydonlar._ekinlar')
                </div>
                <div class="col">
                    <label class="form-label small mb-0">Hujjat bo'yicha, ga</label>
                    <input name="hujjat_maydon_ga" type="number" step="0.0001" min="0" class="form-control form-control-sm">
                </div>
            </div>

            <div class="row g-2 mb-2">
                <div class="col"><label class="form-label small mb-0">Ijara boshi</label>
                    <input type="date" name="ijara_boshi" class="form-control form-control-sm"></div>
                <div class="col"><label class="form-label small mb-0">Ijara oxiri</label>
                    <input type="date" name="ijara_oxiri" class="form-control form-control-sm"></div>
            </div>

            <label class="form-label small mb-0">Izoh</label>
            <textarea name="izoh" rows="2" class="form-control form-control-sm mb-2"></textarea>

            <div id="forma-xato" class="text-danger small mb-2"></div>
            <button type="submit" class="btn btn-success btn-sm">Saqlash</button>
            <button type="button" id="bekor" class="btn btn-secondary btn-sm">Bekor qilish</button>
            <p class="small text-muted mt-2 mb-0">Chegarani o'zgartirish uchun konturdagi oq nuqtalarni suring.</p>
        </form>
        @endcan
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.min.js"></script>
<script>
const BASE      = @json(url('/'));
const CSRF      = document.querySelector('meta[name="csrf-token"]').content;
const TAHRIR    = @json(auth()->user()->can('maydon.tahrir'));
const FERMERLAR = @json($fermerlar);
const FOKUS     = @json($fokus);
const CHIZISH   = @json($chizish);
const KALITLAR  = ['tuman_id', 'kontur_raqami', 'massiv', 'fermer_id', 'ekin_turi', 'hujjat_maydon_ga', 'ijara_boshi', 'ijara_oxiri', 'izoh'];

// ================= Xarita =================
const map = L.map('map').setView([41.4, 64.6], 6);

const sputnik = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    maxZoom: 19, attribution: 'Tiles © Esri'
}).addTo(map);
const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '© OpenStreetMap'
});
L.control.layers({ "Sun'iy yo'ldosh": sputnik, 'Oddiy xarita': osm }).addTo(map);
L.control.scale({ imperial: false }).addTo(map);

if (TAHRIR) {
    map.pm.addControls({
        position: 'topleft',
        drawMarker: false, drawCircleMarker: false, drawPolyline: false,
        drawRectangle: false, drawCircle: false, drawText: false,
        editMode: false, dragMode: false, cutPolygon: false, removalMode: false, rotateMode: false,
    });
    map.pm.setGlobalOptions({ snappable: true, snapDistance: 15, allowSelfIntersection: false });
}

const qatlam = L.featureGroup().addTo(map);
let qatlamlar = {};       // id -> layer
let joriyQatlam = null;   // chizilayotgan yoki tahrirlanayotgan kontur
let joriyId = null;       // null — yangi kontur
let aslHolat = null;      // tahrirni bekor qilish uchun asl koordinatalar
let chizilmaganlar = {};  // kontur_raqami -> ma'lumot (joriy tuman)
let fokuslandi = false;
let chizishYozuvi = CHIZISH; // ?chizish=ID bilan kelinganda

const forma = document.getElementById('forma');
const filtrPanel = document.getElementById('filtr');
const $ = id => document.getElementById(id);

// ================= Yordamchilar =================
const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const rang = id => id ? `hsl(${(id * 137.508) % 360}, 85%, 50%)` : '#9ca3af';
const ga = v => v === null || v === undefined ? '—' : Number(v).toFixed(2);

async function api(url, method = 'GET', body = null) {
    const res = await fetch(BASE + url, {
        method,
        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: body ? JSON.stringify(body) : null,
    });
    let data = {};
    try { data = await res.json(); } catch (e) {}
    return { status: res.status, ok: res.ok, data };
}

// ================= Konturlarni yuklash =================
async function yukla(moslash = false) {
    const p = new URLSearchParams();
    for (const [k, el] of [['tuman_id', 'f-tuman'], ['fermer_id', 'f-fermer'], ['ekin_turi', 'f-ekin'], ['q', 'f-q']]) {
        const v = $(el).value.trim();
        if (v) p.set(k, v);
    }
    const { ok, data } = await api('/api/maydonlar?' + p);
    if (!ok) { alert("Konturlarni yuklab bo'lmadi"); return; }

    qatlam.clearLayers();
    qatlamlar = {};
    let jami = 0;
    const yorliq = $('f-yorliq').checked;

    L.geoJSON(data, {
        style: f => ({ color: rang(f.properties.fermer_id), weight: 2, fillOpacity: 0.3 }),
        onEachFeature: (f, layer) => {
            jami += f.properties.maydon_ga || 0;
            qatlamlar[f.properties.id] = layer;
            if (yorliq) {
                layer.bindTooltip(esc(f.properties.kontur_raqami), { permanent: true, direction: 'center', className: 'kontur-yorliq' });
            } else {
                layer.bindTooltip(esc(f.properties.kontur_raqami));
            }
            layer.bindPopup(() => popup(f.properties));
        },
    }).eachLayer(l => qatlam.addLayer(l));

    $('jami').textContent = `${data.features.length} ta kontur, jami ${jami.toFixed(2)} ga`;

    if (FOKUS && !fokuslandi && qatlamlar[FOKUS]) {
        fokuslandi = true;
        map.fitBounds(qatlamlar[FOKUS].getBounds(), { maxZoom: 17 });
        qatlamlar[FOKUS].openPopup();
    } else if (moslash && qatlam.getLayers().length) {
        map.fitBounds(qatlam.getBounds(), { maxZoom: 16 });
    }
}

function popup(p) {
    let h = `<b>Kontur: ${esc(p.kontur_raqami)}</b><br>
        Tuman: ${esc(p.tuman)}${p.massiv ? ', ' + esc(p.massiv) : ''}<br>
        Fermer: ${p.fermer ? `<a href="${BASE}/fermerlar/${p.fermer_id}">${esc(p.fermer)}</a> (STIR ${esc(p.stir)})` : '<i>biriktirilmagan</i>'}<br>
        ${p.toifa ? `<span class="badge" style="background:${esc(p.toifa_rang || '#6c757d')}">${esc(p.toifa)}</span><br>` : ''}
        ${p.yonalishlar ? `Yo'nalishi: ${esc(p.yonalishlar)}<br>` : ''}
        ${p.rahbar ? `Rahbar: ${esc(p.rahbar)}<br>` : ''}
        ${p.telefon ? `Telefon: <a href="tel:${esc(p.telefon.replace(/[^\d+]/g, ''))}">${esc(p.telefon)}</a><br>` : ''}
        ${p.soliq_qarzi > 0 ? `<span class="text-danger fw-bold">Soliq qarzi: ${Number(p.soliq_qarzi).toLocaleString('ru-RU')} so'm</span><br>` : ''}
        ${p.faol_topshiriq > 0 ? `<a href="${BASE}/fermerlar/${p.fermer_id}#topshiriqlar" class="badge bg-warning text-dark text-decoration-none">${p.faol_topshiriq} ta bajarilmagan topshiriq</a><br>` : ''}
        Xarita bo'yicha: <b>${ga(p.maydon_ga)} ga</b>`;
    if (p.hujjat_maydon_ga !== null) h += `<br>Hujjat bo'yicha: ${ga(p.hujjat_maydon_ga)} ga`;
    h += `<br>Ekin: ${esc(p.ekin_turi || '—')}`;
    if (p.ijara_boshi || p.ijara_oxiri) h += `<br>Ijara: ${esc(p.ijara_boshi || '?')} — ${esc(p.ijara_oxiri || '?')}`;
    if (p.izoh) h += `<br>Izoh: ${esc(p.izoh)}`;
    if (TAHRIR) {
        h += `<div class="mt-2 d-flex gap-1 flex-wrap">
            <button class="btn btn-primary btn-sm" onclick="tahrirla(${p.id})">Tahrirlash</button>
            <a class="btn btn-outline-secondary btn-sm" href="${BASE}/maydonlar/${p.id}/tahrir">Tarix</a>
            <button class="btn btn-outline-danger btn-sm" onclick="konturOchir(${p.id})">Chegarani o'chirish</button>
        </div>`;
    }
    return h;
}

// ================= Forma =================
function fermerVariantlari(tumanId, tanlangan) {
    const s = forma.elements.fermer_id;
    s.innerHTML = '<option value="">— Biriktirilmagan —</option>';
    for (const f of FERMERLAR) {
        if (tumanId && String(f.tuman_id) !== String(tumanId)) continue;
        s.insertAdjacentHTML('beforeend', `<option value="${f.id}">${esc(f.nomi)} (${esc(f.stir)})</option>`);
    }
    s.value = tanlangan ?? '';
}

async function chizilmaganlarniYukla(tumanId) {
    const dl = $('chizilmaganlar');
    dl.innerHTML = '';
    chizilmaganlar = {};
    if (!tumanId) return;
    const { ok, data } = await api('/api/chizilmaganlar?tuman_id=' + tumanId);
    if (!ok) return;
    for (const m of data) {
        chizilmaganlar[m.kontur_raqami] = m;
        dl.insertAdjacentHTML('beforeend',
            `<option value="${esc(m.kontur_raqami)}">${esc([m.massiv, m.fermer, m.hujjat_maydon_ga ? m.hujjat_maydon_ga + ' ga' : ''].filter(Boolean).join(', '))}</option>`);
    }
}

function maydonlarniToldir(p) {
    for (const k of KALITLAR) {
        if (k === 'fermer_id') continue;
        forma.elements[k].value = p[k] ?? '';
    }
    fermerVariantlari(p.tuman_id, p.fermer_id);
}

function formaOch(p) {
    forma.reset();
    $('forma-xato').textContent = '';
    $('kontur-izoh').textContent = '';
    $('forma-ogoh').classList.add('d-none');
    $('forma-sarlavha').textContent = joriyId ? `Tahrirlash: ${p.kontur_raqami}` : 'Yangi kontur';

    if (p) {
        maydonlarniToldir(p);
    } else {
        const t = $('f-tuman').value || forma.elements.tuman_id.value;
        forma.elements.tuman_id.value = t;
        fermerVariantlari(t, null);
    }
    forma.elements.tuman_id.disabled = !!joriyId && forma.elements.tuman_id.options.length <= 1;
    forma.elements.kontur_raqami.readOnly = false;

    if (!joriyId) chizilmaganlarniYukla(forma.elements.tuman_id.value);

    forma.classList.remove('d-none');
    filtrPanel.classList.add('d-none');
}

function formaYop() {
    forma.classList.add('d-none');
    filtrPanel.classList.remove('d-none');
    joriyQatlam = null; joriyId = null; aslHolat = null;
}

function bekor() {
    if (joriyQatlam) {
        joriyQatlam.pm.disable();
        joriyQatlam.off('pm:edit', tekshirKontur);
        if (joriyId === null) map.removeLayer(joriyQatlam);
        else if (aslHolat) joriyQatlam.setLatLngs(aslHolat);
    }
    formaYop();
}

// Chizilayotgan konturning maydoni va kesishmalari
async function tekshirKontur() {
    if (!joriyQatlam) return;
    const { ok, data } = await api('/api/kesishish', 'POST', {
        geometriya: joriyQatlam.toGeoJSON().geometry,
        istisno_id: joriyId,
    });
    const info = $('forma-info'), ogoh = $('forma-ogoh');
    if (!ok) {
        info.textContent = (data.errors && Object.values(data.errors).flat()[0]) || data.message || "Kontur noto'g'ri";
        return;
    }
    info.textContent = `Chizilgan maydon: ${data.maydon_ga.toFixed(4)} ga`;
    ogoh.classList.toggle('d-none', data.kesishmalar.length === 0);
    ogoh.innerHTML = data.kesishmalar.length
        ? '<b>Diqqat! Boshqa konturlar bilan kesishadi:</b><br>' + data.kesishmalar
            .map(k => `${esc(k.kontur_raqami)} (${esc(k.tuman)}, ${esc(k.fermer || '—')}) — ${k.kesishma_ga} ga`).join('<br>')
        : '';
}

// ================= Chizish / tahrirlash =================
if (TAHRIR) {
    map.on('pm:create', e => {
        if (joriyQatlam) bekor();
        joriyQatlam = e.layer;
        joriyId = null;
        joriyQatlam.pm.enable({ snappable: true, allowSelfIntersection: false });
        joriyQatlam.on('pm:edit', tekshirKontur);

        if (chizishYozuvi) {
            // ?chizish=ID — oldindan tanlangan kontur
            formaOch(chizishYozuvi);
            joriyId = null;
            $('kontur-izoh').textContent = "Ro'yxatdagi kontur — chegara shu yozuvga biriktiriladi.";
            chizishYozuvi = null;
            $('chizish-xabar').classList.add('d-none');
        } else {
            formaOch(null);
        }
        tekshirKontur();
    });

    forma.elements.tuman_id.addEventListener('change', e => {
        fermerVariantlari(e.target.value, null);
        if (!joriyId) chizilmaganlarniYukla(e.target.value);
    });

    // Ro'yxatdagi (chizilmagan) kontur tanlansa — ma'lumotlarini to'ldirish
    forma.elements.kontur_raqami.addEventListener('input', e => {
        if (joriyId) return;
        const v = e.target.value.trim();
        const m = chizilmaganlar[v];
        if (m) {
            maydonlarniToldir(m);
            $('kontur-izoh').textContent = "Ro'yxatdagi kontur — chegara shu yozuvga biriktiriladi.";
        } else {
            $('kontur-izoh').textContent = v ? "Yangi kontur sifatida qo'shiladi." : '';
        }
    });

    forma.addEventListener('submit', e => { e.preventDefault(); saqlash(false); });
    $('bekor').addEventListener('click', bekor);

    if (CHIZISH) {
        const x = $('chizish-xabar');
        x.innerHTML = `<b>${esc(CHIZISH.kontur_raqami)}</b> konturini chizing: poligon tugmasini bosib, chegarani belgilang.`;
        x.classList.remove('d-none');
        $('f-tuman').value = CHIZISH.tuman_id;
        map.pm.enableDraw('Polygon', { snappable: true });
    }
}

window.tahrirla = function (id) {
    if (joriyQatlam) bekor();
    map.closePopup();
    const layer = qatlamlar[id];
    if (!layer) return;
    joriyQatlam = layer;
    joriyId = id;
    aslHolat = JSON.parse(JSON.stringify(layer.getLatLngs()));
    layer.pm.enable({ snappable: true, allowSelfIntersection: false });
    layer.on('pm:edit', tekshirKontur);
    formaOch(layer.feature.properties);
    tekshirKontur();
};

window.konturOchir = async function (id) {
    if (!confirm("Kontur chegarasini xaritadan o'chirasizmi?\nKontur raqami va fermer ma'lumotlari ro'yxatda qoladi.")) return;
    const { ok, data } = await api(`/api/kontur/${id}`, 'DELETE');
    if (ok) { map.closePopup(); yukla(); } else alert(data.message || 'Xatolik');
};

async function saqlash(ruxsat) {
    forma.elements.tuman_id.disabled = false;
    const body = Object.fromEntries(new FormData(forma));
    body.geometriya = joriyQatlam.toGeoJSON().geometry;
    body.ruxsat_kesishma = ruxsat;

    const { status, ok, data } = await api(
        joriyId ? `/api/kontur/${joriyId}` : '/api/kontur',
        joriyId ? 'PUT' : 'POST',
        body
    );

    if (status === 409) {
        const royxat = data.kesishmalar.map(k => `• ${k.kontur_raqami} (${k.fermer || '—'}): ${k.kesishma_ga} ga`).join('\n');
        if (confirm(`Bu kontur boshqa konturlar bilan kesishadi:\n${royxat}\n\nBaribir saqlansinmi?`)) return saqlash(true);
        return;
    }
    if (!ok) {
        const xatolar = data.errors ? Object.values(data.errors).flat() : [data.message || 'Xatolik yuz berdi'];
        $('forma-xato').innerHTML = xatolar.map(esc).join('<br>');
        return;
    }

    joriyQatlam.pm.disable();
    if (joriyId === null) map.removeLayer(joriyQatlam);
    formaYop();
    await yukla();
}

// ================= Filtr =================
$('f-tuman').addEventListener('change', () => yukla(true));
$('f-fermer').addEventListener('change', () => yukla(true));
$('f-qidir').addEventListener('click', () => yukla(true));
$('f-yorliq').addEventListener('change', () => yukla(false));
for (const id of ['f-q', 'f-ekin']) {
    $(id).addEventListener('keydown', e => { if (e.key === 'Enter') yukla(true); });
}

yukla(true);
</script>
@endpush
