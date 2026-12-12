<?php

namespace App\Livewire\DashboardBanners;

use App\Exceptions\DashboardBannerException;
use App\Models\DashboardBanner;
use App\Models\DashboardBannerAttachment;
use App\Models\DashboardBannerTarget;
use App\Models\User;
use App\Services\DashboardBannerService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?int $editingBannerId = null;

    public string $template = DashboardBannerService::TEMPLATE_INVITATION;

    public ?string $label = null;

    public string $title = '';

    public ?string $description = null;

    public ?string $button_text = null;

    public ?string $button_url = null;

    public string $button_action = '';

    public bool $button_enabled = false;

    public string $background_color = '#1E3A8A';

    public string $text_color = '#FFFFFF';

    public ?string $gradient_end_color = '#9A3412';

    public string $palette = 'blue';

    public string $gradient_preset = DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;

    public string $invitation_gradient_preset = DashboardBannerService::INVITATION_DEFAULT_GRADIENT;

    public string $quote2_accent_preset = DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;

    public string $quote_layout = '1';


    /**
     * Target aksi unduh Pengumuman: "existing-{id}" untuk lampiran
     * tersimpan atau "new-{index}" untuk file baru pada urutan unggahan.
     */
    public string $download_target = '';

    public string $background_mode = 'color';

    public string $background_position = 'center';

    public ?TemporaryUploadedFile $background_image = null;

    public ?TemporaryUploadedFile $audio = null;

    public bool $remove_background_image = false;

    public bool $remove_audio = false;

    public bool $editingHasBackgroundImage = false;

    public bool $editingHasAudio = false;

    public ?string $starts_at = null;

    public ?string $ends_at = null;


    public int $position = 0;

    /**
     * @var array<string, string|null>
     */
    public array $content = [];

    /**
     * @var array<int, string>
     */
    public array $audiences = [];

    /**
     * @var array<int, TemporaryUploadedFile>
     */
    public array $attachments = [];

    /**
     * @var array<int, int|string>
     */
    public array $remove_attachment_ids = [];

    public bool $hydratingForm = false;

    public function boot(): void
    {
        Gate::authorize('viewAny', DashboardBanner::class);
    }

    private function actor(): User
    {
        /** @var User $actor */
        $actor = Auth::user();

        return $actor;
    }

    private function isChangeManager(): bool
    {
        $actor = $this->actor();

        return $actor->hasRole('Change Manager')
            && $actor->can('banner.manage-any');
    }

    /**
     * @return array<string, string|null>
     */
    private function defaultContent(): array
    {
        return [
            'letter_number' => null,
            'invitation_target' => null,
            'event_date' => null,
            'event_time' => null,
            'location' => null,

            'system_name' => null,
            'version' => null,
            'change_category' => null,
            'download_label' => null,
            'quote_text' => null,
            'author_name' => null,
            'author_unit' => null,
            'quote2_text' => null,
            'quote2_author_name' => null,
            'quote2_author_unit' => null,
        ];
    }

    private function applyPalette(string $palette): void
    {
        $palette = DashboardBannerService::SYSTEM_UPDATE_PALETTES[$palette]
            ?? DashboardBannerService::SYSTEM_UPDATE_PALETTES['blue'];

        $this->background_color = $palette['start'];
        $this->text_color = '#FFFFFF';
    }

    private function applyGradientPreset(string $preset): void
    {
        $preset = DashboardBannerService::ANNOUNCEMENT_GRADIENTS[$preset]
            ?? DashboardBannerService::ANNOUNCEMENT_GRADIENTS[DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT];

        $this->background_color = $preset['start'];
        $this->text_color = '#FFFFFF';
    }

    private function applyInvitationGradientPreset(string $preset): void
    {
        $preset = DashboardBannerService::INVITATION_GRADIENTS[$preset]
            ?? DashboardBannerService::INVITATION_GRADIENTS[DashboardBannerService::INVITATION_DEFAULT_GRADIENT];

        $this->invitation_gradient_preset = array_search(
            $preset,
            DashboardBannerService::INVITATION_GRADIENTS,
            true
        ) ?: DashboardBannerService::INVITATION_DEFAULT_GRADIENT;

        $this->background_color = $preset['start'];
        $this->gradient_end_color = $preset['end'];
        $this->text_color = '#FFFFFF';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTemplate(string $template): void
    {
        if ($this->hydratingForm) {
            return;
        }

        $this->resetValidation();

        $this->content = $this->defaultContent();
        $this->button_action = '';
        $this->button_url = null;
        $this->button_text = null;
        $this->button_enabled = false;
        $this->gradient_end_color = '#9A3412';
        $this->palette = 'blue';
        $this->gradient_preset = DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;
        $this->invitation_gradient_preset = DashboardBannerService::INVITATION_DEFAULT_GRADIENT;
        $this->quote2_accent_preset = DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;
        $this->quote_layout = '1';
        $this->download_target = '';
        $this->background_mode = 'color';
        $this->background_position = 'center';
        $this->background_image = null;
        $this->audio = null;
        $this->remove_background_image = false;
        $this->remove_audio = false;
        $this->editingHasBackgroundImage = false;
        $this->editingHasAudio = false;
        $this->attachments = [];
        $this->remove_attachment_ids = [];

        if ($template === DashboardBannerService::TEMPLATE_QUOTE_TWO) {
            $this->quote_layout = '2';
            $this->label = null;
            $this->title = '';
            $this->description = null;
            $this->background_color = DashboardBannerService::QUOTE_TWO_BACKGROUND;
            $this->text_color = DashboardBannerService::QUOTE_TWO_TEXT;
        } elseif ($template === DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION) {
            $this->label = null;
            $this->title = '';
            $this->description = null;
            $this->background_color = '#E0E7FF';
            $this->text_color = '#1E293B';
        } elseif ($template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE) {
            $this->label = 'Update Sistem';
            $this->applyPalette($this->palette);
        } elseif ($template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT) {
            $this->label = DashboardBannerService::ANNOUNCEMENT_DEFAULT_LABEL;
            $this->title = '';
            $this->description = null;
            $this->button_action = 'attachments';
            $this->button_url = null;
            $this->content['download_label'] = 'Unduh PDF';
            $this->applyGradientPreset($this->gradient_preset);
        } else {
            $this->label = null;
            $this->applyInvitationGradientPreset($this->invitation_gradient_preset);
            $this->button_text = 'Lihat Undangan';
            $this->button_action = 'url';
        }
    }

    public function updatedQuoteLayout(string $layout): void
    {
        if (! in_array($layout, ['1', '2'], true)) {
            $this->quote_layout = '1';

            return;
        }

        if (
            $this->hydratingForm
            || ! in_array($this->template, [
                DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION,
                DashboardBannerService::TEMPLATE_QUOTE_TWO,
            ], true)
        ) {
            return;
        }

        $this->quote_layout = $layout;

        if ($layout === '2') {
            $this->quote2_accent_preset = DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;
            $this->background_color = DashboardBannerService::QUOTE_TWO_BACKGROUND;
            $this->text_color = DashboardBannerService::QUOTE_TWO_TEXT;

            return;
        }

        $this->background_color = '#E0E7FF';
        $this->text_color = '#1E293B';
    }

    public function updatedPalette(string $palette): void
    {
        if (! array_key_exists($palette, DashboardBannerService::SYSTEM_UPDATE_PALETTES)) {
            return;
        }

        $this->applyPalette($palette);
    }

    public function updatedGradientPreset(string $preset): void
    {
        if (! array_key_exists($preset, DashboardBannerService::ANNOUNCEMENT_GRADIENTS)) {
            return;
        }

        $this->applyGradientPreset($preset);
    }

    public function updatedInvitationGradientPreset(string $preset): void
    {
        if (! array_key_exists($preset, DashboardBannerService::INVITATION_GRADIENTS)) {
            return;
        }

        $this->applyInvitationGradientPreset($preset);
    }

    public function updatedButtonEnabled(bool $enabled): void
    {
        if ($this->template !== DashboardBannerService::TEMPLATE_SYSTEM_UPDATE) {
            return;
        }

        if ($enabled) {
            if (blank($this->button_text)) {
                $this->button_text = 'Lihat Detail';
            }

            $this->button_action = 'attachments';
            $this->button_url = null;

            return;
        }

        $this->button_text = null;
        $this->button_url = null;
        $this->button_action = '';
    }

    public function updatedButtonAction(string $action): void
    {
        if ($this->template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT) {
            $this->button_action = 'attachments';
            $this->button_url = null;
            $action = 'attachments';
        }

        if (
            $this->template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE
            && $this->button_enabled
        ) {
            $this->button_action = 'attachments';
            $this->button_url = null;
            $action = 'attachments';
        }

        if ($action === 'attachments') {
            $this->button_url = null;
        }

        if (
            $this->template === DashboardBannerService::TEMPLATE_INVITATION
            && $action === 'url'
        ) {
            $this->attachments = [];
            $this->resetValidation('attachments');
        }

        if (
            $this->template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE
            && $this->button_enabled
            && blank($this->button_text)
        ) {
            $this->button_text = 'Lihat Detail';
        }
    }

    public function updatedAttachments(): void
    {
        $this->validate([
            'attachments.*' => ['file', 'max:'.DashboardBannerService::MAX_ATTACHMENT_KILOBYTES],
        ]);

        $maxAttachments = in_array($this->template, [
            DashboardBannerService::TEMPLATE_INVITATION,
            DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
        ], true)
            ? 1
            : DashboardBannerService::MAX_ATTACHMENTS;

        if (count($this->attachments) > $maxAttachments) {
            $this->addError(
                'attachments',
                'Maksimal '.$maxAttachments.' lampiran per banner.'
            );
        }

        if (
            preg_match('/\Anew-(\d+)\z/', $this->download_target, $matches) === 1
            && (int) $matches[1] >= count($this->attachments)
        ) {
            $this->download_target = '';
        }
    }

    public function updatedBackgroundImage(): void
    {
        $this->validate([
            'background_image' => ['nullable', 'file', 'max:'.DashboardBannerService::MAX_IMAGE_KILOBYTES],
        ]);
    }

    public function updatedAudio(): void
    {
        $this->validate([
            'audio' => ['nullable', 'file', 'max:'.DashboardBannerService::MAX_AUDIO_KILOBYTES],
        ]);
    }

    public function createBanner(): void
    {
        Gate::authorize('create', DashboardBanner::class);

        $this->resetForm();
        $this->showForm = true;
    }

    public function editBanner(int $id): void
    {
        $banner = DashboardBanner::with(['targets', 'detail', 'attachments'])->findOrFail($id);

        Gate::authorize('update', $banner);

        $this->resetForm();

        $this->hydratingForm = true;

        $this->editingBannerId = $banner->id;
        $this->template = $banner->template;
        $this->label = $banner->label;
        $this->title = $banner->title;
        $this->description = $banner->description;
        $this->button_text = $banner->button_text;
        $this->button_url = $banner->button_url;
        $this->button_action = (string) ($banner->button_action ?? ($banner->button_url ? 'url' : ''));

        if ($banner->template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT) {
            $this->button_action = 'attachments';
            $this->button_url = null;
        }

        $this->button_enabled = $banner->template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE
            && $banner->button_action !== null;
        $this->background_color = $banner->background_color;
        $this->text_color = $banner->text_color;
        $this->starts_at = $banner->starts_at?->format('Y-m-d\TH:i');
        $this->ends_at = $banner->ends_at?->format('Y-m-d\TH:i');

        $this->position = (int) $banner->position;

        $detailContent = $banner->detail?->content ?? [];
        $designSettings = $banner->detail?->design_settings ?? [];

        $this->content = array_merge(
            $this->defaultContent(),
            array_intersect_key((array) $detailContent, $this->defaultContent())
        );

        $this->quote_layout = $banner->template === DashboardBannerService::TEMPLATE_QUOTE_TWO
            ? '2'
            : (
                in_array((string) ($designSettings['quote_layout'] ?? '1'), ['1', '2'], true)
                    ? (string) ($designSettings['quote_layout'] ?? '1')
                    : '1'
            );



        if ($banner->template === DashboardBannerService::TEMPLATE_QUOTE_TWO) {
            $this->content['quote_text'] = $detailContent['quote2_text'] ?? null;
            $this->content['author_name'] = $detailContent['quote2_author_name'] ?? null;
            $this->content['author_unit'] = $detailContent['quote2_author_unit'] ?? null;
        }

        $this->gradient_end_color = preg_match(
            '/\A#[0-9A-Fa-f]{6}\z/',
            (string) ($designSettings['background_end'] ?? '')
        )
            ? $designSettings['background_end']
            : '#9A3412';

        $this->palette = array_key_exists(
            (string) ($designSettings['palette'] ?? ''),
            DashboardBannerService::SYSTEM_UPDATE_PALETTES
        )
            ? (string) $designSettings['palette']
            : 'blue';

        $this->gradient_preset = array_key_exists(
            (string) ($designSettings['gradient_preset'] ?? ''),
            DashboardBannerService::ANNOUNCEMENT_GRADIENTS
        )
            ? (string) $designSettings['gradient_preset']
            : DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;

        $this->invitation_gradient_preset = array_key_exists(
            (string) ($designSettings['invitation_gradient_preset'] ?? ''),
            DashboardBannerService::INVITATION_GRADIENTS
        )
            ? (string) $designSettings['invitation_gradient_preset']
            : DashboardBannerService::INVITATION_DEFAULT_GRADIENT;

        if ($banner->template === DashboardBannerService::TEMPLATE_INVITATION) {
            $this->applyInvitationGradientPreset($this->invitation_gradient_preset);
        }

        $this->quote2_accent_preset = array_key_exists(
            (string) ($designSettings['quote2_accent_preset'] ?? ''),
            DashboardBannerService::QUOTE_TWO_ACCENTS
        )
            ? (string) $designSettings['quote2_accent_preset']
            : DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;

        $downloadAttachmentId = isset($designSettings['download_attachment_id'])
            ? (int) $designSettings['download_attachment_id']
            : null;

        $this->download_target = $downloadAttachmentId !== null
            && $banner->attachments->contains('id', $downloadAttachmentId)
                ? 'existing-'.$downloadAttachmentId
                : '';

        $backgroundAttachmentId = isset($designSettings['background_attachment_id'])
            ? (int) $designSettings['background_attachment_id']
            : null;
        $audioAttachmentId = isset($designSettings['audio_attachment_id'])
            ? (int) $designSettings['audio_attachment_id']
            : null;

        $this->background_mode = in_array(
            (string) ($designSettings['background_mode'] ?? ''),
            DashboardBannerService::QUOTE_BACKGROUND_MODES,
            true
        )
            ? (string) $designSettings['background_mode']
            : 'color';

        $this->background_position = in_array(
            (string) ($designSettings['background_position'] ?? ''),
            DashboardBannerService::QUOTE_BACKGROUND_POSITIONS,
            true
        )
            ? (string) $designSettings['background_position']
            : 'center';

        $this->editingHasBackgroundImage = $backgroundAttachmentId !== null
            && $banner->attachments->contains('id', $backgroundAttachmentId);
        $this->editingHasAudio = $audioAttachmentId !== null
            && $banner->attachments->contains('id', $audioAttachmentId);

        if ($this->isChangeManager() && $banner->owner_user_id === null) {
            $this->audiences = $banner->targets
                ->pluck('audience')
                ->all();
        }

        $this->hydratingForm = false;
        $this->showForm = true;
    }

    /**
     * @return array<string, string>
     */
    private function contentForTemplate(string $template): array
    {
        $keys = match ($template) {
            DashboardBannerService::TEMPLATE_INVITATION => [
                'letter_number',
                'invitation_target',
                'event_date',
                'event_time',
                'location',

            ],
            DashboardBannerService::TEMPLATE_SYSTEM_UPDATE => [
                'system_name',
                'version',
                'change_category',
            ],
            DashboardBannerService::TEMPLATE_ANNOUNCEMENT => [
                'download_label',
            ],
            DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION => [
                'quote_text',
                'author_name',
                'author_unit',
            ],
            DashboardBannerService::TEMPLATE_QUOTE_TWO => [
                'quote_text',
                'author_name',
                'author_unit',
            ],
            default => [],
        };

        $content = [];

        foreach ($keys as $key) {
            $value = $this->content[$key] ?? null;

            if (filled($value)) {
                $content[$key] = trim((string) $value);
            }
        }

        if ($template === DashboardBannerService::TEMPLATE_QUOTE_TWO) {
            return array_filter([
                'quote2_text' => $content['quote_text'] ?? null,
                'quote2_author_name' => $content['author_name'] ?? null,
                'quote2_author_unit' => $content['author_unit'] ?? null,
            ], fn ($value): bool => filled($value));
        }

        return $content;
    }

    public function saveBanner(DashboardBannerService $service): void
    {
        $actor = $this->actor();
        $isSystemUpdate = $this->template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE;

        $buttonText = $this->button_text;
        $buttonUrl = $this->button_url;
        $buttonAction = $this->button_action;

        if ($isSystemUpdate && ! $this->button_enabled) {
            $buttonText = null;
            $buttonUrl = null;
            $buttonAction = '';
        }

        if ($buttonAction === 'attachments') {
            $buttonUrl = null;
        }

        $isPengumuman = $this->template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT;

        if ($isPengumuman) {
            $buttonAction = 'attachments';
            $buttonUrl = null;
        }

        $downloadAttachmentId = null;
        $downloadAttachmentIndex = null;

        if ($isPengumuman && preg_match('/\Aexisting-(\d+)\z/', $this->download_target, $matches) === 1) {
            $downloadAttachmentId = (int) $matches[1];
        } elseif ($isPengumuman && preg_match('/\Anew-(\d+)\z/', $this->download_target, $matches) === 1) {
            $downloadAttachmentIndex = (int) $matches[1];
        }

        $data = [
            'template' => $this->template,
            'label' => $this->label,
            'title' => $this->title,
            'description' => $this->description,
            'button_text' => $buttonText,
            'button_url' => $buttonUrl,
            'button_action' => $buttonAction !== '' ? $buttonAction : null,
            'background_color' => $this->background_color,
            'text_color' => $this->text_color,
            'gradient_end_color' => $this->gradient_end_color,
            'palette' => $this->palette,
            'gradient_preset' => $this->gradient_preset,
            'invitation_gradient_preset' => $this->invitation_gradient_preset,
            'quote2_accent_preset' => $this->quote2_accent_preset,
            'quote_layout' => $this->quote_layout,
            'download_attachment_id' => $downloadAttachmentId,
            'download_attachment_index' => $downloadAttachmentIndex,
            'content' => $this->contentForTemplate($this->template),
            'background_mode' => $this->background_mode,
            'background_position' => $this->background_position,
            'background_image' => $this->background_image,
            'audio' => $this->audio,
            'remove_background_image' => $this->remove_background_image,
            'remove_audio' => $this->remove_audio,
            'starts_at' => $this->starts_at ?: null,
            'ends_at' => $this->ends_at ?: null,
            'position' => $this->position,
            'attachments' => $this->attachments,
            'remove_attachment_ids' => $this->remove_attachment_ids,
        ];

        $editingBanner = null;

        if ($this->editingBannerId !== null) {
            $editingBanner = DashboardBanner::findOrFail($this->editingBannerId);
            Gate::authorize('update', $editingBanner);
        }

        if (
            $this->isChangeManager()
            && ($editingBanner === null || $editingBanner->owner_user_id === null)
        ) {
            $data['audiences'] = $this->audiences;
        }


        try {
            if ($editingBanner !== null) {
                $savedBanner = $service->update($actor, $editingBanner, $data);
            } else {
                $savedBanner = $service->create($actor, $data);
            }

            $service->activate($actor, $savedBanner);

            session()->flash(
                'banner-message',
                'Banner berhasil disimpan dan diaktifkan. Periode tayang mengikuti tanggal yang ditentukan.'
            );

            $this->resetForm();
            $this->resetPage();
        } catch (DashboardBannerException $exception) {
            $this->addError('form', $exception->getMessage());
        }
    }

    public function toggleBanner(int $id, DashboardBannerService $service): void
    {
        $banner = DashboardBanner::findOrFail($id);

        try {
            if ($banner->is_active) {
                $service->deactivate($this->actor(), $banner);
                session()->flash('banner-message', 'Banner berhasil dinonaktifkan.');
            } else {
                $service->activate($this->actor(), $banner);
                session()->flash('banner-message', 'Banner berhasil diaktifkan.');
            }
        } catch (DashboardBannerException $exception) {
            $this->addError('form', $exception->getMessage());
        }
    }

    public function deleteBanner(int $id, DashboardBannerService $service): void
    {
        $banner = DashboardBanner::findOrFail($id);

        try {
            $service->delete($this->actor(), $banner);

            session()->flash('banner-message', 'Banner berhasil dihapus.');
            $this->resetPage();
        } catch (DashboardBannerException $exception) {
            $this->addError('form', $exception->getMessage());
        }
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();

        $this->showForm = false;
        $this->editingBannerId = null;

        $this->template = DashboardBannerService::TEMPLATE_INVITATION;
        $this->label = null;
        $this->title = '';
        $this->description = null;
        $this->button_text = null;
        $this->button_url = null;
        $this->button_action = '';
        $this->button_enabled = false;
        $this->background_color = '#1E3A8A';
        $this->text_color = '#FFFFFF';
        $this->gradient_end_color = '#9A3412';
        $this->palette = 'blue';
        $this->gradient_preset = DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;
        $this->invitation_gradient_preset = DashboardBannerService::INVITATION_DEFAULT_GRADIENT;
        $this->applyInvitationGradientPreset($this->invitation_gradient_preset);
        $this->quote2_accent_preset = DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;
        $this->quote_layout = '1';
        $this->download_target = '';
        $this->background_mode = 'color';
        $this->background_position = 'center';
        $this->background_image = null;
        $this->audio = null;
        $this->remove_background_image = false;
        $this->remove_audio = false;
        $this->editingHasBackgroundImage = false;
        $this->editingHasAudio = false;
        $this->starts_at = null;
        $this->ends_at = null;
        $this->position = 0;

        $this->content = $this->defaultContent();
        $this->audiences = [];

        $this->attachments = [];
        $this->remove_attachment_ids = [];

        $this->hydratingForm = false;
    }

    public function render(): View
    {
        $actor = $this->actor();
        $isChangeManager = $this->isChangeManager();

        $banners = DashboardBanner::query()
            ->with(['targets', 'owner'])
            ->when(! $isChangeManager, function (Builder $query) use ($actor): void {
                $query->where('owner_user_id', $actor->id);
            })
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $search = trim($this->search);

                $query->where(function (Builder $filter) use ($search): void {
                    $filter->where('title', 'like', "%{$search}%")
                        ->orWhere('label', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $editingAttachments = $this->editingBannerId === null
            ? collect()
            : DashboardBannerAttachment::query()
                ->where('dashboard_banner_id', $this->editingBannerId)
                ->orderBy('position')
                ->orderBy('id')
                ->get();

        $editingBannerForPreview = $this->editingBannerId === null
            ? null
            : DashboardBanner::query()
                ->with(['creator', 'detail'])
                ->find($this->editingBannerId);

        $editingCreator = $editingBannerForPreview?->creator ?? $actor;
        $editingDesignSettings = $editingBannerForPreview?->detail?->design_settings ?? [];
        $editingBackgroundAttachmentId = isset($editingDesignSettings['background_attachment_id'])
            ? (int) $editingDesignSettings['background_attachment_id']
            : null;
        $editingAudioAttachmentId = isset($editingDesignSettings['audio_attachment_id'])
            ? (int) $editingDesignSettings['audio_attachment_id']
            : null;

        return view('livewire.dashboard-banners.index', [
            'banners' => $banners,
            'editingAttachments' => $editingAttachments,
            'editingCreator' => $editingCreator,
            'editingBackgroundAttachmentId' => $editingBackgroundAttachmentId,
            'editingAudioAttachmentId' => $editingAudioAttachmentId,
            'isChangeManager' => $isChangeManager,
            'templateOptions' => [
                DashboardBannerService::TEMPLATE_INVITATION => 'Undangan',
                DashboardBannerService::TEMPLATE_SYSTEM_UPDATE => 'System Update',
                DashboardBannerService::TEMPLATE_ANNOUNCEMENT => 'Pengumuman',
                DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION => 'Kutipan',
                ...(
                    $this->editingBannerId !== null
                    && $this->template === DashboardBannerService::TEMPLATE_QUOTE_TWO
                        ? [DashboardBannerService::TEMPLATE_QUOTE_TWO => 'Kutipan (data lama)']
                        : []
                ),
            ],
            'accentOptions' => DashboardBannerService::QUOTE_TWO_ACCENTS,
            'paletteOptions' => DashboardBannerService::SYSTEM_UPDATE_PALETTES,
            'gradientOptions' => DashboardBannerService::ANNOUNCEMENT_GRADIENTS,
            'invitationGradientOptions' => DashboardBannerService::INVITATION_GRADIENTS,
            'categoryOptions' => DashboardBannerService::SYSTEM_UPDATE_LABELS,
            'audienceOptions' => [
                DashboardBannerTarget::AUDIENCE_PEMOHON => 'Pemohon',
                DashboardBannerTarget::AUDIENCE_CHANGE_MANAGER => 'Change Manager',
                DashboardBannerTarget::AUDIENCE_APLIKASI => 'Tim Aplikasi',
                DashboardBannerTarget::AUDIENCE_JARINGAN => 'Tim Jaringan',
                DashboardBannerTarget::AUDIENCE_DATABASE => 'Tim Pusat Data',
            ],
        ])->title('Kelola Banner');
    }
}
