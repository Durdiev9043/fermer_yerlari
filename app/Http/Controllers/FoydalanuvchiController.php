<?php

namespace App\Http\Controllers;

use App\Models\QabulPunkti;
use App\Models\Tuman;
use App\Models\User;
use App\Models\Viloyat;
use App\Support\Jurnal;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Foydalanuvchilarni boshqarish:
 *  - super admin — hammasi;
 *  - viloyat rahbari — o'z viloyatidagi viloyat operatori/xodimi va tumanlardagi tuman rollari;
 *  - tuman rahbari — o'z tumanidagi operator va xodimlar.
 * Kim kimni yarata olishi config/ruxsatlar.php dagi "yaratadi" bilan belgilanadi.
 */
class FoydalanuvchiController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();

        $royxat = User::boshqaruvda($u)->with(['tuman:id,nomi', 'viloyat:id,nomi'])
            ->when($r->filled('viloyat_id'), fn ($q) => $q->where(fn ($w) => $w
                ->where('viloyat_id', $r->integer('viloyat_id'))
                ->orWhereIn('tuman_id', Tuman::where('viloyat_id', $r->integer('viloyat_id'))->select('id'))))
            ->when($r->filled('tuman_id'), fn ($q) => $q->where('tuman_id', $r->integer('tuman_id')))
            ->when($r->filled('rol'), fn ($q) => $q->where('rol', $r->rol))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%' . $r->q . '%')
                ->orWhere('login', 'like', '%' . $r->q . '%')))
            ->orderByRaw($this->rolTartibi())
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('foydalanuvchilar.index', [
            'foydalanuvchilar' => $royxat,
            'viloyatlar'       => Viloyat::ruxsatli()->orderBy('nomi')->get(['id', 'nomi']),
            'tumanlar'         => $this->tumanlar(),
            'rollar'           => User::rollar(),
        ]);
    }

    public function create()
    {
        $u = auth()->user();

        return $this->forma(new User([
            'faol'       => true,
            'viloyat_id' => $u->daraja() === 'viloyat' ? $u->viloyat_id : null,
            'tuman_id'   => $u->daraja() === 'tuman' ? $u->tuman_id : null,
        ]));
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

        return $this->forma($user);
    }

    public function update(Request $r, User $user)
    {
        $this->tahrirlashMumkin($user);

        // O'z rolini, hududini va faolligini o'zgartirib bo'lmaydi
        if ($user->is(auth()->user())) {
            $r->merge([
                'rol' => $user->rol, 'viloyat_id' => $user->viloyat_id, 'tuman_id' => $user->tuman_id, 'punkt_id' => $user->punkt_id,
                'faol' => $user->faol ? '1' : '0',
            ]);
        }

        $data = $this->tekshir($r, $user);
        $eski = $user->getOriginal();
        $user->update($data);
        Jurnal::ozgarish($user, $eski);

        return redirect()->route('foydalanuvchilar.index')->with('xabar', 'Saqlandi');
    }

    // ---------- yordamchilar ----------

    private function forma(User $f)
    {
        $rollar = $this->ruxsatliRollar();
        // O'zini tahrirlayotganda ro'yxatda o'z roli ham bo'lsin
        if ($f->exists && ! isset($rollar[$f->rol])) {
            $rollar[$f->rol] = $f->rolNomi();
        }

        return view('foydalanuvchilar.form', [
            'f'          => $f,
            'viloyatlar' => Viloyat::ruxsatli()->orderBy('nomi')->get(['id', 'nomi']),
            'tumanlar'   => $this->tumanlar(),
            'rollar'     => $rollar,
            'darajalar'  => collect(config('ruxsatlar.rollar'))->map(fn ($x) => $x['daraja'] ?? 'tuman')->all(),
            'punktRollari' => collect(config('ruxsatlar.rollar'))->filter(fn ($x) => $x['punkt'] ?? false)->keys()->values()->all(),
            'punktlar'   => QabulPunkti::ruxsatli()->orderBy('nomi')->get(['id', 'nomi', 'tuman_id']),
        ]);
    }

    /** Joriy foydalanuvchi tayinlay oladigan rollar: ['viloyat_operatori' => 'Viloyat operatori', ...] */
    private function ruxsatliRollar(): array
    {
        return Arr::only(User::rollar(), auth()->user()->yaratadiganRollar());
    }

    private function tahrirlashMumkin(User $f): void
    {
        $u = auth()->user();
        if ($u->superAdminmi() || $f->is($u)) {
            return;
        }

        $hududda = match ($f->daraja()) {
            'viloyat'    => $u->daraja() === 'viloyat' && (int) $f->viloyat_id === (int) $u->viloyat_id,
            'tuman'      => $u->tumanRuxsati($f->tuman_id),
            default      => false,
        };

        abort_unless($hududda && in_array($f->rol, $u->yaratadiganRollar(), true), 403,
            "Bu foydalanuvchini tahrirlashga ruxsatingiz yo'q.");
    }

    private function tekshir(Request $r, ?User $f = null): array
    {
        $u = auth()->user();
        $ozi = $f && $f->is($u);
        $ruxsatli = $ozi ? [$f->rol => $f->rolNomi()] : $this->ruxsatliRollar();
        $daraja = User::rolDarajasi($r->input('rol'));

        // Hudud cheklovi: viloyat rahbari faqat o'z viloyati, tuman rahbari faqat o'z tumani
        if (! $ozi) {
            if ($u->daraja() === 'viloyat' && $daraja === 'viloyat') {
                $r->merge(['viloyat_id' => $u->viloyat_id]);
            }
            if ($u->daraja() === 'tuman') {
                $r->merge(['tuman_id' => $u->tuman_id]);
            }
        }

        $data = $r->validate([
            'name'       => 'required|string|max:255',
            'login'      => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_.-]+$/',
                             Rule::unique('users', 'login')->ignore($f?->id)],
            'telefon'    => 'nullable|string|max:20',
            'email'      => 'nullable|email|max:255',
            'rol'        => ['required', Rule::in(array_keys($ruxsatli))],
            'viloyat_id' => ['nullable', Rule::requiredIf($daraja === 'viloyat'), 'integer', 'exists:viloyatlar,id'],
            'tuman_id'   => ['nullable', Rule::requiredIf($daraja === 'tuman'), 'integer', 'exists:tumanlar,id'],
            'punkt_id'   => ['nullable', Rule::requiredIf(User::punktRolimi($r->input('rol'))), 'integer',
                             Rule::exists('qabul_punktlari', 'id')->where('tuman_id', (int) $r->input('tuman_id'))],
            'password'   => [$f ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'login.regex'          => "Login faqat lotin harflari, raqamlar va _ . - belgilaridan iborat bo'lsin.",
            'viloyat_id.required'  => 'Viloyatni tanlang.',
            'tuman_id.required'    => 'Tumanni tanlang.',
            'punkt_id.required'    => 'Punkt xodimi uchun qabul punktini tanlang.',
            'punkt_id.exists'      => 'Tanlangan punkt shu tumanga tegishli emas.',
        ], [
            'name' => 'F.I.Sh.', 'login' => 'Login', 'rol' => 'Rol', 'password' => 'Parol',
        ]);

        $data['faol'] = $r->boolean('faol');

        switch ($daraja) {
            case 'respublika':
                $data['viloyat_id'] = null;
                $data['tuman_id'] = null;
                break;
            case 'viloyat':
                $data['tuman_id'] = null;
                abort_unless($ozi || $u->superAdminmi() || (int) $data['viloyat_id'] === (int) $u->viloyat_id, 403,
                    "Bu viloyatga foydalanuvchi qo'shishga ruxsatingiz yo'q.");
                break;
            default: // tuman
                abort_unless($ozi || $u->tumanRuxsati((int) $data['tuman_id']), 403,
                    "Bu tumanga foydalanuvchi qo'shishga ruxsatingiz yo'q.");
                $data['viloyat_id'] = Tuman::whereKey($data['tuman_id'])->value('viloyat_id');
        }

        if (! User::punktRolimi($data['rol'])) {
            $data['punkt_id'] = null;
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }

    private function rolTartibi(): string
    {
        $tartib = array_keys(config('ruxsatlar.rollar'));
        $sql = 'CASE rol';
        foreach ($tartib as $i => $rol) {
            $sql .= " WHEN '" . str_replace("'", '', $rol) . "' THEN {$i}";
        }

        return $sql . ' ELSE 99 END';
    }
}
