<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultilingualWebsiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_default_locale_is_tetum()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // App locale should be tetum by default
        $this->assertEquals('tet', app()->getLocale());

        // Tetum texts should appear
        $response->assertSee('Tama ba Sistema');
        $response->assertSee('Repúblika Demokrátika de Timor-Leste');
        $response->assertSee('Hatama username Ita-boot nian');
    }

    public function test_login_page_renders_language_selector_with_four_flags()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Check for 4 language options and their flag icons
        $response->assertSee('🇹🇱');
        $response->assertSee('Tetum');
        $response->assertSee('🇬🇧');
        $response->assertSee('English');
        $response->assertSee('🇮🇩');
        $response->assertSee('Indonesia');
        $response->assertSee('🇵🇹');
        $response->assertSee('Português');
    }

    public function test_switching_language_to_english_updates_login_page()
    {
        // Switch to English
        $switchRes = $this->get('/lang/en');
        $switchRes->assertRedirect();
        $this->assertEquals('en', session('locale'));

        // Visit login with session
        $response = $this->withSession(['locale' => 'en'])->get('/login');
        $response->assertStatus(200);
        $this->assertEquals('en', app()->getLocale());

        $response->assertSee('Sign In to System');
        $response->assertSee('Democratic Republic of Timor-Leste');
        $response->assertSee('Remember me');
        $response->assertSee('Forgot Password?');
    }

    public function test_switching_language_to_indonesian_updates_login_page()
    {
        // Switch to Indonesian
        $response = $this->withSession(['locale' => 'id'])->get('/login');
        $response->assertStatus(200);
        $this->assertEquals('id', app()->getLocale());

        $response->assertSee('Masuk ke Sistem');
        $response->assertSee('Republik Demokratik Timor-Leste');
        $response->assertSee('Ingat saya');
        $response->assertSee('Lupa Kata Sandi?');
    }

    public function test_switching_language_to_portuguese_updates_login_page()
    {
        // Switch to Portuguese
        $response = $this->withSession(['locale' => 'pt'])->get('/login');
        $response->assertStatus(200);
        $this->assertEquals('pt', app()->getLocale());

        $response->assertSee('Entrar no Sistema');
        $response->assertSee('República Democrática de Timor-Leste');
        $response->assertSee('Lembrar-me');
        $response->assertSee('Esqueceu-se da Palavra-passe?');
    }

    protected function tearDown(): void
    {
        session()->forget('locale');
        app()->setLocale('tet');
        User::query()->update(['locale' => 'tet']);
        parent::tearDown();
    }

    public function test_authenticated_dashboard_renders_language_selector_and_adapts()
    {
        $role = Role::firstOrCreate(['name' => 'superadmin'], ['display_name' => 'Superadministradór']);
        $user = User::firstOrCreate(
            ['username' => 'test_multilingual_user'],
            [
                'name' => 'Multi Lingual Staff',
                'email' => 'multilingual@dnpcc.gov.tl',
                'password' => bcrypt('password123'),
                'role_id' => $role->id,
                'is_active' => true,
                'locale' => 'tet',
            ]
        );
        $user->update(['locale' => 'tet']);
        session()->forget('locale');

        // 1. In Tetum
        $responseTet = $this->actingAs($user)->get('/dashboard');
        $responseTet->assertStatus(200);
        $responseTet->assertSee('Dashboard Estatístika Nasionál');
        $responseTet->assertSee('Menu Prinsipál');
        $responseTet->assertSee('PAPAN INFORMASAUN DIGITAL');

        // Check top navbar has language dropdown
        $responseTet->assertSee('id="topNavLangDropdown"', false);
        $responseTet->assertSee('🇹🇱');

        // 2. Switch to English
        $this->actingAs($user)->get('/lang/en');
        $user->refresh();
        $this->assertEquals('en', $user->locale);

        $responseEn = $this->actingAs($user)->withSession(['locale' => 'en'])->get('/dashboard');
        $responseEn->assertStatus(200);
        $responseEn->assertSee('National Statistics Dashboard');
        $responseEn->assertSee('Main Menu');
        $responseEn->assertSee('Conflict Cases');
        $responseEn->assertSee('DIGITAL NOTICE BOARD');

        // 3. Switch to Indonesian
        $this->actingAs($user)->get('/lang/id');
        $user->refresh();
        $this->assertEquals('id', $user->locale);

        $responseId = $this->actingAs($user)->withSession(['locale' => 'id'])->get('/dashboard');
        $responseId->assertStatus(200);
        $responseId->assertSee('Dashboard Statistik Nasional');
        $responseId->assertSee('Menu Utama');
        $responseId->assertSee('PAPAN PENGUMUMAN DIGITAL');

        // 4. Switch to Portuguese
        $this->actingAs($user)->get('/lang/pt');
        $user->refresh();
        $this->assertEquals('pt', $user->locale);

        $responsePt = $this->actingAs($user)->withSession(['locale' => 'pt'])->get('/dashboard');
        $responsePt->assertStatus(200);
        $responsePt->assertSee('Painel de Estatísticas Nacional');
        $responsePt->assertSee('Menu Principal');
        $responsePt->assertSee('QUADRO DE AVISOS DIGITAL');
    }
}
