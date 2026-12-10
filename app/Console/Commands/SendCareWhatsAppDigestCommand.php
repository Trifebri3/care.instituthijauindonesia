<?php

namespace App\Console\Commands;

use App\Services\CareService;
use Illuminate\Console\Command;

class SendCareWhatsAppDigestCommand extends Command
{
    protected $signature = 'care:send-wa-digest {--force : Abaikan jeda 5 jam (untuk uji manual)}';

    protected $description = 'Mengirim ringkasan WhatsApp setiap 5 jam sekali ke Admin CARE yang memiliki tiket belum selesai';

    public function handle(CareService $careService): int
    {
        $res = $careService->sendFiveHourWhatsAppDigest((bool) $this->option('force'));

        $this->info("WA Digest selesai: {$res['sent']} terkirim, {$res['skipped_cooldown']} menunggu jeda 5 jam, {$res['skipped_no_tickets']} tidak ada tiket terbuka.");

        return self::SUCCESS;
    }
}
