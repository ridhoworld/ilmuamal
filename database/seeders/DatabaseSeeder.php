<?php

namespace Database\Seeders;

use App\Models\Insight;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@ilmudanamal.id'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $user = User::updateOrCreate(
            ['email' => 'ahmad@ilmudanamal.id'],
            [
                'name' => 'Ahmad',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_USER,
            ]
        );

        if ($user->insights()->count() === 0) {
            $user->insights()->createMany([
                [
                    'title' => 'Menjaga Shalat Rawatib 12 Rakaat',
                    'content' => 'Barangsiapa menjaga 12 rakaat shalat sunnah rawatib sehari semalam (2 sebelum Subuh, 4 sebelum Dzuhur, 2 setelah Dzuhur, 2 setelah Maghrib, 2 setelah Isya), maka dibangunkan baginya rumah di surga.',
                    'source' => 'Kajian Kitab Riyadhus Shalihin',
                    'category' => 'Ibadah',
                    'status' => Insight::STATUS_PROSES,
                    'practiced_at' => null,
                ],
                [
                    'title' => 'Menahan Amarah dan Memilih Diam Saat Emosi',
                    'content' => 'Ketika marah, ubah posisi (duduk jika berdiri, berbaring jika duduk), membaca ta\'awudz, dan berwudhu. Jangan mengambil keputusan penting saat sedang emosi.',
                    'source' => 'Buku Adab & Akhlak Penuntut Ilmu',
                    'category' => 'Akhlak',
                    'status' => Insight::STATUS_BELUM,
                    'practiced_at' => null,
                ],
                [
                    'title' => 'Dzikir Pagi dan Petang',
                    'content' => 'Membiasakan membaca dzikir pagi setelah Subuh dan dzikir petang setelah Ashar sebagai penjagaan hati dan diri sepanjang hari.',
                    'source' => 'Hisnul Muslim',
                    'category' => 'Ibadah',
                    'status' => Insight::STATUS_SUDAH,
                    'practiced_at' => now()->subDays(2),
                ],
            ]);
        }

        if ($admin->insights()->count() === 0) {
            $admin->insights()->create([
                'title' => 'Mengikat Ilmu dengan Tulisan dan Amal',
                'content' => 'Ilmu itu menyeru kepada amal. Jika disambut dengan pengamalan, ilmu akan menetap; jika tidak, ia akan pergi.',
                'source' => 'Nasihat Ulama Salaf',
                'category' => 'Akhlak',
                'status' => Insight::STATUS_PROSES,
            ]);
        }
    }
}
