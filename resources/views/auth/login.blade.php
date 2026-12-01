<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kirish — {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-success bg-gradient d-flex align-items-center" style="min-height: 100vh">
<div class="container" style="max-width: 400px">
    <div class="card shadow">
        <div class="card-body p-4">
            <h4 class="text-center mb-1">Fermer yerlari</h4>
            <p class="text-center text-muted small mb-4">Yer maydonlarini hisobga olish tizimi</p>

            <form method="POST" action="{{ url('/kirish') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Login</label>
                    <input name="login" value="{{ old('login') }}" class="form-control @error('login') is-invalid @enderror" autofocus required>
                    @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Parol</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="eslab_qol" id="eslab">
                    <label class="form-check-label" for="eslab">Eslab qolish</label>
                </div>
                <button class="btn btn-success w-100">Kirish</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
