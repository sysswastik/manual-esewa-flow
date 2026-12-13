<?php

namespace Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers;

use Illuminate\Routing\Controller;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Models\EsewaPaymentProof;

class EsewaAdminProofsController extends Controller
{
    public function index()
    {
        if (!auth()->check() || !auth()->user()->hasPermission('*')) {
            abort(403);
        }

        $proofs = EsewaPaymentProof::with(['invoice', 'user'])
            ->orderByDesc('created_at')
            ->paginate(25);

        return redirect(route('filament.admin.resources.esewa-proofs.index'));
    }
}
