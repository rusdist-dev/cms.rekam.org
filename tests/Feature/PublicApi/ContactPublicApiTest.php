<?php

namespace Tests\Feature\PublicApi;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Tests\TenantTestCase;

class ContactPublicApiTest extends TenantTestCase
{
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenants->setCurrent($this->rekam);
        $this->key = $this->rekam->rotateApiKey();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rina Hartati',
            'email' => 'rina@example.com',
            'phone' => '081234567890',
            'subject' => 'Pertanyaan',
            'message' => 'Halo, saya ingin bertanya.',
            'website' => '', // honeypot, must stay empty
        ], $overrides);
    }

    private function postPublic(array $payload)
    {
        return $this->withHeaders(['X-Api-Key' => $this->key])->postJson('/api/v1/contact', $payload);
    }

    public function test_it_creates_a_message(): void
    {
        $this->postPublic($this->payload())->assertCreated();

        $this->assertSame(1, ContactMessage::count());
        $message = ContactMessage::first();
        $this->assertSame('unread', $message->status);
        $this->assertNotNull($message->ip);
    }

    public function test_a_plain_form_post_gets_json_errors_not_a_redirect(): void
    {
        // No `Accept: application/json` — like a compro form posting directly.
        $this->withHeaders(['X-Api-Key' => $this->key])
            ->post('/api/v1/contact', $this->payload(['message' => 'pendek']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_the_caller_cannot_set_status_or_ip(): void
    {
        $this->postPublic($this->payload(['status' => 'archived', 'ip' => '1.2.3.4']))->assertCreated();

        $message = ContactMessage::first();
        $this->assertSame('unread', $message->status);
        $this->assertNotSame('1.2.3.4', $message->ip);
    }

    public function test_a_filled_honeypot_is_silently_discarded(): void
    {
        $response = $this->postPublic($this->payload(['website' => 'https://spam.example']));

        // Looks successful to the bot — it just never actually wrote a row.
        $response->assertCreated();
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_required_fields_are_validated(): void
    {
        $this->postPublic($this->payload(['name' => '', 'email' => 'not-an-email']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email']);
    }

    public function test_contact_is_absent_for_a_tenant_without_the_feature(): void
    {
        $this->rekam->update(['features' => array_merge($this->rekam->features, ['contacts' => false])]);

        $this->postPublic($this->payload())->assertNotFound();
    }

    public function test_it_is_rate_limited(): void
    {
        $limit = config('cms.public_api.contact_rate_limit');

        for ($i = 0; $i < $limit; $i++) {
            $this->postPublic($this->payload())->assertCreated();
        }

        $this->postPublic($this->payload())->assertStatus(429);
    }

    public function test_one_sender_address_is_limited_across_ips(): void
    {
        $limit = config('cms.public_api.contact.daily_limit_per_email');

        for ($i = 0; $i < $limit; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->postPublic($this->payload(['message' => "Pesan nomor {$i} untuk tim."]))
                ->assertCreated();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->postPublic($this->payload(['message' => 'Pesan dari alamat lain lagi.']))
            ->assertStatus(429);
    }

    public function test_an_identical_resubmission_is_silently_discarded(): void
    {
        $this->postPublic($this->payload())->assertCreated();
        $this->postPublic($this->payload(['message' => "  Halo,   saya ingin\nbertanya. "]))->assertCreated();

        $this->assertSame(1, ContactMessage::count());
    }

    public function test_spammy_content_is_rejected(): void
    {
        $this->postPublic($this->payload([
            'name' => 'Cheap pills https://spam.example',
            'subject' => "Halo\r\nBcc: victim@example.com",
            'phone' => 'call me now',
            'message' => 'Lihat https://a.example https://b.example https://c.example',
        ]))->assertStatus(422)->assertJsonValidationErrors(['name', 'subject', 'phone', 'message']);

        $this->postPublic($this->payload(['message' => 'Halo <a href="x">klik di sini</a> ya']))
            ->assertStatus(422)->assertJsonValidationErrors(['message']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_it_emails_the_configured_recipients(): void
    {
        Mail::fake();
        config(['cms.public_api.contact.notify.recipients' => ['dev1@rekam.org', 'dev2@rekam.org']]);

        $this->postPublic($this->payload())->assertCreated();

        Mail::assertSent(ContactMessageReceived::class, function (ContactMessageReceived $mail) {
            return $mail->hasTo('dev1@rekam.org')
                && $mail->hasTo('dev2@rekam.org')
                && $mail->hasReplyTo('rina@example.com')
                && $mail->contact->is(ContactMessage::first())
                && str_contains($mail->render(), 'Halo, saya ingin bertanya.');
        });
    }

    public function test_no_email_without_recipients_or_for_a_discarded_message(): void
    {
        Mail::fake();

        config(['cms.public_api.contact.notify.recipients' => []]);
        $this->postPublic($this->payload())->assertCreated();

        config(['cms.public_api.contact.notify.recipients' => ['dev@rekam.org']]);
        $this->postPublic($this->payload(['website' => 'https://spam.example', 'message' => 'Pesan dari bot honeypot.']))->assertCreated();

        Mail::assertNothingSent();
    }

    public function test_notification_emails_are_capped_per_hour_but_messages_are_kept(): void
    {
        Mail::fake();
        config([
            'cms.public_api.contact.notify.recipients' => ['dev@rekam.org'],
            'cms.public_api.contact.notify.max_per_hour' => 2,
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.2.{$i}"])
                ->postPublic($this->payload(['email' => "orang{$i}@example.com"]))
                ->assertCreated();
        }

        $this->assertSame(3, ContactMessage::count());
        Mail::assertSent(ContactMessageReceived::class, 2);
    }

    public function test_a_mail_failure_does_not_lose_the_message(): void
    {
        config(['cms.public_api.contact.notify.recipients' => ['dev@rekam.org']]);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->postPublic($this->payload())->assertCreated();

        $this->assertSame(1, ContactMessage::count());
    }
}
