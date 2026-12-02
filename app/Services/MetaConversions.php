<?php

namespace App\Services;

use App\Models\IntegrationSetting;
use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Meta Conversions API (server-side tracking).
 *
 * Every browser Pixel event is also sent from the server with the same event_id,
 * so Meta receives it from both "Browser" and "Server" and counts it once.
 * The access token is stored encrypted and never reaches the browser.
 */
class MetaConversions
{
    public const GRAPH_VERSION = 'v21.0';

    public const BROWSER_EVENTS = ['PageView', 'ViewContent', 'AddToCart', 'InitiateCheckout', 'AddPaymentInfo', 'ViewCategory'];

    /** @return array{pixel:string, token:string, test_code:?string}|null */
    public static function config(): ?array
    {
        $settings = SiteSetting::current();
        $pixel = (string) ($settings['meta_pixel_id'] ?? '');
        if (empty($settings['meta_pixel_enabled']) || ! preg_match('/^\d{5,25}$/', $pixel)) {
            return null;
        }
        $row = IntegrationSetting::where('provider', 'meta_capi')->first();
        $token = (string) ($row?->credentials['access_token'] ?? '');
        if ($token === '' || empty($row?->settings['enabled'])) {
            return null;
        }
        $testCode = trim((string) ($row->settings['test_event_code'] ?? ''));

        return ['pixel' => $pixel, 'token' => $token, 'test_code' => $testCode !== '' ? $testCode : null];
    }

    public static function enabled(): bool
    {
        return self::config() !== null;
    }

    /** Send one event to Meta after the response has gone to the visitor (no slowdown for the page). */
    public function send(string $eventName, string $eventId, string $sourceUrl, array $customData, array $userData): void
    {
        $config = self::config();
        if (! $config) {
            return;
        }
        $event = array_filter([
            'event_name' => $eventName,
            'event_time' => time(),
            'event_id' => $eventId,
            'event_source_url' => $sourceUrl,
            'action_source' => 'website',
            'user_data' => array_filter($userData, fn ($value) => $value !== null && $value !== '' && $value !== []),
            'custom_data' => $customData,
        ], fn ($value) => $value !== null && $value !== []);

        dispatch(function () use ($config, $event) {
            try {
                $response = Http::timeout(5)->asJson()->post(
                    'https://graph.facebook.com/'.self::GRAPH_VERSION.'/'.$config['pixel'].'/events',
                    array_filter([
                        'data' => [$event],
                        'access_token' => $config['token'],
                        'test_event_code' => $config['test_code'],
                    ]),
                );
                if ($response->failed()) {
                    Log::warning('Meta Conversions API rejected an event.', [
                        'event' => $event['event_name'],
                        'status' => $response->status(),
                        'error' => $response->json('error.message'),
                    ]);
                }
            } catch (\Throwable $exception) {
                Log::warning('Meta Conversions API request failed.', ['event' => $event['event_name'], 'message' => $exception->getMessage()]);
            }
        })->afterResponse();
    }

    private const SESSION_KEY = 'tracking_customer';

    /** Bangladesh districts, used to find the customer's city inside a free-text address. */
    private const DISTRICTS = ['dhaka','gazipur','narayanganj','narsingdi','munshiganj','manikganj','tangail','kishoreganj','faridpur','gopalganj','madaripur','rajbari','shariatpur','chattogram','chittagong',"cox's bazar",'coxs bazar','cumilla','comilla','feni','noakhali','lakshmipur','chandpur','brahmanbaria','rangamati','khagrachhari','bandarban','sylhet','moulvibazar','habiganj','sunamganj','rajshahi','bogura','bogra','pabna','sirajganj','natore','naogaon','chapainawabganj','joypurhat','khulna','jashore','jessore','satkhira','bagerhat','narail','magura','jhenaidah','kushtia','chuadanga','meherpur','barishal','barisal','patuakhali','bhola','pirojpur','jhalokati','barguna','rangpur','dinajpur','kurigram','gaibandha','nilphamari','lalmonirhat','thakurgaon','panchagarh','mymensingh','jamalpur','sherpur','netrokona'];

    /** Keep the details a customer typed at checkout so every later event can carry them. */
    public static function rememberCustomer(Request $request, array $details): void
    {
        if (! $request->hasSession()) {
            return;
        }
        $known = $request->session()->get(self::SESSION_KEY, []);
        foreach (['name', 'phone', 'email', 'address', 'area'] as $key) {
            $value = trim((string) ($details[$key] ?? ''));
            if ($value !== '') {
                $known[$key] = mb_substr($value, 0, 2000);
            }
        }
        $request->session()->put(self::SESSION_KEY, $known);
    }

