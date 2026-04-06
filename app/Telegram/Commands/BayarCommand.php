<?php

namespace App\Telegram\Commands;

use App\Models\OrderSession;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;
use Illuminate\Support\Facades\Storage;

/**
 * /bayar - Trigger kirim QRIS
 */
class BayarCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'bayar';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['qris', 'payment'];

    /**
     * @var string Command Description
     */
    public string $description = 'Kirim QRIS untuk pembayaran';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chatId = $update->getMessage()->getChat()->getId();
        $sender = $update->getMessage()->getFrom();
        $senderId = $sender->getId();
        $senderUsername = $sender->getUsername() ?? $sender->getFirstName();

        $paymentMethod = trim($this->getArguments());
        if (empty($paymentMethod)) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Silakan tuliskan metode pembayaran.\n\n" .
                          "Contoh: /bayar QRIS 1234567890 atau /bayar Transfer BCA 123456",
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

        $session = OrderSession::getAssignedSession($chatId);

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Belum ada sesi yang membutuhkan metode pembayaran.\n\n" .
                          "Tunggu sesi /kopi selesai dan penanggung jawab dipilih otomatis.",
            ]);
            return;
        }

        if ($session->buyer_user_id !== $senderId) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Hanya @{$session->buyer_username} yang dapat menetapkan metode pembayaran.",
                'parse_mode' => 'markdown',
            ]);
            return;
        }

        $session->payment_method = $paymentMethod;
        $session->status = 'assigned';
        $session->save();

        $message = "💳 *Metode pembayaran diterima* 💳\n\n" .
                   "@{$session->buyer_username} menggunakan metode: *{$paymentMethod}*\n\n" .
                   "Silakan tekan tombol konfirmasi jika Anda sudah membeli kopi.";

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [['text' => 'Saya sudah membeli', 'callback_data' => 'confirm_purchase']],
                ],
            ]),
        ]);
    }
}
