<x-app-layout :title="$title" :breadcrumbs="$breadcrumbs">
    {{-- Read-only log written by the public download form (POST
         /api/v1/publications/download); the dashboard only lists and deletes. --}}
    <div x-data="resourceTable('{{ route('dash-api.publications.downloads.index') }}', { publication_id: '' }, {
            sort: 'created_at',
            direction: 'desc',
            deleteUrl: @js(\App\Support\RouteTemplate::for('dash-api.publications.downloads.destroy', 'download')),
         })">

        <x-page-header title="Unduhan Publikasi" subtitle="Pengunjung yang meminta tautan unduhan publikasi lewat website.">
            <x-slot:actions>
                <x-button :href="route('publications.index')" variant="secondary" icon="document-text">
                    Kelola Publikasi
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <x-table.toolbar search-placeholder="Cari nama, email, atau keperluan…">
            <div class="w-full sm:w-56" x-data="apiResource('{{ route('dash-api.publications.index', ['per_page' => 100, 'sort' => 'title.id', 'direction' => 'asc']) }}', [])">
                <label for="filter-publication" class="sr-only">Publikasi</label>
                <select id="filter-publication" x-model="filters.publication_id" @change="applyFilters()"
                        :disabled="loading"
                        class="block w-full rounded border-gray-300 py-1.5 pe-9 ps-3 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 disabled:bg-gray-50">
                    <option value="">Semua publikasi</option>
                    <template x-for="pub in (data ?? [])" :key="pub.id">
                        <option :value="pub.id" x-text="pub.title?.id"></option>
                    </template>
                </select>
            </div>
        </x-table.toolbar>

        <x-table :headers="[
            'Pengunjung',
            'Publikasi',
            'Keperluan',
            ['label' => 'Diminta', 'sort' => 'created_at'],
            'Email',
            ['label' => '', 'align' => 'right'],
        ]">
            <template x-if="loading">
                <template x-for="i in 8" :key="i">
                    <tr>
                        @for ($c = 0; $c < 6; $c++)
                            <td class="px-4 py-3"><div class="skeleton h-4 {{ $c === 1 ? 'w-3/4' : 'w-1/2' }}"></div></td>
                        @endfor
                    </tr>
                </template>
            </template>

            <x-table.error :colspan="6" />

            <x-table.state :colspan="6" x-show="isEmpty" x-cloak>
                <x-empty-state title="Belum ada unduhan"
                               description="Permintaan unduhan dari formulir publikasi di website akan muncul di sini."
                               icon="arrow-down-tray" />
            </x-table.state>

            <template x-for="item in items" :key="item.id">
                <tr class="transition hover:bg-gray-50">
                    <x-table.td>
                        <div class="flex items-center gap-3">
                            <x-avatar size="sm" name-bind="item.name" />
                            <div class="min-w-0">
                                <p class="truncate font-medium text-gray-900" x-text="item.name"></p>
                                <p class="truncate text-xs text-gray-500" x-text="item.email"></p>
                            </div>
                        </div>
                    </x-table.td>

                    <x-table.td>
                        <p class="max-w-xs truncate text-gray-800"
                           :class="item.publication ? '' : 'italic text-gray-400'"
                           x-text="item.publication?.title ?? 'Publikasi telah dihapus'"></p>
                    </x-table.td>

                    <x-table.td>
                        <p class="max-w-xs truncate text-gray-500" :title="item.description" x-text="item.description || '—'"></p>
                    </x-table.td>

                    <x-table.td muted nowrap>
                        <span x-text="item.created_at"></span>
                    </x-table.td>

                    <x-table.td nowrap>
                        <template x-if="item.emailed_at">
                            <x-badge variant="success" icon="check-circle">Terkirim</x-badge>
                        </template>
                        <template x-if="! item.emailed_at">
                            <x-badge variant="danger" icon="exclamation-circle">Gagal</x-badge>
                        </template>
                    </x-table.td>

                    <x-table.td align="right">
                        @can('publications.delete')
                            <x-table.row-actions on-delete="confirming = item.id" />
                        @endcan
                    </x-table.td>
                </tr>
            </template>
        </x-table>

        <x-pagination class="mt-4" />

        <x-modal.confirm show="confirming !== null"
                         on-close="cancelDelete()"
                         title="Hapus catatan unduhan ini?"
                         confirm-label="Hapus"
                         loading="deleting"
                         on-confirm="destroy()">
            Catatan akan dihapus permanen. Berkas publikasinya tidak terpengaruh.
        </x-modal.confirm>
    </div>
</x-app-layout>
