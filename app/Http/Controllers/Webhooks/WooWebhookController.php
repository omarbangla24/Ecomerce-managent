<?php
// app/Http/Controllers/Webhooks/WooWebhookController.php
namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessWooOrderWebhook;
use App\Models\Site;
use Illuminate\Http\Request;

class WooWebhookController extends Controller
{
    public function orders(Request $request, Site $site)
    {
        // Woo sends: X-WC-Webhook-Signature (base64 hmac-sha256 of raw body)
        $signature = $request->header('X-WC-Webhook-Signature');
        $raw = $request->getContent();
        $secret = (string)($site->webhook_secret ?? '');

        if (!$secret || !$this->verify($raw, $signature, $secret)) {
            return response()->json(['ok'=>false,'error'=>'invalid_signature'], 401);
        }

        // queue for high throughput
        ProcessWooOrderWebhook::dispatch($site->id, json_decode($raw, true) ?? []);

        return response()->json(['ok'=>true]);
    }

    protected function verify(string $raw, ?string $sig, string $secret): bool
    {
        if (!$sig) return false;
        $calc = base64_encode(hash_hmac('sha256', $raw, $secret, true));
        // timing-safe compare
        return hash_equals($calc, $sig);
    }
}
