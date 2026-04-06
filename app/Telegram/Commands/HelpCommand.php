<?php

namespace App\Telegram\Commands;

use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /help - Tampilkan bantuan
 */
class HelpCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'help';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['info', 'menu'];

    /**
     * @var string Command Description
     */
    public string $description = 'Tampilkan daftar perintah dan menu';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chatId = $update->getMessage()->getChat()->getId();

        $message = "☕ *KOPIBOT - BOT ORDER KOPI BERSAMA* ☕\n\n" .
                   "*CARA PENGGUNAAN:*\n\n" .
                   "1️⃣ */kopi* atau */menu* - Buka sesi order baru\n" .
                   "   Admin membuka sesi untuk semua orang bisa pesan\n\n" .
                   "2️⃣ */mau [jenis kopi]* - Daftar pesanan\n" .
                   "   Contoh: /mau Latte, /mau Cappuccino Gula Aren\n\n" .
                   "3️⃣ */orders* - Lihat daftar pesanan saat ini\n\n" .
                   "4️⃣ */status* - Lihat status sesi order\n\n" .
                   "5️⃣ */berangkat* - Volunteer yang beli\n" .
                   "   Claim sebagai yang akan berangkat beli kopi\n\n" .
                   "6️⃣ */bayar* - Kirim QRIS\n" .
                   "   Volunteer mengirim QRIS untuk pembayaran\n\n" .
                   "7️⃣ */lunas @username* - Tandai sudah bayar\n" .
                   "   Tandai member yang sudah transfer\n\n" .
                   "8️⃣ */reset* - Reset sesi order aktif\n" .
                   "   Hapus semua pesanan dan mulai ulang sesi\n\n" .
                   "───────────────────────\n" .
                   "📋 *CONTOH FLOW:*\n\n" .
                   "Admin: /kopi\n" .
                   "Member A: /mau Latte\n" .
                   "Member B: /mau Americano\n" .
                   "Volunteer: /berangkat\n" .
                   "Volunteer: /bayar (kirim QRIS)\n" .
                   "Admin: /lunas @memberA\n" .
                   "Admin: /lunas @memberB\n\n" .
                   "Selamat menikmati kopi! ☕";

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
        ]);
    }
}
