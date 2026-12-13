<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VendorBankDetailsEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_withdrawal_bank_details_are_encrypted_at_rest_and_decrypted_for_authorised_application_use(): void
    {
        Role::firstOrCreate(['slug' => 'vendor'], ['name' => 'Vendor']);
        $user = User::create(['name' => 'Seller', 'email' => 'seller-bank@example.test', 'password' => 'StrongPass123']);
        $user->assignRole('vendor');
        $vendor = VendorProfile::create(['user_id' => $user->id, 'business_name' => 'Seller Shop', 'status' => 'approved']);

        $withdrawal = WithdrawalRequest::create([
            'vendor_id' => $vendor->id,
            'amount_kobo' => 250000,
            'bank_name' => 'Test Bank',
            'account_name' => 'Ada Okafor',
            'account_number' => '0123456789',
            'status' => 'pending',
        ]);

        $stored = DB::table('withdrawal_requests')->where('id', $withdrawal->id)->first();

        $this->assertSame('Protected', $stored->account_name);
        $this->assertSame('******6789', $stored->account_number);
        $this->assertNotEmpty($stored->account_name_encrypted);
        $this->assertNotEmpty($stored->account_number_encrypted);
        $this->assertNotSame('Ada Okafor', $stored->account_name_encrypted);
        $this->assertNotSame('0123456789', $stored->account_number_encrypted);

        $fresh = $withdrawal->fresh();
        $this->assertSame('Ada Okafor', $fresh->account_name);
        $this->assertSame('0123456789', $fresh->account_number);
    }
}
