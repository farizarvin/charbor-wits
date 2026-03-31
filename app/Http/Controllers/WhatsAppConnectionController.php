<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppConnectionController extends Controller
{
    protected string $baseUrl;
    protected ?string $basicAuth;

    public function __construct()
    {
        $this->baseUrl = rtrim(env('GOWA_API_URL', 'http://localhost:3000'), '/');
        $this->basicAuth = env('GOWA_BASIC_AUTH');
    }

    /**
     * Build an HTTP client with optional Basic Auth.
     */
    protected function http()
    {
        $client = Http::baseUrl($this->baseUrl)->acceptJson();

        if ($this->basicAuth && str_contains($this->basicAuth, ':')) {
            [$user, $pass] = explode(':', $this->basicAuth, 2);
            $client = $client->withBasicAuth($user, $pass);
        }

        return $client;
    }

    public function index()
    {
        return Inertia::render('WhatsApp/Index');
    }

    /**
     * Get Connection Status.
     */
    public function status()
    {
        try {
            $response = $this->http()->get('/app/status');

            if ($response->successful()) {
                $data = $response->json();
                $results = $data['results'] ?? [];

                $isConnected = $results['is_connected'] ?? false;
                $isLoggedIn = $results['is_logged_in'] ?? false;

                if ($isConnected && $isLoggedIn) {
                    return response()->json([
                        'status' => 'connected',
                        'qr' => null,
                        'state' => 'open',
                    ]);
                }

                // Not connected — try to get QR
                return $this->fetchQrResponse();
            }

            return response()->json(['status' => 'disconnected', 'message' => 'GOWA not reachable']);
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
            return $this->fetchQrResponse();
        } catch (\Exception $e) {
            Log::error("WhatsApp Connect Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Disconnect / Logout.
     */
    public function disconnect()
    {
        try {
            $this->http()->get('/app/logout');
            return response()->json(['status' => 'disconnected']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Fetch QR code from GOWA's /app/login endpoint.
     * GOWA returns: { "code": "SUCCESS", "results": { "qr_image": "data:image/png;base64,..." } }
     */
    protected function fetchQrResponse()
    {
        $response = $this->http()->get('/app/login');

        Log::info("GOWA Login Response: " . $response->body());

        if ($response->successful()) {
            $data = $response->json();
            $results = $data['results'] ?? [];

            // GOWA returns QR as base64 image in the qr_image field
            $qrImage = $results['qr_image'] ?? $results['qr'] ?? null;

            if ($qrImage) {
                return response()->json([
                    'status' => 'qr',
                    'qr' => $qrImage,
                ]);
            }

            // If no QR returned, might already be connected
            if (($results['is_logged_in'] ?? false) || ($data['code'] ?? '') === 'ALREADY_LOGGED_IN') {
                return response()->json([
                    'status' => 'connected',
                    'qr' => null,
                    'state' => 'open',
                ]);
            }
        }

        return response()->json(['status' => 'error', 'message' => 'Failed to fetch QR code from GOWA']);
    }
}
