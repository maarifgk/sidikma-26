# REC-11 employee functional migration fixture

- Recovery Task ID: REC-11
- Root Cause ID: RCA-003, RCA-009
- Defect ID: REC11-DEF-003 (testing boundary)

This fixture contains only the migrations required by the non-attendance
employee account flow through the employee education/decree fields. It is a
disposable test fixture, not a production schema. Attendance, presensi, SK,
payment, and later migrations are intentionally absent. The original
`database/migrations` directory is unchanged.
