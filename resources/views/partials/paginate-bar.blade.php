{{--
    Barra de paginación fija en la parte inferior de la página (Escritorio / Paisaje).
    Uso: @include('partials.paginate-bar', ['results' => $variable, 'storageKey' => 'ventas'])
--}}
<div class="paginate-bar-fixed"
    data-perpage="{{ $results->perPage() }}"
    data-currentpage="{{ $results->currentPage() }}"
    data-lastpage="{{ $results->lastPage() }}"
    x-data="{
        perPage:     parseInt($el.dataset.perpage) || 12,
        currentPage: parseInt($el.dataset.currentpage) || 1,
        lastPage:    parseInt($el.dataset.lastpage) || 1,
        pageInput:   parseInt($el.dataset.currentpage) || 1,
        lsKey:       'paginate{{ ucfirst($storageKey) }}',
        cookieKey:   'paginate{{ ucfirst($storageKey) }}',

        init() {
            const isPortrait = document.documentElement.classList.contains('ms-portrait') ||
                               document.documentElement.classList.contains('ms-forced-portrait') ||
                               window.innerWidth < 992;
            if (!isPortrait) {
                if (!window.__msPaginateSynced) {
                    window.__msPaginateSynced = {};
                }
                if (!window.__msPaginateSynced[this.lsKey]) {
                    window.__msPaginateSynced[this.lsKey] = true;
                    const saved = localStorage.getItem(this.lsKey);
                    if (saved) {
                        const val = parseInt(saved, 10);
                        if (val && val > 0 && val <= 200) {
                            document.cookie = `${this.cookieKey}=${val}; path=/; max-age=31536000; SameSite=Lax`;
                            if (val !== this.perPage) {
                                this.perPage = val;
                                $wire.set('perPage', val);
                            }
                        }
                    }
                }
            }

            const self = this;
            const observer = new MutationObserver(() => {
                const el = self.$el;
                const pp = parseInt(el.dataset.perpage, 10);
                const cp = parseInt(el.dataset.currentpage, 10);
                const lp = parseInt(el.dataset.lastpage, 10);
                if (!isNaN(pp)) self.perPage = pp;
                if (!isNaN(cp)) { self.currentPage = cp; self.pageInput = cp; }
                if (!isNaN(lp)) self.lastPage = lp;
            });
            observer.observe(this.$el, { attributes: true, attributeFilter: ['data-perpage', 'data-currentpage', 'data-lastpage'] });
        },

        onlyNumbers(e) {
            if (!/[0-9]/.test(e.key) && !['Backspace','Delete','ArrowLeft','ArrowRight','Tab','Enter'].includes(e.key)) {
                e.preventDefault();
            }
        },

        applyPerPage(el) {
            const val = parseInt(el.value, 10);
            if (val && val > 0 && val <= 200) {
                this.perPage = val;
                localStorage.setItem(this.lsKey, String(val));
                document.cookie = `${this.cookieKey}=${val}; path=/; max-age=31536000; SameSite=Lax`;
                $wire.set('perPage', val);
            } else {
                el.value = this.perPage;
            }
        },

        goToPage(page) {
            if (this.lastPage <= 1) return;
            if (page < 1) page = this.lastPage;
            if (page > this.lastPage) page = 1;
            this.currentPage = page;
            this.pageInput = page;
            $wire.call('gotoPage', page);
        },

        applyPageInput(el) {
            let val = parseInt(el.value, 10);
            if (!val || val < 1) val = 1;
            if (val > this.lastPage) val = this.lastPage;
            this.goToPage(val);
        },

        prevPage() { this.goToPage(this.currentPage <= 1 ? this.lastPage : this.currentPage - 1); },
        nextPage() { this.goToPage(this.currentPage >= this.lastPage ? 1 : this.currentPage + 1); }
    }">

    <div class="paginate-bar-left d-flex align-items-center" style="gap: 12px;">
        <p class="mb-0">Created By <a target="_blank" href="https://dieguitosoft.com">DieguitoSoft.com</a></p>
        @if(function_exists('currentTenant') && currentTenant())
            <span class="d-none d-lg-inline-block text-muted" style="opacity: 0.35;">|</span>
            <span class="d-none d-xl-inline-flex align-items-center text-muted" style="gap: 6px; font-size: 0.76rem;" title="Tienda activa">
                <i class="fa-solid fa-store text-primary" style="font-size: 0.72rem;"></i>
                <span><strong>{{ currentTenant()->name }}</strong></span>
            </span>
        @endif
    </div>

    <div class="paginate-bar-right">
        @if(method_exists($results, 'total'))
            <span class="badge d-none d-sm-inline-block me-1" style="font-size: 0.72rem; padding: 5px 8px; border-radius: 6px; background: var(--ms-surface-elevated, #f1f5f9); border: 1px solid var(--ms-card-border, #e2e8f0); color: var(--ms-text-muted, #64748b); font-weight: 600;">
                {{ $results->total() }} registros
            </span>
        @endif

        {{-- Registros por página --}}
        <input type="text"
            inputmode="numeric"
            x-bind:value="perPage"
            @click="$event.target.select()"
            @keydown="onlyNumbers($event)"
            @keydown.enter="applyPerPage($event.target); $event.target.blur()"
            @blur="applyPerPage($event.target)"
            class="paginate-bar-input"
            title="Registros por página"
            maxlength="3">

        {{-- Anterior --}}
        <button type="button" @click="prevPage()" class="paginate-btn" title="Página anterior">
            <i class="fa-solid fa-chevron-left"></i>
        </button>

        {{-- Página actual (editable) --}}
        <input type="text"
            inputmode="numeric"
            x-model="pageInput"
            @click="$event.target.select()"
            @keydown="onlyNumbers($event)"
            @keydown.enter="applyPageInput($event.target); $event.target.blur()"
            @blur="applyPageInput($event.target)"
            class="paginate-bar-input"
            title="Página actual"
            maxlength="5">

        <span class="paginate-sep">/</span>

        {{-- Total páginas (solo lectura) --}}
        <input type="text"
            x-bind:value="lastPage"
            readonly
            tabindex="-1"
            class="paginate-bar-input paginate-bar-readonly"
            title="Total de páginas">

        {{-- Siguiente --}}
        <button type="button" @click="nextPage()" class="paginate-btn" title="Página siguiente">
            <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>
