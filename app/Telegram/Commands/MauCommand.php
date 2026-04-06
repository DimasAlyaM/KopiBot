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
    public string $name = 'mau';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['order'];

    /**
     * @var string Command Description
     */
    public string $description = 'Daftar pesanan kopi';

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
        $args = $this->getArguments();
        $coffeeType = is_array($args) ? trim(implode(' ', $args)) : trim($args ?? '');

        if (empty($coffeeType)) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Format salah!\n\n" .
                          "Gunakan: /mau [jenis kopi]\n" .
                          "Contoh: /mau Latte, /mau Cappuccino",
            ]);
            return;
        }

        $expiredSession = OrderSession::closeExpiredOpenSessionForChat($chatId);
        if ($expiredSession && $expiredSession->buyer_username) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $expiredSession->getAssignmentMessage(),
                'parse_mode' => 'markdown',
            ]);
        }

        // Cek sesi order aktif
        $session = OrderSession::getActiveSession($chatId);

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Belum ada sesi order yang terbuka.\n\n" .
                          "Tunggu admin membuka sesi dengan /kopi",
            ]);
            return;
        }

        $menu = OrderSession::getCoffeeMenu();
        $coffeeTypeNormalized = OrderSession::normalizeCoffeeType($coffeeType);
        $price = OrderSession::getMenuPrice($coffeeTypeNormalized);

        if ($price === 0) {
            $suggestions = OrderSession::suggestCoffeeOptions($coffeeType);
            $suggestText = $suggestions ? "Mungkin maksud: " . implode(', ', $suggestions) . "\n" : '';

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Menu kopi tidak tersedia.\n\n" .
                          "Silakan pilih salah satu dari tombol /kopi atau tuliskan kopi yang tersedia:\n" .
                          implode(', ', array_keys($menu)) . "\n\n" .
                          $suggestText,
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
                'coffee_type' => $coffeeTypeNormalized,
                'price' => $price,
            ]);

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "✅ Pesanan diupdate!\n\n" .
                          "@{$username} memesan: *{$coffeeTypeNormalized}*\n\n" .
                          "Gunakan /mau lagi jika ingin mengubah pesanan.",
                'parse_mode' => 'markdown',
            ]);
        } else {
            // Buat order baru
            Order::create([
                'order_session_id' => $session->id,
                'user_id' => $userId,
                'username' => $username,
                'coffee_type' => $coffeeTypeNormalized,
                'price' => $price,
            ]);

            $orderCount = Order::where('order_session_id', $session->id)->count();

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "✅ Pesanan diterima!\n\n" .
                          "@{$username} memesan: *{$coffeeTypeNormalized}*\n\n" .
                          "Total pesanan di sesi ini: {$orderCount} order\n" .
                          "Gunakan /mau lagi jika ingin mengubah pesanan.",
                'parse_mode' => 'markdown',
            ]);
        }
    }
}
