{{--
    Sinf qatorlari (hosil va punkt qarzi formalari uchun).
    Ekin tanlanganda uning har bir sinfi uchun alohida qator ochiladi: tonna, narx (sinf narxi taklif qilinadi), summa.
    Bo'sh qatorlar saqlanmaydi. $rejim: 'hosil' | 'qarz'
--}}
<div class="sinf-qatorlar mt-2" data-rejim="{{ $rejim }}" data-eski="{{ json_encode(old('_forma') === $rejim ? old('qatorlar') : null) }}">
    <input type="hidden" name="_forma" value="{{ $rejim }}">
    <div class="table-responsive">
        <table class="table table-sm table-bordered bg-white mb-1 align-middle">
            <thead class="table-light">
                <tr>
                    <th class="sq-sinf" style="width: 22%">Sinf</th>
                    <th class="sq-t">Tonna</th>
                    <th class="sq-t">Narx, so'm/t</th>
                    <th>Summa, so'm</th>
                    <th style="width: 1%"></th>
                </tr>
            </thead>
            <tbody></tbody>
            <tfoot>
                <tr class="fw-bold table-light">
                    <td class="sq-sinf">Jami</td>
                    <td class="sq-t sq-jami-t text-end"></td>
                    <td class="sq-t"></td>
                    <td class="sq-jami-s text-end"></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-link p-0 sq-qosh">+ qator qo'shish</button>
    <span class="small text-muted ms-2 sq-izoh"></span>
</div>

@once
@push('scripts')
<script>
/* Sinf qatorlari: ekin tanlovi (select.sq-ekin, option[data-sinflar]) ga bog'lanadi */
document.querySelectorAll('.sinf-qatorlar').forEach(function (blok) {
    const forma = blok.closest('form');
    const ekinSel = forma.querySelector('.sq-ekin');
    const tbody = blok.querySelector('tbody');
    const rejim = blok.dataset.rejim;
    let eski = null;
    try { eski = JSON.parse(blok.dataset.eski || 'null'); } catch (e) {}
    const son = s => { const v = parseFloat(String(s ?? '').replace(/\s/g, '').replace(',', '.')); return isNaN(v) ? null : v; };
    const fmt = (v, k) => v === null ? '' : v.toLocaleString('ru-RU', { maximumFractionDigits: k }).replace(/,/g, ',');

    function sinflar() {
        const o = ekinSel?.options[ekinSel.selectedIndex];
        try { return JSON.parse(o?.dataset.sinflar || '[]'); } catch (e) { return []; }
    }
    // Qarz formasida ekin tanlanmasa — faqat pulda (summa)
    function faqatPul() { return rejim === 'qarz' && !(ekinSel && ekinSel.value); }

    function qator(q) {
        const s = sinflar();
        const tr = document.createElement('tr');
        const i = tbody.children.length;
        tr.innerHTML =
            '<td class="sq-sinf"><select class="form-select form-select-sm" name="qatorlar[' + i + '][sinf]"><option value="">—</option>' +
                s.map(x => '<option value="' + x.nomi.replace(/"/g, '&quot;') + '" data-narx="' + (x.narx ?? '') + '">' + x.nomi + '</option>').join('') + '</select></td>' +
            '<td class="sq-t"><input class="form-control form-control-sm text-end" inputmode="decimal" name="qatorlar[' + i + '][miqdor]" placeholder="0,000"></td>' +
            '<td class="sq-t"><input class="form-control form-control-sm text-end" inputmode="decimal" name="qatorlar[' + i + '][narx]"></td>' +
            '<td><input class="form-control form-control-sm text-end" inputmode="decimal" name="qatorlar[' + i + '][summa]" placeholder="avtomatik"></td>' +
            '<td><button type="button" class="btn btn-sm btn-link text-danger p-0 sq-ochir" title="Qatorni olib tashlash">×</button></td>';
        tbody.appendChild(tr);
        const [sinf, miqdor, narx, summa] = tr.querySelectorAll('select, input');
        if (q) { sinf.value = q.sinf ?? ''; miqdor.value = q.miqdor ?? ''; narx.value = q.narx ?? ''; summa.value = q.summa ?? ''; }
        sinf.addEventListener('change', () => {
            const n = sinf.options[sinf.selectedIndex]?.dataset.narx;
            if (n && !narx.value) narx.value = n;
            hisobla();
        });
        if (q?.sinf && !narx.value) sinf.dispatchEvent(new Event('change'));
        return tr;
    }

    function hisobla() {
        let t = 0, sm = 0;
        tbody.querySelectorAll('tr').forEach(tr => {
            const [, miqdor, narx, summa] = tr.querySelectorAll('select, input');
            const m = son(miqdor.value), n = son(narx.value), s = son(summa.value);
            const avto = (m !== null && n !== null) ? Math.round(m * n) : null;
            summa.placeholder = avto !== null ? fmt(avto, 0) : 'avtomatik';
            // Qarz: summa va narx berilsa — tonna hisoblanadi
            if (rejim === 'qarz' && m === null && s !== null && n) miqdor.placeholder = fmt(s / n, 3); else miqdor.placeholder = '0,000';
            t += m ?? (rejim === 'qarz' && s !== null && n ? s / n : 0);
            sm += s ?? avto ?? 0;
        });
        blok.querySelector('.sq-jami-t').textContent = t ? fmt(t, 3) + ' t' : '';
        blok.querySelector('.sq-jami-s').textContent = sm ? fmt(sm, 0) : '';
    }

    function qayta(q) {
        tbody.innerHTML = '';
        const s = sinflar(), pul = faqatPul();
        blok.querySelectorAll('.sq-sinf').forEach(el => el.classList.toggle('d-none', pul || !s.length));
        blok.querySelectorAll('.sq-t').forEach(el => el.classList.toggle('d-none', pul));
        blok.querySelector('.sq-qosh').classList.toggle('d-none', pul);
        blok.querySelector('.sq-izoh').textContent = pul
            ? "Ekin tanlanmagan — qarz faqat pulda yoziladi. Hosil hisobida yozish uchun ekinni tanlang."
            : (s.length ? "Har bir sinf uchun tonnani kiriting; bo'sh qatorlar saqlanmaydi." : '');
        if (q && q.length) q.forEach(x => qator(x));
        else if (!pul && s.length) s.forEach(x => qator({ sinf: x.nomi }));
        else qator(null);
        hisobla();
    }

    blok.querySelector('.sq-qosh').addEventListener('click', () => { qator(null); hisobla(); });
    tbody.addEventListener('input', hisobla);
    tbody.addEventListener('click', e => {
        if (!e.target.classList.contains('sq-ochir')) return;
        e.target.closest('tr').remove();
        // indekslarni qayta raqamlash
        [...tbody.children].forEach((tr, i) => tr.querySelectorAll('[name]').forEach(el => el.name = el.name.replace(/qatorlar\[\d+\]/, 'qatorlar[' + i + ']')));
        if (!tbody.children.length) qator(null);
        hisobla();
    });
    ekinSel?.addEventListener('change', () => qayta(null));
    qayta(Array.isArray(eski) ? eski : null);
});
</script>
@endpush
@endonce