</div>

<style>
    .footer-wrapper, .ms-footer {
        display: none !important;
    }

    .paginate-bar-fixed {
        position: fixed !important;
        bottom: 0 !important;
        left: 0;
        right: 0 !important;
        top: auto !important;
        z-index: 1030 !important;
        background: var(--ms-surface, #fff);
        border-top: 1px solid var(--ms-card-border, #e0e6ed);
        box-shadow: var(--ms-shadow-sm, 0 -2px 8px rgba(0,0,0,.06));
        height: 48px;
        min-height: 48px;
        max-height: 48px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 20px;
        overflow: hidden;
        transform: translateZ(0) !important;
        will-change: transform, left;
        transition: left 0.22s cubic-bezier(0.4, 0, 0.2, 1), background-color 0.25s ease, border-color 0.25s ease;
    }

    body.ms-tenant-shell .paginate-bar-fixed {
        left: 68px !important;
    }

    .paginate-bar-left p {
        font-size: 0.78rem;
        color: var(--ms-text-muted, #555);
        margin: 0;
    }

    .paginate-bar-left a {
        color: var(--ms-primary, var(--theme-default, #308e87));
        text-decoration: none;
        font-weight: 600;
    }

    .paginate-bar-left a:hover {
        text-decoration: underline;
    }

    .paginate-bar-right {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-left: auto;
    }

    .paginate-bar-input {
        width: 46px;
        height: 30px;
        text-align: center;
        font-size: 0.82rem;
        font-weight: 600;
        border: 1px solid var(--ms-card-border, #ced4da);
        border-radius: 6px;
        padding: 0 4px;
        color: var(--ms-text-main, #333);
        background: var(--ms-input-bg, #fff);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .paginate-bar-input:focus {
        outline: none;
        border-color: var(--ms-primary, var(--theme-default, #308e87));
        box-shadow: 0 0 0 2px var(--ms-primary-glow, rgba(48, 142, 135, 0.2));
    }

    .paginate-bar-readonly {
        background: var(--ms-surface-elevated, #f1f3f5);
        color: var(--ms-text-muted, #888);
        cursor: default;
        border-color: var(--ms-card-border, #e9ecef);
    }

    .paginate-sep {
        font-size: 0.95rem;
        color: var(--ms-text-muted, #aaa);
        line-height: 1;
        padding: 0 2px;
        font-weight: 700;
    }

    .paginate-btn {
        width: 30px;
        height: 30px;
        border: 1px solid var(--ms-card-border, #ced4da);
        border-radius: 6px;
        background: var(--ms-surface-elevated, #fff);
        color: var(--ms-text-main, #333);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 0.78rem;
        transition: all 0.15s ease;
        padding: 0;
    }

    .paginate-btn:hover {
        background: var(--ms-primary, var(--theme-default, #308e87));
        border-color: var(--ms-primary, var(--theme-default, #308e87));
        color: #fff;
    }

    .paginate-btn:active {
        transform: scale(0.94);
    }

    @media (max-width: 991.98px) {
        .paginate-bar-fixed {
            display: none !important;
        }
    }
</style>
