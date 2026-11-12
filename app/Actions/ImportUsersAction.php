<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Status;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

class ImportUsersAction
{
    public function execute(Institute $institute, UploadedFile $file): array
    {
        $handle = fopen($file->getPathname(), 'r');
        fgetcsv($handle); // skip header

        $imported = 0;
        $skipped  = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) { $skipped++; continue; }

            [$name, $email, $role] = $row;
            $password = $row[3] ?? 'password@123';

            $role  = strtolower(trim($role));
            $email = strtolower(trim($email));

            if (!in_array($role, StoreUserRequest::CREATABLE_ROLES)) { $skipped++; continue; }
            if (User::where('email', $email)->exists()) { $skipped++; continue; }

            User::create([
                'institute_id'      => $institute->id,
                'name'              => trim($name),
                'email'             => $email,
                'role'              => $role,
                'password'          => Hash::make($password),
                'status'            => Status::Active->value,
                'email_verified_at' => now(),
            ]);
            $imported++;
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped];
    }
}
