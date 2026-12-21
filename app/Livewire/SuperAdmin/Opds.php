<?php

namespace App\Livewire\SuperAdmin;

use App\Exceptions\OpdException;
use App\Models\Opd;
use App\Models\User;
use App\Services\OpdService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Opds extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    public bool $showCreateModal = false;

    public bool $showDeleteModal = false;

    public ?int $selectedDeleteId = null;

    public string $code = '';

    public string $name = '';

    public string $statusMessage = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Opd::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', Opd::class);

        $this->resetValidation();
        $this->code = '';
        $this->name = '';
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->code = '';
        $this->name = '';
        $this->resetValidation();
    }

    public function create(OpdService $service): void
    {
        Gate::authorize('create', Opd::class);

        $this->code = Str::upper(trim($this->code));
        $this->name = trim($this->name);

        $this->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9-]+$/',
                Rule::unique('opds', 'code'),
            ],
            'name' => ['required', 'string', 'max:255'],
        ], [
            'code.required' => 'Kode OPD wajib diisi.',
            'code.max' => 'Kode OPD maksimal 20 karakter.',
            'code.regex' => 'Kode OPD hanya boleh berisi huruf, angka, dan tanda hubung.',
            'code.unique' => 'Kode OPD sudah digunakan.',
            'name.required' => 'Nama OPD wajib diisi.',
            'name.max' => 'Nama OPD maksimal 255 karakter.',
        ]);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $opd = $service->create($actor, [
                'code' => $this->code,
                'name' => $this->name,
            ]);
        } catch (OpdException $exception) {
            $this->addError('create', $exception->getMessage());

            return;
        }

        $this->closeCreateModal();
        $this->statusMessage = "OPD {$opd->name} ({$opd->code}) berhasil ditambahkan.";
    }

    public function openDeleteModal(int $opdId): void
    {
        $opd = Opd::query()->findOrFail($opdId);

        Gate::authorize('delete', $opd);

        $this->selectedDeleteId = $opd->id;
        $this->resetValidation();
        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->selectedDeleteId = null;
        $this->resetValidation();
    }

    public function delete(OpdService $service): void
    {
        if ($this->selectedDeleteId === null) {
            return;
        }

        $opd = Opd::query()->findOrFail($this->selectedDeleteId);

        Gate::authorize('delete', $opd);

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->delete($actor, $opd);
        } catch (OpdException $exception) {
            $this->addError('delete', $exception->getMessage());

            return;
        }

        $this->closeDeleteModal();
        $this->statusMessage = "OPD {$opd->name} ({$opd->code}) berhasil dihapus.";
    }

    public function render(): View
    {
        $opds = Opd::query()
            ->withCount([
                'users' => fn (Builder $query) => $query->withTrashed(),
                'applications',
            ])
            ->when($this->search !== '', function (Builder $query): void {
                $search = trim($this->search);

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('livewire.super-admin.opds', [
            'opds' => $opds,
            'deletingOpd' => $this->selectedDeleteId === null
                ? null
                : Opd::query()->find($this->selectedDeleteId),
        ])->title('Kelola OPD');
    }
}
