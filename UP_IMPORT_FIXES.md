# UP Import Fixes

This document tracks the remaining issues after PR #367 and their resolution.

## Remaining Issues (Post-PR #367)

### Issue 1: DOCUMENT_ROOT in up_import_install_manual_deactivated.php ✓
**Problem**: The installer computed DOCUMENT_ROOT as `dirname(__DIR__)` (resolving to `local/`) and ignored an existing `$_SERVER['DOCUMENT_ROOT']`.

**Fix**: Changed to match `up_import.php` / `up_import_agent.php` pattern:
- Respect existing `$_SERVER['DOCUMENT_ROOT']` if set
- Otherwise use `realpath(__DIR__ . '/../..')` (two levels up from `local/tools/`)

**Files changed**:
- `tools/up_import_install_manual_deactivated.php`

---

### Issue 2: Incorrect SQL Comment ✓
**Problem**: Comment suggested `UPDATE b_user SET UF_UP_MANUAL_DEACTIVATED = 1`, but UF values live in `b_uts_user`, not `b_user`.

**Fix**: Updated comment to recommend admin UI or `CUser::Update()` instead of raw SQL.

**Files changed**:
- `tools/up_import_install_manual_deactivated.php`

---

### Issue 3: UF_UP_MANUAL_DEACTIVATED Skips All Updates ✓
**Problem**: When `UF_UP_MANUAL_DEACTIVATED` is set, `EmployeeSync::update()` returned early with `admin_deactivated`, skipping the entire record including dismissal and field updates.

**Expected behavior**: Never re-activate such a user (never set `ACTIVE=Y`), but still apply:
- Dismissal (keep `ACTIVE=N`)
- Other field updates (position, department, dates)

**Fix**: 
- Removed early return for `admin_deactivated`
- Check `isAdminDeactivated()` only when deciding whether to set `ACTIVE=Y`
- Dismissal (setting `ACTIVE=N`) still applies
- Other fields update normally

**Files changed**:
- `php_interface/include/classes/UpImport/EmployeeSync.php`

**Unit tests added**: (see test section below)

---

### Issue 4: unknown_department Not in Report ✓
**Problem**: Unknown department was silently logged to Journal but not tracked in the report or dry-run log.

**Fix**:
- Changed `DepartmentMap::find()` to return `['id' => int|null, 'notFound' => bool]`
- When `notFound=true`, pass `unknownDepartment` with `tab` and `indexZp` (no personal data)
- Log it via `Journal::logRowError()` as `unknown_department:<indexZp>` with the correct dry-run flag
- Not counted as a report error (action still succeeds)

**Files changed**:
- `php_interface/include/classes/UpImport/DepartmentMap.php`
- `php_interface/include/classes/UpImport/EmployeeSync.php`
- `php_interface/include/classes/UpImport/Importer.php`
- `php_interface/include/classes/UpImport/Journal.php`

**Unit tests added**: (see test section below)

---

### Issue 5: Missing Deactivated Counter in CLI Inbox Summary ✓
**Problem**: The CLI inbox summary printed `created`, `updated`, `skipped`, `failed` but not `deactivated`.

**Fix**: Added `Deactivated: ...` line to the per-file summary output.

**Files changed**:
- `tools/up_import.php`

---

### Issue 6: detectAbsenceSkipReason Uses Wrong Fields ✓
**Problem**: `detectAbsenceSkipReason()` checked `DATEAbsB`/`DATEAbsE` while `AbsenceParser::parse()` reads `BeginDate`/`EndDate`.

**Fix**: Aligned `detectAbsenceSkipReason()` to use `BeginDate`/`EndDate`. Also made `EndDate` optional (parser allows null end date).

**Files changed**:
- `php_interface/include/classes/UpImport/Importer.php`

**Unit tests added**: (see test section below)

---

## Unit Tests

New tests added to `tests/unit/UpImportTest.php`:

### Test: Admin Deactivated Still Updates Fields
```php
testAdminDeactivatedStillUpdates()
```
- User with `UF_UP_MANUAL_DEACTIVATED=1` and `ACTIVE=N`
- UP import with `dateOut=null` (would normally reactivate)
- Expected: `ACTIVE` stays `N`, other fields update, action is `updated` not `skipped`

### Test: Unknown Department Logged
```php
testUnknownDepartmentLogged()
```
- Employee with `indexZp` not in map
- Expected: `unknownDepartment` present in result, action still succeeds

### Test: Absence Skip Reason Uses Correct Fields
```php
testAbsenceSkipReasonFields()
```
- Absence row with `BeginDate` and `EndDate` (not `DATEAbsB`/`DATEAbsE`)
- Expected: skip reason detection works correctly

---

## Previous Changes (PR #367)

### 1. DOCUMENT_ROOT Fix ✓
**Issue**: Both `tools/up_import.php` and `tools/up_import_agent.php` set `DOCUMENT_ROOT` to `realpath(__DIR__ . '/..')`, which resolves to `local/` instead of the site root.

**Fix**: Changed to `realpath(__DIR__ . '/../..')` (two levels up from `local/tools/`) with a check to allow override if already set:
```php
if (!isset($_SERVER['DOCUMENT_ROOT'])) {
    $_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/../..');
}
```

**Files changed**:
- `tools/up_import.php`
- `tools/up_import_agent.php`

---

### 2. Admin Manual Deactivation ✓
**Issue**: `isAdminDeactivated()` was a stub returning `false`, allowing UP import to re-enable users an admin deactivated manually.

