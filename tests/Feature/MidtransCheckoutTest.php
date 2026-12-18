<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\PaymentPage;
use App\Filament\Resources\Billings\Pages\ListBillings;
use App\Models\ApplicationSetting;
use App\Models\Employee;
use App\Models\Foundation;
use App\Models\MidtransTransaction;
use App\Models\PaymentInvoice;
use App\Models\PaymentTransaction;
use App\Models\School;
use App\Models\User;
use App\Services\Payments\MidtransPaymentService;
use App\Services\Payments\SafeLocalPaymentService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MidtransCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private PaymentInvoice $invoice;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        filament()->setCurrentPanel(filament()->getPanel('admin'));
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create([
            'name' => 'Pembayar Test',
            'email' => 'pembayar@example.test',
            'phone_number' => '08123456789',
        ]);
        $admin->assignRole(User::ROLE_ADMIN_INDUK);
        $this->actingAs($admin);
        $foundation = Foundation::query()->create(['name' => Foundation::APPLICATION_NAME, 'code' => Foundation::APPLICATION_CODE, 'is_active' => true]);
        $school = School::query()->create(['foundation_id' => $foundation->id, 'name' => 'MI Test', 'npsn' => '12345678', 'school_level' => 'MI', 'is_active' => true]);
        $this->employee = Employee::factory()->create(['foundation_id' => $foundation->id, 'school_id' => $school->id, 'user_id' => $admin->id]);
        $this->invoice = PaymentInvoice::query()->create([
            'foundation_id' => $foundation->id, 'school_id' => $school->id, 'user_id' => $admin->id,
            'employee_id' => $this->employee->id, 'legacy_invoice_id' => 292, 'invoice_number' => 'INV-TEST',
            'academic_year' => '2026/2027', 'description' => 'Pembayaran SK', 'amount' => 25000, 'status' => 'unpaid',
        ]);
        ApplicationSetting::current()->update(['server_key' => 'SB-Mid-server-test', 'client_key' => 'SB-Mid-client-test']);
    }

    public function test_checkout_uses_settings_and_reuses_order_for_legacy_invoice(): void
    {
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'test-token']),
            'api.sandbox.midtrans.com/*' => Http::response(['transaction_status' => 'pending']),
        ]);
        $first = app(MidtransPaymentService::class)->checkout($this->invoice);
        $second = app(MidtransPaymentService::class)->checkout($this->invoice);
        $this->assertSame($first['token'], $second['token']);
        $this->assertFalse($first['production']);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://app.sandbox.midtrans.com/')
            && $request['transaction_details']['gross_amount'] === 25000
            && ! isset($request['enabled_payments'])
            && $request['page_expiry'] === ['duration' => 24, 'unit' => 'hours']
            && $request['item_details'][0]['id'] === 'invoice-'.$this->invoice->id
            && $request['item_details'][0]['name'] === 'Pembayaran SK'
            && $request['item_details'][0]['price'] === 25000
            && $request['item_details'][0]['quantity'] === 1
            && $request['customer_details']['first_name'] === 'Pembayar Test'
            && $request['customer_details']['phone'] === '08123456789'
            && $request['customer_details']['email'] === 'pembayar@example.test'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:')));
        $this->assertDatabaseCount('midtrans_transactions', 1);
        $this->assertNotSame('test-token', DB::table('midtrans_transactions')->value('snap_token'));
        $this->assertArrayNotHasKey('snap_token', MidtransTransaction::first()->toArray());
    }

    public function test_pay_button_opens_modal_and_dispatches_snap_checkout(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'test-token'])]);
        Livewire::test(PaymentPage::class)
            ->call('openPayment', $this->employee->id)
            ->assertDispatched('open-modal', id: 'payment-checkout')
            ->assertSee('Metode Pembayaran')
            ->assertSee('Bayar melalui Midtrans')
            ->call('payOnline', $this->invoice->id)
            ->assertHasNoErrors()
            ->assertDispatched('midtrans-checkout', token: 'test-token', clientKey: 'SB-Mid-client-test', production: false);
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
    }

    public function test_payment_page_shows_notification_when_old_snap_status_is_ambiguous(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'stale-token']);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Payment not found']], 404)]);

        Livewire::test(PaymentPage::class)
            ->call('openPayment', $this->employee->id)
            ->call('payOnline', $this->invoice->id)
            ->assertNotified('Pembayaran Midtrans belum dapat dibuka');

        $this->assertSame('pending', $transaction->refresh()->transaction_status);
        Http::assertSentCount(1);
    }

    public function test_verified_notification_marks_invoice_paid_once_without_login(): void
    {
        $transaction = $this->transaction();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($this->remoteStatus($transaction))]);
        Auth::logout();
        $payload = $this->notification($transaction);
        $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('payments.midtrans.notification'), $payload)->assertOk();
        $this->assertSame('paid', $this->invoice->refresh()->status);
        $this->assertSame('online_gateway', $this->invoice->payment_method);
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertSame('paid', $transaction->refresh()->transaction_status);
    }

    public function test_invalid_signature_cannot_change_invoice(): void
    {
        $transaction = $this->transaction();
        $payload = $this->notification($transaction);
        $payload['signature_key'] = str_repeat('0', 128);
        $this->postJson(route('payments.midtrans.notification'), $payload)->assertForbidden();
        Http::assertNothingSent();
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
    }

    public function test_notification_cannot_override_verified_pending_status(): void
    {
        $transaction = $this->transaction();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($this->remoteStatus($transaction, 'pending'))]);
        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction) + ['transaction_status' => 'settlement'])->assertOk();
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_notification_rejects_wrong_amount(): void
    {
        $transaction = $this->transaction();
        $status = $this->remoteStatus($transaction);
        $status['gross_amount'] = '1.00';
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($status)]);
        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))->assertUnprocessable();
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
    }

    public function test_local_callback_cannot_modify_online_transaction(): void
    {
        $transaction = $this->transaction();
        $this->expectException(ValidationException::class);
        app(SafeLocalPaymentService::class)->callback($transaction->order_id, 'paid');
    }

    public function test_missing_keys_are_rejected_before_creating_order(): void
    {
        ApplicationSetting::current()->update(['server_key' => null]);
        try {
            app(MidtransPaymentService::class)->checkout($this->invoice);
            $this->fail('Missing keys accepted');
        } catch (ValidationException) {
            Http::assertNothingSent();
            $this->assertDatabaseCount('midtrans_transactions', 0);
        }
    }

    public function test_production_uses_production_endpoint_and_client_key(): void
    {
        ApplicationSetting::current()->update(['server_key' => 'Mid-server-test', 'client_key' => 'Mid-client-test', 'midtrans_is_production' => true]);
        Http::fake(['app.midtrans.com/*' => Http::response(['token' => 'production-token'])]);
        $checkout = app(MidtransPaymentService::class)->checkout($this->invoice);
        $this->assertTrue($checkout['production']);
        $this->assertDatabaseHas('midtrans_transactions', ['source' => 'midtrans_production']);
    }

    public function test_production_keys_with_copy_paste_whitespace_are_normalized(): void
    {
        ApplicationSetting::current()->update([
            'server_key' => "  Mid-server-test\n",
            'client_key' => "\tMid-client-test  ",
            'midtrans_is_production' => true,
        ]);
        Http::fake(['app.midtrans.com/*' => Http::response(['token' => 'production-token'])]);
        $checkout = app(MidtransPaymentService::class)->checkout($this->invoice);
        $this->assertSame('Mid-client-test', $checkout['clientKey']);
        $this->assertTrue($checkout['production']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Basic '.base64_encode('Mid-server-test:')));
    }

    public function test_production_keys_with_sandbox_setting_explain_saved_mode_without_sending_request(): void
    {
        ApplicationSetting::current()->update([
            'server_key' => 'Mid-server-test',
            'client_key' => 'Mid-client-test',
            'midtrans_is_production' => false,
        ]);
        try {
            app(MidtransPaymentService::class)->checkout($this->invoice);
            $this->fail('A mismatched mode must not silently enable real payments');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('mode tersimpan Sandbox', $exception->errors()['payment'][0]);
            Http::assertNothingSent();
        }
    }

    public function test_other_school_admin_cannot_create_checkout(): void
    {
        $user = User::factory()->create();
        $user->assignRole(User::ROLE_ADMIN_SEKOLAH_MADRASAH);
        $this->actingAs($user);
        $this->expectException(AuthorizationException::class);
        app(MidtransPaymentService::class)->checkout($this->invoice);
    }

    public function test_timeout_keeps_same_reserved_order_for_retry(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::failedConnection()]);
        foreach ([1, 2] as $attempt) {
            try {
                app(MidtransPaymentService::class)->checkout($this->invoice);
                $this->fail('Expected checkout error');
            } catch (ValidationException) {
                $this->assertDatabaseCount('midtrans_transactions', 1);
            }
        }
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
    }

    public function test_pending_local_settlement_is_reconciled_without_duplicate_payment(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'legacy-token']);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($this->remoteStatus($transaction))]);

        try {
            app(MidtransPaymentService::class)->checkout($this->invoice);
            $this->fail('A settled pending transaction must not open another checkout.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('sudah diterima', $exception->errors()['payment'][0]);
        }

        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->invoice->refresh()->status);
        $this->assertSame('paid', $transaction->refresh()->transaction_status);
        $this->assertDatabaseCount('payment_transactions', 1);
        Http::assertSentCount(1);
    }

    public function test_expired_pending_transaction_gets_new_snap_token(): void
    {
        $old = $this->transaction();
        $old->update(['snap_token' => 'expired-token']);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response($this->remoteStatus($old, 'expire')),
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'fresh-snap-token']),
        ]);

        $checkout = app(MidtransPaymentService::class)->checkout($this->invoice);

        $this->assertSame('fresh-snap-token', $checkout['token']);
        $this->assertSame('expired', $old->refresh()->transaction_status);
        $this->assertDatabaseCount('midtrans_transactions', 2);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://app.sandbox.midtrans.com/')
            && ! isset($request['enabled_payments']));
    }

    public function test_404_with_unexpired_snap_session_does_not_create_replacement(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'active-token', 'expiry_time' => now()->addHour()]);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Payment not found']], 404),
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'must-not-be-created']),
        ]);

        try {
            app(MidtransPaymentService::class)->checkout($this->invoice);
            $this->fail('An ambiguous 404 must not create a replacement payment.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('belum dapat dipastikan', $exception->errors()['payment'][0]);
        }

        $this->assertSame('pending', $transaction->refresh()->transaction_status);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        Http::assertSentCount(1);
    }

    public function test_404_after_local_snap_page_expiry_still_requires_remote_verification(): void
    {
        $old = $this->transaction();
        $old->update(['snap_token' => 'expired-page-token', 'expiry_time' => now()->subMinute()]);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Payment not found']], 404),
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'must-not-be-created']),
        ]);

        try {
            app(MidtransPaymentService::class)->checkout($this->invoice);
            $this->fail('Local page expiry must not replace a token without remote verification.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('belum dapat dipastikan', $exception->errors()['payment'][0]);
        }

        $this->assertSame('pending', $old->refresh()->transaction_status);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        Http::assertSentCount(1);
    }

    public function test_controlled_cancel_rechecks_404_before_marking_session_cancelled(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'stale-token']);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::sequence()
                ->push(['error_messages' => ['Payment not found']], 404)
                ->push(['error_messages' => ['Payment not found']], 404),
            'app.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction has been canceled',
                'canceled_at' => '2026-12-15 10:00:00',
            ]),
        ]);

        $result = app(MidtransPaymentService::class)->reconcilePendingSession($transaction->order_id, true);

        $this->assertSame('cancelled_session', $result);
        $this->assertSame('cancelled', $transaction->refresh()->transaction_status);
        $this->assertSame('cancel_confirmed', $transaction->raw_status_snapshot['snap_session_reconciliation']['action']);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/snap/v1/transactions/stale-token/cancel')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:')));
        Http::assertSentCount(3);
    }

    public function test_controlled_cancel_reconciles_settlement_without_replacement(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'stale-settled-token']);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::sequence()
                ->push(['error_messages' => ['Payment not found']], 404)
                ->push($this->remoteStatus($transaction)),
            'app.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction has been canceled',
                'canceled_at' => '2026-12-15 10:00:00',
            ]),
        ]);

        $result = app(MidtransPaymentService::class)->reconcilePendingSession($transaction->order_id, true);

        $this->assertSame('reconciled_settlement', $result);
        $this->assertSame('paid', $transaction->refresh()->transaction_status);
        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->invoice->refresh()->status);
        $this->assertDatabaseCount('payment_transactions', 1);
        Http::assertSentCount(3);
    }

    public function test_controlled_cancel_in_progress_holds_pending_session(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'in-progress-token']);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Payment not found']], 404),
            'app.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '409',
                'status_message' => 'Transaction is on progress',
            ], 409),
        ]);

        $result = app(MidtransPaymentService::class)->reconcilePendingSession($transaction->order_id, true);

        $this->assertSame('cancellation_in_progress', $result);
        $this->assertSame('pending', $transaction->refresh()->transaction_status);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        Http::assertSentCount(2);
    }

    public function test_controlled_cancel_token_not_found_holds_without_replacement(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'missing-token']);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Payment not found']], 404),
            'app.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '404',
                'status_message' => 'token not found',
            ], 404),
        ]);

        $result = app(MidtransPaymentService::class)->reconcilePendingSession($transaction->order_id, true);

        $this->assertSame('token_not_found', $result);
        $this->assertSame('pending', $transaction->refresh()->transaction_status);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        Http::assertSentCount(2);
    }

    public function test_controlled_cancel_api_failure_holds_without_replacement(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'uncertain-token']);
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Payment not found']], 404),
            'app.sandbox.midtrans.com/*' => Http::response(['status_message' => 'temporary failure'], 503),
        ]);

        $result = app(MidtransPaymentService::class)->reconcilePendingSession($transaction->order_id, true);

        $this->assertSame('status_unknown', $result);
        $this->assertSame('pending', $transaction->refresh()->transaction_status);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        Http::assertSentCount(2);
    }

    public function test_remote_pending_reuses_valid_token_without_new_order(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'active-qris-token', 'expiry_time' => now()->addHour()]);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['transaction_status' => 'pending'])]);

        $checkout = app(MidtransPaymentService::class)->checkout($this->invoice);

        $this->assertSame('active-qris-token', $checkout['token']);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        Http::assertSentCount(1);
    }

    public function test_status_api_failure_does_not_replace_existing_token(): void
    {
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'unverified-token', 'expiry_time' => now()->addHour()]);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::failedConnection()]);

        try {
            app(MidtransPaymentService::class)->checkout($this->invoice);
            $this->fail('An unavailable status API must not create a replacement payment.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('tidak dapat diverifikasi', $exception->errors()['payment'][0]);
        }

        $this->assertSame('pending', $transaction->refresh()->transaction_status);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        Http::assertSentCount(1);
    }

    public function test_capture_with_fraud_challenge_does_not_mark_invoice_paid(): void
    {
        $transaction = $this->transaction();
        $status = $this->remoteStatus($transaction, 'capture') + ['fraud_status' => 'challenge'];
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($status)]);
        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))->assertOk();
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_old_pending_notification_cannot_revert_paid_invoice(): void
    {
        $transaction = $this->transaction();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::sequence()
            ->push($this->remoteStatus($transaction))
            ->push($this->remoteStatus($transaction, 'pending'))]);
        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))->assertOk();
        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))->assertOk();
        $this->assertSame('paid', $this->invoice->refresh()->status);
        $this->assertSame('paid', $transaction->refresh()->transaction_status);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_paid_invoice_cannot_create_checkout(): void
    {
        $this->invoice->update(['status' => 'paid']);
        $this->expectException(ValidationException::class);
        app(MidtransPaymentService::class)->checkout($this->invoice);
    }

    public function test_unpaid_invoice_with_previous_payment_uses_remaining_amount(): void
    {
        PaymentTransaction::query()->create([
            'payment_invoice_id' => $this->invoice->id,
            'legacy_payment_id' => 123,
            'amount' => 10000,
            'status' => 'paid',
        ]);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'remaining-token'])]);

        app(MidtransPaymentService::class)->checkout($this->invoice);

        Http::assertSent(fn ($request) => $request['transaction_details']['gross_amount'] === 15000);
    }

    public function test_checkout_uses_remaining_amount_after_partial_payment(): void
    {
        PaymentTransaction::query()->create([
            'payment_invoice_id' => $this->invoice->id,
            'legacy_payment_id' => 123,
            'amount' => 10000,
            'status' => PaymentTransaction::STATUS_PAID,
        ]);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'partial-token'])]);

        app(MidtransPaymentService::class)->checkout($this->invoice);

        Http::assertSent(fn ($request) => $request['transaction_details']['gross_amount'] === 15000
            && $request['item_details'][0]['price'] === 15000
            && ! isset($request['enabled_payments']));
        $this->assertDatabaseHas('midtrans_transactions', [
            'payment_invoice_id' => $this->invoice->id,
            'gross_amount' => 15000,
            'transaction_status' => 'pending',
        ]);
    }

    public function test_qris_settlement_completes_a_partial_invoice(): void
    {
        PaymentTransaction::query()->create([
            'payment_invoice_id' => $this->invoice->id,
            'legacy_payment_id' => 123,
            'amount' => 10000,
            'status' => PaymentTransaction::STATUS_PAID,
        ]);
        $transaction = $this->transaction(15000);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($this->remoteStatus($transaction))]);

        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))->assertOk();

        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->invoice->refresh()->status);
        $this->assertSame(25000.0, (float) PaymentTransaction::query()->where('payment_invoice_id', $this->invoice->id)->sum('amount'));
    }

    public function test_bank_transfer_settlement_is_accepted(): void
    {
        $transaction = $this->transaction();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(array_merge($this->remoteStatus($transaction), ['payment_type' => 'bank_transfer']))]);

        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))
            ->assertOk();

        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->invoice->refresh()->status);
        $this->assertSame('bank_transfer', $transaction->refresh()->payment_type);
    }

    public function test_other_midtrans_payment_type_is_accepted(): void
    {
        $transaction = $this->transaction();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(array_merge($this->remoteStatus($transaction), ['payment_type' => 'credit_card']))]);

        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))
            ->assertOk();

        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->invoice->refresh()->status);
        $this->assertSame('credit_card', $transaction->refresh()->payment_type);
    }

    public function test_snap_payment_alias_is_accepted_without_qris_only_restriction(): void
    {
        $transaction = $this->transaction();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(array_merge($this->remoteStatus($transaction), ['payment_type' => 'other_qris']))]);

        $this->postJson(route('payments.midtrans.notification'), $this->notification($transaction))
            ->assertOk();

        $this->assertSame(PaymentInvoice::STATUS_PAID, $this->invoice->refresh()->status);
    }

    public function test_sandbox_keys_cannot_be_used_in_production_mode(): void
    {
        ApplicationSetting::current()->update(['midtrans_is_production' => true]);
        $this->expectException(ValidationException::class);
        app(MidtransPaymentService::class)->checkout($this->invoice);
    }

    public function test_modal_rejects_invoice_belonging_to_another_employee(): void
    {
        $this->invoice->update(['employee_id' => null, 'user_id' => null]);
        Livewire::test(PaymentPage::class)
            ->call('openPayment', $this->employee->id)
            ->call('payOnline', $this->invoice->id)
            ->assertForbidden();
        Http::assertNothingSent();
        $this->assertDatabaseCount('midtrans_transactions', 0);
    }

    public function test_app_billing_pay_action_opens_midtrans_for_owned_unpaid_invoice(): void
    {
        $this->actAsBillingUser();
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'user-token'])]);
        Livewire::test(ListBillings::class)
            ->assertCanSeeTableRecords([$this->invoice])
            ->assertTableActionVisible('pay', $this->invoice)
            ->callTableAction('pay', $this->invoice)
            ->assertHasNoErrors()
            ->assertDispatched('midtrans-checkout', token: 'user-token');
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
        Http::assertSentCount(1);
    }

    public function test_app_billing_pay_action_shows_notification_when_old_snap_status_is_ambiguous(): void
    {
        $this->actAsBillingUser();
        $transaction = $this->transaction();
        $transaction->update(['snap_token' => 'stale-table-token']);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['error_messages' => ['Payment not found']], 404)]);

        Livewire::test(ListBillings::class)
            ->assertCanSeeTableRecords([$this->invoice])
            ->callTableAction('pay', $this->invoice)
            ->assertNotified('Pembayaran Midtrans belum dapat dibuka');

        $this->assertSame('pending', $transaction->refresh()->transaction_status);
        Http::assertSentCount(1);
    }

    public function test_app_billing_paid_invoice_has_no_pay_action(): void
    {
        $this->actAsBillingUser();
        $this->invoice->update(['status' => 'paid']);
        Livewire::test(ListBillings::class)->assertTableActionHidden('pay', $this->invoice);
        Http::assertNothingSent();
    }

    public function test_app_billing_uses_midtrans_without_manual_method_selection(): void
    {
        $this->actAsBillingUser();
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'user-token'])]);
        Livewire::test(ListBillings::class)
            ->assertDontSee('Manual — melalui admin')
            ->callTableAction('pay', $this->invoice)
            ->assertHasNoErrors()
            ->assertDispatched('midtrans-checkout', token: 'user-token');
        Http::assertSentCount(1);
        $paymentView = view('filament.app.resources.billings.pay', [
            'invoice' => $this->invoice->refresh(),
            'errors' => new ViewErrorBag(),
        ])->render();
        $this->assertStringNotContainsString('hanya melalui QRIS Midtrans', $paymentView);
        $this->assertStringContainsString('termasuk QRIS bila diaktifkan oleh merchant', $paymentView);
        $this->assertStringContainsString('Metode yang tersedia', $paymentView);
        $this->assertDatabaseCount('midtrans_transactions', 1);
        $this->assertSame('unpaid', $this->invoice->refresh()->status);
    }

    public function test_app_billing_user_cannot_read_another_users_payment_status(): void
    {
        $transaction = $this->transaction();
        filament()->setCurrentPanel(filament()->getPanel('app'));
        $user = User::factory()->create();
        $user->assignRole(User::ROLE_GURU_PEGAWAI);
        $this->actingAs($user);
        Livewire::test(ListBillings::class)
            ->assertCanNotSeeTableRecords([$this->invoice])
            ->call('refreshOnlinePayment', $transaction->order_id)
            ->assertForbidden();
        Http::assertNothingSent();
    }

    private function actAsBillingUser(): void
    {
        filament()->setCurrentPanel(filament()->getPanel('app'));
        $user = User::factory()->create();
        $user->assignRole(User::ROLE_GURU_PEGAWAI);
        $this->actingAs($user);
        $this->employee->update(['user_id' => $user->id]);
        $this->invoice->update(['user_id' => $user->id]);
    }

    private function transaction(float $amount = 25000): MidtransTransaction
    {
        return MidtransTransaction::query()->create([
            'payment_invoice_id' => $this->invoice->id, 'user_id' => $this->invoice->user_id,
            'order_id' => 'SIDIKMA-TEST', 'idempotency_key' => 'SIDIKMA-TEST',
            'gross_amount' => $amount, 'transaction_status' => 'pending', 'source' => 'midtrans_sandbox',
        ]);
    }

    private function remoteStatus(MidtransTransaction $transaction, string $state = 'settlement'): array
    {
        return ['order_id' => $transaction->order_id, 'transaction_id' => 'TX-TEST', 'transaction_status' => $state,
            'gross_amount' => number_format((float) $transaction->gross_amount, 2, '.', ''), 'currency' => 'IDR', 'payment_type' => 'qris', 'status_code' => '200'];
    }

    private function notification(MidtransTransaction $transaction): array
    {
        $grossAmount = number_format((float) $transaction->gross_amount, 2, '.', '');

        return ['order_id' => $transaction->order_id, 'status_code' => '200', 'gross_amount' => $grossAmount,
            'signature_key' => hash('sha512', $transaction->order_id.'200'.$grossAmount.'SB-Mid-server-test')];
    }
}
