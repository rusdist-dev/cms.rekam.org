<?php

namespace Tests\Feature\Content;

use App\Models\Publication;
use App\Models\PublicationDownload;
use Tests\TenantTestCase;

class PublicationDownloadCrudTest extends TenantTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsSuperAdmin();
        $this->useTenant($this->rekam);
    }

    private function download(array $overrides = []): PublicationDownload
    {
        return PublicationDownload::create(array_merge([
            'publication_id' => Publication::factory()->create()->id,
            'name' => 'Rina Hartati',
            'email' => 'rina@example.com',
            'description' => 'Untuk riset tesis.',
            'emailed_at' => now(),
        ], $overrides));
    }

    public function test_it_lists_downloads_with_their_publication(): void
    {
        $download = $this->download();

        $this->getJson(route('dash-api.publications.downloads.index'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.email', 'rina@example.com')
            ->assertJsonPath('data.0.publication.id', $download->publication_id);
    }

    public function test_filters_narrow_the_list(): void
    {
        $first = $this->download();
        $this->download(['name' => 'Budi', 'email' => 'budi@example.com']);

        $this->assertSame(2, $this->getJson(route('dash-api.publications.downloads.index'))->json('meta.total'));
        $this->assertSame(1, $this->getJson(route('dash-api.publications.downloads.index', ['search' => 'budi']))->json('meta.total'));
        $this->assertSame(1, $this->getJson(route('dash-api.publications.downloads.index', ['publication_id' => $first->publication_id]))->json('meta.total'));
    }

    public function test_a_download_of_a_deleted_publication_still_lists(): void
    {
        $download = $this->download();
        $download->publication->forceDelete();

        $this->getJson(route('dash-api.publications.downloads.index'))
            ->assertOk()
            ->assertJsonPath('data.0.publication', null);
    }

    public function test_it_deletes_a_download(): void
    {
        $download = $this->download();

        $this->deleteJson(route('dash-api.publications.downloads.destroy', $download))->assertNoContent();

        $this->assertSame(0, PublicationDownload::count());
    }

    public function test_a_viewer_can_list_but_not_delete(): void
    {
        $download = $this->download();

        $this->actingAsUserWith('viewer');
        $this->useTenant($this->rekam);

        $this->getJson(route('dash-api.publications.downloads.index'))->assertOk();
        $this->deleteJson(route('dash-api.publications.downloads.destroy', $download))->assertForbidden();
    }

    public function test_downloads_are_invisible_from_the_other_company(): void
    {
        $this->download();

        $this->useTenant($this->perikanan);

        $this->assertSame(0, $this->getJson(route('dash-api.publications.downloads.index'))->json('meta.total'));
    }
}
