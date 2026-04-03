<?php

namespace App\Telegram\Commands;

use App\Models\Order;
use App\Models\OrderSession;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /mau - Daftar pesanan kopi
 */
class MauCommand extends Command
{
    /**
     * @var string Command Name
     */
    protected $name = 'mau';

    /**
     * @var array Command Aliases
     */
    protected $aliases = ['order'];

    /**
     * @var string Command Description
     */
    protected $description = 'Daftar pesanan kopi';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chatId = $update->getMessage()->getChat()->getId();
        $user = $update->getMessage()->getFrom();
        $userId = $user->getId();
        $username = $user->getUsername() ?? $user->getFirstName();

        // Ambil argumen (jenis kopi)
        $coffeeType = trim($this->getArguments());

        if (empty($coffeeType)) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Format salah!\n\n" .
                          "Gunakan: /mau [jenis kopi]\n" .
                          "Contoh: /mau Latte, /mau Cappuccino Gula Aren",
            ]);
            return;
        }

        // Cek sesi order aktif
        $session = OrderSession::where('status', 'open')
            ->orderByDesc('created_at')
            ->first();

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Belum ada sesi order yang terbuka.\n\n" .
                          "Tunggu admin membuka sesi dengan /kopi",
            ]);
            return;
        }

        // Cek apakah user sudah order di sesi ini
        $existingOrder = Order::where('order_session_id', $session->id)
            ->where('user_id', $userId)
            ->first();

        if ($existingOrder) {
            // Update order yang sudah ada
            $existingOrder->update([
                'coffee_type' => $coffeeType,
            ]);

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "✅ Pesanan diupdate!\n\n" .
                          "@{$username} memesan: *{$coffeeType}*\n\n" .
                          "Gunakan /mau lagi jika ingin mengubah pesanan.",
                'parse_mode' => 'markdown',
            ]);
        } else {
            // Buat order baru
            Order::create([
                'order_session_id' => $session->id,
                'user_id' => $userId,
                'username' => $username,
                'coffee_type' => $coffeeType,
                'price' => 0, // Akan diupdate nanti
            ]);

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "✅ Pesanan diterima!\n\n" .
                          "@{$username} memesan: *{$coffeeType}*\n\n" .
                          "Total pesanan di sesi ini: {$session->orders->count()} order",
                'parse_mode' => 'markdown',
            ]);
        }
    }
}
