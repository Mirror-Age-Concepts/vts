<?php

declare(strict_types=1);

/**
 * Route definitions.
 * Controllers: Vts\Controllers\*
 */

use Vts\Controllers\AgentController;
use Vts\Controllers\AuditController;
use Vts\Controllers\AuthController;
use Vts\Controllers\CampaignController;
use Vts\Controllers\CanvassingController;
use Vts\Controllers\CommunicationController;
use Vts\Controllers\DashboardController;
use Vts\Controllers\ElectionController;
use Vts\Controllers\EventController;
use Vts\Controllers\FieldActivityController;
use Vts\Controllers\FollowupController;
use Vts\Controllers\GeographyController;
use Vts\Controllers\InecHistoricalGeographyController;
use Vts\Controllers\InecStatsController;
use Vts\Controllers\HomeController;
use Vts\Controllers\ImportController;
use Vts\Controllers\IncidentController;
use Vts\Controllers\ProfileController;
use Vts\Controllers\PrivacyController;
use Vts\Controllers\ReportController;
use Vts\Controllers\SupporterController;
use Vts\Controllers\SyncController;
use Vts\Controllers\UserController;

// ---------------------------------------------------------------------------
// AUTH
// ---------------------------------------------------------------------------
$router->get('login', AuthController::class, 'showLogin');
$router->post('login', AuthController::class, 'login');
$router->post('logout', AuthController::class, 'logout');
$router->get('forgot-password', AuthController::class, 'showForgot');
$router->post('forgot-password', AuthController::class, 'forgotPassword');
$router->get('reset-password/{token}', AuthController::class, 'showReset');
$router->post('reset-password', AuthController::class, 'resetPassword');
$router->get('2fa', AuthController::class, 'show2fa');
$router->post('2fa', AuthController::class, 'verify2fa');
$router->get('register', AuthController::class, 'showRegister');
$router->post('register', AuthController::class, 'register');
$router->get('geo/states', AuthController::class, 'publicStates');
$router->get('geo/lgas/{state}', AuthController::class, 'publicLgas');

// ---------------------------------------------------------------------------
// DASHBOARD
// ---------------------------------------------------------------------------
$router->get('/', HomeController::class, 'index');
$router->get('home', HomeController::class, 'index');
$router->get('about', HomeController::class, 'about');
$router->get('index.php', HomeController::class, 'index');
$router->get('dashboard', DashboardController::class, 'index');

// ---------------------------------------------------------------------------
// USERS & ROLES
// ---------------------------------------------------------------------------
$router->get('users', UserController::class, 'index');
$router->get('users/create', UserController::class, 'create');
$router->post('users/create', UserController::class, 'store');
$router->get('users/{id}', UserController::class, 'show');
$router->get('users/{id}/edit', UserController::class, 'edit');
$router->post('users/{id}/update', UserController::class, 'update');
$router->post('users/{id}/status', UserController::class, 'toggleStatus');
$router->post('users/{id}/reset-password', UserController::class, 'resetPassword');
$router->get('roles', UserController::class, 'roles');

// ---------------------------------------------------------------------------
// PROFILE
// ---------------------------------------------------------------------------
$router->get('profile', ProfileController::class, 'index');
$router->post('profile/update', ProfileController::class, 'update');
$router->post('profile/password', ProfileController::class, 'changePassword');
$router->post('profile/2fa', ProfileController::class, 'toggle2fa');
$router->post('profile/tokens', ProfileController::class, 'issueToken');
$router->post('profile/tokens/{id}/revoke', ProfileController::class, 'revokeToken');

// ---------------------------------------------------------------------------
// GEOGRAPHY
// ---------------------------------------------------------------------------
$router->get('geography', GeographyController::class, 'index');
$router->get('geography/states', GeographyController::class, 'states');
$router->get('geography/states/{state}/lgas', GeographyController::class, 'lgas');
$router->get('geography/states/{state}/constituencies', GeographyController::class, 'constituencies');
$router->get('geography/lgas/{lga}/wards', GeographyController::class, 'wards');
$router->get('geography/wards/{ward}/polling-units', GeographyController::class, 'pollingUnits');
$router->post('geography/states/save', GeographyController::class, 'saveState');
$router->post('geography/lgas/save', GeographyController::class, 'saveLga');
$router->post('geography/wards/save', GeographyController::class, 'saveWard');
$router->post('geography/polling-units/save', GeographyController::class, 'savePollingUnit');
$router->get('geography/import', GeographyController::class, 'showImport');
$router->post('geography/import', GeographyController::class, 'importCsv');
$router->get('geography/areas', GeographyController::class, 'areas');
$router->post('geography/areas/save', GeographyController::class, 'saveArea');

