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

    public string $palette = DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE;

    public string $system_update_layout = '1';

    public string $gradient_preset = DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;

    public string $invitation_gradient_preset = DashboardBannerService::INVITATION_DEFAULT_GRADIENT;

    public string $quote2_accent_preset = DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;

    public string $quote_layout = '1';

    public string $invitation_layout = '1';

    public string $announcement_layout = '1';

    public string $announcement_line_preset = DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_DEFAULT_LINE_COLOR;

    public string $background_mode = 'color';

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
            'organizer' => null,

            'system_name' => null,
            'version' => null,
            'change_category' => null,
            'quote_text' => null,
            'author_name' => null,
            'author_unit' => null,
            'quote2_text' => null,
            'quote2_author_name' => null,
            'quote2_author_unit' => null,
        ];
    }

    private function applyPalette(string $paletteKey): void
    {
        $allPalettes = DashboardBannerService::SYSTEM_UPDATE_ALL_PALETTES;
        $palette = $allPalettes[$paletteKey]
            ?? $allPalettes[DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE];

        $this->background_color = $palette['start'];
        $this->text_color = $paletteKey === 'white' ? '#111827' : '#FFFFFF';
    }

    private function applyGradientPreset(string $preset): void
    {
        $availablePresets = DashboardBannerService::ANNOUNCEMENT_GRADIENTS
            + DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS;

        $presetKey = array_key_exists($preset, $availablePresets)
            ? $preset
            : DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;

        $resolvedPreset = $availablePresets[$presetKey];

        $this->background_color = $resolvedPreset['start'];
        $this->text_color = $presetKey === 'white' ? '#111827' : '#FFFFFF';
    }

    private function applyInvitationGradientPreset(string $preset): void
    {
        $presetKey = array_key_exists($preset, DashboardBannerService::INVITATION_ALL_GRADIENTS)
            ? $preset
            : DashboardBannerService::INVITATION_DEFAULT_GRADIENT;

        $resolvedPreset = DashboardBannerService::INVITATION_ALL_GRADIENTS[$presetKey];

        $this->invitation_gradient_preset = $presetKey;
        $this->background_color = $resolvedPreset['start'];
        $this->gradient_end_color = $resolvedPreset['end'];
        $this->text_color = $presetKey === 'layout2_white' ? '#111827' : '#FFFFFF';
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
        $this->palette = DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE;
        $this->system_update_layout = '1';
        $this->gradient_preset = DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;
        $this->invitation_gradient_preset = DashboardBannerService::INVITATION_DEFAULT_GRADIENT;
        $this->quote2_accent_preset = DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;
        $this->quote_layout = '1';
        $this->invitation_layout = '1';
        $this->announcement_layout = '1';
        $this->background_mode = 'color';
        $this->background_image = null;
        $this->audio = null;
        $this->remove_background_image = false;
        $this->remove_audio = false;
        $this->editingHasBackgroundImage = false;
        $this->editingHasAudio = false;
        $this->attachments = [];
        $this->remove_attachment_ids = [];

        if (
            $template === DashboardBannerService::TEMPLATE_QUOTE_MOTIVATION
            && $this->editingBannerId === null
        ) {
            $actor = $this->actor();

            $this->content['author_name'] = mb_substr(trim($actor->name), 0, 120);
            $this->content['author_unit'] = filled($actor->position)
                ? mb_substr(trim($actor->position), 0, 160)
                : null;
        }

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
            $this->background_color = '#D6D6D2';
            $this->text_color = '#1E293B';
        } elseif ($template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE) {
            $this->label = 'Update Sistem';
            $this->description = null;
            $this->applyPalette($this->palette);
        } elseif ($template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT) {
            $this->label = DashboardBannerService::ANNOUNCEMENT_DEFAULT_LABEL;
            $this->title = '';
            $this->description = null;
            $this->button_text = null;
            $this->button_action = 'attachments';
            $this->button_url = null;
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

        $this->background_color = '#D6D6D2';
        $this->text_color = '#1E293B';
    }

    public function updatedPalette(string $palette): void
    {
        $isAllowed = array_key_exists($palette, DashboardBannerService::SYSTEM_UPDATE_PALETTES)
            || (
                $this->editingBannerId !== null
                && array_key_exists($palette, DashboardBannerService::SYSTEM_UPDATE_LEGACY_PALETTES)
            );

        if (! $isAllowed) {
            return;
        }

        $this->applyPalette($palette);
    }

    public function updatedSystemUpdateLayout(string $layout): void
    {
        if (! in_array($layout, ['1', '2'], true)) {
            $this->system_update_layout = '1';

            return;
        }

        if (
            $this->hydratingForm
            || $this->template !== DashboardBannerService::TEMPLATE_SYSTEM_UPDATE
        ) {
            return;
        }

        $this->system_update_layout = $layout;
    }

    public function updatedGradientPreset(string $preset): void
    {
        if (! array_key_exists($preset, DashboardBannerService::ANNOUNCEMENT_GRADIENTS + DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS)) {
            return;
        }

        $this->applyGradientPreset($preset);
    }

    public function updatedInvitationGradientPreset(string $preset): void
    {
        $allowedPresets = $this->invitation_layout === '2'
            ? DashboardBannerService::INVITATION_LAYOUT_TWO_GRADIENTS
            : DashboardBannerService::INVITATION_LAYOUT_ONE_GRADIENTS;

        $isRetainedLegacyPreset = $this->editingBannerId !== null
            && $this->invitation_layout === '1'
            && array_key_exists($preset, DashboardBannerService::INVITATION_LEGACY_GRADIENTS);

        if (! in_array($preset, $allowedPresets, true) && ! $isRetainedLegacyPreset) {
            $fallback = $this->invitation_layout === '2'
                ? DashboardBannerService::INVITATION_LAYOUT_TWO_DEFAULT_GRADIENT
                : DashboardBannerService::INVITATION_DEFAULT_GRADIENT;

            $this->applyInvitationGradientPreset($fallback);

            return;
        }

        $this->applyInvitationGradientPreset($preset);
    }

    public function updatedInvitationLayout(string $layout): void
    {
        if (! in_array($layout, ['1', '2'], true)) {
            $this->invitation_layout = '1';

            return;
        }

        if ($this->hydratingForm || $this->template !== DashboardBannerService::TEMPLATE_INVITATION) {
            return;
        }

        $this->invitation_layout = $layout;

        if ($layout === '2') {
            $preset = in_array(
                $this->invitation_gradient_preset,
                DashboardBannerService::INVITATION_LAYOUT_TWO_GRADIENTS,
                true
            )
                ? $this->invitation_gradient_preset
                : DashboardBannerService::INVITATION_LAYOUT_TWO_DEFAULT_GRADIENT;

            $this->applyInvitationGradientPreset($preset);

            return;
        }

        $preset = in_array(
            $this->invitation_gradient_preset,
            DashboardBannerService::INVITATION_LAYOUT_TWO_GRADIENTS,
            true
        )
            ? DashboardBannerService::INVITATION_DEFAULT_GRADIENT
            : $this->invitation_gradient_preset;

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

        $existingAttachmentCount = $this->editingBannerId === null
            ? 0
            : DashboardBannerAttachment::query()
                ->where('dashboard_banner_id', $this->editingBannerId)
                ->count();

        $maxAttachments = in_array($this->template, [
            DashboardBannerService::TEMPLATE_INVITATION,
            DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
            DashboardBannerService::TEMPLATE_ANNOUNCEMENT,
        ], true)
            ? max(1, $existingAttachmentCount)
            : DashboardBannerService::MAX_ATTACHMENTS;

        if (count($this->attachments) > $maxAttachments) {
            $this->addError(
                'attachments',
                'Maksimal '.$maxAttachments.' lampiran per banner.'
            );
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

        $this->button_enabled = $banner->template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE
            && $this->button_action !== '';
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
            DashboardBannerService::SYSTEM_UPDATE_ALL_PALETTES
        )
            ? (string) $designSettings['palette']
            : DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE;

        $this->system_update_layout = in_array(
            (string) ($designSettings['system_update_layout'] ?? '1'),
            ['1', '2'],
            true
        )
            ? (string) ($designSettings['system_update_layout'] ?? '1')
            : '1';

        $this->gradient_preset = array_key_exists(
            (string) ($designSettings['gradient_preset'] ?? ''),
            DashboardBannerService::ANNOUNCEMENT_GRADIENTS + DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS
        )
            ? (string) $designSettings['gradient_preset']
            : DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;

        $this->announcement_layout = in_array(
            (string) ($designSettings['announcement_layout'] ?? '1'),
            ['1', '2'],
            true
        )
            ? (string) ($designSettings['announcement_layout'] ?? '1')
            : '1';

        $this->announcement_line_preset = array_key_exists(
            (string) ($designSettings['announcement_line_preset'] ?? ''),
            DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LINE_COLORS
                + DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS
        )
            ? (string) $designSettings['announcement_line_preset']
            : DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_DEFAULT_LINE_COLOR;

        if ($banner->template === DashboardBannerService::TEMPLATE_INVITATION) {
            $this->invitation_gradient_preset = array_key_exists(
                (string) ($designSettings['invitation_gradient_preset'] ?? ''),
                DashboardBannerService::INVITATION_ALL_GRADIENTS
            )
                ? (string) $designSettings['invitation_gradient_preset']
                : DashboardBannerService::INVITATION_DEFAULT_GRADIENT;

            $this->invitation_layout = in_array(
                (string) ($designSettings['invitation_layout'] ?? '1'),
                ['1', '2'],
                true
            )
                ? (string) ($designSettings['invitation_layout'] ?? '1')
                : '1';

            $allowedInvitationPresets = $this->invitation_layout === '2'
                ? DashboardBannerService::INVITATION_LAYOUT_TWO_GRADIENTS
                : DashboardBannerService::INVITATION_LAYOUT_ONE_GRADIENTS;

            $isRetainedLegacyPreset = $this->invitation_layout === '1'
                && array_key_exists(
                    $this->invitation_gradient_preset,
                    DashboardBannerService::INVITATION_LEGACY_GRADIENTS
                );

            if (
                ! in_array($this->invitation_gradient_preset, $allowedInvitationPresets, true)
                && ! $isRetainedLegacyPreset
            ) {
                $this->invitation_gradient_preset = $this->invitation_layout === '2'
                    ? DashboardBannerService::INVITATION_LAYOUT_TWO_DEFAULT_GRADIENT
                    : DashboardBannerService::INVITATION_DEFAULT_GRADIENT;
            }

            $this->applyInvitationGradientPreset($this->invitation_gradient_preset);
        }

        $this->quote2_accent_preset = array_key_exists(
            (string) ($designSettings['quote2_accent_preset'] ?? ''),
            DashboardBannerService::QUOTE_TWO_ACCENTS
        )
            ? (string) $designSettings['quote2_accent_preset']
            : DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;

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

        $editingBanner = null;

        if ($this->editingBannerId !== null) {
            $editingBanner = DashboardBanner::findOrFail($this->editingBannerId);
            Gate::authorize('update', $editingBanner);
        }

        $isLegacyUrlButton = $editingBanner !== null
            && $editingBanner->template === $this->template
            && (
                $editingBanner->button_action === 'url'
                || ($editingBanner->button_action === null && filled($editingBanner->button_url))
            )
            && in_array($this->template, [
                DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
                DashboardBannerService::TEMPLATE_ANNOUNCEMENT,
            ], true);

        $buttonText = $this->button_text;
        $buttonUrl = $this->button_url;
        $buttonAction = $this->button_action;

        if ($isSystemUpdate) {
            if (! $this->button_enabled) {
                $buttonText = null;
                $buttonUrl = null;
                $buttonAction = '';
            } else {
                if (blank($buttonText)) {
                    $buttonText = 'Lihat Detail';
                }

                if (! $isLegacyUrlButton) {
                    $buttonAction = 'attachments';
                    $buttonUrl = null;
                } else {
                    $buttonAction = 'url';
                    $buttonUrl = $this->button_url ?: $editingBanner->button_url;
                }
            }
        }

        if ($buttonAction === 'attachments') {
            $buttonUrl = null;
        }

        $isPengumuman = $this->template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT;

        if ($isPengumuman) {
            if ($isLegacyUrlButton) {
                $buttonAction = 'url';
                $buttonUrl = $this->button_url ?: $editingBanner->button_url;
            } else {
                $buttonAction = 'attachments';
                $buttonUrl = null;
            }
        }

        $data = [
            'template' => $this->template,
            'label' => $this->label,
            'title' => $this->title,
            'description' => in_array($this->template, [
                DashboardBannerService::TEMPLATE_INVITATION,
                DashboardBannerService::TEMPLATE_SYSTEM_UPDATE,
            ], true)
                ? ($editingBanner?->template === $this->template ? $editingBanner->description : null)
                : $this->description,
            'button_text' => $buttonText,
            'button_url' => $buttonUrl,
            'button_action' => $buttonAction !== '' ? $buttonAction : null,
            'background_color' => $this->background_color,
            'text_color' => $this->text_color,
            'gradient_end_color' => $this->gradient_end_color,
            'palette' => $this->palette,
            'system_update_layout' => $this->system_update_layout,
            'gradient_preset' => $this->gradient_preset,
            'announcement_layout' => $this->announcement_layout,
            'announcement_line_preset' => $this->announcement_line_preset,
            'invitation_gradient_preset' => $this->invitation_gradient_preset,
            'invitation_layout' => $this->invitation_layout,
            'quote2_accent_preset' => $this->quote2_accent_preset,
            'quote_layout' => $this->quote_layout,

            'content' => $this->contentForTemplate($this->template),
            'background_mode' => $this->background_mode,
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
        } catch (DashboardBannerException $exception) {
            $this->addError('form', $exception->getMessage());

            return;
        }

        try {
            $service->activate($actor, $savedBanner);

            session()->flash(
                'banner-message',
                'Banner berhasil disimpan dan diaktifkan. Periode tayang mengikuti tanggal yang ditentukan.'
            );
        } catch (DashboardBannerException $exception) {
            session()->flash(
                'banner-warning',
                'Banner berhasil disimpan, tetapi belum dapat diaktifkan. '
                .$exception->getMessage()
                .' Nonaktifkan atau hapus banner lain pada audiens terkait, lalu aktifkan banner ini dari daftar.'
            );
        }

        $this->resetForm();
        $this->resetPage();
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
        $this->palette = DashboardBannerService::SYSTEM_UPDATE_DEFAULT_PALETTE;
        $this->system_update_layout = '1';
        $this->gradient_preset = DashboardBannerService::ANNOUNCEMENT_DEFAULT_GRADIENT;
        $this->invitation_gradient_preset = DashboardBannerService::INVITATION_DEFAULT_GRADIENT;
        $this->applyInvitationGradientPreset($this->invitation_gradient_preset);
        $this->quote2_accent_preset = DashboardBannerService::QUOTE_TWO_DEFAULT_ACCENT;
        $this->quote_layout = '1';
        $this->invitation_layout = '1';
        $this->announcement_layout = '1';
        $this->announcement_line_preset = DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_DEFAULT_LINE_COLOR;
        $this->background_mode = 'color';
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

        $paletteOptions = DashboardBannerService::SYSTEM_UPDATE_PALETTES;
        $editingPalette = (string) ($editingDesignSettings['palette'] ?? '');

        if (
            $editingBannerForPreview !== null
            && $this->template === DashboardBannerService::TEMPLATE_SYSTEM_UPDATE
            && array_key_exists($editingPalette, DashboardBannerService::SYSTEM_UPDATE_LEGACY_PALETTES)
        ) {
            $paletteOptions[$editingPalette] = DashboardBannerService::SYSTEM_UPDATE_LEGACY_PALETTES[$editingPalette];
        }

        $gradientOptions = DashboardBannerService::ANNOUNCEMENT_GRADIENTS;
        $editingGradient = (string) ($editingDesignSettings['gradient_preset'] ?? '');

        if (
            $editingBannerForPreview !== null
            && $this->template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT
            && array_key_exists($editingGradient, DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS)
        ) {
            $gradientOptions[$editingGradient] = DashboardBannerService::ANNOUNCEMENT_LEGACY_GRADIENTS[$editingGradient];
        }

        $announcementLineOptions = DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LINE_COLORS;
        $editingLinePreset = (string) ($editingDesignSettings['announcement_line_preset'] ?? '');

        if (
            $editingBannerForPreview !== null
            && $this->template === DashboardBannerService::TEMPLATE_ANNOUNCEMENT
            && array_key_exists(
                $editingLinePreset,
                DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS
            )
        ) {
            $announcementLineOptions[$editingLinePreset] = DashboardBannerService::ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS[$editingLinePreset];
        }

        $invitationGradientOptions = DashboardBannerService::INVITATION_GRADIENTS;
        $editingInvitationPreset = (string) ($editingDesignSettings['invitation_gradient_preset'] ?? '');

        if (
            $editingBannerForPreview !== null
            && $this->template === DashboardBannerService::TEMPLATE_INVITATION
            && array_key_exists($editingInvitationPreset, DashboardBannerService::INVITATION_LEGACY_GRADIENTS)
        ) {
            $invitationGradientOptions[$editingInvitationPreset] = DashboardBannerService::INVITATION_LEGACY_GRADIENTS[$editingInvitationPreset];
        }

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
            'paletteOptions' => $paletteOptions,
            'gradientOptions' => $gradientOptions,
            'announcementLineOptions' => $announcementLineOptions,
            'invitationGradientOptions' => $invitationGradientOptions,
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
