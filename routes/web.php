<?php

use App\Http\Controllers\Admin\AsetTiController;
use App\Http\Controllers\Admin\AssistantChatController;
use App\Http\Controllers\Admin\AttackMapController;
use App\Http\Controllers\Admin\BackupMonitoringController;
use App\Http\Controllers\Admin\CctvController;
use App\Http\Controllers\Admin\DcDrcDeviceController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\ExternCrApiKeyController;
use App\Http\Controllers\Admin\ExternCrController;
use App\Http\Controllers\Admin\IncidentReportController;
use App\Http\Controllers\Admin\IncidentCategoryController;
use App\Http\Controllers\Admin\KantorController;
use App\Http\Controllers\Admin\KasKantorController;
use App\Http\Controllers\Admin\LivestreamPlayerController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\NetworkMapController;
use App\Http\Controllers\Admin\ParameterApplicationThemeController;
use App\Http\Controllers\Admin\ParameterAttackMapController;
use App\Http\Controllers\Admin\ParameterDcDrcDeviceTypeController;
use App\Http\Controllers\Admin\ParameterExternCrApplicationController;
use App\Http\Controllers\Admin\ParameterExternCrChangeReasonController;
use App\Http\Controllers\Admin\ParameterLivestreamController;
use App\Http\Controllers\Admin\ParameterNetworkMonitorController;
use App\Http\Controllers\Admin\PcInventoryController;
use App\Http\Controllers\Admin\ProfileManagementController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\SecurityLogController;
use App\Http\Controllers\Admin\ServerStatisticsController;
use App\Http\Controllers\Admin\UserAccessLogController;
use App\Http\Controllers\Admin\UserActivityLogController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\VendorExternCrController;
use App\Http\Controllers\Admin\VpnGroupController;
use App\Http\Controllers\Admin\VpnManagementController;
use App\Http\Controllers\ExternCrAuthorizationController;
use App\Http\Controllers\ExternCrSignedPdfDownloadController;
use App\Http\Controllers\ExternCrVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WhatsappWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/verifikasi/cr-eksternal/{externCr}', [ExternCrVerificationController::class, 'show'])
    ->middleware('signed')
    ->name('extern-cr.verify');

Route::get('/unduh/cr-eksternal/{externCr}/bundel-pdf', ExternCrSignedPdfDownloadController::class)
    ->middleware(['signed'])
    ->name('extern-cr.signed-pdf');

Route::get('/otorisasi/cr/setuju/{actionSuffix}', [ExternCrAuthorizationController::class, 'fromSetujuButton'])
    ->middleware(['throttle:30,1'])
    ->where('actionSuffix', '([a-z0-9]{32}|reject-[a-z0-9]{32})')
    ->name('extern-cr.authorize.setuju');

Route::get('/otorisasi/cr/tolak/{interactionToken}', [ExternCrAuthorizationController::class, 'reject'])
    ->middleware(['throttle:30,1'])
    ->where('interactionToken', '[a-z0-9]{32}')
    ->name('extern-cr.authorize.reject');

Route::get('/approval/{interactionToken}', [ExternCrAuthorizationController::class, 'approvalLanding'])
    ->middleware(['throttle:30,1'])
    ->where('interactionToken', '[a-z0-9]{32}')
    ->name('extern-cr.authorize.approval');

Route::get('/viewcr/{nomor}', [ExternCrAuthorizationController::class, 'viewCrByNomor'])
    ->middleware(['throttle:30,1'])
    ->where('nomor', '[A-Za-z0-9._\-]+')
    ->name('extern-cr.view-by-nomor');

Route::get('/viewcr/{nomor}/pdf', [ExternCrAuthorizationController::class, 'viewCrMergedPdfByNomor'])
    ->middleware(['throttle:30,1'])
    ->where('nomor', '[A-Za-z0-9._\-]+')
    ->name('extern-cr.view-by-nomor.pdf');

