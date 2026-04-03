<?php

namespace App\Telegram\Commands;

use App\Models\OrderSession;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /kopi - Buka sesi order baru
 */
class KopiCommand extends Command
{
    /**
     * @var string Command Name
     */
    protected $name = 'kopi';

    /**
     * @var array Command Aliases
     */
    protected $aliases = ['start'];

    /**
     * @var string Command Description
     */
    protected $description = 'Buka sesi order kopi baru';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chatId = $update->getMessage()->getChat()->getId();
        $username = $update->getMessage()->getFrom()->getUsername();

        // Cek apakah ada sesi yang masih terbuka
        $activeSession = OrderSession::where('status', 'open')
            ->orderByDesc('created_at')
            ->first();

        if ($activeSession) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Sudah ada sesi order yang terbuka!\n\n" .
                          "Sesi dimulai: {$activeSession->started_at->diffForHumans()}\n" .
                          "Total pesanan: {$activeSession->orders->count()} order\n\n" .
                          "Gunakan /mau [jenis kopi] untuk memesan.",
            ]);
            return;
        }

        // Buat sesi order baru
        $session = OrderSession::create([
            'status' => 'open',
            'started_at' => now(),
        ]);

        $message = "☕ *SESI ORDER KOPI DIBUKA!* ☕\n\n" .
                   "🕐 Dimulai: " . now()->format('H:i') . "\n" .
                   "📝 Gunakan /mau [jenis kopi] untuk memesan\n" .
                   "Contoh: /mau Latte, /mau Cappuccino Gula Aren\n\n" .
                   "⏰ Selamat memesan!";

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
        ]);
    }
}
