<?php

namespace App\Telegram\Commands;

use App\Models\OrderSession;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /berangkat - Volunteer yang berangkat beli
 */
class BerangkatCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'berangkat';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['volunteer'];

    /**
     * @var string Command Description
     */
    public string $description = 'Claim sebagai yang berangkat beli';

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

        // Cek sesi order aktif
        $session = OrderSession::where('status', 'open')
            ->orderByDesc('created_at')
            ->first();

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Tidak ada sesi order yang aktif.\n\n" .
                          "Gunakan /kopi untuk membuka sesi terlebih dahulu.",
            ]);
            return;
        }

        // Cek apakah sudah ada volunteer
        if ($session->hasVolunteer()) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Sudah ada yang berangkat:\n\n" .
                          "🙋 @{$session->volunteer_username}\n\n" .
                          "Total pesanan: {$session->orders->count()} order\n" .
                          "Silakan koordinasi dengan @{$session->volunteer_username}",
                'parse_mode' => 'markdown',
            ]);
            return;
        }

        // Update sesi dengan volunteer
        $session->update([
            'volunteer_user_id' => $userId,
            'volunteer_username' => $username,
            'status' => 'closed',
            'closed_at' => now(),
        ]);

        // Buat rekap pesanan
        $orderList = $session->orders->map(function ($order) {
            return "• @{$order->username}: {$order->coffee_type}";
        })->join("\n");

        $message = "🙋 *VOLUNTEER DIKONFIRMASI!*\n\n" .
                   "Yang berangkat: @{$username}\n\n" .
                   "*DAFTAR PESANAN:*\n" .
                   "{$orderList}\n\n" .
                   "Total: {$session->orders->count()} order\n\n" .
                   "📍 Silakan beli kopi sesuai daftar di atas.\n" .
                   "Setelah itu gunakan /bayar untuk mengirim QRIS.";

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
        ]);
    }
}
