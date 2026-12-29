# Future modules

Extend the existing schema rather than creating duplicate student, course, or enrollment tables.

| Module | Already available | Remaining work |
|---|---|---|
| Student records | `users` with `user_type = 'user'`, `student_profiles`, `user_scopes` | Build academic record views and workflows. Add a `programmes` table only if programmes need their own managed catalogue. |
| Courses and enrollment | `courses`, `lecturer_courses`, `course_enrollments` | Build enrollment workflows, validation, and student/lecturer views using these tables. |
| Assignments | Existing courses and course assignments | Add assignment and submission tables, then build submission and grading workflows. |
| Exams and timetable | Existing courses and organizational assignments | Add exam and timetable tables with validated course and room relationships. |
| Attendance | Existing student/course enrollment relationship | Add attendance records linked to enrollments; choose the key/FK design when implementing the module. |
| Events | Not yet available | Add event records and public or role-based calendar views. |
| Recently updated pages | `pages` content exists | Add and maintain an `updated_at` column if the UI needs to display page update dates. |

Add any required schema changes to the canonical `database.sql` file and preserve existing records during upgrades.
