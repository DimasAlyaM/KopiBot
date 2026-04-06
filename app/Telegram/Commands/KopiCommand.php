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
    public string $name = 'kopi';

    /**
     * @var array Command Aliases
     */
    public array $aliases = [];

    /**
     * @var string Command Description
     */
    public string $description = 'Buka sesi order kopi baru';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chat = $update->getMessage()->getChat();
        $chatId = $chat->getId();
        $chatType = $chat->getType();
        $username = $update->getMessage()->getFrom()->getUsername();

        $expiredSession = OrderSession::closeExpiredOpenSessionForChat($chatId);
        if ($expiredSession && $expiredSession->buyer_username) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $expiredSession->getAssignmentMessage(),
                'parse_mode' => 'markdown',
            ]);
        }

        // Cek apakah ada sesi yang masih terbuka
        $activeSession = OrderSession::getActiveSession($chatId);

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
            'chat_id' => $chatId,
            'chat_type' => $chatType,
            'started_at' => now(),
            'ends_at' => OrderSession::getSessionEndsAt(),
        ]);

        $menu = OrderSession::getCoffeeMenu();
        $keyboard = [];
        $row = [];

        foreach ($menu as $coffee => $price) {
            $row[] = [
                'text' => "{$coffee} - Rp " . number_format($price, 0, ',', '.'),
                'callback_data' => "coffee:{$coffee}",
            ];

            if (count($row) === 2) {
                $keyboard[] = $row;
                $row = [];
            }
        }

        if (!empty($row)) {
            $keyboard[] = $row;
        }

        // Add persistent menu buttons below the coffee selection.
        $keyboard[] = [
            ['text' => '📋 Pesanan Saya', 'callback_data' => 'menu:my_orders'],
            ['text' => '📊 Status', 'callback_data' => 'menu:status'],
        ];
        $keyboard[] = [
            ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:main'],
        ];

        $durationLabel = OrderSession::getSessionDurationLabel();

        $message = "☕ *SESI ORDER KOPI DIBUKA!* ☕\n\n" .
                   "🕐 Durasi: {$durationLabel}\n" .
                   "📝 Silakan pilih kopi dari tombol di bawah.\n" .
                   "Jika ingin mengetik manual, gunakan /mau [jenis kopi].\n\n" .
                   "📌 Setelah {$durationLabel}, sistem akan memilih 2 orang secara acak: satu pembayar dan satu pendamping.\n" .
                   "📣 Pembayaran akan dikelola otomatis dengan tombol.\n";

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
            'reply_markup' => json_encode([
                'inline_keyboard' => $keyboard,
            ]),
        ]);
    }
}
