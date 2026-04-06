<?php

namespace App\Telegram\Commands;

use Telegram\Bot\Commands\Command;
use Telegram\Bot\Laravel\Facades\Telegram;

/**
 * /start - Tampilkan menu utama
 */
class StartCommand extends Command
{
    /**
     * @var string Command Name
     */
    public string $name = 'start';

    /**
     * @var array Command Aliases
     */
    public array $aliases = [];

    /**
     * @var string Command Description
     */
    public string $description = 'Tampilkan menu utama bot';

    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        $update = $this->getUpdate();
        $chat = $update->getMessage()->getChat();
        $chatId = $chat->getId();
        $user = $update->getMessage()->getFrom();
        $firstName = $user->getFirstName();

        $message = "👋 Halo *{$firstName}*!\n\n" .
                   "Selamat datang di *KopiBot* ☕\n\n" .
                   "Pilih menu di bawah untuk memulai.";

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => $message,
            'parse_mode' => 'markdown',
            'reply_markup' => json_encode([
                'inline_keyboard' => [
                    [
                        ['text' => '☕ Pesan Kopi', 'callback_data' => 'menu:order_coffee'],
                    ],
                    [
                        ['text' => '📋 Pesanan Saya', 'callback_data' => 'menu:my_orders'],
                        ['text' => '📊 Status', 'callback_data' => 'menu:status'],
                    ],
                    [
                        ['text' => '🆘 Bantuan', 'callback_data' => 'menu:help'],
                    ],
                ],
            ]),
        ]);
    }
}
