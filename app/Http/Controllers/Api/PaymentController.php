<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\Plan;
use App\Models\User;
use App\Models\UserIp;

class PaymentController extends Controller
{
    /**
     * Show the select payment method screen.
     */
    public function checkout(Request $request, $planId)
    {
        $plan = Plan::find($planId);
        if (!$plan || $plan->is_default) {
            return redirect()->route('pricing')->with('error', 'Invalid subscription plan.');
        }

        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->email_verified_at) {
            return redirect()->route('dashboard')->with('error', 'Please verify your email address first before purchasing or upgrading plans.');
        }

        $amount = (int)$plan->price;
        $fee = (int)ceil($amount * 0.0071);
        $finalAmount = $amount + $fee;

        return view('pages.pay', compact('plan', 'user', 'amount', 'fee', 'finalAmount'));
    }

    /**
     * Create the transaction and redirect user to Mustika checkout page.
     */
    public function processPayment(Request $request, $planId)
    {
        $plan = Plan::find($planId);
        if (!$plan || $plan->is_default) {
            return redirect()->route('pricing')->with('error', 'Invalid subscription plan.');
        }

        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->email_verified_at) {
            return redirect()->route('dashboard')->with('error', 'Please verify your email address first before purchasing or upgrading plans.');
        }

        if (empty($user->phone)) {
            return back()->with('error', 'Your WhatsApp phone number is not configured in your profile.');
        }

        $phone = $user->phone;
        $email = $user->email;

        // Calculate fee (0.71% client-side calculation to match node project)
        $amount = (int)$plan->price;
        $fee = (int)ceil($amount * 0.0071);
        $finalAmount = $amount + $fee;

        // Unique merchant/order reference format
        $timestamp = time();
        $merchantRef = "RYZUMI-PLAN-INV-{$user->id}-{$plan->id}-{$timestamp}";

        // Redirect URL after successful checkout
        $redirectUrl = route('dashboard.my-plan') . '?mustika_ref=' . $merchantRef;

        try {
            $apiKey = config('services.mustika.api_key');
            if (empty($apiKey)) {
                Log::error('[Mustika Checkout] API Key is missing in env.');
                return back()->withInput()->with('error', 'Payment gateway is not configured.');
            }

            // Call Mustika Pay API to create the transaction
            $response = Http::asForm()
                ->withHeaders([
                    'x-api-key' => $apiKey,
                ])
                ->post('https://mustikapayment.com/api/v1/create/qris', [
                    'amount' => $finalAmount,
                    'product_name' => "Subscription Plan - {$plan->name}",
                    'customer_name' => $email,
                    'expiry' => '30',
                    'redirect_url' => $redirectUrl,
                    'order_id' => $merchantRef,
                    'merchant_ref' => $merchantRef,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['status']) && (strtolower($data['status']) === 'success' || strtolower($data['status']) === 'sukses')) {
                    $checkoutUrl = $data['payment_link'] ?? null;
                    if ($checkoutUrl) {
                        return redirect()->away($checkoutUrl);
                    }
                }
                
                $errMsg = $data['message'] ?? 'Failed to initiate payment.';
                Log::error('[Mustika Checkout] Failed payload response', ['response' => $data]);
                return back()->withInput()->with('error', $errMsg);
            } else {
                Log::error('[Mustika Checkout] Http client returned error status: ' . $response->status(), ['body' => $response->body()]);
                return back()->withInput()->with('error', 'Failed to connect to payment gateway.');
            }
        } catch (\Exception $e) {
            Log::error('[Mustika Checkout] Fatal error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->withInput()->with('error', 'An error occurred during payment processing.');
        }
    }

    /**
     * Handle Mustika Payment webhook callback.
     */
    public function handleCallback(Request $request)
    {
        Log::info('[MustikaPay Callback] Webhook trigger incoming...');
        
        $payload = $request->all();
        Log::info('[MustikaPay Callback] Raw Payload:', $payload);

        $data = $payload;

        // Sometimes MustikaPay sends stringified JSON inside a "data" property (e.g via x-www-form-urlencoded)
        if (isset($payload['data']) && is_string($payload['data'])) {
            try {
                $data = json_decode($payload['data'], true);
            } catch (\Exception $err) {
                Log::warning('[MustikaPay Callback] Failed to parse payload.data, using raw payload.');
                $data = $payload;
            }
        }

        $orderId = $data['order_id'] ?? $data['merchant_ref'] ?? $data['partner_ref'] ?? $data['ref_no'] ?? $data['reference'] ?? '';

        // If orderId is still empty or doesn't have our pattern, check inside data.data (in case of nested object)
        if (strpos($orderId, 'RYZUMI-PLAN-INV-') === false && isset($data['data'])) {
            $nestedData = $data['data'];
            $nestedDataId = $nestedData['order_id'] ?? $nestedData['merchant_ref'] ?? $nestedData['partner_ref'] ?? $nestedData['ref_no'] ?? $nestedData['reference'] ?? '';
            if (strpos($nestedDataId, 'RYZUMI-PLAN-INV-') !== false) {
                $orderId = $nestedDataId;
            }
        }

        // Robust fallback: search inside stringified payload if our RYZUMI ID is hidden somewhere else
        if (strpos($orderId, 'RYZUMI-PLAN-INV-') === false) {
            $payloadStr = is_string($payload) ? $payload : json_encode($payload);
            if (preg_match('/RYZUMI-PLAN-INV-\d+-\d+-\d+/', $payloadStr, $matches)) {
                $orderId = $matches[0];
                Log::info('[MustikaPay Callback] Extracted OrderID via Regex: ' . $orderId);
            }
        }

        $status = strtolower($data['status'] ?? $data['transaction_status'] ?? ($data['data']['status'] ?? '') ?? '');

        Log::info('[MustikaPay Callback] Processed OrderId: ' . $orderId);
        Log::info('[MustikaPay Callback] Processed Status: ' . $status);

        $isSuccessStatus = in_array($status, ['success', 'sukses', 'paid', 'settlement']);

        if ($orderId && strpos($orderId, 'RYZUMI-PLAN-INV-') !== false && $isSuccessStatus) {
            $parts = explode('-', $orderId);
            Log::info('[MustikaPay Callback] Splitting OrderID parts: ' . json_encode($parts));

            // Format is RYZUMI-PLAN-INV-{userId}-{planId}-{timestamp}
            // Parts: [0]=>RYZUMI, [1]=>PLAN, [2]=>INV, [3]=>userId, [4]=>planId, [5]=>timestamp
            if (count($parts) >= 6) {
                $userId = (int)$parts[3];
                $planId = (int)$parts[4];

                Log::info("[MustikaPay Callback] Parsed UserID: {$userId}, PlanID: {$planId}");

                $user = User::find($userId);
                $plan = Plan::find($planId);

                if ($user && $plan) {
                    // Calculate expiry
                    $plan_expired_at = null;
                    if ($plan->duration_type === 'days') {
                        $plan_expired_at = now()->addDays((int)$plan->duration_value);
                    }

                    // Update User
                    $user->update([
                        'plan_id' => $plan->id,
                        'plan_expired_at' => $plan_expired_at,
                        'max_whitelist_ips' => null, // Reset custom overrides to plan defaults
                        'limit_per_minute' => null,
                        'limit_per_day' => null,
                    ]);

                    // Invalidate caches for all whitelisted IPs of this user
                    $userIps = UserIp::where('user_id', $user->id)->get();
                    foreach ($userIps as $ip) {
                        Cache::forget('ip_auth_' . str_replace(':', '_', $ip->ip_address));
                    }

                    Log::info("[MustikaPay Callback] SUCCESS: Upgraded User ID {$user->id} to Plan {$plan->name}");
                } else {
                    Log::warning("[MustikaPay Callback] User or Plan not found. UserID: {$userId}, PlanID: {$planId}");
                }
            } else {
                Log::warning('[MustikaPay Callback] Invalid parts length. Expected >= 6 parts.');
            }
        } else {
            Log::warning('[MustikaPay Callback] Status non-success or Invalid RYZUMI Prefix. Processing Skipped.');
        }

        return response()->json(['success' => true, 'message' => 'Webhook received']);
    }
}
