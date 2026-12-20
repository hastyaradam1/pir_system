<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Teacher;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class TeacherTableSeeder extends Seeder
{
    public function run()
    {
        // 1. Create or get the Teacher role
        $teacherRole = Role::firstOrCreate(['name' => 'Teacher']);

        // 2. Define your teachers data
        $teachers = [
            ['name' => 'عمر ئاغا شێخە', 'email' => 'omar@pcir.info', 'password' => '$2y$12$60Ru5X432/m7wx43wAAGC..Q9.ZJ3thrDK9olHlBfW28cR1lGxI1u', 'gender' => 'male'],
            ['name' => 'طالب حسن علی', 'email' => 'talib@pcir.info', 'password' => '$2y$10$tpf1ebd4P7eaHtJCxXuHwORvqV8JbOmAoXIGh9Q/x35csqqEPmaaW', 'gender' => 'male'],
            ['name' => 'سەدا سەردار خلیل حمد', 'email' => 'sada@pcir.info', 'password' => '$2y$10$w6IKZ4N6i1jT7OJRBAf56uY4sMbzm7QReMiNxCGpm9TfEF4jhWhUy', 'gender' => 'female'],
            ['name' => 'شاڵاو رسول حسن شێخە', 'email' => 'shallaw@pcir.info', 'password' => '$2y$10$Ls6.YMMDs9qCb5yyANZvO.2soSuwKfi9lrdNOBHl7O7bL298/GLIG', 'gender' => 'male'],
            ['name' => 'محمد ابراهیم', 'email' => 'mohammed@pcir.info', 'password' => '$2y$10$uqmY0qCxvc/HQAgqh0usZ.e5o9MHmcSbFchCNPzKPyR.lfDz9jMpO', 'gender' => 'female'],
            ['name' => 'سەرباز زێندین مولود خدر', 'email' => 'sarbaz@pcir.info', 'password' => '$2y$10$TsGCvO81zXgC3GEwQCeMJ.Zgw66D8Fs5FdZIxAwLlpkB814lOasXC', 'gender' => 'male'],
            ['name' => 'فەرمان سلێمان قادر احمد', 'email' => 'farman@pcir.info', 'password' => '$2y$10$w5tq4ozDcI4Aa5oGVLESNeCkF0xQdV6WkDr/BI1TwdxGHBHqKQRma', 'gender' => 'male'],
            ['name' => 'أحمد مسعود عمر بایز', 'email' => 'ahmed@pcir.info', 'password' => '$2y$10$fka5Nh15qPTGhXvPXdgAC.qBhGTZL9u3CfBAVHLtZh5ZLf1hrXMjC', 'gender' => 'male'],
            ['name' => 'فاطمە حمید ابوبکر طە', 'email' => 'fatima@pcir.info', 'password' => '$2y$10$pU1Xg0BzGpv3REAxdna91uytK9utC9TltUpyxJFa1m9hyAKgRRsXC', 'gender' => 'female'],
            ['name' => 'ژینا جمال سعید', 'email' => 'zhina@pcir.info', 'password' => '$2y$10$vKGTV4b/R5JwlrU1/P9ole/Jm.xu/pYu2SZK255uieifhRUxsrx/m', 'gender' => 'female'],
            ['name' => 'گوڵاڵە إبراهیم', 'email' => 'gullala@pcir.info', 'password' => '$2y$10$7wtaUTmCo/96CI29BA.7G.WdhK.Uog10GKFM1EIjzR5GZrOpkX8ri', 'gender' => 'female'],
            ['name' => 'سازان بایز خدر', 'email' => 'sazan@pcir.info', 'password' => '$2y$10$oGP5RK/akFIlOvwHDs8z8.QZpbjAznJuywJ1VXP5fZJJDENYs7faG', 'gender' => 'female'],    
            ['name' => 'خەبات حمد حسین', 'email' => 'xabat@pcir.info', 'password' => '$2y$10$F5miT1H4DHjWsq8Z.IMpZuA0gV3V4U2HHLuTGqeJxcIi.KRmMFAzy', 'gender' => 'male'],
            ['name' => 'شاهۆ ئەمین', 'email' => 'shaho@pcir.info', 'password' => '$2y$10$87.is2/zmqJppVXzJF.FwO2lg9t2BpI6fhy7Y8XQIjLrUuswwPWCW', 'gender' => 'male'],
            ['name' => 'Teacher', 'email' => 'teacher@pcir.info', 'password' => '$2y$10$nMRAjF/k11J4hxeSR3fdheNLkVOzSH03QTXPyND8GO3u1GiwitqGK', 'gender' => 'male'],
        ];

        // 3. Loop through each teacher, create User & Teacher, assign role
        foreach ($teachers as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $data['password'],
                    'email_verified_at' => Carbon::now(),
                ]
            );

            Teacher::updateOrCreate(
                ['user_id' => $user->id],
                ['gender' => $data['gender']]
            );

            if (!$user->hasRole('Teacher')) {
                $user->assignRole($teacherRole);
            }
        }

        $this->command->info('All teachers added and assigned role successfully.');
    }
}
