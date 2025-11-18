<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StripeService;
use App\Services\LicenseService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class StripeController extends Controller
{
    protected $stripeService;
    protected $licenseService;

    public function __construct(StripeService $stripeService, LicenseService $licenseService)
    {
        $this->stripeService = $stripeService;
        $this->licenseService = $licenseService;
    }

    public function createCheckoutSession(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'product_type' => 'required|string|in:basic,pro,enterprise',
                'customer_email' => 'required|email',
                'customer_name' => 'nullable|string|max:255',
                'success_url' => 'required|url',
                'cancel_url' => 'required|url',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $session = $this->stripeService->createCheckoutSession(
                $request->product_type,
                $request->customer_email,
                $request->success_url,
                $request->cancel_url
            );

            return response()->json([
                'success' => true,
                'checkout_url' => $session->url,
                'session_id' => $session->id,
                'message' => 'Checkout session created successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Stripe checkout session creation failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create checkout session',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getProducts(): JsonResponse
    {
        try {
            $products = $this->stripeService->getAvailableProducts();
            
            return response()->json([
                'success' => true,
                'products' => $products
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get products: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get products',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function handleWebhook(Request $request): JsonResponse
    {
        try {
            $payload = $request->getContent();
            $signature = $request->header('Stripe-Signature');

            if (!$signature) {
                return response()->json(['error' => 'Missing Stripe signature'], 400);
            }

            $event = $this->stripeService->verifyWebhookSignature($payload, $signature);

            Log::info('Stripe webhook received: ' . $event->type);

            switch ($event->type) {
                case 'checkout.session.completed':
                    $this->handleCheckoutCompleted($event->data->object);
                    break;

                case 'invoice.payment_succeeded':
                    $this->handlePaymentSucceeded($event->data->object);
                    break;

                case 'customer.subscription.updated':
                    $this->handleSubscriptionUpdated($event->data->object);
                    break;

                case 'customer.subscription.deleted':
                    $this->handleSubscriptionDeleted($event->data->object);
                    break;

                default:
                    Log::info('Unhandled webhook event type: ' . $event->type);
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Stripe webhook handling failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Webhook handling failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function handleCheckoutCompleted($session)
    {
        try {
            $subscription = $this->stripeService->retrieveSubscription($session->subscription);
            $productType = $session->metadata->product_type ?? 'basic';
            $customerEmail = $session->customer_email ?? $session->customer_details->email;

            // Create license
            $license = $this->licenseService->createLicense(
                $subscription->id,
                $customerEmail,
                $session->customer_details->name ?? null,
                $productType
            );

            Log::info("License created for checkout session: {$session->id}");

        } catch (\Exception $e) {
            Log::error('Failed to handle checkout completed: ' . $e->getMessage());
        }
    }

    private function handlePaymentSucceeded($invoice)
    {
        try {
            if ($invoice->subscription) {
                $this->licenseService->updateLicenseStatus($invoice->subscription, 'active');
                Log::info("License renewed for subscription: {$invoice->subscription}");
            }
        } catch (\Exception $e) {
            Log::error('Failed to handle payment succeeded: ' . $e->getMessage());
        }
    }

    private function handleSubscriptionUpdated($subscription)
    {
        try {
            $status = $subscription->status === 'active' ? 'active' : 'inactive';
            $this->licenseService->updateLicenseStatus($subscription->id, $status);
            Log::info("License status updated for subscription: {$subscription->id} -> {$status}");
        } catch (\Exception $e) {
            Log::error('Failed to handle subscription updated: ' . $e->getMessage());
        }
    }

    private function handleSubscriptionDeleted($subscription)
    {
        try {
            $this->licenseService->updateLicenseStatus($subscription->id, 'cancelled');
            Log::info("License cancelled for subscription: {$subscription->id}");
        } catch (\Exception $e) {
            Log::error('Failed to handle subscription deleted: ' . $e->getMessage());
        }
    }
}
