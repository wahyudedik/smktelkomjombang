<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $page->title }}
                </h2>
                <p class="text-slate-600 mt-1 text-sm">
                    /{{ $page->slug }}
                </p>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('admin.pages.edit', $page) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
                    {{ __('common.edit') }}
                </a>
                <a href="{{ route('admin.pages.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    {{ __('common.back_to_pages') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Main Content --}}
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6 text-gray-900">
                            @if (!empty($page->excerpt))
                                <p class="text-slate-600 italic mb-4">{{ $page->excerpt }}</p>
                            @endif

                            @if (!empty($page->content))
                                <div class="page-content-body prose max-w-none text-gray-800">
                                    {{-- Konten sudah di-sanitize oleh ContentSanitizer di PageController::store()/update() --}}
                                    {!! $page->content !!}
                                </div>
                            @else
                                <p class="text-gray-500">Belum ada konten.</p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Sidebar: Metadata --}}
                <div class="space-y-6">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('common.page_settings') }}</h3>

                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="text-gray-500">{{ __('common.status') }}</dt>
                                <dd class="mt-1">
                                    @if ($page->status === 'published')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                            {{ ucfirst($page->status) }}
                                        </span>
                                    @elseif ($page->status === 'draft')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                            {{ ucfirst($page->status) }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                            {{ ucfirst($page->status) }}
                                        </span>
                                    @endif
                                </dd>
                            </div>

                            <div>
                                <dt class="text-gray-500">{{ __('common.template') }}</dt>
                                <dd class="mt-1 text-gray-900">{{ $page->template ?? '-' }}</dd>
                            </div>

                            @if (!empty($page->category))
                                <div>
                                    <dt class="text-gray-500">{{ __('common.category') }}</dt>
                                    <dd class="mt-1 text-gray-900">{{ $page->category }}</dd>
                                </div>
                            @endif

                            <div>
                                <dt class="text-gray-500">{{ __('common.author') }}</dt>
                                <dd class="mt-1 text-gray-900">{{ $page->user->name ?? __('common.unknown') }}</dd>
                            </div>

                            <div>
                                <dt class="text-gray-500">{{ __('common.created') }}</dt>
                                <dd class="mt-1 text-gray-900">
                                    {{ optional($page->created_at)->format('d M Y H:i') ?? '-' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-gray-500">{{ __('common.updated') }}</dt>
                                <dd class="mt-1 text-gray-900">
                                    {{ optional($page->updated_at)->format('d M Y H:i') ?? '-' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    @if ($page->status === 'published')
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <a href="{{ route('pages.public.show', $page->slug) }}" target="_blank"
                                class="inline-flex items-center text-blue-600 hover:text-blue-900 text-sm font-medium">
                                {{ __('common.view_public') }}
                                <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