// INEC registered voter statistics (aggregate only; official sources required)
$router->get('geography/inec-stats', InecStatsController::class, 'index');
$router->post('geography/inec-sources/save', InecStatsController::class, 'storeSource');
$router->post('geography/inec-sources/{id}/verify', InecStatsController::class, 'verifySource');
$router->post('geography/inec/import/preview', InecStatsController::class, 'previewImport');
$router->post('geography/inec/import/commit', InecStatsController::class, 'commitImport');
$router->post('geography/inec/import/{id}/rollback', InecStatsController::class, 'rollbackImport');
$router->get('api/geography/inec/years', InecStatsController::class, 'apiYears');
$router->get('api/geography/inec/sources', InecStatsController::class, 'apiSources');
$router->get('api/geography/inec/summary', InecStatsController::class, 'apiSummary');
$router->get('api/geography/inec/reconciliation', InecStatsController::class, 'apiReconciliation');
$router->get('api/geography/inec/zones', InecStatsController::class, 'apiZones');
$router->get('api/geography/inec/comparison', InecStatsController::class, 'apiComparison');
$router->get('api/geography/inec/demographics', InecStatsController::class, 'apiDemographics');
$router->get('api/geography/inec/state-analytics', InecStatsController::class, 'apiStateAnalytics');
$router->get('api/geography/inec/map-data', InecStatsController::class, 'apiMapData');
$router->get('api/geography/inec/state-ranking', InecStatsController::class, 'apiStateRanking');
$router->get('api/geography/inec/source-status', InecStatsController::class, 'apiSourceStatus');
$router->get('api/geography/inec/registry', InecStatsController::class, 'apiRegistry');
$router->get('geography/inec-sources/registry', InecStatsController::class, 'sourceRegistry');
$router->post('geography/inec-sources/registry/save', InecStatsController::class, 'saveRegistrySource');
$router->post('geography/inec-sources/registry/seed', InecStatsController::class, 'seedRegistry');
$router->post('geography/inec-sources/registry/{id}/toggle', InecStatsController::class, 'toggleRegistrySource');
$router->post('geography/inec-sources/registry/{id}/test', InecStatsController::class, 'testRegistrySource');
$router->post('geography/inec-sources/registry/{id}/check', InecStatsController::class, 'checkRegistrySource');
$router->post('geography/inec-sources/registry/{id}/download', InecStatsController::class, 'downloadRegistryCandidate');
$router->get('api/geography/inec/registry/{id}/runs', InecStatsController::class, 'registryRuns');
$router->get('api/geography/inec/export', InecStatsController::class, 'apiExport');
$router->get('api/geography/inec/imports/{id}', InecStatsController::class, 'apiImportReport');
$router->get('api/geography/stats/national', InecStatsController::class, 'apiNational');
$router->get('api/geography/stats/state/{id}', InecStatsController::class, 'apiState');
$router->get('api/geography/stats/lga/{id}', InecStatsController::class, 'apiLga');
$router->get('api/geography/stats/ward/{id}', InecStatsController::class, 'apiWard');
$router->get('api/geography/stats/polling-unit/{id}', InecStatsController::class, 'apiPollingUnit');
$router->get('api/geography/coverage/state/{id}', InecStatsController::class, 'apiCoverageState');
$router->get('api/geography/coverage/lga/{id}', InecStatsController::class, 'apiCoverageLga');
$router->get('api/geography/coverage/ward/{id}', InecStatsController::class, 'apiCoverageWard');
$router->get('api/geography/coverage/polling-unit/{id}', InecStatsController::class, 'apiCoveragePollingUnit');
$router->get('api/geography/polling-units/{id}', InecStatsController::class, 'apiPollingUnitDetail');
$router->get('api/mobile/geography/bootstrap', InecStatsController::class, 'apiMobileBootstrap');

