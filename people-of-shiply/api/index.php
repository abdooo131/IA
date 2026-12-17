<?php
// People of Shiply: single API entry. Call as api/?a=<action>, JSON body, header X-CSRF.
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/schema.php';
foreach (glob(__DIR__ . '/modules/*.php') as $f) require $f;

header('Content-Type: application/json; charset=utf-8');
securityHeaders(); // nosniff, frame, referrer, permissions, CSP frame-ancestors, HSTS on HTTPS
header('Cache-Control: no-store');

// [handler, needs login, needs csrf]
$ROUTES = [
  'crmReport' => ['a_crmReport', true, false], 'leadImport' => ['a_leadImport', true, true], 'client' => ['a_client', true, false], 'clientNote' => ['a_clientNote', true, true],
  'speakupSend' => ['a_speakupSend', true, true], 'speakupMine' => ['a_speakupMine', true, false], 'speakupFollow' => ['a_speakupFollow', true, true],
  'speakupReply' => ['a_speakupReply', true, true], 'speakupInbox' => ['a_speakupInbox', true, false], 'speakupAct' => ['a_speakupAct', true, true], 'speakupSetting' => ['a_speakupSetting', true, true],
  'roles' => ['a_roles', true, false], 'rolesSave' => ['a_rolesSave', true, true], 'roleSet' => ['a_roleSet', true, true], 'roleAdd' => ['a_roleAdd', true, true], 'roleEdit' => ['a_roleEdit', true, true], 'roleDelete' => ['a_roleDelete', true, true], 'personPerms' => ['a_personPerms', true, true],
  'load' => ['a_load', false, false], 'login' => ['a_login', false, true], 'activate' => ['a_activate', false, true], 'logout' => ['a_logout', true, true],
  'changePin' => ['a_changePin', true, true], 'setLang' => ['a_setLang', true, true], 'home' => ['a_home', true, false],
  'employees' => ['a_employees', true, false], 'employee' => ['a_employee', true, false], 'employeeSave' => ['a_employeeSave', true, true],
  'employeeActivation' => ['a_employeeActivation', true, true], 'offboard' => ['a_offboard', true, true], 'checklistToggle' => ['a_checklistToggle', true, true],
  'departments' => ['a_departments', true, false], 'departmentSave' => ['a_departmentSave', true, true], 'org' => ['a_org', true, false],
  'policies' => ['a_policies', true, false], 'policySave' => ['a_policySave', true, true], 'policyAck' => ['a_policyAck', true, true], 'policyReport' => ['a_policyReport', true, false],
  'templates' => ['a_templates', true, false], 'templateSave' => ['a_templateSave', true, true], 'docIssue' => ['a_docIssue', true, true],
  'documents' => ['a_documents', true, false], 'document' => ['a_document', true, false], 'docUpload' => ['a_docUpload', true, true],
  'docVerify' => ['a_docVerify', true, true], 'docReject' => ['a_docReject', true, true], 'docVoid' => ['a_docVoid', true, true], 'docFile' => ['a_docFile', true, false],
  'requestCreate' => ['a_requestCreate', true, true], 'requests' => ['a_requests', true, false], 'inbox' => ['a_inbox', true, false],
  'requestAct' => ['a_requestAct', true, true], 'requestCancel' => ['a_requestCancel', true, true], 'leaveBalance' => ['a_leaveBalance', true, false],
  'attToday' => ['a_attToday', true, false], 'punch' => ['a_punch', true, true], 'attMonth' => ['a_attMonth', true, false], 'attDay' => ['a_attDay', true, false],
  'selfie' => ['a_selfie', true, false],
  'notifications' => ['a_notifications', true, false], 'notifRead' => ['a_notifRead', true, true],
  'sites' => ['a_sites', true, false], 'siteSave' => ['a_siteSave', true, true], 'settings' => ['a_settings', true, false], 'settingsSave' => ['a_settingsSave', true, true],
  'holidays' => ['a_holidays', true, false], 'holidaySave' => ['a_holidaySave', true, true], 'holidayDelete' => ['a_holidayDelete', true, true],
  'announcements' => ['a_announcements', true, false], 'announce' => ['a_announce', true, true], 'audit' => ['a_audit', true, false],
  'deals' => ['a_deals', true, false], 'deal' => ['a_deal', true, false], 'dealCreate' => ['a_dealCreate', true, true], 'dealSave' => ['a_dealSave', true, true],
  'dealStatus' => ['a_dealStatus', true, true], 'dealIssue' => ['a_dealIssue', true, true], 'dealUpload' => ['a_dealUpload', true, true],
  'dealVerify' => ['a_dealVerify', true, true], 'dealReject' => ['a_dealReject', true, true], 'dealReopen' => ['a_dealReopen', true, true],
  'dealFile' => ['a_dealFile', true, false], 'salesStandard' => ['a_salesStandard', true, false], 'salesStandardSave' => ['a_salesStandardSave', true, true],
  'leads' => ['a_leads', true, false], 'lead' => ['a_lead', true, false], 'leadSave' => ['a_leadSave', true, true], 'leadStage' => ['a_leadStage', true, true],
  'leadNote' => ['a_leadNote', true, true], 'leadAssign' => ['a_leadAssign', true, true], 'leadToDeal' => ['a_leadToDeal', true, true],
  'leadPublic' => ['a_leadPublic', false, false], 'portfolio' => ['a_portfolio', true, false], 'dealAssign' => ['a_dealAssign', true, true],
  'slackTest' => ['a_slackTest', true, true],
  'kpis' => ['a_kpis', true, false], 'kpiUpload' => ['a_kpiUpload', true, true], 'commission' => ['a_commission', true, false], 'levels' => ['a_levels', true, false],
  'payrollRuns' => ['a_payrollRuns', true, false], 'payrollCreate' => ['a_payrollCreate', true, true], 'payrollRun' => ['a_payrollRun', true, false],
  'payrollRecalc' => ['a_payrollRecalc', true, true], 'payrollAdjust' => ['a_payrollAdjust', true, true], 'payrollSubmit' => ['a_payrollSubmit', true, true],
  'payrollPaid' => ['a_payrollPaid', true, true], 'payrollExport' => ['a_payrollExport', true, false], 'payslips' => ['a_payslips', true, false],
  'kpiTargets' => ['a_kpiTargets', true, true], 'structure' => ['a_structure', true, false], 'planTemplate' => ['a_planTemplate', true, false],
  'merchantUpload' => ['a_merchantUpload', true, true], 'merchants' => ['a_merchants', true, false], 'dealAm' => ['a_dealAm', true, true],
  'warnings' => ['a_warnings', true, false], 'warningIssue' => ['a_warningIssue', true, true], 'warningAck' => ['a_warningAck', true, true],
  'reports' => ['a_reports', true, false], 'reportsCsv' => ['a_reportsCsv', true, false],
  'papers' => ['a_papers', true, false], 'papersBoard' => ['a_papersBoard', true, false], 'paperUpload' => ['a_paperUpload', true, true],
  'paperFile' => ['a_paperFile', true, false], 'paperCheck' => ['a_paperCheck', true, true], 'paperReceive' => ['a_paperReceive', true, true],
  'paperTypes' => ['a_paperTypes', true, false], 'paperTypesSave' => ['a_paperTypesSave', true, true],
  'warningCancel' => ['a_warningCancel', true, true], 'myMonth' => ['a_myMonth', true, false], 'payPlanSave' => ['a_payPlanSave', true, true],
  'cases' => ['a_cases', true, false], 'case' => ['a_case', true, false], 'caseOpen' => ['a_caseOpen', true, true], 'caseRespond' => ['a_caseRespond', true, true],
  'caseDecide' => ['a_caseDecide', true, true], 'caseAppeal' => ['a_caseAppeal', true, true], 'caseAppealDecide' => ['a_caseAppealDecide', true, true],
  'shortageUpload' => ['a_shortageUpload', true, true], 'disciplineCheck' => ['a_disciplineCheck', true, true],
  'advances' => ['a_advances', true, false], 'payrollEarly' => ['a_payrollEarly', true, true],
  'cron' => ['a_cron', false, false],
  'requestAttach' => ['a_requestAttach', true, true], 'requestFile' => ['a_requestFile', true, false],
  'delegations' => ['a_delegations', true, false], 'delegationSave' => ['a_delegationSave', true, true], 'delegationCancel' => ['a_delegationCancel', true, true],
  'approvalRules' => ['a_approvalRules', true, false], 'approvalRulesSave' => ['a_approvalRulesSave', true, true],
  'profileSave' => ['a_profileSave', true, true], 'profileChanges' => ['a_profileChanges', true, false], 'profileChangeDecide' => ['a_profileChangeDecide', true, true],
  'notifyPrefs' => ['a_notifyPrefs', true, false], 'notifyPrefsSave' => ['a_notifyPrefsSave', true, true], 'serverCheck' => ['a_serverCheck', true, false],
  'loginUnlock' => ['a_loginUnlock', true, true], 'twoStepBegin' => ['a_twoStepBegin', false, true], 'twoStepConfirm' => ['a_twoStepConfirm', false, true],
  'twoStepLogin' => ['a_twoStepLogin', false, true], 'twoStepOff' => ['a_twoStepOff', true, true], 'twoStepReset' => ['a_twoStepReset', true, true],
  'resetStart' => ['a_resetStart', false, true], 'resetFinish' => ['a_resetFinish', false, true], 'leadForm' => ['a_leadForm', false, false],
  // HR plus (modules/hrplus.php): contracts, custody, reviews, training, hiring, settlement, template versions, client contacts and documents, clawback
  'hpAccess' => ['a_hpAccess', true, false], 'contracts' => ['a_contracts', true, false], 'contractSave' => ['a_contractSave', true, true], 'contractRenew' => ['a_contractRenew', true, true],
  'assets' => ['a_assets', true, false], 'assetPerson' => ['a_assetPerson', true, false], 'assetSave' => ['a_assetSave', true, true], 'assetHandOver' => ['a_assetHandOver', true, true],
  'assetReturn' => ['a_assetReturn', true, true], 'assetAck' => ['a_assetAck', true, true],
  'reviews' => ['a_reviews', true, false], 'review' => ['a_review', true, false], 'reviewCycle' => ['a_reviewCycle', true, false], 'reviewCycleSave' => ['a_reviewCycleSave', true, true],
  'reviewSelf' => ['a_reviewSelf', true, true], 'reviewManager' => ['a_reviewManager', true, true], 'reviewAck' => ['a_reviewAck', true, true], 'reviewSettings' => ['a_reviewSettings', true, true],
  'trainings' => ['a_trainings', true, false], 'trainingSave' => ['a_trainingSave', true, true], 'trainingFile' => ['a_trainingFile', true, false], 'trainingDelete' => ['a_trainingDelete', true, true],
  'hiring' => ['a_hiring', true, false], 'openingSave' => ['a_openingSave', true, true], 'candidate' => ['a_candidate', true, false], 'candidateSave' => ['a_candidateSave', true, true],
  'candidateFile' => ['a_candidateFile', true, false], 'candidateStage' => ['a_candidateStage', true, true], 'candidateNote' => ['a_candidateNote', true, true],
  'candidateOffer' => ['a_candidateOffer', true, true], 'candidateConvert' => ['a_candidateConvert', true, true],
  'settlement' => ['a_settlement', true, false], 'settlementSave' => ['a_settlementSave', true, true], 'templateVersions' => ['a_templateVersions', true, false],
  'clientContactSave' => ['a_clientContactSave', true, true], 'clientContactDelete' => ['a_clientContactDelete', true, true], 'clientDocUpload' => ['a_clientDocUpload', true, true],
  'clientDocFile' => ['a_clientDocFile', true, false], 'clientDocDelete' => ['a_clientDocDelete', true, true], 'clientRenewalSave' => ['a_clientRenewalSave', true, true],
  'clientMark' => ['a_clientMark', true, true], 'clawbackSetting' => ['a_clawbackSetting', true, true],
  'pushKey' => ['a_pushKey', true, false], 'pushSubscribe' => ['a_pushSubscribe', true, true], 'pushUnsubscribe' => ['a_pushUnsubscribe', true, true],
  'pushTest' => ['a_pushTest', true, true], 'pushStats' => ['a_pushStats', true, false],
  // policy lifecycle and the knowledge hub (modules/policies.php, modules/hub.php)
  'policyBoard' => ['a_policyBoard', true, false], 'policyGet' => ['a_policyGet', true, false], 'policyReviewSend' => ['a_policyReviewSend', true, true],
  'policyReviewDecide' => ['a_policyReviewDecide', true, true], 'policyPublish' => ['a_policyPublish', true, true], 'policyHide' => ['a_policyHide', true, true],
  'policyDiscard' => ['a_policyDiscard', true, true], 'policyCategorySave' => ['a_policyCategorySave', true, true], 'audienceCount' => ['a_audienceCount', true, true],
  'hub' => ['a_hub', true, false], 'hubArticles' => ['a_hubArticles', true, false], 'hubArticleSave' => ['a_hubArticleSave', true, true], 'hubArticleStatus' => ['a_hubArticleStatus', true, true],
  // daily use (modules/rota.php, daily.php): rest days, bulk import, for you to do, company pulse, payroll check, email rules
  'restDays' => ['a_restDays', true, false], 'restDaysSave' => ['a_restDaysSave', true, true], 'myDaysOff' => ['a_myDaysOff', true, false],
  'importTemplate' => ['a_importTemplate', true, false], 'importPreview' => ['a_importPreview', true, true], 'importRun' => ['a_importRun', true, true],
  'todo' => ['a_todo', true, false], 'pulse' => ['a_pulse', true, false], 'payrollCompare' => ['a_payrollCompare', true, false],
  'mailRules' => ['a_mailRules', true, false], 'mailRulesSave' => ['a_mailRulesSave', true, true], 'mailUnsub' => ['a_mailUnsub', false, false],
  'attFlags' => ['a_attFlags', true, false], 'punchLate' => ['a_punchLate', true, true],
  // the first days of a real company (modules/setup.php): getting started list, welcome message with the activation code
  // contracts register, contract files, the contract template library and the lawyer (modules/legal.php)
  'creg' => ['a_creg', true, false], 'cregGet' => ['a_cregGet', true, false], 'cregOutsideSave' => ['a_cregOutsideSave', true, true], 'cregStatus' => ['a_cregStatus', true, true],
  'cregUpload' => ['a_cregUpload', true, true], 'cregFile' => ['a_cregFile', true, false], 'cregFiles' => ['a_cregFiles', true, false], 'cregSettings' => ['a_cregSettings', true, true],
  'cregAmend' => ['a_cregAmend', true, true], 'legalComments' => ['a_legalComments', true, false], 'legalComment' => ['a_legalComment', true, true],
  'ctpl' => ['a_ctpl', true, false], 'ctplGet' => ['a_ctplGet', true, false], 'ctplSave' => ['a_ctplSave', true, true], 'ctplStatus' => ['a_ctplStatus', true, true],
  'ctplSuggest' => ['a_ctplSuggest', true, false], 'ctplPreview' => ['a_ctplPreview', true, true], 'ctplIssue' => ['a_ctplIssue', true, true], 'ctplDecide' => ['a_ctplDecide', true, true],
  'ctplBatch' => ['a_ctplBatch', true, true], 'myContracts' => ['a_myContracts', true, false], 'legalHome' => ['a_legalHome', true, false],
  'legalAdd' => ['a_legalAdd', true, true], 'legalRemove' => ['a_legalRemove', true, true],
  'setup' => ['a_setup', true, false], 'setupMark' => ['a_setupMark', true, true], 'welcomeInfo' => ['a_welcomeInfo', true, false], 'welcomeSend' => ['a_welcomeSend', true, true], 'firstWeek' => ['a_firstWeek', true, false],
  // the app tiles on Home (modules/apps.php): what waits behind each tile
  'apps' => ['a_apps', true, false],
  // hiring beyond the board (modules/recruit.php): the public careers page and apply form, interviews, the offer letter accepted online, candidate messages
  'careers' => ['a_careers', false, false], 'careersApply' => ['a_careersApply', false, false], 'offerView' => ['a_offerView', false, false], 'offerAnswer' => ['a_offerAnswer', false, false],
  'openingPublish' => ['a_openingPublish', true, true], 'recruitSettings' => ['a_recruitSettings', true, false], 'recruitSettingsSave' => ['a_recruitSettingsSave', true, true],
  'interviewSave' => ['a_interviewSave', true, true], 'interviewCancel' => ['a_interviewCancel', true, true], 'myInterviews' => ['a_myInterviews', true, false], 'interviewFeedback' => ['a_interviewFeedback', true, true],
  'offerPreview' => ['a_offerPreview', true, true], 'offerSend' => ['a_offerSend', true, true], 'offerWithdraw' => ['a_offerWithdraw', true, true], 'offerLetter' => ['a_offerLetter', true, false],
  'candidateMessage' => ['a_candidateMessage', true, true],
  // every new person comes through hiring; the CEO's "Loading existing staff" window lets HR enter the current team at go live (modules/people.php)
  'loadingWindow' => ['a_loadingWindow', true, false], 'loadingWindowSave' => ['a_loadingWindowSave', true, true],
  // contact details and emergency contacts (modules/contacts.php); custody receipts, register and issues (modules/custody.php)
  'contacts' => ['a_contacts', true, false], 'contactsSave' => ['a_contactsSave', true, true], 'emergencySave' => ['a_emergencySave', true, true], 'emergencyDelete' => ['a_emergencyDelete', true, true],
  'contactsMissing' => ['a_contactsMissing', true, false], 'directory' => ['a_directory', true, false],
  'assetFind' => ['a_assetFind', true, false], 'custodyPerson' => ['a_custodyPerson', true, false], 'custodyGive' => ['a_custodyGive', true, true], 'custodyReceipt' => ['a_custodyReceipt', true, false],
  'custodyScanUpload' => ['a_custodyScanUpload', true, true], 'custodyScan' => ['a_custodyScan', true, false], 'custodyTerms' => ['a_custodyTerms', true, false], 'custodyTermsSave' => ['a_custodyTermsSave', true, true],
  'assetsCsv' => ['a_assetsCsv', true, false], 'assetHistory' => ['a_assetHistory', true, false], 'assetIssueSave' => ['a_assetIssueSave', true, true], 'assetIssueFile' => ['a_assetIssueFile', true, false],
  'assetIssueDecide' => ['a_assetIssueDecide', true, true],
  // company mailboxes on the mail provider, Zoho Mail or mailcow (modules/mailbox.php): recommended addresses, Create email, people without a work email
  'mailboxSuggest' => ['a_mailboxSuggest', true, false], 'mailboxCreate' => ['a_mailboxCreate', true, true], 'mailboxMissing' => ['a_mailboxMissing', true, false], 'mailboxCheck' => ['a_mailboxCheck', true, false], 'mailboxNeed' => ['a_mailboxNeed', true, true],
];

