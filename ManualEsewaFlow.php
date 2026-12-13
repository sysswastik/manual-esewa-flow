<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Gateway;
use App\Models\Invoice;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;

#[ExtensionMeta(
    name: 'Manual eSewa Flow',
    description: 'Accept eSewa payments manually with proof upload and admin review.',
    version: '2.2.0',
    author: 'SysSwastik — Ditrey Development',
    url: 'https://github.com/SysSwastik/manual-esewa-flow',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA0OCA0OCI+PGNpcmNsZSBjeD0iMjQiIGN5PSIyNCIgcj0iMjQiIGZpbGw9IiM2MEM2MzUiLz48dGV4dCB4PSI1MCUiIHk9IjU1JSIgZG9taW5hbnQtYmFzZWxpbmU9Im1pZGRsZSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZm9udC1mYW1pbHk9IkFyaWFsLHNhbnMtc2VyaWYiIGZvbnQtc2l6ZT0iMTgiIGZvbnQtd2VpZ2h0PSJib2xkIiBmaWxsPSIjZmZmIj5lUzwvdGV4dD48L3N2Zz4=',
    extensionId: 'manual-esewa-flow',
)]
class ManualEsewaFlow extends Gateway
{
    private const SCHEMA_VERSION = 'v2_2';

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
        View::addNamespace('gateways.esewa', __DIR__ . '/resources/views');
        $this->runMigrationsOnce();
    }

    private function runMigrationsOnce(): void
    {
        $dir      = storage_path('app/esewa_proofs');
        $lockFile = $dir . '/.migrated_' . self::SCHEMA_VERSION;

        if (file_exists($lockFile)) {
            return;
        }

        try {
            $migrator = app('migrator');
            $migrator->run([__DIR__ . '/database/migrations']);

            @mkdir($dir, 0755, true);
            file_put_contents($lockFile, now()->toIso8601String());
        } catch (\Throwable $e) {
            Log::warning('ManualEsewaFlow: Migrator failed — ' . $e->getMessage());
            $this->ensureTableInline();
        }

        $this->ensureStorageDirectory();
    }

    private function ensureTableInline(): void
    {
        try {
            if (!Schema::hasTable('esewa_payment_proofs')) {
                Schema::create('esewa_payment_proofs', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('invoice_id')->unique();
                    $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
                    $table->unsignedBigInteger('user_id');
                    $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
                    $table->string('transaction_id', 30)->unique();
                    $table->string('screenshot_path', 500);
                    $table->string('screenshot_ext', 4);
                    $table->string('access_token', 16)->unique()->nullable();
                    $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                    $table->text('admin_notes')->nullable();
                    $table->timestamps();
                    $table->index(['invoice_id', 'status']);
                });
            } elseif (!Schema::hasColumn('esewa_payment_proofs', 'access_token')) {
                Schema::table('esewa_payment_proofs', function (Blueprint $table) {
                    $table->string('access_token', 16)->unique()->nullable()->after('screenshot_ext');
                });
            }
        } catch (\Throwable $e) {
            Log::error('ManualEsewaFlow: Inline table creation failed — ' . $e->getMessage());
        }
    }

    private function ensureStorageDirectory(): void
    {
        try {
            $dir = storage_path('app/esewa_proofs');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $htaccess = $dir . '/.htaccess';
            if (!file_exists($htaccess)) {
                file_put_contents($htaccess, "Order Deny,Allow\nDeny from all\n");
            }
        } catch (\Throwable $e) {
            Log::warning('ManualEsewaFlow: Storage directory error — ' . $e->getMessage());
        }
    }

    public function getConfig($values = []): array
    {
        return [
            [
                'name'        => 'merchant_name',
                'label'       => 'Merchant Name',
                'type'        => 'text',
                'description' => 'Name of the eSewa account holder shown to customers.',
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
                'label'       => 'Show QR Code on Payment Page',
                'type'        => 'checkbox',
                'description' => 'Enable the QR section. Paste your official eSewa QR image URL below — if left blank, the eSewa ID copy block is shown instead.',
                'required'    => false,
            ],
            [
                'name'        => 'qr_image_url',
                'label'       => 'Official eSewa QR Code Image URL',
                'type'        => 'text',
                'placeholder' => 'https://example.com/my-esewa-qr.png',
                'description' => 'Paste the direct URL of your official eSewa QR image (eSewa app → Profile → QR Code → Share). If blank, the eSewa ID copy block is shown.',
                'required'    => false,
            ],
            [
                'name'        => 'order_prefix',
                'label'       => 'Order ID Prefix',
                'type'        => 'text',
                'placeholder' => 'e.g. INV-',
                'description' => 'Prefix added before the invoice ID in payment remarks.',
                'required'    => false,
            ],
            [
                'name'        => 'payment_confirmation_eta',
                'label'       => 'Confirmation ETA',
                'type'        => 'text',
                'placeholder' => 'e.g. 24 hours',
                'description' => 'Estimated review time shown to customers.',
                'required'    => false,
            ],
            [
                'name'        => 'allow_foreign_currency',
                'label'       => 'Allow Foreign Currency',
                'type'        => 'checkbox',
                'description' => 'Accept non-NPR invoices (amount treated as NPR equivalent).',
                'required'    => false,
            ],
            [
                'name'        => 'min_amount',
                'label'       => 'Minimum Payable Amount (NPR)',
                'type'        => 'text',
                'placeholder' => 'e.g. 10',
                'description' => 'Hide gateway if invoice total is below this amount.',
                'required'    => false,
            ],
            [
                'name'        => 'max_amount',
                'label'       => 'Maximum Payable Amount (NPR)',
                'type'        => 'text',
                'placeholder' => 'e.g. 100000',
                'description' => 'Hide gateway if invoice total exceeds this amount.',
                'required'    => false,
            ],
        ];
    }

    public function pay(Invoice $invoice, $total)
    {
        return route('extensions.gateways.esewa.pay', ['invoiceId' => $invoice->id]);
    }

    public function canUseGateway($total, $currency, $type, $items = []): bool
    {
        if ($currency !== 'NPR' && !$this->config('allow_foreign_currency')) {
            return false;
        }

        $min = (float) ($this->config('min_amount') ?? 0);
        if ($min > 0 && (float) $total < $min) {
            return false;
        }

        $max = (float) ($this->config('max_amount') ?? 0);
        if ($max > 0 && (float) $total > $max) {
            return false;
        }

        return true;
    }
}
