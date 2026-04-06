<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderSession;
use Illuminate\Http\Request;
use Telegram\Bot\Laravel\Facades\Telegram;

class TelegramWebhookController
{
    public function __invoke(Request $request)
    {
        $update = Telegram::getWebhookUpdate();

        if ($callback = $update->getCallbackQuery()) {
            return $this->handleCallbackQuery($callback);
        }

        return Telegram::commandsHandler(true);
    }

    protected function handleCallbackQuery($callback)
    {
        $data = $callback->getData();
        $message = $callback->getMessage();
        $chatId = $message->getChat()->getId();
        $user = $callback->getFrom();
        $userId = $user->getId();
        $username = $user->getUsername() ?? $user->getFirstName();

        $expiredSession = OrderSession::closeExpiredOpenSessionForChat($chatId);
        if ($expiredSession && $expiredSession->buyer_username) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $expiredSession->getAssignmentMessage(),
                'parse_mode' => 'markdown',
            ]);
        }

        // Handle menu callbacks
        if (str_starts_with($data, 'menu:')) {
            return $this->handleMenuCallback($callback, $data, $chatId, $userId, $username);
        }

        if (str_starts_with($data, 'coffee:')) {
            $coffeeType = substr($data, 7);
            $session = OrderSession::getActiveSession($chatId);

            if (!$session) {
                $this->safeAnswerCallbackQuery($callback, 'Belum ada sesi order aktif. Minta admin jalankan /kopi.', false);
                return 'ok';
            }

            $this->safeAnswerCallbackQuery($callback, '✅ Memproses pesanan...', false);

            $price = OrderSession::getMenuPrice($coffeeType);

            $order = Order::create([
                'order_session_id' => $session->id,
                'user_id' => $userId,
                'username' => $username,
                'coffee_type' => $coffeeType,
                'price' => $price,
            ]);

            $orderCount = $session->orders()->where('user_id', $userId)->count();
            $totalCount = $session->orders()->count();

            try {
                Telegram::sendMessage([
                    'chat_id' => $chatId,
                    'text' => "✅ @{$username}, pesanan *{$coffeeType}* sudah dicatat.\n" .
                             "Pesanan @{$username}: *{$orderCount}* item\n" .
                             "Total sesi: *{$totalCount}* order.",
                    'parse_mode' => 'markdown',
                ]);
            } catch (\Exception $e) {
                // If sending the follow-up message fails, at least the callback was acknowledged.
                report($e);
            }

            return 'ok';
        }

        if ($data === 'confirm_purchase') {
            $session = OrderSession::getAssignedSession($chatId);
            if (!$session || $session->buyer_user_id !== $userId) {
                Telegram::answerCallbackQuery([
                    'callback_query_id' => $callback->getId(),
                    'text' => 'Hanya pembayar yang dapat mengonfirmasi pembelian.',
                    'show_alert' => false,
                ]);
                return 'ok';
            }

            $session->status = 'collecting_payments';
            $session->save();

            $messageText = "✅ *Pembelian dikonfirmasi!*\n\n" .
                "Silakan semua pemesan membayar kepada @{$session->buyer_username}.\n" .
                "Metode pembayaran: *{$session->payment_method}*\n\n" .
                $this->buildOrderList($session) . "\n\n" .
                "Tekan tombol di bawah setelah Anda sudah membayar.";

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $messageText,
                'parse_mode' => 'markdown',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [['text' => 'Saya sudah bayar', 'callback_data' => 'order_paid']],
                    ],
                ]),
            ]);

            Telegram::answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Pembelian dikonfirmasi. Tagihan sudah dikirim.',
                'show_alert' => false,
            ]);

            return 'ok';
        }

        if ($data === 'order_paid') {
            $session = OrderSession::getCollectingPaymentsSession($chatId);
            if (!$session) {
                Telegram::answerCallbackQuery([
                    'callback_query_id' => $callback->getId(),
                    'text' => 'Tidak ada sesi pembayaran aktif saat ini.',
                    'show_alert' => false,
                ]);
                return 'ok';
            }

            // Get ALL user's orders (can have multiple)
            $userOrders = $session->orders()->where('user_id', $userId)->get();
            
            if ($userOrders->isEmpty()) {
                Telegram::answerCallbackQuery([
                    'callback_query_id' => $callback->getId(),
                    'text' => 'Hanya pemesan kopi yang bisa menandai pembayaran.',
                    'show_alert' => false,
                ]);
                return 'ok';
            }

            // Check if user already paid all orders
            $unpaidOrders = $userOrders->where('is_paid', false);
            if ($unpaidOrders->isEmpty()) {
                Telegram::answerCallbackQuery([
                    'callback_query_id' => $callback->getId(),
                    'text' => 'Anda sudah ditandai telah membayar.',
                    'show_alert' => false,
                ]);
                return 'ok';
            }

            // Mark ALL user's orders as paid
            foreach ($userOrders as $order) {
                if (!$order->is_paid) {
                    $order->markAsPaid();
                    $order->payment()->create([
                        'amount' => $order->price,
                        'payment_method' => $session->payment_method,
                    ]);
                }
            }

            Telegram::answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Terima kasih, pembayaran Anda sudah tercatat.',
                'show_alert' => false,
            ]);

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "✅ @{$username} sudah membayar (" . $userOrders->count() . " item).\n" .
                    "Silakan @{$session->buyer_username} cek status pembayaran.",
            ]);

            if ($session->orders()->where('is_paid', false)->count() === 0) {
                $session->status = 'completed';
                $session->ended_at = now();
                $session->save();

                Telegram::sendMessage([
                    'chat_id' => $chatId,
                    'text' => "🎉 Semua pembayaran sudah diterima. @{$session->buyer_username} selesai!\n" .
                        "Sesi order kopi selesai.",
                ]);
            }

            return 'ok';
        }

        Telegram::answerCallbackQuery([
            'callback_query_id' => $callback->getId(),
            'text' => 'Perintah tidak dikenali.',
            'show_alert' => false,
        ]);

        return 'ok';
    }

    protected function buildOrderList(OrderSession $session): string
    {
        $ordersByUser = $session->orders->groupBy('user_id');
        
        $list = "📋 *DAFTAR PESANAN:*\n\n";
        
        foreach ($ordersByUser as $userId => $userOrders) {
            $userName = $userOrders->first()->username;
            $totalPrice = $userOrders->sum('price');
            
            $list .= "*@{$userName}* - Rp " . number_format($totalPrice, 0, ',', '.') . " (" . $userOrders->count() . " item)\n";
            
            foreach ($userOrders as $order) {
                $list .= "  • {$order->coffee_type} — Rp " . number_format($order->price, 0, ',', '.') . "\n";
            }
            
            $list .= "\n";
        }
        
        $totalAmount = $session->orders->sum('price');
        $list .= "*TOTAL: Rp " . number_format($totalAmount, 0, ',', '.');
        
        return $list;
    }

    protected function safeAnswerCallbackQuery($callback, string $text, bool $showAlert = false): void
    {
        try {
            Telegram::answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => $text,
                'show_alert' => $showAlert,
            ]);
        } catch (\Exception $e) {
            report($e);
        }
    }

    protected function handleMenuCallback($callback, $data, $chatId, $userId, $username): string
    {
        $action = substr($data, 5); // Remove 'menu:' prefix

        if ($action === 'order_coffee') {
            // Check if there's an active session, create one if not
            $activeSession = OrderSession::getActiveSession($chatId);

            if (!$activeSession) {
                // Auto-create session
                $message = $callback->getMessage();
                $chatType = $message->getChat()->getType();

                $activeSession = OrderSession::create([
                    'status' => 'open',
                    'chat_id' => $chatId,
                    'chat_type' => $chatType,
                    'started_at' => now(),
                    'ends_at' => OrderSession::getSessionEndsAt(),
                ]);

                // Notify that session is created
                $durationLabel = OrderSession::getSessionDurationLabel();

                Telegram::sendMessage([
                    'chat_id' => $chatId,
                    'text' => "☕ *SESI ORDER KOPI DIMULAI!* ☕\n\n" .
                             "🕐 Durasi: {$durationLabel}\n" .
                             "📝 Silakan pilih kopi dari menu di bawah.\n\n" .
                             "📌 Setelah {$durationLabel}, sistem akan memilih 2 orang secara acak: satu pembayar dan satu pendamping.",
                    'parse_mode' => 'markdown',
                ]);
            }

            // Show coffee menu
            $menu = OrderSession::getCoffeeMenu();
            $keyboard = [];
            $row = [];

            foreach ($menu as $coffee => $price) {
                $row[] = [
                    'text' => "{$coffee} - Rp " . number_format($price, 0, ',', '.'),
                    'callback_data' => "coffee:{$coffee}",
                ];

                if (count($row) === 2) {
                    $keyboard[] = $row;
                    $row = [];
                }
            }

            if (!empty($row)) {
                $keyboard[] = $row;
            }

            // Add persistent menu buttons below the coffee selection
            $keyboard[] = [
                ['text' => '📋 Pesanan Saya', 'callback_data' => 'menu:my_orders'],
                ['text' => '📊 Status', 'callback_data' => 'menu:status'],
            ];
            $keyboard[] = [
                ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:main'],
            ];

            $messageText = "☕ *PILIH JENIS KOPI* ☕\n\n" .
                          "⏱️ Berakhir dalam: " . $activeSession->ends_at->diffForHumans(now()) . "\n" .
                          "👥 Total pesanan: {$activeSession->orders->count()}\n\n" .
                          "Silakan pilih jenis kopi dari tombol di bawah:";

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $messageText,
                'parse_mode' => 'markdown',
                'reply_markup' => json_encode([
                    'inline_keyboard' => $keyboard,
                ]),
            ]);

            Telegram::answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Menu kopi ditampilkan',
                'show_alert' => false,
            ]);

            return 'ok';
        }

        if ($action === 'my_orders') {
            $activeSession = OrderSession::getActiveSession($chatId);

            if (!$activeSession) {
                Telegram::answerCallbackQuery([
                    'callback_query_id' => $callback->getId(),
                    'text' => 'Belum ada sesi order aktif.',
                    'show_alert' => true,
                ]);
                return 'ok';
            }

            $userOrders = $activeSession->orders()->where('user_id', $userId)->get();

            if ($userOrders->isEmpty()) {
                $text = "📋 *PESANAN ANDA*\n\nAnda belum memesan apapun.";
            } else {
                $text = "📋 *PESANAN ANDA*\n\n";
                foreach ($userOrders as $order) {
                    $status = $order->is_paid ? "✅ Terbayar" : "⏳ Menunggu";
                    $text .= "• {$order->coffee_type} - Rp " . number_format($order->price, 0, ',', '.') . " ({$status})\n";
                }
            }

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'markdown',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [[ 'text' => '🏠 Menu Utama', 'callback_data' => 'menu:main' ]],
                    ],
                ]),
            ]);

            Telegram::answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Pesanan ditampilkan',
                'show_alert' => false,
            ]);

            return 'ok';
        }

        if ($action === 'status') {
            $activeSession = OrderSession::getActiveSession($chatId);

            if (!$activeSession) {
                Telegram::answerCallbackQuery([
                    'callback_query_id' => $callback->getId(),
                    'text' => 'Belum ada sesi order aktif.',
                    'show_alert' => true,
                ]);
                return 'ok';
            }

            $text = "📊 *STATUS SESI*\n\n" .
                   "Sesi dimulai: {$activeSession->started_at->diffForHumans()}\n" .
                   "Berakhir dalam: " . $activeSession->ends_at->diffForHumans(now()) . "\n" .
                   "Total pesanan: {$activeSession->orders->count()}\n" .
                   "Total harga: Rp " . number_format($activeSession->orders->sum('price'), 0, ',', '.') . "\n\n" .
                   "*Status Sesi:* " . strtoupper($activeSession->status);

            if ($activeSession->buyer_username) {
                $text .= "\n*Pembayar:* @{$activeSession->buyer_username}";
            }

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'markdown',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [[ 'text' => '🏠 Menu Utama', 'callback_data' => 'menu:main' ]],
                    ],
                ]),
            ]);

            Telegram::answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Status ditampilkan',
                'show_alert' => false,
            ]);

            return 'ok';
        }

        if ($action === 'help') {
            $text = "🆘 *BANTUAN*\n\n" .
                   "*Perintah Utama:*\n" .
                   "/kopi - Buka sesi order baru (admin)\n" .
                   "/mau [kopi] - Pesan kopi\n" .
                   "/berangkat - Jadi pembayar/pendamping\n" .
                   "/bayar - Tunjukkan metode pembayaran\n" .
                   "/lunas - Tandai pembayaran selesai\n\n" .
                   "*Contoh:*\n" .
                   "/mau kopi espresso\n" .
                   "/mau arabika";

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'markdown',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [['text' => '🏠 Menu Utama', 'callback_data' => 'menu:main']],
                    ],
                ]),
            ]);

            Telegram::answerCallbackQuery([
                'callback_query_id' => $callback->getId(),
                'text' => 'Bantuan ditampilkan',
                'show_alert' => false,
            ]);

            return 'ok';
        }

        if ($action === 'main') {
            // Re-send main /start menu from callback
            $this->safeAnswerCallbackQuery($callback, 'Kembali ke menu utama.', false);

            $message = "👋 Halo kembali!\n\n" .
                       "Pilih menu di bawah untuk memulai.";

            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'markdown',
                'reply_markup' => json_encode([
                    'inline_keyboard' => [
                        [[ 'text' => '☕ Pesan Kopi', 'callback_data' => 'menu:order_coffee' ]],
                        [[ 'text' => '📋 Pesanan Saya', 'callback_data' => 'menu:my_orders' ], [ 'text' => '📊 Status', 'callback_data' => 'menu:status' ]],
                        [[ 'text' => '🆘 Bantuan', 'callback_data' => 'menu:help' ]],
                    ],
                ]),
            ]);

            return 'ok';
        }

        Telegram::answerCallbackQuery([
            'callback_query_id' => $callback->getId(),
            'text' => 'Menu tidak dikenali.',
            'show_alert' => false,
        ]);

        return 'ok';
    }
}
