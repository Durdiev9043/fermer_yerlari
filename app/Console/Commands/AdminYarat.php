<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class AdminYarat extends Command
{
    protected $signature = 'admin:yarat';
    protected $description = 'Super admin foydalanuvchisini yaratish';

    public function handle(): int
    {
        $data = [
            'name'     => $this->ask('F.I.Sh.'),
            'login'    => $this->ask('Login (lotin harflari)'),
            'password' => $this->secret('Parol (kamida 8 belgi)'),
        ];

        $v = Validator::make($data, [
            'name'     => 'required|string|max:255',
            'login'    => 'required|string|min:3|max:50|regex:/^[a-zA-Z0-9_.-]+$/|unique:users,login',
            'password' => 'required|string|min:8',
        ]);

        if ($v->fails()) {
            foreach ($v->errors()->all() as $x) {
                $this->error($x);
            }

            return self::FAILURE;
        }

        User::create($data + ['rol' => User::SUPER, 'faol' => true]);
        $this->info("Super admin yaratildi. Login: {$data['login']}");

        return self::SUCCESS;
    }
}
