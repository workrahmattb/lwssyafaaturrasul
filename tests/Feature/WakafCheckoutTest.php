<?php

namespace Tests\Feature;

use App\Livewire\DonationFlow;
use App\Models\PaymentMethod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class WakafCheckoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (glob(database_path('migrations/*.php')) as $migration) {
            if (! str_contains($migration, 'change_donation_types_enum')) {
                (require $migration)->up();
            }
        }
        \Illuminate\Support\Facades\Schema::table('donations', function (\Illuminate\Database\Schema\Blueprint $table): void {
            $table->string('type')->change();
        });
        Storage::fake('public');
        Mail::fake();
    }

    private function beginCheckout(): string
    {
        $bank = PaymentMethod::create(['bank_name' => 'BSI', 'account_number' => '123', 'account_name' => 'Test']);
        $form = Livewire::test(DonationFlow::class)
            ->set('amount', '1.500.000')->set('type', 'wakaf_pembangunan')
            ->set('phone', '081234567890')->set('donatur_name', 'Donatur Test')
            ->set('payment_method_id', $bank->id)->call('goToStep2')->assertHasNoErrors();
        $draft = $form->get('draftId');
        $form->assertRedirect(route('wakaf.payment', ['draft' => $draft]));
        $this->assertTrue($form->effects['redirectUsingNavigate']);

        return $draft;
    }

    public function test_checkout_opens_separate_page_and_restores_draft_on_refresh(): void
    {
        $draft = $this->beginCheckout();

        $this->get(route('wakaf.payment', ['draft' => $draft]))->assertOk()
            ->assertSee('Pembayaran Wakaf')->assertSee('1.500.000')->assertDontSee('Form Wakaf');
        $this->get(route('wakaf.payment', ['draft' => $draft]))->assertOk()->assertSee('Donatur Test');
        Livewire::test(DonationFlow::class, ['draft' => $draft])->call('backToStep1')
            ->assertRedirect(route('wakaf.edit', ['draft' => $draft]));
        $this->get(route('wakaf.edit', ['draft' => $draft]))->assertOk()->assertSee('amount-input', false);
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_proof_submission_is_pending_and_cannot_duplicate_on_retry(): void
    {
        $draft = $this->beginCheckout();
        $checkout = Livewire::test(DonationFlow::class, ['draft' => $draft])
            ->set('amount', '999999')->set('donatur_name', 'Tampered')
            ->set('proof_of_transfer', UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))
            ->call('submitDonation')->assertHasNoErrors()->assertSet('step', 3);

        $this->assertDatabaseHas('donations', ['amount' => 1500000, 'status' => 'pending', 'donatur_name' => 'Donatur Test']);
        $checkout->call('submitDonation')->assertSet('step', 3)
            ->call('goToStep2')->assertSet('step', 3);
        $this->assertDatabaseCount('donations', 1);
        $this->get(route('wakaf.payment', ['draft' => $draft]))->assertOk()->assertSee('Jazakumullah');
    }

    public function test_payment_requires_session_owned_draft_and_proof(): void
    {
        $this->get(route('wakaf.payment', ['draft' => (string) Str::uuid()]))->assertRedirect(route('donation'));
        $draft = $this->beginCheckout();
        Livewire::test(DonationFlow::class, ['draft' => $draft])->call('submitDonation')->assertHasErrors(['proof_of_transfer']);
        $this->flushSession();
        $this->get(route('wakaf.payment', ['draft' => $draft]))->assertRedirect(route('donation'));
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_invalid_bank_is_rejected_before_checkout(): void
    {
        Livewire::test(DonationFlow::class)
            ->set('amount', '10000')->set('phone', '081234567890')->set('donatur_name', 'Test')
            ->set('payment_method_id', 999)->call('goToStep2')->assertHasErrors(['payment_method_id']);
    }

    public function test_session_endpoint_returns_token_without_rotating_it_or_caching(): void
    {
        $this->withSession(['_token' => 'existing-test-token'])->get(route('wakaf.session'))
            ->assertOk()->assertJson(['token' => 'existing-test-token']);
        $this->assertStringContainsString('no-store', $this->get(route('wakaf.session'))->headers->get('Cache-Control'));
    }

    public function test_homepage_renders_only_one_wakaf_form(): void
    {
        $response = $this->get(route('donation'))->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'id="amount-input"'));
    }

    public function test_csrf_failure_is_logged_without_private_data_and_remains_rejected(): void
    {
        \Illuminate\Support\Facades\Log::spy();
        $request = \Illuminate\Http\Request::create('/livewire/update', 'POST', ['_token' => 'private-token', 'phone' => '081234567890']);
        $response = app(\Illuminate\Contracts\Debug\ExceptionHandler::class)->render($request, new \Illuminate\Session\TokenMismatchException);

        $this->assertSame(419, $response->getStatusCode());
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once()->with(
            'Session/CSRF request rejected (419)',
            \Mockery::on(fn (array $context): bool => $context['csrf_token_present'] === true
                && $context['session_cookie_present'] === false
                && ! str_contains(json_encode($context), 'private-token')
                && ! str_contains(json_encode($context), '081234567890')),
        );
    }
}
