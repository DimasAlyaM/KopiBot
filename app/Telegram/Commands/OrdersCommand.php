<?php

namespace App\Telegram\Commands;

use App\Models\OrderSession;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /orders - Tampilkan daftar pesanan dalam sesi saat ini
 */
class OrdersCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'orders';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['list'];

    /**
     * @var string Command Description
     */
    public string $description = 'Tampilkan daftar pesanan dalam sesi saat ini';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chatId = $update->getMessage()->getChat()->getId();

        $session = OrderSession::getActiveSession($chatId)
            ?? OrderSession::getAssignedSession($chatId)
            ?? OrderSession::getCollectingPaymentsSession($chatId);

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Tidak ada sesi order aktif saat ini.\n\n" .
                          "Minta admin menjalankan /kopi untuk membuka sesi baru.",
            ]);
            return;
        }

        $orders = $session->orders;
        if ($orders->isEmpty()) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "ℹ️ Belum ada pesanan di sesi ini.",
            ]);
            return;
        }

        $message = "📋 *Daftar Pesanan*\n\n";
        foreach ($orders as $order) {
            $status = $order->is_paid ? '✅' : '⌛';
            $message .= "{$status} @{$order->username}: {$order->coffee_type} — Rp " . number_format($order->price, 0, ',', '.') . "\n";
        }

        $message .= "\n*Total*: Rp " . number_format($session->getTotalAmount(), 0, ',', '.');

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
        ]);
    }
}
