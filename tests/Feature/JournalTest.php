<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Accounting\Models\JournalEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class JournalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['superadmin', 'admin', 'employee'] as $r) {
            Role::findOrCreate($r, 'web');
        }
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    /** @param array<int, array<string, mixed>> $lines */
    private function payload(array $lines, string $category = 'Payroll'): array
    {
        return [
            'date' => '2025-10-15',
            'memo' => 'To record payroll for the Oct 1–15 cycle.',
            'category' => $category,
            'lines' => $lines,
        ];
    }

    public function test_admin_can_list_journal_entries(): void
    {
        $this->signIn('admin');
        $this->postJson('/api/v1/admin/journal', $this->payload([
            ['account' => 'Salaries & Wages Expense', 'debit' => 980000],
            ['account' => 'Cash in Bank', 'credit' => 803600],
            ['account' => 'Statutory Deductions Payable', 'credit' => 176400],
        ]))->assertStatus(201);

        $this->getJson('/api/v1/admin/journal')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'ref', 'date', 'memo', 'category', 'lines', 'total_debit', 'total_credit']]]);
    }

    public function test_employee_cannot_access_journal(): void
    {
        $this->signIn('employee');
        $this->getJson('/api/v1/admin/journal')->assertStatus(403);
    }

    public function test_guest_cannot_access_journal(): void
    {
        $this->getJson('/api/v1/admin/journal')->assertStatus(401);
    }

    public function test_admin_can_post_a_balanced_entry(): void
    {
        $this->signIn('admin');

        $res = $this->postJson('/api/v1/admin/journal', $this->payload([
            ['account' => 'Salaries & Wages Expense', 'debit' => 980000],
            ['account' => 'Cash in Bank', 'credit' => 803600],
            ['account' => 'Statutory Deductions Payable', 'credit' => 176400],
        ]));

        $res->assertStatus(201)
            ->assertJsonPath('data.category', 'Payroll')
            ->assertJsonPath('data.total_debit', 980000)
            ->assertJsonPath('data.total_credit', 980000)
            ->assertJsonPath('data.ref', 'JE-2025-001');

        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseCount('journal_lines', 3);
    }

    public function test_unbalanced_entry_is_rejected(): void
    {
        $this->signIn('admin');

        $this->postJson('/api/v1/admin/journal', $this->payload([
            ['account' => 'Salaries & Wages Expense', 'debit' => 980000],
            ['account' => 'Cash in Bank', 'credit' => 800000],
        ]))->assertStatus(422)->assertJsonValidationErrors('lines');

        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_line_cannot_be_both_debit_and_credit(): void
    {
        $this->signIn('admin');

        $this->postJson('/api/v1/admin/journal', $this->payload([
            ['account' => 'Mixed line', 'debit' => 100, 'credit' => 100],
            ['account' => 'Cash in Bank', 'credit' => 100],
            ['account' => 'Revenue', 'debit' => 100],
        ]))->assertStatus(422);
    }
}
