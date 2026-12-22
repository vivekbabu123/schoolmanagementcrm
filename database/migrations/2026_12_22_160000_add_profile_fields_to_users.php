<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// What a school actually records per person: a student's admission details
// and parents, a teacher's subject, an employee's designation.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('designation', 60)->nullable()->after('role');    // employees: Accountant, Driver...
            $table->string('subject', 100)->nullable()->after('designation'); // teachers: Maths, English...
            $table->string('admission_no', 30)->nullable()->after('subject');
            $table->string('roll_no', 10)->nullable()->after('admission_no');
            $table->date('date_of_birth')->nullable()->after('roll_no');
            $table->string('gender', 10)->nullable()->after('date_of_birth');
            $table->string('father_name')->nullable()->after('gender');
            $table->string('mother_name')->nullable()->after('father_name');
            $table->string('address', 500)->nullable()->after('mother_name');

            $table->unique(['institute_id', 'admission_no']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['institute_id', 'admission_no']);
            $table->dropColumn(['designation', 'subject', 'admission_no', 'roll_no', 'date_of_birth', 'gender', 'father_name', 'mother_name', 'address']);
        });
    }
};
