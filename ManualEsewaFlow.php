<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Gateway;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;

#[ExtensionMeta(
    name: 'Manual eSewa Flow',
    description: 'Accept payments via eSewa (Nepal) with manual confirmation, proof upload, and admin review.',
    version: '2.0.0',
    author: 'SysSwastik — Ditrey Development',
    url: 'https://github.com/SysSwastik/manual-esewa-flow',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA0OCA0OCI+PGNpcmNsZSBjeD0iMjQiIGN5PSIyNCIgcj0iMjQiIGZpbGw9IiM2MEM2MzUiLz48dGV4dCB4PSI1MCUiIHk9IjU1JSIgZG9taW5hbnQtYmFzZWxpbmU9Im1pZGRsZSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZm9udC1mYW1pbHk9IkFyaWFsLHNhbnMtc2VyaWYiIGZvbnQtc2l6ZT0iMTgiIGZvbnQtd2VpZ2h0PSJib2xkIiBmaWxsPSIjZmZmIj5lUzwvdGV4dD48L3N2Zz4=',
    extensionId: 'manual-esewa-flow',
)]
class ManualEsewaFlow extends Gateway
{
    public function boot(): void
    {
        require __DIR__ . '/routes.php';
        View::addNamespace('gateways.esewa', __DIR__ . '/resources/views');

        // Run migration if the table doesn't exist yet
        $this->runMigrationsOnce();
    }

    /**
     * Run extension migrations exactly once using a lock file.
     */
    private function runMigrationsOnce(): void
    {
        $lockFile = storage_path('app/esewa_proofs/.migrated');

        if (file_exists($lockFile)) {
            return;
        }

        try {
            if (!\Schema::hasTable('esewa_payment_proofs')) {
                $migrator = app('migrator');
                $migrator->run([__DIR__ . '/database/migrations']);
            }

            // Write lock file
            @mkdir(storage_path('app/esewa_proofs'), 0755, true);
            file_put_contents($lockFile, now()->toIso8601String());
        } catch (\Throwable $e) {
            Log::warning('ManualEsewaFlow: Migration failed — ' . $e->getMessage());
        }
    }


    // ── Gateway Contract ────────────────────────────────────────────────────

    public function getConfig($values = []): array
    {
        return [
            [
                'name'        => 'merchant_name',
                'label'       => 'Merchant Name',
                'type'        => 'text',
                'description' => 'Name of the eSewa account holder (shown to customers).',
                'required'    => true,
            ],
            [
                'name'        => 'esewa_id',
                'label'       => 'eSewa ID (Mobile Number)',
                'type'        => 'text',
                'placeholder' => 'e.g. 9800000000',
                'description' => 'Your registered eSewa mobile number.',
                'required'    => true,
            ],
            [
                'name'        => 'show_qr',
                'label'       => 'Show QR Code',
                'type'        => 'checkbox',
                'description' => 'Display a scannable QR code on the payment page.',
                'required'    => false,
            ],
            [
                'name'        => 'order_prefix',
                'label'       => 'Order ID Prefix (Optional)',
                'type'        => 'text',
                'placeholder' => 'e.g. INV-',
                'description' => 'Prefix added before the invoice ID in payment remarks.',
                'required'    => false,
            ],
            [
                'name'        => 'payment_confirmation_eta',
                'label'       => 'Confirmation ETA (Optional)',
                'type'        => 'text',
                'placeholder' => 'e.g. 24 hours',
                'description' => 'Estimated review time shown to customers.',
                'required'    => false,
            ],
            [
                'name'        => 'allow_foreign_currency',
                'label'       => 'Allow Foreign Currency (treat as NPR equivalent)',
                'type'        => 'checkbox',
                'description' => 'Accept non-NPR invoices (amount treated as NPR).',
                'required'    => false,
            ],
            [
                'name'        => 'min_amount',
                'label'       => 'Minimum Payable Amount (NPR, Optional)',
                'type'        => 'text',
                'placeholder' => 'e.g. 10',
                'description' => 'Hide gateway if invoice total is below this amount.',
                'required'    => false,
            ],
            [
                'name'        => 'max_amount',
                'label'       => 'Maximum Payable Amount (NPR, Optional)',
                'type'        => 'text',
                'placeholder' => 'e.g. 100000',
                'description' => 'Hide gateway if invoice total exceeds this amount.',
                'required'    => false,
            ],
        ];
    }

    /**
     * Returns the payment page URL (MMP-style redirect pattern).
     * The actual rendering is handled by EsewaPaymentController.
     */
    public function pay(Invoice $invoice, $total)
    {
        return route('extensions.gateways.esewa.pay', ['invoiceId' => $invoice->id]);
    }

    /**
     * Hide gateway at checkout for non-NPR or out-of-range invoices.
     */
    public function canUseGateway($total, $currency, $type, $items = []): bool
    {
        // Currency lock
        if ($currency !== 'NPR' && !$this->config('allow_foreign_currency')) {
            return false;
        }

        // Min amount
        $min = (float) ($this->config('min_amount') ?? 0);
        if ($min > 0 && (float) $total < $min) {
            return false;
        }

        // Max amount
        $max = (float) ($this->config('max_amount') ?? 0);
        if ($max > 0 && (float) $total > $max) {
            return false;
        }

        return true;
    }
}
