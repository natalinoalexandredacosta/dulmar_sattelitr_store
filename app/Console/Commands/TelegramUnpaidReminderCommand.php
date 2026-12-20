<?php

namespace App\Console\Commands;

use App\Models\TvVoucherTransaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

class TelegramUnpaidReminderCommand extends Command
{
    protected $signature = 'telegram:unpaid-reminder';

    protected $description =
        'Mengirim reminder TV Voucher yang belum disetor petugas';

    public function handle(): int
    {
        /*
        |--------------------------------------------------------------------------
        | TELEGRAM CONFIG
        |--------------------------------------------------------------------------
        */
        $token =
        config('services.telegram.token');

        $chatId =
          config('services.telegram.chat_id');

        $groupChatId =
            config('services.telegram.group_chat_id');


        if (!$token || !$chatId) {
            $this->error(
                'TELEGRAM_BOT_TOKEN atau TELEGRAM_CHAT_ID belum diisi.'
            );

            return SymfonyCommand::FAILURE;
        }


        /*
        |--------------------------------------------------------------------------
        | AMBIL TRANSAKSI YANG MASIH BELUM DISETOR
        |--------------------------------------------------------------------------
        */

        $transactions =
            TvVoucherTransaction::query()
                ->where(
                    'staff_balance',
                    '>',
                    0
                )
                ->orderBy(
                    'filled_by'
                )
                ->orderBy(
                    'transaction_date'
                )
                ->get();


        /*
        |--------------------------------------------------------------------------
        | JIKA SEMUA SETORAN SUDAH LUNAS
        |--------------------------------------------------------------------------
        */

        if ($transactions->isEmpty()) {

            $message =
                "✅ <b>SETORAN TV VOUCHER</b>\n\n"
                . "Semua uang yang diterima petugas "
                . "sudah disetor ke Adminclear.\n\n"
                . "📅 "
                . now()->format('d-m-Y');


            /*
             * Kirim ke chat/bot utama.
             */
            $this->sendTelegram(
                (string) $token,
                (string) $chatId,
                $message
            );


            /*
             * Kirim juga ke group TV VOUCHER 2026.
             */
            if ($groupChatId) {
                $this->sendTelegram(
                    (string) $token,
                    (string) $groupChatId,
                    $message
                );
            }


            $this->info(
                'Semua setoran petugas sudah lunas dan notifikasi berhasil dikirim.'
            );

            return SymfonyCommand::SUCCESS;
        }


        /*
        |--------------------------------------------------------------------------
        | KELOMPOKKAN BERDASARKAN PETUGAS
        |--------------------------------------------------------------------------
        */

        $grouped =
            $transactions->groupBy(
                function ($transaction) {
                    return
                        $transaction->filled_by
                        ?: 'Tidak diketahui';
                }
            );


        /*
        |--------------------------------------------------------------------------
        | HEADER PESAN
        |--------------------------------------------------------------------------
        */

        $message =
            "⚠️ <b>REMINDER SETORAN TV VOUCHER</b>\n\n";


        /*
        |--------------------------------------------------------------------------
        | DETAIL PER PETUGAS
        |--------------------------------------------------------------------------
        */

        foreach ($grouped as $name => $items) {

            $jumlahTransaksi =
                $items->count();

            $jumlahVoucher =
                (int) $items->sum(
                    'quantity'
                );

            $uangDiterima =
                (float) $items->sum(
                    'staff_received_amount'
                );

            $sudahDisetor =
                (float) $items->sum(
                    'staff_deposited_amount'
                );

            $belumDisetor =
                (float) $items->sum(
                    'staff_balance'
                );


            $message .=
                "👤 <b>{$name}</b>\n"
                . "Transaksi: {$jumlahTransaksi}\n"
                . "Jumlah Voucher: {$jumlahVoucher}\n"
                . "Uang Diterima: $"
                . number_format(
                    $uangDiterima,
                    2
                )
                . "\n"
                . "Sudah Disetor: $"
                . number_format(
                    $sudahDisetor,
                    2
                )
                . "\n"
                . "⚠️ Belum Disetor: $"
                . number_format(
                    $belumDisetor,
                    2
                )
                . "\n\n";
        }


        /*
        |--------------------------------------------------------------------------
        | GRAND TOTAL
        |--------------------------------------------------------------------------
        */

        $grandReceived =
            (float) $transactions->sum(
                'staff_received_amount'
            );

        $grandDeposited =
            (float) $transactions->sum(
                'staff_deposited_amount'
            );

        $grandBalance =
            (float) $transactions->sum(
                'staff_balance'
            );

        $totalTransactions =
            $transactions->count();

        $totalVoucher =
            (int) $transactions->sum(
                'quantity'
            );


        $message .=
            "━━━━━━━━━━━━━━━━━━\n"
            . "💰 <b>TOTAL SETORAN PETUGAS</b>\n\n"
            . "Transaksi: {$totalTransactions}\n"
            . "Jumlah Voucher: {$totalVoucher}\n"
            . "Uang Diterima: $"
            . number_format(
                $grandReceived,
                2
            )
            . "\n"
            . "Sudah Disetor: $"
            . number_format(
                $grandDeposited,
                2
            )
            . "\n"
            . "⚠️ Belum Disetor: $"
            . number_format(
                $grandBalance,
                2
            )
            . "\n\n"
            . "📅 "
            . now()->format('d-m-Y')
            . "\n\n"
            . "⚠️ Mohon petugas segera melakukan setoran.";


        /*
        |--------------------------------------------------------------------------
        | KIRIM KE CHAT / BOT UTAMA
        |--------------------------------------------------------------------------
        */

        $this->sendTelegram(
            (string) $token,
            (string) $chatId,
            $message
        );


        /*
        |--------------------------------------------------------------------------
        | KIRIM JUGA KE GROUP TV VOUCHER 2026
        |--------------------------------------------------------------------------
        */

        if ($groupChatId) {
            $this->sendTelegram(
                (string) $token,
                (string) $groupChatId,
                $message
            );
        }


        $this->info(
            'Reminder setoran petugas berhasil dikirim ke bot utama dan group Telegram.'
        );

        return SymfonyCommand::SUCCESS;
    }


    /*
    |--------------------------------------------------------------------------
    | SEND TELEGRAM
    |--------------------------------------------------------------------------
    */

    private function sendTelegram(
        string $token,
        string $chatId,
        string $message
    ): void {
        $response =
            Http::connectTimeout(30)->timeout(60)
                ->post(
                    "https://api.telegram.org/bot{$token}/sendMessage",
                    [
                        'chat_id' =>
                            $chatId,

                        'text' =>
                            $message,

                        'parse_mode' =>
                            'HTML',
                    ]
                );


        if (!$response->successful()) {
            throw new \RuntimeException(
                'Telegram error: '
                . $response->body()
            );
        }
    }
}