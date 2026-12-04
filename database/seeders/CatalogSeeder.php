<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\PriceListImport;
use Illuminate\Database\Seeder;

/**
 * Loads the books from the publisher price list (database/data/price-list.csv,
 * with covers from public/images/books/sheet) and fills the settings table
 * with the current config values. Safe to run again: existing books keep
 * their stock and covers, nothing is duplicated, books not in the sheet are
 * hidden rather than deleted.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $stats = PriceListImport::run(base_path('database/data/price-list.csv'));
        $this->command?->info("Books: created {$stats['created']}, updated {$stats['updated']}, hidden {$stats['hidden']}.");

        Setting::ensureRows();
        Setting::flush();
    }
}