// INEC historical election geography register (official codes; geography only, no voter counts)
$router->get('geography/inec-geography', InecHistoricalGeographyController::class, 'index');
$router->post('geography/inec-geography/import/preview', InecHistoricalGeographyController::class, 'previewImport');
$router->post('geography/inec-geography/import/commit', InecHistoricalGeographyController::class, 'commitImport');
$router->post('geography/inec-geography/versions/{id}/verify', InecHistoricalGeographyController::class, 'verifyVersion');
$router->post('geography/inec-geography/versions/{id}/rollback', InecHistoricalGeographyController::class, 'rollbackVersion');
$router->post('geography/inec-geography/mappings/{id}/approve', InecHistoricalGeographyController::class, 'approveMapping');
$router->post('geography/inec-geography/mappings/bulk-approve', InecHistoricalGeographyController::class, 'bulkApprove');
$router->get('api/geography/inec-geo/summary', InecHistoricalGeographyController::class, 'apiSummary');
$router->get('api/geography/inec-geo/reconciliation', InecHistoricalGeographyController::class, 'apiReconciliation');
$router->get('api/geography/inec-geo/versions', InecHistoricalGeographyController::class, 'apiVersions');
$router->get('api/geography/inec-geo/units', InecHistoricalGeographyController::class, 'apiUnits');
$router->get('api/geography/inec-geo/mappings', InecHistoricalGeographyController::class, 'apiMappings');
$router->get('api/mobile/geography/historical', InecHistoricalGeographyController::class, 'apiMobileSummary');

// ---------------------------------------------------------------------------
// CAMPAIGNS & ASPIRANTS
// ---------------------------------------------------------------------------
$router->get('campaigns', CampaignController::class, 'index');
$router->get('campaigns/create', CampaignController::class, 'create');
$router->post('campaigns/create', CampaignController::class, 'store');
$router->get('campaigns/{id}', CampaignController::class, 'show');
$router->get('campaigns/{id}/edit', CampaignController::class, 'edit');
$router->post('campaigns/{id}/update', CampaignController::class, 'update');
$router->post('campaigns/{id}/status', CampaignController::class, 'changeStatus');
$router->get('campaigns/{id}/team', CampaignController::class, 'team');
$router->post('campaigns/{id}/team', CampaignController::class, 'storeTeamMember');
$router->post('campaign-team/{id}/update', CampaignController::class, 'updateTeamMember');
$router->post('campaign-team/{id}/remove', CampaignController::class, 'removeTeamMember');
$router->get('aspirants', CampaignController::class, 'aspirants');
$router->post('aspirants/save', CampaignController::class, 'saveAspirant');

// ---------------------------------------------------------------------------
// SUPPORTERS
// ---------------------------------------------------------------------------
$router->get('supporters', SupporterController::class, 'index');
$router->get('supporters/create', SupporterController::class, 'create');
$router->post('supporters/create', SupporterController::class, 'store');
$router->get('supporters/import', SupporterController::class, 'showImport');
$router->post('supporters/import', SupporterController::class, 'importCsv');
$router->get('supporters/export', SupporterController::class, 'export');
$router->get('supporters/{id}', SupporterController::class, 'show');
$router->get('supporters/{id}/edit', SupporterController::class, 'edit');
$router->post('supporters/{id}/update', SupporterController::class, 'update');
$router->post('supporters/{id}/status', SupporterController::class, 'deactivate');
$router->post('supporters/{id}/assign', SupporterController::class, 'assignAgent');

// ---------------------------------------------------------------------------
// AGENTS
// ---------------------------------------------------------------------------
$router->get('agents', AgentController::class, 'index');
$router->get('agents/create', AgentController::class, 'create');
$router->post('agents/create', AgentController::class, 'store');
$router->get('agents/{id}', AgentController::class, 'show');
$router->get('agents/{id}/edit', AgentController::class, 'edit');
$router->post('agents/{id}/update', AgentController::class, 'update');
$router->post('agents/{id}/status', AgentController::class, 'changeStatus');
$router->post('agents/{id}/verify', AgentController::class, 'verify');
$router->post('agents/{id}/assign', AgentController::class, 'assignArea');

// ---------------------------------------------------------------------------
// CANVASSING
// ---------------------------------------------------------------------------
$router->get('canvassing', CanvassingController::class, 'index');
$router->get('canvassing/create', CanvassingController::class, 'create');
$router->post('canvassing/create', CanvassingController::class, 'store');
$router->get('canvassing/{id}', CanvassingController::class, 'show');

