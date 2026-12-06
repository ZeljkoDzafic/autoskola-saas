# Data model — AutoSkola SaaS

## Entiteti i vlasništvo

Sve tabele osim globalnih (`users`, `personal_access_tokens`) imaju `organization_id uuid NOT NULL REFERENCES organizations(id)` i pripadaju jednom tenantu.

### Globalne tabele (bez organization_id)

| Tabela | Ključne kolone | Napomena |
|--------|---------------|----------|
| `users` | id, email (citext unique), phone, password_hash, locale, mfa_required, is_platform_admin, created_at | Jedan identitet može imati članstva u više autoskola |
| `personal_access_tokens` | id, tokenable (morph), name, token, abilities, expires_at | Sanctum tokeni za Flutter/web API |

### Tenant tabele (organization_id)

| Tabela | Ključne kolone | Vlasnik |
|--------|---------------|---------|
| `organizations` | id, legal_name, public_name, country_code, subdivision_code, status, has_simulator, created_at | Platform |
| `organization_memberships` | id, organization_id, user_id, role, permissions (jsonb), active_from, active_until | Platform / škola |
| `locations` | id, organization_id, name, timezone, address (jsonb), active, created_at | Škola |
| `instructors` | id, organization_id, user_id (unique), location_id, display_name, status, license_number, created_at | Škola |
| `vehicles` | id, organization_id, location_id, license_plate, make, model, category, status, has_dual_controls, created_at | Škola |
| `students` | id, organization_id, user_id (unique), first_name, last_name, email (citext), phone, jmbg, date_of_birth, medical_certificate_path, locale, created_at | Škola |
| `simulators` | id, organization_id, name, location_id, status, created_at | Škola |
| `simulator_bookings` | id, organization_id, student_id, simulator_id, starts_at, ends_at, status, created_at | Škola |
| `theory_classes` | id, organization_id, instructor_id, location_id, title, category, starts_at, ends_at, capacity, created_at | Škola |
| `theory_class_attendees` | id, organization_id, theory_class_id, student_id, attended, created_at | Škola |
| `question_banks` | id, organization_id, name, category, description, is_active, created_at | Škola |
| `questions` | id, organization_id, question_bank_id, category, area, question_text, correct_answer, explanation, created_at | Škola |
| `question_options` | id, question_id, option_text, is_correct, sort_order, created_at | Škola |
| `test_attempts` | id, organization_id, student_id, question_bank_id, status, score, max_score, started_at, finished_at, created_at | Škola |
| `test_answers` | id, organization_id, test_attempt_id, question_id, option_id, is_correct, created_at | Škola |
| `student_progress` | id, organization_id, student_id, category, lessons_completed, theory_hours, simulator_hours, tests_passed, tests_failed, last_activity_at, created_at, updated_at | Škola |
| `enrollments` | id, organization_id, student_id, category, status, enrolled_on, created_at | Škola |
| `lessons` | id, organization_id, enrollment_id, instructor_id, vehicle_id, lesson_status, starts_at, ends_at, notes, created_at | Škola |
| `exams` | id, organization_id, enrollment_id, student_id, exam_type, exam_status, instructor_id, vehicle_id, scheduled_at, taken_at, score, max_score, result_notes, certificate_issued, created_at | Škola |
| `invoices` | id, organization_id, student_id, invoice_number, invoice_status, issued_on, due_on, amount, created_at | Škola |
| `payments` | id, organization_id, invoice_id, payment_status, amount, paid_on, reference, created_at | Škola |
| `access_audit_logs` | id, actor_user_id, acting_organization_id, action, resource_type, resource_id, result, context (jsonb), created_at | Platform (append-only) |

## Relacije

- Organization 1:N Locations, Instructors, Vehicles, Students, Simulators, TheoryClasses, QuestionBanks, Enrollments, Lessons, Exams, SimulatorBookings, TheoryClassAttendees, TestAttempts, StudentProgress, Invoices, Payments, Memberships
- Student 1:N Enrollments, Lessons (kroz enrollment), Exams, SimulatorBookings, TheoryClassAttendees, TestAttempts, StudentProgress, Invoices
- Enrollment 1:N Lessons, Exams
- Instructor 1:N Lessons, Exams, TheoryClasses
- Vehicle 1:N Lessons, Exams
- Simulator 1:N SimulatorBookings
- TheoryClass 1:N TheoryClassAttendees
- QuestionBank 1:N Questions
- Question 1:N QuestionOptions, TestAttempts
- TestAttempt 1:N TestAnswers
- Invoice 1:N Payments
- User 1:0..1 Instructor, 1:N Memberships, AccessAuditLogs

## RLS politike

Na svim tenant-tabelama: `USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)` i `WITH CHECK` isto.

## Indeksi

Indeksi na `organization_id` za svaku tenant tabelu, plus stranovi ključevi (`student_id`, `enrollment_id`, `instructor_id`, `vehicle_id`, `invoice_id`, `simulator_id`, `theory_class_id`, `question_bank_id`, `question_id`, `test_attempt_id`).
