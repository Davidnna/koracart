<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawal_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('withdrawal_requests', 'account_name_encrypted')) {
                $table->text('account_name_encrypted')->nullable();
            }
            if (!Schema::hasColumn('withdrawal_requests', 'account_number_encrypted')) {
                $table->text('account_number_encrypted')->nullable();
            }
        });

        DB::table('withdrawal_requests')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                // Recover an already-encrypted value if a previous migration
                // attempt stopped after updating only part of the table.
                $accountName = $row->account_name_encrypted
                    ? Crypt::decryptString($row->account_name_encrypted)
                    : (string) $row->account_name;
                $accountNumber = $row->account_number_encrypted
                    ? Crypt::decryptString($row->account_number_encrypted)
                    : (string) $row->account_number;

                DB::table('withdrawal_requests')->where('id', $row->id)->update([
                    'account_name_encrypted' => Crypt::encryptString($accountName),
                    'account_number_encrypted' => Crypt::encryptString($accountNumber),
                    'account_name' => 'Protected',
                    'account_number' => '******'.substr($accountNumber, -4),
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('withdrawal_requests')->orderBy('id')->chunkById(100, function ($rows): void {
            foreach ($rows as $row) {
                $accountName = $row->account_name_encrypted
                    ? Crypt::decryptString($row->account_name_encrypted)
                    : (string) $row->account_name;
                $accountNumber = $row->account_number_encrypted
                    ? Crypt::decryptString($row->account_number_encrypted)
                    : (string) $row->account_number;

                DB::table('withdrawal_requests')->where('id', $row->id)->update([
                    'account_name' => $accountName,
                    'account_number' => $accountNumber,
                ]);
            }
        });

        $columns = array_values(array_filter([
            Schema::hasColumn('withdrawal_requests', 'account_name_encrypted') ? 'account_name_encrypted' : null,
            Schema::hasColumn('withdrawal_requests', 'account_number_encrypted') ? 'account_number_encrypted' : null,
        ]));
        if ($columns !== []) {
            Schema::table('withdrawal_requests', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
