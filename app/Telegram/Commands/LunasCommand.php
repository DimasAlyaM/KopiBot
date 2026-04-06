<?php

namespace App\Telegram\Commands;

use App\Models\Order;
use App\Models\OrderSession;
use App\Models\Payment;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /lunas - Tandai sudah bayar
 */
class LunasCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'lunas';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['paid'];

    /**
     * @var string Command Description
     */
    public string $description = 'Tandai pesanan sudah dibayar';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chatId = $update->getMessage()->getChat()->getId();

        // Ambil argumen (username yang sudah bayar)
        $targetUsername = trim($this->getArguments());

        if (empty($targetUsername)) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Format salah!\n\n" .
                          "Gunakan: /lunas @username\n" .
                          "Contoh: /lunas @john",
            ]);
            return;
        }

        // Hapus karakter @ jika ada
        $targetUsername = str_replace('@', '', $targetUsername);

        // Cek sesi pembayaran aktif di chat ini
        $session = OrderSession::getCollectingPaymentsSession($chatId);

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Belum ada sesi order.",
            ]);
            return;
        }

        // Cari order berdasarkan username
        $order = Order::where('order_session_id', $session->id)
            ->where('username', $targetUsername)
            ->first();

        if (!$order) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Pesanan untuk @{$targetUsername} tidak ditemukan di sesi ini.",
                'parse_mode' => 'markdown',
            ]);
            return;
        }

        if ($order->is_paid) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "ℹ️ @{$targetUsername} sudah melunasi pembayaran pada {$order->paid_at->format('d/m H:i')}.",
                'parse_mode' => 'markdown',
            ]);
            return;
        }

        // Tandai sebagai lunas
        $order->markAsPaid();

        // Catat pembayaran
        Payment::create([
            'order_id' => $order->id,
            'amount' => $order->price,
            'payment_method' => 'qris',
        ]);

        // Hitung ulang statistik
        $totalAmount = $session->getTotalAmount();
        $paidAmount = $session->getPaidAmount();
        $remainingOrders = $session->orders->where('is_paid', false)->count();

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => "✅ *PEMBAYARAN DITERIMA!*\n\n" .
                      "@{$targetUsername} sudah lunas ✓\n" .
                      "Jumlah: Rp " . number_format($order->price, 0, ',', '.') . "\n\n" .
                      "*STATUS PEMBAYARAN:*\n" .
                      "Terbayar: Rp " . number_format($paidAmount, 0, ',', '.') .
                      " / Rp " . number_format($totalAmount, 0, ',', '.') . "\n" .
                      "Belum lunas: {$remainingOrders} order\n\n" .
                      "Terima kasih! ☕",
            'parse_mode' => 'markdown',
        ]);
    }
}
