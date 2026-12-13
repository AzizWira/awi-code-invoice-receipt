<?php

use App\Models\Transaction;
use App\Services\ActivityLogger;
use App\Services\TransactionCalculator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('awicode:about', function () {
    $this->info('Awi Code Invoice & Receipt Manager v'.trim(file_get_contents(base_path('VERSION'))));
})->purpose('Lihat versi aplikasi');

// Perbaiki total yang sempat tertinggal akibat bug item relation cache versi lama.
// Tanpa --apply hanya menampilkan jumlah transaksi yang berpotensi tidak sinkron.
Artisan::command('awicode:recalculate-totals {--apply : Simpan ulang total yang tidak sinkron}', function (TransactionCalculator $calculator) {
    $affected = 0;
    $fixed = 0;
    Transaction::query()->with(['items', 'payments'])->chunkById(100, function ($transactions) use (&$affected, &$fixed, $calculator) {
        foreach ($transactions as $transaction) {
            $subtotal = round((float) $transaction->items->sum(fn ($item) => (float) $item->line_total), 2);
            $value = max(0, (float) $transaction->discount_value);
            $discount = match ($transaction->discount_type) {
                'percent' => round($subtotal * min(100, $value) / 100, 2),
                'nominal' => min($subtotal, $value),
                default => 0,
            };
            $total = max(0, round($subtotal - $discount, 2));
            $paid = round((float) $transaction->payments->sum(fn ($p) => (float) $p->amount), 2);
            $remaining = max(0, round($total - $paid, 2));
            $status = $total > 0 && $paid >= $total ? 'lunas' : ($paid > 0 ? 'sebagian' : 'belum_dibayar');
            $changed = abs((float) $transaction->subtotal - $subtotal) > 0.005
                || abs((float) $transaction->discount_amount - $discount) > 0.005
                || abs((float) $transaction->grand_total - $total) > 0.005
                || abs((float) $transaction->total_paid - $paid) > 0.005
                || abs((float) $transaction->remaining_amount - $remaining) > 0.005
                || $transaction->payment_status !== $status;
            if (! $changed) continue;
            $affected++;
            if ($affected <= 15) $this->line($transaction->internal_code.': '.number_format((float) $transaction->grand_total, 0, ',', '.').' → '.number_format($total, 0, ',', '.'));
            if ($this->option('apply')) {
                $calculator->recalculate($transaction);
                $fixed++;
            }
        }
    });
    $this->info('Transaksi tidak sinkron: '.$affected.' | Diperbaiki: '.$fixed);
    if (! $this->option('apply') && $affected > 0) $this->warn('Backup database lalu jalankan perintah ini dengan --apply untuk memperbaiki. Snapshot Invoice/Receipt tidak diubah otomatis.');
})->purpose('Cek dan perbaiki total transaksi tanpa mengubah snapshot dokumen');

Artisan::command('awicode:complete-paid-work {--apply : Simpan koreksi status pengerjaan}', function (ActivityLogger $logger) {
    $pending = Transaction::query()->where('payment_status', 'lunas')->where(fn ($query) => $query
        ->where('work_status', '!=', 'selesai')->orWhere('progress_percent', '!=', 100));

    if (!$this->option('apply')) {
        $this->info('Transaksi lunas yang perlu dikoreksi: '.$pending->count());
        return;
    }

    $fixed = 0;
    $pending->select('id')->chunkById(100, function ($candidates) use ($pending, $logger, &$fixed): void {
        $fixed += DB::transaction(function () use ($pending, $candidates, $logger) {
            $rows = (clone $pending)->whereKey($candidates->modelKeys())->orderBy('id')->lockForUpdate()->get();
            foreach ($rows as $transaction) {
                $before = $transaction->only(['work_status', 'progress_percent']);
                $transaction->update(['work_status' => 'selesai', 'progress_percent' => 100]);
                $logger->log('transaction.work_status_updated', $transaction, 'Koreksi pengerjaan transaksi lunas.',
                    $before, $transaction->only(['work_status', 'progress_percent']));
            }
            return $rows->count();
        }, 3);
    });
    $this->info('Transaksi lunas yang dikoreksi: '.$fixed);
})->purpose('Koreksi status pengerjaan transaksi yang sudah lunas tanpa mengubah pembayaran');
