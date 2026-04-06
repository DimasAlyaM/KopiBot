<?php

namespace App\Telegram\Commands;

use App\Models\OrderSession;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /status - Tampilkan status sesi order saat ini
 */
class StatusCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'status';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['session'];

    /**
     * @var string Command Description
     */
    public string $description = 'Tampilkan status sesi order saat ini';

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

        $message = "☕ *STATUS SESI ORDER* ☕\n\n";
        $message .= "• Status: *{$session->status}*\n";
        $message .= "• Order: *{$session->orders->count()}*\n";
        $message .= "• Total: Rp " . number_format($session->getTotalAmount(), 0, ',', '.') . "\n";

        if ($session->status === 'open') {
            $message .= "• Berakhir: " . $session->ends_at->diffForHumans() . "\n";
        }

        if ($session->buyer_username) {
            $message .= "• Pembayar: @{$session->buyer_username}\n";
        }

        if ($session->companion_username) {
            $message .= "• Pendamping: @{$session->companion_username}\n";
        }

        if ($session->status === 'collecting_payments') {
            $paid = $session->orders->where('is_paid', true)->count();
            $message .= "• Sudah bayar: {$paid}\n";
            $message .= "• Belum bayar: " . ($session->orders->count() - $paid) . "\n";
        }

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
        ]);
    }
}
