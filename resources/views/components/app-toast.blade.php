{{--
    Toast ringan pengganti `alert()` native.

    - Tanpa dependensi (vanilla JS + inline CSS), jadi tetap jalan di layout
      admin (Tailwind) maupun layout publik (Bootstrap, tanpa Alpine/Vite).
    - Didaftarkan sekali per layout: `<x-app-toast />`

    API:
        window.appToast('Pesan berhasil disimpan', 'success');
        window.appAlert('Validasi gagal', 'error');   // alias kompatibel

    Tipe: success | error | warning | info
--}}
<div class="at-root" data-app-toast-root aria-live="polite" aria-atomic="true"></div>

@once
    <style>
        .at-root {
            position: fixed;
            right: 1rem;
            bottom: 1rem;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            width: min(22rem, calc(100% - 2rem));
            pointer-events: none;
        }

        .at-item {
            pointer-events: auto;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            padding: 0.75rem 0.875rem;
            border-radius: 0.5rem;
            border-left: 4px solid #2563eb;
            background: #ffffff;
            color: #0f172a;
            font-size: 0.875rem;
            line-height: 1.45;
            box-shadow: 0 12px 30px -10px rgba(2, 6, 23, 0.4);
            animation: at-slide-in 160ms ease-out;
            overflow-wrap: anywhere;
        }

        .at-item--success {
            border-left-color: #16a34a;
        }

        .at-item--error {
            border-left-color: #dc2626;
        }

        .at-item--warning {
            border-left-color: #d97706;
        }

        .at-item--info {
            border-left-color: #2563eb;
        }

        .at-close {
            margin-left: auto;
            border: 0;
            background: transparent;
            color: #64748b;
            font-size: 1rem;
            line-height: 1;
            cursor: pointer;
            padding: 0 0.125rem;
        }

        .at-close:hover {
            color: #0f172a;
        }

        .dark .at-item {
            background: #1e293b;
            color: #f1f5f9;
        }

        .dark .at-close:hover {
            color: #f8fafc;
        }

        @keyframes at-slide-in {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .at-item {
                animation: none;
            }
        }
    </style>

    <script>
        (function() {
            'use strict';

            var ALLOWED = ['success', 'error', 'warning', 'info'];

            function getRoot() {
                var root = document.querySelector('[data-app-toast-root]');

                if (!root) {
                    root = document.createElement('div');
                    root.className = 'at-root';
                    root.setAttribute('data-app-toast-root', '');
                    root.setAttribute('aria-live', 'polite');
                    document.body.appendChild(root);
                }

                return root;
            }

            function remove(item) {
                if (!item) {
                    return;
                }
                item.style.opacity = '0';
                item.style.transition = 'opacity 120ms ease-out';
                window.setTimeout(function() {
                    if (item.parentNode) {
                        item.parentNode.removeChild(item);
                    }
                }, 140);
            }

            window.appToast = function(message, type) {
                var variant = ALLOWED.indexOf(type) !== -1 ? type : 'info';
                var text = message === null || message === undefined ? '' : String(message);

                if (!text) {
                    return;
                }

                var root = getRoot();
                var item = document.createElement('div');
                item.className = 'at-item at-item--' + variant;
                item.setAttribute('role', variant === 'error' ? 'alert' : 'status');

                var body = document.createElement('span');
                body.textContent = text;
                item.appendChild(body);

                var close = document.createElement('button');
                close.type = 'button';
                close.className = 'at-close';
                close.setAttribute('aria-label', 'Tutup notifikasi');
                close.textContent = '\u00d7';
                close.addEventListener('click', function() {
                    remove(item);
                });
                item.appendChild(close);

                root.appendChild(item);

                window.setTimeout(function() {
                    remove(item);
                }, 4500);
            };

            // Alias agar pemanggilan lama `alert('...')` cukup diganti `appAlert('...', 'error')`.
            window.appAlert = function(message, type) {
                window.appToast(message, type || 'error');
            };
        })();
    </script>
@endonce
