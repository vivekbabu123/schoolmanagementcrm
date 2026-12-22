<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Subscription plans: each institute is on one plan, with a user limit
// (students, and staff = teachers + employees; parents and admins are never
// counted) and an expiry date after which its users only see a
// "plan expired" message (App\Http\Middleware\EnsurePlanActive).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('description')->nullable();
            $table->unsignedInteger('max_students')->nullable(); // null = unlimited
            $table->unsignedInteger('max_staff')->nullable();    // teachers + employees; null = unlimited
            $table->unsignedSmallInteger('duration_days')->nullable(); // null = never expires
            $table->decimal('price', 10, 2)->nullable();          // shown only, no online payment yet
            $table->boolean('is_default')->default(false);        // given to newly registered institutes
            $table->timestamps();
        });

        Schema::table('institutes', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('status')->constrained('plans')->nullOnDelete();
            $table->date('plan_expires_at')->nullable()->after('plan_id'); // null = never expires
        });

        $now  = now();
        $free = DB::table('plans')->insertGetId([
            'name' => 'Free', 'description' => 'Trial plan for new institutes',
            'max_students' => 30, 'max_staff' => 5, 'duration_days' => 90,
            'price' => 0, 'is_default' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('plans')->insert([
            'name' => 'Premium', 'description' => 'Unlimited students and staff',
            'max_students' => null, 'max_staff' => null, 'duration_days' => 365,
            'price' => null, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Existing institutes start on Free. Live ones get the trial clock
        // from today; pending ones start it when the SuperAdmin approves.
        DB::table('institutes')->update(['plan_id' => $free]);
        DB::table('institutes')->where('status', 'active')
            ->update(['plan_expires_at' => $now->copy()->addDays(90)->toDateString()]);
    }

    public function down(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn('plan_expires_at');
        });

        Schema::dropIfExists('plans');
    }
};
