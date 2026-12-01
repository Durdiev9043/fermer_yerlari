<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Super admin — barcha foydalanuvchilarni boshqaradi.
 * Tuman rahbari — faqat o'z tumanidagi operator va xodimlarni.
 */
class FoydalanuvchiController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();

        $royxat = User::with('tuman:id,nomi')
            ->when(! $u->superAdminmi(), fn ($q) => $q->where('tuman_id', $u->tuman_id)->where('rol', '!=', User::SUPER))
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('tuman_id', $r->integer('tuman_id')))
            ->when($r->filled('rol'), fn ($q) => $q->where('rol', $r->rol))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%' . $r->q . '%')
                ->orWhere('login', 'like', '%' . $r->q . '%')))
            ->orderByRaw("CASE rol WHEN 'super_admin' THEN 0 WHEN 'tuman_rahbari' THEN 1 WHEN 'operator' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('foydalanuvchilar.index', [
            'foydalanuvchilar' => $royxat,
            'tumanlar'         => $this->tumanlar(),
            'rollar'           => User::rollar(),
        ]);
    }

    public function create()
    {
        return view('foydalanuvchilar.form', [
            'f'        => new User(['faol' => true, 'tuman_id' => auth()->user()->tuman_id]),
            'tumanlar' => $this->tumanlar(),
            'rollar'   => $this->ruxsatliRollar(),
        ]);
    }

    public function store(Request $r)
    {
        $f = User::create($this->tekshir($r));
        Jurnal::yoz('yaratildi', $f, ['login' => $f->login, 'rol' => $f->rol]);

        return redirect()->route('foydalanuvchilar.index')->with('xabar', "Foydalanuvchi qo'shildi");
    }

    public function edit(User $user)
    {
        $this->tahrirlashMumkin($user);

        return view('foydalanuvchilar.form', [
            'f'        => $user,
            'tumanlar' => $this->tumanlar(),
            'rollar'   => $this->ruxsatliRollar(),
        ]);
    }

    public function update(Request $r, User $user)
    {
        $this->tahrirlashMumkin($user);
        $data = $this->tekshir($r, $user);

        // O'zini bloklash yoki rolini tushirishning oldini olish
        if ($user->is(auth()->user())) {
            unset($data['rol'], $data['faol'], $data['tuman_id']);
        }

        $eski = $user->getOriginal();
        $user->update($data);
        Jurnal::ozgarish($user, $eski);

        return redirect()->route('foydalanuvchilar.index')->with('xabar', 'Saqlandi');
    }

    // ---------- yordamchilar ----------

    private function ruxsatliRollar(): array
    {
        $hammasi = User::rollar();

        return auth()->user()->superAdminmi()
            ? $hammasi
            : Arr::only($hammasi, config('ruxsatlar.rahbar_yaratadi', []));
    }

    private function tahrirlashMumkin(User $f): void
    {
        $u = auth()->user();
        if ($u->superAdminmi()) {
            return;
        }

        abort_unless(
            (int) $f->tuman_id === (int) $u->tuman_id && in_array($f->rol, config('ruxsatlar.rahbar_yaratadi', []), true),
            403,
            "Bu foydalanuvchini tahrirlashga ruxsatingiz yo'q."
        );
    }

    private function tekshir(Request $r, ?User $f = null): array
    {
        $this->tumanniMajburla($r);

        $data = $r->validate([
            'name'     => 'required|string|max:255',
            'login'    => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/',
                           Rule::unique('users', 'login')->ignore($f?->id)],
            'telefon'  => 'nullable|string|max:20',
            'email'    => 'nullable|email|max:255',
            'rol'      => ['required', Rule::in(array_keys($this->ruxsatliRollar()))],
            'tuman_id' => ['nullable', 'required_unless:rol,' . User::SUPER, 'integer', 'exists:tumanlar,id'],
            'password' => [$f ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'login.regex'              => "Login faqat lotin harflari, raqamlar va _ . - belgilaridan iborat bo'lsin.",
            'tuman_id.required_unless' => 'Tumanni tanlang.',
        ], [
            'name' => 'F.I.Sh.', 'login' => 'Login', 'rol' => 'Rol', 'password' => 'Parol',
        ]);

        $data['faol'] = $r->boolean('faol');
        if ($data['rol'] === User::SUPER) {
            $data['tuman_id'] = null;
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}
