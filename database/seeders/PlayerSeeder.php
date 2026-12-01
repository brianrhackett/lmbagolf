<?php

namespace Database\Seeders;

use App\Models\Player;
use Illuminate\Database\Seeder;

class PlayerSeeder extends Seeder
{
    public function run(): void
    {
        $players = [
            ['first_name' => 'Bob', 'last_name' => 'Hackett'],
            ['first_name' => 'Randy', 'last_name' => 'Stelter'],
            ['first_name' => 'John', 'last_name' => 'Corbin'],
            ['first_name' => 'Dan', 'last_name' => 'Onufryk'],
            ['first_name' => 'Pat', 'last_name' => 'Pieri'],
            ['first_name' => 'Ralph', 'last_name' => 'Joy'],
            ['first_name' => 'Derf', 'last_name' => 'Pagani'],
            ['first_name' => 'Russ', 'last_name' => 'Paswell'],
            ['first_name' => 'Greg', 'last_name' => 'Marazzi'],
            ['first_name' => 'Steve', 'last_name' => 'Gouldsbarry'],
            ['first_name' => 'Steve', 'last_name' => 'Kremer'],
            ['first_name' => 'Paul', 'last_name' => 'Engle'],
            ['first_name' => 'Matt', 'last_name' => 'Matlak'],
            ['first_name' => 'Dave', 'last_name' => 'Denes'],
            ['first_name' => 'Lloyd', 'last_name' => 'Goehring'],
            ['first_name' => 'Bill', 'last_name' => 'Koehler'],
            ['first_name' => 'Jim', 'last_name' => 'Yanssens'],
            ['first_name' => 'Steve', 'last_name' => 'Montani'],
            ['first_name' => 'Randy', 'last_name' => 'Vankirk'],
            ['first_name' => 'Zack', 'last_name' => 'Yanssens-Ream'],
            ['first_name' => 'Spanky', 'last_name' => 'Miller'],
            ['first_name' => 'Alan', 'last_name' => 'Fusetti'],
            ['first_name' => 'Brandon', 'last_name' => 'Yanssens'],
            ['first_name' => 'Bill', 'last_name' => 'Yanssens'],
        ];

        foreach ($players as $player) {
            Player::firstOrCreate($player);
        }
    }
}