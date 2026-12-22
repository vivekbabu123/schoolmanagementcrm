<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Role;
use App\Enums\Status;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\Institute;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

class ImportUsersAction
{
    public function execute(Institute $institute, UploadedFile $file): array
    {
        $handle = fopen($file->getPathname(), 'r');
        fgetcsv($handle); // skip header

        $imported      = 0;
        $skipped       = 0;
        $invalidPhones = 0;
        $overLimit     = 0;

        // Plan limits (null = unlimited). Teachers and employees share one.
        $slots = [
            'student' => $institute->remainingSlots(Role::Student),
            'staff'   => $institute->remainingSlots(Role::Teacher),
        ];

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) { $skipped++; continue; }

            [$name, $email, $role] = $row;
            $password = $row[3] ?? 'password@123';

            $role  = strtolower(trim($role));
            $email = strtolower(trim($email));

            if (!in_array($role, StoreUserRequest::CREATABLE_ROLES)) { $skipped++; continue; }
            // Email is optional - each imported user also gets a Login ID.
            if ($email !== '' && (! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists())) { $skipped++; continue; }

            $bucket = match ($role) {
                Role::Student->value                         => 'student',
                Role::Teacher->value, Role::Employee->value  => 'staff',
                default                                      => null,
            };
            if ($bucket && $slots[$bucket] === 0) { $overLimit++; continue; }

            // Optional 5th column. A bad number doesn't block the row; it is
            // left blank and counted so the admin can fix it afterwards.
            $rawPhone = trim($row[4] ?? '');
            $phone    = Phone::normalize($rawPhone);
            if ($rawPhone !== '' && $phone === null) { $invalidPhones++; }

            User::create([
                'institute_id'      => $institute->id,
                'name'              => trim($name),
                'email'             => $email !== '' ? $email : null,
                'phone'             => $phone,
                'role'              => $role,
                'password'          => Hash::make($password),
                // Often the shared default - each user must replace it on first login.
                'must_change_password' => true,
                'status'            => Status::Active->value,
                'email_verified_at' => now(),
            ]);
            $imported++;
            if ($bucket && $slots[$bucket] !== null) { $slots[$bucket]--; }
        }

        fclose($handle);

        return ['imported' => $imported, 'skipped' => $skipped, 'invalid_phones' => $invalidPhones, 'over_limit' => $overLimit];
    }
}
