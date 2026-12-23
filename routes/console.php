<?php

use App\Mail\Notice;
use App\Models\Book;
use App\Models\Order;
use App\Models\StockAlert;
use App\Models\User;
use App\Support\Catalog;
use App\Support\Orders;
use App\Support\PriceListImport;
use App\Support\Shipments;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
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

/* Parcels on their way: the courier's tracking moves the order and emails the customer. */
Artisan::command('orders:sync-parcels', function () {
    $this->info(Shipments::syncDue(50).' parcels checked.');
})->purpose('Read the courier tracking of parcels on their way');

Schedule::command('orders:sync-parcels')->everyThirtyMinutes()->withoutOverlapping();

/* People who asked for an email when a sold out book is back. */
Artisan::command('store:stock-alerts', function () {
    $alerts = StockAlert::with('book')->whereNull('notified_at')->get()->filter(fn ($alert) => $alert->book->is_active && $alert->book->available() > 0);
    foreach ($alerts as $alert) {
        Mail::to($alert->email)->send(new Notice($alert->book->displayName().' is back in stock',
            ['The book you asked about, '.$alert->book->displayName().' ('.Catalog::classLabel($alert->book->class).'), can be ordered again.'],
            button: 'See the book', link: route('books.show', $alert->book->slug)));
        $alert->update(['notified_at' => now()]);
    }
    $this->info($alerts->count().' back in stock '.str('email')->plural($alerts->count()).' sent.');
})->purpose('Email people waiting for a book that is back in stock');

Schedule::command('store:stock-alerts')->everyTenMinutes()->withoutOverlapping();

/* One reminder per cart, a day after it was last changed. Off until switched on in Admin > Settings. */
Artisan::command('store:cart-reminders', function () {
    if (! config('site.cart_reminder')) {
        return;
    }
    $users = User::where('role', 'customer')->whereNull('blocked_at')->whereNotNull('cart')
        ->whereBetween('cart_updated_at', [now()->subDays(7), now()->subDay()])
        ->where(fn ($q) => $q->whereNull('cart_reminded_at')->orWhereColumn('cart_reminded_at', '<', 'cart_updated_at'))->get();

    $sent = 0;
    foreach ($users as $user) {
        $books = Catalog::books()->whereIn('slug', array_keys($user->cart ?? []))->where('stock', '>', 0);
        // Not after they have ordered: the books are on their way already.
        if ($books->isNotEmpty() && ! $user->orders()->where('created_at', '>=', $user->cart_updated_at)->exists()) {
            Mail::to($user->email, $user->name)->send(new Notice('Your books are still in your cart',
                ['Hello '.$user->firstName().',', 'You left these books in your cart. They are still there if you want to finish the order:'],
                $books->map(fn ($b) => $b['name'].', '.$b['class_label'].': ₹'.number_format($b['price']))->values()->all(), 'Go to my cart', route('cart.show')));
            $sent++;
        }
        $user->forceFill(['cart_reminded_at' => now()])->saveQuietly();
    }
    $this->info($sent.' cart '.str('reminder')->plural($sent).' sent.');
})->purpose('Remind signed-in customers of a cart they left');

Schedule::command('store:cart-reminders')->hourly()->between('9:00', '20:00')->withoutOverlapping();

Artisan::command('store:low-stock', function () {
    $books = Book::lowStock()->orderBy('stock')->take(100)->get();
    if (! config('site.low_stock_email') || $books->isEmpty()) {
        return;
    }
    Mail::to(config('site.notify_email') ?: config('site.contact.email'))->send(new Notice($books->count().' '.str('book')->plural($books->count()).' low on stock',
        ['These books have '.config('site.low_stock_at').' copies or fewer left:'],
        $books->map(fn ($b) => $b->displayName().', '.Catalog::classLabel($b->class).': '.$b->stock.' left')->all(), 'Open the list', route('admin.books.index', ['status' => 'low'])));
    $this->info('Low stock email sent.');
})->purpose('Email the store a list of books about to run out');

Schedule::command('store:low-stock')->dailyAt('9:00');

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

    $stats = PriceListImport::run($path, ! $this->option('keep-others'));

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
        $book = Book::where('sort_order', $sn)->where('is_active', true)->first();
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

    Catalog::flush();
    $left = Book::where('is_active', true)->where('cover_pending', true)->count();
    $this->info("{$done} covers attached, {$missing} files without a book. {$left} books still need a cover.");
})->purpose('Attach the publisher cover images (named by sheet serial number) to the books');
