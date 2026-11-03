<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicApi\StorePublicContactRequest;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Services\TenantManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ContactController extends Controller
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function store(StorePublicContactRequest $request): JsonResponse
    {
        // A tripped honeypot is accepted-but-discarded — telling a bot it was
        // caught only teaches it to stop filling that field (plan.md Fase 6:
        // "throttle + honeypot").
        if ($request->isHoneypotTripped()) {
            // The 201 below is a lie told to bots, so the log is the only place
            // a discard is visible — without it, an integrator whose form has a
            // real `website` input sees "berhasil" and an empty inbox forever.
            Log::info('Pesan kontak dibuang: honeypot `website` terisi.', [
                'ip' => $request->ip(),
                'email' => $request->validated('email'),
            ]);
        } elseif ($this->isDuplicate($request)) {
            // Same sender, same text, inside the window: a double submit or a
            // replaying bot. Discarded the same quiet way as the honeypot.
            Log::info('Pesan kontak dibuang: duplikat dalam jendela waktu.', [
                'ip' => $request->ip(),
                'email' => $request->validated('email'),
            ]);
        } else {
            $message = ContactMessage::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'phone' => $request->validated('phone'),
                'subject' => $request->validated('subject'),
                'message' => $request->validated('message'),
                'address' => $request->validated('address'),
                'is_private' => $request->boolean('is_private'),
                'status' => 'unread',
                'ip' => $request->ip(),
            ]);

            $this->notify($message);
        }

        return response()->json(['message' => 'Pesan Anda telah terkirim.'], 201);
    }

    /** Claims the (tenant, sender, text) fingerprint; false if it was already claimed. */
    private function isDuplicate(StorePublicContactRequest $request): bool
    {
        $fingerprint = sha1(implode('|', [
            strtolower(trim($request->validated('email'))),
            preg_replace('/\s+/', ' ', trim($request->validated('message'))),
        ]));

        $key = 'contact-dup:'.$this->tenants->currentId().':'.$fingerprint;
        $ttl = now()->addMinutes(config('cms.public_api.contact.duplicate_window_minutes'));

        return ! Cache::add($key, true, $ttl);
    }

    /**
     * Emails the developers. The message is already saved, so a mail failure
     * is logged and swallowed — it must never turn the visitor's 201 into a
     * 500 or make them resubmit.
     */
    private function notify(ContactMessage $message): void
    {
        $recipients = config('cms.public_api.contact.notify.recipients');

        if (empty($recipients)) {
            return;
        }

        $tenant = $this->tenants->currentOrFail();

        $allowed = RateLimiter::attempt(
            'contact-notify:'.$tenant->id,
            config('cms.public_api.contact.notify.max_per_hour'),
            fn () => true,
            3600,
        );

        if (! $allowed) {
            Log::warning('Notifikasi email kontak dilewati: batas per jam tercapai.', [
                'tenant' => $tenant->slug,
                'contact_message_id' => $message->id,
            ]);

            return;
        }

        try {
            Mail::to($recipients)->send(new ContactMessageReceived($message, $tenant));
        } catch (Throwable $e) {
            Log::error('Gagal mengirim notifikasi email kontak.', [
                'tenant' => $tenant->slug,
                'contact_message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
