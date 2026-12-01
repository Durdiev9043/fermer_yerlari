@extends('layout')
@section('title', 'Import')

@section('content')
<div class="container py-4">
    <h4 class="mb-3">Ma'lumotlarni import qilish</h4>

    @if ($n = session('natija'))
        <div class="alert {{ count($n['xatolar']) ? 'alert-warning' : 'alert-success' }}">
            <b>Natija:</b> yangi — {{ $n['yangi'] }}, yangilandi — {{ $n['yangilandi'] }}, xatolar — {{ count($n['xatolar']) }}
            @if (count($n['xatolar']))
                <details class="mt-2">
                    <summary>Xatolar ro'yxati</summary>
                    <ul class="small mb-0 mt-2">
                        @foreach (array_slice($n['xatolar'], 0, 300) as $x)<li>{{ $x }}</li>@endforeach
                    </ul>
                    @if (count($n['xatolar']) > 300)<div class="small">... va yana {{ count($n['xatolar']) - 300 }} ta</div>@endif
                </details>
            @endif
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        {{-- ===== CSV ===== --}}
        <div class="col-lg-6">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h5>1. Kontur raqamlari ro'yxati (Excel → CSV)</h5>
                <p class="small text-muted">
                    Hujjatlardagi konturlar: raqami, fermer STIR, hujjat bo'yicha maydoni va h.k.
                    Chegaralari keyin xaritada chiziladi yoki 2-usul bilan import qilinadi.
                    Kontur raqami tumanda bor bo'lsa — ma'lumotlari yangilanadi, yo'q bo'lsa — qo'shiladi.
                </p>
                <p class="small">
                    Ustunlar: <code>kontur_raqami</code> (majburiy), <code>stir</code>, <code>massiv</code>,
                    <code>hujjat_maydon_ga</code>, <code>ekin_turi</code>, <code>ijara_boshi</code>, <code>ijara_oxiri</code>, <code>izoh</code>.
                    Sanalar: <code>31.12.2030</code> yoki <code>2030-12-31</code>.
                    <br><a href="{{ route('import.namuna') }}">Namuna faylni yuklab olish</a>
                </p>
                <p class="small text-muted">
                    Excel'da: <i>Fayl → Saqlash sifatida → "CSV UTF-8 (vergul bilan ajratilgan)"</i>.
                    STIR bo'yicha fermerlar oldindan "Fermerlar" bo'limida kiritilgan bo'lishi kerak.
                </p>

                <form method="POST" action="{{ route('import.csv') }}" enctype="multipart/form-data">
                    @csrf
                    @include('import._tuman')
                    <div class="mb-3">
                        <label class="form-label">CSV fayl</label>
                        <input type="file" name="fayl" accept=".csv,.txt" class="form-control" required>
                    </div>
                    <button class="btn btn-success">Import qilish</button>
                </form>
            </div></div>
        </div>

        {{-- ===== GeoJSON ===== --}}
        <div class="col-lg-6">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h5>2. Kontur chegaralari (QGIS → GeoJSON)</h5>
                <p class="small text-muted">
                    Kadastr yoki tuman bo'limidan olingan Shapefile'ni QGIS'da oching:
                    <i>qatlam ustida o'ng tugma → Export → Save Features As</i>,
                    Format: <b>GeoJSON</b>, CRS: <b>EPSG:4326 - WGS 84</b>.
                </p>
                <p class="small text-muted">
                    Har bir poligon kontur raqami bo'yicha mavjud yozuvga biriktiriladi.
                    Ro'yxatda yo'q kontur raqamlari yangi yozuv sifatida qo'shiladi.
                </p>

                <form method="POST" action="{{ route('import.geojson') }}" enctype="multipart/form-data">
                    @csrf
                    @include('import._tuman')
                    <div class="mb-3">
                        <label class="form-label">Kontur raqami yozilgan maydon (atribut) nomi</label>
                        <input name="kontur_maydon" value="{{ old('kontur_maydon', 'kontur') }}" class="form-control" required>
                        <div class="form-text">QGIS'dagi atributlar jadvalidagi ustun nomi, masalan: <code>kontur</code>, <code>KONTUR_NO</code>.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">GeoJSON fayl</label>
                        <input type="file" name="fayl" accept=".geojson,.json" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="ustiga_yozish" value="1" id="ustiga">
                        <label class="form-check-label" for="ustiga">Allaqachon chizilgan konturlarning chegarasini ham almashtirish</label>
                    </div>
                    <button class="btn btn-success">Import qilish</button>
                </form>
            </div></div>
        </div>
    </div>
</div>
@endsection
