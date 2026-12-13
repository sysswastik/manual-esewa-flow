<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\ManualEsewaFlow;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Models\EsewaPaymentProof;

/**
 * ManualEsewaFlow — Payment page controller.
 *
 * FILE UPLOAD SECURITY PIPELINE (submit method):
 *
 *  1. Laravel validation  — MIME, extension whitelist, size 5KB–3MB
 *  2. PHP size double-check — getSize() against hard byte limit
 *  3. Filename safety       — no dangerous extensions, no double-dots
 *  4. Magic-byte inspection — finfo_file() on raw temp bytes (never trust client MIME)
 *  5. Dimension check       — getimagesize() + min 100×100, max 4096×4096 (decompression bomb block)
 *  6. Full pixel re-encode  — blank canvas + imagecopyresampled() + re-output
 *                             → destroys ALL EXIF, appended code, polyglot payloads
 *  7. Private storage       — UUID filename, storage/app/esewa_proofs/ (non-public)
 *  8. .htaccess deny rule   — written once to block execution inside that directory
 *
 * PAYMENT BYPASS GUARANTEE:
 *  ExtensionHelper::addPayment() is NEVER called in this file.
 *  Only manual admin action can mark an invoice paid.
 */
class EsewaPaymentController extends Controller
{
    // Hard limits (bytes)
    private const MAX_BYTES = 3_145_728; // 3 MB
    private const MIN_BYTES = 5_120;     // 5 KB

    // Allowed image dimensions
    private const MIN_DIM = 100;
    private const MAX_DIM = 4096;

    // Allowed MIME types from finfo
    private const ALLOWED_FINFO_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    // ── GET ─────────────────────────────────────────────────────────────────

    public function show(int $invoiceId)
    {
        [$invoice, , $redirect] = $this->resolveInvoice($invoiceId);
        if ($redirect) return $redirect;

        $proof = EsewaPaymentProof::where('invoice_id', $invoice->id)->first();
        $total = $invoice->remaining;

        $cfg = $this->loadConfig();

        $orderId    = ltrim((string) ($cfg['order_prefix'] ?? ''), '') . $invoice->id;
        $esewaId    = (string) ($cfg['esewa_id']           ?? '');
        $merchant   = (string) ($cfg['merchant_name']      ?? '');
        $showQr     = (bool)   ($cfg['show_qr']            ?? false);
        $qrImageUrl = trim((string) ($cfg['qr_image_url']  ?? ''));
        $eta        = (string) ($cfg['payment_confirmation_eta'] ?? '');

        $deepLink = 'esewa://pay?' . http_build_query([
            'receiver' => $esewaId,
            'amount'   => number_format($total, 2, '.', ''),
            'remarks'  => $orderId,
        ]);

        if (!str_starts_with($deepLink, 'esewa://')) {
            $deepLink = '#';
        }

        Log::info('ManualEsewaFlow: Payment page viewed', [
            'invoice_id' => $invoice->id,
            'user_id'    => auth()->id(),
        ]);

        return response()
            ->view('gateways.esewa::pay', [
                'invoice'    => $invoice,
                'total'      => $total,
                'orderId'    => e($orderId),
                'esewaId'    => e($esewaId),
                'merchant'   => e($merchant),
                // Issue #2: show_qr toggle + qr_image_url replaces auto-generated QR
                'showQr'     => $showQr,
                'qrImageUrl' => ($showQr && $qrImageUrl !== '') ? e($qrImageUrl) : null,
                'deepLink'   => $deepLink,
                'eta'        => e($eta),
                'returnUrl'  => route('invoices.show', ['invoice' => $invoice->id]),
                'proof'      => $proof,
                'submitUrl'  => route('extensions.gateways.esewa.submit', ['invoiceId' => $invoice->id]),
                // Pass limits to JS
                'maxBytes'   => self::MAX_BYTES,
                'minBytes'   => self::MIN_BYTES,
                'maxDim'     => self::MAX_DIM,
                'minDim'     => self::MIN_DIM,
            ])
            ->withHeaders($this->securityHeaders());
    }

    // ── POST ────────────────────────────────────────────────────────────────

