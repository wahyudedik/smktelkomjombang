<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ str_replace(':title', $page->title, __('common.edit_page')) }}
            </h2>
            <a href="{{ route('admin.pages.index') }}"
                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                {{ __('common.back_to_pages') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.pages.update', $page) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                            <!-- Main Content -->
                            <div class="lg:col-span-2 space-y-6">
                                <!-- Title -->
                                <div>
                                    <label for="title" class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.title') }}
                                        *</label>
                                    <input type="text" name="title" id="title"
                                        value="{{ old('title', $page->title) }}"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('title') border-red-500 @enderror"
                                        required>
                                    @error('title')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Content -->
                                <div>
                                    <label for="content" class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.content') }}
                                        *</label>
                                    <textarea name="content" id="content" rows="15"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('content') border-red-500 @enderror"
                                        style="display: none;">{{ old('content', $page->content) }}</textarea>
                                    <div id="content-editor-wrapper"></div>
                                    @error('content')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <!-- Excerpt -->
                                <div>
                                    <label for="excerpt"
                                        class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.excerpt') }}</label>
                                    <textarea name="excerpt" id="excerpt" rows="3"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('excerpt') border-red-500 @enderror">{{ old('excerpt', $page->excerpt) }}</textarea>
                                    <p class="text-gray-500 text-xs mt-1">{{ __('common.brief_description') }}</p>
                                    @error('excerpt')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <!-- Sidebar -->
                            <div class="space-y-6">
                                <!-- Publish Settings -->
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('common.publish_settings') }}</h3>

                                    <!-- Status -->
                                    <div class="mb-4">
                                        <label for="status"
                                            class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.status') }} *</label>
                                        <select name="status" id="status"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('status') border-red-500 @enderror"
                                            required>
                                            <option value="draft"
                                                {{ old('status', $page->status) == 'draft' ? 'selected' : '' }}>{{ __('common.draft') }}
                                            </option>
                                            <option value="published"
                                                {{ old('status', $page->status) == 'published' ? 'selected' : '' }}>
                                                {{ __('common.published') }}</option>
                                            <option value="archived"
                                                {{ old('status', $page->status) == 'archived' ? 'selected' : '' }}>
                                                {{ __('common.archived') }}</option>
                                        </select>
                                        @error('status')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Featured -->
                                    <div class="mb-4">
                                        <label class="flex items-center">
                                            <input type="checkbox" name="is_featured" value="1"
                                                {{ old('is_featured', $page->is_featured) ? 'checked' : '' }}
                                                class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                            <span class="ml-2 text-sm text-gray-700">{{ __('common.featured_page') }}</span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Page Settings -->
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('common.page_settings') }}</h3>

                                    <!-- Template -->
                                    <div class="mb-4">
                                        <label for="template"
                                            class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.template') }} *</label>
                                        <select name="template" id="template"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('template') border-red-500 @enderror"
                                            required>
                                            @foreach ($templates as $key => $name)
                                                <option value="{{ $key }}"
                                                    {{ old('template', $page->template) == $key ? 'selected' : '' }}>
                                                    {{ $name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('template')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Category -->
                                    <div class="mb-4">
                                        <label for="category"
                                            class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.category') }}</label>
                                        <input type="text" name="category" id="category"
                                            value="{{ old('category', $page->category) }}" list="categories"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('category') border-red-500 @enderror">
                                        <datalist id="categories">
                                            @foreach ($categories as $category)
                                                <option value="{{ $category }}">
                                            @endforeach
                                        </datalist>
                                        @error('category')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- Featured Image -->
                                    <div class="mb-4">
                                        <label for="featured_image"
                                            class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.featured_image') }}</label>
                                        @if ($page->featured_image)
                                            <div class="mb-2">
                                                <img src="{{ Storage::url($page->featured_image) }}"
                                                    alt="Current featured image" class="h-20 w-20 object-cover rounded">
                                                <p class="text-xs text-gray-500 mt-1">{{ __('common.current_image') }}</p>
                                            </div>
                                        @endif
                                        <input type="file" name="featured_image" id="featured_image" accept="image/*"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('featured_image') border-red-500 @enderror">
                                        <p class="text-gray-500 text-xs mt-1">{{ __('common.max_size_formats') }}</p>
                                        @error('featured_image')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <!-- SEO Settings -->
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('common.seo_settings') }}</h3>

                                    <!-- SEO Title -->
                                    <div class="mb-4">
                                        <label for="seo_title" class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.seo_title') }}</label>
                                        <input type="text" name="seo_title" id="seo_title"
                                            value="{{ old('seo_title', $page->seo_meta['title'] ?? '') }}"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('seo_title') border-red-500 @enderror">
                                        <p class="text-gray-500 text-xs mt-1">{{ __('common.max_characters') }}</p>
                                        @error('seo_title')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- SEO Description -->
                                    <div class="mb-4">
                                        <label for="seo_description"
                                            class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.seo_description') }}</label>
                                        <textarea name="seo_description" id="seo_description" rows="3"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('seo_description') border-red-500 @enderror">{{ old('seo_description', $page->seo_meta['description'] ?? '') }}</textarea>
                                        <p class="text-gray-500 text-xs mt-1">{{ __('common.max_description_characters') }}</p>
                                        @error('seo_description')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- SEO Keywords -->
                                    <div class="mb-4">
                                        <label for="seo_keywords"
                                            class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.seo_keywords') }}</label>
                                        <input type="text" name="seo_keywords" id="seo_keywords"
                                            value="{{ old('seo_keywords', $page->seo_meta['keywords'] ?? '') }}"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('seo_keywords') border-red-500 @enderror"
                                            placeholder="keyword1, keyword2, keyword3">
                                        <p class="text-gray-500 text-xs mt-1">{{ __('common.comma_separated_keywords') }}</p>
                                        @error('seo_keywords')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <!-- SEO Image (og:image) -->
                                    <div class="mb-4">
                                        <label for="seo_image" class="block text-sm font-medium text-gray-700 mb-1">SEO Image (og:image)</label>
                                        <input type="text" name="seo_image" id="seo_image"
                                            value="{{ old('seo_image', $page->seo_meta['image'] ?? '') }}"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 @error('seo_image') border-red-500 @enderror"
                                            placeholder="https://example.com/images/og.jpg atau pages/images/og.jpg">
                                        <p class="text-gray-500 text-xs mt-1">Gambar untuk share media sosial (og:image). Kosongkan untuk memakai gambar utama halaman.</p>
                                        @error('seo_image')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Menu Settings -->
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ __('common.menu_settings') }}</h3>

                                    <div class="mb-4">
                                        <label class="flex items-center">
                                            <input type="checkbox" name="is_menu" id="is_menu" value="1"
                                                {{ old('is_menu', $page->is_menu) ? 'checked' : '' }}
                                                class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                            <span class="ml-2 text-sm text-gray-700">{{ __('common.add_to_menu') }}</span>
                                        </label>
                                    </div>

                                    <div id="menu-settings" class="space-y-4"
                                        style="display: {{ old('is_menu', $page->is_menu) ? 'block' : 'none' }};">
                                        <div>
                                            <label for="menu_title"
                                                class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.menu_title') }}</label>
                                            <input type="text" name="menu_title" id="menu_title"
                                                value="{{ old('menu_title', $page->menu_title) }}"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <p class="text-sm text-gray-500 mt-1">{{ __('common.leave_empty_use_page_title') }}</p>
                                        </div>

                                        <div>
                                            <label for="menu_position"
                                                class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.menu_position') }}</label>
                                            <select name="menu_position" id="menu_position"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="header"
                                                    {{ old('menu_position', $page->menu_position) == 'header' ? 'selected' : '' }}>
                                                    {{ __('common.header') }}</option>
                                                <option value="footer"
                                                    {{ old('menu_position', $page->menu_position) == 'footer' ? 'selected' : '' }}>
                                                    {{ __('common.footer') }}</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Tema</label>
                                            <input type="hidden" name="theme" value="{{ current_theme() }}">
                                            <div class="w-full px-3 py-2 border border-gray-200 rounded-md bg-gray-100 text-gray-700 text-sm">
                                                🎨 {{ config("themes.available." . current_theme() . ".name", current_theme()) }}
                                            </div>
                                            <p class="text-sm text-gray-500 mt-1">Halaman ini menggunakan tema aktif saat ini</p>
                                        </div>

                                        <div>
                                            <label for="parent_id"
                                                class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.parent_menu') }}</label>
                                            <select name="parent_id" id="parent_id"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                                <option value="">{{ __('common.main_menu_item') }}</option>
                                                @foreach ($parentPages as $parentPage)
                                                    <option value="{{ $parentPage->id }}"
                                                        {{ old('parent_id', $page->parent_id) == $parentPage->id ? 'selected' : '' }}>
                                                        {{ $parentPage->title }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label for="menu_icon"
                                                class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.menu_icon') }}</label>
                                            <input type="text" name="menu_icon" id="menu_icon"
                                                value="{{ old('menu_icon', $page->menu_icon) }}"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                placeholder="fas fa-home">
                                            <p class="text-sm text-gray-500 mt-1">{{ __('common.fontawesome_icon_class') }}</p>
                                        </div>

                                        <div>
                                            <label for="menu_url"
                                                class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.custom_url') }}</label>
                                            <input type="text" name="menu_url" id="menu_url"
                                                value="{{ old('menu_url', $page->menu_url) }}"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                                placeholder="/custom-url or https://external.com">
                                            <p class="text-sm text-gray-500 mt-1">{{ __('common.leave_empty_use_page_url') }}</p>
                                        </div>

                                        <div>
                                            <label for="menu_sort_order"
                                                class="block text-sm font-medium text-gray-700 mb-1">{{ __('common.sort_order') }}</label>
                                            <input type="number" name="menu_sort_order" id="menu_sort_order"
                                                value="{{ old('menu_sort_order', $page->menu_sort_order ?? 0) }}"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>

                                        <div class="flex items-center">
                                            <input type="checkbox" name="menu_target_blank" id="menu_target_blank"
                                                value="1"
                                                {{ old('menu_target_blank', $page->menu_target_blank) ? 'checked' : '' }}
                                                class="rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                            <label for="menu_target_blank" class="ml-2 block text-sm text-gray-700">
                                                {{ __('common.open_in_new_tab') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-8 flex justify-end space-x-4">
                            <a href="{{ route('admin.pages.index') }}"
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                {{ __('common.cancel') }}
                            </a>
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                                {{ __('common.update_page') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- CKEditor 5 (Rich Text Editor - No API key required) -->
    <script src="https://cdn.ckeditor.com/ckeditor5/41.2.1/classic/ckeditor.js"></script>
    <script>
        // ============================================================
        // Laravel upload adapter untuk toolbar CKEditor (imageUpload)
        // Build CDN "classic" TIDAK menyertakan SimpleUploadAdapter,
        // sehingga tombol upload butuh adapter custom yang mendaftar
        // ke FileRepository. Endpoint: admin.pages.upload-image
        // ============================================================
        class LaravelUploadAdapter {
            constructor(loader) {
                this.loader = loader;
                this.xhr = null;
            }

            upload() {
                return new Promise((resolve, reject) => {
                    const data = new FormData();
                    data.append('upload', this.loader.file);

                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    if (!csrfMeta || !csrfMeta.content) {
                        reject(new Error('CSRF token tidak ditemukan (meta csrf-token kosong). Muat ulang halaman.'));
                        return;
                    }

                    this.xhr = new XMLHttpRequest();
                    this.xhr.open('POST', '{{ route("admin.pages.upload-image") }}', true);
                    this.xhr.setRequestHeader('X-CSRF-TOKEN', csrfMeta.content);
                    this.xhr.setRequestHeader('Accept', 'application/json');

                    this.xhr.onload = () => {
                        let response = {};
                        try { response = JSON.parse(this.xhr.responseText || '{}'); } catch (e) { /* response bukan JSON */ }

                        if (this.xhr.status >= 200 && this.xhr.status < 300) {
                            const url = response.url || (response.urls && response.urls.default);
                            if (url) {
                                resolve({ default: url });
                            } else {
                                reject(new Error('URL gambar tidak ditemukan pada response server.'));
                            }
                        } else {
                            reject(new Error(response.message || ('Upload gagal (HTTP ' + this.xhr.status + ').')));
                        }
                    };

                    this.xhr.onerror = () => reject(new Error('Koneksi gagal saat upload gambar.'));
                    this.xhr.send(data);
                });
            }

            abort() {
                if (this.xhr) {
                    this.xhr.abort();
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            let contentEditor = null;

            // Initialize CKEditor on wrapper div instead of textarea
            ClassicEditor
                .create(document.querySelector('#content-editor-wrapper'), {
                    initialData: document.querySelector('#content').value,
                    toolbar: {
                        items: [
                            'heading', '|',
                            'bold', 'italic', 'link', '|',
                            'bulletedList', 'numberedList', '|',
                            'outdent', 'indent', '|',
                            'blockQuote', 'insertTable', '|',
                            'imageUpload', '|',
                            'undo', 'redo'
                        ],
                        shouldNotGroupWhenFull: true
                    },
                    image: {
                        toolbar: [
                            'imageTextAlternative', 'toggleImageCaption', '|',
                            'imageStyle:inline', 'imageStyle:block', 'imageStyle:side'
                        ]
                    },
                    height: 400,
                    language: '{{ app()->getLocale() }}'
                })
                .then(editor => {
                    contentEditor = editor;
                    window.contentEditor = editor;

                    // Daftarkan upload adapter ke FileRepository CKEditor
                    // (build CDN classic tidak menyertakan SimpleUploadAdapter).
                    // Pakai Object.defineProperty agar assignment menjadi own
                    // property yang men-shadow prototype method dengan pasti.
                    try {
                        const fileRepository = editor.plugins.get('FileRepository');
                        Object.defineProperty(fileRepository, 'createAdapter', {
                            value: (loader) => new LaravelUploadAdapter(loader),
                            writable: true,
                            configurable: true,
                            enumerable: false
                        });
                        console.warn('[CKEditor] Upload adapter registered:', '{{ route("admin.pages.upload-image") }}');
                    } catch (adapterError) {
                        console.error('[CKEditor] Gagal mendaftarkan upload adapter:', adapterError);
                    }

                    // Listen for content changes
                    editor.model.document.on('change:data', () => {
                        document.getElementById('content').value = editor.getData();
                    });
                })
                .catch(error => {
                    console.error('Error initializing CKEditor:', error);
                    // Fallback: show textarea if editor fails
                    document.querySelector('#content').style.display = 'block';
                    document.querySelector('#content-editor-wrapper').style.display = 'none';
                });

            // Menu settings toggle
            const menuCheckbox = document.getElementById('is_menu');
            const menuSettings = document.getElementById('menu-settings');

            function toggleMenuSettings() {
                if (menuCheckbox.checked) {
                    menuSettings.style.display = 'block';
                } else {
                    menuSettings.style.display = 'none';
                }
            }

            menuCheckbox.addEventListener('change', toggleMenuSettings);
            toggleMenuSettings(); // Initial check

            // Update textarea before form submit and validate
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (contentEditor) {
                        const editorData = contentEditor.getData();
                        const plainText = editorData.replace(/<[^>]*>/g, '').trim();

                        // Custom validation
                        if (!plainText || plainText === '') {
                            e.preventDefault();
                            if (typeof showError !== 'undefined') {
                                showError('{{ __('common.content_required') }}',
                                    '{{ __('common.please_enter_content') }}');
                            } else {
                                appAlert('{{ __('common.content_required') }}. {{ __('common.please_enter_content') }}',
                                    'error');
                            }
                            return false;
                        }

                        // Sync content to textarea
                        document.getElementById('content').value = editorData;
                        // Remove required attribute to prevent browser validation
                        document.getElementById('content').removeAttribute('required');
                    }
                });
            }
        });
    </script>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Show success message if page was updated
                @if (session('success'))
                    if (typeof showSuccess !== 'undefined') {
                        showSuccess(@json(__('common.success')), @json(session('success')));
                    }
                @endif

                @if (session('error'))
                    if (typeof showError !== 'undefined') {
                        showError(@json(__('common.error')), @json(session('error')));
                    }
                @endif
            });
        </script>
    @endpush
</x-app-layout>
