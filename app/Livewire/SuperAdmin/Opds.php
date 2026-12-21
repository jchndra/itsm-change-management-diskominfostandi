<?php

namespace App\Livewire\SuperAdmin;

use App\Enums\OpdCategory;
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

    #[Url(as: 'kategori', history: true)]
    public string $categoryFilter = '';

    #[Url(as: 'status', history: true)]
    public string $statusFilter = '';

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public bool $showToggleModal = false;

    public ?int $editingOpdId = null;

    public ?int $toggleTargetId = null;

    public string $code = '';

    public string $name = '';

    public string $category = '';

    public string $statusMessage = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Opd::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('create', Opd::class);

        $this->resetValidation();
        $this->editingOpdId = null;
        $this->code = '';
        $this->name = '';
        $this->category = '';
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->code = '';
        $this->name = '';
        $this->category = '';
        $this->resetValidation();
    }

    public function create(OpdService $service): void
    {
        Gate::authorize('create', Opd::class);

        $this->code = Str::upper(trim($this->code));
        $this->name = trim($this->name);
        $this->category = trim($this->category);

        $this->validate([
            'code' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9]{2,20}$/',
                Rule::unique('opds', 'code'),
            ],
            'name' => ['required', 'string', 'max:255', Rule::unique('opds', 'name')],
            'category' => ['required', 'string', Rule::in(OpdCategory::values())],
        ], $this->validationMessages());

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $opd = $service->create($actor, [
                'code' => $this->code,
                'name' => $this->name,
                'category' => $this->category,
            ]);
        } catch (OpdException $exception) {
            $this->addError('create', $exception->getMessage());

            return;
        }

        $this->closeCreateModal();
        $this->statusMessage = "OPD {$opd->name} ({$opd->code}) berhasil ditambahkan.";
    }

    public function openEditModal(int $opdId): void
    {
        $opd = Opd::query()->findOrFail($opdId);

        Gate::authorize('update', $opd);

        $this->resetValidation();
        $this->showCreateModal = false;
        $this->editingOpdId = $opd->id;
        $this->code = $opd->code;
        $this->name = $opd->name;
        $this->category = $opd->category?->value ?? '';
        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingOpdId = null;
        $this->code = '';
        $this->name = '';
        $this->category = '';
        $this->resetValidation();
    }

    public function update(OpdService $service): void
    {
        if ($this->editingOpdId === null) {
            return;
        }

        $opd = Opd::query()->findOrFail($this->editingOpdId);

        Gate::authorize('update', $opd);

        $this->code = Str::upper(trim($this->code));
        $this->name = trim($this->name);
        $this->category = trim($this->category);

        $codeChanged = $this->code !== $opd->code;

        if ($codeChanged && $opd->hasIssuedRfcNumbers()) {
            $this->addError('code', 'Kode OPD tidak dapat diubah karena sudah dipakai pada nomor RFC.');

            return;
        }

        $codeRules = ['required', 'string', 'max:20'];

        if ($codeChanged) {
            $codeRules[] = 'regex:/^[A-Z0-9]{2,20}$/';
        }

        $codeRules[] = Rule::unique('opds', 'code')->ignore($opd->id);

        $this->validate([
            'code' => $codeRules,
            'name' => ['required', 'string', 'max:255', Rule::unique('opds', 'name')->ignore($opd->id)],
            'category' => ['required', 'string', Rule::in(OpdCategory::values())],
        ], $this->validationMessages());

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $updatedOpd = $service->update($actor, $opd, [
                'code' => $this->code,
                'name' => $this->name,
                'category' => $this->category,
            ]);
        } catch (OpdException $exception) {
            $this->addError('update', $exception->getMessage());

            return;
        }

        $this->closeEditModal();
        $this->statusMessage = "OPD {$updatedOpd->name} ({$updatedOpd->code}) berhasil diperbarui.";
    }

    public function openToggleModal(int $opdId): void
    {
        $opd = Opd::query()->findOrFail($opdId);

        Gate::authorize('toggleActive', $opd);

        $this->resetValidation();
        $this->toggleTargetId = $opd->id;
        $this->showToggleModal = true;
    }

    public function closeToggleModal(): void
    {
        $this->showToggleModal = false;
        $this->toggleTargetId = null;
        $this->resetValidation();
    }

    public function toggleActive(OpdService $service): void
    {
        if ($this->toggleTargetId === null) {
            return;
        }

        $opd = Opd::query()->findOrFail($this->toggleTargetId);

        Gate::authorize('toggleActive', $opd);

        $activating = ! $opd->is_active;

        /** @var User $actor */
        $actor = Auth::user();

        try {
            $service->setActive($actor, $opd, $activating);
        } catch (OpdException $exception) {
            $this->addError('toggle', $exception->getMessage());

            return;
        }

        $this->closeToggleModal();
        $this->statusMessage = "OPD {$opd->name} berhasil ".($activating ? 'diaktifkan' : 'dinonaktifkan').'.';
    }

    public function render(): View
    {
        $opds = Opd::query()
            ->withCount(['users', 'applications'])
            ->when($this->search !== '', function (Builder $query): void {
                $search = trim($this->search);

                $query->where(function (Builder $query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($this->categoryFilter === 'lainnya', fn (Builder $query) => $query->whereNull('category'))
            ->when(
                $this->categoryFilter !== '' && $this->categoryFilter !== 'lainnya' && OpdCategory::isValid($this->categoryFilter),
                fn (Builder $query) => $query->where('category', $this->categoryFilter)
            )
            ->when($this->statusFilter === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $editingOpd = $this->editingOpdId === null
            ? null
            : Opd::query()->find($this->editingOpdId);

        $togglingOpd = $this->toggleTargetId === null
            ? null
            : Opd::query()->withCount('users')->find($this->toggleTargetId);

        return view('livewire.super-admin.opds', [
            'opds' => $opds,
            'categories' => OpdCategory::cases(),
            'editingOpd' => $editingOpd,
            'editingCodeLocked' => $editingOpd?->hasIssuedRfcNumbers() ?? false,
            'togglingOpd' => $togglingOpd,
        ])->title('Kelola OPD');
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'code.required' => 'Kode OPD wajib diisi.',
            'code.max' => 'Kode OPD maksimal 20 karakter.',
            'code.regex' => 'Kode OPD harus terdiri dari 2–20 karakter berupa huruf atau angka.',
            'code.unique' => 'Kode OPD sudah digunakan.',
            'name.required' => 'Nama OPD wajib diisi.',
            'name.max' => 'Nama OPD maksimal 255 karakter.',
            'name.unique' => 'Nama OPD sudah digunakan.',
            'category.required' => 'Kategori OPD wajib dipilih.',
            'category.in' => 'Kategori OPD tidak valid.',
        ];
    }
}
