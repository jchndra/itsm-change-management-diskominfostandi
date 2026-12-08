<?php

namespace App\Livewire\DashboardBanners;

use App\Exceptions\DashboardBannerException;
use App\Models\DashboardBanner;
use App\Models\DashboardBannerTarget;
use App\Models\User;
use App\Services\DashboardBannerService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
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

    public string $template = 'standard';

    public ?string $label = null;

    public string $title = '';

    public ?string $description = null;

    public ?string $button_text = null;

    public ?string $button_url = null;

    public ?string $highlight_text = null;

    public ?string $quote_text = null;

    public string $background_color = '#1E3A8A';

    public string $text_color = '#FFFFFF';

    public ?string $starts_at = null;

    public ?string $ends_at = null;

    public int $position = 0;

    public array $audiences = [];

    public $image = null;

    public $audio = null;

    public bool $remove_image = false;

    public bool $remove_audio = false;

    public bool $editingHasImage = false;

    public bool $editingHasAudio = false;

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

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function createBanner(): void
    {
        Gate::authorize('create', DashboardBanner::class);

        $this->resetForm();
        $this->showForm = true;
    }

    public function editBanner(int $id): void
    {
        $banner = DashboardBanner::with('targets')->findOrFail($id);

        Gate::authorize('update', $banner);

        $this->resetForm();

        $this->editingBannerId = $banner->id;
        $this->template = $banner->template;
        $this->label = $banner->label;
        $this->title = $banner->title;
        $this->description = $banner->description;
        $this->button_text = $banner->button_text;
        $this->button_url = $banner->button_url;
        $this->highlight_text = $banner->highlight_text;
        $this->quote_text = $banner->quote_text;
        $this->background_color = $banner->background_color;
        $this->text_color = $banner->text_color;
        $this->starts_at = $banner->starts_at?->format('Y-m-d\TH:i');
        $this->ends_at = $banner->ends_at?->format('Y-m-d\TH:i');
        $this->position = (int) $banner->position;

        $this->editingHasImage = $banner->image_path !== null;
        $this->editingHasAudio = $banner->audio_path !== null;

        if ($this->isChangeManager() && $banner->owner_user_id === null) {
            $this->audiences = $banner->targets
                ->pluck('audience')
                ->all();
        }

        $this->showForm = true;
    }

    public function saveBanner(DashboardBannerService $service): void
    {
        $actor = $this->actor();

        $data = [
            'template' => $this->template,
            'label' => $this->label,
            'title' => $this->title,
            'description' => $this->description,
            'button_text' => $this->button_text,
            'button_url' => $this->button_url,
            'highlight_text' => $this->highlight_text,
            'quote_text' => $this->quote_text,
            'background_color' => $this->background_color,
            'text_color' => $this->text_color,
            'starts_at' => $this->starts_at ?: null,
            'ends_at' => $this->ends_at ?: null,
            'position' => $this->position,
            'image' => $this->image,
            'audio' => $this->audio,
            'remove_image' => $this->remove_image,
            'remove_audio' => $this->remove_audio,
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
                $service->update($actor, $editingBanner, $data);
                session()->flash('banner-message', 'Banner berhasil diperbarui.');
            } else {
                $service->create($actor, $data);
                session()->flash('banner-message', 'Banner berhasil dibuat dalam status nonaktif.');
            }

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

        $this->template = 'standard';
        $this->label = null;
        $this->title = '';
        $this->description = null;
        $this->button_text = null;
        $this->button_url = null;
        $this->highlight_text = null;
        $this->quote_text = null;
        $this->background_color = '#1E3A8A';
        $this->text_color = '#FFFFFF';
        $this->starts_at = null;
        $this->ends_at = null;
        $this->position = 0;

        $this->audiences = [];

        $this->image = null;
        $this->audio = null;

        $this->remove_image = false;
        $this->remove_audio = false;
        $this->editingHasImage = false;
        $this->editingHasAudio = false;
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

        return view('livewire.dashboard-banners.index', [
            'banners' => $banners,
            'isChangeManager' => $isChangeManager,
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
