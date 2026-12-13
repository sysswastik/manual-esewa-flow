<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow\Models;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EsewaPaymentProof extends Model
{
    protected $table = 'esewa_payment_proofs';

    protected $fillable = [
        'invoice_id',
        'user_id',
        'transaction_id',
        'screenshot_path',
        'screenshot_ext',
        'access_token',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Auto-generate a 16-char random access token on creation
     * if one is not already set.
     */
    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->access_token)) {
                do {
                    $token = Str::random(16);
                } while (self::where('access_token', $token)->exists());

                $model->access_token = $token;
            }
        });
    }

    // ── Relationships ───────────────────────────────────────────────────────

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    public function imageUrl(): string
    {
        return route('extensions.gateways.esewa.proof.image', [
            'token' => $this->access_token,
        ]);
    }

    public function isPending(): bool  { return $this->status === 'pending'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
    public function isRejected(): bool { return $this->status === 'rejected'; }
}