    public function submit(Request $request, int $invoiceId)
    {
        [$invoice, , $redirect] = $this->resolveInvoice($invoiceId);
        if ($redirect) return $redirect;

        $existingProof = EsewaPaymentProof::where('invoice_id', $invoice->id)->first();

        if ($existingProof) {
            if ($existingProof->status !== 'rejected') {
                return back()->withErrors(['proof' => 'Payment proof already submitted for this invoice.']);
            }
            $existingProof->delete();
        }

        // ── Step 1: Laravel validation ───────────────────────────────────
        $data = $request->validate([
            'transaction_id' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9\-]{6,30}$/',
                'unique:esewa_payment_proofs,transaction_id',
            ],
            'screenshot' => [
                'required',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpg,jpeg,png,webp',
                'min:5',      // 5 KB minimum — rejects empty/corrupt dummy files
                'max:3072',   // 3 MB maximum
            ],
        ], [
            'transaction_id.regex'   => 'Transaction ID must be 6–30 alphanumeric characters or dashes.',
            'transaction_id.unique'  => 'This Transaction ID has already been submitted.',
            'screenshot.mimetypes'   => 'Only JPG, PNG, or WebP images are accepted.',
            'screenshot.mimes'       => 'Only JPG, PNG, or WebP images are accepted.',
            'screenshot.min'         => 'File is too small or empty (minimum 5 KB).',
            'screenshot.max'         => 'Screenshot must be under 3 MB.',
        ]);

        $file    = $request->file('screenshot');
        $tmpPath = $file->getRealPath();

        // ── Step 2: Hard byte-size double-check ──────────────────────────
        $fileSize = $file->getSize();
        if ($fileSize === false || $fileSize <= 0 || $fileSize < self::MIN_BYTES) {
            return back()->withErrors(['screenshot' => 'File is empty or too small (minimum 5 KB).']);
        }
        if ($fileSize > self::MAX_BYTES) {
            return back()->withErrors(['screenshot' => 'File exceeds the 3 MB size limit.']);
        }

        // ── Step 3: Filename safety ──────────────────────────────────────
        $clientName = $file->getClientOriginalName();
        $filenameError = $this->checkFilename($clientName);
        if ($filenameError) {
            return back()->withErrors(['screenshot' => $filenameError]);
        }

        // ── Step 4: Magic-byte inspection via finfo ───────────────────────
        // Never trust $file->getClientMimeType() — it reads the filename only.
        // finfo_file() reads the actual binary content of the temp file.
        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = finfo_file($finfo, $tmpPath);
        finfo_close($finfo);

        if (!in_array($realMime, self::ALLOWED_FINFO_MIMES, true)) {
            Log::warning('ManualEsewaFlow: Magic-byte MIME mismatch', [
                'claimed_mime' => $file->getClientMimeType(),
                'real_mime'    => $realMime,
                'invoice_id'   => $invoice->id,
                'user_id'      => auth()->id(),
            ]);
            return back()->withErrors(['screenshot' => 'File content does not match an allowed image type.']);
        }

        // ── Step 5: Image header + dimension check ───────────────────────
        $imgInfo = @getimagesize($tmpPath);

        if (!$imgInfo) {
            return back()->withErrors(['screenshot' => 'File could not be parsed as an image.']);
        }

        $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
        if (!in_array($imgInfo[2], $allowedTypes, true)) {
            return back()->withErrors(['screenshot' => 'Only JPEG, PNG, and WebP images are accepted.']);
        }

        $width  = (int) $imgInfo[0];
        $height = (int) $imgInfo[1];

        if ($width < self::MIN_DIM || $height < self::MIN_DIM) {
            return back()->withErrors(['screenshot' => 'Image is too small (minimum 100×100 pixels).']);
        }

        if ($width > self::MAX_DIM || $height > self::MAX_DIM) {
            return back()->withErrors(['screenshot' => 'Image dimensions are too large (maximum 4096×4096 pixels). This may be a decompression bomb.']);
        }

        // ── Step 6: Full pixel re-encode — destroy all payloads ──────────
        // Create blank canvas + copy only pixel data via imagecopyresampled.
        // This strips ALL EXIF, ICC profiles, appended PHP/JS code,
        // polyglot payloads, and any embedded malware.
        [$cleanData, $safeExt] = $this->fullPixelReencode($tmpPath, $imgInfo[2], $width, $height);

        if ($cleanData === null) {
            return back()->withErrors(['screenshot' => 'Image could not be processed. Please try another file.']);
        }

        // ── Step 7: Store in private directory with UUID filename ─────────
        $filename    = Str::uuid() . '.' . $safeExt;
        $storagePath = 'esewa_proofs/' . $filename;

        Storage::disk('local')->put($storagePath, $cleanData);

        // ── Step 8: Write .htaccess deny rule (once) ─────────────────────
        $this->ensureHtaccess();

        // ── Step 9: DB transaction with race-condition lock ───────────────
        try {
            DB::transaction(function () use ($invoice, $data, $storagePath, $safeExt) {
                Invoice::where('id', $invoice->id)->lockForUpdate()->firstOrFail();

                $existing = EsewaPaymentProof::where('invoice_id', $invoice->id)->first();
                if ($existing) {
                    if ($existing->status !== 'rejected') {
                        throw new \RuntimeException('concurrent_submission');
                    }
                    $existing->delete();
                }

                $normalisedTxnId = strtoupper(trim($data['transaction_id']));

                if (EsewaPaymentProof::whereRaw('UPPER(transaction_id) = ?', [$normalisedTxnId])->exists()) {
                    throw new \RuntimeException('duplicate_txn_id');
                }

                EsewaPaymentProof::create([
                    'invoice_id'      => $invoice->id,
                    'user_id'         => auth()->id(),
                    'transaction_id'  => $normalisedTxnId,
                    'screenshot_path' => $storagePath,
                    'screenshot_ext'  => $safeExt,
                    'status'          => 'pending',
                ]);

                // Auto-append a system note to the invoice via AdjustmentNote
                // so the admin can see proof details right on the Invoice edit page.
                try {
                    $adminProofUrl = route('extensions.gateways.esewa.admin.proofs');
                    $invoice->adjustmentNotes()->create([
                        'type'        => \App\Enums\AdjustmentNoteType::Credit,
                        'amount'      => 0,
                        'status'      => \App\Enums\AdjustmentNoteStatus::Pending,
                        'description' => '[eSewa Proof Submitted] Transaction ID: ' . $normalisedTxnId
                                       . ' | View proofs: ' . $adminProofUrl,
                    ]);
                } catch (\Throwable) {
                }
            });
        } catch (\RuntimeException $e) {
            Storage::disk('local')->delete($storagePath);

            if ($e->getMessage() === 'duplicate_txn_id') {
                return back()->withErrors(['transaction_id' => 'This Transaction ID has already been used on another invoice.']);
            }

            return back()->withErrors(['proof' => 'Submission conflict. Please try again.']);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storagePath);
            Log::error('ManualEsewaFlow: Proof submission failed', [
                'error'      => $e->getMessage(),
                'invoice_id' => $invoice->id,
            ]);

            return back()->withErrors(['proof' => 'Submission failed. Please try again or contact support.']);
        }

        Log::info('ManualEsewaFlow: Proof submitted successfully', [
            'invoice_id' => $invoice->id,
            'user_id'    => auth()->id(),
        ]);

        return redirect()
            ->route('extensions.gateways.esewa.pay', ['invoiceId' => $invoice->id])
            ->with('proof_submitted', true);
    }

    // ══════════════════════════════════════════════════════════════════════
    // Private helpers
    // ══════════════════════════════════════════════════════════════════════

    /**
     * Resolve invoice, check ownership and status.
     * Returns [$invoice, $gateway, $redirect|null]
     */
    private function resolveInvoice(int $invoiceId): array
    {
        $invoice = Invoice::find($invoiceId);

        if (!$invoice) {
            abort(404);
        }

        if ($invoice->user_id !== auth()->id()) {
            abort(403);
        }

        if (!in_array($invoice->status, [Invoice::STATUS_PENDING], true)) {
            return [null, null, redirect()
                ->route('invoices.show', ['invoice' => $invoice->id])
                ->with('error', 'This invoice is no longer available for payment.')];
        }

        $cfg     = $this->loadConfig();
        $esewaId = (string) ($cfg['esewa_id']     ?? '');
        $merchant= (string) ($cfg['merchant_name'] ?? '');

        if (empty($esewaId) || empty($merchant)) {
            return [null, null, redirect()
                ->route('invoices.show', ['invoice' => $invoice->id])
                ->with('error', 'eSewa gateway is not configured. Please contact support.')];
        }

        return [$invoice, null, null];
    }

    /**
     * Load gateway settings from DB.
     */
    private function loadConfig(): array
    {
        $model = \App\Models\Gateway::where('extension', 'ManualEsewaFlow')->first();
        return $model ? $model->settings->pluck('value', 'key')->toArray() : [];
    }

    /**
     * Validate filename for dangerous extensions and double-extension attacks.
     * Returns an error string, or null if safe.
     */
    private function checkFilename(string $name): ?string
    {
        $lower = strtolower($name);

        // Blocked extensions — anywhere in the name catches double-extension attacks
        $blocked = [
            '.php', '.php3', '.php4', '.php5', '.php7', '.phtml', '.phar',
            '.html', '.htm', '.xhtml',
            '.svg', '.svgz',
            '.js', '.mjs', '.ts',
            '.sh', '.bash', '.zsh',
            '.exe', '.dll', '.bat', '.cmd', '.com', '.vbs',
            '.xml', '.xsl',
            '.pdf', '.zip', '.tar', '.gz', '.rar', '.7z',
        ];

        foreach ($blocked as $ext) {
            if (str_contains($lower, $ext)) {
                return 'Disallowed file type. Only JPG, PNG, and WebP are accepted.';
            }
        }

        // No double-extension (e.g. image.jpg.php already caught above,
        // but also reject anything like file.jpg.jpg or file.a.b)
        $parts = explode('.', $name);
        if (count($parts) > 2) {
            return 'Filenames with multiple extensions are not allowed.';
        }

        // Filename must not be empty before the dot
        if (empty(trim($parts[0]))) {
            return 'Invalid filename.';
        }

        return null;
    }

    /**
     * Full pixel re-encode using GD.
     *
     * Creates a brand-new blank true-colour canvas and copies ONLY the pixel
     * data from the source via imagecopyresampled(). The original temp file
     * is never written to disk — this output is a 100% clean image with:
     *   - No EXIF metadata
     *   - No ICC/XMP profiles
     *   - No appended PHP, JavaScript, or shell code
     *   - No polyglot payload (the GIF89a trick, ZIP headers, etc.)
     *
     * @return array{string|null, string|null}  [$binaryData, $extension]
     */
    private function fullPixelReencode(string $tmpPath, int $imageType, int $width, int $height): array
    {
        try {
            // Decode source image to GD resource
            $src = match ($imageType) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
                IMAGETYPE_PNG  => @imagecreatefrompng($tmpPath),
                IMAGETYPE_WEBP => @imagecreatefromwebp($tmpPath),
                default        => false,
            };

            if (!$src) {
                return [null, null];
            }

            // Create a fresh blank canvas — this is what we actually save
            $canvas = imagecreatetruecolor($width, $height);

            if (!$canvas) {
                imagedestroy($src);
                return [null, null];
            }

            // PNG: preserve transparency
            if ($imageType === IMAGETYPE_PNG) {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
                imagefill($canvas, 0, 0, $transparent);
            }

            // Copy ONLY pixels — no metadata, no headers, no extra data
            $ok = imagecopyresampled(
                $canvas, $src,
                0, 0, 0, 0,
                $width, $height, $width, $height
            );

            imagedestroy($src);

            if (!$ok) {
                imagedestroy($canvas);
                return [null, null];
            }

            // Re-encode to binary string
            ob_start();
            $encoded = match ($imageType) {
                IMAGETYPE_JPEG => imagejpeg($canvas, null, 90),
                IMAGETYPE_PNG  => imagepng($canvas, null, 6),
                IMAGETYPE_WEBP => imagewebp($canvas, null, 85),
            };
            $data = ob_get_clean();
            imagedestroy($canvas);

            if (!$encoded || empty($data)) {
                return [null, null];
            }

            $ext = match ($imageType) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_PNG  => 'png',
                IMAGETYPE_WEBP => 'webp',
            };

            return [$data, $ext];

        } catch (\Throwable $e) {
            Log::warning('ManualEsewaFlow: Re-encode failed', ['error' => $e->getMessage()]);
            return [null, null];
        }
    }

    /**
     * Write an .htaccess file into the proofs directory that denies
     * all execution and direct HTTP access to files in that folder.
     * Written once — subsequent calls are no-ops.
     */
    private function ensureHtaccess(): void
    {
        $htaccessPath = 'esewa_proofs/.htaccess';

        if (Storage::disk('local')->exists($htaccessPath)) {
            return;
        }

        $rules = <<<'HTACCESS'
# ManualEsewaFlow — deny all direct access and script execution
<FilesMatch ".*">
    Order allow,deny
    Deny from all
</FilesMatch>

# Disable PHP execution
php_flag engine off

Options -Indexes -ExecCGI
AddHandler cgi-script .php .php3 .php4 .php5 .phtml .phar .pl .py .sh .cgi
HTACCESS;

        Storage::disk('local')->put($htaccessPath, $rules);
    }

    /**
     * HTTP security headers for the payment page response.
     */
    private function securityHeaders(): array
    {
        return [
            'Cache-Control'          => 'no-store, no-cache, must-revalidate',
            'Pragma'                 => 'no-cache',
            'X-Frame-Options'        => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy'        => 'no-referrer',
        ];
    }
}
