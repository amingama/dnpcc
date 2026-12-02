<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ConflictCaseController;
use App\Http\Controllers\DisputanteController;
use App\Http\Controllers\MediationController;
use App\Http\Controllers\AgreementController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\DataConfigurationController;
use App\Http\Controllers\InternalMessageController;
use App\Http\Controllers\NoticeBoardController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ConfigurationController;
use App\Http\Controllers\KoboController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RegionApiController;

// Public / Guest Routes
Route::get('/lang/{locale}', function ($locale) {
    $available = array_keys(config('app.available_locales', ['tet' => []]));
    if (in_array($locale, $available)) {
        session(['locale' => $locale]);
        if (auth()->check()) {
            auth()->user()->update(['locale' => $locale]);
        }
    }
    return redirect()->back();
})->name('lang.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Dependent Region Dropdown API (Available for AJAX requests)
Route::get('/api/postos', [RegionApiController::class, 'getPostos'])->name('api.postos');
Route::get('/api/sucos', [RegionApiController::class, 'getSucos'])->name('api.sucos');
Route::get('/api/aldeias', [RegionApiController::class, 'getAldeias'])->name('api.aldeias');

// Protected Routes
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    // Dashboard Nasionál
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Perfil Rasik & Troka Password
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    // Dadus Konflitus
    Route::resource('conflicts', ConflictCaseController::class);

    // Disputante
    Route::get('/disputantes', [DisputanteController::class, 'index'])->name('disputantes.index');

    // Mediasaun
    Route::get('/mediation', [MediationController::class, 'index'])->name('mediation.index');
    Route::post('/mediation/{caseId}/session', [MediationController::class, 'storeSession'])->name('mediation.session.store');

    // Akordu no Implementasaun
    Route::get('/agreements', [AgreementController::class, 'index'])->name('agreements.index');
    Route::post('/agreements/{id}/implementation', [AgreementController::class, 'updateImplementation'])->name('agreements.implementation.update');

    // Mapa Konflitus Timor-Leste
    Route::get('/map', [MapController::class, 'index'])->name('map.index');
    Route::get('/api/map-markers', [MapController::class, 'getMarkers'])->name('api.map.markers');

    // Monitorizasaun
    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
    Route::get('/monitoring/create', [MonitoringController::class, 'create'])->name('monitoring.create');
    Route::post('/monitoring', [MonitoringController::class, 'store'])->name('monitoring.store');

    // Relatóriu & Esportasaun
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');

    // Notifikasaun
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/mark-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-read');

    // Mensajen Internu (Internal Messaging System)
    Route::prefix('mensajen-internu')->name('messages.')->group(function () {
        Route::get('/', [InternalMessageController::class, 'index'])->name('index');
        Route::get('/conversations', [InternalMessageController::class, 'getConversations'])->name('conversations');
        Route::get('/contacts', [InternalMessageController::class, 'getContacts'])->name('contacts');
        Route::post('/direct', [InternalMessageController::class, 'startDirectChat'])->name('direct');
        Route::post('/groups', [InternalMessageController::class, 'createGroup'])->name('groups.store');
        Route::put('/groups/{id}', [InternalMessageController::class, 'updateGroup'])->name('groups.update');
        Route::post('/groups/{id}/members', [InternalMessageController::class, 'addMembers'])->name('groups.members.add');
        Route::delete('/groups/{id}/members/{userId}', [InternalMessageController::class, 'removeMember'])->name('groups.members.remove');
        Route::get('/conversations/{id}/messages', [InternalMessageController::class, 'getMessages'])->name('conversations.messages');
        Route::post('/conversations/{id}/messages', [InternalMessageController::class, 'sendMessage'])->name('send');
        Route::get('/conversations/{id}/updates', [InternalMessageController::class, 'getChatUpdates'])->name('updates');
        Route::post('/conversations/{id}/typing', [InternalMessageController::class, 'setTyping'])->name('typing');
        Route::post('/conversations/{id}/toggle-star', [InternalMessageController::class, 'toggleStar'])->name('toggle-star');
        Route::post('/conversations/{id}/toggle-archive', [InternalMessageController::class, 'toggleArchive'])->name('toggle-archive');
        Route::post('/conversations/{id}/toggle-mute', [InternalMessageController::class, 'toggleMute'])->name('toggle-mute');
        Route::post('/messages/{id}/forward', [InternalMessageController::class, 'forwardMessage'])->name('forward');
        Route::put('/messages/{id}', [InternalMessageController::class, 'editMessage'])->name('edit');
        Route::delete('/messages/{id}', [InternalMessageController::class, 'deleteMessage'])->name('delete');
        Route::post('/messages/{id}/react', [InternalMessageController::class, 'reactMessage'])->name('react');
        Route::get('/attachments/{id}/download', [InternalMessageController::class, 'downloadAttachment'])->name('attachments.download');
        Route::post('/presence', [InternalMessageController::class, 'updatePresence'])->name('presence');
        Route::get('/unread-count', [InternalMessageController::class, 'getGlobalUnreadCount'])->name('unread-count');
    });

    // Papan Informasaun Digital (Digital Notice Board)
    Route::prefix('papan-informasaun')->name('notices.')->group(function () {
        Route::get('/', [NoticeBoardController::class, 'index'])->name('index');
        Route::get('/kria', [NoticeBoardController::class, 'create'])->name('create');
        Route::post('/', [NoticeBoardController::class, 'store'])->name('store');
        Route::get('/{id}', [NoticeBoardController::class, 'show'])->name('show');
        Route::get('/{id}/hadia', [NoticeBoardController::class, 'edit'])->name('edit');
        Route::put('/{id}', [NoticeBoardController::class, 'update'])->name('update');
        Route::delete('/{id}', [NoticeBoardController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/aprova', [NoticeBoardController::class, 'approve'])->name('approve');
        Route::get('/attachments/{id}/download', [NoticeBoardController::class, 'downloadAttachment'])->name('attachments.download');
    });

    // Master Data (Superadmin & Admin)
    Route::middleware('role:superadmin,admin')->group(function () {
        Route::get('/master', [MasterDataController::class, 'index'])->name('master.index');
        Route::post('/master/items/{type}', [MasterDataController::class, 'storeItem'])->name('master.items.store');
    });

    // Konfigurasaun Dadus (Superadmin & Admin) - 21 Sub Menus
    Route::middleware('role:superadmin,admin')->prefix('konfigurasaun-dadus')->name('configurasaun.')->group(function () {
        Route::get('/', [DataConfigurationController::class, 'index'])->name('index');

        // A. Dadus Administrativu
        Route::get('/municipios', [DataConfigurationController::class, 'municipios'])->name('municipios');
        Route::post('/municipios', [DataConfigurationController::class, 'storeMunicipio'])->name('municipios.store');
        Route::put('/municipios/{id}', [DataConfigurationController::class, 'updateMunicipio'])->name('municipios.update');
        Route::delete('/municipios/{id}', [DataConfigurationController::class, 'destroyMunicipio'])->name('municipios.destroy');
        Route::post('/municipios/{id}/toggle', [DataConfigurationController::class, 'toggleMunicipio'])->name('municipios.toggle');

        Route::get('/postos', [DataConfigurationController::class, 'postos'])->name('postos');
        Route::post('/postos', [DataConfigurationController::class, 'storePosto'])->name('postos.store');
        Route::put('/postos/{id}', [DataConfigurationController::class, 'updatePosto'])->name('postos.update');
        Route::delete('/postos/{id}', [DataConfigurationController::class, 'destroyPosto'])->name('postos.destroy');
        Route::post('/postos/{id}/toggle', [DataConfigurationController::class, 'togglePosto'])->name('postos.toggle');

        Route::get('/sucos', [DataConfigurationController::class, 'sucos'])->name('sucos');
        Route::post('/sucos', [DataConfigurationController::class, 'storeSuco'])->name('sucos.store');
        Route::put('/sucos/{id}', [DataConfigurationController::class, 'updateSuco'])->name('sucos.update');
        Route::delete('/sucos/{id}', [DataConfigurationController::class, 'destroySuco'])->name('sucos.destroy');
        Route::post('/sucos/{id}/toggle', [DataConfigurationController::class, 'toggleSuco'])->name('sucos.toggle');

        Route::get('/aldeias', [DataConfigurationController::class, 'aldeias'])->name('aldeias');
        Route::post('/aldeias', [DataConfigurationController::class, 'storeAldeia'])->name('aldeias.store');
        Route::put('/aldeias/{id}', [DataConfigurationController::class, 'updateAldeia'])->name('aldeias.update');
        Route::delete('/aldeias/{id}', [DataConfigurationController::class, 'destroyAldeia'])->name('aldeias.destroy');
        Route::post('/aldeias/{id}/toggle', [DataConfigurationController::class, 'toggleAldeia'])->name('aldeias.toggle');

        // B. Dadus Dropdown (17 Sub Menus)
        Route::get('/master/{key}', [DataConfigurationController::class, 'masterIndex'])->name('master.index');
        Route::post('/master/{key}', [DataConfigurationController::class, 'masterStore'])->name('master.store');
        Route::put('/master/{key}/{id}', [DataConfigurationController::class, 'masterUpdate'])->name('master.update');
        Route::delete('/master/{key}/{id}', [DataConfigurationController::class, 'masterDestroy'])->name('master.destroy');
        Route::post('/master/{key}/{id}/toggle', [DataConfigurationController::class, 'masterToggle'])->name('master.toggle');
    });

    // Superadmin Exclusive Management
    Route::middleware('role:superadmin')->group(function () {
        // Jestaun Utilizador
        Route::resource('users', UserController::class);
        Route::post('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        // Audit Log
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');

        // Konfigurasaun
        Route::get('/config', [ConfigurationController::class, 'index'])->name('config.index');
        Route::post('/config', [ConfigurationController::class, 'update'])->name('config.update');
        Route::get('/config/backup-database', [ConfigurationController::class, 'backupDatabase'])->name('config.backup');

        // KoboToolbox & Migrasaun Dadus
        Route::get('/kobo-sync', [KoboController::class, 'index'])->name('kobo.index');
        Route::post('/kobo-sync/run', [KoboController::class, 'sync'])->name('kobo.sync');
        Route::post('/kobo-sync/upload-excel', [KoboController::class, 'uploadExcel'])->name('kobo.upload');
    });
});
