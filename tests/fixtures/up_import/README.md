# UP 2008 Import Test Fixtures

Synthetic test data files for the UP 2008 employee and absence import feature. These are copies of files from the uploaded test data package. Tab numbers are in the 90001-90030 range to avoid conflicts with real employee data.

## Files

- **ZP_Full.csv** - Full employee snapshot (29 rows, Image=A)
- **ZP26112718.csv** - Increment #1 with changes (5 rows, various Image codes)
- **ZP26112809.csv** - Increment #2 with new employee (1 row)
- **ZP_ALL.csv** - All absences (10 rows)
- **ZP_CHIEF.csv** - Chief absences subset (3 rows)

All files are in Windows-1251 (cp1251) encoding with CRLF line endings, semicolon delimiters, and trailing semicolons.

## Usage

Run dry-run import on these fixtures:

```bash
php local/tools/up_import.php --local --dry-run --inbox=local/tests/fixtures/up_import
```

For single file testing:

```bash
php local/tools/up_import.php --local --dry-run --file=local/tests/fixtures/up_import/ZP_Full.csv
```

## Test Scenarios (from README.md in test data)

Key test cases covered by these fixtures:

1. **New employee** (90009, 90027) - Create with groups and department
2. **Job title change** (90005) - Image=D in increment
3. **Department transfer** (90015) - Image=C in increment
4. **Already dismissed** (90010) - DTEOUT in past
5. **Future dismissal** (90029) - DTEOUT in future, stays active
6. **Dismissal by increment** (90016) - Image=Y
7. **Empty contacts** (90011) - User created, no phones/email imported
8. **Phones ignored** (90012) - UP phones never imported
9. **Email not imported** (90021) - EMAIL field not written
10. **Unknown department** (90013) - User created, dept empty, error logged
11. **Duplicate tab** (90014) - First processed, second skipped
12. **Empty tab** (Бестабельный) - Row skipped
13. **5-digit dates** (90019) - 50126 → 05.01.2026
14. **Boss by CAT=1** (90001, 90002, 90003, 90017, 90022) - Get 'boss' group
15. **Off-staff** (90008) - PrizMather=Д/О
16. **Idempotency** - Re-run doesn't duplicate/change unchanged data
17. **Absences with substitute** (90001 → 90002, 90022)
18. **Absences without substitute** (90023, 90024, 90025, 90026)
19. **Unknown tab in absence** (90999) - Skipped with 'user' reason
20. **Invalid dates in absence** (90007) - End before start, skipped
21. **Type mapping** - Отпуск→vacation, Командировка→trip, etc.

**Do not load these fixtures into the shared dev server** - they are for isolated testing only.
