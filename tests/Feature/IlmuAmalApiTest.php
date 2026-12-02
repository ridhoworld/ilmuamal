<?php

namespace Tests\Feature;

use App\Models\Insight;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IlmuAmalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_fetch_profile_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'ahmad@ilmudanamal.id',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_USER,
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'ahmad@ilmudanamal.id',
            'password' => 'secret123',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonPath('user.email', 'ahmad@ilmudanamal.id')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_unauthenticated_request_returns_401(): void
    {
        $this->getJson('/api/insights')->assertUnauthorized();
    }

    public function test_user_crud_insights_filter_search_and_status_updates_practiced_at(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $otherUser = User::factory()->create(['role' => User::ROLE_USER]);

        $token = $user->createToken('test')->plainTextToken;

        // Validation error when title/content empty
        $this->withToken($token)
            ->postJson('/api/insights', ['title' => '', 'content' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);

        // Create insight (default status belum)
        $createRes = $this->withToken($token)
            ->postJson('/api/insights', [
                'title' => 'Keutamaan Shalat Dhuha',
                'content' => 'Shalat Dhuha minimal 2 rakaat sebagai sedekah seluruh persendian.',
                'source' => 'Kajian Ustadz Fulan',
                'category' => 'Ibadah',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'belum')
            ->assertJsonPath('data.practiced_at', null);

        $insightId = $createRes->json('data.id');

        // Another user's insight must not be visible or accessible
        $otherInsight = Insight::create([
            'user_id' => $otherUser->id,
            'title' => 'Catatan Orang Lain',
            'content' => 'Rahasia',
            'status' => Insight::STATUS_BELUM,
        ]);

        $this->withToken($token)
            ->getJson("/api/insights/{$otherInsight->id}")
            ->assertForbidden();

        // Update status to sudah -> practiced_at populated
        $sudahRes = $this->withToken($token)
            ->patchJson("/api/insights/{$insightId}/status", ['status' => 'sudah'])
            ->assertOk()
            ->assertJsonPath('data.status', 'sudah');

        $this->assertNotNull($sudahRes->json('data.practiced_at'));

        // Revert status to proses -> practiced_at cleared
        $this->withToken($token)
            ->patchJson("/api/insights/{$insightId}/status", ['status' => 'proses'])
            ->assertOk()
            ->assertJsonPath('data.status', 'proses')
            ->assertJsonPath('data.practiced_at', null);

        // Filter & search + counts
        $this->withToken($token)
            ->getJson('/api/insights?status=proses&search=Dhuha')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('counts.all', 1)
            ->assertJsonPath('counts.proses', 1)
            ->assertJsonPath('counts.belum', 0)
            ->assertJsonPath('counts.sudah', 0);

        // Update insight
        $this->withToken($token)
            ->putJson("/api/insights/{$insightId}", [
                'title' => 'Keutamaan Shalat Dhuha (Update)',
                'content' => 'Isi diperbarui.',
                'source' => 'Kitab Fiqih',
                'category' => 'Ibadah',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Keutamaan Shalat Dhuha (Update)');

        // Delete insight
        $this->withToken($token)
            ->deleteJson("/api/insights/{$insightId}")
            ->assertOk();

        $this->assertDatabaseMissing('insights', ['id' => $insightId]);
    }

    public function test_only_admin_can_manage_users(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $regularUser = User::factory()->create(['role' => User::ROLE_USER]);

        $adminToken = $admin->createToken('admin')->plainTextToken;
        $userToken = $regularUser->createToken('user')->plainTextToken;

        // Regular user forbidden
        $this->withToken($userToken)
            ->getJson('/api/admin/users')
            ->assertForbidden();

        $this->withToken($userToken)
            ->postJson('/api/admin/users', [
                'name' => 'Baru',
                'email' => 'baru@example.com',
                'password' => 'password123',
                'role' => 'user',
            ])
            ->assertForbidden();

        // Admin creates a new user
        auth()->forgetGuards();

        $created = $this->withToken($adminToken)
            ->postJson('/api/admin/users', [
                'name' => 'Fatimah',
                'email' => 'fatimah@ilmudanamal.id',
                'password' => 'password123',
                'role' => 'user',
            ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'fatimah@ilmudanamal.id')
            ->assertJsonPath('data.role', 'user');

        $newUserId = $created->json('data.id');

        // Admin lists users
        $this->withToken($adminToken)
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        // Admin cannot delete themselves
        $this->withToken($adminToken)
            ->deleteJson("/api/admin/users/{$admin->id}")
            ->assertUnprocessable();

        // Admin deletes created user
        $this->withToken($adminToken)
            ->deleteJson("/api/admin/users/{$newUserId}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $newUserId]);
    }

    public function test_user_can_toggle_pin_manage_practice_logs_and_change_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpass123'),
            'role' => User::ROLE_USER,
        ]);
        $token = $user->createToken('mobile')->plainTextToken;

        $insight = Insight::create([
            'user_id' => $user->id,
            'title' => 'Dzikir Pagi',
            'content' => 'Dibaca setelah Subuh',
            'status' => Insight::STATUS_BELUM,
        ]);

        // Toggle pin on
        $this->withToken($token)
            ->patchJson("/api/insights/{$insight->id}/pin")
            ->assertOk()
            ->assertJsonPath('data.is_pinned', true);

        // Add practice log -> auto-promotes status from belum to proses
        $logRes = $this->withToken($token)
            ->postJson("/api/insights/{$insight->id}/logs", [
                'practiced_date' => '2026-12-02',
                'note' => 'Alhamdulillah istiqamah ba\'da Subuh',
            ])
            ->assertCreated()
            ->assertJsonPath('data.practiced_date', '2026-12-02')
            ->assertJsonPath('insight.status', 'proses')
            ->assertJsonPath('insight.practice_logs_count', 1);

        $logId = $logRes->json('data.id');

        // List practice logs
        $this->withToken($token)
            ->getJson("/api/insights/{$insight->id}/logs")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Delete practice log
        $this->withToken($token)
            ->deleteJson("/api/insights/{$insight->id}/logs/{$logId}")
            ->assertOk()
            ->assertJsonPath('insight.practice_logs_count', 0);

        // Change password with wrong current password -> 422
        $this->withToken($token)
            ->putJson('/api/me/password', [
                'current_password' => 'wrongpass',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertUnprocessable();

        // Change password with valid current password -> 200
        $this->withToken($token)
            ->putJson('/api/me/password', [
                'current_password' => 'oldpass123',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }
}
