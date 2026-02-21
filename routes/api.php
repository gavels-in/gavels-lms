<?php

use App\Http\Controllers\RazorpayWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/razorpay/webhook', [RazorpayWebhookController::class, 'handle'])->name('razorpay.webhook');
Route::post('/webhook/razorpay', [RazorpayWebhookController::class, 'handle'])->name('razorpay.webhook.alias');
