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
    protected $name = 'bayar';

    /**
     * @var array Command Aliases
     */
    protected $aliases = ['qris', 'payment'];

    /**
     * @var string Command Description
     */
    protected $description = 'Kirim QRIS untuk pembayaran';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chatId = $update->getMessage()->getChat()->getId();

        // Cek sesi order yang sedang berjalan
        $session = OrderSession::where('status', 'closed')
            ->whereNotNull('volunteer_user_id')
            ->orderByDesc('closed_at')
            ->first();

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Tidak ada sesi yang siap untuk pembayaran.\n\n" .
                          "Pastikan sudah ada volunteer yang berangkat dengan /berangkat.",
            ]);
            return;
        }

        // Cek apakah pengirim adalah volunteer
        $senderId = $update->getMessage()->getFrom()->getId();
        if ($senderId !== $session->volunteer_user_id) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Hanya @{$session->volunteer_username} yang dapat mengirim QRIS.",
                'parse_mode' => 'markdown',
            ]);
            return;
        }

        // Hitung total
        $totalAmount = $session->getTotalAmount();
        $paidAmount = $session->getPaidAmount();
        $remainingAmount = $totalAmount - $paidAmount;

        // Buat rekap pembayaran
        $paymentList = $session->orders->map(function ($order) {
            $status = $order->is_paid ? '✅' : '⏳';
            return "{$status} @{$order->username}: Rp " . number_format($order->price, 0, ',', '.') .
                   " ({$order->coffee_type})";
        })->join("\n");

        $message = "💳 *PEMBAYARAN KOPI* 💳\n\n" .
                   "*Total Pesanan:* Rp " . number_format($totalAmount, 0, ',', '.') . "\n" .
                   "*Sudah Terbayar:* Rp " . number_format($paidAmount, 0, ',', '.') . "\n" .
                   "*Sisa:* Rp " . number_format($remainingAmount, 0, ',', '.') . "\n\n" .
                   "*RINCIAN:*\n" .
                   "{$paymentList}\n\n" .
                   "📱 Scan QRIS di bawah untuk membayar:\n\n" .
                   "_Transfer sesuai dengan pesanan masing-masing_";

        // Kirim pesan teks
        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
        ]);

        // Kirim gambar QRIS (jika ada)
        $qrisPath = config('telegram.bot.qris_image_path');
        if ($qrisPath && file_exists($qrisPath)) {
            Telegram::sendPhoto([
                'chat_id' => $chatId,
                'photo' => $qrisPath,
                'caption' => 'QRIS Pembayaran Kopi ☕',
            ]);
        } else {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "📷 *QRIS belum diunggah*\n\n" .
                          "Admin perlu mengunggah gambar QRIS ke storage/qris.jpg",
                'parse_mode' => 'markdown',
            ]);
        }
    }
}
