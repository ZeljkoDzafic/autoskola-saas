-- AutoSkola SaaS — PostgreSQL DDL snapshot (sinhronizovano sa migracijama)
-- Sekcija 01: Ekstenze i tipovi
CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS btree_gist;
CREATE EXTENSION IF NOT EXISTS citext;

-- Sekcija 02: Identitet i tenancy
CREATE TABLE users (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  email citext UNIQUE,
  phone text,
  password_hash text,
  locale varchar(10) NOT NULL DEFAULT 'bs',
  mfa_required boolean NOT NULL DEFAULT false,
  is_platform_admin boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE organizations (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  legal_name text NOT NULL,
  public_name text NOT NULL,
  country_code char(2) NOT NULL,
  subdivision_code text,
  status text NOT NULL DEFAULT 'pending',
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE organization_memberships (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  user_id uuid NOT NULL REFERENCES users(id),
  role text NOT NULL,
  permissions jsonb NOT NULL DEFAULT '[]',
  active_from date NOT NULL DEFAULT CURRENT_DATE,
  active_until date,
  UNIQUE (organization_id, user_id, role)
);

-- Sekcija 03: Lokacije
CREATE TABLE locations (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  name text NOT NULL,
  timezone text NOT NULL DEFAULT 'Europe/Sarajevo',
  address jsonb NOT NULL DEFAULT '{}',
  active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now()
);

-- Sekcija 04: Instruktori
CREATE TABLE instructors (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  user_id uuid UNIQUE REFERENCES users(id),
  location_id uuid REFERENCES locations(id),
  display_name text NOT NULL,
  status text NOT NULL DEFAULT 'active'
    CHECK (status IN ('active','inactive','suspended')),
  license_number text,
  created_at timestamptz NOT NULL DEFAULT now()
);

-- Sekcija 05: Vozila
CREATE TABLE vehicles (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  location_id uuid NOT NULL REFERENCES locations(id),
  license_plate text NOT NULL,
  make text NOT NULL,
  model text NOT NULL,
  category text NOT NULL,
  status text NOT NULL DEFAULT 'active'
    CHECK (status IN ('active','maintenance','retired')),
  has_dual_controls boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now()
);

-- Sekcija 06: Polaznici
CREATE TABLE students (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  user_id uuid UNIQUE REFERENCES users(id),
  first_name text NOT NULL,
  last_name text NOT NULL,
  email citext,
  phone text,
  jmbg text,
  date_of_birth timestamptz,
  medical_certificate_path text,
  locale text NOT NULL DEFAULT 'bs',
  created_at timestamptz NOT NULL DEFAULT now()
);

-- Sekcija 07: Upisi
CREATE TABLE enrollments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id),
  category text NOT NULL,
  status text NOT NULL DEFAULT 'active',
  enrolled_on timestamptz NOT NULL DEFAULT now(),
  created_at timestamptz NOT NULL DEFAULT now()
);

-- Sekcija 08: Lekcije vožnje
CREATE TABLE lessons (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  enrollment_id uuid NOT NULL REFERENCES enrollments(id),
  instructor_id uuid NOT NULL REFERENCES instructors(id),
  vehicle_id uuid NOT NULL REFERENCES vehicles(id),
  lesson_status text NOT NULL DEFAULT 'scheduled'
    CHECK (lesson_status IN ('scheduled','in_progress','completed','cancelled','no_show')),
  starts_at timestamptz NOT NULL,
  ends_at timestamptz NOT NULL,
  notes text,
  created_at timestamptz NOT NULL DEFAULT now(),
  CHECK (starts_at < ends_at)
);

-- Sekcija 09: Ispiti / testovi za polaganje
CREATE TABLE exams (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  enrollment_id uuid NOT NULL REFERENCES enrollments(id),
  student_id uuid NOT NULL REFERENCES students(id),
  exam_type text NOT NULL
    CHECK (exam_type IN ('theory','practical')),
  exam_status text NOT NULL DEFAULT 'scheduled'
    CHECK (exam_status IN ('scheduled','passed','failed','cancelled','no_show')),
  instructor_id uuid REFERENCES instructors(id),
  vehicle_id uuid REFERENCES vehicles(id),
  scheduled_at timestamptz NOT NULL,
  taken_at timestamptz,
  score integer,
  max_score integer,
  result_notes text,
  certificate_issued boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);