Route::get('/viewcr/{nomor}/lampiran/{attachment}', [ExternCrAuthorizationController::class, 'viewCrAttachmentByNomor'])
    ->middleware(['throttle:30,1'])
    ->where('nomor', '[A-Za-z0-9._\-]+')
    ->where('attachment', '[0-9]+')
    ->name('extern-cr.view-by-nomor.attachment');

Route::match(['get', 'post'], '/approval/{interactionToken}/setuju', [ExternCrAuthorizationController::class, 'approvalApprove'])
    ->middleware(['throttle:30,1'])
    ->where('interactionToken', '[a-z0-9]{32}')
    ->name('extern-cr.authorize.approval.approve');

Route::post('/approval/{interactionToken}/setuju/kirim-ulang', [ExternCrAuthorizationController::class, 'resendApprovalOtp'])
    ->middleware(['throttle:10,1'])
    ->where('interactionToken', '[a-z0-9]{32}')
    ->name('extern-cr.authorize.approval.approve.resend');

Route::match(['get', 'post'], '/approval/{interactionToken}/tolak', [ExternCrAuthorizationController::class, 'approvalReject'])
    ->middleware(['throttle:30,1'])
    ->where('interactionToken', '[a-z0-9]{32}')
    ->name('extern-cr.authorize.approval.reject');

Route::match(['get', 'post'], '/webhook/whatsapp', [WhatsappWebhookController::class, 'handle']);

if (config('app.debug')) {
    Route::view('/preview/landing-otorisasi-cr', 'pages.extern-cr-approval-landing-preview')
        ->name('preview.landing-otorisasi-cr');
}

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/branding/login-logo', [ParameterApplicationThemeController::class, 'loginLogo'])
    ->name('branding.login-logo');

Route::get('/dashboard', function () {
    if (auth()->user()?->role === 'vendor_network') {
        return redirect()->route('admin.map.index');
    }

    if (in_array(auth()->user()?->role, ['admin', 'manager', 'officer', 'vendor', 'cabang'], true)) {
        return redirect()->route('admin.dashboard');
    }

    return view('dashboard');
})->middleware(['auth', 'verified', 'menu.activity'])->name('dashboard');

