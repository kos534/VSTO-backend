<?php

namespace App\Services;

use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Customer;
use Stripe\Subscription;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use Illuminate\Support\Facades\Log;

class StripeService
{
    protected $secretKey;
    protected $webhookSecret;

    public function __construct()
    {
        $this->secretKey = config('stripe.secret_key');
        $this->webhookSecret = config('stripe.webhook_secret');
        
        Stripe::setApiKey($this->secretKey);
    }

    public function createCheckoutSession($productType, $customerEmail, $successUrl, $cancelUrl)
    {
        try {
            $product = config("stripe.products.{$productType}");
            
            if (!$product) {
                throw new \Exception("Invalid product type: {$productType}");
            }

            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price' => $product['price_id'],
                    'quantity' => 1,
                ]],
                'mode' => 'subscription',
                'success_url' => $successUrl . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl,
                'customer_email' => $customerEmail,
                'metadata' => [
                    'product_type' => $productType,
                    'customer_email' => $customerEmail,
                ],
            ]);

            return $session;
        } catch (\Exception $e) {
            Log::error('Stripe checkout session creation failed: ' . $e->getMessage());
            throw $e;
        }
    }

    public function retrieveCheckoutSession($sessionId)
    {
        try {
            return Session::retrieve($sessionId);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve Stripe checkout session: ' . $e->getMessage());
            throw $e;
        }
    }

    public function createOrRetrieveCustomer($email, $name = null)
    {
        try {
            // First, try to find existing customer
            $customers = Customer::all(['email' => $email, 'limit' => 1]);
            
            if (!empty($customers->data)) {
                return $customers->data[0];
            }

            // Create new customer
            return Customer::create([
                'email' => $email,
                'name' => $name,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create/retrieve Stripe customer: ' . $e->getMessage());
            throw $e;
        }
    }

    public function retrieveSubscription($subscriptionId)
    {
        try {
            return Subscription::retrieve($subscriptionId);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve Stripe subscription: ' . $e->getMessage());
            throw $e;
        }
    }

    public function cancelSubscription($subscriptionId)
    {
        try {
            $subscription = Subscription::retrieve($subscriptionId);
            return $subscription->cancel();
        } catch (\Exception $e) {
            Log::error('Failed to cancel Stripe subscription: ' . $e->getMessage());
            throw $e;
        }
    }

    public function verifyWebhookSignature($payload, $signature)
    {
        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $this->webhookSecret
            );
            return $event;
        } catch (SignatureVerificationException $e) {
            Log::error('Stripe webhook signature verification failed: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getProductConfig($productType)
    {
        return config("stripe.products.{$productType}");
    }

    public function getAvailableProducts()
    {
        return config('stripe.products');
    }
}