-- Sekcija 10: Racuni i uplate
CREATE TABLE invoices (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id),
  invoice_number text NOT NULL,
  invoice_status text NOT NULL DEFAULT 'draft'
    CHECK (invoice_status IN ('draft','issued','paid','overdue','cancelled')),
  issued_on timestamptz NOT NULL DEFAULT now(),
  due_on timestamptz,
  amount numeric(12,2) NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE payments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  invoice_id uuid NOT NULL REFERENCES invoices(id),
  payment_status text NOT NULL DEFAULT 'pending'
    CHECK (payment_status IN ('pending','paid','failed','refunded')),
  amount numeric(12,2) NOT NULL DEFAULT 0,
  paid_on timestamptz NOT NULL DEFAULT now(),
  reference text,
  created_at timestamptz NOT NULL DEFAULT now()
);

-- Sekcija 11: Audit log (append-only)
CREATE TABLE access_audit_logs (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  actor_user_id uuid REFERENCES users(id),
  acting_organization_id uuid REFERENCES organizations(id),
  action text NOT NULL,
  resource_type text NOT NULL,
  resource_id uuid,
  result text NOT NULL DEFAULT 'ok',
  context jsonb NOT NULL DEFAULT '{}',
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_access_audit_logs_org_created
  ON access_audit_logs (acting_organization_id, created_at);
CREATE INDEX idx_access_audit_logs_action
  ON access_audit_logs (action);

-- Sekcija 12: Indeksi
CREATE INDEX idx_locations_org ON locations(organization_id);
CREATE INDEX idx_instructors_org ON instructors(organization_id);
CREATE INDEX idx_instructors_location ON instructors(location_id);
CREATE INDEX idx_vehicles_org ON vehicles(organization_id);
CREATE INDEX idx_vehicles_location ON vehicles(location_id);
CREATE INDEX idx_students_org ON students(organization_id);
CREATE INDEX idx_enrollments_org ON enrollments(organization_id);
CREATE INDEX idx_enrollments_student ON enrollments(student_id);
CREATE INDEX idx_lessons_org ON lessons(organization_id);
CREATE INDEX idx_lessons_enrollment ON lessons(enrollment_id);
CREATE INDEX idx_lessons_instructor ON lessons(instructor_id);
CREATE INDEX idx_lessons_vehicle ON lessons(vehicle_id);
CREATE INDEX idx_exams_org ON exams(organization_id);
CREATE INDEX idx_exams_enrollment ON exams(enrollment_id);
CREATE INDEX idx_exams_student ON exams(student_id);
CREATE INDEX idx_exams_instructor ON exams(instructor_id);
CREATE INDEX idx_exams_vehicle ON exams(vehicle_id);
CREATE INDEX idx_invoices_org ON invoices(organization_id);
CREATE INDEX idx_invoices_student ON invoices(student_id);
CREATE INDEX idx_payments_org ON payments(organization_id);
CREATE INDEX idx_payments_invoice ON payments(invoice_id);

-- Sekcija 13: Row Level Security
ALTER TABLE locations ENABLE ROW LEVEL SECURITY;
CREATE POLICY locations_tenant_isolation ON locations
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE instructors ENABLE ROW LEVEL SECURITY;
CREATE POLICY instructors_tenant_isolation ON instructors
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE vehicles ENABLE ROW LEVEL SECURITY;
CREATE POLICY vehicles_tenant_isolation ON vehicles
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE students ENABLE ROW LEVEL SECURITY;
CREATE POLICY students_tenant_isolation ON students
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE enrollments ENABLE ROW LEVEL SECURITY;
CREATE POLICY enrollments_tenant_isolation ON enrollments
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE lessons ENABLE ROW LEVEL SECURITY;
CREATE POLICY lessons_tenant_isolation ON lessons
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE exams ENABLE ROW LEVEL SECURITY;
CREATE POLICY exams_tenant_isolation ON exams
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE invoices ENABLE ROW LEVEL SECURITY;
CREATE POLICY invoices_tenant_isolation ON invoices
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

ALTER TABLE payments ENABLE ROW LEVEL SECURITY;
CREATE POLICY payments_tenant_isolation ON payments
  FOR ALL TO PUBLIC
  USING (current_setting('autoskola.organization_id', true)::uuid = organization_id)
  WITH CHECK (current_setting('autoskola.organization_id', true)::uuid = organization_id);

-- Sekcija 15: Simulator vožnje
CREATE TABLE simulators (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  name text NOT NULL,
  location_id uuid REFERENCES locations(id),
  status text NOT NULL DEFAULT 'active'
    CHECK (status IN ('active','maintenance','unavailable')),
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_simulators_org ON simulators(organization_id);
CREATE INDEX idx_simulators_status ON simulators(status);

-- Sekcija 16: Simulator rezervacije
CREATE TABLE simulator_bookings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id),
  simulator_id uuid NOT NULL REFERENCES simulators(id),
  starts_at timestamptz NOT NULL,
  ends_at timestamptz NOT NULL,
  status text NOT NULL DEFAULT 'scheduled'
    CHECK (status IN ('scheduled','completed','cancelled','no_show')),
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_simulator_bookings_org ON simulator_bookings(organization_id);
CREATE INDEX idx_simulator_bookings_student ON simulator_bookings(student_id);
CREATE INDEX idx_simulator_bookings_simulator ON simulator_bookings(simulator_id);
CREATE INDEX idx_simulator_bookings_status ON simulator_bookings(status);

-- Sekcija 17: Teorijska nastava
CREATE TABLE theory_classes (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  instructor_id uuid NOT NULL REFERENCES instructors(id),
  location_id uuid NOT NULL REFERENCES locations(id),
  title text NOT NULL,
  category text NOT NULL,
  starts_at timestamptz NOT NULL,
  ends_at timestamptz NOT NULL,
  capacity integer NOT NULL DEFAULT 20,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_theory_classes_org ON theory_classes(organization_id);
CREATE INDEX idx_theory_classes_instructor ON theory_classes(instructor_id);
CREATE INDEX idx_theory_classes_starts ON theory_classes(starts_at);

-- Sekcija 18: Teorija prisustvo
CREATE TABLE theory_class_attendees (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  theory_class_id uuid NOT NULL REFERENCES theory_classes(id),
  student_id uuid NOT NULL REFERENCES students(id),
  attended boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (theory_class_id, student_id)
);

CREATE INDEX idx_theory_class_attendees_class ON theory_class_attendees(theory_class_id);
CREATE INDEX idx_theory_class_attendees_student ON theory_class_attendees(student_id);

-- Sekcija 19: Banke pitanja
CREATE TABLE question_banks (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  name text NOT NULL,
  category text NOT NULL,
  description text,
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_question_banks_org ON question_banks(organization_id);
CREATE INDEX idx_question_banks_category ON question_banks(category);
CREATE INDEX idx_question_banks_active ON question_banks(is_active);

-- Sekcija 20: Pitanja
CREATE TABLE questions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  question_bank_id uuid NOT NULL REFERENCES question_banks(id),
  category text NOT NULL,
  area text NOT NULL,
  question_text text NOT NULL,
  correct_answer text NOT NULL,
  explanation text,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_questions_org ON questions(organization_id);
CREATE INDEX idx_questions_bank ON questions(question_bank_id);
CREATE INDEX idx_questions_category ON questions(category);
CREATE INDEX idx_questions_area ON questions(area);

-- Sekcija 21: Opcije odgovora
CREATE TABLE question_options (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  question_id uuid NOT NULL REFERENCES questions(id) ON DELETE CASCADE,
  option_text text NOT NULL,
  is_correct boolean NOT NULL DEFAULT false,
  sort_order integer NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_question_options_question ON question_options(question_id);
CREATE INDEX idx_question_options_correct ON question_options(is_correct);

-- Sekcija 22: Test pokusaji
CREATE TABLE test_attempts (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id),
  question_bank_id uuid NOT NULL REFERENCES question_banks(id),
  status text NOT NULL DEFAULT 'in_progress'
    CHECK (status IN ('in_progress','completed','abandoned')),
  score integer,
  max_score integer,
  started_at timestamptz NOT NULL DEFAULT now(),
  finished_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_test_attempts_org ON test_attempts(organization_id);
CREATE INDEX idx_test_attempts_student ON test_attempts(student_id);
CREATE INDEX idx_test_attempts_bank ON test_attempts(question_bank_id);
CREATE INDEX idx_test_attempts_status ON test_attempts(status);

-- Sekcija 23: Test odgovori
CREATE TABLE test_answers (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  test_attempt_id uuid NOT NULL REFERENCES test_attempts(id) ON DELETE CASCADE,
  question_id uuid NOT NULL REFERENCES questions(id),
  option_id uuid REFERENCES question_options(id),
  is_correct boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX idx_test_answers_attempt ON test_answers(test_attempt_id);
CREATE INDEX idx_test_answers_question ON test_answers(question_id);
CREATE INDEX idx_test_answers_correct ON test_answers(is_correct);

-- Sekcija 24: Polaznik progres
CREATE TABLE student_progress (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id),
  category text NOT NULL,
  lessons_completed integer NOT NULL DEFAULT 0,
  theory_hours integer NOT NULL DEFAULT 0,
  simulator_hours integer NOT NULL DEFAULT 0,
  tests_passed integer NOT NULL DEFAULT 0,
  tests_failed integer NOT NULL DEFAULT 0,
  last_activity_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (student_id, category)
);

CREATE INDEX idx_student_progress_org ON student_progress(organization_id);
CREATE INDEX idx_student_progress_student ON student_progress(student_id);
CREATE INDEX idx_student_progress_category ON student_progress(category);
