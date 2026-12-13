<!DOCTYPE html>
<html lang="en" id="html-root">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Pay via eSewa — {{ $orderId }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: { colors: { esewa: '#60C635', 'esewa-d': '#4aaa23' } } }
        };
    </script>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .eg  { color: #60C635; }
        .eb  { background: #60C635; }
        .eb:hover { background: #4aaa23; }
        html { transition: background .2s; }
        .dv  { border-top: 1px solid; }
        .dark .dv { border-color: #1f2937; }
        .ldv { border-color: #e5e7eb; }
        @keyframes cp { 0%,100%{transform:scale(1)} 40%{transform:scale(1.12)} }
        .cp-anim { animation: cp .18s ease forwards; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner { animation: spin .7s linear infinite; }
    </style>
</head>

<body class="min-h-screen bg-gray-100 dark:bg-[#0d0d0d] text-gray-900 dark:text-gray-100
             flex items-start justify-center py-10 px-4">
<div class="w-full max-w-[460px]">

{{-- ── Top bar ──────────────────────────────────────────────────────────── --}}
<div class="flex items-center justify-between mb-6">
    <div>
        <span class="text-[10px] font-semibold tracking-[.15em] uppercase text-gray-400 dark:text-gray-500">
            Invoice Payment
        </span>
        <h1 class="text-xl font-bold leading-none mt-0.5 text-gray-900 dark:text-white">
            #{{ $orderId }}
        </h1>
    </div>
    <button onclick="toggleTheme()" title="Toggle theme"
            class="w-9 h-9 rounded-full border flex items-center justify-center
                   bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700
                   text-gray-500 dark:text-gray-400 hover:border-gray-400 shadow-sm transition-colors">
        <svg id="icon-sun" class="hidden w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.22 4.22l1.42 1.42m12.72 12.72 1.42 1.42M2 12h2m16 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>
        </svg>
        <svg id="icon-moon" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
        </svg>
    </button>
</div>

{{-- ── Main card ────────────────────────────────────────────────────────── --}}
<div class="rounded-2xl overflow-hidden shadow-lg bg-white dark:bg-[#141414] border border-gray-200 dark:border-gray-800">

    {{-- Card header --}}
    <div class="flex items-center justify-between px-6 pt-5 pb-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl eb flex items-center justify-center shadow-sm flex-shrink-0">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 2a9 9 0 1 0 0 18A9 9 0 0 0 12 2z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h8M12 8v8"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white leading-tight">Pay via eSewa</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Nepal's digital wallet</p>
            </div>
        </div>
        <div class="text-right">
            <p class="text-[11px] text-gray-400 dark:text-gray-500 uppercase tracking-wide">Amount Due</p>
            <p class="text-[22px] font-bold leading-tight eg">{{ $invoice->currency_code }}&nbsp;{{ number_format($total, 2) }}</p>
        </div>
    </div>

    <div class="dv ldv dark:border-gray-800 mx-6"></div>

    <div class="px-6 py-5 space-y-4">

        {{-- ── Submission success / pending badge ── --}}
        @if(session('proof_submitted') || ($proof && $proof->isPending()))
        <div class="rounded-xl px-4 py-3.5 flex items-center gap-3
                    bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800/40">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <p class="text-sm font-semibold text-green-700 dark:text-green-400">Verification Pending</p>
                <p class="text-xs text-green-600 dark:text-green-500 mt-0.5">
                    Your payment proof was submitted on {{ $proof?->created_at?->format('d M Y, H:i') ?? now()->format('d M Y, H:i') }}.
                    Staff will verify and confirm within
                    @if($eta) <strong>{{ $eta }}</strong>. @else a short while. @endif
                </p>
            </div>
        </div>
        @endif

        @if($proof && $proof->isApproved())
        <div class="rounded-xl px-4 py-3.5 flex items-center gap-3
                    bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800/40">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <p class="text-sm font-semibold text-green-700 dark:text-green-400">Payment Proof Accepted ✓</p>
        </div>
        @endif

        @if($proof && $proof->isRejected())
        <div class="rounded-xl px-4 py-3.5 flex items-start gap-3
                    bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/40">
            <svg class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <div>
                <p class="text-sm font-semibold text-red-700 dark:text-red-400">Proof Rejected — Please Re-submit</p>
                @if($proof->admin_notes)
                <p class="text-xs text-red-600 dark:text-red-400 mt-0.5">Reason: {{ $proof->admin_notes }}</p>
                @endif
                <p class="text-xs text-red-500 dark:text-red-500 mt-1">Submit a new screenshot and a valid Transaction ID below.</p>
            </div>
        </div>
        @endif

        {{-- ── Highlighted instruction banner ──────────────────────────── --}}
        <div class="rounded-xl px-4 py-3.5 flex items-start gap-3
                    bg-yellow-50 dark:bg-yellow-900/20 border-2 border-yellow-400 dark:border-yellow-600">
            <svg class="w-5 h-5 text-yellow-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm font-semibold text-yellow-800 dark:text-yellow-300 leading-relaxed">
                After completing the eSewa payment, please upload your payment screenshot and Transaction ID below, then wait for staff verification — or contact support with your Invoice ID: <strong>{{ $orderId }}</strong>.
            </p>
        </div>

        {{-- ── QR Code (Issue #2 fix) ───────────────────────────────────── --}}
        {{--
            Admin controls:
              show_qr checkbox  → enables the QR section at all
              qr_image_url text → if set, shows the official eSewa QR image;
                                  if empty, shows the eSewa ID copy block

            If show_qr is unchecked → entire block hidden.
            If show_qr + qr_image_url → official image with onerror fallback.
            If show_qr + no url → prominent eSewa ID / Send Money block.

            Note: custom JSON QR payloads throw "Unsupported QR" in the eSewa
            app for personal accounts — only the official app-generated image works.
        --}}
        @if($showQr)
            @if($qrImageUrl)
            <div class="rounded-xl px-4 py-4 bg-gray-50 dark:bg-[#1a1a1a] border border-gray-200 dark:border-gray-700/60 flex flex-col items-center gap-3">
                <p class="self-start text-[11px] font-medium uppercase tracking-widest text-gray-400 dark:text-gray-500 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/><path stroke-linecap="round" d="M14 14h3v3m0 4h4v-4m-4 0h4"/>
                    </svg>
                    Scan QR Code
                </p>
                <div id="qr-wrap" class="p-3 bg-white rounded-xl shadow-sm border border-gray-100">
                    <img src="{{ $qrImageUrl }}"
                         alt="eSewa QR Code"
                         class="block rounded max-w-[220px] max-h-[220px] object-contain"
                         onload="document.getElementById('qr-err').style.display='none'"
                         onerror="
                            document.getElementById('qr-wrap').style.display='none';
                            document.getElementById('qr-err').style.display='block';
                         " />
                </div>
                {{-- Fallback shown if QR image fails to load --}}
                <div id="qr-err" style="display:none"
                     class="rounded-lg px-4 py-3 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/40 text-xs text-red-700 dark:text-red-400 text-center w-full">
                    QR image could not be loaded. Please use the eSewa ID below to pay via
                    <strong>Send Money</strong>.
                </div>
                <p class="text-xs text-center text-gray-400 dark:text-gray-500">
                    Open eSewa → <strong>Scan QR</strong> → verify name &amp; amount → pay.
                </p>
            </div>
            @else
            {{-- No QR image URL — show Send Money copy block ─────────── --}}
            <div class="rounded-xl px-4 py-4 bg-[#f0faf0] dark:bg-[#0d1f0d] border-2 border-[#60C635]/60 dark:border-[#60C635]/30 space-y-3">
                <p class="text-[11px] font-semibold uppercase tracking-widest text-[#4aaa23] dark:text-[#60C635] flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a4 4 0 0 0-8 0v2M5 9h14l1 11H4L5 9z"/>
                    </svg>
                    Send Money via eSewa
                </p>

                {{-- eSewa ID with 1-click copy --}}
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-0.5">eSewa ID</p>
                        <p class="text-[28px] font-bold tracking-tight leading-none text-[#60C635] font-mono select-all">{{ $esewaId }}</p>
                        <p class="text-sm text-gray-600 dark:text-gray-300 mt-1 font-medium">{{ $merchant }}</p>
                    </div>
                    <button onclick="copyId()" id="copy-btn"
                            class="flex-shrink-0 flex flex-col items-center gap-1 px-4 py-3 rounded-xl
                                   bg-[#60C635] hover:bg-[#4aaa23] active:scale-95
                                   text-white font-semibold text-xs transition-all shadow-md select-none">
                        <svg id="copy-icon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2m-6 12h8a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2z"/>
                        </svg>
                        <span id="copy-label">Copy ID</span>
                    </button>
                </div>

                {{-- Amount + Remarks ──────────────────────────────────── --}}
                <div class="grid grid-cols-2 gap-2 pt-1">
                    <div class="rounded-lg bg-white dark:bg-[#141414] border border-gray-200 dark:border-gray-700 px-3 py-2.5">
                        <p class="text-[10px] text-gray-400 uppercase tracking-wide mb-0.5">Exact Amount</p>
                        <p class="text-base font-bold text-gray-900 dark:text-white">
                            {{ $invoice->currency_code }}&nbsp;{{ number_format($total, 2) }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-white dark:bg-[#141414] border border-gray-200 dark:border-gray-700 px-3 py-2.5 relative">
                        <p class="text-[10px] text-gray-400 uppercase tracking-wide mb-0.5">Remarks</p>
                        <p class="text-base font-bold text-[#60C635] font-mono pr-7">{{ $orderId }}</p>
                        <button onclick="copyRemarks()" title="Copy Remarks"
                                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 rounded text-gray-400 hover:text-[#60C635] transition-colors">
                            <svg id="remarks-copy-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2m-6 12h8a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed pt-0.5">
                    Open eSewa → tap <strong>Send Money</strong> → paste the eSewa ID above → enter the exact amount → put <code class="font-mono font-bold text-[#60C635]">{{ $orderId }}</code> in Remarks → pay.
                </p>
            </div>
            @endif
        @endif

        {{-- ── Steps ───────────────────────────────────────────────────── --}}
        <div class="rounded-xl px-4 py-4 bg-gray-50 dark:bg-[#1a1a1a] border border-gray-200 dark:border-gray-700/60">
            <p class="text-[11px] font-medium uppercase tracking-widest text-gray-400 dark:text-gray-500 mb-3 flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/>
                </svg>
                How to Pay
            </p>
            @php
            $steps = [
                'Open the <strong>eSewa app</strong> on your phone.',
                'Tap <strong>Send Money</strong>.',
                'Enter eSewa ID: <span class="font-mono font-bold eg">'. e($esewaId) .'</span>',
                'Enter amount: <strong>'. e($invoice->currency_code) .' '. number_format($total, 2) .'</strong>',
                'Set Remarks: <span class="font-mono font-bold eg">'. e($orderId) .'</span>',
                'Complete the payment.',
                'Upload screenshot &amp; Transaction ID below.',
            ];
            @endphp
            <ol class="space-y-2.5">
                @foreach($steps as $i => $step)
                <li class="flex items-start gap-3">
                    <span class="flex-shrink-0 w-5 h-5 rounded-full eb flex items-center justify-center text-white font-bold mt-0.5" style="font-size:11px">{{ $i+1 }}</span>
                    <span class="text-sm text-gray-700 dark:text-gray-300 leading-snug">{!! $step !!}</span>
                </li>
                @endforeach
            </ol>
        </div>

        {{-- ── Remarks warning ─────────────────────────────────────────── --}}
        <div class="rounded-xl px-4 py-3.5 flex items-start gap-3
                    bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40">
            <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-[1px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            </svg>
            <p class="text-xs text-amber-700 dark:text-amber-400 leading-relaxed">
                Always put <code class="font-mono font-semibold">{{ $orderId }}</code> in the <strong>Remarks</strong> field — this is how we match your payment.
            </p>
        </div>

        {{-- ── Open App button ─────────────────────────────────────────── --}}
        <a href="{{ $deepLink }}" target="_blank" rel="noopener noreferrer"
           class="flex items-center justify-center gap-2.5 w-full py-3.5 rounded-xl font-semibold text-sm text-white eb active:scale-[.98] transition-transform shadow-md select-none">
            <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2z"/>
            </svg>
            Open eSewa App &amp; Pay
            <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4M14 4h6m0 0v6m0-6L10 14"/>
            </svg>
        </a>

        {{-- ════════════════════════════════════════════════════════════
             PROOF UPLOAD FORM
             Hidden if proof already submitted (pending/approved/rejected)
        ════════════════════════════════════════════════════════════ --}}
        @if(!$proof || $proof->isRejected())

        <div class="dv ldv dark:border-gray-800"></div>

        {{-- Validation errors --}}
        @if($errors->any())
        <div class="rounded-xl px-4 py-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/40 space-y-1">
            @foreach($errors->all() as $error)
            <p class="text-xs text-red-700 dark:text-red-400 flex items-start gap-1.5">
                <svg class="w-3.5 h-3.5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                {{ $error }}
            </p>
            @endforeach
        </div>
        @endif

        <form method="POST" action="{{ $submitUrl }}" enctype="multipart/form-data" id="proof-form">
            @csrf

            <div class="space-y-4">
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">Submit Payment Proof</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 -mt-2">
                    Upload your eSewa transaction screenshot and enter the Transaction ID to confirm your payment.
                </p>

                {{-- Transaction ID --}}
                <div>
                    <label for="transaction_id" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                        eSewa Transaction / Reference ID <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="transaction_id"
                           name="transaction_id"
                           value="{{ old('transaction_id') }}"
                           placeholder="e.g. 24R0TXN1234567890"
                           maxlength="30"
                           pattern="[A-Za-z0-9\-]{6,30}"
                           required
                           autocomplete="off"
                           class="w-full bg-white dark:bg-[#1e1e1e] border border-gray-300 dark:border-gray-600
                                  rounded-lg px-3 py-2.5 text-sm text-gray-900 dark:text-white
                                  placeholder-gray-400 dark:placeholder-gray-500
                                  focus:outline-none focus:border-[#60C635] focus:ring-1 focus:ring-[#60C635]
                                  transition-colors @error('transaction_id') border-red-400 dark:border-red-500 @enderror"/>
                    <p class="text-[11px] text-gray-400 mt-1">6–30 characters, letters/numbers/dashes only.</p>
                </div>

                {{-- Screenshot upload --}}
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">
                        Payment Screenshot <span class="text-red-500">*</span>
                    </label>
                    <label for="screenshot"
                           class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed
                                  border-gray-300 dark:border-gray-600 rounded-xl cursor-pointer
                                  bg-gray-50 dark:bg-[#1a1a1a]
                                  hover:border-[#60C635] transition-colors" id="upload-label">
                        <svg class="w-8 h-8 text-gray-400 mb-1.5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Click to upload or drag &amp; drop</span>
                        <span class="text-[11px] text-gray-400 mt-0.5">JPG, PNG, WebP — max 3 MB</span>
                        <input type="file" id="screenshot" name="screenshot"
                               accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                               required class="hidden" onchange="previewFile(this)"/>
                    </label>

                    {{-- Preview --}}
                    <div id="file-preview" class="hidden mt-3 relative">
                        <img id="preview-img" src="" alt="Preview"
                             class="w-full max-h-48 object-contain rounded-xl border border-gray-200 dark:border-gray-700"/>
                        <button type="button" onclick="clearFile()"
                                class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-gray-800/80 flex items-center justify-center text-white hover:bg-red-600 transition-colors text-xs">
                            ✕
                        </button>
                        <p id="file-name" class="text-[11px] text-gray-400 mt-1 text-center truncate"></p>
                    </div>
                </div>

                {{-- Submit --}}
                <button type="submit" id="submit-btn"
                        class="flex items-center justify-center gap-2 w-full py-3 rounded-xl font-semibold text-sm text-white eb active:scale-[.98] transition-all shadow-md">
                    <svg id="submit-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="submit-label">Submit Payment Proof</span>
                </button>

                <p class="text-[11px] text-center text-gray-400 dark:text-gray-500">
                    You can only submit once per invoice. Make sure your screenshot and Transaction ID are correct.
                </p>
            </div>
        </form>

        @else
        {{-- Proof already submitted — show locked state --}}
        <div class="rounded-xl px-4 py-3.5 flex items-start gap-3
                    bg-gray-50 dark:bg-[#1a1a1a] border border-gray-200 dark:border-gray-700/60">
            <svg class="w-4 h-4 text-gray-400 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
            <div>
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-300">Proof already submitted</p>
                <p class="text-[11px] text-gray-400 mt-0.5">Transaction ID: <code class="font-mono">{{ $proof->transaction_id }}</code></p>
                <p class="text-[11px] text-gray-400">Submitted: {{ $proof->created_at?->format('d M Y, H:i') }}</p>
            </div>
        </div>
        @endif

        {{-- ── Info notice ──────────────────────────────────────────────── --}}
        <div class="rounded-xl px-4 py-3.5 flex items-start gap-3
                    bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/40">
            <svg class="w-4 h-4 text-blue-500 flex-shrink-0 mt-[1px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0z"/>
            </svg>
            <p class="text-xs text-blue-700 dark:text-blue-400 leading-relaxed">
                Payments are confirmed <strong>manually</strong> by our staff.
                @if($eta) Estimated time: <strong>{{ $eta }}</strong>. @endif
            </p>
        </div>

    </div>

    {{-- Back link --}}
    <div class="px-6 pb-5">
        <a href="{{ $returnUrl }}"
           class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl text-sm font-medium
                  border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-[#1a1a1a]
                  text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200
                  hover:border-gray-300 dark:hover:border-gray-600 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0 7-7m-7 7h18"/>
            </svg>
            Back to Invoice
        </a>
    </div>

    <div class="dv ldv dark:border-gray-800"></div>
    <p class="py-3 text-center text-[11px] text-gray-400 dark:text-gray-600">
        Powered by <span class="font-semibold eg">Manual eSewa Flow</span> &mdash;
        <a href="https://github.com/SysSwastik" target="_blank" rel="noopener" class="underline hover:text-gray-500 transition-colors">SysSwastik</a>
        / Ditrey Development
    </p>

</div>{{-- /card --}}
</div>{{-- /max-w --}}

<script>
/* ── Theme ── */
(function(){const s=localStorage.getItem('et');const d=s?s==='dark':window.matchMedia('(prefers-color-scheme: dark)').matches;if(d)document.documentElement.classList.add('dark');sync(d)})();
function toggleTheme(){const d=document.documentElement.classList.toggle('dark');localStorage.setItem('et',d?'dark':'light');sync(d)}
function sync(d){document.getElementById('icon-sun').classList.toggle('hidden',!d);document.getElementById('icon-moon').classList.toggle('hidden',d)}

/* ── Copy eSewa ID ── */
function copyId(){
    const id=@js($esewaId),btn=document.getElementById('copy-btn'),lbl=document.getElementById('copy-label'),ico=document.getElementById('copy-icon');
    const done=()=>{
        if(btn) btn.classList.add('cp-anim');
        if(lbl) lbl.textContent='Copied!';
        if(ico) ico.innerHTML='<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>';
        setTimeout(()=>{
            if(btn) btn.classList.remove('cp-anim');
            if(lbl) lbl.textContent='Copy ID';
            if(ico) ico.innerHTML='<path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2m-6 12h8a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2z"/>';
        },2000);
    };
    if(navigator.clipboard){navigator.clipboard.writeText(id).then(done).catch(done)}else done();
}

/* ── Copy Remarks ── */
function copyRemarks(){
    const remarks=@js($orderId),ico=document.getElementById('remarks-copy-icon');
    const done=()=>{
        if(ico) ico.innerHTML='<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>';
        setTimeout(()=>{
            if(ico) ico.innerHTML='<path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2m-6 12h8a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2z"/>';
        },2000);
    };
    if(navigator.clipboard){navigator.clipboard.writeText(remarks).then(done).catch(done)}else done();
}

/* ══════════════════════════════════════════════════════════════════════════
   FILE UPLOAD — CLIENT-SIDE VALIDATION
   Mirrors every server-side rule so users get instant feedback.
   The server ALWAYS re-validates — this is a UX convenience only.
══════════════════════════════════════════════════════════════════════════ */

const UPLOAD_MAX_BYTES = @js($maxBytes);   // 3 MB  = 3,145,728
const UPLOAD_MIN_BYTES = @js($minBytes);   // 5 KB  = 5,120
const UPLOAD_MAX_DIM   = @js($maxDim);     // 4096 px
const UPLOAD_MIN_DIM   = @js($minDim);     // 100 px

// Allowed MIME types (matches server whitelist)
const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

// Dangerous filename patterns — mirrors checkFilename() on server
const BLOCKED_EXTS = [
    '.php','.php3','.php4','.php5','.php7','.phtml','.phar',
    '.html','.htm','.xhtml',
    '.svg','.svgz',
    '.js','.mjs','.ts',
    '.sh','.bash','.exe','.dll','.bat','.cmd',
    '.xml','.pdf','.zip','.tar','.gz','.rar','.7z',
];

/**
 * Show or clear an error message below the upload area.
 */
function setUploadError(msg) {
    let el = document.getElementById('upload-error');
    if (!el) {
        el = document.createElement('p');
        el.id = 'upload-error';
        el.className = 'text-xs text-red-500 mt-1.5 font-medium';
        document.getElementById('upload-label').insertAdjacentElement('afterend', el);
    }
    el.textContent = msg || '';
    el.style.display = msg ? 'block' : 'none';
}

/**
 * Validate file — returns error string or null if OK.
 */
function validateFile(file) {
    if (!file) return 'Please select a file.';

    // 1. MIME type check (browser-reported)
    if (!ALLOWED_MIMES.includes(file.type)) {
        return 'Only JPG, PNG, or WebP images are accepted (detected: ' + (file.type || 'unknown') + ').';
    }

    // 2. Size range
    if (file.size <= 0 || file.size < UPLOAD_MIN_BYTES) {
        return 'File is too small or empty (minimum 5 KB).';
    }
    if (file.size > UPLOAD_MAX_BYTES) {
        const mb = (file.size / 1_048_576).toFixed(2);
        return 'File is too large (' + mb + ' MB). Maximum allowed is 3 MB.';
    }

    // 3. Filename — blocked extensions + double-extension
    const lower = file.name.toLowerCase();
    for (const ext of BLOCKED_EXTS) {
        if (lower.includes(ext)) {
            return 'Disallowed file type. Only JPG, PNG, and WebP are accepted.';
        }
    }
    const parts = file.name.split('.');
    if (parts.length > 2) {
        return 'Filenames with multiple extensions are not allowed.';
    }

    return null; // OK
}

/**
 * Validate image dimensions from pixel data.
 * Returns a Promise that resolves to an error string or null.
 */
function validateDimensions(file) {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            const w = img.naturalWidth, h = img.naturalHeight;
            if (w < UPLOAD_MIN_DIM || h < UPLOAD_MIN_DIM) {
                resolve('Image is too small (minimum ' + UPLOAD_MIN_DIM + '×' + UPLOAD_MIN_DIM + ' px). Got ' + w + '×' + h + '.');
            } else if (w > UPLOAD_MAX_DIM || h > UPLOAD_MAX_DIM) {
                resolve('Image is too large (maximum ' + UPLOAD_MAX_DIM + '×' + UPLOAD_MAX_DIM + ' px). Got ' + w + '×' + h + '.');
            } else {
                resolve(null);
            }
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            resolve('Could not read image dimensions. Please try another file.');
        };
        img.src = url;
    });
}

/**
 * Handle file selection — validate, check dimensions, show preview.
 */
async function previewFile(input) {
    const file = input.files[0];
    setUploadError('');

    if (!file) return;

    // Basic validation
    const basicError = validateFile(file);
    if (basicError) {
        setUploadError(basicError);
        input.value = '';
        clearPreview();
        return;
    }

    // Dimension validation (async — needs to decode pixels)
    const dimError = await validateDimensions(file);
    if (dimError) {
        setUploadError(dimError);
        input.value = '';
        clearPreview();
        return;
    }

    // All checks passed — show preview
    const reader = new FileReader();
    reader.onload = (e) => {
        document.getElementById('preview-img').src = e.target.result;
        document.getElementById('file-name').textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
        document.getElementById('file-preview').classList.remove('hidden');
        document.getElementById('upload-label').classList.add('border-[#60C635]');
        setUploadError('');
    };
    reader.readAsDataURL(file);
}

function clearPreview() {
    document.getElementById('preview-img').src = '';
    document.getElementById('file-preview').classList.add('hidden');
    document.getElementById('upload-label').classList.remove('border-[#60C635]');
    const fn = document.getElementById('file-name');
    if (fn) fn.textContent = '';
}

function clearFile() {
    document.getElementById('screenshot').value = '';
    clearPreview();
    setUploadError('');
}

/* ── Form submit — final pre-flight check + prevent double-submit ── */
document.getElementById('proof-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();

    const fileInput = document.getElementById('screenshot');
    const file = fileInput?.files[0];

    // Re-run validation before submit
    if (file) {
        const basicError = validateFile(file);
        if (basicError) { setUploadError(basicError); return; }

        const dimError = await validateDimensions(file);
        if (dimError) { setUploadError(dimError); return; }
    }

    // Lock submit button
    const btn = document.getElementById('submit-btn');
    const lbl = document.getElementById('submit-label');
    const ico = document.getElementById('submit-icon');
    btn.disabled = true;
    lbl.textContent = 'Submitting...';
    ico.innerHTML = '<circle cx="12" cy="12" r="10" stroke-width="2" opacity=".25"/><path opacity=".75" class="spinner" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>';

    this.submit();
});
</script>
</body>
</html>
