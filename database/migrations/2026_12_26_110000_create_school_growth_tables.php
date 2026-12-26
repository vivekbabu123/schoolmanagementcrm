<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// UPI payments sent by parents for the school to verify, admission
// enquiries, the school's expense book, and a photo for ID cards.
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('address');
        });

        Schema::create('fee_payment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('utr', 40);
            $table->string('screenshot_path')->nullable();
            $table->string('status', 12)->default('pending');   // pending, approved, rejected
            $table->string('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('fee_payment_id')->nullable()->constrained('fee_payments')->nullOnDelete();
            $table->timestamps();

            $table->index(['institute_id', 'status']);
            $table->unique(['institute_id', 'utr']);
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('student_name');
            $table->string('parent_name')->nullable();
            $table->string('phone', 15);
            $table->string('email')->nullable();
            $table->string('class_wanted', 60)->nullable();
            $table->string('source', 20)->default('walk_in');
            $table->string('status', 20)->default('new');     // new, follow_up, visited, admitted, lost
            $table->date('next_follow_up')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('admitted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['institute_id', 'status']);
            $table->index(['institute_id', 'next_follow_up']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->date('spent_on');
            $table->string('category', 40);
            $table->string('description');
            $table->string('paid_to')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('payment_mode', 20)->default('cash');
            $table->string('bill_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['institute_id', 'spent_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('fee_payment_requests');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('photo'));
    }
};
