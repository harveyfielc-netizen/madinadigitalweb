<?php

namespace Tests\Feature;

use App\Mail\OrderNotificationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderNotificationService;
use App\Services\ProductStartingPriceService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerCommerceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_and_checkout_requires_a_verified_email(): void
    {
        Notification::fake();

        $this->post(route('register.submit'), [
            'name' => 'Pelanggan Baru',
            'email' => 'buyer@example.test',
            'phone' => '08123456789',
            'password' => 'password123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'buyer@example.test')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->withSession(['cart' => ['line' => ['quantity' => 1]]])
            ->get(route('checkout.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_signed_verification_link_marks_email_verified(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertRedirect(route('checkout.index'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_checkout_uses_only_the_verified_account_email(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->withSession(['cart' => ['line' => ['quantity' => 1, 'price' => 1000, 'subtotal' => 1000]]])
            ->post(route('checkout.store'), [
                'customer_name' => $user->name,
                'customer_email' => 'unverified@example.test',
                'customer_phone' => '08123456789',
                'region_code' => 'jatim_dekat',
                'city_name' => 'Pasuruan',
                'shipping_address' => 'Jalan Cetak 1',
                'shipping_option' => 'pickup',
                'payment_method' => 'transfer_bca',
            ])
            ->assertSessionHasErrors('customer_email');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_explains_when_shipping_and_final_total_need_admin_confirmation(): void
    {
        $user = User::factory()->create();
        $cart = [
            'line' => [
                'name' => 'Print A4',
                'product_id' => null,
                'price' => 1000,
                'quantity' => 1,
                'subtotal' => 1000,
                'unit' => 'pcs',
                'weight_grams' => 100,
                'specifications' => [],
                'design' => [],
            ],
        ];

        $this->actingAs($user)
            ->withSession(['cart' => $cart])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Email terverifikasi')
            ->assertSee('shipping-total-note', false)
            ->assertSee('Ongkir belum final', false);
    }

    public function test_public_order_tracking_requires_both_order_code_and_email(): void
    {
        $order = $this->createOrder(User::factory()->create());

        $this->post(route('orders.track.submit'), [
            'kode' => $order->order_number,
            'email' => 'wrong@example.test',
        ])->assertSee('Kode transaksi tidak ditemukan');

        $this->post(route('orders.track.submit'), [
            'kode' => $order->order_number,
            'email' => $order->customer_email,
        ])->assertSee($order->order_number);
    }

    public function test_tracking_is_case_insensitive_for_email_and_explains_pending_totals(): void
    {
        $order = $this->createOrder(User::factory()->create());
        $order->update([
            'customer_email' => 'Buyer+Test@example.test',
            'status' => 'Menunggu konfirmasi',
        ]);

        $this->post(route('orders.track.submit'), [
            'kode' => $order->order_number,
            'email' => 'buyer+test@example.test',
        ])->assertSee($order->order_number)
            ->assertSee('Ongkos kirim dan/atau total akhir masih menunggu konfirmasi admin.');
    }

    public function test_orders_record_initial_and_changed_statuses(): void
    {
        $order = $this->createOrder(User::factory()->create());
        $this->assertSame(['Menunggu pembayaran'], $order->statusHistories()->pluck('status')->all());

        $order->update(['status' => 'Dalam produksi']);

        $this->assertSame(
            ['Menunggu pembayaran', 'Dalam produksi'],
            $order->statusHistories()->pluck('status')->all()
        );
    }

    public function test_admin_tracking_update_emails_the_customer(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $staff = User::factory()->create(['role' => 'owner']);
        $order = $this->createOrder($customer);

        $this->actingAs($staff)
            ->patch(route('admin.orders.tracking', $order), [
                'shipping_courier' => 'JNE',
                'tracking_number' => 'JNE123456',
            ])
            ->assertRedirect();

        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->order->is($order)
            && $mail->headline === 'Informasi Pengiriman Diperbarui');
    }

    public function test_checkout_opt_in_sends_a_meta_template_order_notification(): void
    {
        Mail::fake();
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);
        config()->set('services.meta_whatsapp', [
            'access_token' => 'test-access-token',
            'phone_number_id' => '123456789',
            'graph_api_version' => 'v22.0',
            'order_update_template' => 'mdn_order_update',
            'template_language' => 'id',
        ]);

        $user = User::factory()->create();
        $cart = [
            'line' => [
                'name' => 'Print A4',
                'product_id' => null,
                'price' => 1000,
                'quantity' => 1,
                'subtotal' => 1000,
                'unit' => 'pcs',
                'specifications' => [],
            ],
        ];

        $this->actingAs($user)
            ->withSession(['cart' => $cart])
            ->post(route('checkout.store'), [
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => '08123456789',
                'region_code' => 'jatim_dekat',
                'city_name' => 'Pasuruan',
                'shipping_address' => 'Jalan Cetak 1',
                'shipping_option' => 'pickup',
                'payment_method' => 'transfer_bca',
                'whatsapp_notifications_opt_in' => '1',
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertTrue($order->whatsapp_notifications_opt_in);
        Mail::assertSent(OrderNotificationMail::class);
        Http::assertSent(function (HttpRequest $request) use ($order): bool {
            $payload = $request->data();

            return $request->url() === 'https://graph.facebook.com/v22.0/123456789/messages'
                && data_get($payload, 'to') === '628123456789'
                && data_get($payload, 'template.name') === 'mdn_order_update'
                && data_get($payload, 'template.components.0.parameters.0.text') === $order->customer_name
                && data_get($payload, 'template.components.0.parameters.1.text') === $order->order_number
                && data_get($payload, 'template.components.0.parameters.2.text') === 'Pesanan Berhasil Dibuat';
        });
    }

    public function test_order_notification_does_not_send_whatsapp_without_explicit_consent(): void
    {
        Mail::fake();
        Http::fake();
        $order = $this->createOrder(User::factory()->create());

        $this->assertFalse($order->fresh()->whatsapp_notifications_opt_in);

        app(OrderNotificationService::class)->send($order, 'Status diperbarui', 'Pesanan sedang diproses.');

        Mail::assertSent(OrderNotificationMail::class);
        Http::assertNothingSent();
    }

    public function test_contact_form_displays_validation_errors(): void
    {
        $this->followingRedirects()->from(route('contact'))->post(route('contact.store'), [
            'name' => '',
            'email' => 'not-an-email',
            'message' => '',
        ])->assertOk()
            ->assertSee('Periksa kembali data yang ditandai')
            ->assertSee('contact-name-error')
            ->assertSee('contact-email-error')
            ->assertSee('contact-message-error');
    }

    public function test_sku_starting_quote_selects_the_cheapest_valid_option_and_minimum_quantity(): void
    {
        $product = new Product([
            'unit' => 'pcs',
            'lead_time_days' => 2,
            'product_options' => [
                'version' => 2,
                'skus' => [
                    [
                        'id' => 'premium',
                        'name' => 'Kertas Premium',
                        'spec' => 'Premium',
                        'unit' => 'pcs',
                        'min_qty' => 1,
                        'step_qty' => 1,
                        'base_price' => 90000,
                        'tiers' => [['min' => 1, 'price' => 90000, 'sla' => '2 Hari']],
                    ],
                    [
                        'id' => 'economy',
                        'name' => 'Kertas Ekonomis',
                        'spec' => 'Ekonomis',
                        'unit' => 'pcs',
                        'min_qty' => 3,
                        'step_qty' => 2,
                        'base_price' => 25000,
                        'tiers' => [['min' => 1, 'price' => 25000, 'sla' => '2 Hari']],
                    ],
                ],
            ],
        ]);

        $quote = app(ProductStartingPriceService::class)->for($product);

        $this->assertSame('economy', $quote['sku_id']);
        $this->assertSame(4, $quote['min_qty']);
        $this->assertSame(25000, $quote['price']);
    }

    public function test_homepage_and_product_detail_use_the_same_starting_sku(): void
    {
        $product = Product::create([
            'category' => 'Digital Print',
            'name' => 'Print A0',
            'slug' => 'print-a0-test',
            'unit' => 'pcs',
            'price' => 25000,
            'lead_time_days' => 2,
            'product_options' => [
                'version' => 2,
                'skus' => [
                    [
                        'id' => 'premium',
                        'name' => 'Kertas Premium',
                        'spec' => 'Premium',
                        'unit' => 'pcs',
                        'min_qty' => 1,
                        'step_qty' => 1,
                        'base_price' => 90000,
                        'tiers' => [['min' => 1, 'price' => 90000, 'sla' => '2 Hari']],
                    ],
                    [
                        'id' => 'economy',
                        'name' => 'Kertas Ekonomis',
                        'spec' => 'Ekonomis',
                        'unit' => 'pcs',
                        'min_qty' => 3,
                        'step_qty' => 2,
                        'base_price' => 25000,
                        'tiers' => [['min' => 1, 'price' => 25000, 'sla' => '2 Hari']],
                    ],
                ],
            ],
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="heroCarouselToggle"', false)
            ->assertSee('Kertas Ekonomis')
            ->assertSee('Rp 25.000')
            ->assertSee('min. 4 pcs');

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('id="sku_id" value="economy"', false)
            ->assertSee('option value="Ekonomis" selected', false);
    }

    private function createOrder(User $user): Order
    {
        return $user->orders()->create([
            'order_number' => 'MDN-'.now()->format('ymd').'-'.strtoupper(fake()->unique()->bothify('??????')),
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '08123456789',
            'shipping_address' => 'Jalan Cetak 1',
            'subtotal' => 1000,
            'grand_total' => 1000,
            'status' => 'Menunggu pembayaran',
        ]);
    }
}