    /**
     * Visitor details Meta uses to match the event. Personal values are SHA-256 hashed as Meta requires.
     * Priority: details given for this event → details typed at checkout (session) → logged-in account.
     */
    public function userData(Request $request, ?string $fbp = null, ?string $fbc = null, array $person = []): array
    {
        $user = $request->user();
        $remembered = $request->hasSession() ? $request->session()->get(self::SESSION_KEY, []) : [];
        $pick = fn (string $key, ?string $account = null) => ($person[$key] ?? null) ?: (($remembered[$key] ?? null) ?: $account);

        $email = $pick('email', $user?->email);
        $phone = $pick('phone', $user?->phone);
        $name = trim((string) $pick('name', $user?->name));
        $address = (string) $pick('address', $user?->address ?? null);
        $area = (string) $pick('area');
        [$first, $last] = array_pad(preg_split('/\s+/', mb_strtolower($name), 2) ?: [], 2, null);
        $city = self::city($address, $area);
        $zip = preg_match('/\b(\d{4})\b/', $address, $match) ? $match[1] : null;
        $normalisedPhone = self::phone($phone);

        return [
            'client_ip_address' => $request->ip(),
            'client_user_agent' => (string) $request->userAgent(),
            'fbp' => $this->cookie($fbp, '_fbp', $request),
            'fbc' => $this->cookie($fbc, '_fbc', $request) ?? $this->fbcFromClickId($request),
            'em' => $email ? [self::hash(mb_strtolower(trim($email)))] : null,
            'ph' => $normalisedPhone ? [self::hash($normalisedPhone)] : null,
            'fn' => $first ? [self::hash($first)] : null,
            'ln' => $last ? [self::hash($last)] : null,
            'ct' => $city ? [self::hash(str_replace([' ', "'"], '', $city))] : null,
            'st' => $city ? [self::hash(str_replace([' ', "'"], '', $city))] : null,
            'zp' => $zip ? [self::hash($zip)] : null,
            'country' => [self::hash('bd')],
            'external_id' => $user ? [self::hash('user-'.$user->id)] : ($normalisedPhone ? [self::hash('phone-'.$normalisedPhone)] : null),
        ];
    }

    /** City from the address text (district name), or Dhaka for "Inside Dhaka" delivery. */
    private static function city(string $address, string $area): ?string
    {
        $text = mb_strtolower($address);
        foreach (self::DISTRICTS as $district) {
            if ($text !== '' && preg_match('/\b'.preg_quote($district, '/').'\b/u', $text)) {
                return ['chittagong' => 'chattogram', 'comilla' => 'cumilla', 'bogra' => 'bogura', 'jessore' => 'jashore', 'barisal' => 'barishal', 'coxs bazar' => "cox's bazar"][$district] ?? $district;
            }
        }

        return $area === 'inside_dhaka' ? 'dhaka' : null;
    }

    /** Purchase is sent straight from the server when the order success page is shown for a new order. */
    public function purchase(Order $order, Request $request): void
    {
        if (! self::enabled() || $order->status === 'cancelled') {
            return;
        }
        if ($order->payment_method !== 'cash_on_delivery' && $order->payment_status !== 'paid') {
            return;
        }
        $transaction = (string) (10000 + $order->id);
        if (! Cache::add('meta-capi-purchase:'.$transaction, true, now()->addDays(30))) {
            return;
        }
        $order->loadMissing('items');
        $contents = $order->items->map(fn ($item) => [
            'id' => (string) $item->product_id,
            'quantity' => (int) $item->quantity,
            'item_price' => (float) $item->unit_price,
        ])->values()->all();

        $this->send('Purchase', 'purchase-'.$transaction, url('/'), [
            'currency' => 'BDT',
            'value' => (float) $order->total,
            'order_id' => $transaction,
            'content_type' => 'product',
            'content_ids' => array_column($contents, 'id'),
            'contents' => $contents,
            'num_items' => array_sum(array_column($contents, 'quantity')),
        ], $this->userData($request, null, null, [
            'email' => $order->email,
            'phone' => $order->phone,
            'name' => $order->customer_name,
            'address' => $order->address,
            'area' => $order->area,
        ]));
    }

    private static function hash(string $value): string
    {
        return hash('sha256', $value);
    }

    /** Bangladesh numbers in international digits-only form: 8801XXXXXXXXX. */
    private static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (preg_match('/^01\d{9}$/', $digits)) {
            $digits = '88'.$digits;
        }

        return strlen($digits) >= 8 ? $digits : null;
    }

    /** Pixel cookies are written by the browser, so read them from the raw Cookie header (they are not app-encrypted). */
    private function cookie(?string $given, string $name, Request $request): ?string
    {
        if ($given && preg_match('/^fb\.\d\.\d+\.[\w.\-]+$/', $given)) {
            return $given;
        }
        foreach (explode(';', (string) $request->headers->get('cookie')) as $pair) {
            [$key, $value] = array_pad(explode('=', trim($pair), 2), 2, '');
            if ($key === $name && preg_match('/^fb\.\d\.\d+\.[\w.\-]+$/', urldecode($value))) {
                return urldecode($value);
            }
        }

        return null;
    }

    private function fbcFromClickId(Request $request): ?string
    {
        $clickId = (string) $request->query('fbclid', '');

        return preg_match('/^[\w\-]{10,500}$/', $clickId) ? 'fb.1.'.(int) (microtime(true) * 1000).'.'.$clickId : null;
    }
}
