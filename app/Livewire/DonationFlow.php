<?php

namespace App\Livewire;

use App\Mail\NewDonationMail;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class DonationFlow extends Component
{
    use WithFileUploads;

    public $step = 1; // 1: Form, 2: Confirmation, 3: Success

    public $type = 'donasi_pendidikan';

    public $amount;

    public $donatur_name;

    public $phone;

    public $payment_method_id;

    public $is_anonymous = false;

    public $proof_of_transfer;

    #[Locked]
    public $trx_id;

    public $selectedBank;

    #[Locked]
    public ?string $draftId = null;

    #[Locked]
    public bool $checkoutPage = false;

    protected $rules = [
        'type' => 'required|in:wakaf_pembangunan,wakaf_produktif,donasi_pendidikan',
        'amount' => 'required|min:1000',
        'phone' => 'required|min:10|max:15',
        'payment_method_id' => 'required|exists:payment_methods,id',
        'proof_of_transfer' => 'required|mimes:jpeg,jpg,png,pdf|max:2048',
    ];

    public function mount(?string $draft = null): void
    {
        $this->amount = '';
        if ($draft !== null) {
            $this->draftId = $draft;
            $this->checkoutPage = true;
            if (! $this->restoreDraft()) {
                return;
            }
            if (request()->routeIs('wakaf.edit') && $this->step !== 3) {
                $this->step = 1;
            }
        }
    }

    private function restoreDraft(): bool
    {
        $draft = session('wakaf.drafts.'.$this->draftId);
        if (! is_array($draft)) {
            session()->flash('wakaf_notice', 'Sesi pembayaran tidak tersedia. Silakan isi kembali form Wakaf.');
            $this->redirectRoute('donation', navigate: true);

            return false;
        }
        foreach (['type', 'amount', 'donatur_name', 'phone', 'payment_method_id', 'is_anonymous', 'trx_id'] as $field) {
            $this->{$field} = $draft[$field];
        }
        $this->selectedBank = PaymentMethod::find($this->payment_method_id);
        if ($this->selectedBank === null) {
            session()->flash('wakaf_notice', 'Rekening tujuan tidak tersedia. Silakan pilih rekening kembali.');
            $this->redirectRoute('donation', navigate: true);

            return false;
        }
        $this->step = isset($draft['donation_id']) ? 3 : 2;

        return true;
    }

    public function updatedAmount($value)
    {
        // Remove any non-numeric characters and leading zeros
        if (is_string($value)) {
            $this->amount = preg_replace('/[^0-9]/', '', $value);
            $this->amount = ltrim($this->amount, '0');
        }
    }

    public function updatedProofOfTransfer()
    {
        $this->validate([
            'proof_of_transfer' => 'mimes:jpeg,jpg,png,pdf|max:2048',
        ], [
            'proof_of_transfer.mimes' => 'File harus berupa gambar (JPG, PNG) atau PDF',
            'proof_of_transfer.max' => 'Ukuran file maksimal 2MB',
        ]);
    }

    public function goToStep2(): void
    {
        if ($this->draftId !== null && session('wakaf.drafts.'.$this->draftId.'.donation_id')) {
            $this->restoreDraft();
            $this->redirectRoute('wakaf.payment', ['draft' => $this->draftId], navigate: true);

            return;
        }
        // Ensure amount is numeric (remove any formatting dots)
        $this->amount = preg_replace('/[^0-9]/', '', $this->amount);
        $this->amount = ltrim($this->amount, '0');

        $rules = [
            'type' => 'required|in:wakaf_pembangunan,wakaf_produktif,donasi_pendidikan',
            'amount' => ['required', 'numeric', 'min:1000', 'max:9999999999999'],
            'phone' => ['required', 'regex:/^[0-9]{10,15}$/'],
            'payment_method_id' => 'required|exists:payment_methods,id',
            'is_anonymous' => 'boolean',
        ];

        // Only require donatur_name if not anonymous
        if (! $this->is_anonymous) {
            $rules['donatur_name'] = 'required|string|min:3|max:255';
        }

        $this->validate($rules, [
            'type.required' => 'Pilih jenis donasi',
            'amount.required' => 'Nominal donasi harus diisi',
            'amount.min' => 'Nominal minimal Rp 1.000',
            'phone.required' => 'Nomor WhatsApp harus diisi',
            'phone.min' => 'Nomor WhatsApp minimal 10 digit',
            'payment_method_id.required' => 'Pilih bank tujuan',
            'donatur_name.required' => 'Nama donatur harus diisi',
            'donatur_name.min' => 'Nama minimal 3 karakter',
        ]);

        $this->draftId ??= (string) Str::uuid();
        $this->trx_id ??= 'TRX-'.strtoupper(Str::random(12));
        $draft = [];
        foreach (['type', 'amount', 'donatur_name', 'phone', 'payment_method_id', 'is_anonymous', 'trx_id'] as $field) {
            $draft[$field] = $this->{$field};
        }
        session()->put('wakaf.drafts.'.$this->draftId, $draft);
        $this->step = 2;
        $this->redirectRoute('wakaf.payment', ['draft' => $this->draftId], navigate: true);
    }

    public function backToStep1(): void
    {
        if ($this->draftId !== null) {
            $this->redirectRoute('wakaf.edit', ['draft' => $this->draftId], navigate: true);

            return;
        }
        $this->step = 1;
    }

    public function submitDonation(): void
    {
        abort_unless($this->checkoutPage && $this->draftId !== null, 403);
        Cache::lock('wakaf-submit:'.$this->draftId, 30)->block(5, function (): void {
            if (! $this->restoreDraft() || $this->step === 3) {
                return;
            }
            $this->persistDonation();
        });
    }

    private function persistDonation(): void
    {
        // Ensure amount is numeric (remove any formatting dots)
        $this->amount = preg_replace('/[^0-9]/', '', $this->amount);
        $this->amount = ltrim($this->amount, '0');

        // Validate all fields including proof of transfer
        $this->validate([
            'type' => 'required|in:wakaf_pembangunan,wakaf_produktif,donasi_pendidikan',
            'amount' => 'required|numeric|min:1000',
            'phone' => 'required|min:10|max:15',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'proof_of_transfer' => 'required|mimes:jpeg,jpg,png,pdf|max:2048',
        ], [
            'type.required' => 'Pilih jenis donasi',
            'amount.required' => 'Nominal donasi harus diisi',
            'amount.min' => 'Nominal minimal Rp 1.000',
            'phone.required' => 'Nomor WhatsApp harus diisi',
            'phone.min' => 'Nomor WhatsApp minimal 10 digit',
            'payment_method_id.required' => 'Pilih bank tujuan',
            'proof_of_transfer.required' => 'Upload bukti transfer',
            'proof_of_transfer.mimes' => 'File harus berupa gambar (JPG, PNG) atau PDF',
            'proof_of_transfer.max' => 'Ukuran file maksimal 2MB',
        ]);

        // Upload bukti transfer
        $proofPath = $this->proof_of_transfer->store('proof-of-transfer', 'public');

        $donation = Donation::create([
            'trx_id' => $this->trx_id,
            'type' => $this->type,
            'donatur_name' => $this->is_anonymous ? 'Hamba Allah' : $this->donatur_name,
            'amount' => $this->amount,
            'payment_method_id' => $this->payment_method_id,
            'proof_of_transfer' => $proofPath,
            'status' => 'pending',
            'is_anonymous' => $this->is_anonymous,
            'phone' => $this->phone,
        ]);

        session()->put('wakaf.drafts.'.$this->draftId.'.donation_id', $donation->id);

        // Send email notification to admin
        try {
            Mail::to(config('mail.admin_address'))->send(new NewDonationMail($donation));
        } catch (\Exception $e) {
            // Log error but don't fail the donation
            \Log::error('Failed to send donation notification email: '.$e->getMessage());
        }

        // Set selected bank for step 3 display
        $this->selectedBank = PaymentMethod::find($this->payment_method_id);

        $this->step = 3;
    }

    public function render()
    {
        $wakafPembangunanTotal = Donation::where('type', 'wakaf_pembangunan')
            ->where('status', 'approved')->sum('amount');
        $wakafPembangunanCount = Donation::where('type', 'wakaf_pembangunan')
            ->where('status', 'approved')->count();
        $wakafProduktifTotal = Donation::where('type', 'wakaf_produktif')
            ->where('status', 'approved')->sum('amount');
        $wakafProduktifCount = Donation::where('type', 'wakaf_produktif')
            ->where('status', 'approved')->count();
        $donasiPendidikanTotal = Donation::where('type', 'donasi_pendidikan')
            ->where('status', 'approved')->sum('amount');
        $donasiPendidikanCount = Donation::where('type', 'donasi_pendidikan')
            ->where('status', 'approved')->count();
        $featuredCampaigns = Campaign::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            })
            ->orderBy('is_featured', 'desc')
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        return view('livewire.donation-flow', [
            'banks' => PaymentMethod::all(),
            'history' => Donation::where('status', 'approved')
                ->latest()
                ->take(10)
                ->get(),
            'wakafPembangunanTotal' => $wakafPembangunanTotal,
            'wakafPembangunanCount' => $wakafPembangunanCount,
            'wakafProduktifTotal' => $wakafProduktifTotal,
            'wakafProduktifCount' => $wakafProduktifCount,
            'donasiPendidikanTotal' => $donasiPendidikanTotal,
            'donasiPendidikanCount' => $donasiPendidikanCount,
            'featuredCampaigns' => $featuredCampaigns,
        ])->layout($this->checkoutPage ? 'components.layouts.wakaf' : 'donation');
    }
}
