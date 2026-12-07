<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CateringAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_redirects_to_the_admin_dashboard(): void
    {
        $user = User::factory()->create();
        $response = $this->get('/');
        $response->assertRedirect('/admin/dashboard');
        $this->followingRedirects()->get('/')->assertOk()->assertSee('Masuk Admin');

        $dashboard = $this->actingAs($user)->get('/');
        $dashboard->assertRedirect('/admin/dashboard');
    }

    public function test_admin_can_log_in_with_username_style_email(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@yanscateringgroup',
            'password' => 'Test-only password 123!',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Email / ID Admin')
            ->assertSee('id="email" name="email" type="text"', false);

        $response = $this->post('/login', [
            'email' => 'admin@yanscateringgroup',
            'password' => 'Test-only password 123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_public_inquiry_endpoint_is_no_longer_available(): void
    {
        $this->post('/inquiry', [])->assertNotFound();
    }

    public function test_database_seeder_requires_admin_password_before_clearing_data(): void
    {
        $customer = $this->createCustomer();
        config([
            'auth.admin_account.email' => 'admin@yanscateringgroup',
            'auth.admin_account.password' => null,
        ]);

        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('The seeder should require an admin password.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Set ADMIN_EMAIL and ADMIN_PASSWORD before running the database seeder.',
                $exception->getMessage()
            );
        }

        $this->assertModelExists($customer);
    }

    public function test_database_seeder_clears_catering_data_and_creates_only_the_admin(): void
    {
        $customer = $this->createCustomer();
        $menu = $this->createMenu();
        $package = Package::create([
            'name' => 'Seed test package',
            'description' => 'Seed test menu',
            'price' => 50000,
            'is_active' => true,
        ]);
        $order = $this->createOrder($customer);
        $order->items()->create([
            'menu_id' => $menu->id,
            'item_name' => $menu->name,
            'unit_price' => $menu->price,
            'quantity' => 1,
            'subtotal' => $menu->price,
        ]);
        $order->payments()->create([
            'type' => 'dp',
            'amount' => 10000,
            'paid_at' => today()->toDateString(),
            'method' => 'tunai',
        ]);
        User::factory()->create();

        config([
            'auth.admin_account.email' => 'admin@yanscateringgroup',
            'auth.admin_account.password' => 'Seeder test password 456!',
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('menus', 0);
        $this->assertDatabaseCount('packages', 0);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('users', [
            'name' => 'Admin Yans Catering',
            'email' => 'admin@yanscateringgroup',
        ]);

        $admin = User::where('email', 'admin@yanscateringgroup')->firstOrFail();
        $this->assertTrue(Hash::check('Seeder test password 456!', $admin->password));
    }

    public function test_dashboard_renders_successfully_with_offline_stats(): void
    {
        $user = User::factory()->create();
        $this->createOrder($this->createCustomer());

        $response = $this->actingAs($user)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Mayoritas Pesanan Offline');
        $response->assertSee('Pesanan Terdekat');
    }

    public function test_orders_index_and_offline_filter(): void
    {
        $user = User::factory()->create();
        $this->createOrder($this->createCustomer());

        $response = $this->actingAs($user)->get('/admin/orders');
        $response->assertStatus(200);
        $response->assertSee('Pesanan Catering');

        $responseOffline = $this->actingAs($user)->get('/admin/orders?channel=offline');
        $responseOffline->assertStatus(200);
        $responseOffline->assertSee('Khusus Pesanan Offline');
    }

    public function test_can_create_offline_order_with_walk_in_customer_and_cash_dp(): void
    {
        $user = User::factory()->create();
        $menu = $this->createMenu();
        Storage::fake('local');

        $payload = [
            'customer_mode' => 'new',
            'new_customer_name' => 'Ibu Siti Masitoh',
            'new_customer_phone' => '081299887766',
            'new_customer_type' => 'perorangan',
            'new_customer_address' => 'Jl. Dago No. 100 Bandung',

            'source' => 'datang_langsung',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(5)->toDateString(),
            'event_location' => 'Ambil Sendiri di Outlet Yans Catering',
            'notes' => 'Pesanan offline datang ke outlet, DP tunai',

            'items' => [
                [
                    'type' => 'menu',
                    'id' => $menu->id,
                    'price' => $menu->price,
                    'qty' => 50,
                ],
            ],

            'record_payment' => 1,
            'payment_amount' => 500000,
            'payment_method' => 'tunai',
            'payment_proof' => UploadedFile::fake()->create('bukti-dp.pdf', 32, 'application/pdf'),
        ];

        $response = $this->actingAs($user)->post('/admin/orders', $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'name' => 'Ibu Siti Masitoh',
            'phone' => '081299887766',
        ]);

        $this->assertDatabaseHas('orders', [
            'source' => 'datang_langsung',
            'event_location' => 'Ambil Sendiri di Outlet Yans Catering',
        ]);

        $this->assertDatabaseHas('payments', [
            'method' => 'tunai',
            'amount' => 500000,
        ]);

        $payment = Payment::where('amount', 500000)->firstOrFail();
        $this->assertNotNull($payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);

        $this->actingAs($user)
            ->get(route('payments.proof', $payment))
            ->assertOk()
            ->assertDownload('bukti-pembayaran-'.$payment->id.'.pdf');

        auth()->logout();
        $this->get(route('payments.proof', $payment))->assertRedirect(route('login'));
    }

    public function test_order_can_be_created_without_recording_payment(): void
    {
        $user = User::factory()->create();
        $customer = $this->createCustomer();
        $menu = $this->createMenu();

        $response = $this->actingAs($user)->post('/admin/orders', [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'datang_langsung',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(5)->toDateString(),
            'event_location' => 'Bayar di tempat',
            'items' => [
                [
                    'type' => 'menu',
                    'id' => $menu->id,
                    'price' => $menu->price,
                    'qty' => 1,
                ],
            ],
            'record_payment' => 1,
            'payment_amount' => '',
            'payment_method' => 'tunai',
            'payment_notes' => 'Dibayar di tempat',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'event_location' => 'Bayar di tempat',
            'payment_notes' => 'Dibayar di tempat',
        ]);
        $this->assertDatabaseCount('payments', 0);

        $order = Order::latest('id')->firstOrFail();
        $this->view('orders.invoice', [
            'order' => $order->load(['customer', 'items', 'payments'])->loadSum('payments', 'amount'),
            'logoDataUri' => 'data:image/jpeg;base64,',
        ])
            ->assertSee('Bayar di Tempat')
            ->assertSee('Dibayar di tempat')
            ->assertSee('Pembayaran dilakukan di tempat')
            ->assertDontSee('Mohon konfirmasi pembayaran dengan melakukan transfer');
    }

    public function test_unchecked_payment_fields_do_not_prevent_order_creation(): void
    {
        $user = User::factory()->create();
        $customer = $this->createCustomer();
        $menu = $this->createMenu();

        $response = $this->actingAs($user)->post('/admin/orders', [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'datang_langsung',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(5)->toDateString(),
            'event_location' => 'Bayar di tempat',
            'items' => [
                [
                    'type' => 'menu',
                    'id' => $menu->id,
                    'price' => $menu->price,
                    'qty' => 1,
                ],
            ],
            'payment_amount' => 0,
            'payment_method' => 'tunai',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'event_location' => 'Bayar di tempat',
        ]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_can_record_cash_payment_with_notes_and_without_proof(): void
    {
        $user = User::factory()->create();
        $customer = $this->createCustomer();
        $menu = $this->createMenu();

        $response = $this->actingAs($user)->post('/admin/orders', [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'datang_langsung',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(5)->toDateString(),
            'event_location' => 'Outlet Yans Catering',
            'items' => [
                [
                    'type' => 'menu',
                    'id' => $menu->id,
                    'price' => $menu->price,
                    'qty' => 1,
                ],
            ],
            'record_payment' => 1,
            'payment_amount' => 10000,
            'payment_method' => 'tunai',
            'payment_notes' => 'Dibayar tunai di outlet',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('payments', [
            'method' => 'tunai',
            'amount' => 10000,
            'notes' => 'Dibayar tunai di outlet',
            'proof_path' => null,
        ]);
    }

    public function test_order_can_include_multiple_menu_items_and_uses_catalog_prices(): void
    {
        $customer = $this->createCustomer();
        $user = User::factory()->create();
        $firstMenu = Menu::create([
            'name' => 'Menu Makan Siang A',
            'category' => 'Makan Siang',
            'price' => 12000,
            'is_active' => true,
        ]);
        $secondMenu = Menu::create([
            'name' => 'Menu Makan Siang B',
            'category' => 'Makan Siang',
            'price' => 18000,
            'is_active' => true,
        ]);
        $package = Package::create([
            'name' => 'Paket Acara',
            'description' => "Nasi putih\nAyam bakar madu\nAir mineral",
            'price' => 500000,
            'is_active' => true,
        ]);

        $form = $this->actingAs($user)->get('/admin/orders/create');
        $form->assertOk()
            ->assertSee('Tambah Item Menu / Paket')
            ->assertSee('pukul 07.00 dan 15.00')
            ->assertSee('name="items[0][service_date]"', false)
            ->assertSee('name="items[0][service_time]"', false);

        $payload = [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'whatsapp',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(7)->toDateString(),
            'event_end_date' => now()->addDays(8)->toDateString(),
            'event_location' => 'Kebun Pinus Lembang',
            'event_schedule' => 'Sabtu siang - Minggu pagi',
            'participant_count' => 40,
            'items' => [
                [
                    'type' => 'menu',
                    'id' => $firstMenu->id,
                    'price' => 1,
                    'qty' => 40,
                    'service_label' => 'Makan siang',
                    'service_date' => now()->addDays(7)->toDateString(),
                    'service_time' => '11:30',
                ],
                [
                    'type' => 'menu',
                    'id' => $secondMenu->id,
                    'price' => 1,
                    'qty' => 40,
                    'service_date' => now()->addDays(7)->toDateString(),
                ],
                [
                    'type' => 'package',
                    'id' => $package->id,
                    'price' => 1,
                    'qty' => 1,
                    'service_label' => 'Makan malam',
                    'service_date' => now()->addDays(8)->toDateString(),
                    'menu_options' => ['Ayam bakar madu', 'Air mineral'],
                ],
            ],
        ];

        $invalidPayload = $payload;
        $invalidPayload['items'][0]['service_date'] = 'besok';
        $this->actingAs($user)
            ->post('/admin/orders', $invalidPayload)
            ->assertSessionHasErrors('items.0.service_date');
        $this->assertDatabaseCount('orders', 0);

        $response = $this->actingAs($user)->post('/admin/orders', $payload);

        $response->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(3, $order->items()->count());
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'participant_count' => 40,
            'event_schedule' => 'Sabtu siang - Minggu pagi',
            'total_amount' => 1700000,
        ]);
        $this->assertSame(now()->addDays(8)->toDateString(), $order->event_end_date->toDateString());
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'item_name' => 'Menu Makan Siang A',
            'unit_price' => 12000,
            'quantity' => 40,
            'subtotal' => 480000,
            'service_label' => 'Makan siang',
        ]);
        $firstOrderItem = $order->items()->where('menu_id', $firstMenu->id)->firstOrFail();
        $this->assertSame(now()->addDays(7)->toDateString(), $firstOrderItem->service_date->toDateString());
        $this->assertSame('11:30', substr($firstOrderItem->service_time, 0, 5));
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'item_name' => 'Paket Acara',
            'unit_price' => 500000,
            'item_description' => "Nasi putih\nAyam bakar madu\nAir mineral",
        ]);
        $packageItem = $order->items()->where('package_id', $package->id)->firstOrFail();
        $this->assertSame(['Ayam bakar madu', 'Air mineral'], $packageItem->selected_menu_names);
        $this->assertSame(now()->addDays(8)->toDateString(), $packageItem->service_date->toDateString());

        $package->update(['description' => 'Deskripsi yang sudah berubah']);
        $invoice = $this->actingAs($user)->get("/admin/orders/{$order->id}/invoice");
        $invoice->assertOk()
            ->assertDownload("invoice-{$order->order_number}.pdf")
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(0, strpos($invoice->getContent(), '%PDF-'));

        $invoiceView = $this->view('orders.invoice', [
            'order' => $order->load(['customer', 'items', 'payments'])->loadSum('payments', 'amount'),
            'logoDataUri' => 'data:image/jpeg;base64,',
        ]);
        $invoiceView
            ->assertSee('INVOICE')
            ->assertDontSee('PENAWARAN')
            ->assertSee('40 peserta')
            ->assertSee('Sabtu siang - Minggu pagi')
            ->assertSee('Makan siang')
            ->assertSee('11:30 WIB')
            ->assertSee('Rincian Menu per Tanggal')
            ->assertSee(now()->addDays(7)->translatedFormat('l, d F Y'))
            ->assertSee(now()->addDays(8)->translatedFormat('l, d F Y'))
            ->assertSee('Menu pilihan:')
            ->assertSeeTextInOrder([
                now()->addDays(7)->translatedFormat('l, d F Y'),
                now()->addDays(8)->translatedFormat('l, d F Y'),
                'Makan malam',
                'Menu pilihan:',
                'Ayam bakar madu',
            ])
            ->assertSeeTextInOrder([
                'Rincian Menu per Tanggal',
                'Ringkasan Pembayaran',
                'Mohon konfirmasi pembayaran',
            ])
            ->assertSee('BCA 1371370272')
            ->assertSee('Ayam bakar madu')
            ->assertSeeTextInOrder(['Ayam bakar madu', 'Air mineral'])
            ->assertDontSee('Nasi putih')
            ->assertSee("CV.YAN's CATERING", false)
            ->assertSee('Jl. Kolonel Masturi No. 20')
            ->assertSee('Ringkasan Pembayaran')
            ->assertSee('Sisa Tagihan');

        $this->actingAs($user)
            ->get(route('orders.edit', $order))
            ->assertOk()
            ->assertSee('Kembali ke daftar pesanan')
            ->assertSee('Batal');

        $order->payments()->create([
            'type' => 'pelunasan',
            'amount' => $order->total_amount,
            'paid_at' => today()->toDateString(),
            'method' => 'transfer',
        ]);
        $paidOrder = $order->fresh()->load(['customer', 'items', 'payments'])->loadSum('payments', 'amount');
        $paidInvoiceView = $this->view('orders.invoice', [
            'order' => $paidOrder,
            'logoDataUri' => 'data:image/jpeg;base64,',
        ]);
        $paidInvoiceView
            ->assertSee('Seluruh pembayaran telah kami terima')
            ->assertDontSee('Mohon konfirmasi pembayaran');

        $updateResponse = $this->actingAs($user)->put("/admin/orders/{$order->id}", [
            'customer_id' => $customer->id,
            'source' => 'whatsapp',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(7)->toDateString(),
            'event_location' => 'Kebun Pinus Lembang',
            'event_schedule' => 'Sabtu sore',
            'participant_count' => 50,
            'status' => 'dikonfirmasi',
            'items' => $order->items->map(fn ($item) => [
                'item_id' => $item->id,
                'type' => $item->menu_id !== null ? 'menu' : ($item->package_id !== null ? 'package' : 'custom'),
                'id' => $item->menu_id ?? $item->package_id,
                'item_name' => $item->item_name,
                'item_description' => $item->item_description,
                'unit_price' => $item->unit_price,
                'qty' => $item->quantity,
                'service_label' => $item->service_label,
                'service_date' => $item->service_date?->format('Y-m-d'),
                'service_time' => $item->service_time ? substr($item->service_time, 0, 5) : null,
                'menu_options' => $item->selected_menu_names,
            ])->all(),
        ]);

        $updateResponse->assertRedirect(route('orders.index'));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'event_schedule' => 'Sabtu sore',
            'participant_count' => 50,
        ]);

        $this->actingAs($user)
            ->patch("/admin/orders/{$order->id}/status", ['status' => 'selesai'])
            ->assertRedirect(route('orders.index'));
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'selesai']);
    }

    public function test_saved_order_items_can_be_edited_added_and_removed_without_changing_payments(): void
    {
        $customer = $this->createCustomer();
        $user = User::factory()->create();
        $menu = $this->createMenu();
        $replacementMenu = Menu::create([
            'name' => 'Menu Pengganti',
            'category' => 'Menu Acara',
            'price' => 18000,
            'is_active' => true,
        ]);
        $package = Package::create([
            'name' => 'Paket Rapat',
            'description' => "Snack box\nAir mineral",
            'price' => 50000,
            'is_active' => true,
        ]);
        $order = $this->createOrder($customer, ['total_amount' => 42000]);
        $itemToEdit = $order->items()->create([
            'menu_id' => $menu->id,
            'item_name' => 'Nama menu salah ketik',
            'item_description' => 'Keterangan lama',
            'unit_price' => 32000,
            'quantity' => 1,
            'subtotal' => 32000,
            'service_date' => now()->addDays(3)->toDateString(),
        ]);
        $itemToDelete = $order->items()->create([
            'menu_id' => $menu->id,
            'item_name' => 'Item yang akan dihapus',
            'unit_price' => 10000,
            'quantity' => 1,
            'subtotal' => 10000,
        ]);
        $payment = $order->payments()->create([
            'type' => 'dp',
            'amount' => 5000,
            'paid_at' => today()->toDateString(),
            'method' => 'tunai',
        ]);

        $editForm = $this->actingAs($user)->get(route('orders.edit', $order));
        $editForm->assertOk()
            ->assertSee('Rincian Menu / Paket Pesanan')
            ->assertSee('Nama menu salah ketik')
            ->assertSee('Tambah item');

        $payload = [
            'customer_id' => $customer->id,
            'source' => 'whatsapp',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(3)->toDateString(),
            'event_end_date' => now()->addDays(4)->toDateString(),
            'event_location' => 'Lokasi acara diperbarui',
            'event_schedule' => 'Makan malam',
            'participant_count' => 25,
            'status' => 'dikonfirmasi',
            'notes' => 'Catatan pesanan diperbarui',
            'payment_notes' => 'Transfer DP',
            'items' => [
                [
                    'item_id' => $itemToEdit->id,
                    'type' => 'menu',
                    'id' => $replacementMenu->id,
                    'item_name' => 'Menu Pengganti - nama diperbaiki',
                    'item_description' => 'Keterangan baru',
                    'unit_price' => 25000,
                    'qty' => 3,
                    'service_label' => 'Makan malam',
                    'service_date' => now()->addDays(4)->toDateString(),
                    'service_time' => '19:15',
                ],
                [
                    'item_id' => '',
                    'type' => 'package',
                    'id' => $package->id,
                    'item_name' => 'Paket Rapat',
                    'item_description' => "Snack box\nAir mineral",
                    'unit_price' => 50000,
                    'qty' => 2,
                    'service_label' => 'Snack sore',
                    'service_date' => now()->addDays(3)->toDateString(),
                    'service_time' => '15:00',
                    'menu_options' => ['Snack box'],
                ],
            ],
        ];

        $invalidPayload = $payload;
        $invalidPayload['items'][1]['menu_options'] = ['Menu yang tidak ada di paket'];
        $this->actingAs($user)
            ->put(route('orders.update', $order), $invalidPayload)
            ->assertSessionHasErrors('items.1.menu_options.0');
        $this->assertSame(42000, $order->fresh()->total_amount);
        $this->assertSame(2, $order->items()->count());
        $this->assertSame(1, $order->payments()->count());

        $response = $this->actingAs($user)->put(route('orders.update', $order), $payload);

        $response->assertRedirect(route('orders.index'));
        $order->refresh();
        $this->assertSame(175000, $order->total_amount);
        $this->assertSame(2, $order->items()->count());
        $this->assertDatabaseMissing('order_items', ['id' => $itemToDelete->id]);
        $this->assertDatabaseHas('order_items', [
            'id' => $itemToEdit->id,
            'menu_id' => $replacementMenu->id,
            'item_name' => 'Menu Pengganti - nama diperbaiki',
            'unit_price' => 25000,
            'quantity' => 3,
            'subtotal' => 75000,
            'service_label' => 'Makan malam',
            'service_time' => '19:15',
        ]);
        $packageItem = $order->items()->where('package_id', $package->id)->firstOrFail();
        $this->assertSame(100000, $packageItem->subtotal);
        $this->assertSame(['Snack box'], $packageItem->selected_menu_names);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'event_location' => 'Lokasi acara diperbarui',
            'notes' => 'Catatan pesanan diperbarui',
            'payment_notes' => 'Transfer DP',
            'total_amount' => 175000,
        ]);
        $this->assertSame($payment->id, $order->payments()->firstOrFail()->id);
        $this->assertSame(5000, $order->payments()->sum('amount'));
    }

    public function test_order_creation_rejects_an_item_id_that_does_not_exist(): void
    {
        $customer = $this->createCustomer();
        $user = User::factory()->create();
        $orderCount = Order::count();

        $response = $this->actingAs($user)->post('/admin/orders', [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'whatsapp',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(7)->toDateString(),
            'event_location' => 'Kebun Pinus Lembang',
            'items' => [
                ['type' => 'menu', 'id' => 999999, 'price' => 1000, 'qty' => 1],
            ],
        ]);

        $response->assertSessionHasErrors(['items.0.id']);
        $this->assertSame(
            'Menu atau paket yang dipilih tidak tersedia atau sudah tidak aktif.',
            session('errors')->getBag('default')->first('items.0.id')
        );
        $this->assertSame($orderCount, Order::count());
    }

    public function test_order_detail_and_invoice(): void
    {
        $user = User::factory()->create();
        $order = $this->createOrder($this->createCustomer());

        $responseDetail = $this->actingAs($user)->get("/admin/orders/{$order->id}");
        $responseDetail->assertStatus(200);
        $responseDetail->assertSee($order->order_number);

        $responseInvoice = $this->actingAs($user)->get("/admin/orders/{$order->id}/invoice");
        $responseInvoice->assertOk()
            ->assertDownload("invoice-{$order->order_number}.pdf")
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(0, strpos($responseInvoice->getContent(), '%PDF-'));
    }

    public function test_customers_crud_views(): void
    {
        $user = User::factory()->create();
        $customer = $this->createCustomer();

        $response = $this->actingAs($user)->get('/admin/customers');
        $response->assertStatus(200);
        $response->assertSee('Data Pelanggan');

        $responseShow = $this->actingAs($user)->get("/admin/customers/{$customer->id}");
        $responseShow->assertStatus(200);
        $responseShow->assertSee($customer->name);
    }

    public function test_menus_and_packages_view(): void
    {
        $user = User::factory()->create();
        $responseMenu = $this->actingAs($user)->get('/admin/menus?tab=menu');
        $responseMenu->assertStatus(200);
        $responseMenu->assertSee('Menu Satuan');

        $responsePkg = $this->actingAs($user)->get('/admin/menus?tab=package');
        $responsePkg->assertStatus(200);
        $responsePkg->assertSee('Paket Catering');

        $this->actingAs($user)->post('/admin/packages', [
            'name' => 'Paket Nasi Box A',
            'description' => "1. Menu Uji\n2. Ayam Goreng",
            'price' => 35000,
            'is_active' => 1,
        ])->assertRedirect();

        $package = Package::where('name', 'Paket Nasi Box A')->firstOrFail();
        $this->assertSame(['Menu Uji', 'Ayam Goreng'], $package->menu_options);
        $this->actingAs($user)->get('/admin/menus?tab=package')
            ->assertOk()
            ->assertSee('Pilihan paket: Menu Uji, Ayam Goreng');
    }

    public function test_order_form_can_edit_a_selected_menu_as_json(): void
    {
        $user = User::factory()->create();
        $menu = $this->createMenu();

        $this->actingAs($user)->get(route('orders.create'))
            ->assertOk()
            ->assertSee('Edit Menu');

        $this->actingAs($user)->putJson(route('menus.update', $menu), [
            'name' => '',
            'category' => 'Menu Spesial',
            'price' => 27500,
            'is_active' => true,
        ])->assertInvalid(['name']);

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'name' => 'Menu Uji',
            'price' => 32000,
            'is_active' => true,
        ]);

        $this->actingAs($user)->putJson(route('menus.update', $menu), [
            'name' => 'Menu Uji Diperbarui',
            'category' => 'Menu Spesial',
            'price' => 27500,
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('menu.name', 'Menu Uji Diperbarui')
            ->assertJsonPath('menu.category', 'Menu Spesial')
            ->assertJsonPath('menu.price', 27500);

        $this->assertDatabaseHas('menus', [
            'id' => $menu->id,
            'name' => 'Menu Uji Diperbarui',
            'category' => 'Menu Spesial',
            'price' => 27500,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('menus', 1);
    }

    public function test_order_form_can_edit_a_selected_package_as_json(): void
    {
        $user = User::factory()->create();
        $package = Package::create([
            'name' => 'Paket Uji',
            'description' => "Nasi putih\nAyam lada hitam",
            'price' => 20000,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get(route('orders.create'))
            ->assertOk()
            ->assertSee('Edit Paket');

        $this->actingAs($user)->putJson(route('packages.update', $package), [
            'name' => 'Paket Uji Diperbarui',
            'description' => "Nasi putih\nAyam lada hitam\nCapcay",
            'price' => 25000,
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('package.name', 'Paket Uji Diperbarui')
            ->assertJsonPath('package.price', 25000)
            ->assertJsonPath('package.menu_options', ['Nasi putih', 'Ayam lada hitam', 'Capcay']);

        $this->assertDatabaseHas('packages', [
            'id' => $package->id,
            'name' => 'Paket Uji Diperbarui',
            'description' => "Nasi putih\nAyam lada hitam\nCapcay",
            'price' => 25000,
            'is_active' => true,
        ]);
        $this->assertDatabaseCount('packages', 1);
    }

    public function test_package_order_menu_selections_are_limited_to_package_options(): void
    {
        $user = User::factory()->create();
        $customer = $this->createCustomer();
        $package = Package::create([
            'name' => 'Paket Nasi Box A',
            'description' => "Ayam Goreng\nAyam Serundeng\nNasi\nSambal",
            'price' => 35000,
            'is_active' => true,
        ]);
        $payload = [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'whatsapp',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(7)->toDateString(),
            'event_location' => 'Kantor Bandung',
            'items' => [[
                'type' => 'package',
                'id' => $package->id,
                'price' => $package->price,
                'qty' => 20,
                'menu_options' => ['Ayam Goreng', 'Telur Balado'],
            ]],
        ];

        $this->actingAs($user)->get('/admin/orders/create')
            ->assertOk()
            ->assertSee('Ayam Goreng')
            ->assertSee('Ayam Serundeng')
            ->assertDontSee('Telur Balado');

        $this->actingAs($user)->post('/admin/orders', $payload)
            ->assertSessionHasErrors('items.0.menu_options.1');
        $this->assertSame(
            'Pilihan menu harus berasal dari isi paket yang dipilih.',
            session('errors')->getBag('default')->first('items.0.menu_options.1')
        );
        $this->assertDatabaseCount('orders', 0);

        $payload['items'][0]['menu_options'] = [];
        $this->actingAs($user)->post('/admin/orders', $payload)
            ->assertSessionHasErrors('items.0.menu_options');
        $this->assertSame(
            'Pilih minimal satu menu yang tercantum pada paket ini.',
            session('errors')->getBag('default')->first('items.0.menu_options')
        );
        $this->assertDatabaseCount('orders', 0);

        $payload['items'][0]['menu_options'] = ['Ayam Goreng', 'Ayam Serundeng'];
        $this->actingAs($user)->post('/admin/orders', $payload)->assertRedirect();

        $order = Order::latest('id')->firstOrFail();
        $packageItem = $order->items()->firstOrFail();
        $this->assertSame(
            ['Ayam Goreng', 'Ayam Serundeng'],
            $packageItem->selected_menu_names
        );

        $this->actingAs($user)->get("/admin/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Menu pilihan: Ayam Goreng, Ayam Serundeng');
    }

    public function test_payments_index_and_receipt(): void
    {
        $user = User::factory()->create();
        Storage::fake('local');
        $customer = $this->createCustomer();
        $menu = $this->createMenu();
        $order = $this->createOrder($customer);
        $order->items()->create([
            'menu_id' => $menu->id,
            'item_name' => $menu->name,
            'item_description' => $menu->category,
            'unit_price' => $menu->price,
            'quantity' => 1,
            'subtotal' => $menu->price,
        ]);
        $payment = $order->payments()->create([
            'type' => 'dp',
            'amount' => 10000,
            'paid_at' => today()->toDateString(),
            'method' => 'tunai',
            'notes' => 'Pembayaran uji',
        ]);

        $response = $this->actingAs($user)->get('/admin/payments');
        $response->assertStatus(200);
        $response->assertSee('Kas Tunai (Offline)');

        $paymentCount = Payment::count();
        $this->actingAs($user)->post('/admin/payments', [
            'order_id' => $order->id,
            'amount' => 5000,
            'type' => 'tambahan',
            'method' => 'transfer',
            'paid_at' => today()->toDateString(),
            'payment_proof' => UploadedFile::fake()->create('payload.php', 32, 'application/x-php'),
        ])->assertSessionHasErrors('payment_proof');
        $this->assertSame($paymentCount, Payment::count());
        Storage::disk('local')->assertEmpty();

        $this->actingAs($user)->post('/admin/payments', [
            'order_id' => $order->id,
            'amount' => 5000,
            'type' => 'tambahan',
            'method' => 'transfer',
            'paid_at' => today()->toDateString(),
            'payment_proof' => UploadedFile::fake()->create('bukti-transfer.pdf', 32, 'application/pdf'),
        ])->assertRedirect();

        $uploadedPayment = Payment::where('order_id', $order->id)->where('amount', 5000)->firstOrFail();
        $this->assertNotNull($uploadedPayment->proof_path);
        Storage::disk('local')->assertExists($uploadedPayment->proof_path);
        $this->actingAs($user)
            ->get(route('payments.proof', $uploadedPayment))
            ->assertOk()
            ->assertDownload('bukti-pembayaran-'.$uploadedPayment->id.'.pdf');

        $responseReceipt = $this->actingAs($user)->get("/admin/payments/{$payment->id}/receipt");
        $responseReceipt->assertOk()
            ->assertDownload('kuitansi-KW-'.str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT).'.pdf')
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(0, strpos($responseReceipt->getContent(), '%PDF-'));

        $receiptPayment = Payment::with('order.customer')->findOrFail($payment->id);
        $receiptPayment->order->loadSum('payments', 'amount');
        $receiptView = $this->view('payments.receipt', ['payment' => $receiptPayment]);
        $receiptView
            ->assertSee('KUITANSI PEMBAYARAN')
            ->assertSee('Jumlah pembayaran diterima')
            ->assertSee('Sisa tagihan')
            ->assertSee('Kuitansi ini merupakan bukti penerimaan pembayaran yang sah');
    }

    public function test_reports_and_csv_export(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('reports.index'));
        $response->assertStatus(200);
        $response->assertSee('Laporan Penjualan');
        $response->assertSee('Pesanan Offline vs Online');
        $response->assertDontSee('Penerimaan Pembayaran per Bulan');

        $responseExport = $this->actingAs($user)->get(route('reports.export'));
        $responseExport->assertStatus(200);
        $this->assertEquals('text/csv; charset=UTF-8', $responseExport->headers->get('content-type'));
        $responseExport->assertStreamed();
        $this->assertStringContainsString(
            '"No Pesanan";Pelanggan;"Tipe Pelanggan";',
            $responseExport->streamedContent()
        );
        $this->assertStringNotContainsString('No Pesanan,Pelanggan', $responseExport->streamedContent());
    }

    public function test_dashboard_monthly_income_and_export_follow_selected_period(): void
    {
        $user = User::factory()->create();
        $customer = $this->createCustomer();
        $outsideRangeOrder = $this->createOrder($customer, [
            'event_date' => now()->subMonthsNoOverflow(3)->startOfMonth()->addDays(10)->toDateString(),
            'total_amount' => 5000000,
        ]);
        $outsideRangeOrder->payments()->create([
            'type' => 'dp',
            'amount' => 50000,
            'paid_at' => now()->startOfMonth()->toDateString(),
            'method' => 'transfer',
        ]);
        $outsideRangeOrder->items()->create([
            'item_name' => 'Menu di luar periode acara',
            'unit_price' => 10000,
            'quantity' => 9,
            'subtotal' => 90000,
        ]);
        $lastMonthOrder = $this->createOrder($customer, [
            'order_date' => now()->toDateString(),
            'event_date' => now()->subMonthNoOverflow()->startOfMonth()->addDays(10)->toDateString(),
            'total_amount' => 2000000,
        ]);
        $lastMonthOrder->payments()->create([
            'type' => 'dp',
            'amount' => 200000,
            'paid_at' => now()->startOfMonth()->toDateString(),
            'method' => 'transfer',
        ]);
        $lastMonthOrder->items()->create([
            'item_name' => 'Menu acara bulan lalu',
            'unit_price' => 12000,
            'quantity' => 3,
            'subtotal' => 36000,
        ]);
        $currentMonthOrder = $this->createOrder($customer, [
            'order_date' => now()->subMonthNoOverflow()->toDateString(),
            'event_date' => now()->startOfMonth()->addDays(10)->toDateString(),
            'source' => 'whatsapp',
            'total_amount' => 3000000,
        ]);
        $currentMonthOrder->payments()->create([
            'type' => 'dp',
            'amount' => 300000,
            'paid_at' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'method' => 'tunai',
        ]);
        $currentMonthOrder->items()->create([
            'item_name' => 'Menu acara bulan ini',
            'unit_price' => 15000,
            'quantity' => 4,
            'subtotal' => 60000,
        ]);

        $lastMonth = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthView = $this->actingAs($user)->get(route('dashboard', ['periode' => 'bulan_lalu']));
        $lastMonthView->assertOk()
            ->assertSeeTextInOrder(['Rekap Pembayaran per Bulan Acara', $lastMonth->translatedFormat('F Y'), '1 pembayaran', 'Rp 200.000'])
            ->assertViewHas('stats', fn ($stats) => $stats['order_count'] === 1
                && $stats['order_value'] === 2000000
                && $stats['received'] === 200000
                && $stats['offline_count'] === 1
                && $stats['online_count'] === 0)
            ->assertViewHas('topItems', fn ($items) => $items->pluck('item_name')->all() === ['Menu acara bulan lalu']);

        $currentMonthView = $this->actingAs($user)->get(route('dashboard', ['periode' => 'bulan_ini']));
        $currentMonthView->assertOk()
            ->assertSeeTextInOrder(['Rekap Pembayaran per Bulan Acara', now()->translatedFormat('F Y'), '1 pembayaran', 'Rp 300.000'])
            ->assertViewHas('stats', fn ($stats) => $stats['order_count'] === 1
                && $stats['order_value'] === 3000000
                && $stats['received'] === 300000
                && $stats['offline_count'] === 0
                && $stats['online_count'] === 1)
            ->assertViewHas('topItems', fn ($items) => $items->pluck('item_name')->all() === ['Menu acara bulan ini'])
            ->assertViewHas('chart', function ($chart): bool {
                return $chart['value'][4] === 2.0
                    && $chart['value'][5] === 3.0
                    && $chart['received'][4] === 0.2
                    && $chart['received'][5] === 0.3;
            });

        $lastMonthStart = $lastMonth->toDateString();
        $lastMonthEnd = $lastMonth->copy()->endOfMonth()->toDateString();
        $lastMonthExport = $this->actingAs($user)->get(route('dashboard.monthly-export', ['periode' => 'bulan_lalu']));
        $lastMonthExport
            ->assertOk()
            ->assertDownload("laporan-pendapatan-bulan-acara-{$lastMonthStart}-sd-{$lastMonthEnd}.csv")
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertStreamed();
        $lastMonthCsv = $lastMonthExport->streamedContent();
        $this->assertStringContainsString($lastMonth->format('Y-m').';1;200000', $lastMonthCsv);
        $this->assertStringContainsString('"TOTAL PERIODE ACARA";1;200000', $lastMonthCsv);
        $this->assertStringNotContainsString(now()->format('Y-m'), $lastMonthCsv);

        $currentMonthStart = now()->startOfMonth()->toDateString();
        $currentMonthEnd = now()->endOfMonth()->toDateString();
        $currentMonthExport = $this->actingAs($user)->get(route('dashboard.monthly-export', ['periode' => 'bulan_ini']));
        $currentMonthExport
            ->assertOk()
            ->assertDownload("laporan-pendapatan-bulan-acara-{$currentMonthStart}-sd-{$currentMonthEnd}.csv")
            ->assertStreamed();
        $currentMonthCsv = $currentMonthExport->streamedContent();
        $this->assertStringContainsString(now()->format('Y-m').';1;300000', $currentMonthCsv);
        $this->assertStringContainsString('"TOTAL PERIODE ACARA";1;300000', $currentMonthCsv);
        $this->assertStringNotContainsString($lastMonth->format('Y-m'), $currentMonthCsv);

        $threeMonthExport = $this->actingAs($user)->get(route('dashboard.monthly-export', ['periode' => '3_bulan']));
        $threeMonthExport->assertOk()->assertStreamed();
        $threeMonthCsv = $threeMonthExport->streamedContent();
        $this->assertStringContainsString(now()->subMonthsNoOverflow(2)->format('Y-m').';0;0', $threeMonthCsv);
        $this->assertStringContainsString(now()->subMonthNoOverflow()->format('Y-m').';1;200000', $threeMonthCsv);
        $this->assertStringContainsString(now()->format('Y-m').';1;300000', $threeMonthCsv);
        $this->assertStringContainsString('"TOTAL PERIODE ACARA";2;500000', $threeMonthCsv);
        $this->assertStringNotContainsString(now()->subMonthsNoOverflow(3)->format('Y-m'), $threeMonthCsv);

    }

    private function createCustomer(): Customer
    {
        return Customer::create([
            'name' => 'Pelanggan Uji',
            'type' => 'perorangan',
            'phone' => '081234567890',
            'address' => 'Bandung',
        ]);
    }

    private function createMenu(): Menu
    {
        return Menu::create([
            'name' => 'Menu Uji',
            'category' => 'Nasi Box',
            'price' => 32000,
            'is_active' => true,
        ]);
    }

    private function createOrder(Customer $customer, array $attributes = []): Order
    {
        return Order::create(array_merge([
            'customer_id' => $customer->id,
            'source' => 'datang_langsung',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(3)->toDateString(),
            'event_location' => 'Lokasi Acara Uji',
            'status' => 'dikonfirmasi',
            'total_amount' => 32000,
        ], $attributes));
    }
}