// ---------------------------------------------------------------------------
// FOLLOW-UPS
// ---------------------------------------------------------------------------
$router->get('followups', FollowupController::class, 'index');
$router->get('followups/create', FollowupController::class, 'create');
$router->post('followups/create', FollowupController::class, 'store');
$router->get('followups/{id}', FollowupController::class, 'show');
$router->get('followups/{id}/edit', FollowupController::class, 'edit');
$router->post('followups/{id}/update', FollowupController::class, 'update');
$router->post('followups/{id}/complete', FollowupController::class, 'complete');
$router->post('followups/{id}/start', FollowupController::class, 'start');
$router->post('followups/{id}/cancelled', FollowupController::class, 'cancel');

// ---------------------------------------------------------------------------
// FIELD ACTIVITY & GPS
// ---------------------------------------------------------------------------
$router->get('field-activities', FieldActivityController::class, 'index');
$router->get('field-activities/{id}', FieldActivityController::class, 'show');
$router->post('field-activities/start', FieldActivityController::class, 'start');
$router->post('field-activities/{id}/checkin', FieldActivityController::class, 'checkin');
$router->post('field-activities/{id}/end', FieldActivityController::class, 'end');

// ---------------------------------------------------------------------------
// EVENTS
// ---------------------------------------------------------------------------
$router->get('events', EventController::class, 'index');
$router->get('events/{id}', EventController::class, 'show');
$router->post('events/save', EventController::class, 'save');
$router->post('events/{id}/status', EventController::class, 'changeStatus');
$router->post('events/{id}/attendance', EventController::class, 'recordAttendance');
$router->post('events/{id}/report', EventController::class, 'saveReport');

// ---------------------------------------------------------------------------
// INCIDENTS
// ---------------------------------------------------------------------------
$router->get('incidents', IncidentController::class, 'index');
$router->get('incidents/{id}', IncidentController::class, 'show');
$router->post('incidents/save', IncidentController::class, 'save');
$router->post('incidents/{id}/status', IncidentController::class, 'changeStatus');
$router->post('incidents/{id}/escalate', IncidentController::class, 'escalate');
$router->post('incidents/{id}/evidence', IncidentController::class, 'addEvidence');

// ---------------------------------------------------------------------------
// COMMUNICATIONS
// ---------------------------------------------------------------------------
$router->get('communications', CommunicationController::class, 'index');
$router->get('communications/{id}', CommunicationController::class, 'show');
$router->post('communications/save', CommunicationController::class, 'save');
$router->post('communications/{id}/approve', CommunicationController::class, 'approve');
$router->post('communications/{id}/send', CommunicationController::class, 'send');
$router->post('communications/templates/save', CommunicationController::class, 'saveTemplate');
$router->post('communications/templates/{id}/delete', CommunicationController::class, 'deleteTemplate');

// ---------------------------------------------------------------------------
// DATA IMPORTS (M15)
// ---------------------------------------------------------------------------
$router->get('imports', Vts\Controllers\ImportController::class, 'index');
$router->get('imports/{id}', Vts\Controllers\ImportController::class, 'show');

// ---------------------------------------------------------------------------
// REPORTS
// ---------------------------------------------------------------------------
$router->get('reports', ReportController::class, 'index');
$router->get('reports/export/{type}', ReportController::class, 'export');

// ---------------------------------------------------------------------------
// ELECTION OPERATIONS (M18)
// ---------------------------------------------------------------------------
$router->get('elections', ElectionController::class, 'index');
$router->post('elections/situation-report', ElectionController::class, 'createSituationReport');
$router->post('elections/checkin', ElectionController::class, 'checkin');
$router->get('polling-units', ElectionController::class, 'directory');

// ---------------------------------------------------------------------------
// PRIVACY & CONSENT (M21)
// ---------------------------------------------------------------------------
$router->get('privacy', PrivacyController::class, 'index');
$router->post('privacy/supporter/{id}/opt-out', PrivacyController::class, 'optOut');
$router->post('privacy/supporter/{id}/reinstate', PrivacyController::class, 'reinstate');
$router->post('privacy/requests/create', PrivacyController::class, 'createRequest');
$router->post('privacy/requests/{id}/process', PrivacyController::class, 'processRequest');

// ---------------------------------------------------------------------------
// OFFLINE SYNC API (M12) — bearer-token auth
// ---------------------------------------------------------------------------
$router->get('api/sync/pull', SyncController::class, 'pull');
$router->post('api/sync/push', SyncController::class, 'push');

// ---------------------------------------------------------------------------
// AUDIT
// ---------------------------------------------------------------------------
$router->get('audit', AuditController::class, 'index');
$router->get('audit/export', AuditController::class, 'export');
