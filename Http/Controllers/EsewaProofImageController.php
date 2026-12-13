<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Models\EsewaPaymentProof;

/**
 * Serves proof screenshots via a 16-char random token.
 *
 * URL: /extensions/esewa/proof/{token}/image
 *
 * Security:
 *  - Token is 16 random alphanumeric chars — 62^16 ≈ 4.7×10^28 combinations.
 *    Brute-force is computationally impossible.
 *  - Route-level throttle (20/min) makes enumeration attacks infeasible.
 *  - Ownership check: only the invoice owner OR an admin can view.
 *  - File served from private storage (storage/app) — never public.
 */
class EsewaProofImageController extends Controller
{
    public function show(string $token)
    {
        // Token must be exactly 16 alphanumeric chars (enforced by route regex too)
        if (!preg_match('/^[A-Za-z0-9]{16}$/', $token)) {
            abort(404);
        }

        $proof = EsewaPaymentProof::with('invoice')
            ->where('access_token', $token)
            ->first();

        if (!$proof) {
            // Return 404 — not 403 — so attacker can't distinguish "wrong token"
            // from "no such token"
            abort(404);
        }

        $user = auth()->user();

        $isOwner = $proof->invoice && $proof->invoice->user_id === $user->id;
        $isAdmin = $user->hasPermission('admin.invoices.view')
                || $user->hasPermission('*');

        if (!$isOwner && !$isAdmin) {
            // 404 again — don't leak that the resource exists
            abort(404);
        }

        if (!Storage::disk('local')->exists($proof->screenshot_path)) {
            abort(404, 'Screenshot file not found on server.');
        }

        $contents = Storage::disk('local')->get($proof->screenshot_path);

        $mime = match ($proof->screenshot_ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png'         => 'image/png',
            'webp'        => 'image/webp',
            default       => 'application/octet-stream',
        };

        return response($contents, 200)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'inline; filename="esewa-proof.' . $proof->screenshot_ext . '"')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'private, no-store, no-cache')
            ->header('Pragma', 'no-cache');
    }
}
