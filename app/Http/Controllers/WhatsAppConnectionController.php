<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppConnectionController extends Controller
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $instance;

    public function __construct()
    {
        $this->baseUrl = rtrim(env('EVOLUTION_API_URL', 'http://localhost:8080'), '/');
        $this->apiKey = env('EVOLUTION_API_KEY', 'wits_native_key_123');
        $this->instance = env('EVOLUTION_INSTANCE_NAME', 'wits_bot');
    }

    public function index()
    {
        return Inertia::render('WhatsApp/Index');
    }

    /**
     * Get Connection Status or QR Code.
     */
    public function status()
    {
        try {
            // Check if instance exists and connection state
            $response = Http::withHeaders(['apikey' => $this->apiKey])
                ->get("{$this->baseUrl}/instance/connectionState/{$this->instance}");

            if ($response->successful()) {
                $data = $response->json();
                $state = $data['instance']['state'] ?? 'unknown';
                
                // If it's open, then we're connected.
                // Otherwise, treat it as 'qr' mode (showing QR or loading)
                $status = ($state === 'open') ? 'connected' : 'qr';
                $qr = null;

                if ($status === 'qr') {
                    $qrResponse = Http::withHeaders(['apikey' => $this->apiKey])
                        ->get("{$this->baseUrl}/instance/connect/{$this->instance}");
                    
                    if ($qrResponse->successful()) {
                        $qrData = $qrResponse->json();
                        $qr = $qrData['base64'] ?? $qrData['code'] ?? null;
                    }
                }

                return response()->json([
                    'status' => $status,
                    'qr' => $qr,
                    'state' => $state
                ]);
            }

            if ($response->status() === 404) {
                return response()->json(['status' => 'disconnected', 'message' => 'Instance not created yet']);
            }
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Connect and get QR Code.
     */
    public function connect()
    {
        try {
            // 1. Check if instance already exists
            $statusResponse = Http::withHeaders(['apikey' => $this->apiKey])
                ->get("{$this->baseUrl}/instance/connectionState/{$this->instance}");
            
            // If it doesn't exist (404), create it
            if ($statusResponse->status() === 404) {
                $createResponse = Http::withHeaders(['apikey' => $this->apiKey])
                    ->post("{$this->baseUrl}/instance/create", [
                        'instanceName' => $this->instance,
                        'token' => $this->instance . '_token',
                        'qrcode' => true,
                        'integration' => 'WHATSAPP-BAILEYS',
                    ]);
                
                Log::info("Evolution Create Instance Response: " . $createResponse->body());
            }

            // 2. Fetch QR Code (Always try to get the latest QR if not connected)
            // If we just created the instance, we might need a small delay, but 5s is a bit much.
            // Reduced to 2s to be more responsive.
            if ($statusResponse->status() === 404) {
                usleep(2000000); 
            }

            $response = Http::withHeaders(['apikey' => $this->apiKey])
                ->get("{$this->baseUrl}/instance/connect/{$this->instance}");

            Log::info("Evolution Connect (QR) Response Body: " . $response->body());

            if ($response->successful()) {
                $data = $response->json();
                $qr = $data['base64'] ?? $data['code'] ?? null;
                
                return response()->json([
                    'status' => 'qr',
                    'qr' => $qr,
                ]);
            }

            return response()->json(['status' => 'error', 'message' => 'Failed to fetch QR code from Evolution API']);
        } catch (\Exception $e) {
            Log::error("WhatsApp Connect Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    public function disconnect()
    {
        try {
            Http::withHeaders(['apikey' => $this->apiKey])
                ->delete("{$this->baseUrl}/instance/logout/{$this->instance}");
                
            return response()->json(['status' => 'disconnected']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
