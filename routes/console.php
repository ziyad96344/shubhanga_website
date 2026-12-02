<?php

use App\Models\Order;
use App\Support\Orders;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
 * Online orders that were never paid hold stock. After the window below
 * they are cancelled and the books go back on sale. A payment that still
 * arrives later (webhook) is refunded automatically by Orders::markPaid.
 */
Artisan::command('orders:expire-unpaid {--hours=6}', function () {
    $orders = Order::with('items')
        ->where('status', 'awaiting_payment')
        ->where('payment_status', '!=', 'paid')
        ->where('created_at', '<', now()->subHours((int) $this->option('hours')))
        ->get();

    foreach ($orders as $order) {
        // Re-checked on the locked row: a payment may have landed since the query.
        Orders::cancel($order, 'Payment not completed', notify: false,
            onlyIf: fn (Order $fresh) => $fresh->status === 'awaiting_payment' && $fresh->payment_status !== 'paid');
    }

    $this->info($orders->count().' unpaid '.str('order')->plural($orders->count()).' cancelled.');
})->purpose('Cancel online orders that were never paid and release their stock');

Schedule::command('orders:expire-unpaid')->hourly();

/*
 * Loads the publisher's price list sheet (saved as CSV) into the catalogue.
 * Books that are not in the sheet are hidden, not deleted.
 */
Artisan::command('catalog:import-price-list {file=database/data/price-list.csv} {--keep-others : Leave books that are not in the sheet visible}', function () {
    $path = base_path($this->argument('file'));
    if (! is_file($path)) {
        $this->error("No file at {$path}");

        return 1;
    }

    $stats = \App\Support\PriceListImport::run($path, ! $this->option('keep-others'));

    $this->info("Created {$stats['created']}, updated {$stats['updated']}, hidden {$stats['hidden']}. {$stats['no_cover']} books still need a cover.");
})->purpose('Import the publisher price list sheet into the books table');

/*
 * Cover images from the publisher come as one file per sheet row, named by
 * its serial number (1.jpg, 2.png ...). Each is resized to a web-sized WebP
 * in public/images/books/sheet and attached to the book with that sort order.
 */
Artisan::command('catalog:import-covers {dir=Titles _ Images} {--width=600} {--quality=82}', function () {
    ini_set('memory_limit', '-1');
    $dir = base_path($this->argument('dir'));
    $width = (int) $this->option('width');
    $done = $missing = 0;

    foreach (glob($dir.'/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG}', GLOB_BRACE) as $file) {
        $sn = (int) pathinfo($file, PATHINFO_FILENAME);
        $book = \App\Models\Book::where('sort_order', $sn)->where('is_active', true)->first();
        if (! $sn || ! $book) {
            $this->warn('No book for '.basename($file));
            $missing++;

            continue;
        }

        $src = imagecreatefromstring(file_get_contents($file));
        if (! $src) {
            $this->warn('Unreadable '.basename($file));

            continue;
        }
        $out = imagescale($src, min($width, imagesx($src)), -1, IMG_BICUBIC);

        // PNGs with transparency get a white page behind them. Wide photos
        // (kit boxes) are centred on a 3:4 white page so the cover frame,
        // which crops to 3:4, does not cut them.
        [$w, $h] = [imagesx($out), imagesy($out)];
        $pageH = max($h, (int) round($w * 4 / 3));
        $canvas = imagecreatetruecolor($w, $pageH);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $out, 0, intdiv($pageH - $h, 2), 0, 0, $w, $h);

        // Named by serial number so catalog:import-price-list finds it on any database.
        $name = 'sheet/'.$sn.'.webp';
        @mkdir(public_path('images/books/sheet'), 0755, true);
        imagewebp($canvas, public_path('images/books/'.$name), (int) $this->option('quality'));

        $book->update(['image' => '/images/books/'.$name, 'cover_pending' => false]);
        $done++;
    }

    \App\Support\Catalog::flush();
    $left = \App\Models\Book::where('is_active', true)->where('cover_pending', true)->count();
    $this->info("{$done} covers attached, {$missing} files without a book. {$left} books still need a cover.");
})->purpose('Attach the publisher cover images (named by sheet serial number) to the books');
