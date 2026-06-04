<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        $announcements = [
            [
                'title' => 'Welcome to BoardEase!',
                'content' => 'We are excited to welcome you to our boarding house community. Please feel free to reach out if you have any questions.',
                'priority' => 'high',
                'is_active' => true,
                'published_at' => now(),
            ],
            [
                'title' => 'Rent Payment Reminder',
                'content' => 'Kindly remember that rent payments are due on the 1st of every month. Late payments may incur additional charges.',
                'priority' => 'normal',
                'is_active' => true,
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'House Rules Update',
                'content' => 'Please be reminded of our house rules: No loud music after 10 PM, maintain cleanliness in common areas, and always secure the main gate.',
                'priority' => 'normal',
                'is_active' => true,
                'published_at' => now()->subDays(10),
            ],
            [
                'title' => 'Scheduled Maintenance',
                'content' => 'We will be conducting scheduled maintenance on the water pipes on June 15, 2024. Water supply will be temporarily interrupted from 9 AM to 12 PM.',
                'priority' => 'high',
                'is_active' => true,
                'published_at' => now()->subDays(2),
            ],
        ];

        foreach ($announcements as $announcement) {
            Announcement::create(array_merge($announcement, ['user_id' => $admin->id]));
        }

        $this->command->info('Created ' . count($announcements) . ' sample announcements');
    }
}
