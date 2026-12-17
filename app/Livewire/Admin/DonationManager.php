<?php

namespace App\Livewire\Admin;

use App\Models\Donation;
use App\Models\PaymentMethod;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class DonationManager extends Component
{
    use WithPagination;

    public $filter = 'pending';

    public $search = '';

    public $selectedProof = null;

    #[Locked]
    public ?int $editingId = null;

    public string $donaturName = '';

    public string $phone = '';

    public string $donationDate = '';

    public string $type = '';

    public string $amount = '';

    public ?int $paymentMethodId = null;

    public bool $isAnonymous = false;

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
    }

    public function edit(int $id): void
    {
        $this->cancelEdit();
        $donation = Donation::findOrFail($id);
        $this->editingId = $donation->id;
        $this->donationDate = $donation->created_at->format('Y-m-d');
        $this->donaturName = $donation->donatur_name;
        $this->phone = $donation->phone ?? '';
        $this->type = $donation->type;
        $this->amount = rtrim(rtrim(number_format((float) $donation->amount, 2, ',', '.'), '0'), ',');
        $this->paymentMethodId = $donation->payment_method_id;
        $this->isAnonymous = $donation->is_anonymous;
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'donaturName', 'phone', 'type', 'amount', 'paymentMethodId', 'isAnonymous', 'donationDate');
        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        abort_if($this->editingId === null, 404);
        $normalizedAmount = $this->amount;
        if (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d{1,2})?$|^\d+(?:,\d{1,2})?$/', $normalizedAmount)) {
            $normalizedAmount = str_replace(',', '.', str_replace('.', '', $normalizedAmount));
        }

        $validated = validator([
            'donationDate' => $this->donationDate,
            'donatur_name' => trim($this->donaturName),
            'phone' => $this->phone,
            'type' => $this->type,
            'amount' => $normalizedAmount,
            'payment_method_id' => $this->paymentMethodId,
            'is_anonymous' => $this->isAnonymous,
        ], [
            'donationDate' => ['required', 'date_format:Y-m-d'],
            'donatur_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^[0-9]{10,15}$/'],
            'type' => ['required', Rule::in(['wakaf_pembangunan', 'wakaf_produktif', 'donasi_pendidikan'])],
            'amount' => ['required', 'numeric', 'min:1000', 'max:9999999999999.99', 'decimal:0,2'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'is_anonymous' => ['boolean'],
        ], [], [
            'donationDate' => 'tanggal donasi',
            'donatur_name' => 'nama donatur', 'phone' => 'nomor WhatsApp',
            'type' => 'kategori donasi', 'amount' => 'nominal donasi',
            'payment_method_id' => 'bank',
        ])->validate();

        $donation = Donation::findOrFail($this->editingId);
        [$year, $month, $day] = array_map('intval', explode('-', $validated['donationDate']));
        unset($validated['donationDate']);
        $donation->fill($validated);
        $donation->created_at = $donation->created_at->setDate($year, $month, $day);
        $donation->save();
        $this->cancelEdit();
        session()->flash('success', 'Data donasi berhasil diperbarui.');
    }

    public function approve($id)
    {
        Donation::findOrFail($id)->update(['status' => 'approved']);
        session()->flash('success', 'Donasi berhasil di-approve!');
    }

    public function reject($id)
    {
        Donation::findOrFail($id)->update(['status' => 'rejected']);
        session()->flash('success', 'Donasi berhasil di-reject!');
    }

    public function delete($id)
    {
        Donation::findOrFail($id)->delete();
        session()->flash('success', 'Donasi berhasil dihapus');
    }

    public function setFilter($filter)
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function render()
    {
        $donations = Donation::when($this->filter, function ($query) {
            return $query->where('status', $this->filter);
        })
            ->when($this->search, function ($query) {
                return $query->where('donatur_name', 'like', '%'.$this->search.'%');
            })
            ->with('paymentMethod')
            ->latest()
            ->paginate(10);

        return view('livewire.admin.donation-manager', [
            'donations' => $donations,
            'paymentMethods' => PaymentMethod::orderBy('bank_name')->get(),
        ]);
    }
}
