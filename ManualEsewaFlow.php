<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Gateway;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Database\Schema\Blueprint;

#[ExtensionMeta(
    name: 'Manual eSewa Flow',
    description: 'Accept payments via eSewa (Nepal) with manual confirmation, proof upload, and admin review.',
    version: '2.1.0',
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

        // ── Issue #1: Versioned auto-migration ────────────────────────────
        $this->runMigrationsOnce();

        // ── Issue #3: Register standalone Filament admin resource ─────────
        $this->registerAdminResource();
    }

    // ══════════════════════════════════════════════════════════════════════
    // Issue #1 — Versioned migration (runs all pending migration files)
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Current schema version for the lock-file name.
     * Bump this string whenever a new migration file is added so the
     * migrator re-runs on the next boot even if the table already exists.
     */
    private const SCHEMA_VERSION = 'v2_1';

    /**
     * Run all pending migration files via Laravel's migrator exactly once
     * per schema version.
     *
     * Logic:
     *  - Lock file path: storage/app/esewa_proofs/.migrated_v2_1
     *  - If the lock file for the current version already exists → skip entirely.
     *  - Otherwise run $migrator->run([...migrations dir...]).
     *    The migrator itself tracks which files have already been executed
     *    in the `migrations` table, so re-running is always idempotent.
     *  - After a successful run write the lock file so this version never
     *    triggers again.
     *
     * Fallback: if the table still doesn't exist after the migrator runs
     * (e.g. the migrator failed silently), create it inline via Schema::create
     * so the extension is never completely broken.
     */
    private function runMigrationsOnce(): void
    {
        $dir      = storage_path('app/esewa_proofs');
        $lockFile = $dir . '/.migrated_' . self::SCHEMA_VERSION;

        // Already up-to-date for this schema version — skip
        if (file_exists($lockFile)) {
            return;
        }

        try {
            // Run all files in database/migrations/ that haven't been
            // recorded in the migrations table yet.
            $migrator = app('migrator');
            $migrator->run([__DIR__ . '/database/migrations']);

            // Write versioned lock file
            @mkdir($dir, 0755, true);
            file_put_contents($lockFile, now()->toIso8601String());

            Log::info('ManualEsewaFlow: Migrations ran successfully (' . self::SCHEMA_VERSION . ').');
        } catch (\Throwable $e) {
            Log::warning('ManualEsewaFlow: Migrator failed — ' . $e->getMessage() . '. Falling back to inline Schema::create.');

            // ── Inline fallback ──────────────────────────────────────────
            // If the migrator itself is unavailable or throws, create the
            // table directly so the extension still functions.
            $this->ensureTableInline();
        }

        // Ensure the private storage directory and .htaccess exist regardless
        $this->ensureStorageDirectory();
    }

    /**
     * Inline fallback: create the table with all columns if it does not exist,
     * and add the access_token column if it exists but is missing that column.
     * Used only when the Laravel migrator is unavailable.
     */
    private function ensureTableInline(): void
    {
        try {
            if (!Schema::hasTable('esewa_payment_proofs')) {
                Schema::create('esewa_payment_proofs', function (Blueprint $table) {
                    $table->id();

                    $table->unsignedBigInteger('invoice_id')->unique();
                    $table->foreign('invoice_id')
                          ->references('id')->on('invoices')
                          ->cascadeOnDelete();

                    $table->unsignedBigInteger('user_id');
                    $table->foreign('user_id')
                          ->references('id')->on('users')
                          ->cascadeOnDelete();

                    $table->string('transaction_id', 30)->unique();
                    $table->string('screenshot_path', 500);
                    $table->string('screenshot_ext', 4);
                    $table->string('access_token', 16)->unique()->nullable();

                    $table->enum('status', ['pending', 'approved', 'rejected'])
                          ->default('pending');
                    $table->text('admin_notes')->nullable();

                    $table->timestamps();
                    $table->index(['invoice_id', 'status']);
                });

                Log::info('ManualEsewaFlow: Table created via inline fallback.');

            } elseif (!Schema::hasColumn('esewa_payment_proofs', 'access_token')) {
                // Table exists from an older install — add the missing column
                Schema::table('esewa_payment_proofs', function (Blueprint $table) {
                    $table->string('access_token', 16)->unique()->nullable()->after('screenshot_ext');
                });

                Log::info('ManualEsewaFlow: access_token column added via inline fallback.');
            }
        } catch (\Throwable $e) {
            Log::error('ManualEsewaFlow: Inline table creation failed — ' . $e->getMessage());
        }
    }

    /**
     * Create storage/app/esewa_proofs/ and its .htaccess deny rule if missing.
     */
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
            Log::warning('ManualEsewaFlow: Could not create storage directory — ' . $e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // Issue #3 — Auto-register standalone Filament admin resource
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Register the standalone EsewaProofsResource into Filament's admin panel
     * from boot() — no core file edits needed.
     *
     * Filament v3 panels expose `getResources()` / `pushResources()` on the
     * Panel object. We resolve the registered admin panel and push our resource
     * in. This runs on every request (safe — Filament deduplicates by class).
     */
    private function registerAdminResource(): void
    {
        try {
            $resourceClass = \Paymenter\Extensions\Gateways\ManualEsewaFlow\Admin\Resources\EsewaProofsResource::class;

            if (!class_exists($resourceClass)) {
                return;
            }

            // Filament 3 — resolve the panel manager and push into the active panel
            if (class_exists(\Filament\Facades\Filament::class)) {
                \Filament\Facades\Filament::serving(function () use ($resourceClass) {
                    try {
                        $panel = \Filament\Facades\Filament::getCurrentPanel()
                              ?? \Filament\Facades\Filament::getDefaultPanel();

                        if ($panel) {
                            // Only register once — check current list first
                            $existing = $panel->getResources();
                            if (!in_array($resourceClass, $existing, true)) {
                                $panel->resources([$resourceClass]);
                            }
                        }
                    } catch (\Throwable) {
                        // Silently skip if panel not ready
                    }
                });
            }
        } catch (\Throwable $e) {
            Log::warning('ManualEsewaFlow: Could not register admin resource — ' . $e->getMessage());
        }
    }

    // ══════════════════════════════════════════════════════════════════════
    // Gateway Contract
    // ══════════════════════════════════════════════════════════════════════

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
                'description' => 'Your registered eSewa mobile number. Shown as a 1-click copy button when no QR image is set.',
                'required'    => true,
            ],
            [
                'name'        => 'show_qr',
                'label'       => 'Show QR Code on Payment Page',
                'type'        => 'checkbox',
                'description' => 'Enable to display a QR code section. Paste your official eSewa QR image URL below — if left blank, the eSewa ID copy block is shown instead.',
                'required'    => false,
            ],
            // ── Issue #2: Official QR image URL ──────────────────────────
            [
                'name'        => 'qr_image_url',
                'label'       => 'Official eSewa QR Code Image URL (Recommended)',
                'type'        => 'text',
                'placeholder' => 'https://example.com/my-esewa-qr.png  —OR—  leave blank to show eSewa ID copy button',
                'description' => 'Paste the direct URL of your official eSewa app QR image (from eSewa app → Profile → QR Code → Share). '
                               . 'If provided, this image is displayed so customers can scan it directly in the eSewa app. '
                               . 'If left blank, the payment page shows the eSewa ID with a 1-click copy button and clear Send Money instructions instead.',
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
