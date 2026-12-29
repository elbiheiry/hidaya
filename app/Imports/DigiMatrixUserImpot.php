<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToModel;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class DigiMatrixUserImport implements ToModel, WithChunkReading
{
    /**
     * @param Collection $collection
     */
    public function model(array $row)
    {
        return new User([
            'name' => '',
            'phone_number'     => $row[0],
            'phone_code'    => "218",
            'password' => bcrypt(Str::random(10)),
            'role_id' => 2,
            'status' => 1,
            'created_at' => $row[2]
        ]);
    }

    public function chunkSize(): int
    {
        return 500; // Adjust as needed
    }
}
