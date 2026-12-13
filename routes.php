<?php

use Illuminate\Support\Facades\Route;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers\EsewaPaymentController;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers\EsewaProofImageController;

// GET — payment page
Route::get(
    '/extensions/esewa/pay/{invoiceId}',
    [EsewaPaymentController::class, 'show']
)->middleware(['web', 'auth', 'throttle:20,1'])
 ->name('extensions.gateways.esewa.pay');

// POST — proof submission (5 req/min)
Route::post(
    '/extensions/esewa/pay/{invoiceId}/submit',
    [EsewaPaymentController::class, 'submit']
)->middleware(['web', 'auth', 'throttle:5,1'])
 ->name('extensions.gateways.esewa.submit');

// GET — serve proof image via 16-char token (auth + ownership inside controller)
// URL looks like: /extensions/esewa/proof/aB3kX9mNpQrZ1yWv/image
// No sequential ID — cannot be guessed or enumerated
Route::get(
    '/extensions/esewa/proof/{token}/image',
    [EsewaProofImageController::class, 'show']
)->middleware(['web', 'auth'])
 ->where('token', '[A-Za-z0-9]{16}')   // strict: exactly 16 alphanumeric chars
 ->name('extensions.gateways.esewa.proof.image');
