<?php

namespace App\Services;

use App\Jobs\SendTelegramAlertJob;
use App\Models\CoinTransaction;
use App\Models\CreatorDonation;
use App\Models\Story;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Throwable;

class WalletService
{
    /**
     * Get or create wallet for user.
     */
    public function getOrCreateWallet(int $userId): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $userId],
            ['coin_balance' => 0, 'is_vip_member' => false]
        );
    }

    /**
     * Process Coin Top-Up & Send Real-Time Telegram Financial Alert.
     */
    public function processTopup(User $user, int $amount, string $paymentMethod = 'VietQR', ?string $refId = null): CoinTransaction
    {
        return DB::transaction(function () use ($user, $amount, $paymentMethod, $refId) {
            $wallet = $this->getOrCreateWallet($user->id);
            $wallet->increment('coin_balance', $amount);

            $transaction = CoinTransaction::create([
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'type' => 'topup',
                'reference_id' => $refId ?: ('TOPUP-' . strtoupper(uniqid())),
                'description' => "Nạp {$amount} Xu qua cổng {$paymentMethod}",
            ]);

            // Dispatch Real-Time Telegram Financial Alert
            SendTelegramAlertJob::dispatch(
                alertType: 'financial',
                title: 'Nạp Xu Thành Công (Top-Up Received)',
                details: "Độc giả <b>" . htmlspecialchars($user->name) . "</b> ({$user->email}) vừa nạp <b>+" . number_format($amount) . " Xu</b>.\n" .
                         "Số dư mới: <b>" . number_format($wallet->coin_balance) . " Xu</b>",
                extra: [
                    'User_ID' => $user->id,
                    'User_Name' => $user->name,
                    'Coins_Added' => $amount,
                    'Payment_Method' => $paymentMethod,
                    'Transaction_Code' => $transaction->reference_id,
                ],
                inlineKeyboard: [
                    [
                        ['text' => '👤 Xem Độc Giả', 'url' => config('app.url') . "/admin"],
                        ['text' => '📊 Doanh Thu Hôm Nay', 'callback_data' => 'cmd_stats'],
                    ]
                ]
            );

            return $transaction;
        });
    }

    /**
     * Process Creator Donation & Send Alert.
     */
    public function processDonation(User $user, Story $story, string $itemType, int $coinValue, ?string $message = null): CreatorDonation
    {
        return DB::transaction(function () use ($user, $story, $itemType, $coinValue, $message) {
            $wallet = $this->getOrCreateWallet($user->id);

            if ($wallet->coin_balance < $coinValue) {
                throw new \Exception("Số dư không đủ. Bạn cần {$coinValue} Xu để tặng vật phẩm này.");
            }

            $wallet->decrement('coin_balance', $coinValue);

            CoinTransaction::create([
                'wallet_id' => $wallet->id,
                'amount' => -$coinValue,
                'type' => 'donation',
                'reference_id' => "DONATE-{$story->id}",
                'description' => "Tặng {$itemType} cho truyện '{$story->title}'",
            ]);

            $donation = CreatorDonation::create([
                'donor_id' => $user->id,
                'story_id' => $story->id,
                'item_type' => $itemType,
                'coins_value' => $coinValue,
                'message' => $message,
            ]);

            $itemEmoji = match ($itemType) {
                'flower' => '🌸 Bông Hoa',
                'bean' => '🫘 Đậu Thần',
                default => '🪙 Kim Nguyên Bảo',
            };

            // Dispatch Telegram Alert
            SendTelegramAlertJob::dispatch(
                alertType: 'financial',
                title: 'Độc Giả Ủng Hộ Tác Phẩm (Donation)',
                details: "Độc giả <b>" . htmlspecialchars($user->name) . "</b> vừa tặng <b>{$itemEmoji}</b> ({$coinValue} Xu) cho tác phẩm <b>" . htmlspecialchars($story->title) . "</b>!\n" .
                         ($message ? "💬 Lời nhắn: <i>\"" . htmlspecialchars($message) . "\"</i>" : ''),
                extra: [
                    'Story' => $story->title,
                    'Donor' => $user->name,
                    'Item' => $itemType,
                    'Coins' => $coinValue,
                ]
            );

            return $donation;
        });
    }
}
