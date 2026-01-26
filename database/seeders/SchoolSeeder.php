<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SchoolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create some school admin users first
        $admin1 = User::updateOrCreate(
            ['email' => 'john@schooladmin.com'],
            [
                'name' => 'John Smith',
                'password' => Hash::make('password'),
                'role' => 'school_admin',
                'terms_accepted' => true,
            ]
        );

        $admin2 = User::updateOrCreate(
            ['email' => 'jane@schooladmin.com'],
            [
                'name' => 'Jane Doe',
                'password' => Hash::make('password'),
                'role' => 'school_admin',
                'terms_accepted' => true,
            ]
        );

        // Create schools with media
        $schools = [
            [
                'name' => 'Al Noor International School',
                'email' => 'info@alnoor.test',
                'phone' => '0912345678',
                'address' => 'Main Street, Al-Fuwayhat',
                'area' => 'Benghazi - Al-Fuwayhat',
                'category' => 'international',
                'level' => 'primary',
                'gender_type' => 'mixed',
                'president_name' => 'Dr. Ahmed Ali',
                'fees_range' => '2000–6000 LYD',
                'curriculum' => 'International',
                'admin_user_id' => $admin1->id,
            ],
            [
                'name' => 'Benghazi Private Academy',
                'email' => 'contact@bpa.test',
                'phone' => '0923456789',
                'address' => 'Al-Kish District',
                'area' => 'Benghazi - Al-Kish',
                'category' => 'private',
                'level' => 'secondary',
                'gender_type' => 'girls',
                'president_name' => 'Ms. Salwa Omar',
                'fees_range' => '1500–4000 LYD',
                'curriculum' => 'National',
                'admin_user_id' => $admin2->id,
            ],
            [
                'name' => 'Future Stars Kindergarten',
                'email' => 'hello@futurestars.test',
                'phone' => '0945678901',
                'address' => 'Near Park, Al-Sabre',
                'area' => 'Benghazi - Al-Sabre',
                'category' => 'private',
                'level' => 'kindergarten',
                'gender_type' => 'mixed',
                'president_name' => 'Mr. Mustafa Nasser',
                'fees_range' => '800–2000 LYD',
                'curriculum' => 'National',
                'admin_user_id' => null, // Unassigned
            ],
        ];

        foreach ($schools as $schoolData) {
            $slug = Str::slug($schoolData['name']);

            $school = School::updateOrCreate(
                ['slug' => $slug],
                array_merge($schoolData, ['slug' => $slug])
            );

            $school->addMediaFromUrl('https://picsum.photos/seed/' . $school->slug . '/400/300')
                ->toMediaCollection('logo');

            for ($i = 1; $i <= 5; $i++) {
                $school->addMediaFromUrl('https://picsum.photos/seed/' . $school->slug . $i . '/800/600')
                    ->toMediaCollection('photos');
            }
        }

        // Create a super admin
        User::updateOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'terms_accepted' => true,
            ]
        );

        // Create a sample parent
        User::updateOrCreate(
            ['email' => 'parent@example.com'],
            [
                'name' => 'Parent User',
                'password' => Hash::make('password'),
                'role' => 'parent',
                'terms_accepted' => true,
            ]
        );
    }
}
