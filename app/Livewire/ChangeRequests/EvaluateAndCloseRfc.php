<?php

namespace App\Livewire\ChangeRequests;

use App\Exceptions\InvalidRfcStatusTransitionException;
use App\Exceptions\RfcClosureException;
use App\Exceptions\RfcEvaluationException;
use App\Models\ChangeRequest;
use App\Models\User;
use App\Services\RfcEvaluationClosureService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class EvaluateAndCloseRfc extends Component
{
    public ChangeRequest $rfc;

    public string $notes = '';

    public bool $confirmed = false;

    protected array $rules = [
        'notes' => 'required|string|min:20|max:1000',
        'confirmed' => 'accepted',
    ];

    protected array $messages = [
        'notes.required' => 'Catatan evaluasi dan penutupan wajib diisi.',
        'notes.min' => 'Catatan evaluasi dan penutupan minimal 20 karakter.',
        'notes.max' => 'Catatan evaluasi dan penutupan maksimal 1.000 karakter.',
        'confirmed.accepted' => 'Konfirmasi kesiapan evaluasi dan penutupan RFC wajib dicentang.',
    ];

    public function mount(ChangeRequest $rfc): void
    {
        $this->authorize('evaluateAndClose', $rfc);

        $this->rfc = $rfc->load([
            'application.opd',
            'submittedBy',
            'implementation.recordedBy',
            'implementation.evaluatedBy',
            'evidences',
        ]);
    }

    public function save(): void
    {
        $this->authorize('evaluateAndClose', $this->rfc);

        $this->validate();

        /** @var User $user */
        $user = Auth::user();

        try {
            app(RfcEvaluationClosureService::class)->recordAndClose($this->rfc, $user, $this->notes);
        } catch (RfcEvaluationException|RfcClosureException|InvalidRfcStatusTransitionException $exception) {
            $this->addError('status', $exception->getMessage());

            return;
        }

        session()->flash('message', "Evaluasi dicatat dan RFC {$this->rfc->displayIdentifier()} berhasil ditutup (Closed).");
        $this->redirect(route('change-requests.show', $this->rfc->id), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.change-requests.evaluate-and-close-rfc')
            ->title('Evaluasi & Tutup RFC - '.$this->rfc->displayIdentifier());
    }
}
