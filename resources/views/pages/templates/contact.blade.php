{{-- Contact Page Template --}}
<div class="page-template contact">
    <div class="bg-white">
        <!-- Hero Section -->
        <div class="bg-blue-600 py-16">
            <div class="max-w-4xl mx-auto px-4 text-center">
                <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
                    {{ $page->title }}
                </h1>
                @if ($page->excerpt)
                    <p class="text-xl text-blue-100 max-w-2xl mx-auto">
                        {{ $page->excerpt }}
                    </p>
                @endif
            </div>
        </div>

        <!-- Contact Content -->
        <div class="max-w-6xl mx-auto px-4 py-16">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12">
                <!-- Contact Information -->
                <div>
                    <h2 class="text-3xl font-bold text-gray-900 mb-8">Get in Touch</h2>

                    <div class="prose prose-lg max-w-none mb-8">
                        {!! $page->content !!}
                    </div>

                    <!-- Contact Details (from custom fields) -->
                    @if (isset($page->custom_fields['contact_info']))
                        <div class="space-y-6">
                            @if (isset($page->custom_fields['contact_info']['phone']))
                                <div class="flex items-center">
                                    <svg class="w-6 h-6 text-blue-600 mr-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z">
                                        </path>
                                    </svg>
                                    <span
                                        class="text-lg text-gray-700">{{ $page->custom_fields['contact_info']['phone'] }}</span>
                                </div>
                            @endif

                            @if (isset($page->custom_fields['contact_info']['email']))
                                <div class="flex items-center">
                                    <svg class="w-6 h-6 text-blue-600 mr-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                                        </path>
                                    </svg>
                                    <span
                                        class="text-lg text-gray-700">{{ $page->custom_fields['contact_info']['email'] }}</span>
                                </div>
                            @endif

                            @if (isset($page->custom_fields['contact_info']['address']))
                                <div class="flex items-start">
                                    <svg class="w-6 h-6 text-blue-600 mr-4 mt-1" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z">
                                        </path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <span
                                        class="text-lg text-gray-700">{{ $page->custom_fields['contact_info']['address'] }}</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Panel informasi kontak.
                     CATATAN: aplikasi ini TIDAK memiliki endpoint kontak publik
                     (tidak ada route `contact.store`; form kontak di landing page tema
                     telkom/maudu dikirim via WhatsApp/mailto di sisi klien).
                     Karena itu template ini sengaja tidak memuat <form action="...">
                     agar tidak menghasilkan error 500 / RouteNotFoundException. --}}
                <div class="bg-gray-50 p-8 rounded-lg">
                    <h3 class="text-2xl font-bold text-gray-900 mb-6">Hubungi Kami</h3>

                    <div class="space-y-5">
                        <div>
                            <p class="text-sm font-semibold text-gray-500 uppercase mb-1">Alamat</p>
                            <p class="text-gray-800">
                                {{ theme_config('address', 'Alamat sekolah belum diatur') }}</p>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-gray-500 uppercase mb-1">Telepon</p>
                            <p class="text-gray-800">
                                @php($contactPhone = theme_config('phone'))
                                @if ($contactPhone)
                                    <a href="tel:{{ $contactPhone }}"
                                        class="text-blue-600 hover:underline">{{ $contactPhone }}</a>
                                @else
                                    -
                                @endif
                            </p>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-gray-500 uppercase mb-1">Email</p>
                            <p class="text-gray-800">
                                @php($contactEmail = theme_config('email'))
                                @if ($contactEmail)
                                    <a href="mailto:{{ $contactEmail }}"
                                        class="text-blue-600 hover:underline">{{ $contactEmail }}</a>
                                @else
                                    -
                                @endif
                            </p>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-gray-500 uppercase mb-1">Jam Operasional</p>
                            <p class="text-gray-800">
                                {{ theme_config('working_hours.days', 'Senin - Sabtu') }} &bull;
                                {{ theme_config('working_hours.hours', '07:00 - 15:00 WIB') }}
                            </p>
                        </div>
                    </div>

                    @php($contactWhatsapp = theme_config('whatsapp'))
                    @if ($contactWhatsapp)
                        <a href="https://wa.me/{{ ltrim($contactWhatsapp, '+') }}" target="_blank" rel="noopener"
                            class="mt-8 inline-flex items-center justify-center w-full bg-green-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-green-700 transition-colors">
                            <i class="fab fa-whatsapp mr-2"></i> Chat via WhatsApp
                        </a>
                    @endif

                    <p class="mt-6 text-sm text-gray-500">
                        Formulir pesan online belum tersedia. Silakan hubungi kami melalui telepon, email, atau
                        WhatsApp di atas.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
