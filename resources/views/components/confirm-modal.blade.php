{{--
    Komponen konfirmasi global (framework-agnostic).

    Memakai native <dialog> + Alpine.js sehingga bekerja di layout admin (Tailwind)
    maupun layout publik (Bootstrap) tanpa dependensi modal plugin / rebuild asset.

    Pemakaian:
        <x-confirm-modal />                        (sekali saja per layout)

    Pemicu (otomatis ditangani handler global di bawah):
        <form method="POST" data-confirm="Yakin ingin menghapus data ini?">...</form>
        <a href="..." data-confirm="Yakin ingin melanjutkan?">...</a>

    Atribut opsional:
        data-confirm-title="Konfirmasi Hapus"
        data-confirm-label="Ya, Hapus"
        data-confirm-cancel-label="Tidak"
        data-confirm-variant="danger|warning|primary"

    API JS: window.askConfirm({ title, message, confirmLabel, cancelLabel, variant })
--}}
@props([
    'title' => 'Konfirmasi',
    'message' => 'Apakah Anda yakin?',
    'confirmLabel' => 'Ya, Lanjutkan',
    'cancelLabel' => 'Batal',
    'variant' => 'danger',
])

@php
    $allowedVariants = ['danger', 'warning', 'primary'];
    $defaultVariant = in_array($variant, $allowedVariants, true) ? $variant : 'danger';
@endphp

<div class="cm-root" data-confirm-modal
    x-data="confirmModal({
        title: @js($title),
        message: @js($message),
        confirmLabel: @js($confirmLabel),
        cancelLabel: @js($cancelLabel),
        variant: @js($defaultVariant),
    })">
    <dialog class="cm-dialog" x-ref="dialog" role="dialog" aria-modal="true" :aria-label="title"
        @cancel.prevent="cancel()" @click="if ($event.target === $refs.dialog) cancel()">
        <div class="cm-panel" :class="'cm-panel--' + variant" @click.stop>
            <h2 class="cm-title" x-text="title"></h2>
            <p class="cm-message" x-text="message"></p>
            <div class="cm-actions">
                <button type="button" class="cm-btn cm-btn--cancel" x-ref="cancelButton" @click="cancel()"
                    x-text="cancelLabel"></button>
                <button type="button" class="cm-btn cm-btn--confirm" :class="'cm-btn--' + variant"
                    x-ref="confirmButton" @click="confirm()" x-text="confirmLabel"></button>
            </div>
        </div>
    </dialog>
</div>

