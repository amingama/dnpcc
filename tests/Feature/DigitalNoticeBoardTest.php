<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Models\NoticeAttachment;
use App\Models\NoticeRead;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DigitalNoticeBoardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /**
     * Test 1: Guest is redirected to login
     */
    public function test_guest_is_redirected_to_login_when_accessing_notice_board(): void
    {
        $response = $this->get('/papan-informasaun');
        $response->assertRedirect('/login');
    }

    /**
     * Test 2: Authenticated user can view Digital Notice Board
     */
    public function test_authenticated_user_can_view_notice_board(): void
    {
        $user = User::where('username', 'superadmin')->first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/papan-informasaun');
        $response->assertStatus(200);
        $response->assertSee('Papan Informasaun Digital', false);
        $response->assertSee('ANÚNSIU OFISIÁL', false);
        $response->assertSee('Informasaun Válidu', false);
    }

    /**
     * Test 3: Dashboard displays PAPAN INFORMASAUN DIGITAL section with cards
     */
    public function test_dashboard_displays_digital_notice_board_section(): void
    {
        $user = User::where('username', 'superadmin')->first();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('PAPAN INFORMASAUN DIGITAL', false);
        $response->assertSee('LEE INFORMASAUN', false);
    }

    /**
     * Test 4: Viewing notice detail increments view count and records read
     */
    public function test_viewing_notice_detail_records_read_and_increments_views(): void
    {
        $user = User::where('username', 'superadmin')->first();
        $notice = Notice::first();
        $this->assertNotNull($notice);

        $initialViews = $notice->views_count;

        $response = $this->actingAs($user)->get("/papan-informasaun/{$notice->id}");
        $response->assertStatus(200);
        $response->assertSee($notice->title, false);

        $notice->refresh();
        $this->assertEquals($initialViews + 1, $notice->views_count);

        $this->assertDatabaseHas('notice_reads', [
            'notice_id' => $notice->id,
            'user_id' => $user->id,
        ]);
    }

    /**
     * Test 5: Authorized user can create and publish notice with attachment
     */
    public function test_authorized_user_can_create_and_publish_notice(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $category = NoticeCategory::first();

        $fakePdf = UploadedFile::fake()->create('sirkular_ofisial.pdf', 300, 'application/pdf');

        $response = $this->actingAs($superadmin)->post('/papan-informasaun', [
            'title' => 'Anúnsiu Teste Nasionál ' . time(),
            'category_id' => $category->id,
            'priority' => 'kritiku',
            'summary' => 'Resumu anúnsiu teste ba teste automated.',
            'content' => '<p>Konteúdu kompletu anúnsiu teste nian.</p>',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'valid_from' => now()->toDateString(),
            'valid_until' => now()->addDays(10)->toDateString(),
            'status' => 'publikadu',
            'attachments' => [$fakePdf],
        ]);

        $response->assertRedirect();

        $created = Notice::latest('id')->first();
        $this->assertNotNull($created);
        $this->assertEquals('kritiku', $created->priority);
        $this->assertEquals('publikadu', $created->status);

        $this->assertDatabaseHas('notice_attachments', [
            'notice_id' => $created->id,
            'file_name' => 'sirkular_ofisial.pdf',
        ]);
    }

    /**
     * Test 6: Non-leadership user notice goes to hein_aprovasaun and can be approved by admin
     */
    public function test_non_leadership_notice_requires_approval_and_can_be_approved(): void
    {
        $fieldUser = User::where('username', 'ofisial_kampu')->first();
        $superadmin = User::where('username', 'superadmin')->first();
        $category = NoticeCategory::first();

        // Field user submits notice
        $response = $this->actingAs($fieldUser)->post('/papan-informasaun', [
            'title' => 'Proposta Atividade Kampu ' . time(),
            'category_id' => $category->id,
            'priority' => 'importante',
            'summary' => 'Proposta atividade ba postu.',
            'content' => '<p>Deskrisaun proposta atividade kampu.</p>',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'valid_from' => now()->toDateString(),
            'status' => 'publikadu', // user requested publish, but should be routed to hein_aprovasaun
        ]);

        $response->assertRedirect();
        $notice = Notice::latest('id')->first();
        $this->assertEquals('hein_aprovasaun', $notice->status);

        // Superadmin approves notice
        $approveRes = $this->actingAs($superadmin)->post("/papan-informasaun/{$notice->id}/aprova");
        $approveRes->assertRedirect();

        $notice->refresh();
        $this->assertEquals('publikadu', $notice->status);
        $this->assertEquals($superadmin->id, $notice->approved_by);
    }

    /**
     * Test 7: Download notice attachment
     */
    public function test_download_notice_attachment(): void
    {
        $user = User::where('username', 'superadmin')->first();
        $category = NoticeCategory::first();

        $fakeDoc = UploadedFile::fake()->create('guia_mediasaun.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $this->actingAs($user)->post('/papan-informasaun', [
            'title' => 'Guia Mediasaun ' . time(),
            'category_id' => $category->id,
            'priority' => 'normal',
            'content' => 'Konteúdu guia.',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'valid_from' => now()->toDateString(),
            'status' => 'publikadu',
            'attachments' => [$fakeDoc],
        ]);

        $notice = Notice::latest('id')->first();
        $att = $notice->attachments->first();
        $this->assertNotNull($att);

        $downloadRes = $this->actingAs($user)->get("/papan-informasaun/attachments/{$att->id}/download");
        $downloadRes->assertStatus(200);
    }

    /**
     * Test 8: Filter and search functionality
     */
    public function test_filter_and_search_notices(): void
    {
        $user = User::where('username', 'superadmin')->first();
        $category = NoticeCategory::first();

        $uniqueKeyword = 'PalavraUnikaXYZ' . time();
        $this->actingAs($user)->post('/papan-informasaun', [
            'title' => 'Anúnsiu ' . $uniqueKeyword,
            'category_id' => $category->id,
            'priority' => 'urjente',
            'content' => 'Konteúdu ho liafuan espesiál.',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'valid_from' => now()->toDateString(),
            'status' => 'publikadu',
        ]);

        // Search by keyword
        $searchRes = $this->actingAs($user)->get("/papan-informasaun?search={$uniqueKeyword}");
        $searchRes->assertStatus(200);
        $searchRes->assertSee($uniqueKeyword, false);

        // Filter by priority
        $filterRes = $this->actingAs($user)->get("/papan-informasaun?priority=urjente");
        $filterRes->assertStatus(200);
        $filterRes->assertSee($uniqueKeyword, false);
    }

    /**
     * Test 9: Edit and delete notice
     */
    public function test_edit_and_delete_notice(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $category = NoticeCategory::first();

        $this->actingAs($superadmin)->post('/papan-informasaun', [
            'title' => 'Antes Hadia ' . time(),
            'category_id' => $category->id,
            'priority' => 'normal',
            'content' => 'Konteúdu tuan.',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'valid_from' => now()->toDateString(),
            'status' => 'publikadu',
        ]);

        $notice = Notice::latest('id')->first();

        // Edit
        $editRes = $this->actingAs($superadmin)->put("/papan-informasaun/{$notice->id}", [
            'title' => 'Depois Hadia ' . time(),
            'category_id' => $category->id,
            'priority' => 'importante',
            'content' => 'Konteúdu foun atualizadu.',
            'published_at' => now()->format('Y-m-d\TH:i'),
            'valid_from' => now()->toDateString(),
            'status' => 'publikadu',
        ]);
        $editRes->assertRedirect();

        $notice->refresh();
        $this->assertStringContainsString('Depois Hadia', $notice->title);
        $this->assertEquals('importante', $notice->priority);

        // Delete
        $delRes = $this->actingAs($superadmin)->delete("/papan-informasaun/{$notice->id}");
        $delRes->assertRedirect('/papan-informasaun');

        $this->assertSoftDeleted('notices', [
            'id' => $notice->id,
        ]);
    }
}
