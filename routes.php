<?php

use Illuminate\Support\Facades\Route;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers\EsewaPaymentController;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers\EsewaProofImageController;
use Paymenter\Extensions\Gateways\ManualEsewaFlow\Http\Controllers\EsewaAdminProofsController;

Route::get(
    '/extensions/esewa/pay/{invoiceId}',
    [EsewaPaymentController::class, 'show']
)->middleware(['web', 'auth', 'throttle:20,1'])
 ->name('extensions.gateways.esewa.pay');

Route::post(
    '/extensions/esewa/pay/{invoiceId}/submit',
    [EsewaPaymentController::class, 'submit']
)->middleware(['web', 'auth', 'throttle:5,1'])
 ->name('extensions.gateways.esewa.submit');

Route::get(
    '/extensions/esewa/proof/{token}/image',
    [EsewaProofImageController::class, 'show']
)->middleware(['web', 'auth'])
 ->where('token', '[A-Za-z0-9]{16}')
 ->name('extensions.gateways.esewa.proof.image');

Route::get(
    '/extensions/esewa/admin/proofs',
    [EsewaAdminProofsController::class, 'index']
)->middleware(['web', 'auth'])
 ->name('extensions.gateways.esewa.admin.proofs');