**Fix**: 
- Implemented real check using `UF_UP_MANUAL_DEACTIVATED` boolean user field
- When set to 1 (true), the user will NOT be reactivated by UP import
- Added migration tool: `tools/up_import_install_manual_deactivated.php`

**How to mark a user as "do not reactivate"**:
1. Run migration: `php local/tools/up_import_install_manual_deactivated.php --local`
2. Open user profile in admin panel
3. Check the "Деактивирован вручную (не реактивировать через UP)" checkbox
4. Save

**Files changed**:
- `php_interface/include/classes/UpImport/EmployeeSync.php`
- `tools/up_import_install_manual_deactivated.php` (new)

---

### 3. Manual CLI Lock Check ✓
**Issue**: Manual CLI `up_import.php` did not check for the import lock, allowing concurrent runs and potential data corruption.

**Fix**:
- Manual CLI now acquires the same lock (`/tmp/belveb_up_import.lock`) as the agent
- Exits with clear message if lock is held
- Lock methods moved from `ImportAgent` to `Importer` for shared use
- Lock is released on all exit paths (success, error, file not found)

**Files changed**:
- `tools/up_import.php`
- `php_interface/include/classes/UpImport/Importer.php`
- `php_interface/include/classes/UpImport/ImportAgent.php`

---

### 4. Inbox Readiness Check ✓
**Issue**: `ImportAgent::importInbox()` rescanned the inbox without checking file readiness (mtime age).

**Fix**:
- Moved readiness check (mtime > 10 seconds old) into `Importer::importInbox()`
- Both agent and manual CLI now use the same logic via `Importer::getReadyFiles()`
- Files still uploading (mtime < 10 seconds) are skipped

**Files changed**:
- `php_interface/include/classes/UpImport/Importer.php`

---

### 5. Deactivation Counter ✓
**Issue**: Dismissals (DTEOUT in past or Image=Y) incremented `updated` instead of `deactivated`.

**Fix**:
- Added `$isDeactivating` flag in `EmployeeSync::update()`
- When `ACTIVE` changes from Y → N, return `action: 'deactivated'`
- Report correctly shows deactivation count

**Files changed**:
- `php_interface/include/classes/UpImport/EmployeeSync.php`

---

### 6. Unknown Department Warning ✓
**Issue**: Missing departments were silently ignored, making diagnosis difficult.

**Fix**:
- When department code not found in `DepartmentMap`, log WARN with:
  - Log level: `WARN`
  - Message: `Unknown department: TabNum: <tab> | IndexZP: <code>`
  - No personal data (only tab number and department code)
- Logs to journal only (not counted in report errors)

**Files changed**:
- `php_interface/include/classes/UpImport/DepartmentMap.php`
- `php_interface/include/classes/UpImport/EmployeeSync.php`

---

### 7. Empty FIO Error Code ✓
**Issue**: Empty FIO was logged as `empty_tab`, making error classification unclear.

**Fix**:
- Empty FIO now gets its own error code: `empty_fio`
- Parser already returned `null` for empty FIO
- Importer now distinguishes between empty tab and empty FIO

**Files changed**:
- `php_interface/include/classes/UpImport/Importer.php`
- `php_interface/include/classes/UpImport/Journal.php` (error reasons already present)

---

### 8. Documentation Updates ✓
**Issue**: Cron paths in docs referenced `/home/bitrix/www/tools/` instead of `local/tools/`.

**Fix**:
- Updated `README.md` with correct cron path and agent information
- Updated `tests/fixtures/up_import/README.md` with correct tool paths
- Added alternative cron invocation for UP import

**Files changed**:
- `README.md`
- `tests/fixtures/up_import/README.md`

---

### 9. Birthday Field ✓
**Issue**: Code used `UF_PERSONAL_BIRTHDAY` (custom field) instead of standard `PERSONAL_BIRTHDAY`.

**Decision**: Switch to `PERSONAL_BIRTHDAY` (standard Bitrix field).

**Rationale**:
- Birthday module (`Belveb\Birthday\Birthdays`, `Belveb\Birthday\Congratulations`) uses `PERSONAL_BIRTHDAY`
- Consistent with rest of codebase
- Standard Bitrix field, no migration needed

**Files changed**:
- `php_interface/include/classes/UpImport/EmployeeSync.php`

---

## Testing

### Unit Tests
All existing PHPUnit tests pass:
```bash
php tests/unit/UpImportTest.php
```

### Manual Testing Checklist
- [ ] DOCUMENT_ROOT resolves correctly to site root
- [ ] Lock prevents concurrent runs
- [ ] Manual deactivation flag prevents reactivation
- [ ] Fresh files (< 10s old) are skipped by inbox import
- [ ] Dismissals increment `deactivated` counter
- [ ] Unknown departments log WARN with tab + IndexZP
- [ ] Empty FIO logs as `empty_fio` error code
- [ ] Birthday goes to `PERSONAL_BIRTHDAY`

### Fixtures
Test data available in `tests/fixtures/up_import/` (not to be loaded on shared dev).

---

## Migration Steps

For production deployment:

1. Deploy code
2. Run user field migration:
   ```bash
   php local/tools/up_import_install_manual_deactivated.php --local
   ```
3. Manually mark any users who should NOT be reactivated:
   - Open user profile in admin
   - Check "UF_UP_MANUAL_DEACTIVATED"
   - Save

No other migrations needed (birthday field switch is transparent).

---

## Breaking Changes

None. All changes are backward-compatible.

## Rollback Plan

Revert merge + redeploy previous version. The `UF_UP_MANUAL_DEACTIVATED` field can remain (unused if code is reverted).
