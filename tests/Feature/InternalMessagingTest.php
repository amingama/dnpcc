<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageRead;
use App\Models\MessageReaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class InternalMessagingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /**
     * Test 1: Guest is redirected to login when accessing messaging
     */
    public function test_guest_is_redirected_to_login_when_accessing_messages(): void
    {
        $response = $this->get('/mensajen-internu');
        $response->assertRedirect('/login');
    }

    /**
     * Test 2: Authenticated user can access messages UI
     */
    public function test_authenticated_user_can_access_messages_ui(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $this->assertNotNull($superadmin);

        $response = $this->actingAs($superadmin)->get('/mensajen-internu');
        $response->assertStatus(200);
        $response->assertSee('Mensajen Internu - SIKK DNPCC', false);
        $response->assertSee('Lista Kontaktu Funsionáriu', false);
        $response->assertSee('Kria Grupu Komunikasaun Foun', false);
    }

    /**
     * Test 3: Contacts endpoint returns registered staff with position and department
     */
    public function test_contacts_api_returns_registered_staff(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();

        $response = $this->actingAs($superadmin)->getJson('/mensajen-internu/contacts');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'contacts' => [
                '*' => ['id', 'name', 'username', 'position', 'department', 'is_online', 'presence']
            ]
        ]);
        $response->assertJson(['success' => true]);
    }

    /**
     * Test 4: Starting a direct chat creates a conversation and members
     */
    public function test_starting_direct_chat_creates_conversation(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $adminDili = User::where('username', 'admin_dili')->first();

        $response = $this->actingAs($superadmin)->postJson('/mensajen-internu/direct', [
            'user_id' => $adminDili->id,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $convId = $response->json('conversation_id');

        $this->assertNotNull($convId);
        $conv = Conversation::find($convId);
        $this->assertEquals('direct', $conv->type);
        $this->assertTrue($conv->members()->where('user_id', $superadmin->id)->exists());
        $this->assertTrue($conv->members()->where('user_id', $adminDili->id)->exists());
    }

    /**
     * Test 5: Sending a text message and polling updates
     */
    public function test_sending_text_message_and_receiving_it(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $adminDili = User::where('username', 'admin_dili')->first();

        // Start direct chat
        $startRes = $this->actingAs($superadmin)->postJson('/mensajen-internu/direct', [
            'user_id' => $adminDili->id,
        ]);
        $convId = $startRes->json('conversation_id');

        // Superadmin sends message
        $sendRes = $this->actingAs($superadmin)->postJson("/mensajen-internu/conversations/{$convId}/messages", [
            'body' => 'Olá Senhor Diretór Nasionál, favor konfirma reuniaun prevensaun.',
        ]);

        $sendRes->assertStatus(200);
        $sendRes->assertJson(['success' => true]);
        $msgId = $sendRes->json('message.id');

        $this->assertDatabaseHas('messages', [
            'id' => $msgId,
            'conversation_id' => $convId,
            'sender_id' => $superadmin->id,
            'body' => 'Olá Senhor Diretór Nasionál, favor konfirma reuniaun prevensaun.',
        ]);

        // Admin Dili polls updates and receives message
        $updateRes = $this->actingAs($adminDili)->getJson("/mensajen-internu/conversations/{$convId}/updates?last_message_id=0");
        $updateRes->assertStatus(200);
        $updateRes->assertJson(['success' => true]);
        $this->assertNotEmpty($updateRes->json('new_messages'));

        // Admin Dili's read receipt should now be recorded
        $this->assertDatabaseHas('message_reads', [
            'message_id' => $msgId,
            'user_id' => $adminDili->id,
        ]);
    }

    /**
     * Test 6: Sending file attachments (PDF and image)
     */
    public function test_sending_attachment_file_and_downloading(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $adminDili = User::where('username', 'admin_dili')->first();

        $startRes = $this->actingAs($superadmin)->postJson('/mensajen-internu/direct', [
            'user_id' => $adminDili->id,
        ]);
        $convId = $startRes->json('conversation_id');

        $fakePdf = UploadedFile::fake()->create('relatoriu_prevensaun.pdf', 500, 'application/pdf');

        $sendRes = $this->actingAs($superadmin)->post("/mensajen-internu/conversations/{$convId}/messages", [
            'body' => 'Favor haree relatóriu tékniku ida-ne\'e.',
            'attachment' => $fakePdf,
        ]);

        $sendRes->assertStatus(200);
        $msgId = $sendRes->json('message.id');

        $this->assertDatabaseHas('message_attachments', [
            'message_id' => $msgId,
            'file_name' => 'relatoriu_prevensaun.pdf',
            'file_type' => 'pdf',
        ]);

        $att = MessageAttachment::where('message_id', $msgId)->first();
        $this->assertNotNull($att);

        // Admin Dili (member) can download attachment
        $downloadRes = $this->actingAs($adminDili)->get("/mensajen-internu/attachments/{$att->id}/download");
        $downloadRes->assertStatus(200);

        // Non-member unauthorized user receives 403 Forbidden
        $otherUser = User::where('username', 'ofisial_kampu')->first();
        // Ensure ofisial_kampu is not a member of this direct chat
        ConversationMember::where('conversation_id', $convId)->where('user_id', $otherUser->id)->delete();

        $blockedRes = $this->actingAs($otherUser)->get("/mensajen-internu/attachments/{$att->id}/download");
        $blockedRes->assertStatus(403);
    }

    /**
     * Test 7: Creating a group conversation with members and group admin
     */
    public function test_creating_group_conversation_with_members(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $adminDili = User::where('username', 'admin_dili')->first();
        $ofisialKampu = User::where('username', 'ofisial_kampu')->first();

        $response = $this->actingAs($superadmin)->postJson('/mensajen-internu/groups', [
            'title' => 'Ekipa Monitorizasaun Bobonaro',
            'description' => 'Grupu koordinasaun monitorizasaun ba kazu Bobonaro.',
            'member_ids' => [$adminDili->id, $ofisialKampu->id],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $convId = $response->json('conversation_id');

        $this->assertDatabaseHas('conversations', [
            'id' => $convId,
            'title' => 'Ekipa Monitorizasaun Bobonaro',
            'type' => 'group',
            'created_by' => $superadmin->id,
        ]);

        // Superadmin is admin of the group
        $this->assertDatabaseHas('conversation_members', [
            'conversation_id' => $convId,
            'user_id' => $superadmin->id,
            'role' => 'admin',
        ]);

        // Members joined
        $this->assertDatabaseHas('conversation_members', [
            'conversation_id' => $convId,
            'user_id' => $adminDili->id,
            'role' => 'member',
        ]);
        $this->assertDatabaseHas('conversation_members', [
            'conversation_id' => $convId,
            'user_id' => $ofisialKampu->id,
            'role' => 'member',
        ]);

        // Check system creation message was inserted
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $convId,
            'type' => 'system',
        ]);
    }

    /**
     * Test 8: Edit, Forward, and Reaction features
     */
    public function test_edit_forward_and_reaction_features(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $adminDili = User::where('username', 'admin_dili')->first();

        // 1. Direct chat and send message
        $startRes = $this->actingAs($superadmin)->postJson('/mensajen-internu/direct', [
            'user_id' => $adminDili->id,
        ]);
        $convId = $startRes->json('conversation_id');

        $sendRes = $this->actingAs($superadmin)->postJson("/mensajen-internu/conversations/{$convId}/messages", [
            'body' => 'Mensajen inisiál',
        ]);
        $msgId = $sendRes->json('message.id');

        // 2. Edit message
        $editRes = $this->actingAs($superadmin)->putJson("/mensajen-internu/messages/{$msgId}", [
            'body' => 'Mensajen hadia ona',
        ]);
        $editRes->assertStatus(200);
        $this->assertDatabaseHas('messages', [
            'id' => $msgId,
            'body' => 'Mensajen hadia ona',
            'is_edited' => 1,
        ]);

        // 3. Emoji reaction
        $reactRes = $this->actingAs($adminDili)->postJson("/mensajen-internu/messages/{$msgId}/react", [
            'reaction' => '👍',
        ]);
        $reactRes->assertStatus(200);
        $this->assertDatabaseHas('message_reactions', [
            'message_id' => $msgId,
            'user_id' => $adminDili->id,
            'reaction' => '👍',
        ]);

        // 4. Forward message to another conversation
        $ofisialKampu = User::where('username', 'ofisial_kampu')->first();
        $conv2Res = $this->actingAs($superadmin)->postJson('/mensajen-internu/direct', [
            'user_id' => $ofisialKampu->id,
        ]);
        $conv2Id = $conv2Res->json('conversation_id');

        $forwardRes = $this->actingAs($superadmin)->postJson("/mensajen-internu/messages/{$msgId}/forward", [
            'target_conversation_id' => $conv2Id,
        ]);
        $forwardRes->assertStatus(200);
        $newMsgId = $forwardRes->json('new_message_id');

        $this->assertDatabaseHas('messages', [
            'id' => $newMsgId,
            'conversation_id' => $conv2Id,
            'forward_from_id' => $msgId,
            'body' => 'Mensajen hadia ona',
        ]);
    }

    /**
     * Test 9: Delete for everyone vs Delete for me
     */
    public function test_delete_message_for_everyone_and_for_me(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $adminDili = User::where('username', 'admin_dili')->first();

        $startRes = $this->actingAs($superadmin)->postJson('/mensajen-internu/direct', [
            'user_id' => $adminDili->id,
        ]);
        $convId = $startRes->json('conversation_id');

        // Message 1: Delete for me
        $send1 = $this->actingAs($superadmin)->postJson("/mensajen-internu/conversations/{$convId}/messages", [
            'body' => 'Apaga ba ha\'u de\'it',
        ]);
        $msg1Id = $send1->json('message.id');

        $delMeRes = $this->actingAs($superadmin)->deleteJson("/mensajen-internu/messages/{$msg1Id}", [
            'delete_type' => 'for_me',
        ]);
        $delMeRes->assertStatus(200);
        $this->assertDatabaseHas('message_user_deletes', [
            'message_id' => $msg1Id,
            'user_id' => $superadmin->id,
        ]);

        // Message 2: Delete for everyone
        $send2 = $this->actingAs($superadmin)->postJson("/mensajen-internu/conversations/{$convId}/messages", [
            'body' => 'Apaga ba ema hotu',
        ]);
        $msg2Id = $send2->json('message.id');

        $delAllRes = $this->actingAs($superadmin)->deleteJson("/mensajen-internu/messages/{$msg2Id}", [
            'delete_type' => 'for_everyone',
        ]);
        $delAllRes->assertStatus(200);
        $this->assertDatabaseHas('messages', [
            'id' => $msg2Id,
            'deleted_for_all' => 1,
        ]);
    }

    /**
     * Test 10: Unread counter and presence status API
     */
    public function test_unread_counter_and_presence_api(): void
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $adminDili = User::where('username', 'admin_dili')->first();

        // Update presence
        $presenceRes = $this->actingAs($superadmin)->postJson('/mensajen-internu/presence', [
            'status' => 'busy',
        ]);
        $presenceRes->assertStatus(200);
        $superadmin->refresh();
        $this->assertEquals('busy', $superadmin->presence_status);

        // Global unread count
        $unreadRes = $this->actingAs($adminDili)->getJson('/mensajen-internu/unread-count');
        $unreadRes->assertStatus(200);
        $this->assertArrayHasKey('total_unread', $unreadRes->json());
    }
}