@once
    <style>
        .cm-root {
            display: contents;
        }

        dialog.cm-dialog {
            padding: 0;
            border: 0;
            background: transparent;
            max-width: 28rem;
            width: calc(100% - 2rem);
            color: inherit;
            overflow: visible;
        }

        dialog.cm-dialog::backdrop {
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(2px);
        }

        .cm-panel {
            background: #ffffff;
            border-radius: 0.75rem;
            box-shadow: 0 20px 45px -12px rgba(2, 6, 23, 0.45);
            padding: 1.25rem 1.25rem 1rem;
            border-top: 4px solid #dc2626;
        }

        .cm-panel--warning {
            border-top-color: #d97706;
        }

        .cm-panel--primary {
            border-top-color: #2563eb;
        }

        .cm-panel--danger {
            border-top-color: #dc2626;
        }

        .cm-title {
            margin: 0 0 0.5rem;
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.4;
            color: #0f172a;
        }

        .cm-message {
            margin: 0 0 1.25rem;
            font-size: 0.875rem;
            line-height: 1.55;
            color: #475569;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .cm-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        .cm-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            border: 0;
            transition: background-color 150ms ease, color 150ms ease;
        }

        .cm-btn:focus-visible {
            outline: 2px solid #2563eb;
            outline-offset: 2px;
        }

        .cm-btn--cancel {
            background: #f1f5f9;
            color: #334155;
        }

        .cm-btn--cancel:hover {
            background: #e2e8f0;
        }

        .cm-btn--danger {
            background: #dc2626;
            color: #ffffff;
        }

        .cm-btn--danger:hover {
            background: #b91c1c;
        }

        .cm-btn--warning {
            background: #d97706;
            color: #ffffff;
        }

        .cm-btn--warning:hover {
            background: #b45309;
        }

        .cm-btn--primary {
            background: #2563eb;
            color: #ffffff;
        }

        .cm-btn--primary:hover {
            background: #1d4ed8;
        }

        .dark .cm-panel {
            background: #1e293b;
        }

        .dark .cm-title {
            color: #f1f5f9;
        }

        .dark .cm-message {
            color: #cbd5e1;
        }

        .dark .cm-btn--cancel {
            background: #334155;
            color: #e2e8f0;
        }

        .dark .cm-btn--cancel:hover {
            background: #475569;
        }
    </style>

    <script>
        (function() {
            'use strict';

            var CONFIRM_EVENT = 'confirm-modal:request';
            var APPROVED_FLAG = 'confirmApproved';

            var DEFAULTS = {
                title: 'Konfirmasi',
                message: 'Apakah Anda yakin?',
                confirmLabel: 'Ya, Lanjutkan',
                cancelLabel: 'Batal',
                variant: 'danger'
            };

            // ------------------------------------------------------------------
            // Alpine component factory
            // ------------------------------------------------------------------
            window.confirmModal = function(defaults) {
                var base = Object.assign({}, DEFAULTS, defaults || {});

                return {
                    title: base.title,
                    message: base.message,
                    confirmLabel: base.confirmLabel,
                    cancelLabel: base.cancelLabel,
                    variant: base.variant,
                    resolveFn: null,

                    init: function() {
                        var self = this;

                        // Hanya instance pertama yang menjadi pemilik modal
                        if (window.__confirmModalOwner && window.__confirmModalOwner !== this) {
                            return;
                        }
                        window.__confirmModalOwner = this;

                        document.addEventListener(CONFIRM_EVENT, function(event) {
                            self.show(event.detail || {});
                        });
                    },

                    show: function(detail) {
                        var self = this;

                        this.title = detail.title || base.title;
                        this.message = detail.message || base.message;
                        this.confirmLabel = detail.confirmLabel || base.confirmLabel;
                        this.cancelLabel = detail.cancelLabel || base.cancelLabel;
                        this.variant = ['danger', 'warning', 'primary'].indexOf(detail.variant) !== -1 ?
                            detail.variant : base.variant;
                        this.resolveFn = typeof detail.resolve === 'function' ? detail.resolve : null;

                        var dialog = this.$refs.dialog;
                        if (dialog && !dialog.open) {
                            dialog.showModal();
                        }

                        this.$nextTick(function() {
                            if (self.$refs.cancelButton) {
                                self.$refs.cancelButton.focus();
                            }
                        });
                    },

                    finish: function(result) {
                        var fn = this.resolveFn;
                        this.resolveFn = null;

                        var dialog = this.$refs.dialog;
                        if (dialog && dialog.open) {
                            dialog.close();
                        }

                        if (typeof fn === 'function') {
                            fn(result);
                        }
                    },

                    confirm: function() {
                        this.finish(true);
                    },

                    cancel: function() {
                        this.finish(false);
                    }
                };
            };

            // ------------------------------------------------------------------
            // API publik: window.askConfirm(options) -> Promise<boolean>
            // ------------------------------------------------------------------
            window.askConfirm = function(options) {
                var opts = Object.assign({}, DEFAULTS, options || {});

                return new Promise(function(resolve) {
                    var owner = window.__confirmModalOwner;

                    if (!owner) {
                        // Fail-closed: jangan pernah kembali ke dialog native browser
                        if (window.console) {
                            console.error('[confirm-modal] Komponen <x-confirm-modal /> tidak ditemukan di halaman.');
                        }
                        resolve(false);
                        return;
                    }

                    opts.resolve = resolve;
                    owner.show(opts);
                });
            };

            // ------------------------------------------------------------------
            // Helper
            // ------------------------------------------------------------------
            function readOptions(el) {
                var options = {};
                var d = el.dataset || {};

                if (d.confirm) options.message = d.confirm;
                if (d.confirmTitle) options.title = d.confirmTitle;
                if (d.confirmLabel) options.confirmLabel = d.confirmLabel;
                if (d.confirmCancelLabel) options.cancelLabel = d.confirmCancelLabel;
                if (d.confirmVariant) options.variant = d.confirmVariant;

                return options;
            }

            function isSubmitControl(el) {
                if (el.tagName === 'BUTTON') {
                    return (el.getAttribute('type') || 'submit').toLowerCase() === 'submit';
                }
                if (el.tagName === 'INPUT') {
                    return (el.getAttribute('type') || '').toLowerCase() === 'submit';
                }
                return false;
            }

            function submitAfterConfirm(form, submitter) {
                form.dataset[APPROVED_FLAG] = '1';

                if (typeof form.requestSubmit === 'function') {
                    try {
                        form.requestSubmit(submitter || undefined);
                        return;
                    } catch (e) {
                        // fallthrough ke form.submit()
                    }
                }

                form.submit();
            }

            // ------------------------------------------------------------------
            // 1) Intersepsi form[data-confirm]
            // ------------------------------------------------------------------
            document.addEventListener('submit', function(event) {
                var form = event.target;

                if (!form || form.tagName !== 'FORM' || !form.hasAttribute('data-confirm')) {
                    return;
                }

                if (form.dataset[APPROVED_FLAG] === '1') {
                    delete form.dataset[APPROVED_FLAG];
                    return;
                }

                event.preventDefault();

                // Hentikan propagasi agar handler lama (SweetAlert di app.js) tidak ikut tampil
                event.stopPropagation();

                var submitter = event.submitter || null;

                window.askConfirm(readOptions(form)).then(function(ok) {
                    if (!ok) {
                        return;
                    }
                    submitAfterConfirm(form, submitter);
                });
            }, true);

            // ------------------------------------------------------------------
            // 2) Intersepsi link/tombol non-submit dengan data-confirm
            // ------------------------------------------------------------------
            document.addEventListener('click', function(event) {
                var target = event.target;

                if (!target || target.nodeType !== 1) {
                    return;
                }

                var el = target.closest('[data-confirm]');

                if (!el || el.tagName === 'FORM') {
                    return;
                }

                if (el.dataset.confirmBypass === '1') {
                    delete el.dataset.confirmBypass;
                    return;
                }

                var form = el.closest('form');

                // Tombol submit milik form[data-confirm] sudah ditangani listener submit
                if (form && form.hasAttribute('data-confirm') && isSubmitControl(el)) {
                    return;
                }

                var href = el.getAttribute('href');

                if (!href && !form) {
                    return;
                }

                if (href === '#' || href === '') {
                    // Tidak ada tujuan navigasi: biarkan perilaku default
                    if (!form) {
                        return;
                    }
                }

                event.preventDefault();
                event.stopPropagation();

                window.askConfirm(readOptions(el)).then(function(ok) {
                    if (!ok) {
                        return;
                    }

                    if (href && href !== '#') {
                        if (el.target && el.target !== '_self') {
                            window.open(href, el.target);
                        } else {
                            window.location.href = href;
                        }
                        return;
                    }

                    if (form) {
                        submitAfterConfirm(form, isSubmitControl(el) ? el : undefined);
                        return;
                    }

                    el.dataset.confirmBypass = '1';
                    el.click();
                });
            }, true);

            // ------------------------------------------------------------------
            // 3) Kompatibilitas: ubah atribut inline confirm() lama menjadi data-confirm
            // ------------------------------------------------------------------
            function extractConfirmMessage(source) {
                var match = source.match(/confirm\(\s*(?:'([^']*)'|"([^"]*)"|`([^`]*)`)/);

                if (!match) {
                    return null;
                }

                return match[1] !== undefined ? match[1] : (match[2] !== undefined ? match[2] : match[3]);
            }

            function upgradeLegacyInlineConfirms() {
                document.querySelectorAll('[onclick*="confirm("]').forEach(function(el) {
                    var source = el.getAttribute('onclick') || '';
                    var message = extractConfirmMessage(source);

                    el.removeAttribute('onclick');

                    if (message) {
                        el.setAttribute('data-confirm', message);
                    }
                });

                document.querySelectorAll('[onsubmit*="confirm("]').forEach(function(el) {
                    var source = el.getAttribute('onsubmit') || '';
                    var message = extractConfirmMessage(source);

                    el.removeAttribute('onsubmit');

                    if (message) {
                        el.setAttribute('data-confirm', message);
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', upgradeLegacyInlineConfirms);
            } else {
                upgradeLegacyInlineConfirms();
            }
        })();
    </script>
@endonce
