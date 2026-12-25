<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The school's own details, filled in by its admin on School Profile and
// printed on receipts: address, affiliation, principal, bank and UPI.
return new class extends Migration
{
    private array $columns = [
        'tagline', 'address', 'city', 'state', 'pincode', 'alt_phone', 'website',
        'board', 'affiliation_no', 'udise_code', 'principal_name', 'established_year',
        'bank_name', 'bank_account_name', 'bank_account_no', 'bank_ifsc', 'bank_branch', 'upi_id', 'gstin',
    ];

    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->string('tagline', 150)->nullable()->after('logo');
            $table->string('address', 500)->nullable()->after('tagline');
            $table->string('city', 80)->nullable()->after('address');
            $table->string('state', 80)->nullable()->after('city');
            $table->string('pincode', 10)->nullable()->after('state');
            $table->string('alt_phone', 20)->nullable()->after('phone');
            $table->string('website', 150)->nullable()->after('alt_phone');
            $table->string('board', 60)->nullable()->after('pincode');
            $table->string('affiliation_no', 50)->nullable()->after('board');
            $table->string('udise_code', 20)->nullable()->after('affiliation_no');
            $table->string('principal_name')->nullable()->after('udise_code');
            $table->unsignedSmallInteger('established_year')->nullable()->after('principal_name');
            $table->string('bank_name', 100)->nullable()->after('established_year');
            $table->string('bank_account_name')->nullable()->after('bank_name');
            $table->string('bank_account_no', 30)->nullable()->after('bank_account_name');
            $table->string('bank_ifsc', 11)->nullable()->after('bank_account_no');
            $table->string('bank_branch', 100)->nullable()->after('bank_ifsc');
            $table->string('upi_id', 100)->nullable()->after('bank_branch');
            $table->string('gstin', 15)->nullable()->after('upi_id');
        });
    }

    public function down(): void
    {
        Schema::table('institutes', fn (Blueprint $table) => $table->dropColumn($this->columns));
    }
};
