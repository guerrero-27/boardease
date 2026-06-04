<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomImage;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        $rooms = [
            [
                'room_number' => '101',
                'title' => 'Standard Room',
                'description' => 'A cozy standard room perfect for students. Includes basic amenities and a comfortable bed.',
                'price' => 3500.00,
                'capacity' => 1,
                'current_occupancy' => 0,
                'status' => 'available',
                'amenities' => ['WiFi', 'Fan', 'Study Table', 'Closet'],
                'floor' => '1st',
                'room_size' => 16,
            ],
            [
                'room_number' => '102',
                'title' => 'Deluxe Single Room',
                'description' => 'Spacious single room with premium amenities. Ideal for working professionals.',
                'price' => 5000.00,
                'capacity' => 1,
                'current_occupancy' => 1,
                'status' => 'occupied',
                'amenities' => ['WiFi', 'Air Conditioning', 'Bed', 'Closet', 'Desk', 'Chair', 'Bathroom'],
                'floor' => '1st',
                'room_size' => 20,
            ],
            [
                'room_number' => '201',
                'title' => 'Premium Room',
                'description' => 'Premium room with modern design and additional space. Perfect for comfortable living.',
                'price' => 4500.00,
                'capacity' => 2,
                'current_occupancy' => 1,
                'status' => 'occupied',
                'amenities' => ['WiFi', 'Fan', 'Bed', 'Bunk Bed', 'Closet', 'Study Table'],
                'floor' => '2nd',
                'room_size' => 24,
            ],
            [
                'room_number' => '202',
                'title' => 'Economy Room',
                'description' => 'Budget-friendly room with essential amenities for students.',
                'price' => 2800.00,
                'capacity' => 1,
                'current_occupancy' => 0,
                'status' => 'available',
                'amenities' => ['WiFi', 'Fan', 'Bed', 'Closet'],
                'floor' => '2nd',
                'room_size' => 12,
            ],
            [
                'room_number' => '301',
                'title' => 'Executive Suite',
                'description' => 'Luxurious executive room with premium furnishings and exclusive amenities.',
                'price' => 7000.00,
                'capacity' => 2,
                'current_occupancy' => 0,
                'status' => 'available',
                'amenities' => ['WiFi', 'Air Conditioning', 'Bed', 'Private Bathroom', 'Closet', 'Desk', 'Mini Fridge', 'TV'],
                'floor' => '3rd',
                'room_size' => 30,
            ],
            [
                'room_number' => '302',
                'title' => 'Standard Double Room',
                'description' => 'Comfortable room for two with shared bathroom facilities.',
                'price' => 3000.00,
                'capacity' => 2,
                'current_occupancy' => 2,
                'status' => 'occupied',
                'amenities' => ['WiFi', 'Fan', 'Bunk Bed', 'Closet', 'Study Table'],
                'floor' => '3rd',
                'room_size' => 22,
            ],
        ];

        foreach ($rooms as $roomData) {
            $room = Room::create(array_merge($roomData, ['user_id' => $admin->id]));
        }

        $this->command->info('Created ' . count($rooms) . ' sample rooms');
    }
}
