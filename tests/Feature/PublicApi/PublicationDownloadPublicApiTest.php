<?php

namespace Tests\Feature\PublicApi;

use App\Mail\PublicationDownloadLink;
use App\Models\Publication;
use App\Models\PublicationDownload;
use Illuminate\Support\Facades\Mail;
use Tests\TenantTestCase;

class PublicationDownloadPublicApiTest extends TenantTestCase
{
    private string $key;

    private Publication $publication;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->tenants->setCurrent($this->rekam);
        $this->key = $this->rekam->rotateApiKey();

        $this->publication = Publication::factory()->create([
            'title' => ['id' => 'Laporan Tahunan 2025', 'en' => 'Annual Report 2025'],
            'file_path' => 'media/rekam/documents/2026/10/laporan.pdf',
            'file_name' => 'laporan.pdf',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'publication_id' => $this->publication->id,
            'email' => 'rina@example.com',
            'name' => 'Rina Hartati',
            'description' => 'Untuk bahan penelitian.',
            'website' => '', // honeypot, must stay empty
        ], $overrides);
    }

    private function postPublic(array $payload)
    {
        return $this->withHeaders(['X-Api-Key' => $this->key])->postJson('/api/v1/publications/download', $payload);
    }

    public function test_it_records_the_download_and_emails_the_file_link(): void
    {
        $this->postPublic($this->payload())->assertCreated();

        $download = PublicationDownload::sole();
        $this->assertTrue($download->publication->is($this->publication));
        $this->assertSame('Untuk bahan penelitian.', $download->description);
        $this->assertNotNull($download->ip);
        $this->assertNotNull($download->emailed_at);

        Mail::assertSent(PublicationDownloadLink::class, function (PublicationDownloadLink $mail) {
            $html = $mail->render();

            return $mail->hasTo('rina@example.com')
                && str_contains($mail->fileUrl, 'media/rekam/documents/2026/10/laporan.pdf')
                && str_contains($html, 'Laporan Tahunan 2025')
                && str_contains($html, $mail->fileUrl);
        });
    }

    public function test_every_request_sends_a_new_email(): void
    {
        $this->postPublic($this->payload())->assertCreated();
        $this->postPublic($this->payload())->assertCreated();

        $this->assertSame(2, PublicationDownload::count());
        Mail::assertSent(PublicationDownloadLink::class, 2);
    }

    public function test_description_is_optional(): void
    {
        $this->postPublic($this->payload(['description' => null]))->assertCreated();

        $this->assertNull(PublicationDownload::sole()->description);
    }

    public function test_an_unknown_publication_or_one_without_a_file_is_rejected(): void
    {
        $this->postPublic($this->payload(['publication_id' => 99999]))
            ->assertStatus(422)->assertJsonValidationErrors(['publication_id']);

        $empty = Publication::factory()->create(['file_path' => null]);
        $this->postPublic($this->payload(['publication_id' => $empty->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['publication_id']);

        $this->assertSame(0, PublicationDownload::count());
        Mail::assertNothingSent();
    }

    public function test_spammy_fields_are_rejected(): void
    {
        $this->postPublic($this->payload([
            'name' => 'Promo https://spam.example',
            'email' => 'bukan-email',
            'description' => 'Kunjungi <a href="x">ini</a>',
        ]))->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'description']);

        Mail::assertNothingSent();
    }

    public function test_a_filled_honeypot_is_silently_discarded(): void
    {
        $this->postPublic($this->payload(['website' => 'https://spam.example']))->assertCreated();

        $this->assertSame(0, PublicationDownload::count());
        Mail::assertNothingSent();
    }

    public function test_it_is_absent_for_a_tenant_without_publications(): void
    {
        $this->rekam->update(['features' => array_merge($this->rekam->features, ['publications' => false])]);

        $this->postPublic($this->payload())->assertNotFound();
    }

    public function test_one_recipient_address_is_limited_across_ips(): void
    {
        $limit = config('cms.public_api.download.daily_limit_per_email');

        for ($i = 0; $i < $limit; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.3.{$i}"])
                ->postPublic($this->payload())->assertCreated();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.4.1'])
            ->postPublic($this->payload())->assertStatus(429);
    }

    public function test_a_mail_failure_is_reported_but_the_request_is_kept(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->postPublic($this->payload())->assertStatus(503);

        $this->assertNull(PublicationDownload::sole()->emailed_at);
    }
}
