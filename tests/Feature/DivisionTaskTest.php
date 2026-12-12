<?php

namespace Tests\Feature;

use App\Models\DivisionTask;
use App\Models\User;
use App\Models\WeddingEvent;
use App\Models\WeddingTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisionTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_assigns_task_to_peralatan_division_and_monitors_prepared_items(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Utama']);
        $peralatan = User::factory()
            ->division('Peralatan', ['tasks'])
            ->create(['name' => 'Budi Peralatan', 'email' => 'peralatan@yanscateringgroup']);
        $dapur = User::factory()
            ->division('Dapur', ['tasks'])
            ->create(['name' => 'Siti Dapur', 'email' => 'dapur@yanscateringgroup']);

        $storeResponse = $this->actingAs($admin)->post(route('tasks.store'), [
            'assigned_user_id' => $peralatan->id,
            'title' => 'Siapkan Peralatan Prasmanan Gedung',
            'description' => 'Muat ke mobil box jam 06.00 WIB.',
            'due_date' => now()->addDays(2)->toDateString(),
            'items_text' => "Chafing dish | 8 unit\nPiring keramik | 300 pcs | Cek kondisi tidak retak",
        ]);

        $task = DivisionTask::with('items')->firstOrFail();
        $storeResponse->assertRedirect(route('tasks.show', $task));
        $this->assertCount(2, $task->items);

        // Divisi Peralatan otomatis melihat tugasnya
        $this->actingAs($peralatan)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Siapkan Peralatan Prasmanan Gedung')
            ->assertSee('Chafing dish')
            ->assertSee('Piring keramik');

        // Divisi lain tidak melihat dan tidak boleh mengakses tugas Divisi Peralatan
        $this->actingAs($dapur)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSee('Siapkan Peralatan Prasmanan Gedung');

        $this->actingAs($dapur)
            ->get(route('tasks.show', $task))
            ->assertForbidden();

        // Divisi Peralatan menandai item yang sudah disiapkan
        [$item1, $item2] = [$task->items[0], $task->items[1]];

        $this->actingAs($peralatan)
            ->patch(route('tasks.progress', $task), [
                'status' => DivisionTask::STATUS_IN_PROGRESS,
                'division_notes' => 'Chafing dish sudah masuk mobil, piring sedang dikemas.',
                'items' => [
                    [
                        'id' => $item1->id,
                        'is_prepared' => '1',
                        'notes' => 'Sudah masuk mobil box',
                    ],
                    [
                        'id' => $item2->id,
                        'is_prepared' => '0',
                        'notes' => 'Sedang dilap dan dicek',
                    ],
                ],
            ])
            ->assertRedirect(route('tasks.show', $task));

        $item1->refresh();
        $item2->refresh();
        $this->assertTrue($item1->is_prepared);
        $this->assertSame($peralatan->id, $item1->prepared_by);
        $this->assertFalse($item2->is_prepared);

        // Admin memantau apa saja yang sudah disiapkan di dashboard tugas & detail tugas
        $this->actingAs($admin)
            ->get(route('tasks.index', ['division_id' => $peralatan->id]))
            ->assertOk()
            ->assertSee('1 dari 2 item sudah disiapkan')
            ->assertSee('50%')
            ->assertSee('Chafing dish sudah masuk mobil, piring sedang dikemas.');

        $this->actingAs($admin)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('1 / 2 siap (50%)')
            ->assertSee('Sudah masuk mobil box')
            ->assertSee('Budi Peralatan');
    }

    public function test_wedding_division_tasks_and_inventory_automatically_appear_for_linked_division_login(): void
    {
        $admin = User::factory()->create();
        $peralatan = User::factory()
            ->division('Peralatan', ['tasks'])
            ->create(['name' => 'Budi Peralatan']);
        $dapur = User::factory()
            ->division('Dapur', ['tasks'])
            ->create(['name' => 'Siti Dapur']);

        $weddingEvent = WeddingEvent::factory()->create([
            'bride_name' => 'Nadia',
            'groom_name' => 'Fajar',
        ]);

        // Admin menambahkan divisi Peralatan di Event Wedding yang terhubung ke akun login Peralatan
        $this->actingAs($admin)
            ->post(route('weddings.divisions.store', $weddingEvent), [
                'user_id' => $peralatan->id,
                'name' => 'Peralatan',
                'leader_name' => 'Budi Peralatan',
            ])
            ->assertRedirect(route('weddings.show', $weddingEvent));

        $divisionAssignment = $weddingEvent->divisions()->firstOrFail();

        $weddingTask = $weddingEvent->tasks()->create([
            'division_assignment_id' => $divisionAssignment->id,
            'title' => 'Siapkan tenda & pemanas buffet',
            'due_date' => now()->addDays(3),
            'status' => WeddingTask::STATUS_NOT_STARTED,
        ]);

        $inventoryItem = $weddingEvent->inventoryItems()->create([
            'division_assignment_id' => $divisionAssignment->id,
            'section_name' => 'Perlengkapan Buffet',
            'item_name' => 'Roll Top Chafing Dish',
            'quantity' => 6,
            'required_quantity' => '6 unit',
            'is_brought' => false,
            'return_status' => 'belum_diperiksa',
        ]);

        // Login Divisi Peralatan langsung melihat tugas & barang Event Wedding tersebut
        $this->actingAs($peralatan)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Siapkan tenda & pemanas buffet')
            ->assertSee('Roll Top Chafing Dish')
            ->assertSee('Nadia & Fajar');

        // Divisi Peralatan update status tugas & tandai barang sudah disiapkan/dibawa
        $this->actingAs($peralatan)
            ->patch(route('tasks.wedding-task.toggle', $weddingTask), [
                'status' => WeddingTask::STATUS_COMPLETED,
            ])
            ->assertRedirect();

        $this->actingAs($peralatan)
            ->patch(route('tasks.wedding-inventory.batch'), [
                'items' => [
                    [
                        'id' => $inventoryItem->id,
                        'is_brought' => '1',
                        'notes' => 'Sudah dicek lengkap 6 unit',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(WeddingTask::STATUS_COMPLETED, $weddingTask->fresh()->status);
        $this->assertTrue($inventoryItem->fresh()->is_brought);
        $this->assertSame('Sudah dicek lengkap 6 unit', $inventoryItem->fresh()->notes);

        // Divisi lain tidak boleh mengubah tugas/barang milik Divisi Peralatan
        $this->actingAs($dapur)
            ->patch(route('tasks.wedding-task.toggle', $weddingTask), [
                'status' => WeddingTask::STATUS_NOT_STARTED,
            ])
            ->assertForbidden();

        $this->actingAs($dapur)
            ->patch(route('tasks.wedding-inventory.batch'), [
                'items' => [
                    [
                        'id' => $inventoryItem->id,
                        'is_brought' => '0',
                        'notes' => 'Bypass',
                    ],
                ],
            ])
            ->assertForbidden();
    }

    public function test_division_user_cannot_create_edit_or_delete_admin_tasks(): void
    {
        $admin = User::factory()->create();
        $peralatan = User::factory()->division('Peralatan', ['tasks'])->create();

        $task = DivisionTask::create([
            'assigned_user_id' => $peralatan->id,
            'created_by' => $admin->id,
            'title' => 'Cek Peralatan',
        ]);

        $this->actingAs($peralatan)->get(route('tasks.create'))->assertForbidden();
        $this->actingAs($peralatan)->post(route('tasks.store'), [])->assertForbidden();
        $this->actingAs($peralatan)->get(route('tasks.edit', $task))->assertForbidden();
        $this->actingAs($peralatan)->delete(route('tasks.destroy', $task))->assertForbidden();
        $this->actingAs($peralatan)->post(route('tasks.items.store', $task), ['item_name' => 'X'])->assertForbidden();
    }

    public function test_division_can_fetch_offline_snapshot_and_sync_queued_updates_when_back_online(): void
    {
        $admin = User::factory()->create();
        $peralatan = User::factory()
            ->division('Peralatan', ['tasks'])
            ->create(['name' => 'Budi Peralatan']);

        $task = DivisionTask::create([
            'assigned_user_id' => $peralatan->id,
            'created_by' => $admin->id,
            'title' => 'Siapkan Alat Gedung',
            'status' => DivisionTask::STATUS_NOT_STARTED,
        ]);

        $item1 = $task->items()->create([
            'item_name' => 'Chafing Dish',
            'quantity' => '8 unit',
            'is_prepared' => false,
        ]);

        $weddingEvent = WeddingEvent::factory()->create();
        $divisionAssignment = $weddingEvent->divisions()->create([
            'user_id' => $peralatan->id,
            'name' => 'Peralatan',
            'leader_name' => 'Budi Peralatan',
        ]);
        $weddingTask = $weddingEvent->tasks()->create([
            'division_assignment_id' => $divisionAssignment->id,
            'title' => 'Loading alat ke venue',
            'status' => WeddingTask::STATUS_NOT_STARTED,
        ]);
        $inventoryItem = $weddingEvent->inventoryItems()->create([
            'division_assignment_id' => $divisionAssignment->id,
            'section_name' => 'Alat Sajian',
            'item_name' => 'Sendok Soup',
            'quantity' => 10,
            'required_quantity' => '10 pcs',
            'is_brought' => false,
            'return_status' => 'belum_diperiksa',
        ]);

        // Ambil snapshot offline
        $snapshotResponse = $this->actingAs($peralatan)
            ->getJson(route('tasks.offline-snapshot'))
            ->assertOk()
            ->assertJsonPath('user_id', $peralatan->id)
            ->assertJsonCount(1, 'tasks')
            ->assertJsonCount(1, 'wedding_tasks')
            ->assertJsonCount(1, 'wedding_inventory_items');

        $this->assertContains(route('tasks.show', $task, false), $snapshotResponse->json('task_urls'));

        // Simulasikan sinkronisasi batch setelah perangkat online kembali
        $offlineTime = now()->subMinutes(15)->toIso8601String();

        $this->actingAs($peralatan)
            ->postJson(route('tasks.offline-sync'), [
                'operations' => [
                    [
                        'client_op_id' => 'op_1',
                        'type' => 'division_task_progress',
                        'queued_at' => $offlineTime,
                        'payload' => [
                            'task_id' => $task->id,
                            'status' => DivisionTask::STATUS_COMPLETED,
                            'division_notes' => 'Disiapkan saat offline di basement venue',
                            'items' => [
                                [
                                    'id' => $item1->id,
                                    'is_prepared' => true,
                                    'notes' => 'Sudah siap di truk',
                                ],
                            ],
                        ],
                    ],
                    [
                        'client_op_id' => 'op_2',
                        'type' => 'wedding_task_status',
                        'queued_at' => $offlineTime,
                        'payload' => [
                            'wedding_task_id' => $weddingTask->id,
                            'status' => WeddingTask::STATUS_COMPLETED,
                        ],
                    ],
                    [
                        'client_op_id' => 'op_3',
                        'type' => 'wedding_inventory_batch',
                        'queued_at' => $offlineTime,
                        'payload' => [
                            'items' => [
                                [
                                    'id' => $inventoryItem->id,
                                    'is_brought' => true,
                                    'notes' => 'Lengkap 10 pcs',
                                ],
                            ],
                        ],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('synced_count', 3)
            ->assertJsonPath('synced_op_ids', ['op_1', 'op_2', 'op_3']);

        $this->assertSame(DivisionTask::STATUS_COMPLETED, $task->fresh()->status);
        $this->assertSame('Disiapkan saat offline di basement venue', $task->fresh()->division_notes);
        $this->assertTrue($item1->fresh()->is_prepared);
        $this->assertSame('Sudah siap di truk', $item1->fresh()->notes);
        $this->assertSame(WeddingTask::STATUS_COMPLETED, $weddingTask->fresh()->status);
        $this->assertTrue($inventoryItem->fresh()->is_brought);
        $this->assertSame('Lengkap 10 pcs', $inventoryItem->fresh()->notes);
    }

    public function test_division_user_cannot_offline_sync_another_divisions_task(): void
    {
        $admin = User::factory()->create();
        $peralatan = User::factory()->division('Peralatan', ['tasks'])->create();
        $dapur = User::factory()->division('Dapur', ['tasks'])->create();

        $task = DivisionTask::create([
            'assigned_user_id' => $peralatan->id,
            'created_by' => $admin->id,
            'title' => 'Khusus Peralatan',
            'status' => DivisionTask::STATUS_NOT_STARTED,
        ]);

        $this->actingAs($dapur)
            ->postJson(route('tasks.offline-sync'), [
                'operations' => [
                    [
                        'client_op_id' => 'op_hijack',
                        'type' => 'division_task_progress',
                        'payload' => [
                            'task_id' => $task->id,
                            'status' => DivisionTask::STATUS_COMPLETED,
                            'items' => [],
                        ],
                    ],
                ],
            ])
            ->assertForbidden();

        $this->assertSame(DivisionTask::STATUS_NOT_STARTED, $task->fresh()->status);
    }
}
