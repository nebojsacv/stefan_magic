<?php

namespace Tests\Feature;

use App\Models\Questionnaire;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Who may open which panel and which evidence file, and where evidence is kept.
 */
class CloudReadinessTest extends TestCase
{
    use RefreshDatabase;

    private function questionnaireOf(User $owner): Questionnaire
    {
        $vendorId = DB::table('vendors')->insertGetId([
            'user_id' => $owner->id, 'name' => 'Vendor', 'poc_name' => 'Ana', 'poc_email' => 'ana@example.com',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $id = DB::table('questionnaires')->insertGetId([
            'unique_id' => 'q-'.$owner->id, 'vendor_id' => $vendorId, 'user_id' => $owner->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return Questionnaire::findOrFail($id);
    }

    public function test_only_super_admins_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super']))->get('/admin')->assertOk();

        auth()->logout();
        $this->actingAs(User::factory()->create(['role' => 'tester']))->get('/admin')->assertForbidden();
    }

    public function test_customers_open_the_customer_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'tester']))->get('/app')->assertOk();
    }

    public function test_evidence_opens_only_for_its_owner_and_super_admins(): void
    {
        Storage::fake('evidence');
        $owner = User::factory()->create(['role' => 'tester']);
        $questionnaire = $this->questionnaireOf($owner);
        Storage::disk('evidence')->put("questionnaire-evidence/{$questionnaire->id}/policy.pdf", '%PDF-1.4 test');
        $url = "/evidence/{$questionnaire->id}/policy.pdf";

        $this->get($url)->assertRedirect('/login');
        $this->get('/login')->assertRedirect('/app/login');
        $this->actingAs($owner)->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'tester']))->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'super']))->get($url)->assertOk();
        $this->actingAs($owner)->get("/evidence/{$questionnaire->id}/missing.pdf")->assertNotFound();
        $this->actingAs($owner)->get("/evidence/{$questionnaire->id}/../../.env")->assertNotFound();
    }

    public function test_evidence_goes_to_the_bucket_on_cloud(): void
    {
        $this->assertSame('local', config('filesystems.disks.evidence.driver'));
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
        $this->assertStringContainsString("'evidence'", file_get_contents(app_path('Livewire/PublicQuestionnaire.php')));
    }
}