Route::middleware(['auth', 'verified', 'admin.2fa', 'vendor.network.only', 'menu.activity'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('incident-reports/{incidentReport}/evidence', [IncidentReportController::class, 'evidence'])->name('incident-reports.evidence');
    Route::resource('incident-reports', IncidentReportController::class)->except('show');
    Route::resource('incident-categories', IncidentCategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/dashboard', [ProjectController::class, 'dashboard'])->name('dashboard');
    Route::get('/map', [NetworkMapController::class, 'index'])->name('map.index');
    Route::get('/map/status', [NetworkMapController::class, 'status'])->name('map.status');
    Route::get('/attack-map', [AttackMapController::class, 'index'])->name('attack-map.index');
    Route::get('/attack-map/data', [AttackMapController::class, 'data'])->name('attack-map.data');
    Route::get('/livestream', [LivestreamPlayerController::class, 'index'])->name('livestream.player');

    Route::get('/vpn', [VpnManagementController::class, 'index'])->name('vpn.index');
    Route::get('/vpn/users', [VpnManagementController::class, 'users'])->name('vpn.users.index');
    Route::get('/vpn/users/export', [VpnManagementController::class, 'exportUsers'])->name('vpn.users.export');
    Route::get('/vpn/users/import-template', [VpnManagementController::class, 'importTemplate'])->name('vpn.users.import-template');
    Route::post('/vpn/users/import', [VpnManagementController::class, 'importUsers'])->name('vpn.users.import');
    Route::get('/vpn/groups', [VpnGroupController::class, 'index'])->name('vpn.groups.index');
    Route::post('/vpn/groups', [VpnGroupController::class, 'store'])->name('vpn.groups.store');
    Route::put('/vpn/groups/{vpnGroup}', [VpnGroupController::class, 'update'])->name('vpn.groups.update');
    Route::delete('/vpn/groups/{vpnGroup}', [VpnGroupController::class, 'destroy'])->name('vpn.groups.destroy');
    Route::post('/vpn/clients', [VpnManagementController::class, 'store'])->name('vpn.clients.store');
    Route::put('/vpn/clients/{vpnClient}', [VpnManagementController::class, 'update'])->name('vpn.clients.update');
    Route::patch('/vpn/clients/{vpnClient}/toggle', [VpnManagementController::class, 'toggle'])->name('vpn.clients.toggle');
    Route::post('/vpn/clients/{vpnClient}/certificate', [VpnManagementController::class, 'certificate'])->name('vpn.clients.certificate');
    Route::post('/vpn/clients/{vpnClient}/revoke', [VpnManagementController::class, 'revoke'])->name('vpn.clients.revoke');
    Route::get('/vpn/clients/{vpnClient}/download', [VpnManagementController::class, 'download'])->name('vpn.clients.download');
    Route::post('/vpn/clients/{vpnClient}/mfa/enroll', [VpnManagementController::class, 'enrollMfa'])->name('vpn.clients.mfa.enroll');
    Route::delete('/vpn/clients/{vpnClient}/mfa', [VpnManagementController::class, 'disableMfa'])->name('vpn.clients.mfa.disable');
    Route::post('/vpn/server/restart', [VpnManagementController::class, 'restartServer'])->name('vpn.server.restart');
    Route::delete('/vpn/clients/{vpnClient}', [VpnManagementController::class, 'destroy'])->name('vpn.clients.destroy');

    Route::post('/assistant/chat', [AssistantChatController::class, 'chat'])
        ->middleware(['throttle:30,1'])
        ->name('assistant.chat');

    Route::get('/insert-project', [ProjectController::class, 'create'])->name('insert-project.create');
    Route::post('/insert-project', [ProjectController::class, 'store'])->name('insert-project.store');
    Route::get('/daftar-project', [ProjectController::class, 'index'])->name('daftar-project.index');
    Route::get('/daftar-project/report', [ProjectController::class, 'report'])->name('daftar-project.report');
    Route::put('/daftar-project/{project}', [ProjectController::class, 'updateProject'])->name('daftar-project.update');
    Route::put('/daftar-project/{project}/follow-up', [ProjectController::class, 'updateOfficerProjectFollowUp'])->name('daftar-project.follow-up.update');
    Route::delete('/daftar-project/{project}', [ProjectController::class, 'deleteProject'])->name('daftar-project.delete');
    Route::post('/daftar-project/{project}/step', [ProjectController::class, 'storeStep'])->name('daftar-project.step.store');
    Route::put('/daftar-project/step/{step}', [ProjectController::class, 'updateStep'])->name('daftar-project.step.update');
    Route::put('/daftar-project/step/{step}/follow-up', [ProjectController::class, 'updateOfficerStepFollowUp'])->name('daftar-project.step.follow-up.update');
    Route::delete('/daftar-project/step/{step}', [ProjectController::class, 'deleteStep'])->name('daftar-project.step.delete');

    Route::get('/profil', [ProfileManagementController::class, 'index'])->name('profil');
    Route::put('/profil/update-profile', [ProfileManagementController::class, 'updateProfile'])->name('profil.update-profile');
    Route::put('/profil/update-password', [ProfileManagementController::class, 'updatePassword'])->name('profil.update-password');

    Route::get('/aset-ti/data-center', [AsetTiController::class, 'dataCenter'])->name('aset-ti.data-center');
    Route::get('/aset-ti/data-center/metrics', [AsetTiController::class, 'dataCenterMetrics'])->name('aset-ti.data-center.metrics');
    Route::get('/aset-ti/cctv-dashboard', [CctvController::class, 'dashboard'])->name('aset-ti.cctv.dashboard');
    Route::get('/aset-ti/cctv-dashboard/export-missing', [CctvController::class, 'exportMissingUpdates'])->name('aset-ti.cctv.dashboard.export-missing');
    Route::get('/aset-ti/cctv', [CctvController::class, 'index'])->name('aset-ti.cctv.index');
    Route::get('/aset-ti/cctv/export', [CctvController::class, 'export'])->name('aset-ti.cctv.export');
    Route::get('/aset-ti/cctv/template', [CctvController::class, 'downloadTemplate'])->name('aset-ti.cctv.template');
    Route::post('/aset-ti/cctv/import', [CctvController::class, 'import'])->name('aset-ti.cctv.import');
    Route::post('/aset-ti/cctv', [CctvController::class, 'store'])->name('aset-ti.cctv.store');
    Route::delete('/aset-ti/cctv', [CctvController::class, 'destroyAll'])->name('aset-ti.cctv.delete-all');
    Route::put('/aset-ti/cctv/{device}', [CctvController::class, 'update'])->name('aset-ti.cctv.update');
    Route::delete('/aset-ti/cctv/{device}', [CctvController::class, 'destroy'])->name('aset-ti.cctv.delete');
    Route::get('/aset-ti/perangkat-dc-drc-dashboard', [DcDrcDeviceController::class, 'dashboard'])->name('aset-ti.perangkat-dc-drc.dashboard');
    Route::get('/aset-ti/data-center-room', [DcDrcDeviceController::class, 'room'])->name('aset-ti.data-center-room');
    Route::get('/aset-ti/perangkat-dc-drc', [DcDrcDeviceController::class, 'index'])->name('aset-ti.perangkat-dc-drc.index');
    Route::post('/aset-ti/perangkat-dc-drc', [DcDrcDeviceController::class, 'store'])->name('aset-ti.perangkat-dc-drc.store');
    Route::put('/aset-ti/perangkat-dc-drc/{device}', [DcDrcDeviceController::class, 'update'])->name('aset-ti.perangkat-dc-drc.update');
    Route::delete('/aset-ti/perangkat-dc-drc/{device}', [DcDrcDeviceController::class, 'destroy'])->name('aset-ti.perangkat-dc-drc.delete');
    Route::get('/aset-ti/perangkat-dc-drc/export', [DcDrcDeviceController::class, 'export'])->name('aset-ti.perangkat-dc-drc.export');
    Route::get('/aset-ti/perangkat-dc-drc/template', [DcDrcDeviceController::class, 'downloadTemplate'])->name('aset-ti.perangkat-dc-drc.template');
    Route::post('/aset-ti/perangkat-dc-drc/import', [DcDrcDeviceController::class, 'import'])->name('aset-ti.perangkat-dc-drc.import');
    Route::get('/aset-ti/monitoring', [MonitoringController::class, 'index'])->name('aset-ti.monitoring.index');
    Route::get('/aset-ti/monitoring/data', [MonitoringController::class, 'data'])->name('aset-ti.monitoring.data');
    Route::get('/monitoring-backup/export', [BackupMonitoringController::class, 'export'])->name('monitoring-backup.export');
    Route::get('/monitoring-backup', [BackupMonitoringController::class, 'index'])->name('monitoring-backup.index');
    Route::get('/log-security', [SecurityLogController::class, 'index'])->name('log-security.index');
    Route::get('/log-security/export', [SecurityLogController::class, 'export'])->name('log-security.export');
    Route::get('/log-security/export-pdf', [SecurityLogController::class, 'exportPdf'])->name('log-security.export-pdf');
    Route::delete('/log-security/{securityLog}', [SecurityLogController::class, 'destroy'])->name('log-security.destroy');
    Route::get('/log-access-user', [UserAccessLogController::class, 'index'])->name('log-access-user.index');
    Route::get('/log-access-user/export', [UserAccessLogController::class, 'export'])->name('log-access-user.export');
    Route::get('/log-access-user/export-pdf', [UserAccessLogController::class, 'exportPdf'])->name('log-access-user.export-pdf');
    Route::delete('/log-access-user/{accessLog}', [UserAccessLogController::class, 'destroy'])->name('log-access-user.destroy');
    Route::get('/aset-ti/statistik-server', [ServerStatisticsController::class, 'index'])->name('aset-ti.server-statistics.index');
    Route::get('/aset-ti/statistik-server/device/{device}/sensor/{metric}', [ServerStatisticsController::class, 'sensor'])->name('aset-ti.server-statistics.sensor');
    Route::get('/aset-ti/statistik-server/pdf', [ServerStatisticsController::class, 'pdf'])->name('aset-ti.server-statistics.pdf');
    Route::get('/aset-ti/end-point', [PcInventoryController::class, 'index'])->name('aset-ti.end-point.index');
    Route::put('/aset-ti/end-point/{inventory}', [PcInventoryController::class, 'update'])->name('aset-ti.end-point.update');
    Route::delete('/aset-ti/end-point/{inventory}', [PcInventoryController::class, 'destroy'])->name('aset-ti.end-point.destroy');

    Route::get('/manajemen-vendor', [VendorController::class, 'index'])->name('manajemen-vendor.index');
    Route::post('/manajemen-vendor', [VendorController::class, 'store'])->name('manajemen-vendor.store');
    Route::put('/manajemen-vendor/{vendor}', [VendorController::class, 'update'])->name('manajemen-vendor.update');
    Route::delete('/manajemen-vendor/{vendor}', [VendorController::class, 'destroy'])->name('manajemen-vendor.delete');

    Route::get('/manajemen-divisi', [DivisionController::class, 'index'])->name('manajemen-divisi.index');
    Route::post('/manajemen-divisi', [DivisionController::class, 'store'])->name('manajemen-divisi.store');
    Route::put('/manajemen-divisi/{division}', [DivisionController::class, 'update'])->name('manajemen-divisi.update');
    Route::delete('/manajemen-divisi/{division}', [DivisionController::class, 'destroy'])->name('manajemen-divisi.delete');

    Route::get('/parameter/cr-aplikasi', [ParameterExternCrApplicationController::class, 'index'])->name('parameter.cr-aplikasi.index');
    Route::post('/parameter/cr-aplikasi', [ParameterExternCrApplicationController::class, 'store'])->name('parameter.cr-aplikasi.store');
    Route::put('/parameter/cr-aplikasi/{application}', [ParameterExternCrApplicationController::class, 'update'])->name('parameter.cr-aplikasi.update');
    Route::delete('/parameter/cr-aplikasi/{application}', [ParameterExternCrApplicationController::class, 'destroy'])->name('parameter.cr-aplikasi.delete');
    Route::get('/parameter/api-key', [ExternCrApiKeyController::class, 'index'])->name('parameter.api-key.index');
    Route::post('/parameter/api-key', [ExternCrApiKeyController::class, 'store'])->name('parameter.api-key.store');
    Route::put('/parameter/api-key/{externCrApiKey}', [ExternCrApiKeyController::class, 'update'])->name('parameter.api-key.update');
    Route::delete('/parameter/api-key/{externCrApiKey}', [ExternCrApiKeyController::class, 'destroy'])->name('parameter.api-key.delete');

    Route::get('/parameter/cr-alasan-perubahan', [ParameterExternCrChangeReasonController::class, 'index'])->name('parameter.cr-alasan-perubahan.index');
    Route::post('/parameter/cr-alasan-perubahan', [ParameterExternCrChangeReasonController::class, 'store'])->name('parameter.cr-alasan-perubahan.store');
    Route::put('/parameter/cr-alasan-perubahan/{changeReason}', [ParameterExternCrChangeReasonController::class, 'update'])->name('parameter.cr-alasan-perubahan.update');
    Route::delete('/parameter/cr-alasan-perubahan/{changeReason}', [ParameterExternCrChangeReasonController::class, 'destroy'])->name('parameter.cr-alasan-perubahan.delete');
    Route::get('/parameter/livestream', [ParameterLivestreamController::class, 'index'])->name('parameter.livestream.index');
    Route::put('/parameter/livestream', [ParameterLivestreamController::class, 'update'])->name('parameter.livestream.update');
    Route::get('/parameter/network-monitor', [ParameterNetworkMonitorController::class, 'index'])->name('parameter.network-monitor.index');
    Route::put('/parameter/network-monitor', [ParameterNetworkMonitorController::class, 'update'])->name('parameter.network-monitor.update');
    Route::get('/parameter/attack-map', [ParameterAttackMapController::class, 'index'])->name('parameter.attack-map.index');
    Route::put('/parameter/attack-map', [ParameterAttackMapController::class, 'update'])->name('parameter.attack-map.update');
    Route::get('/parameter/dc-drc-device-types', [ParameterDcDrcDeviceTypeController::class, 'index'])->name('parameter.dc-drc-device-types.index');
    Route::post('/parameter/dc-drc-device-types', [ParameterDcDrcDeviceTypeController::class, 'store'])->name('parameter.dc-drc-device-types.store');
    Route::put('/parameter/dc-drc-device-types/{deviceType}', [ParameterDcDrcDeviceTypeController::class, 'update'])->name('parameter.dc-drc-device-types.update');
    Route::delete('/parameter/dc-drc-device-types/{deviceType}', [ParameterDcDrcDeviceTypeController::class, 'destroy'])->name('parameter.dc-drc-device-types.destroy');
    Route::get('/parameter/tema-aplikasi', [ParameterApplicationThemeController::class, 'index'])->name('parameter.application-theme.index');
    Route::get('/parameter/tema-aplikasi/logo', [ParameterApplicationThemeController::class, 'logo'])->name('parameter.application-theme.logo');
    Route::put('/parameter/tema-aplikasi', [ParameterApplicationThemeController::class, 'update'])->name('parameter.application-theme.update');

    Route::get('/cr-eksternal', [ExternCrController::class, 'index'])->name('cr-eksternal.index');
    Route::get('/cr-eksternal/dashboard', [ExternCrController::class, 'dashboard'])->name('cr-eksternal.dashboard');
    Route::get('/cr-eksternal/create', [ExternCrController::class, 'create'])->name('cr-eksternal.create');
    Route::post('/cr-eksternal', [ExternCrController::class, 'store'])->name('cr-eksternal.store');
    Route::get('/cr-eksternal/{externCr}/edit', [ExternCrController::class, 'edit'])->name('cr-eksternal.edit');
    Route::get('/cr-eksternal/{externCr}/detail/modal', [ExternCrController::class, 'detailModalFragment'])->name('cr-eksternal.detail-modal');
    Route::get('/cr-eksternal/{externCr}/data-otorisator', [ExternCrController::class, 'authorizersPayload'])
        ->name('cr-eksternal.authorizers-data');
    Route::post('/cr-eksternal/{externCr}/kirim-wa-otorisasi', [ExternCrController::class, 'sendWhatsappAuthorization'])
        ->middleware(['throttle:20,1'])
        ->name('cr-eksternal.send-wa-authorization');
    Route::patch('/cr-eksternal/{externCr}/status', [ExternCrController::class, 'updateStatus'])->name('cr-eksternal.status');
    Route::get('/cr-eksternal/{externCr}/histori/modal', [ExternCrController::class, 'historyModalFragment'])->name('cr-eksternal.history-modal');
    Route::get('/cr-eksternal/{externCr}/cetak', [ExternCrController::class, 'printPdf'])->name('cr-eksternal.print');
    Route::put('/cr-eksternal/{externCr}', [ExternCrController::class, 'update'])->name('cr-eksternal.update');
    Route::delete('/cr-eksternal/{externCr}', [ExternCrController::class, 'destroy'])->name('cr-eksternal.delete');
    Route::get('/cr-eksternal/{externCr}/lampiran/{attachment}/unduh', [ExternCrController::class, 'downloadAttachment'])->name('cr-eksternal.attachments.download');
    Route::delete('/cr-eksternal/{externCr}/lampiran/{attachment}', [ExternCrController::class, 'destroyAttachment'])->name('cr-eksternal.attachments.delete');

    Route::get('/cr-eksternal-vendor', [VendorExternCrController::class, 'index'])->name('cr-eksternal-vendor.index');
    Route::get('/cr-eksternal-vendor/{externCr}/detail/modal', [VendorExternCrController::class, 'detailModalFragment'])->name('cr-eksternal-vendor.detail-modal');
    Route::patch('/cr-eksternal-vendor/{externCr}/status', [VendorExternCrController::class, 'updateStatus'])->name('cr-eksternal-vendor.status');
    Route::get('/cr-eksternal-vendor/{externCr}/cetak', [VendorExternCrController::class, 'printPdf'])->name('cr-eksternal-vendor.print');
    Route::get('/cr-eksternal-vendor/{externCr}/lampiran/{attachment}/unduh', [VendorExternCrController::class, 'downloadAttachment'])->name('cr-eksternal-vendor.attachments.download');
    Route::get('/cr-eksternal-vendor/{externCr}/histori/modal', [VendorExternCrController::class, 'historyModalFragment'])->name('cr-eksternal-vendor.history-modal');

    Route::get('/manajemen-kantor', [KantorController::class, 'index'])->name('manajemen-kantor.index');
    Route::post('/manajemen-kantor', [KantorController::class, 'store'])->name('manajemen-kantor.store');
    Route::get('/manajemen-kantor/export', [KantorController::class, 'export'])->name('manajemen-kantor.export');
    Route::get('/manajemen-kantor/template', [KantorController::class, 'downloadTemplate'])->name('manajemen-kantor.template');
    Route::post('/manajemen-kantor/import', [KantorController::class, 'import'])->name('manajemen-kantor.import');
    Route::delete('/manajemen-kantor/all', [KantorController::class, 'destroyAll'])->name('manajemen-kantor.destroy-all');
    Route::post('/manajemen-kantor/{kantor}/kas-kantor', [KasKantorController::class, 'store'])->name('manajemen-kantor.kas-kantor.store');
    Route::put('/manajemen-kantor/{kantor}/kas-kantor/{kasKantor}', [KasKantorController::class, 'update'])->name('manajemen-kantor.kas-kantor.update');
    Route::delete('/manajemen-kantor/{kantor}/kas-kantor/{kasKantor}', [KasKantorController::class, 'destroy'])->name('manajemen-kantor.kas-kantor.delete');
    Route::put('/manajemen-kantor/{kantor}', [KantorController::class, 'update'])->name('manajemen-kantor.update');
    Route::delete('/manajemen-kantor/{kantor}', [KantorController::class, 'destroy'])->name('manajemen-kantor.delete');

    Route::get('/manajemen-user', [UserManagementController::class, 'index'])->name('manajemen-user.index');
    Route::post('/manajemen-user', [UserManagementController::class, 'store'])->name('manajemen-user.store');
    Route::put('/manajemen-user/{user}', [UserManagementController::class, 'update'])->name('manajemen-user.update');
    Route::delete('/manajemen-user/{user}', [UserManagementController::class, 'destroy'])->name('manajemen-user.delete');

    Route::get('/audit-log', [UserActivityLogController::class, 'index'])->name('audit-log.index');
    Route::get('/manajemen-log-user', [UserActivityLogController::class, 'legacyRedirect'])->name('manajemen-log-user.index');
});

Route::middleware(['auth', 'vendor.network.only', 'menu.activity'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
});

Route::middleware(['auth', 'vendor.network.only'])->group(function () {
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::get('/{actionSuffix}', [ExternCrAuthorizationController::class, 'fromSetujuButton'])
    ->middleware(['throttle:30,1'])
    ->where('actionSuffix', '([a-z0-9]{32}|reject-[a-z0-9]{32})')
    ->name('extern-cr.authorize.short');
