<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class OrderSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'status',
        'chat_id',
        'chat_type',
        'started_at',
        'ends_at',
        'ended_at',
        'buyer_user_id',
        'buyer_username',
        'companion_user_id',
        'companion_username',
        'payment_method',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function getTotalAmount(): float
    {
        return $this->orders->sum('price');
    }

    public function getPaidAmount(): float
    {
        return $this->orders->where('is_paid', true)->sum('price');
    }

    public static function getCoffeeMenu(): array
    {
        return config('kopibot.coffee_menu', []);
    }

    public static function normalizeCoffeeType(string $coffeeType): string
    {
        $coffeeType = trim(preg_replace('/\s+/', ' ', $coffeeType));
        $lower = mb_strtolower($coffeeType);
        $menu = self::getCoffeeMenu();

        foreach ($menu as $name => $price) {
            if (mb_strtolower($name) === $lower) {
                return $name;
            }
        }

        $matches = array_filter(array_keys($menu), function ($name) use ($lower) {
            $label = mb_strtolower($name);
            return str_contains($label, $lower) || str_contains($lower, $label);
        });

        if (count($matches) === 1) {
            return array_values($matches)[0];
        }

        return $coffeeType;
    }

    public static function suggestCoffeeOptions(string $coffeeType): array
    {
        $coffeeType = trim(preg_replace('/\s+/', ' ', $coffeeType));
        $lower = mb_strtolower($coffeeType);

        return array_filter(array_keys(self::getCoffeeMenu()), function ($name) use ($lower) {
            $label = mb_strtolower($name);
            return str_contains($label, $lower) || str_contains($lower, $label);
        });
    }

    public static function getMenuPrice(string $coffeeType): float
    {
        $coffeeType = self::normalizeCoffeeType($coffeeType);
        $menu = self::getCoffeeMenu();
        return Arr::get($menu, $coffeeType, 0);
    }

    protected static function forChat(int $chatId)
    {
        return self::where(function ($query) use ($chatId) {
            $query->where('chat_id', $chatId)
                ->orWhereNull('chat_id');
        });
    }

    public static function getActiveSession(int $chatId): ?self
    {
        // Close any expired open session before returning the current active one.
        self::closeExpiredOpenSessionForChat($chatId);

        return self::forChat($chatId)
            ->where('status', 'open')
            ->orderByDesc('created_at')
            ->first();
    }

    public static function getAssignedSession(int $chatId): ?self
    {
        return self::forChat($chatId)
            ->where('status', 'assigned')
            ->orderByDesc('created_at')
            ->first();
    }

    public static function getCollectingPaymentsSession(int $chatId): ?self
    {
        return self::forChat($chatId)
            ->where('status', 'collecting_payments')
            ->orderByDesc('created_at')
            ->first();
    }

    public static function getCurrentSession(int $chatId): ?self
    {
        return self::forChat($chatId)
            ->whereIn('status', ['open', 'assigned', 'collecting_payments'])
            ->orderByDesc('created_at')
            ->first();
    }

    public static function getSessionDurationSeconds(): int
    {
        return max(1, (int) env('KOPIBOT_SESSION_DURATION_SECONDS', 600));
    }

    public static function getSessionEndsAt()
    {
        return now()->addSeconds(self::getSessionDurationSeconds());
    }

    public static function getSessionDurationLabel(): string
    {
        $seconds = self::getSessionDurationSeconds();

        if ($seconds < 60) {
            return "{$seconds} detik";
        }

        if ($seconds % 60 === 0) {
            return (int) ($seconds / 60) . " menit";
        }

        return CarbonInterval::seconds($seconds)->cascade()->forHumans();
    }

    public static function closeExpiredOpenSessionForChat(int $chatId): ?self
    {
        $session = self::forChat($chatId)
            ->where('status', 'open')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->orderByDesc('created_at')
            ->first();

        if (!$session) {
            return null;
        }

        $session->ended_at = now();
        $session->status = 'assigned';
        $session->assignParticipants();
        $session->save();

        return $session;
    }

    public function resetSession(): void
    {
        foreach ($this->orders as $order) {
            if ($order->payment) {
                $order->payment->delete();
            }
            $order->delete();
        }

        $this->delete();
    }

    public function assignParticipants(): void
    {
        $excludeIds = [];
        $previous = self::where('status', 'completed')
            ->orderByDesc('ended_at')
            ->first();

        if ($previous && $previous->ended_at && $previous->ended_at->toDateString() === now()->subDay()->toDateString()) {
            if ($previous->buyer_user_id) {
                $excludeIds[] = $previous->buyer_user_id;
            }
            if ($previous->companion_user_id) {
                $excludeIds[] = $previous->companion_user_id;
            }
        }

        $orders = $this->orders()->get();
        if ($orders->count() === 0) {
            $this->status = 'completed';
            return;
        }

        $eligible = $orders->filter(function ($order) use ($excludeIds) {
            return !in_array($order->user_id, $excludeIds, true);
        });

        if ($eligible->count() < 2) {
            $eligible = $orders;
        }

        $picked = $eligible->shuffle()->take(2);
        if ($picked->count() === 0) {
            return;
        }

        $random = $picked->shuffle()->values();
        $buyer = $random->first();
        $this->buyer_user_id = $buyer->user_id;
        $this->buyer_username = $buyer->username;

        if ($picked->count() > 1) {
            $companion = $random->get(1);
            $this->companion_user_id = $companion->user_id;
            $this->companion_username = $companion->username;
        }
    }

    public function getAssignmentMessage(): string
    {
        $message = "⏰ *Sesi order kopi selesai!*\n\n";

        if (!$this->buyer_username) {
            return $message . "Tidak ada pemesan kopi yang cukup untuk memilih pembayar dan pendamping.";
        }

        $message .= "👥 *Yang dipilih hari ini:*\n" .
            "• Pembayar: @{$this->buyer_username}\n";

        if ($this->companion_username) {
            $message .= "• Pendamping: @{$this->companion_username}\n";
        }

        $message .= "\n" .
            "🔔 @{$this->buyer_username} silakan kirim metode pembayaran dengan command:\n" .
            "`/bayar <metode pembayaran>`\n\n" .
            "Contoh: `/bayar QRIS 1234567890`\n" .
            "Setelah itu tombol konfirmasi akan muncul.";

        return $message;
    }
}
