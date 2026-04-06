<?php

namespace App\Telegram\Commands;

use App\Models\OrderSession;
use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /reset - Reset sesi order aktif di chat ini
 */
class ResetCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'reset';

    /**
     * @var array Command Aliases
     */
    public array $aliases = ['reset_session'];

    /**
     * @var string Command Description
     */
    public string $description = 'Reset sesi order aktif di chat ini';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chat = $update->getMessage()->getChat();
        $chatId = $chat->getId();

        $session = OrderSession::getCurrentSession($chatId);

        if (!$session) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "⚠️ Tidak ada sesi order aktif untuk direset.",
            ]);
            return;
        }

        $session->resetSession();

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => "♻️ Sesi order berhasil direset. Semua pesanan dan status sesi telah dihapus.\n\n" .
                      "Gunakan /kopi untuk memulai sesi baru.",
        ]);
    }
}
