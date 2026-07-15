<?php

namespace App\Services;

use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BirthdayService
{
    public function upcoming(int $days = 7): Collection
    {
        $today = today();

        return Client::whereNotNull('date_of_birth')->get()->map(function (Client $client) use ($today) {
            $birthday = $this->birthdayInYear($client->date_of_birth, $today->year);
            if ($birthday->lt($today)) {
                $birthday = $this->birthdayInYear($client->date_of_birth, $today->year + 1);
            }

            $client->setAttribute('next_birthday', $birthday);
            $client->setAttribute('days_until_birthday', $today->diffInDays($birthday));

            return $client;
        })->filter(fn (Client $client) => $client->days_until_birthday <= $days)
            ->sortBy('days_until_birthday')->values();
    }

    private function birthdayInYear(Carbon $birthDate, int $year): Carbon
    {
        $day = min($birthDate->day, Carbon::create($year, $birthDate->month, 1)->daysInMonth);

        return Carbon::create($year, $birthDate->month, $day)->startOfDay();
    }
}
