<?php

namespace Tests\Feature\Admin;

use App\Models\EconomicReportPreset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Tests\TestCase;

class EconomicReportAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Menonaktifkan CSRF hanya untuk pengujian ini.
     * Middleware auth dan admin tetap aktif.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    /**
     * Membuat user sementara berdasarkan role.
     */
    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Membuat preset untuk kebutuhan pengujian.
     */
    private function createPreset(User $admin): EconomicReportPreset
    {
        return EconomicReportPreset::create([
            'name' => 'Preset Pengujian',
            'period_type' => 'monthly',
            'reference_date' => '2026-11-18',
            'created_by' => $admin->user_id,
        ]);
    }

    /**
     * TC15-19A:
     * Admin dapat membuka dashboard evaluasi ekonomi.
     */
    public function test_admin_can_access_economic_dashboard(): void
    {
        $admin = $this->createUser('admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertOk();
    }

    /**
     * TC15-19B:
     * Customer tidak dapat membuka dashboard Admin.
     */
    public function test_customer_cannot_access_admin_dashboard(): void
    {
        $customer = $this->createUser('customer');

        $response = $this->actingAs($customer)
            ->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    /**
     * TC15-19C:
     * Nelayan tidak dapat membuka dashboard Admin.
     */
    public function test_nelayan_cannot_access_admin_dashboard(): void
    {
        $nelayan = $this->createUser('nelayan');

        $response = $this->actingAs($nelayan)
            ->get(route('admin.dashboard'));

        $response->assertForbidden();
    }

    /**
     * TC15-19D:
     * Customer tidak dapat membuat, mengubah,
     * maupun menghapus preset laporan.
     */
    public function test_customer_cannot_manage_economic_presets(): void
    {
        $admin = $this->createUser('admin');
        $customer = $this->createUser('customer');
        $preset = $this->createPreset($admin);

        $this->actingAs($customer);

        // Create
        $this->post(route('admin.economic-reports.presets.store'), [
            'name' => 'Preset Customer',
            'period_type' => 'monthly',
            'reference_date' => '2026-11-18',
        ])->assertForbidden();

        // Update
        $this->put(
            route('admin.economic-reports.presets.update', [
                'presetId' => $preset->preset_id,
            ]),
            [
                'name' => 'Preset Diubah Customer',
                'period_type' => 'monthly',
                'reference_date' => '2026-11-18',
            ]
        )->assertForbidden();

        // Delete
        $this->delete(
            route('admin.economic-reports.presets.destroy', [
                'presetId' => $preset->preset_id,
            ])
        )->assertForbidden();

        // Pastikan preset asli tetap aman.
        $this->assertDatabaseHas('economic_report_presets', [
            'preset_id' => $preset->preset_id,
            'name' => 'Preset Pengujian',
        ]);

        $this->assertDatabaseCount('economic_report_presets', 1);
    }

    /**
     * TC15-19E:
     * Nelayan tidak dapat membuat, mengubah,
     * maupun menghapus preset laporan.
     */
    public function test_nelayan_cannot_manage_economic_presets(): void
    {
        $admin = $this->createUser('admin');
        $nelayan = $this->createUser('nelayan');
        $preset = $this->createPreset($admin);

        $this->actingAs($nelayan);

        // Create
        $this->post(route('admin.economic-reports.presets.store'), [
            'name' => 'Preset Nelayan',
            'period_type' => 'monthly',
            'reference_date' => '2026-11-18',
        ])->assertForbidden();

        // Update
        $this->put(
            route('admin.economic-reports.presets.update', [
                'presetId' => $preset->preset_id,
            ]),
            [
                'name' => 'Preset Diubah Nelayan',
                'period_type' => 'monthly',
                'reference_date' => '2026-11-18',
            ]
        )->assertForbidden();

        // Delete
        $this->delete(
            route('admin.economic-reports.presets.destroy', [
                'presetId' => $preset->preset_id,
            ])
        )->assertForbidden();

        // Pastikan preset asli tetap aman.
        $this->assertDatabaseHas('economic_report_presets', [
            'preset_id' => $preset->preset_id,
            'name' => 'Preset Pengujian',
        ]);

        $this->assertDatabaseCount('economic_report_presets', 1);
    }

    /**
     * TC15-19F:
     * Admin dapat membuat, mengubah, dan menghapus preset.
     */
    public function test_admin_can_manage_economic_presets(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin);

        // CREATE
        $this->from(route('admin.dashboard'))
            ->post(route('admin.economic-reports.presets.store'), [
                'name' => 'Evaluasi November 2026',
                'period_type' => 'monthly',
                'reference_date' => '2026-11-18',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('economic_report_presets', [
            'name' => 'Evaluasi November 2026',
            'period_type' => 'monthly',
            'reference_date' => '2026-11-18',
            'created_by' => $admin->user_id,
        ]);

        $preset = EconomicReportPreset::where(
            'name',
            'Evaluasi November 2026'
        )->firstOrFail();

        // UPDATE
        $this->from(route('admin.dashboard'))
            ->put(
                route('admin.economic-reports.presets.update', [
                    'presetId' => $preset->preset_id,
                ]),
                [
                    'name' => 'Evaluasi November Revisi',
                    'period_type' => 'yearly',
                    'reference_date' => '2026-11-18',
                ]
            )
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('economic_report_presets', [
            'preset_id' => $preset->preset_id,
            'name' => 'Evaluasi November Revisi',
            'period_type' => 'yearly',
        ]);

        // DELETE
        $this->from(route('admin.dashboard'))
            ->delete(
                route('admin.economic-reports.presets.destroy', [
                    'presetId' => $preset->preset_id,
                ])
            )
            ->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseMissing('economic_report_presets', [
            'preset_id' => $preset->preset_id,
        ]);
    }
}
