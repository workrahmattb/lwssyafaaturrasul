<?php

namespace Tests\Feature;

use App\Livewire\Admin\DonationManager;
use App\Models\Donation;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DonationManagerEditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (glob(database_path('migrations/*.php')) as $migration) {
            if (! str_contains($migration, 'change_donation_types_enum')) {
                (require $migration)->up();
            }
        }
        Schema::table('donations', function (Blueprint $table) {
            $table->string('type')->change();
        });
    }

    private function donation(): Donation
    {
        $bank = PaymentMethod::create(['bank_name' => 'Bank Test', 'account_number' => '123', 'account_name' => 'LWS']);

        return Donation::create([
            'trx_id' => 'EDIT-TEST', 'donatur_name' => 'Donatur Awal', 'phone' => null,
            'type' => 'wakaf_pembangunan', 'amount' => 1500000, 'status' => 'approved',
            'payment_method_id' => $bank->id, 'is_anonymous' => false,
            'proof_of_transfer' => 'proof/test.jpg',
        ]);
    }

    public function test_admin_can_edit_without_changing_transaction_status_proof_or_date(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $donation = $this->donation();
        $createdAt = $donation->created_at;
        $bank = PaymentMethod::create(['bank_name' => 'Bank Baru', 'account_number' => '456', 'account_name' => 'LWS']);

        Livewire::test(DonationManager::class)->set('filter', 'approved')
            ->assertSee('Edit')->call('edit', $donation->id)
            ->assertSet('donaturName', 'Donatur Awal')->assertSet('amount', '1.500.000')
            ->set('donaturName', 'Donatur Baru')->set('phone', '081234567890')
            ->set('amount', '2.500.000,50')->set('type', 'donasi_pendidikan')
            ->set('paymentMethodId', $bank->id)->set('isAnonymous', true)
            ->call('saveEdit')->assertHasNoErrors()->assertSet('editingId', null)
            ->assertSee('Donatur Baru');

        $donation->refresh();
        $this->assertSame('2500000.50', $donation->amount);
        $this->assertSame('donasi_pendidikan', $donation->type);
        $this->assertTrue($donation->is_anonymous);
        $this->assertSame($bank->id, $donation->payment_method_id);
        $this->assertSame('approved', $donation->status);
        $this->assertSame('EDIT-TEST', $donation->trx_id);
        $this->assertSame('proof/test.jpg', $donation->proof_of_transfer);
        $this->assertTrue($createdAt->equalTo($donation->created_at));
        $this->assertDatabaseCount('donations', 1);
    }

    public function test_invalid_edits_do_not_change_saved_donation_and_can_be_corrected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $donation = $this->donation();
        $component = Livewire::test(DonationManager::class)->call('edit', $donation->id)
            ->set('donaturName', ' ')->set('phone', 'bad')->set('type', 'invalid')
            ->set('amount', '999')->set('paymentMethodId', 999999)
            ->call('saveEdit')->assertHasErrors(['donatur_name', 'phone', 'type', 'amount', 'payment_method_id']);
        $this->assertSame('1500000.00', $donation->fresh()->amount);
        $component->set('donaturName', 'Diperbaiki')->set('phone', '')
            ->set('type', 'wakaf_produktif')->set('amount', '1.250.000,25')
            ->set('paymentMethodId', $donation->payment_method_id)
            ->call('saveEdit')->assertHasNoErrors();
        $this->assertSame('1250000.25', $donation->fresh()->amount);
    }

    public function test_admin_can_change_date_preserving_time_and_invalid_date_is_rejected(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $donation = $this->donation();
        $donation->created_at = '2026-12-17 13:25:46';
        $donation->save();
        $component = Livewire::test(DonationManager::class)->call('edit', $donation->id)
            ->assertSet('donationDate', '2026-12-17')
            ->set('donationDate', '2025-02-30')->call('saveEdit')->assertHasErrors(['donationDate']);
        $this->assertSame('2026-12-17 13:25:46', $donation->fresh()->created_at->format('Y-m-d H:i:s'));
        $component->set('donationDate', '2025-02-28')->call('saveEdit')->assertHasNoErrors();
        $this->assertSame('2025-02-28 13:25:46', $donation->fresh()->created_at->format('Y-m-d H:i:s'));
    }

    public function test_cancel_discards_unsaved_changes(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $donation = $this->donation();
        Livewire::test(DonationManager::class)->call('edit', $donation->id)
            ->set('donaturName', 'Belum disimpan')->call('cancelEdit')
            ->assertSet('editingId', null)->assertSet('donaturName', '');
        $this->assertSame('Donatur Awal', $donation->fresh()->donatur_name);
    }

    public function test_guests_and_non_admins_cannot_access_edit_component(): void
    {
        Livewire::test(DonationManager::class)->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => false]));
        Livewire::test(DonationManager::class)->assertForbidden();
    }

    public function test_missing_donation_cannot_be_edited_or_saved(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Livewire::test(DonationManager::class)->call('saveEdit')->assertNotFound();
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::test(DonationManager::class)->call('edit', 999);
    }

    public function test_editing_id_cannot_be_changed_by_client(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $donation = $this->donation();
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        Livewire::test(DonationManager::class)->call('edit', $donation->id)->set('editingId', 999);
    }
}
