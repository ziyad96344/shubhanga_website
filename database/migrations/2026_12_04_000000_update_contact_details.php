<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * New contact details from the client. Only rows that still hold the old
 * value are changed, so anything already edited in Admin > Settings stays.
 */
return new class extends Migration
{
    private array $changes = [
        'contact_address' => ['3rd & 4th Floor, Balaji Empire, Jayabheri Enclave, Gachibowli, Hyderabad, Telangana 500032', 'Hyderabad, India'],
        'contact_phone_2' => ['+91 78930 72424', '+91 99892 79988'],
        'contact_phone_3' => ['+91 78930 72424', '+91 90323 92424'],
    ];

    public function up(): void
    {
        foreach ($this->changes as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new]);
        }
        Setting::flush();
    }

    public function down(): void
    {
        foreach ($this->changes as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $old]);
        }
        Setting::flush();
    }
};