try {
  $schemaV = 25; // 25: MySQL indexes and MEDIUMTEXT (also for databases already at 24)
  try { $have = setting('schema_v'); } catch (Throwable $e) { $have = null; }
  if ($have !== $schemaV) {
    migrate(); ensureSettings(); ensureTemplates(); ensureHolidays();
    if (function_exists('legalEnsure')) legalEnsure(); // contract templates move into the library once
    if ($have !== null && (int) $have < 5) upgradeTo5();
    if ($have !== null && (int) $have < 6) upgradeTo6();
    if ($have !== null && (int) $have < 7) upgradeTo7();
    setSetting('schema_v', $schemaV);
    if (val('SELECT COUNT(*) FROM employees')) syncRulesPolicy();
  }
  if (!val('SELECT COUNT(*) FROM employees')) {
    if (function_exists('seedDemo') && cfg('seed_demo', false)) { seedDemo(); syncRulesPolicy(); }
    else { // first run on a real server: one admin account, its activation code saved in a file only the server owner can open
      $act = newActivationCode();
      insert('employees', ['code' => 'ADMIN', 'name' => 'System Admin', 'name_ar' => 'مسؤول النظام', 'title' => 'System Administrator', 'role' => 'admin',
        'status' => 'active', 'track_attendance' => 0, 'contract_signed' => 1, 'hire_date' => today(), 'activation_code' => $act, 'activation_at' => now(), 'lang' => 'en', 'created_at' => now()]);
      setSetting('setup_account', (int) val("SELECT id FROM employees WHERE code = 'ADMIN'")); // its only job is adding the CEO; it closes when the CEO signs in (modules/setup.php)
      @file_put_contents(POS_ROOT . '/data/FIRST_LOGIN.txt', "People of Shiply first login\nOpen the app, sign in with\nEmployee code: ADMIN\nActivation code: $act\nThen choose a password and add the CEO.\nThis file is deleted by itself once you have signed in.\nLocked out later? On the server run: php tools/new_code.php ADMIN\n");
    }
  }
  if (function_exists('fillManagementGrades') && !setting('grades_mgmt_v')) fillManagementGrades(); // one time: names for the management grades G7 to G10 where empty
  if (function_exists('ensurePolicySpots') && !setting('policy_spots_v')) ensurePolicySpots(); // one time: policy categories, placeholders, starter hub articles
  if (function_exists('ensurePolicyDocDrafts') && !setting('policy_doc_drafts_v')) ensurePolicyDocDrafts(); // one time: the policy drafts from the Word file, as drafts only
  startSession();
  $a = (string) ($_GET['a'] ?? '');
  if (!isset($ROUTES[$a])) fail('unknown_action', 404);
  [$fn, $auth, $csrf] = $ROUTES[$a];
  if ($csrf && $_SERVER['REQUEST_METHOD'] !== 'POST') fail('post_required', 405);
  if ($csrf && !hash_equals($_SESSION['csrf'], (string) ($_SERVER['HTTP_X_CSRF'] ?? ''))) fail('bad_csrf', 403);
  if ($auth) requireUser();
  // the lawyer (role legal) only reaches what the role is for: policies, contracts, templates and their own account
  if (($u0 = me()) && ($u0['role'] ?? '') === 'legal' && !in_array($a, LEGAL_ACTIONS, true)) fail('not_allowed', 403);
  if (me()) tick();
  $out = $fn();
  if (is_array($out) && $a !== 'templates') $out = docTitlesInLang($out); // a document's name in the reader's language
  if ($out !== null) echo json_encode(['ok' => true] + $out, JSON_UNESCAPED_UNICODE);
} catch (ApiError $e) {
  http_response_code($e->status);
  echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
} catch (Throwable $e) {
  http_response_code(500);
  error_log('[pos] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
  echo json_encode(['ok' => false, 'error' => cfg('debug') ? $e->getMessage() : 'server_error']);
}
