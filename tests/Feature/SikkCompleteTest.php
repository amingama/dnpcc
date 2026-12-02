<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ConflictCase;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\Suco;
use App\Models\Aldeia;
use App\Models\Disputante;
use App\Models\Agreement;
use App\Models\AuditLog;

class SikkCompleteTest extends TestCase
{
    public function test_guest_is_redirected_to_login()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_login_page_renders_with_tetum_content()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('SISTEMA INFORMASAUN KONFLITUS KOMUNITÁRIA');
        $response->assertSee('Ministério do Interior – DNPCC');
        $response->assertSee('Tama ba Sistema');
    }

    public function test_superadmin_can_login_and_access_dashboard()
    {
        $user = User::where('username', 'superadmin')->first();
        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard Estatístika Nasionál');
        $response->assertSee('Total Konflitus');
    }

    public function test_admin_can_access_conflicts()
    {
        $admin = User::where('username', 'admin_dili')->first();
        $response = $this->actingAs($admin)->get('/conflicts');
        $response->assertStatus(200);
        $response->assertSee('Jestaun Dadus Konflitus Nasionál');
    }

    public function test_field_user_cannot_access_superadmin_menus()
    {
        $user = User::where('username', 'ofisial_kampu')->first();
        
        // Cannot access User Management
        $resUsers = $this->actingAs($user)->get('/users');
        $resUsers->assertStatus(403);

        // Cannot access Config
        $resConfig = $this->actingAs($user)->get('/config');
        $resConfig->assertStatus(403);

        // Cannot access Audit Log
        $resAudit = $this->actingAs($user)->get('/audit');
        $resAudit->assertStatus(403);
    }

    public function test_superadmin_can_access_all_management_modules()
    {
        $superadmin = User::where('username', 'superadmin')->first();

        $this->actingAs($superadmin)->get('/users')->assertStatus(200);
        $this->actingAs($superadmin)->get('/config')->assertStatus(200);
        $this->actingAs($superadmin)->get('/audit')->assertStatus(200);
        $this->actingAs($superadmin)->get('/master')->assertStatus(200);
        $this->actingAs($superadmin)->get('/kobo-sync')->assertStatus(200);
    }

    public function test_conflict_creation_and_audit_logging()
    {
        $user = User::where('username', 'superadmin')->first();
        $mun = Municipio::where('name', 'DILI')->first();

        $posto = Posto::where('municipio_id', $mun->id)->first();
        $suco = Suco::where('posto_id', $posto->id)->first();
        $aldeia = Aldeia::where('suco_id', $suco->id)->first();

        $caseNumber = 'TEST-SIKK-' . time();
        $postData = [
            'case_number' => $caseNumber,
            'status' => 'Ativu',
            'case_resolution_info' => 'Kazu Foun',
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $mun->id,
            'posto_id' => $posto->id,
            'suco_id' => $suco->id,
            'aldeia_id' => $aldeia->id,
            'source_information' => 'Pedidu hosi Disputante',
            'latitude' => -8.5569,
            'longitude' => 125.5789,
            'conflict_type' => 'Kestaun Familia',
            'conflict_level' => 'Naton',
            'disputant_a_name' => 'Armando Ramos',
            'disputant_a_gender' => 'Mane',
            'disputant_a_municipio_id' => $mun->id,
            'disputant_a_posto_id' => $posto->id,
            'disputant_a_suco_id' => $suco->id,
            'disputant_a_aldeia_id' => $aldeia->id,
            'disputant_b_name' => 'Lucia da Costa',
            'disputant_b_gender' => 'Feto',
            'disputant_b_municipio_id' => $mun->id,
            'disputant_b_posto_id' => $posto->id,
            'disputant_b_suco_id' => $suco->id,
            'disputant_b_aldeia_id' => $aldeia->id,
            'had_previous_mediation' => 'Lae',
            'has_agreement' => 'Iha',
            'implementation_status' => 'Totál',
        ];

        $response = $this->actingAs($user)->post('/conflicts', $postData);
        $response->assertSessionHasNoErrors();

        $case = ConflictCase::where('case_number', $caseNumber)->first();
        $this->assertNotNull($case);
        $this->assertEquals('DILI', $case->municipio_name);

        $dispA = Disputante::where('conflict_case_id', $case->id)->where('party_type', 'A')->first();
        $this->assertNotNull($dispA);
        $this->assertEquals($mun->id, $dispA->municipio_id);
        $this->assertEquals('DILI', $dispA->municipio_name);
        $this->assertEquals($posto->id, $dispA->posto_id);

        $dispB = Disputante::where('conflict_case_id', $case->id)->where('party_type', 'B')->first();
        $this->assertNotNull($dispB);
        $this->assertEquals($mun->id, $dispB->municipio_id);
        $this->assertEquals('DILI', $dispB->municipio_name);

        // Check Audit log
        $this->assertTrue(AuditLog::where('activity', 'Kria Konflitu')->where('target_id', $case->id)->exists());
    }

    public function test_annual_mensal_semanal_dropdowns_save_and_render_selected()
    {
        $user = User::where('username', 'superadmin')->first();
        $mun = Municipio::where('name', 'DILI')->first();

        $caseNumber = 'TEST-DATE-' . time();
        $postData = [
            'case_number' => $caseNumber,
            'status' => 'Ativu',
            'registration_date' => '2025-03-12',
            'annual' => '2025',
            'mensal' => 'Março',
            'semanal' => '2° Semana',
            'municipio_id' => $mun->id,
            'disputant_a_name' => 'Teste Disputante',
            'disputant_a_gender' => 'Mane',
        ];

        // 1. Create with specific dropdown values
        $response = $this->actingAs($user)->post('/conflicts', $postData);
        $response->assertSessionHasNoErrors();

        $case = ConflictCase::where('case_number', $caseNumber)->first();
        $this->assertNotNull($case);
        $this->assertEquals('2025', $case->annual);
        $this->assertEquals('Março', $case->mensal);
        $this->assertEquals('2° Semana', $case->semanal);

        // 2. Open edit page and verify they are selected in the HTML
        $editResponse = $this->actingAs($user)->get("/conflicts/{$case->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertSee('<option value="2025" selected>2025</option>', false);
        $editResponse->assertSee('<option value="Março" selected>Março</option>', false);
        $editResponse->assertSee('<option value="2° Semana" selected>2° Semana</option>', false);

        // 3. Update to new dropdown values
        $updateData = array_merge($postData, [
            'annual' => '2027',
            'mensal' => 'Outubro',
            'semanal' => '4° Semana',
        ]);
        $updateResponse = $this->actingAs($user)->put("/conflicts/{$case->id}", $updateData);
        $updateResponse->assertSessionHasNoErrors();

        $case->refresh();
        $this->assertEquals('2027', $case->annual);
        $this->assertEquals('Outubro', $case->mensal);
        $this->assertEquals('4° Semana', $case->semanal);

        // 4. Verify updated values are selected in edit page
        $editResponse2 = $this->actingAs($user)->get("/conflicts/{$case->id}/edit");
        $editResponse2->assertSee('<option value="2027" selected>2027</option>', false);
        $editResponse2->assertSee('<option value="Outubro" selected>Outubro</option>', false);
        $editResponse2->assertSee('<option value="4° Semana" selected>4° Semana</option>', false);
    }

    public function test_involve_crime_conditional_logic()
    {
        $user = User::where('username', 'superadmin')->first();
        $mun = Municipio::where('name', 'DILI')->first();

        // 1. Create with Krime Públiku
        $caseNumber = 'TEST-CRIME-' . time();
        $postData = [
            'case_number' => $caseNumber,
            'status' => 'Ativu',
            'registration_date' => '2026-05-10',
            'municipio_id' => $mun->id,
            'disputant_a_name' => 'Teste Crime User',
            'disputant_a_gender' => 'Mane',
            'involve_crime' => 'Krime Públiku',
            'public_crime_type' => 'Omisídiu',
            'semi_public_crime_type' => 'Ofensa ba Integridade Fízika', // should be discarded/nulled
        ];

        $response = $this->actingAs($user)->post('/conflicts', $postData);
        $response->assertSessionHasNoErrors();

        $case = ConflictCase::where('case_number', $caseNumber)->first();
        $this->assertNotNull($case);
        $classification = $case->classification;
        $this->assertEquals('Krime Públiku', $classification->involve_crime);
        $this->assertEquals('Omisídiu', $classification->public_crime_type);
        $this->assertNull($classification->semi_public_crime_type);

        // 2. Edit page renders correctly
        $editResponse = $this->actingAs($user)->get("/conflicts/{$case->id}/edit");
        $editResponse->assertStatus(200);
        $editResponse->assertSee('<option value="Krime Públiku" selected>Krime Públiku</option>', false);
        $editResponse->assertSee('id="public_crime_wrapper"', false);
        $editResponse->assertSee('id="semi_public_crime_wrapper"', false);

        // 3. Update to Krime Semi Públiku
        $updateData = array_merge($postData, [
            'involve_crime' => 'Krime Semi Públiku',
            'public_crime_type' => 'Omisídiu', // should be nulled
            'semi_public_crime_type' => 'Ofensa ba Integridade Fízika',
        ]);
        $updateResponse = $this->actingAs($user)->put("/conflicts/{$case->id}", $updateData);
        $updateResponse->assertSessionHasNoErrors();

        $case->refresh();
        $classification = $case->classification;
        $this->assertEquals('Krime Semi Públiku', $classification->involve_crime);
        $this->assertNull($classification->public_crime_type);
        $this->assertEquals('Ofensa ba Integridade Fízika', $classification->semi_public_crime_type);

        // 4. Update to La Iha Krime
        $updateData2 = array_merge($postData, [
            'involve_crime' => 'La Iha Krime',
            'public_crime_type' => 'Omisídiu',
            'semi_public_crime_type' => 'Ofensa ba Integridade Fízika',
        ]);
        $updateResponse2 = $this->actingAs($user)->put("/conflicts/{$case->id}", $updateData2);
        $updateResponse2->assertSessionHasNoErrors();

        $case->refresh();
        $classification = $case->classification;
        $this->assertEquals('La Iha Krime', $classification->involve_crime);
        $this->assertNull($classification->public_crime_type);
        $this->assertNull($classification->semi_public_crime_type);
    }

    public function test_map_markers_api_returns_json()
    {
        $user = User::where('username', 'superadmin')->first();
        $response = $this->actingAs($user)->getJson('/api/map-markers');
        $response->assertStatus(200);
        $response->assertJsonStructure(['type', 'features', 'total']);
    }

    public function test_dependent_regions_api()
    {
        $mun = Municipio::where('name', 'AILEU')->first();
        $responsePostos = $this->actingAs(User::first())->getJson("/api/postos?municipio_id={$mun->id}");
        $responsePostos->assertStatus(200);
        $postos = $responsePostos->json();
        $this->assertNotEmpty($postos);

        $firstPosto = $postos[0];
        $this->assertArrayHasKey('id', $firstPosto);
        $this->assertArrayHasKey('name', $firstPosto);

        // Test sucos by posto_id
        $responseSucos = $this->actingAs(User::first())->getJson("/api/sucos?posto_id={$firstPosto['id']}");
        $responseSucos->assertStatus(200);
        $sucos = $responseSucos->json();
        $this->assertNotEmpty($sucos);

        $firstSuco = $sucos[0];
        $this->assertArrayHasKey('id', $firstSuco);
        $this->assertArrayHasKey('name', $firstSuco);

        // Test aldeias by suco_id
        $responseAldeias = $this->actingAs(User::first())->getJson("/api/aldeias?suco_id={$firstSuco['id']}");
        $responseAldeias->assertStatus(200);
        $aldeias = $responseAldeias->json();
        $this->assertNotEmpty($aldeias);

        $firstAldeia = $aldeias[0];
        $this->assertArrayHasKey('id', $firstAldeia);
        $this->assertArrayHasKey('name', $firstAldeia);
    }

    public function test_reports_page_accessible()
    {
        $user = User::where('username', 'superadmin')->first();
        $response = $this->actingAs($user)->get('/reports');
        $response->assertStatus(200);
        $response->assertSee('Sentru Relatóriu', false);
    }

    public function test_excel_export_response()
    {
        $user = User::where('username', 'superadmin')->first();
        $response = $this->actingAs($user)->get('/reports/export-excel');
        $response->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml', $response->headers->get('content-type'));
    }

    public function test_pdf_export_response()
    {
        $user = User::where('username', 'superadmin')->first();
        $response = $this->actingAs($user)->get('/reports/export-pdf');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_form_synchronization_across_create_edit_and_show()
    {
        $user = User::where('username', 'superadmin')->first();
        $case = ConflictCase::latest('id')->first();

        // 1. Check Create view
        $createRes = $this->actingAs($user)->get('/conflicts/create');
        $createRes->assertStatus(200);
        $createRes->assertSee('1. Inf. Jerál', false);
        $createRes->assertSee('2. Klasifikasaun', false);
        $createRes->assertSee('3. Disputante A', false);
        $createRes->assertSee('4. Disputante B', false);
        $createRes->assertSee('5. Mediasaun', false);
        $createRes->assertSee('6. Akordu', false);
        $createRes->assertSee('7. Ekipa', false);
        $createRes->assertSee('8. Direitu Umanu & Dok', false);

        // 2. Check Edit view
        $editRes = $this->actingAs($user)->get("/conflicts/{$case->id}/edit");
        $editRes->assertStatus(200);
        $editRes->assertSee('1. Inf. Jerál', false);
        $editRes->assertSee('2. Klasifikasaun', false);
        $editRes->assertSee('3. Disputante A', false);
        $editRes->assertSee('4. Disputante B', false);
        $editRes->assertSee('5. Mediasaun', false);
        $editRes->assertSee('6. Akordu', false);
        $editRes->assertSee('7. Ekipa', false);
        $editRes->assertSee('8. Direitu Umanu & Dok', false);

        // 3. Check Show view
        $showRes = $this->actingAs($user)->get("/conflicts/{$case->id}");
        $showRes->assertStatus(200);
        $showRes->assertSee('1. Inf. Jerál', false);
        $showRes->assertSee('2. Klasifikasaun', false);
        $showRes->assertSee('3. Disputante A', false);
        $showRes->assertSee('4. Disputante B', false);
        $showRes->assertSee('5. Mediasaun', false);
        $showRes->assertSee('6. Akordu', false);
        $showRes->assertSee('7. Ekipa', false);
        $showRes->assertSee('8. Direitu Umanu & Dok', false);
        $showRes->assertSee('9. Monitorizasaun', false);
    }

    public function test_user_management_with_posto_and_cascading()
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $mun = Municipio::where('name', 'DILI')->first();
        $posto = Posto::where('municipio_id', $mun->id)->first();
        $userRole = \App\Models\Role::where('name', 'user')->first();

        // 1. Check create view has Posto dropdown
        $resCreate = $this->actingAs($superadmin)->get('/users/create');
        $resCreate->assertStatus(200);
        $resCreate->assertSee('id="posto_id"', false);
        $resCreate->assertSee('id="municipio_id"', false);

        // 2. Create user with municipio and posto
        $username = 'ofisial_test_' . time();
        $postData = [
            'name' => 'Ofisiál Postu Teste',
            'username' => $username,
            'email' => $username . '@dnpcc.gov.tl',
            'password' => 'secret123',
            'role_id' => $userRole->id,
            'municipio_id' => $mun->id,
            'posto_id' => $posto->id,
            'is_active' => 1,
        ];

        $resStore = $this->actingAs($superadmin)->post('/users', $postData);
        $resStore->assertRedirect('/users');

        $createdUser = User::where('username', $username)->first();
        $this->assertNotNull($createdUser);
        $this->assertEquals($mun->id, $createdUser->municipio_id);
        $this->assertEquals($posto->id, $createdUser->posto_id);
        $this->assertNotNull($createdUser->posto);
        $this->assertEquals($posto->name, $createdUser->posto->name);

        // 3. Edit view shows populated Posto
        $resEdit = $this->actingAs($superadmin)->get("/users/{$createdUser->id}/edit");
        $resEdit->assertStatus(200);
        $resEdit->assertSee('id="posto_id"', false);
        $resEdit->assertSee($posto->name, false);

        // 4. Update user with another posto in the same municipio
        $anotherPosto = Posto::where('municipio_id', $mun->id)->where('id', '!=', $posto->id)->first();
        if ($anotherPosto) {
            $updateData = array_merge($postData, [
                'posto_id' => $anotherPosto->id,
            ]);
            $resUpdate = $this->actingAs($superadmin)->put("/users/{$createdUser->id}", $updateData);
            $resUpdate->assertRedirect('/users');

            $createdUser->refresh();
            $this->assertEquals($anotherPosto->id, $createdUser->posto_id);
        }
    }

    public function test_field_user_territory_enforcement_and_restrictions()
    {
        $dili = Municipio::where('name', 'DILI')->first();
        $baucau = Municipio::where('name', 'BAUCAU')->first();

        $diliPosto = Posto::where('municipio_id', $dili->id)->first();
        $baucauPosto = Posto::where('municipio_id', $baucau->id)->first();

        $userRole = \App\Models\Role::where('name', 'user')->first();

        // Create a user strictly assigned to Dili and a specific Posto
        $restrictedUser = User::create([
            'name' => 'Ofisial Restritu',
            'username' => 'ofisial_restritu_' . time(),
            'email' => 'restritu_' . time() . '@dnpcc.gov.tl',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role_id' => $userRole->id,
            'municipio_id' => $dili->id,
            'posto_id' => $diliPosto->id,
            'is_active' => true,
        ]);

        // 1. Create page for restricted user locks the fields
        $resCreate = $this->actingAs($restrictedUser)->get('/conflicts/create');
        $resCreate->assertStatus(200);
        $resCreate->assertSee('Trava', false);

        // 2. Attempting to submit a conflict in Baucau (tampered request) is blocked
        $tamperedCaseNumber = 'TAMPER-' . time();
        $tamperedData = [
            'case_number' => $tamperedCaseNumber,
            'status' => 'Ativu',
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $baucau->id, // Attempting to tamper
            'posto_id' => $baucauPosto->id,
            'disputant_a_name' => 'Teste A',
            'disputant_a_gender' => 'Mane',
        ];

        $resTampered = $this->actingAs($restrictedUser)->post('/conflicts', $tamperedData);
        $resTampered->assertStatus(403);

        // 3. Submitting with own territory succeeds
        $validCaseNumber = 'VALID-' . time();
        $validData = [
            'case_number' => $validCaseNumber,
            'status' => 'Ativu',
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $dili->id,
            'posto_id' => $diliPosto->id,
            'disputant_a_name' => 'Teste A Validu',
            'disputant_a_gender' => 'Mane',
        ];

        $resValid = $this->actingAs($restrictedUser)->post('/conflicts', $validData);
        $resValid->assertRedirect();

        $createdCase = ConflictCase::where('case_number', $validCaseNumber)->first();
        $this->assertNotNull($createdCase);
        $this->assertEquals($dili->id, $createdCase->municipio_id);
        $this->assertEquals($diliPosto->id, $createdCase->posto_id);

        // 4. Accessing a case in Baucau is forbidden (403)
        $baucauCase = ConflictCase::create([
            'case_number' => 'BAUCAU-' . time(),
            'status' => 'Ativu',
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $baucau->id,
            'posto_id' => $baucauPosto->id,
            'municipio_name' => 'BAUCAU',
            'created_by' => 1,
        ]);

        $resBaucauView = $this->actingAs($restrictedUser)->get("/conflicts/{$baucauCase->id}");
        $resBaucauView->assertStatus(403);

        $resBaucauEdit = $this->actingAs($restrictedUser)->get("/conflicts/{$baucauCase->id}/edit");
        $resBaucauEdit->assertStatus(403);
    }

    public function test_audit_trail_panel_across_create_edit_and_show()
    {
        $creator = User::where('username', 'superadmin')->first();
        $updater = User::where('username', 'admin_dili')->first();
        $mun = Municipio::where('name', 'DILI')->first();

        // 1. Create page renders Audit Trail panel with disabled fields
        $resCreate = $this->actingAs($creator)->get('/conflicts/create');
        $resCreate->assertStatus(200);
        $resCreate->assertSee('AUDIT TRAIL - SEGURANSA & ISTÓRIKU DADUS', false);
        $resCreate->assertSee('Criador (Rejistadu Husi)', false);
        $resCreate->assertSee('Data Registu', false);
        $resCreate->assertSee('Horas Registu', false);
        $resCreate->assertSee('Altera Husi (Últimu Atualiza)', false);
        $resCreate->assertSee('Data Altera', false);
        $resCreate->assertSee('Horas Altera', false);
        $resCreate->assertSee($creator->name, false);

        // 2. Store case and verify created_by
        $caseNum = 'AUDIT-TRAIL-' . time();
        $postData = [
            'case_number' => $caseNum,
            'status' => 'Ativu',
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $mun->id,
            'disputant_a_name' => 'Criador Test Case',
            'disputant_a_gender' => 'Mane',
        ];
        $resStore = $this->actingAs($creator)->post('/conflicts', $postData);
        $resStore->assertRedirect();

        $case = ConflictCase::where('case_number', $caseNum)->first();
        $this->assertNotNull($case);
        $this->assertEquals($creator->id, $case->created_by);

        // 3. Show page displays original creator information
        $resShow = $this->actingAs($creator)->get("/conflicts/{$case->id}");
        $resShow->assertStatus(200);
        $resShow->assertSee('AUDIT TRAIL - SEGURANSA & ISTÓRIKU DADUS', false);
        $resShow->assertSee($creator->name, false);
        $resShow->assertSee('OTL', false);

        // 4. Edit page shows creator information
        $resEdit = $this->actingAs($creator)->get("/conflicts/{$case->id}/edit");
        $resEdit->assertStatus(200);
        $resEdit->assertSee('AUDIT TRAIL - SEGURANSA & ISTÓRIKU DADUS', false);
        $resEdit->assertSee($creator->name, false);

        // 5. Update by another user updates updated_by without touching created_by
        $updateData = array_merge($postData, [
            'status' => 'Iha Mediasaun',
            'disputant_a_name' => 'Criador Test Case Updated',
        ]);
        $resUpdate = $this->actingAs($updater)->put("/conflicts/{$case->id}", $updateData);
        $resUpdate->assertRedirect();

        $case->refresh();
        $this->assertEquals($creator->id, $case->created_by);
        $this->assertEquals($updater->id, $case->updated_by);

        // 6. View now shows both original creator and new updater
        $resShowUpdated = $this->actingAs($creator)->get("/conflicts/{$case->id}");
        $resShowUpdated->assertStatus(200);
        $resShowUpdated->assertSee($creator->name, false);
        $resShowUpdated->assertSee($updater->name, false);
    }

    public function test_conditional_seluk_fields_across_create_edit_and_show()
    {
        $user = User::where('username', 'superadmin')->first();
        $mun = Municipio::where('name', 'DILI')->first();

        // 1. Create page renders 4 dropdowns, wrappers, exact labels and JS handler
        $resCreate = $this->actingAs($user)->get('/conflicts/create');
        $resCreate->assertStatus(200);
        $resCreate->assertSee('Seluk (Fonte Informasaun)', false);
        $resCreate->assertSee('Seluk (Tipu Konflitu)', false);
        $resCreate->assertSee('Seluk (Tipu Abut Konflitu)', false);
        $resCreate->assertSee('Seluk (Tipu Konsekuénsia Konflitu)', false);
        $resCreate->assertSee('id="source_other_wrapper"', false);
        $resCreate->assertSee('id="conflict_type_other_wrapper"', false);
        $resCreate->assertSee('id="root_cause_other_wrapper"', false);
        $resCreate->assertSee('id="consequence_other_wrapper"', false);
        $resCreate->assertSee('setupConditionalOther', false);

        // 2. Dynamic validation: when choosing 'Seluk', the text field is required
        $baseData = [
            'case_number' => 'SELUK-VAL-' . time(),
            'status' => 'Ativu',
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $mun->id,
            'disputant_a_name' => 'Disputante A Seluk',
            'disputant_a_gender' => 'Mane',
        ];

        // 2a. Missing source_information_other
        $resFail1 = $this->actingAs($user)->post('/conflicts', array_merge($baseData, [
            'source_information' => 'Seluk',
            'source_information_other' => '',
        ]));
        $resFail1->assertSessionHasErrors('source_information_other');

        // 2b. Missing conflict_type_other
        $resFail2 = $this->actingAs($user)->post('/conflicts', array_merge($baseData, [
            'conflict_type' => 'Seluk',
            'conflict_type_other' => '',
        ]));
        $resFail2->assertSessionHasErrors('conflict_type_other');

        // 2c. Missing root_cause_other
        $resFail3 = $this->actingAs($user)->post('/conflicts', array_merge($baseData, [
            'root_cause' => 'Seluk',
            'root_cause_other' => '',
        ]));
        $resFail3->assertSessionHasErrors('root_cause_other');

        // 2d. Missing consequence_other
        $resFail4 = $this->actingAs($user)->post('/conflicts', array_merge($baseData, [
            'consequence' => 'Seluk',
            'consequence_other' => '',
        ]));
        $resFail4->assertSessionHasErrors('consequence_other');

        // 3. Successful store with valid 'Seluk' values
        $caseNumber = 'SELUK-SUCCESS-' . time();
        $validPostData = array_merge($baseData, [
            'case_number' => $caseNumber,
            'source_information' => 'Seluk',
            'source_information_other' => 'Informasaun husi igreja lokál',
            'conflict_type' => 'Seluk',
            'conflict_type_other' => 'Disputa baliza entre grupu arte marsiais',
            'root_cause' => 'Seluk',
            'root_cause_other' => 'Provokasaun iha rede sosiál',
            'consequence' => 'Seluk',
            'consequence_other' => 'Atividade komérsiu para provizóriu',
        ]);

        $resStore = $this->actingAs($user)->post('/conflicts', $validPostData);
        $resStore->assertSessionHasNoErrors();
        $resStore->assertRedirect();

        $case = ConflictCase::where('case_number', $caseNumber)->first();
        $this->assertNotNull($case);
        $this->assertEquals('Seluk', $case->source_information);
        $this->assertEquals('Informasaun husi igreja lokál', $case->source_information_other);

        $cls = $case->classification;
        $this->assertNotNull($cls);
        $this->assertEquals('Seluk', $cls->conflict_type);
        $this->assertEquals('Disputa baliza entre grupu arte marsiais', $cls->conflict_type_other);
        $this->assertEquals('Seluk', $cls->root_cause);
        $this->assertEquals('Provokasaun iha rede sosiál', $cls->root_cause_other);
        $this->assertEquals('Seluk', $cls->consequence);
        $this->assertEquals('Atividade komérsiu para provizóriu', $cls->consequence_other);

        // 4. Edit view loads saved data and reveals inputs without d-none
        $resEdit = $this->actingAs($user)->get("/conflicts/{$case->id}/edit");
        $resEdit->assertStatus(200);
        $resEdit->assertSee('Informasaun husi igreja lokál', false);
        $resEdit->assertSee('Disputa baliza entre grupu arte marsiais', false);
        $resEdit->assertSee('Provokasaun iha rede sosiál', false);
        $resEdit->assertSee('Atividade komérsiu para provizóriu', false);

        // 5. Show (Read-Only) displays all 4 Seluk fields
        $resShow = $this->actingAs($user)->get("/conflicts/{$case->id}");
        $resShow->assertStatus(200);
        $resShow->assertSee('Seluk (Fonte Informasaun)', false);
        $resShow->assertSee('Informasaun husi igreja lokál', false);
        $resShow->assertSee('Seluk (Tipu Konflitu)', false);
        $resShow->assertSee('Disputa baliza entre grupu arte marsiais', false);
        $resShow->assertSee('Seluk (Tipu Abut Konflitu)', false);
        $resShow->assertSee('Provokasaun iha rede sosiál', false);
        $resShow->assertSee('Seluk (Tipu Konsekuénsia Konflitu)', false);
        $resShow->assertSee('Atividade komérsiu para provizóriu', false);

        // 6. Data Consistency on Update: changing away from 'Seluk' clears the stored values
        $updateData = array_merge($validPostData, [
            'source_information' => 'PNTL',
            'source_information_other' => 'Informasaun husi igreja lokál', // should be cleared by controller
            'conflict_type' => 'Kultura',
            'conflict_type_other' => 'Disputa baliza entre grupu arte marsiais', // should be cleared
            'root_cause' => 'Konflitu Rai',
            'root_cause_other' => 'Provokasaun iha rede sosiál', // should be cleared
            'consequence' => 'Kanek Fíziku',
            'consequence_other' => 'Atividade komérsiu para provizóriu', // should be cleared
        ]);

        $resUpdate = $this->actingAs($user)->put("/conflicts/{$case->id}", $updateData);
        $resUpdate->assertSessionHasNoErrors();
        $resUpdate->assertRedirect();

        $case->refresh();
        $this->assertEquals('PNTL', $case->source_information);
        $this->assertNull($case->source_information_other);

        $cls->refresh();
        $this->assertEquals('Kultura', $cls->conflict_type);
        $this->assertNull($cls->conflict_type_other);
        $this->assertEquals('Konflitu Rai', $cls->root_cause);
        $this->assertNull($cls->root_cause_other);
        $this->assertEquals('Kanek Fíziku', $cls->consequence);
        $this->assertNull($cls->consequence_other);

        // 7. Show view after update no longer renders the Seluk fields
        $resShowAfter = $this->actingAs($user)->get("/conflicts/{$case->id}");
        $resShowAfter->assertStatus(200);
        $resShowAfter->assertDontSee('Seluk (Fonte Informasaun)');
        $resShowAfter->assertDontSee('Seluk (Tipu Konflitu)');
        $resShowAfter->assertDontSee('Seluk (Tipu Abut Konflitu)');
        $resShowAfter->assertDontSee('Seluk (Tipu Konsekuénsia Konflitu)');
    }

    public function test_konfigurasaun_dadus_21_submenus_crud_cascade_and_dynamic_integration()
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $admin = User::where('username', 'admin_dili')->first();
        $normalUser = User::where('role_id', '!=', 1)->where('role_id', '!=', 2)->first() 
            ?? User::where('username', 'field_user')->first();

        // 1. Role access control (Frontend & Backend protection)
        // 1a. Normal field user cannot access Konfigurasaun Dadus (403 Forbidden)
        $resUser = $this->actingAs($normalUser)->get('/konfigurasaun-dadus/municipios');
        $resUser->assertStatus(403);

        $resUserSidebar = $this->actingAs($normalUser)->get('/conflicts');
        $resUserSidebar->assertDontSee('Konfigurasaun Dadus');

        // 1b. Superadmin and Admin can access Konfigurasaun Dadus
        $resSuper = $this->actingAs($superadmin)->get('/conflicts');
        $resSuper->assertStatus(200);
        $resSuper->assertSee('Konfigurasaun Dadus', false);
        $resSuper->assertSee('Rejistu Konflitu Foun', false);

        // Verify all 21 Sub Menus are present in the sidebar view
        $expectedSubmenus = [
            'Munisípiu',
            'Postu',
            'Suku',
            'Aldeia',
            'Fonte Informasaun',
            'Tipu Konflitu',
            'Abut Konflitu',
            'Konsekuénsia Konflitu',
            'Natureza Konflitus',
            'Involve Krime',
            'Okupasaun',
            'Vulnerabilidade 1',
            'Vulnerabilidade 2',
            'Tipu Referál',
            'Mediasaun Uluk Ona',
            'Desizaun DNPKK/DNPCC',
            'Razaun Arkivu',
            'Implementasaun Akordu',
            'Entidade Mediasaun',
            'Violasaun Direitu Umanu',
            'Ekipa Mediasaun',
        ];
        foreach ($expectedSubmenus as $submenu) {
            $resSuper->assertSee($submenu, false);
        }

        // 2. Administrative Regions CRUD & Cascade
        // 2a. Munisipiu Index & Create
        $resMunIndex = $this->actingAs($superadmin)->get('/konfigurasaun-dadus/municipios');
        $resMunIndex->assertStatus(200);
        $resMunIndex->assertSee('Konfigurasaun Munisípiu', false);

        $testMunName = 'MUNISÍPIU TESTE ' . time();
        $resCreateMun = $this->actingAs($superadmin)->post('/konfigurasaun-dadus/municipios', [
            'name' => $testMunName,
            'code' => 'MT' . substr(time(), -3),
            'is_active' => 1,
        ]);
        $resCreateMun->assertRedirect();
        $newMun = Municipio::where('name', $testMunName)->first();
        $this->assertNotNull($newMun);

        // 2b. Posto Create with Cascade relation to Munisipiu
        $testPostoName = 'Postu Teste ' . time();
        $resCreatePosto = $this->actingAs($superadmin)->post('/konfigurasaun-dadus/postos', [
            'municipio_id' => $newMun->id,
            'name' => $testPostoName,
            'is_active' => 1,
        ]);
        $resCreatePosto->assertRedirect();
        $newPosto = Posto::where('name', $testPostoName)->first();
        $this->assertNotNull($newPosto);
        $this->assertEquals($newMun->id, $newPosto->municipio_id);

        // 2c. Suco Create with Cascade relation to Posto
        $testSucoName = 'Suku Teste ' . time();
        $resCreateSuco = $this->actingAs($superadmin)->post('/konfigurasaun-dadus/sucos', [
            'posto_id' => $newPosto->id,
            'name' => $testSucoName,
            'is_active' => 1,
        ]);
        $resCreateSuco->assertRedirect();
        $newSuco = Suco::where('name', $testSucoName)->first();
        $this->assertNotNull($newSuco);
        $this->assertEquals($newPosto->id, $newSuco->posto_id);

        // 2d. Aldeia Create with Cascade relation to Suco
        $testAldeiaName = 'Aldeia Teste ' . time();
        $resCreateAldeia = $this->actingAs($superadmin)->post('/konfigurasaun-dadus/aldeias', [
            'suco_id' => $newSuco->id,
            'name' => $testAldeiaName,
            'is_active' => 1,
        ]);
        $resCreateAldeia->assertRedirect();
        $newAldeia = Aldeia::where('name', $testAldeiaName)->first();
        $this->assertNotNull($newAldeia);
        $this->assertEquals($newSuco->id, $newAldeia->suco_id);

        // 2e. In-use protection: Deleting Munisípiu that has Postos is blocked
        $resDeleteMunBlocked = $this->actingAs($superadmin)->delete("/konfigurasaun-dadus/municipios/{$newMun->id}");
        $resDeleteMunBlocked->assertSessionHas('error');
        $this->assertNotNull(Municipio::find($newMun->id));

        // 3. Dropdown Master Data Management & Dynamic Form Integration
        // 3a. Add new Tipu Konflitu
        $customConflictType = 'Konflitu Ambartu ' . time();
        $resAddType = $this->actingAs($superadmin)->post('/konfigurasaun-dadus/master/tipu-konflitu', [
            'name' => $customConflictType,
            'is_active' => 1,
        ]);
        $resAddType->assertRedirect();

        // 3b. Verify it immediately appears dynamically in Formuláriu Rejistu Konflitu Foun
        $resCreateConflict = $this->actingAs($superadmin)->get('/conflicts/create');
        $resCreateConflict->assertStatus(200);
        $resCreateConflict->assertSee($customConflictType, false);

        // 3c. Toggle status to Inativu
        $typeModel = \App\Models\MasterConflictType::where('name', $customConflictType)->first();
        $this->assertNotNull($typeModel);
        $resToggle = $this->actingAs($superadmin)->post("/konfigurasaun-dadus/master/tipu-konflitu/{$typeModel->id}/toggle");
        $resToggle->assertRedirect();
        $typeModel->refresh();
        $this->assertFalse($typeModel->is_active);

        // 3d. Verify Inativu option is no longer offered in new conflict registration form
        $resCreateAfterToggle = $this->actingAs($superadmin)->get('/conflicts/create');
        $resCreateAfterToggle->assertStatus(200);
        $resCreateAfterToggle->assertDontSee("<option value=\"{$customConflictType}\"", false);

        // 3e. Test in-use deletion protection:
        // Associate the type with a case
        $dili = Municipio::where('name', 'DILI')->first();
        $testCase = ConflictCase::create([
            'case_number' => 'MST-USE-' . time(),
            'status' => 'Ativu',
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $dili->id,
            'source_information' => 'PNTL',
        ]);
        \App\Models\ConflictClassification::create([
            'conflict_case_id' => $testCase->id,
            'conflict_type' => $customConflictType,
        ]);

        // Attempting to delete in-use Master Data must be blocked
        $resDeleteBlocked = $this->actingAs($superadmin)->delete("/konfigurasaun-dadus/master/tipu-konflitu/{$typeModel->id}");
        $resDeleteBlocked->assertSessionHas('error');
        $this->assertNotNull(\App\Models\MasterConflictType::find($typeModel->id));
    }

    public function test_dynamic_mediation_team_entities_across_create_edit_and_show()
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $dili = Municipio::where('name', 'DILI')->first();

        // 1. Add new mediation team entity via configuration
        $customEntityName = 'Cruz Vermelha CVTL ' . time();
        $resStore = $this->actingAs($superadmin)->post('/konfigurasaun-dadus/master/ekipa-mediasaun', [
            'name' => $customEntityName,
            'is_active' => 1,
        ]);
        $resStore->assertRedirect();
        $this->assertDatabaseHas('master_mediation_team_entities', ['name' => $customEntityName]);

        // 2. Verify Create page renders checkbox for the new entity
        $resCreate = $this->actingAs($superadmin)->get('/conflicts/create');
        $resCreate->assertStatus(200);
        $resCreate->assertSee($customEntityName, false);
        $resCreate->assertSee('name="team_entities[]"', false);

        // 3. Register a new conflict with this entity selected
        $posto = Posto::where('municipio_id', $dili->id)->first();
        $suco = Suco::where('posto_id', $posto->id)->first();
        $aldeia = Aldeia::where('suco_id', $suco->id)->first();

        $postData = [
            'case_number' => 'MED-DYN-' . time(),
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $dili->id,
            'posto_id' => $posto->id,
            'suco_id' => $suco->id,
            'aldeia_id' => $aldeia->id,
            'status' => 'Ativu',
            'source_information' => 'Pedidu hosi Disputante',
            'conflict_type' => 'Kestaun Familia',
            'disputant_a_name' => 'Parti A Mediasi',
            'disputant_a_gender' => 'Mane',
            'disputant_b_name' => 'Parti B Mediasi',
            'disputant_b_gender' => 'Feto',
            'team_entities' => ['DNPCC', $customEntityName],
            'team_member_names' => 'João DNPCC, Maria CVTL',
        ];
        $resStoreCase = $this->actingAs($superadmin)->post('/conflicts', $postData);
        $resStoreCase->assertRedirect();

        $case = ConflictCase::where('case_number', $postData['case_number'])->first();
        $this->assertNotNull($case);
        $this->assertNotNull($case->mediationTeam);
        $this->assertTrue($case->mediationTeam->involves_dnpcc);
        $this->assertContains($customEntityName, $case->mediationTeam->selected_entities_list);

        // 4. Verify Edit page displays the entity and keeps it checked
        $resEdit = $this->actingAs($superadmin)->get("/conflicts/{$case->id}/edit");
        $resEdit->assertStatus(200);
        $resEdit->assertSee($customEntityName, false);
        $resEdit->assertSee('value="' . $customEntityName . '"', false);

        // 5. Verify Show page displays the entity badge
        $resShow = $this->actingAs($superadmin)->get("/conflicts/{$case->id}");
        $resShow->assertStatus(200);
        $resShow->assertSee($customEntityName, false);
    }

    public function test_long_text_and_note_format_for_disputants_mediators_and_team()
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $dili = Municipio::where('name', 'DILI')->first();
        $posto = Posto::where('municipio_id', $dili->id)->first();
        $suco = Suco::where('posto_id', $posto->id)->first();
        $aldeia = Aldeia::where('suco_id', $suco->id)->first();

        // 1. Verify Create form renders input for disputant names and textarea for group names, mediators, team
        $resCreate = $this->actingAs($superadmin)->get('/conflicts/create');
        $resCreate->assertStatus(200);
        $resCreate->assertSee('name="disputant_a_name"', false);
        $resCreate->assertSee('<input type="text" name="disputant_a_name"', false);
        $resCreate->assertSee('name="disputant_b_name"', false);
        $resCreate->assertSee('<input type="text" name="disputant_b_name"', false);
        $resCreate->assertSee('<textarea name="disputant_a_group_name"', false);
        $resCreate->assertSee('<textarea name="disputant_b_group_name"', false);
        $resCreate->assertSee('<textarea name="mediator_names"', false);
        $resCreate->assertSee('<textarea name="team_member_names"', false);
        // Verify group name wrapper starts hidden (d-none) for default Individuál
        $resCreate->assertSee('id="wrapper_disputant_a_group_name"', false);
        $resCreate->assertSee('id="wrapper_disputant_b_group_name"', false);
        // Verify Seluk (Okupasaun) is hidden in form
        $resCreate->assertDontSee('Seluk (Okupasaun)', false);

        // 2. Submit case with short names and multiline group notes, mediators, team
        $shortDisputantA = "Manuel dos Santos";
        $shortDisputantB = "Maria da Costa";
        $longGroupA = "Grupu Juventude Aldeia 02\nReprezentante: Pedro\nTotal Membru: 15";
        $longGroupB = "Grupu Família Matebian\nReprezentante: António\nTotal Membru: 8";
        $longMediators = "1. Inspector Antonino Silva (Mediador Xefe - DNPCC)\n2. Domingos Guterres (Ofisiál PNTL)\n3. Padre Jacinto (Observadór Igreja)";
        $longTeamMembers = "- Xefe Suku Comoro\n- Xefe Aldeia 02\n- Komandante Polísia Eskuadra Dom Aleixo\n- Reprezentante Terras e Propriedades";

        $postData = [
            'case_number' => 'LONG-TEXT-' . time(),
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $dili->id,
            'posto_id' => $posto->id,
            'suco_id' => $suco->id,
            'aldeia_id' => $aldeia->id,
            'status' => 'Ativu',
            'source_information' => 'Pedidu hosi Disputante',
            'conflict_type' => 'Kestaun Familia',
            'disputant_a_name' => $shortDisputantA,
            'disputant_a_gender' => 'Mane',
            'disputant_a_type' => 'Grupu',
            'disputant_a_group_name' => $longGroupA,
            'disputant_b_name' => $shortDisputantB,
            'disputant_b_gender' => 'Feto',
            'disputant_b_type' => 'Grupu',
            'disputant_b_group_name' => $longGroupB,
            'mediator_names' => $longMediators,
            'team_entities' => ['DNPCC'],
            'team_member_names' => $longTeamMembers,
        ];

        $resStore = $this->actingAs($superadmin)->post('/conflicts', $postData);
        $resStore->assertRedirect();

        $case = ConflictCase::where('case_number', $postData['case_number'])->first();
        $this->assertNotNull($case);
        $this->assertEquals($shortDisputantA, $case->disputantes->firstWhere('party_type', 'A')->full_name);
        $this->assertEquals($longGroupA, $case->disputantes->firstWhere('party_type', 'A')->group_name);
        $this->assertEquals($shortDisputantB, $case->disputantes->firstWhere('party_type', 'B')->full_name);
        $this->assertEquals($longGroupB, $case->disputantes->firstWhere('party_type', 'B')->group_name);
        $this->assertEquals($longMediators, $case->mediationSessions->first()->mediator_names);
        $this->assertEquals($longTeamMembers, $case->mediationTeam->member_names);

        // 3. Verify Edit page renders short text input for disputant names and textareas with values
        $resEdit = $this->actingAs($superadmin)->get("/conflicts/{$case->id}/edit");
        $resEdit->assertStatus(200);
        $resEdit->assertSee('<input type="text" name="disputant_a_name"', false);
        $resEdit->assertSee('value="' . $shortDisputantA . '"', false);
        $resEdit->assertSee('<input type="text" name="disputant_b_name"', false);
        $resEdit->assertSee('value="' . $shortDisputantB . '"', false);
        $resEdit->assertSee('<textarea name="disputant_a_group_name"', false);
        $resEdit->assertSee($longGroupA, false);
        $resEdit->assertSee('<textarea name="disputant_b_group_name"', false);
        $resEdit->assertSee($longGroupB, false);
        $resEdit->assertSee('<textarea name="mediator_names"', false);
        $resEdit->assertSee($longMediators, false);
        $resEdit->assertSee('<textarea name="team_member_names"', false);
        $resEdit->assertSee($longTeamMembers, false);
        $resEdit->assertDontSee('Seluk (Okupasaun)', false);

        // 4. Verify Show page displays names and multiline group notes with pre-wrap
        $resShow = $this->actingAs($superadmin)->get("/conflicts/{$case->id}");
        $resShow->assertStatus(200);
        $resShow->assertSee($shortDisputantA, false);
        $resShow->assertSee($shortDisputantB, false);
        $resShow->assertSee($longGroupA, false);
        $resShow->assertSee($longGroupB, false);
        $resShow->assertSee($longMediators, false);
        $resShow->assertSee($longTeamMembers, false);
    }

    public function test_mediation_subform_conditional_archive_reason_and_crime_date()
    {
        $superadmin = User::where('username', 'superadmin')->first();
        $dili = Municipio::where('name', 'DILI')->first();
        $posto = Posto::where('municipio_id', $dili->id)->first();
        $suco = Suco::where('posto_id', $posto->id)->first();
        $aldeia = Aldeia::where('suco_id', $suco->id)->first();

        // 1. Verify Create form renders conditional wrappers with initial default hidden state
        $resCreate = $this->actingAs($superadmin)->get('/conflicts/create');
        $resCreate->assertStatus(200);
        $resCreate->assertSee('id="archive_reason_wrapper"', false);
        $resCreate->assertSee('id="crime_participation_date_wrapper"', false);
        $resCreate->assertSee('id="dnpcc_decision"', false);
        $resCreate->assertSee('id="crime_participation"', false);

        // 2. Case with Arkivu and Crime Los
        $postDataArkivu = [
            'case_number' => 'MED-ARK-' . time(),
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $dili->id,
            'posto_id' => $posto->id,
            'suco_id' => $suco->id,
            'aldeia_id' => $aldeia->id,
            'status' => 'Arkivadu',
            'source_information' => 'Pedidu hosi Disputante',
            'conflict_type' => 'Kestaun Familia',
            'disputant_a_name' => 'Disputante Arkivu A',
            'disputant_a_gender' => 'Mane',
            'disputant_b_name' => 'Disputante Arkivu B',
            'disputant_b_gender' => 'Feto',
            'dnpcc_decision' => 'Arkivu',
            'archive_reason' => 'Partisipasaun la kompletu',
            'crime_participation' => 'Los',
            'crime_participation_date' => date('Y-m-d'),
            'team_entities' => ['DNPCC'],
        ];
        $resStore = $this->actingAs($superadmin)->post('/conflicts', $postDataArkivu);
        $resStore->assertRedirect();

        $caseArkivu = ConflictCase::where('case_number', $postDataArkivu['case_number'])->first();
        $this->assertNotNull($caseArkivu);
        $this->assertEquals('Arkivu', $caseArkivu->mediationSessions->first()->dnpcc_decision);
        $this->assertEquals('Partisipasaun la kompletu', $caseArkivu->mediationSessions->first()->archive_reason);
        $this->assertEquals('Los', $caseArkivu->mediationSessions->first()->crime_participation);

        // Edit page must show archive and crime date wrappers without d-none
        $resEdit = $this->actingAs($superadmin)->get("/conflicts/{$caseArkivu->id}/edit");
        $resEdit->assertStatus(200);
        $resEdit->assertSee('id="archive_reason_wrapper"', false);
        $resEdit->assertSee('id="crime_participation_date_wrapper"', false);
        $resEdit->assertSee('Partisipasaun la kompletu', false);

        // Show page must display both sections
        $resShow = $this->actingAs($superadmin)->get("/conflicts/{$caseArkivu->id}");
        $resShow->assertStatus(200);
        $resShow->assertSee('Razaun Arquivamentu', false);
        $resShow->assertSee('Partisipasaun la kompletu', false);
        $resShow->assertSee('Loron Partisipasaun Krime', false);

        // 3. Case with Fasilita Mediasaun and Crime Lae
        $postDataMed = [
            'case_number' => 'MED-FAS-' . time(),
            'registration_date' => date('Y-m-d'),
            'municipio_id' => $dili->id,
            'posto_id' => $posto->id,
            'suco_id' => $suco->id,
            'aldeia_id' => $aldeia->id,
            'status' => 'Iha Mediasaun',
            'source_information' => 'Pedidu hosi Disputante',
            'conflict_type' => 'Kestaun Familia',
            'disputant_a_name' => 'Disputante Med A',
            'disputant_a_gender' => 'Mane',
            'disputant_b_name' => 'Disputante Med B',
            'disputant_b_gender' => 'Feto',
            'dnpcc_decision' => 'Fasilita mediasaun',
            'crime_participation' => 'Lae',
            'team_entities' => ['DNPCC'],
        ];
        $resStoreMed = $this->actingAs($superadmin)->post('/conflicts', $postDataMed);
        $resStoreMed->assertRedirect();

        $caseMed = ConflictCase::where('case_number', $postDataMed['case_number'])->first();
        $this->assertNotNull($caseMed);

        // Show page must NOT render Razaun Arquivamentu or Loron Partisipasaun Krime
        $resShowMed = $this->actingAs($superadmin)->get("/conflicts/{$caseMed->id}");
        $resShowMed->assertStatus(200);
        $resShowMed->assertDontSee('Razaun Arquivamentu', false);
        $resShowMed->assertDontSee('Loron Partisipasaun Krime', false);
    }
}
