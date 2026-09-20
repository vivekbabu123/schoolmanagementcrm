<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('self_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->time('check_in_at');
            $table->string('selfie_path')->nullable();
            $table->enum('status', ['present'])->default('present');
            $table->string('device_info')->nullable();
            $table->timestamps();
            $table->unique(['user_id','date']);
            $table->index(['institute_id','date']);
        });
    }
    public function down(): void { Schema::dropIfExists('self_attendances'); }
};