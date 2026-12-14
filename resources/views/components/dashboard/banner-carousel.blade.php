@props(['banners'])

@if ($banners->isNotEmpty())
    <section aria-labelledby="dashboard-banner-heading" class="dashboard-rise relative">
        <div class="mb-3 flex items-center justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-blue-600">
                    Informasi Dashboard
                </p>
                <h2 id="dashboard-banner-heading" class="mt-0.5 text-base font-bold tracking-tight text-slate-900">
                    Informasi untuk Anda
                </h2>
            </div>

            @if ($banners->count() > 1)
                <span class="shrink-0 text-[11px] font-medium text-slate-500">
                    {{ $banners->count() }} informasi
                </span>
            @endif
        </div>

        <div class="flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain pb-3"
            aria-label="Daftar banner dashboard">
            @foreach ($banners as $banner)
                <article
                    class="relative min-h-[276px] basis-[min(88vw,34rem)] shrink-0 snap-start overflow-hidden rounded-2xl border border-black/5 shadow-sm"
                    aria-label="{{ $banner->title }}">
                    @if ($banner->template === 'invitation')
                        <x-dashboard.banner-invitation :title="$banner->title" :description="$banner->description"
                            :content="$banner->detail?->content ?? []" :design="$banner->detail?->design_settings ?? []"
                            :background-color="$banner->background_color" :text-color="$banner->text_color"
                            :label="$banner->label" :button-text="$banner->button_text"
                            :button-action="$banner->button_action" :button-url="$banner->button_url"
                            :attachments="$banner->attachments" :banner-id="$banner->id" />
                    @elseif ($banner->template === 'system_update')
                        <x-dashboard.banner-system-update :title="$banner->title" :description="$banner->description"
                            :content="$banner->detail?->content ?? []" :design="$banner->detail?->design_settings ?? []"
                            :label="$banner->label" :button-text="$banner->button_text"
                            :button-action="$banner->button_action" :button-url="$banner->button_url"
                            :attachments="$banner->attachments" :banner-id="$banner->id" />
                    @endif
                </article>
            @endforeach
        </div>
    </section>
@endif
