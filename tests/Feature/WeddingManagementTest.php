<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use App\Models\WeddingDivisionAssignment;
use App\Models\WeddingEvent;
use App\Models\WeddingTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeddingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_wedding_ordering_requires_authentication_and_creates_a_wedding_order_with_checklist(): void
    {
        $this->get(route('weddings.index'))->assertRedirect(route('login'));

        $user = User::factory()->create();
        $customer = Customer::factory()->create();
        $menu = Menu::create([
            'name' => 'Paket Wedding Uji',
            'category' => 'Wedding',
            'price' => 150000,
            'is_active' => true,
        ]);
        $eventDate = now()->addDays(30)->toDateString();

        $this->actingAs($user)
            ->get(route('orders.create', ['wedding' => 1]))
            ->assertOk()
            ->assertSee('Event Wedding')
            ->assertSee('Nama mempelai wanita');

        $response = $this->post(route('orders.store'), [
            'customer_mode' => 'existing',
            'customer_id' => $customer->id,
            'source' => 'whatsapp',
            'order_date' => today()->toDateString(),
            'event_date' => $eventDate,
            'event_location' => 'Gedung Uji Bandung',
            'event_schedule' => 'Akad 09.00, resepsi 11.00',
            'participant_count' => 300,
            'is_wedding' => 1,
            'bride_name' => 'Alya Putri',
            'groom_name' => 'Raka Pratama',
            'items' => [
                [
                    'type' => 'menu',
                    'id' => $menu->id,
                    'price' => $menu->price,
                    'qty' => 300,
                ],
            ],
        ]);

        $order = Order::latest('id')->firstOrFail();
        $weddingEvent = $order->weddingEvent()->firstOrFail();

        $response->assertRedirect(route('weddings.show', $weddingEvent));
        $this->assertDatabaseHas('wedding_events', [
            'order_id' => $order->id,
            'bride_name' => 'Alya Putri',
            'groom_name' => 'Raka Pratama',
        ]);
        $this->assertDatabaseCount('wedding_tasks', count(WeddingEvent::PREPARATION_TASKS));

        $this->put(route('weddings.update', $weddingEvent), [
            'bride_name' => 'Alya Putri',
            'groom_name' => 'Raka Pratama',
            'loading_schedule' => 'Jumat siang - sore',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_events', [
            'id' => $weddingEvent->id,
            'loading_schedule' => 'Jumat siang - sore',
        ]);

        $this->get(route('weddings.show', $weddingEvent))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee('Raka Pratama')
            ->assertSee('Gedung Uji Bandung')
            ->assertSee('Jumat siang - sore')
            ->assertSee('Finalisasi jumlah tamu, menu, dan kebutuhan porsi');

        $this->get(route('weddings.index'))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee($order->order_number);
    }

    public function test_admin_can_assign_division_leaders_and_update_event_preparation_tasks(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create();

        $this->actingAs($user)
            ->post(route('weddings.divisions.store', $weddingEvent), [
                'name' => 'Catering',
                'leader_name' => 'Dina Sari',
                'leader_phone' => '081234567890',
                'responsibilities' => 'Koordinasi menu dan waktu penyajian.',
            ])
            ->assertRedirect(route('weddings.show', $weddingEvent));

        $division = $weddingEvent->divisions()->firstOrFail();

        $this->assertDatabaseHas('wedding_division_assignments', [
            'wedding_event_id' => $weddingEvent->id,
            'name' => 'Catering',
            'leader_name' => 'Dina Sari',
        ]);

        $this->post(route('weddings.tasks.store', $weddingEvent), [
            'title' => 'Konfirmasi jumlah tamu',
            'division_assignment_id' => $division->id,
            'due_date' => today()->addDays(3)->toDateString(),
            'status' => WeddingTask::STATUS_NOT_STARTED,
            'notes' => 'Minta jumlah final dari pemesan.',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $task = $weddingEvent->tasks()->where('title', 'Konfirmasi jumlah tamu')->firstOrFail();

        $this->put(route('weddings.tasks.update', [$weddingEvent, $task]), [
            'title' => 'Konfirmasi jumlah tamu',
            'division_assignment_id' => $division->id,
            'due_date' => today()->addDays(3)->toDateString(),
            'status' => WeddingTask::STATUS_COMPLETED,
            'notes' => 'Jumlah final sudah dikonfirmasi.',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_tasks', [
            'id' => $task->id,
            'division_assignment_id' => $division->id,
            'status' => WeddingTask::STATUS_COMPLETED,
            'notes' => 'Jumlah final sudah dikonfirmasi.',
        ]);

        $this->delete(route('weddings.divisions.destroy', [$weddingEvent, $division]))
            ->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_tasks', [
            'id' => $task->id,
            'division_assignment_id' => null,
        ]);
    }

    public function test_wedding_task_cannot_be_assigned_to_another_events_division(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create();
        $otherEvent = WeddingEvent::factory()->create();
        $otherDivision = WeddingDivisionAssignment::factory()->for($otherEvent)->create();

        $this->post(route('weddings.tasks.store', $weddingEvent), [
            'title' => 'Persiapan tanpa login',
            'status' => WeddingTask::STATUS_NOT_STARTED,
        ])->assertRedirect(route('login'));

        $response = $this->actingAs($user)
            ->post(route('weddings.tasks.store', $weddingEvent), [
                'title' => 'Konfirmasi vendor',
                'division_assignment_id' => $otherDivision->id,
                'status' => WeddingTask::STATUS_NOT_STARTED,
            ]);

        $response->assertSessionHasErrors('division_assignment_id');
        $this->assertDatabaseMissing('wedding_tasks', [
            'wedding_event_id' => $weddingEvent->id,
            'title' => 'Konfirmasi vendor',
        ]);

        $this->put(route('weddings.divisions.update', [$weddingEvent, $otherDivision]), [
            'name' => 'Dekorasi',
            'leader_name' => 'Leader lain',
        ])->assertNotFound();
    }

    public function test_assigned_preparation_can_be_checked_off_and_unchecked(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create();
        $division = $weddingEvent->divisions()->create([
            'name' => 'Catering',
            'leader_name' => 'Dina Sari',
        ]);
        $task = $weddingEvent->tasks()->create([
            'division_assignment_id' => $division->id,
            'title' => 'Siapkan area penyajian',
            'status' => WeddingTask::STATUS_NOT_STARTED,
        ]);

        $this->patch(route('weddings.tasks.checklist', [$weddingEvent, $task]), [
            'is_completed' => true,
        ])->assertRedirect(route('login'));

        $this->actingAs($user)
            ->patch(route('weddings.tasks.checklist', [$weddingEvent, $task]), [
                'is_completed' => true,
            ])
            ->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_tasks', [
            'id' => $task->id,
            'status' => WeddingTask::STATUS_COMPLETED,
        ]);

        $this->patch(route('weddings.tasks.checklist', [$weddingEvent, $task]), [
            'is_completed' => false,
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_tasks', [
            'id' => $task->id,
            'status' => WeddingTask::STATUS_NOT_STARTED,
        ]);
    }

    public function test_inventory_checklist_tracks_items_brought_and_return_completeness(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create();
        $otherEvent = WeddingEvent::factory()->create();
        $division = $weddingEvent->divisions()->create([
            'name' => 'Catering',
            'leader_name' => 'Dina Sari',
        ]);
        $serviceDivision = $weddingEvent->divisions()->create([
            'name' => 'Service',
            'leader_name' => 'Budi Santoso',
        ]);
        $otherDivision = WeddingDivisionAssignment::factory()->for($otherEvent)->create();
        $itemDetails = [
            'groups' => [
                [
                    'name' => 'Plastik & Consumable',
                    'description' => 'Bahan habis pakai untuk operasional wedding',
                    'division_assignment_id' => $division->id,
                    'items_text' => "Nampan saji | 8 pcs | Pastikan tidak ada yang tertinggal.\nSendok\t100 pcs\nKain lap",
                ],
                [
                    'name' => 'Peralatan Service',
                    'description' => 'Alat bantu untuk tim service',
                    'division_assignment_id' => $serviceDivision->id,
                    'items_text' => 'Sarung tangan | 12 pasang',
                ],
            ],
        ];

        $this->post(route('weddings.inventory-items.store', $weddingEvent), $itemDetails)
            ->assertRedirect(route('login'));

        $this->actingAs($user)
            ->post(route('weddings.inventory-items.store', $weddingEvent), [
                'groups' => [
                    [
                        ...$itemDetails['groups'][0],
                        'division_assignment_id' => $otherDivision->id,
                    ],
                ],
            ])
            ->assertSessionHasErrors('groups.0.division_assignment_id');

        $this->assertDatabaseMissing('wedding_inventory_items', [
            'wedding_event_id' => $weddingEvent->id,
            'item_name' => 'Nampan saji',
        ]);

        $this->post(route('weddings.inventory-items.store', $weddingEvent), [
            ...$itemDetails,
            'groups' => [
                [
                    'name' => 'Barang',
                    'division_assignment_id' => $division->id,
                    'items_text' => "Nampan saji | 8 pcs\n | 100",
                ],
            ],
        ])->assertSessionHasErrors('groups.0.items_text');

        $this->assertDatabaseCount('wedding_inventory_items', 0);

        $this->post(route('weddings.inventory-items.store', $weddingEvent), $itemDetails)
            ->assertRedirect(route('weddings.show', $weddingEvent));

        $inventoryItem = $weddingEvent->inventoryItems()->where('item_name', 'Nampan saji')->firstOrFail();

        $this->assertDatabaseCount('wedding_inventory_items', 4);
        $this->assertDatabaseHas('wedding_inventory_items', [
            'wedding_event_id' => $weddingEvent->id,
            'item_name' => 'Sendok',
            'required_quantity' => '100 pcs',
            'division_assignment_id' => $division->id,
            'section_name' => 'Plastik & Consumable',
            'section_description' => 'Bahan habis pakai untuk operasional wedding',
        ]);
        $this->assertDatabaseHas('wedding_inventory_items', [
            'wedding_event_id' => $weddingEvent->id,
            'item_name' => 'Kain lap',
            'required_quantity' => 'Secukupnya',
        ]);
        $this->assertDatabaseHas('wedding_inventory_items', [
            'wedding_event_id' => $weddingEvent->id,
            'item_name' => 'Sarung tangan',
            'section_name' => 'Peralatan Service',
            'division_assignment_id' => $serviceDivision->id,
        ]);

        $this->put(route('weddings.inventory-items.update', [$weddingEvent, $inventoryItem]), [
            'division_assignment_id' => $division->id,
            'section_name' => 'Plastik & Consumable',
            'item_name' => 'Nampan saji',
            'required_quantity' => '8 pcs',
            'is_brought' => true,
            'return_status' => 'tidak_lengkap',
            'notes' => 'Pastikan tidak ada yang tertinggal.',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->patch(route('weddings.inventory-items.checklist', [$weddingEvent, $inventoryItem]), [
            'is_brought' => true,
            'return_status' => 'lengkap',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_inventory_items', [
            'id' => $inventoryItem->id,
            'is_brought' => true,
            'return_status' => 'lengkap',
        ]);

        $this->patch(route('weddings.inventory-items.checklist', [$weddingEvent, $inventoryItem]), [
            'is_brought' => false,
            'return_status' => 'tidak_lengkap',
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_inventory_items', [
            'id' => $inventoryItem->id,
            'is_brought' => false,
            'return_status' => 'tidak_lengkap',
            'required_quantity' => '8 pcs',
            'section_name' => 'Plastik & Consumable',
        ]);

        $secondInventoryItem = $weddingEvent->inventoryItems()->where('item_name', 'Sendok')->firstOrFail();

        $this->patch(route('weddings.inventory-items.checklist.batch', $weddingEvent), [
            'items' => [
                $inventoryItem->id => [
                    'id' => $inventoryItem->id,
                    'item_name' => 'Nampan saji besar',
                    'required_quantity' => '12 tray',
                    'notes' => 'Catatan barang sudah diedit.',
                    'is_brought' => true,
                    'return_status' => 'lengkap',
                ],
                $secondInventoryItem->id => [
                    'id' => $secondInventoryItem->id,
                    'item_name' => 'Sendok makan',
                    'required_quantity' => '150 pcs',
                    'notes' => 'Hitung sebelum dan setelah acara.',
                    'is_brought' => false,
                    'return_status' => 'belum_diperiksa',
                ],
            ],
        ])->assertRedirect(route('weddings.show', $weddingEvent));

        $this->assertDatabaseHas('wedding_inventory_items', [
            'id' => $inventoryItem->id,
            'item_name' => 'Nampan saji besar',
            'required_quantity' => '12 tray',
            'notes' => 'Catatan barang sudah diedit.',
            'is_brought' => true,
            'return_status' => 'lengkap',
        ]);
        $this->assertDatabaseHas('wedding_inventory_items', [
            'id' => $secondInventoryItem->id,
            'item_name' => 'Sendok makan',
            'required_quantity' => '150 pcs',
            'notes' => 'Hitung sebelum dan setelah acara.',
            'is_brought' => false,
            'return_status' => 'belum_diperiksa',
        ]);

        $foreignInventoryItem = $otherEvent->inventoryItems()->create([
            'division_assignment_id' => $otherDivision->id,
            'section_name' => 'Barang divisi lain',
            'item_name' => 'Barang event lain',
            'quantity' => 1,
            'required_quantity' => '1',
            'is_brought' => false,
            'return_status' => 'belum_diperiksa',
        ]);

        $this->patch(route('weddings.inventory-items.checklist.batch', $weddingEvent), [
            'items' => [
                $foreignInventoryItem->id => [
                    'id' => $foreignInventoryItem->id,
                    'item_name' => 'Barang event lain',
                    'required_quantity' => '1',
                    'notes' => null,
                    'is_brought' => false,
                    'return_status' => 'belum_diperiksa',
                ],
            ],
        ])->assertSessionHasErrors("items.{$foreignInventoryItem->id}.id");

        $this->get(route('weddings.show', $weddingEvent))
            ->assertOk()
            ->assertSee('Nampan saji besar')
            ->assertSee('12 tray')
            ->assertSee('Catatan barang sudah diedit.')
            ->assertSee('Checklist Persiapan Wedding')
            ->assertSee('Peralatan Service')
            ->assertSee('Bahan habis pakai untuk operasional wedding')
            ->assertSee('Keterangan')
            ->assertSee('Dibawa')
            ->assertSee('Closing')
            ->assertDontSee('Atur kelompok/divisi atau hapus barang')
            ->assertSee('Simpan Semua Perubahan')
            ->assertSee(route('weddings.inventory-items.checklist.batch', $weddingEvent), false);

        $this->put(route('weddings.inventory-items.update', [$otherEvent, $inventoryItem]), [
            'division_assignment_id' => $division->id,
            'section_name' => 'Plastik & Consumable',
            'item_name' => 'Nampan saji',
            'required_quantity' => '8 pcs',
            'is_brought' => true,
            'return_status' => 'tidak_lengkap',
        ])->assertNotFound();
    }

    public function test_wedding_details_escape_user_provided_content(): void
    {
        $user = User::factory()->create();
        $weddingEvent = WeddingEvent::factory()->create([
            'bride_name' => '<script>alert(1)</script>',
            'groom_name' => 'Groom',
        ]);
        $weddingEvent->divisions()->create([
            'name' => 'Catering',
            'leader_name' => '<img src=x onerror=alert(1)>',
            'leader_phone' => null,
            'responsibilities' => 'Koordinasi hidangan',
        ]);

        $response = $this->actingAs($user)->get(route('weddings.show', $weddingEvent));

        $response->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('&lt;img', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
