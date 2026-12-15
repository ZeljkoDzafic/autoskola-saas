-- Vozačka — PostgreSQL DDL snapshot (sinhronizovano sa migracijama)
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
  registration_expiry date NOT NULL,
  last_service_date timestamptz,
  next_service_date timestamptz,
  fuel_capacity numeric(10,2) NOT NULL DEFAULT 0,
  current_fuel numeric(10,2) NOT NULL DEFAULT 0,
  service_cost numeric(12,2) NOT NULL DEFAULT 0,
  fuel_cost numeric(12,2) NOT NULL DEFAULT 0,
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

CREATE FUNCTION block_audit_mutation()
RETURNS trigger
LANGUAGE plpgsql
AS $$
BEGIN
  RAISE EXCEPTION 'access_audit_logs je append-only: UPDATE/DELETE nije dozvoljen';
END;
$$;

CREATE TRIGGER block_audit_update_trigger
  BEFORE UPDATE OR DELETE ON access_audit_logs
  FOR EACH ROW
  EXECUTE FUNCTION block_audit_mutation();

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

-- Sekcija 25: Podaci Practice OS-a
ALTER TABLE instructors
  ADD COLUMN email varchar(255),
  ADD COLUMN phone varchar(50),
  ADD COLUMN license_expires_on date,
  ADD COLUMN hired_on date,
  ADD COLUMN notes text;

ALTER TABLE invoices
  ADD COLUMN currency char(3),
  ADD COLUMN description text,
  ADD COLUMN notes text;

ALTER TABLE lessons
  ADD COLUMN attendance_status varchar(20) NOT NULL DEFAULT 'pending'
    CONSTRAINT lessons_attendance_status_check CHECK (attendance_status IN ('pending', 'present', 'absent', 'excused')),
  ADD COLUMN attendance_recorded_at timestamptz,
  ADD COLUMN attendance_recorded_by uuid REFERENCES users(id) ON DELETE SET NULL;

-- Sekcija 26: Prisustvo na teorijskoj nastavi
ALTER TABLE theory_class_attendees
  ADD COLUMN attendance_status varchar(20) NOT NULL DEFAULT 'pending'
    CONSTRAINT theory_attendance_status_check CHECK (attendance_status IN ('pending', 'present', 'absent', 'excused'));

ALTER TABLE theory_classes ENABLE ROW LEVEL SECURITY;
CREATE POLICY theory_classes_tenant_isolation ON theory_classes
  USING (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)
  WITH CHECK (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id);

ALTER TABLE theory_class_attendees ENABLE ROW LEVEL SECURITY;
CREATE POLICY theory_class_attendees_tenant_isolation ON theory_class_attendees
  USING (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)
  WITH CHECK (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id);

-- Sekcija 27: Izolacija i verzije probnih testova
ALTER TABLE questions ADD CONSTRAINT questions_org_id_unique UNIQUE (organization_id, id);
ALTER TABLE question_options ADD COLUMN organization_id uuid NOT NULL;
ALTER TABLE question_options ADD CONSTRAINT question_options_org_question_fk
  FOREIGN KEY (organization_id, question_id) REFERENCES questions (organization_id, id) ON DELETE CASCADE;
ALTER TABLE test_attempts ADD COLUMN question_snapshot jsonb;

DO $$
DECLARE table_name text;
BEGIN
  FOREACH table_name IN ARRAY ARRAY['question_banks', 'questions', 'question_options', 'test_attempts', 'test_answers']
  LOOP
    EXECUTE format('ALTER TABLE %I ENABLE ROW LEVEL SECURITY', table_name);
    EXECUTE format(
      'CREATE POLICY %I ON %I USING (NULLIF(current_setting(''autoskola.organization_id'', true), '''')::uuid = organization_id) WITH CHECK (NULLIF(current_setting(''autoskola.organization_id'', true), '''')::uuid = organization_id)',
      table_name || '_tenant_isolation', table_name
    );
  END LOOP;
END $$;

-- Sekcija 28: Uslovi pretplate autoškole
ALTER TABLE organizations
  ADD COLUMN subscription_plan varchar(100),
  ADD COLUMN subscription_status varchar(20) NOT NULL DEFAULT 'unconfigured',
  ADD COLUMN subscription_amount numeric(10,2),
  ADD COLUMN subscription_currency char(3),
  ADD COLUMN subscription_period_ends_on date,
  ADD CONSTRAINT organizations_subscription_status_check
    CHECK (subscription_status IN ('unconfigured', 'trial', 'active', 'past_due', 'cancelled')),
  ADD CONSTRAINT organizations_subscription_price_check CHECK (
    (subscription_amount IS NULL AND subscription_currency IS NULL)
    OR (subscription_amount IS NOT NULL AND subscription_amount >= 0 AND subscription_currency IS NOT NULL AND subscription_currency IN ('BAM', 'RSD', 'EUR', 'MKD'))
  );

-- Sekcija 29: Zahtjevi za termin vožnje
ALTER TABLE enrollments ADD CONSTRAINT enrollments_org_id_unique UNIQUE (organization_id, id);
ALTER TABLE lessons ADD CONSTRAINT lessons_org_id_unique UNIQUE (organization_id, id);

CREATE TABLE lesson_requests (
  id uuid PRIMARY KEY,
  organization_id uuid NOT NULL REFERENCES organizations(id),
  enrollment_id uuid NOT NULL,
  student_id uuid NOT NULL REFERENCES students(id),
  lesson_id uuid UNIQUE,
  starts_at timestamptz NOT NULL,
  ends_at timestamptz NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'pending',
  reviewed_at timestamptz,
  reviewed_by uuid REFERENCES users(id) ON DELETE SET NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  FOREIGN KEY (organization_id, enrollment_id) REFERENCES enrollments(organization_id, id),
  FOREIGN KEY (organization_id, lesson_id) REFERENCES lessons(organization_id, id),
  CONSTRAINT lesson_requests_status_check CHECK (
    status IN ('pending', 'approved', 'rejected') AND (status = 'approved') = (lesson_id IS NOT NULL) AND ends_at > starts_at
  )
);
CREATE INDEX lesson_requests_organization_id_status_created_at_index ON lesson_requests (organization_id, status, created_at);
CREATE UNIQUE INDEX lesson_requests_pending_unique ON lesson_requests (organization_id, enrollment_id, starts_at) WHERE status = 'pending';
ALTER TABLE lesson_requests ENABLE ROW LEVEL SECURITY;
CREATE POLICY lesson_requests_tenant_isolation ON lesson_requests
  USING (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id)
  WITH CHECK (NULLIF(current_setting('autoskola.organization_id', true), '')::uuid = organization_id);

-- Sekcija 31: Oznaka dostave podsjetnika
ALTER TABLE lessons ADD COLUMN reminder_sent_for timestamptz;
CREATE INDEX idx_lessons_reminder_window ON lessons(organization_id, lesson_status, starts_at);

-- Sekcija 32: Sanctum tokeni za UUID korisnike
CREATE TABLE personal_access_tokens (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  tokenable_type varchar(255) NOT NULL,
  tokenable_id varchar(64) NOT NULL,
  name varchar(255) NOT NULL,
  token varchar(64) NOT NULL UNIQUE,
  abilities text,
  last_used_at timestamptz,
  expires_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz
);
CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index ON personal_access_tokens(tokenable_type, tokenable_id);

-- Sekcija 33: Operacije platforme
ALTER TABLE organization_memberships ADD COLUMN marketing_opt_in boolean NOT NULL DEFAULT false;

CREATE TABLE platform_announcements (
  id uuid PRIMARY KEY,
  organization_id uuid NOT NULL REFERENCES organizations(id),
  kind varchar(16) NOT NULL CHECK (kind IN ('service', 'promotion')),
  title varchar(120) NOT NULL,
  body text NOT NULL,
  published_at timestamptz NOT NULL,
  expires_at timestamptz,
  withdrawn_at timestamptz
);
CREATE INDEX platform_announcements_organization_id_published_at_index ON platform_announcements(organization_id, published_at);

CREATE TABLE simulator_licenses (
  id uuid PRIMARY KEY,
  organization_id uuid NOT NULL REFERENCES organizations(id),
  label varchar(100) NOT NULL,
  secret_hash char(64) NOT NULL,
  installation_id uuid,
  client_version varchar(40),
  issued_at timestamptz NOT NULL,
  expires_at timestamptz NOT NULL CHECK (expires_at > issued_at),
  revoked_at timestamptz,
  last_checked_at timestamptz
);
CREATE INDEX simulator_licenses_organization_id_issued_at_index ON simulator_licenses(organization_id, issued_at);

DO $$
DECLARE name text;
BEGIN
  FOREACH name IN ARRAY ARRAY['platform_announcements', 'simulator_licenses'] LOOP
    EXECUTE format('ALTER TABLE %I ENABLE ROW LEVEL SECURITY', name);
    EXECUTE format('ALTER TABLE %I FORCE ROW LEVEL SECURITY', name);
    EXECUTE format('CREATE POLICY %I ON %I USING (current_setting(''autoskola.platform_operations'', true) = ''enabled'' OR organization_id = NULLIF(current_setting(''autoskola.organization_id'', true), '''')::uuid) WITH CHECK (current_setting(''autoskola.platform_operations'', true) = ''enabled'' OR organization_id = NULLIF(current_setting(''autoskola.organization_id'', true), '''')::uuid)', name || '_scope', name);
  END LOOP;
END $$;

-- Sekcija 34: Dijagnostika provjere licence
ALTER TABLE simulator_licenses ADD COLUMN last_denied_at timestamptz, ADD COLUMN last_denial_code varchar(24);

-- Sekcija 35: Paket praktične obuke
ALTER TABLE enrollments ADD COLUMN training_minutes integer
  CONSTRAINT enrollments_training_minutes_check CHECK (training_minutes >= 0);

-- Sekcija 36: Zadaci teorijske nastave
ALTER TABLE theory_classes ADD CONSTRAINT theory_classes_org_id_unique UNIQUE (organization_id, id);

CREATE TABLE training_assignments (
  id uuid PRIMARY KEY,
  organization_id uuid NOT NULL REFERENCES organizations(id),
  theory_class_id uuid NOT NULL,
  title varchar(140) NOT NULL,
  instructions text NOT NULL,
  material_url text,
  due_at timestamptz,
  published boolean NOT NULL DEFAULT false,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, id),
  FOREIGN KEY (organization_id, theory_class_id) REFERENCES theory_classes (organization_id, id)
);
CREATE INDEX training_assignments_organization_id_theory_class_id_index ON training_assignments (organization_id, theory_class_id);

CREATE TABLE training_submissions (
  id uuid PRIMARY KEY,
  organization_id uuid NOT NULL REFERENCES organizations(id),
  assignment_id uuid NOT NULL,
  student_id uuid NOT NULL REFERENCES students(id),
  submitted_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, assignment_id, student_id),
  FOREIGN KEY (organization_id, assignment_id) REFERENCES training_assignments (organization_id, id)
);

DO $$
DECLARE name text;
BEGIN
  FOREACH name IN ARRAY ARRAY['training_assignments', 'training_submissions'] LOOP
    EXECUTE format('ALTER TABLE %I ENABLE ROW LEVEL SECURITY', name);
    EXECUTE format('ALTER TABLE %I FORCE ROW LEVEL SECURITY', name);
    EXECUTE format('CREATE POLICY %I ON %I USING (organization_id = NULLIF(current_setting(''autoskola.organization_id'', true), '''')::uuid) WITH CHECK (organization_id = NULLIF(current_setting(''autoskola.organization_id'', true), '''')::uuid)', name || '_scope', name);
  END LOOP;
END $$;

-- Sekcija 37: Potvrde čitanja obavijesti
ALTER TABLE platform_announcements ADD CONSTRAINT platform_announcements_org_id_unique UNIQUE (organization_id, id);
CREATE TABLE announcement_reads (
  organization_id uuid NOT NULL REFERENCES organizations(id),
  announcement_id uuid NOT NULL,
  user_id uuid NOT NULL REFERENCES users(id),
  read_at timestamptz NOT NULL DEFAULT now(),
  PRIMARY KEY (organization_id, announcement_id, user_id),
  FOREIGN KEY (organization_id, announcement_id) REFERENCES platform_announcements (organization_id, id) ON DELETE CASCADE
);
ALTER TABLE announcement_reads ENABLE ROW LEVEL SECURITY;
ALTER TABLE announcement_reads FORCE ROW LEVEL SECURITY;
CREATE POLICY announcement_reads_scope ON announcement_reads
  USING (current_setting('autoskola.platform_operations', true) = 'enabled'
    OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Sekcija 38: Pozivi prvom vlasniku
CREATE TABLE school_owner_invites (
  id uuid PRIMARY KEY,
  organization_id uuid NOT NULL UNIQUE REFERENCES organizations(id),
  email varchar(255) NOT NULL,
  secret_hash char(64) NOT NULL,
  expires_at timestamptz NOT NULL,
  accepted_at timestamptz
);
ALTER TABLE school_owner_invites ENABLE ROW LEVEL SECURITY;
ALTER TABLE school_owner_invites FORCE ROW LEVEL SECURITY;
CREATE POLICY school_owner_invites_scope ON school_owner_invites
  USING (current_setting('autoskola.platform_operations', true) = 'enabled'
    OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (current_setting('autoskola.platform_operations', true) = 'enabled'
    OR organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Sekcija 39: RLS na preostalim tenant tabelama
ALTER TABLE simulators ENABLE ROW LEVEL SECURITY;
CREATE POLICY simulators_tenant_isolation ON simulators
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE simulator_bookings ENABLE ROW LEVEL SECURITY;
CREATE POLICY simulator_bookings_tenant_isolation ON simulator_bookings
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE student_progress ENABLE ROW LEVEL SECURITY;
CREATE POLICY student_progress_tenant_isolation ON student_progress
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Sekcija 40: Dvostepena prijava osoblja (kod na e-mail)
ALTER TABLE users ADD COLUMN has_email_authentication boolean NOT NULL DEFAULT false;

-- Sekcija 41: Fiskalni trag na fakturi
ALTER TABLE invoices
  ADD COLUMN fiscal_receipt_number text,
  ADD COLUMN fiscal_jurisdiction text CHECK (fiscal_jurisdiction IN ('ba-fbih','ba-srp','rs','mk')),
  ADD COLUMN fiscalized_at timestamptz,
  ADD COLUMN fiscal_payload jsonb;
ALTER TABLE invoices ADD CONSTRAINT invoices_fiscal_trace_complete CHECK (
  (fiscal_receipt_number IS NULL AND fiscal_jurisdiction IS NULL AND fiscalized_at IS NULL AND fiscal_payload IS NULL)
  OR (fiscal_receipt_number IS NOT NULL AND fiscal_jurisdiction IS NOT NULL AND fiscalized_at IS NOT NULL AND fiscal_payload IS NOT NULL)
);
CREATE UNIQUE INDEX idx_invoices_fiscal_receipt ON invoices (fiscal_jurisdiction, fiscal_receipt_number)
  WHERE fiscal_receipt_number IS NOT NULL;

-- Sekcija 42: Cjenovnik
CREATE TABLE price_items (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  code varchar(40) NOT NULL,
  name varchar(160) NOT NULL,
  category varchar(4),
  amount numeric(12,2) NOT NULL CHECK (amount >= 0),
  currency char(3) NOT NULL,
  active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, code)
);
ALTER TABLE price_items ENABLE ROW LEVEL SECURITY;
ALTER TABLE price_items FORCE ROW LEVEL SECURITY;
CREATE POLICY price_items_tenant_isolation ON price_items
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Sekcija 43: Kalendar termina polaznika (ICS pretplata, samo hash tajnog dijela)
ALTER TABLE students ADD COLUMN calendar_token_hash char(64) UNIQUE;

-- Sekcija 44: Rate placanja
ALTER TABLE invoices ADD CONSTRAINT invoices_org_id_unique UNIQUE (organization_id, id);
CREATE TABLE invoice_installments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  invoice_id uuid NOT NULL,
  position smallint NOT NULL,
  due_on date NOT NULL,
  amount numeric(12,2) NOT NULL CHECK (amount > 0),
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (invoice_id, position),
  FOREIGN KEY (organization_id, invoice_id) REFERENCES invoices (organization_id, id) ON DELETE CASCADE
);
ALTER TABLE invoice_installments ENABLE ROW LEVEL SECURITY;
ALTER TABLE invoice_installments FORCE ROW LEVEL SECURITY;
CREATE POLICY invoice_installments_tenant_isolation ON invoice_installments
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Sekcija 46: Samozakazivanje termina voznje
CREATE EXTENSION IF NOT EXISTS btree_gist;
CREATE TABLE booking_settings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL UNIQUE REFERENCES organizations(id),
  self_booking_enabled boolean NOT NULL DEFAULT false,
  requires_approval boolean NOT NULL DEFAULT false,
  min_notice_minutes integer NOT NULL DEFAULT 720 CHECK (min_notice_minutes >= 0),
  horizon_days smallint NOT NULL DEFAULT 30 CHECK (horizon_days BETWEEN 1 AND 365),
  cancel_notice_hours smallint NOT NULL DEFAULT 24 CHECK (cancel_notice_hours >= 0),
  max_active_per_student smallint NOT NULL DEFAULT 3 CHECK (max_active_per_student >= 1),
  slot_minutes smallint NOT NULL DEFAULT 60 CHECK (slot_minutes BETWEEN 15 AND 240),
  waitlist_enabled boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE instructor_availabilities (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  instructor_id uuid NOT NULL REFERENCES instructors(id) ON DELETE CASCADE,
  weekday smallint NOT NULL CHECK (weekday BETWEEN 1 AND 7),
  starts_time time NOT NULL,
  ends_time time NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(),
  CHECK (starts_time < ends_time)
);
CREATE TABLE lesson_waitlist (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  enrollment_id uuid NOT NULL REFERENCES enrollments(id) ON DELETE CASCADE,
  student_id uuid NOT NULL REFERENCES students(id),
  instructor_id uuid REFERENCES instructors(id) ON DELETE CASCADE,
  window_from timestamptz NOT NULL,
  window_to timestamptz NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'waiting' CHECK (status IN ('waiting', 'notified', 'fulfilled', 'cancelled')),
  notified_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(),
  CHECK (window_from < window_to)
);
-- RLS + FORCE RLS + politika tenant_isolation na sve tri tabele (vidi migraciju 046).
ALTER TABLE lessons
  ADD COLUMN booked_via varchar(10) NOT NULL DEFAULT 'staff' CHECK (booked_via IN ('staff', 'student')),
  ADD COLUMN cancelled_at timestamptz,
  ADD COLUMN cancelled_by uuid REFERENCES users(id) ON DELETE SET NULL,
  ADD COLUMN cancel_reason varchar(200);
-- lesson_status dopusta i 'pending_approval' (termin ceka odobrenje osoblja; zauzima slot).
ALTER TABLE lessons ADD CONSTRAINT lessons_instructor_no_overlap
  EXCLUDE USING gist (instructor_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (lesson_status <> 'cancelled');
ALTER TABLE lessons ADD CONSTRAINT lessons_vehicle_no_overlap
  EXCLUDE USING gist (vehicle_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (lesson_status <> 'cancelled');

-- Sekcija 47: Opt-in evidencija i dnevnik poruka (RLS + FORCE RLS, vidi migraciju 047)
CREATE TABLE messaging_consents (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  channel varchar(10) NOT NULL CHECK (channel IN ('sms', 'viber', 'telegram', 'email')),
  address text,
  opted_in_at timestamptz,
  opted_out_at timestamptz,
  source varchar(30) NOT NULL DEFAULT 'portal',
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, student_id, channel)
);
CREATE TABLE message_log (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid REFERENCES students(id) ON DELETE SET NULL,
  channel varchar(10) NOT NULL,
  template varchar(40) NOT NULL,
  dedupe_key varchar(120),
  status varchar(10) NOT NULL CHECK (status IN ('sent', 'failed', 'skipped')),
  provider_ref varchar(120),
  error varchar(200),
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX message_log_dedupe ON message_log (organization_id, dedupe_key) WHERE status = 'sent' AND dedupe_key IS NOT NULL;

-- Sekcija 48: Evidencije po BiH Pravilniku (interno, ne sluzbeni obrazac; RLS + FORCE RLS, vidi migraciju 048)
CREATE TABLE enrollment_register_entries (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  enrollment_id uuid NOT NULL UNIQUE REFERENCES enrollments(id) ON DELETE CASCADE,
  register_number integer NOT NULL CHECK (register_number > 0),
  father_name varchar(100),
  birth_place varchar(120),
  residence_address varchar(200),
  medical_certificate_number varchar(60),
  medical_certificate_issuer varchar(160),
  theory_certificate_date date,
  theory_certificate_number varchar(60),
  first_aid_certificate_date date,
  first_aid_certificate_number varchar(60),
  driving_certificate_date date,
  driving_certificate_number varchar(60),
  remark text,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, register_number)
);
CREATE TABLE register_settings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL UNIQUE REFERENCES organizations(id),
  electronic_decision_status varchar(10) NOT NULL DEFAULT 'pending' CHECK (electronic_decision_status IN ('pending', 'approved')),
  decision_reference varchar(200),
  decided_on date,
  class_hour_minutes smallint NOT NULL DEFAULT 45 CHECK (class_hour_minutes BETWEEN 10 AND 120),
  created_at timestamptz NOT NULL DEFAULT now()
);
ALTER TABLE theory_classes ADD COLUMN group_label varchar(60);
ALTER TABLE lessons
  ADD COLUMN training_unit varchar(200),
  ADD COLUMN km_start integer CHECK (km_start >= 0),
  ADD COLUMN km_end integer CHECK (km_end >= 0),
  ADD CONSTRAINT lessons_km_order_check CHECK (km_end IS NULL OR km_start IS NULL OR km_end >= km_start);

-- Sekcija 49: Servis i gorivo po vozilu, rokovi (RLS + FORCE RLS na tri nove tabele, vidi migraciju 049)
ALTER TABLE vehicles
  ADD COLUMN inspection_expiry date,
  ADD COLUMN insurance_expiry date,
  ADD COLUMN odometer_km integer CHECK (odometer_km >= 0),
  ADD COLUMN last_service_km integer CHECK (last_service_km >= 0),
  ADD COLUMN service_interval_km integer CHECK (service_interval_km > 0),
  ADD COLUMN service_interval_days integer CHECK (service_interval_days > 0);
CREATE TABLE vehicle_service_records (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  vehicle_id uuid NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
  serviced_on date NOT NULL,
  odometer_km integer CHECK (odometer_km >= 0),
  description text,
  cost numeric(12,2) NOT NULL DEFAULT 0 CHECK (cost >= 0),
  currency char(3) NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE vehicle_fuel_records (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  vehicle_id uuid NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
  filled_on date NOT NULL,
  liters numeric(8,2) NOT NULL CHECK (liters > 0),
  cost numeric(12,2) NOT NULL DEFAULT 0 CHECK (cost >= 0),
  currency char(3) NOT NULL,
  odometer_km integer CHECK (odometer_km >= 0),
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE vehicle_alert_notifications (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  vehicle_id uuid NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
  alert_type varchar(20) NOT NULL,
  reference varchar(40) NOT NULL,
  sent_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, vehicle_id, alert_type, reference)
);

-- Sekcija 50: Online uplata (namjera placanja; RLS + FORCE RLS, vidi migraciju 050)
CREATE TABLE payment_intents (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  invoice_id uuid NOT NULL REFERENCES invoices(id),
  student_id uuid NOT NULL REFERENCES students(id),
  installment_position smallint,
  provider varchar(20) NOT NULL,
  order_number varchar(40) NOT NULL,
  amount numeric(12,2) NOT NULL CHECK (amount > 0),
  currency char(3) NOT NULL,
  status varchar(12) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'paid', 'failed', 'cancelled')),
  provider_reference varchar(120),
  payment_id uuid REFERENCES payments(id),
  created_at timestamptz NOT NULL DEFAULT now(),
  completed_at timestamptz,
  UNIQUE (provider, order_number)
);

-- Sekcija 51: Javni imenik sa rangiranjem (grad škole, ocjene polaznika, zbirna statistika; vidi migraciju 051)
ALTER TABLE organizations ADD COLUMN city varchar(80);

CREATE TABLE school_reviews (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id),
  user_id uuid NOT NULL REFERENCES users(id),
  rating smallint NOT NULL CHECK (rating BETWEEN 1 AND 5),
  body text CHECK (body IS NULL OR char_length(body) <= 1000),
  status varchar(10) NOT NULL DEFAULT 'published' CHECK (status IN ('published', 'hidden')),
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, student_id)
);
-- RLS: school_reviews_tenant_isolation (organization_id = autoskola.organization_id) + school_reviews_public_read (SELECT, status = 'published').
-- Funkcija public_school_stats(): po aktivnoj školi kategorije upisa i broj položenih/palih praktičnih ispita u zadnjih 365 dana.

-- Sekcija 52: FORCE ROW LEVEL SECURITY na starim tabelama (T-29) i politike sa NULLIF (vidi migraciju 052).
-- Tabele: instructors, locations, students, enrollments, vehicles, exams, payments, simulators, simulator_bookings, question_banks,
-- questions, theory_classes, theory_class_attendees, question_options, test_attempts, test_answers, lesson_requests, student_progress,
-- invoices, lessons. Politika: organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid

-- Sekcija 53: Izvor banke pitanja (T-23, vidi migraciju 053): question_banks.source_type ('unspecified' | 'school_own' | 'licensed' | 'open_license'),
-- source_name, license_name, source_version; CHECK question_banks_source_complete (source_url i source_checked_on uklonjeni migracijom 063).

-- Sekcija 54: Roditeljski pristup (T-22, vidi migraciju 054). guardian_links: pristanak, SHA-256 tajne, rok, opoziv; RLS + FORCE RLS.

-- Sekcija 55: Povrat online uplate (T-27, vidi migraciju 055). payment_refunds: jedan aktivan (pending/succeeded) po uplati; RLS + FORCE RLS.

-- Sekcija 56: Kodovi za vezivanje Telegram/Viber (T-28, vidi migraciju 056). messaging_link_codes: SHA-256, rok 15 min, jednokratni; RLS + FORCE RLS.

-- Sekcija 57: account_requests (B1, globalna identitetska tabela bez RLS; vidi migraciju 057).
-- Sekcija 58: marketing_consents (B2; RLS + FORCE RLS; opoziv cuva red; vidi migraciju 058).

-- Sekcija 59: users.app_authentication_secret / app_authentication_recovery_codes (B3, TOTP; vidi migraciju 059).
-- Sekcija 60: api_keys (B4; SHA-256 tajne, scope, istek, rotacija; RLS + FORCE RLS; vidi migraciju 060).

-- Sekcija 61: Javni profil skole (vidi migraciju 061): organizations.description, contact_phone, contact_email, opening_hours, verified_at (globalna tabela, bez RLS).

-- Sekcija 62: Galerija skole i javne cijene u imeniku (vidi migraciju 062).
CREATE TABLE school_gallery_images (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  path varchar(255) NOT NULL,
  mime varchar(40) NOT NULL CHECK (mime IN ('image/jpeg', 'image/png', 'image/webp')),
  width integer NOT NULL CHECK (width > 0),
  height integer NOT NULL CHECK (height > 0),
  bytes integer NOT NULL CHECK (bytes > 0),
  caption varchar(160),
  sort_order integer NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, path)
);
CREATE INDEX school_gallery_images_order ON school_gallery_images (organization_id, sort_order, created_at);
ALTER TABLE school_gallery_images ENABLE ROW LEVEL SECURITY;
ALTER TABLE school_gallery_images FORCE ROW LEVEL SECURITY;
CREATE POLICY school_gallery_images_tenant_isolation ON school_gallery_images
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
CREATE POLICY school_gallery_images_public_read ON school_gallery_images FOR SELECT USING (true);
ALTER TABLE price_items ADD COLUMN show_public boolean NOT NULL DEFAULT false;
CREATE POLICY price_items_public_read ON price_items FOR SELECT USING (show_public AND active);

-- Sekcija 57-60: tabele iz migracija 054-060 koje snimak nije imao (account_requests, api_keys, guardian_links, marketing_consents,
-- messaging_link_codes, payment_refunds). Izvezeno pg_dump -s iz migrirane baze; vidi SchemaSnapshotTest.
CREATE TABLE account_requests (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    user_id uuid NOT NULL,
    kind character varying(10) NOT NULL,
    token_hash character(64) NOT NULL,
    link_expires_at timestamp with time zone NOT NULL,
    confirmed_at timestamp with time zone,
    scheduled_for date,
    executed_at timestamp with time zone,
    cancelled_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT account_requests_kind_check CHECK (((kind)::text = ANY ((ARRAY['erasure'::character varying, 'export'::character varying])::text[])))
);
CREATE TABLE api_keys (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    organization_id uuid NOT NULL,
    name text NOT NULL,
    prefix text NOT NULL,
    key_hash text NOT NULL,
    scopes jsonb DEFAULT '[]'::jsonb NOT NULL,
    rate_limit_per_minute integer DEFAULT 60 NOT NULL,
    expires_at timestamp with time zone NOT NULL,
    last_used_at timestamp with time zone,
    revoked_at timestamp with time zone,
    created_by_user_id uuid,
    rotated_from_id uuid,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT api_keys_rate_limit_per_minute_check CHECK (((rate_limit_per_minute >= 1) AND (rate_limit_per_minute <= 600)))
);
ALTER TABLE ONLY api_keys FORCE ROW LEVEL SECURITY;
CREATE TABLE guardian_links (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    organization_id uuid NOT NULL,
    student_id uuid NOT NULL,
    guardian_name character varying(120) NOT NULL,
    guardian_email character varying(255),
    relationship character varying(20) NOT NULL,
    consent_basis character varying(20) NOT NULL,
    notice_version character varying(20) NOT NULL,
    consent_recorded_by uuid,
    consent_recorded_at timestamp with time zone DEFAULT now() NOT NULL,
    token_hash character(64) NOT NULL,
    expires_at timestamp with time zone NOT NULL,
    revoked_at timestamp with time zone,
    last_used_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT guardian_links_consent_basis_check CHECK (((consent_basis)::text = ANY ((ARRAY['written_on_file'::character varying, 'in_person'::character varying])::text[]))),
    CONSTRAINT guardian_links_relationship_check CHECK (((relationship)::text = ANY ((ARRAY['parent'::character varying, 'legal_guardian'::character varying])::text[])))
);
ALTER TABLE ONLY guardian_links FORCE ROW LEVEL SECURITY;
CREATE TABLE marketing_consents (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    organization_id uuid NOT NULL,
    student_id uuid NOT NULL,
    purpose character varying(30) NOT NULL,
    source character varying(20) NOT NULL,
    notice_version character varying(30) NOT NULL,
    recorded_by_user_id uuid,
    granted_at timestamp with time zone DEFAULT now() NOT NULL,
    revoked_at timestamp with time zone,
    revoked_by_user_id uuid,
    CONSTRAINT marketing_consents_purpose_check CHECK (((purpose)::text = 'exam_messages'::text)),
    CONSTRAINT marketing_consents_source_check CHECK (((source)::text = ANY ((ARRAY['student_portal'::character varying, 'in_school'::character varying])::text[])))
);
ALTER TABLE ONLY marketing_consents FORCE ROW LEVEL SECURITY;
CREATE TABLE messaging_link_codes (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    organization_id uuid NOT NULL,
    student_id uuid NOT NULL,
    channel character varying(10) NOT NULL,
    code_hash character(64) NOT NULL,
    expires_at timestamp with time zone NOT NULL,
    used_at timestamp with time zone,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT messaging_link_codes_channel_check CHECK (((channel)::text = ANY ((ARRAY['telegram'::character varying, 'viber'::character varying])::text[])))
);
ALTER TABLE ONLY messaging_link_codes FORCE ROW LEVEL SECURITY;
CREATE TABLE payment_refunds (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    organization_id uuid NOT NULL,
    payment_id uuid NOT NULL,
    payment_intent_id uuid NOT NULL,
    provider character varying(20) NOT NULL,
    amount numeric(12,2) NOT NULL,
    currency character(3) NOT NULL,
    status character varying(12) DEFAULT 'pending'::character varying NOT NULL,
    reason character varying(200),
    provider_reference character varying(120),
    failure_reason character varying(200),
    requested_by uuid,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    completed_at timestamp with time zone,
    CONSTRAINT payment_refunds_amount_check CHECK ((amount > (0)::numeric)),
    CONSTRAINT payment_refunds_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'succeeded'::character varying, 'failed'::character varying])::text[])))
);
ALTER TABLE ONLY payment_refunds FORCE ROW LEVEL SECURITY;
ALTER TABLE ONLY account_requests
    ADD CONSTRAINT account_requests_pkey PRIMARY KEY (id);
ALTER TABLE ONLY account_requests
    ADD CONSTRAINT account_requests_token_hash_key UNIQUE (token_hash);
ALTER TABLE ONLY api_keys
    ADD CONSTRAINT api_keys_pkey PRIMARY KEY (id);
ALTER TABLE ONLY guardian_links
    ADD CONSTRAINT guardian_links_pkey PRIMARY KEY (id);
ALTER TABLE ONLY guardian_links
    ADD CONSTRAINT guardian_links_token_hash_key UNIQUE (token_hash);
ALTER TABLE ONLY marketing_consents
    ADD CONSTRAINT marketing_consents_pkey PRIMARY KEY (id);
ALTER TABLE ONLY messaging_link_codes
    ADD CONSTRAINT messaging_link_codes_code_hash_key UNIQUE (code_hash);
ALTER TABLE ONLY messaging_link_codes
    ADD CONSTRAINT messaging_link_codes_pkey PRIMARY KEY (id);
ALTER TABLE ONLY payment_refunds
    ADD CONSTRAINT payment_refunds_pkey PRIMARY KEY (id);
CREATE INDEX account_requests_due ON account_requests USING btree (scheduled_for) WHERE ((executed_at IS NULL) AND (cancelled_at IS NULL) AND (scheduled_for IS NOT NULL));
CREATE INDEX account_requests_user ON account_requests USING btree (user_id, kind);
CREATE INDEX api_keys_org_idx ON api_keys USING btree (organization_id, revoked_at);
CREATE INDEX guardian_links_student ON guardian_links USING btree (organization_id, student_id);
CREATE UNIQUE INDEX marketing_consents_active ON marketing_consents USING btree (organization_id, student_id, purpose) WHERE (revoked_at IS NULL);
CREATE INDEX messaging_link_codes_student ON messaging_link_codes USING btree (organization_id, student_id, channel);
CREATE UNIQUE INDEX payment_refunds_one_active ON payment_refunds USING btree (payment_id) WHERE ((status)::text = ANY ((ARRAY['pending'::character varying, 'succeeded'::character varying])::text[]));
ALTER TABLE ONLY account_requests
    ADD CONSTRAINT account_requests_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE ONLY api_keys
    ADD CONSTRAINT api_keys_created_by_user_id_fkey FOREIGN KEY (created_by_user_id) REFERENCES users(id);
ALTER TABLE ONLY api_keys
    ADD CONSTRAINT api_keys_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES organizations(id);
ALTER TABLE ONLY api_keys
    ADD CONSTRAINT api_keys_rotated_from_id_fkey FOREIGN KEY (rotated_from_id) REFERENCES api_keys(id);
ALTER TABLE ONLY guardian_links
    ADD CONSTRAINT guardian_links_consent_recorded_by_fkey FOREIGN KEY (consent_recorded_by) REFERENCES users(id);
ALTER TABLE ONLY guardian_links
    ADD CONSTRAINT guardian_links_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES organizations(id);
ALTER TABLE ONLY guardian_links
    ADD CONSTRAINT guardian_links_student_id_fkey FOREIGN KEY (student_id) REFERENCES students(id);
ALTER TABLE ONLY marketing_consents
    ADD CONSTRAINT marketing_consents_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES organizations(id);
ALTER TABLE ONLY marketing_consents
    ADD CONSTRAINT marketing_consents_recorded_by_user_id_fkey FOREIGN KEY (recorded_by_user_id) REFERENCES users(id);
ALTER TABLE ONLY marketing_consents
    ADD CONSTRAINT marketing_consents_revoked_by_user_id_fkey FOREIGN KEY (revoked_by_user_id) REFERENCES users(id);
ALTER TABLE ONLY marketing_consents
    ADD CONSTRAINT marketing_consents_student_id_fkey FOREIGN KEY (student_id) REFERENCES students(id);
ALTER TABLE ONLY messaging_link_codes
    ADD CONSTRAINT messaging_link_codes_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES organizations(id);
ALTER TABLE ONLY messaging_link_codes
    ADD CONSTRAINT messaging_link_codes_student_id_fkey FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE;
ALTER TABLE ONLY payment_refunds
    ADD CONSTRAINT payment_refunds_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES organizations(id);
ALTER TABLE ONLY payment_refunds
    ADD CONSTRAINT payment_refunds_payment_id_fkey FOREIGN KEY (payment_id) REFERENCES payments(id);
ALTER TABLE ONLY payment_refunds
    ADD CONSTRAINT payment_refunds_payment_intent_id_fkey FOREIGN KEY (payment_intent_id) REFERENCES payment_intents(id);
ALTER TABLE ONLY payment_refunds
    ADD CONSTRAINT payment_refunds_requested_by_fkey FOREIGN KEY (requested_by) REFERENCES users(id);
ALTER TABLE api_keys ENABLE ROW LEVEL SECURITY;
CREATE POLICY api_keys_tenant_isolation ON api_keys USING ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid)) WITH CHECK ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid));
ALTER TABLE guardian_links ENABLE ROW LEVEL SECURITY;
CREATE POLICY guardian_links_tenant_isolation ON guardian_links USING ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid)) WITH CHECK ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid));
ALTER TABLE marketing_consents ENABLE ROW LEVEL SECURITY;
CREATE POLICY marketing_consents_tenant_isolation ON marketing_consents USING ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid)) WITH CHECK ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid));
ALTER TABLE messaging_link_codes ENABLE ROW LEVEL SECURITY;
CREATE POLICY messaging_link_codes_tenant_isolation ON messaging_link_codes USING ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid)) WITH CHECK ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid));
ALTER TABLE payment_refunds ENABLE ROW LEVEL SECURITY;
CREATE POLICY payment_refunds_tenant_isolation ON payment_refunds USING ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid)) WITH CHECK ((organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid));

-- Sekcija 63: Rezimi testova, objavljivanje pitanja i serije uvoza (vidi migraciju 063).
ALTER TABLE question_banks
  ADD COLUMN exam_question_count smallint NOT NULL DEFAULT 20 CHECK (exam_question_count BETWEEN 5 AND 100),
  ADD COLUMN exam_minutes smallint NOT NULL DEFAULT 50 CHECK (exam_minutes BETWEEN 1 AND 180),
  ADD COLUMN pass_percent smallint NOT NULL DEFAULT 90 CHECK (pass_percent BETWEEN 50 AND 100),
  ADD COLUMN version integer NOT NULL DEFAULT 1 CHECK (version >= 1);

CREATE TABLE question_import_batches (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  question_bank_id uuid NOT NULL REFERENCES question_banks(id),
  label varchar(120) NOT NULL,
  rows_imported integer NOT NULL CHECK (rows_imported >= 0),
  created_by uuid REFERENCES users(id),
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, id)
);
ALTER TABLE question_import_batches ENABLE ROW LEVEL SECURITY;
ALTER TABLE question_import_batches FORCE ROW LEVEL SECURITY;
CREATE POLICY question_import_batches_tenant_isolation ON question_import_batches
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

ALTER TABLE questions
  ADD COLUMN image varchar(120) CHECK (image IS NULL OR image ~ '^[a-z0-9][a-z0-9_-]*\.(svg|png)$'),
  ADD COLUMN is_published boolean NOT NULL DEFAULT true,
  ADD COLUMN legal_review boolean NOT NULL DEFAULT false,
  ADD COLUMN import_batch_id uuid REFERENCES question_import_batches(id),
  ADD COLUMN unpublished_at timestamptz;
CREATE INDEX questions_bank_published ON questions (organization_id, question_bank_id) WHERE is_published;

ALTER TABLE test_attempts
  ADD COLUMN mode varchar(10) NOT NULL DEFAULT 'exam' CHECK (mode IN ('exam', 'practice', 'random', 'mistakes')),
  ADD COLUMN time_limit_seconds integer CHECK (time_limit_seconds IS NULL OR time_limit_seconds > 0),
  ADD COLUMN pass_percent smallint CHECK (pass_percent IS NULL OR pass_percent BETWEEN 1 AND 100),
  ADD COLUMN passed boolean,
  ADD COLUMN timed_out boolean NOT NULL DEFAULT false,
  ADD COLUMN area_filter varchar(255);

-- Sekcija 64: Demo test, neprezeti profili skola, zahtjevi i prijave sadrzaja (vidi migraciju 064). Globalne tabele, sve s FORCE RLS;
-- javne politike dozvoljavaju samo ono sto forme rade, ostalo je iza autoskola.platform_operations = 'enabled'.
ALTER TABLE users ADD COLUMN marketing_opt_in_at timestamptz;

CREATE TABLE demo_attempts (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  token_hash char(64) NOT NULL UNIQUE,
  answers jsonb NOT NULL DEFAULT '{}',
  score smallint,
  total smallint,
  user_id uuid REFERENCES users(id) ON DELETE CASCADE,
  completed_at timestamptz,
  linked_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX demo_attempts_prune ON demo_attempts (created_at) WHERE user_id IS NULL;
ALTER TABLE demo_attempts ENABLE ROW LEVEL SECURITY;
ALTER TABLE demo_attempts FORCE ROW LEVEL SECURITY;
-- Politike: SELECT/UPDATE javno (pristup je po tajnom tokenu), INSERT samo nezavrsen anoniman pokusaj, DELETE platforma ili anoniman stariji od 30 dana.

CREATE TABLE directory_profiles (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  name varchar(160) NOT NULL,
  city varchar(80) NOT NULL,
  municipality varchar(80),
  entity varchar(40),
  canton varchar(80),
  address varchar(200),
  phone varchar(40),
  email varchar(160),
  website varchar(200),
  categories text[] NOT NULL DEFAULT '{}',
  status varchar(10) NOT NULL DEFAULT 'published' CHECK (status IN ('published', 'removed')),
  claimed_organization_id uuid REFERENCES organizations(id),
  verified_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (name, city)
);
CREATE INDEX directory_profiles_city ON directory_profiles (lower(city)) WHERE status = 'published' AND claimed_organization_id IS NULL;
ALTER TABLE directory_profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE directory_profiles FORCE ROW LEVEL SECURITY;
-- Politike: public_read (objavljen i nepreuzet), public_removal (samo prelaz u 'removed' za jedan id iz autoskola.profile_removal, uz removal_select), platform (platform_operations).

CREATE TABLE profile_claims (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  profile_id uuid NOT NULL REFERENCES directory_profiles(id) ON DELETE CASCADE,
  contact_name varchar(120) NOT NULL,
  contact_email varchar(160) NOT NULL,
  contact_phone varchar(40),
  proof text NOT NULL CHECK (char_length(proof) BETWEEN 10 AND 2000),
  status varchar(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
  organization_id uuid REFERENCES organizations(id),
  decided_by uuid REFERENCES users(id),
  decided_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX profile_claims_status ON profile_claims (status, created_at);
ALTER TABLE profile_claims ENABLE ROW LEVEL SECURITY;
ALTER TABLE profile_claims FORCE ROW LEVEL SECURITY;

CREATE TABLE profile_removal_requests (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  profile_id uuid NOT NULL REFERENCES directory_profiles(id) ON DELETE CASCADE,
  kind varchar(12) NOT NULL CHECK (kind IN ('removal', 'correction')),
  contact_email varchar(160),
  message text CHECK (message IS NULL OR char_length(message) <= 2000),
  status varchar(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'done')),
  handled_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);
ALTER TABLE profile_removal_requests ENABLE ROW LEVEL SECURITY;
ALTER TABLE profile_removal_requests FORCE ROW LEVEL SECURITY;

CREATE TABLE content_reports (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  kind varchar(12) NOT NULL CHECK (kind IN ('copyright', 'correction', 'other')),
  reference text NOT NULL CHECK (char_length(reference) BETWEEN 3 AND 500),
  message text NOT NULL CHECK (char_length(message) BETWEEN 10 AND 4000),
  contact_email varchar(160) NOT NULL,
  status varchar(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'done')),
  handled_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);
ALTER TABLE content_reports ENABLE ROW LEVEL SECURITY;
ALTER TABLE content_reports FORCE ROW LEVEL SECURITY;

-- Sekcija 65: E-mail verifikacija naloga otvorenog kroz javni demo test (vidi migraciju 065).
ALTER TABLE users ADD COLUMN email_verified_at timestamptz;
ALTER TABLE users ADD COLUMN email_verification_pending boolean NOT NULL DEFAULT false;

-- Sekcija 66: Vise tacnih odgovora i tezinsko bodovanje kao opcije banke, zadano iskljuceno (vidi migraciju 066).
ALTER TABLE question_banks ADD COLUMN allow_multiple_correct boolean NOT NULL DEFAULT false;
ALTER TABLE question_banks ADD COLUMN weighted_scoring boolean NOT NULL DEFAULT false;
ALTER TABLE questions ADD COLUMN points smallint NOT NULL DEFAULT 1 CHECK (points BETWEEN 1 AND 5);
ALTER TABLE test_answers ADD COLUMN selected_option_ids jsonb;

-- Sekcija 67: TOP 5 pametnih dorada (vidi migraciju 067): rokovi polaznika, razmaknuto ponavljanje pitanja, interni uslovi skole za ispit.
-- Sve tri tabele: RLS + FORCE RLS + politika po organization_id.
CREATE TABLE student_deadlines (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  enrollment_id uuid REFERENCES enrollments(id) ON DELETE SET NULL,
  kind varchar(30) NOT NULL,
  label varchar(80),
  due_on date NOT NULL,
  note varchar(200),
  done_at timestamptz,
  school_notified_level varchar(10) CHECK (school_notified_level IN ('soon', 'expired')),
  school_notified_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX student_deadlines_open ON student_deadlines (organization_id, due_on) WHERE done_at IS NULL;
CREATE INDEX student_deadlines_student ON student_deadlines (organization_id, student_id);

CREATE TABLE student_question_state (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  question_id uuid NOT NULL REFERENCES questions(id) ON DELETE CASCADE,
  box smallint NOT NULL DEFAULT 1 CHECK (box BETWEEN 1 AND 10),
  due_on date NOT NULL,
  times_correct integer NOT NULL DEFAULT 0 CHECK (times_correct >= 0),
  times_wrong integer NOT NULL DEFAULT 0 CHECK (times_wrong >= 0),
  last_correct boolean NOT NULL,
  last_answered_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, student_id, question_id)
);
CREATE INDEX student_question_state_due ON student_question_state (organization_id, student_id, due_on);

CREATE TABLE exam_requirement_settings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  category varchar(10) NOT NULL,
  min_driving_minutes integer CHECK (min_driving_minutes >= 0),
  min_theory_hours numeric(5,1) CHECK (min_theory_hours >= 0),
  min_simulator_minutes integer CHECK (min_simulator_minutes >= 0),
  min_passed_practice_tests integer CHECK (min_passed_practice_tests >= 0),
  require_signoff boolean NOT NULL DEFAULT false,
  note varchar(300),
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, category)
);

ALTER TABLE student_deadlines ENABLE ROW LEVEL SECURITY;
ALTER TABLE student_deadlines FORCE ROW LEVEL SECURITY;
CREATE POLICY student_deadlines_tenant_isolation ON student_deadlines USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE student_question_state ENABLE ROW LEVEL SECURITY;
ALTER TABLE student_question_state FORCE ROW LEVEL SECURITY;
CREATE POLICY student_question_state_tenant_isolation ON student_question_state USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE exam_requirement_settings ENABLE ROW LEVEL SECURITY;
ALTER TABLE exam_requirement_settings FORCE ROW LEVEL SECURITY;
CREATE POLICY exam_requirement_settings_tenant_isolation ON exam_requirement_settings USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Potpis uslova na upisu i rezim testa "Za danas".
ALTER TABLE enrollments ADD COLUMN requirements_signed_off_at timestamptz;
ALTER TABLE enrollments ADD COLUMN requirements_signed_off_by uuid REFERENCES users(id);
ALTER TABLE test_attempts DROP CONSTRAINT test_attempts_mode_check;
ALTER TABLE test_attempts ADD CONSTRAINT test_attempts_mode_check CHECK (mode IN ('exam', 'practice', 'random', 'mistakes', 'due'));

-- Sekcija 68: Talas 4 (vidi migraciju 068): veza roka sa ispitom, pristanak za obavijest skrbniku, opcioni podsjetnik za ponavljanje,
-- obavijesti instruktoru o polaznicima u riziku, serije termina voznje, ocjene vjestina i pseudonimna rang lista.
-- Sve nove tabele: RLS + FORCE RLS + politika po organization_id.
ALTER TABLE student_deadlines ADD COLUMN exam_id uuid REFERENCES exams(id) ON DELETE SET NULL;
ALTER TABLE student_deadlines ADD COLUMN guardian_notified_at timestamptz;
CREATE INDEX student_deadlines_exam ON student_deadlines (organization_id, exam_id) WHERE exam_id IS NOT NULL;
ALTER TABLE guardian_links ADD COLUMN notify_deadlines boolean NOT NULL DEFAULT false;
ALTER TABLE students ADD COLUMN review_reminder_opt_in boolean NOT NULL DEFAULT false;
ALTER TABLE organizations ADD COLUMN latitude numeric(8,5) CHECK (latitude BETWEEN -90 AND 90);
ALTER TABLE organizations ADD COLUMN longitude numeric(8,5) CHECK (longitude BETWEEN -180 AND 180);

CREATE TABLE instructor_risk_notices (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  instructor_id uuid NOT NULL REFERENCES instructors(id) ON DELETE CASCADE,
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  reason varchar(20) NOT NULL CHECK (reason IN ('inactive', 'declining')),
  notified_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX instructor_risk_notices_lookup ON instructor_risk_notices (organization_id, instructor_id, student_id, notified_at);

CREATE TABLE lesson_series (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  enrollment_id uuid NOT NULL REFERENCES enrollments(id) ON DELETE CASCADE,
  instructor_id uuid NOT NULL REFERENCES instructors(id),
  vehicle_id uuid NOT NULL REFERENCES vehicles(id),
  first_starts_at timestamptz NOT NULL,
  duration_minutes smallint NOT NULL CHECK (duration_minutes BETWEEN 15 AND 240),
  weeks smallint NOT NULL CHECK (weeks BETWEEN 1 AND 26),
  weekdays smallint[] NOT NULL,
  created_by uuid REFERENCES users(id),
  created_at timestamptz NOT NULL DEFAULT now()
);
ALTER TABLE lessons ADD COLUMN series_id uuid REFERENCES lesson_series(id) ON DELETE SET NULL;
CREATE INDEX lessons_series ON lessons (organization_id, series_id) WHERE series_id IS NOT NULL;

CREATE TABLE lesson_skill_ratings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  lesson_id uuid NOT NULL REFERENCES lessons(id) ON DELETE CASCADE,
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  skill varchar(30) NOT NULL,
  level smallint NOT NULL CHECK (level BETWEEN 0 AND 2),
  rated_by uuid REFERENCES users(id),
  rated_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (lesson_id, skill)
);
CREATE INDEX lesson_skill_ratings_student ON lesson_skill_ratings (organization_id, student_id, skill, rated_at);

CREATE TABLE leaderboard_participants (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  pseudonym varchar(40) NOT NULL,
  opted_in_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, student_id),
  UNIQUE (organization_id, pseudonym)
);

ALTER TABLE instructor_risk_notices ENABLE ROW LEVEL SECURITY;
ALTER TABLE instructor_risk_notices FORCE ROW LEVEL SECURITY;
CREATE POLICY instructor_risk_notices_tenant_isolation ON instructor_risk_notices USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE lesson_series ENABLE ROW LEVEL SECURITY;
ALTER TABLE lesson_series FORCE ROW LEVEL SECURITY;
CREATE POLICY lesson_series_tenant_isolation ON lesson_series USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE lesson_skill_ratings ENABLE ROW LEVEL SECURITY;
ALTER TABLE lesson_skill_ratings FORCE ROW LEVEL SECURITY;
CREATE POLICY lesson_skill_ratings_tenant_isolation ON lesson_skill_ratings USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE leaderboard_participants ENABLE ROW LEVEL SECURITY;
ALTER TABLE leaderboard_participants FORCE ROW LEVEL SECURITY;
CREATE POLICY leaderboard_participants_tenant_isolation ON leaderboard_participants USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Sekcija 70: Modul za ucenje (vidi migraciju 070): kursevi, poglavlja, teme sa blokovima, historija verzija, napredak i obavezne teme.
-- organization_id NULL = globalni pocetni paket platforme (citljiv svima samo u statusu 'published', pisanje samo uz autoskola.platform_operations).
-- Objava/odobrenje traze strucni pregled (CHECK reviewed_before_publish). Sve tabele: RLS + FORCE RLS.
CREATE TABLE learning_courses (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid REFERENCES organizations(id),
  slug varchar(80) NOT NULL,
  category varchar(10) NOT NULL,
  title varchar(200) NOT NULL,
  summary text,
  translations jsonb NOT NULL DEFAULT '{}',
  sort_order integer NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'awaiting_review', 'reviewed', 'published', 'archived')),
  version integer NOT NULL DEFAULT 1 CHECK (version >= 1),
  reviewed_by uuid REFERENCES users(id),
  reviewed_at timestamptz,
  published_at timestamptz,
  created_by uuid REFERENCES users(id),
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT learning_courses_reviewed_before_publish CHECK (status NOT IN ('reviewed', 'published') OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))
);
CREATE UNIQUE INDEX learning_courses_slug ON learning_courses (coalesce(organization_id, '00000000-0000-0000-0000-000000000000'::uuid), slug);
CREATE INDEX learning_courses_org_status ON learning_courses (organization_id, status);
CREATE INDEX learning_courses_category ON learning_courses (category, sort_order);

CREATE TABLE learning_chapters (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid REFERENCES organizations(id),
  course_id uuid NOT NULL REFERENCES learning_courses(id) ON DELETE CASCADE,
  slug varchar(80) NOT NULL,
  title varchar(200) NOT NULL,
  summary text,
  translations jsonb NOT NULL DEFAULT '{}',
  sort_order integer NOT NULL DEFAULT 0,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX learning_chapters_slug ON learning_chapters (course_id, slug);

CREATE TABLE learning_lessons (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid REFERENCES organizations(id),
  slug varchar(80) NOT NULL,
  course_id uuid NOT NULL REFERENCES learning_courses(id) ON DELETE CASCADE,
  chapter_id uuid REFERENCES learning_chapters(id) ON DELETE SET NULL,
  title varchar(200) NOT NULL,
  summary text,
  estimated_minutes smallint CHECK (estimated_minutes BETWEEN 1 AND 240),
  blocks jsonb NOT NULL DEFAULT '[]',
  question_areas jsonb NOT NULL DEFAULT '[]',
  prerequisite_ids jsonb NOT NULL DEFAULT '[]',
  simulator_scenario varchar(60),
  review_note text,
  translations jsonb NOT NULL DEFAULT '{}',
  sort_order integer NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'awaiting_review', 'reviewed', 'published', 'archived')),
  version integer NOT NULL DEFAULT 1 CHECK (version >= 1),
  reviewed_by uuid REFERENCES users(id),
  reviewed_at timestamptz,
  published_at timestamptz,
  created_by uuid REFERENCES users(id),
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now(),
  CONSTRAINT learning_lessons_reviewed_before_publish CHECK (status NOT IN ('reviewed', 'published') OR (reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))
);
CREATE UNIQUE INDEX learning_lessons_slug ON learning_lessons (coalesce(organization_id, '00000000-0000-0000-0000-000000000000'::uuid), slug);
CREATE INDEX learning_lessons_org_status ON learning_lessons (organization_id, status);
CREATE INDEX learning_lessons_course ON learning_lessons (course_id, sort_order);

CREATE TABLE learning_lesson_revisions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid REFERENCES organizations(id),
  lesson_id uuid NOT NULL REFERENCES learning_lessons(id) ON DELETE CASCADE,
  version integer NOT NULL,
  title varchar(200) NOT NULL,
  blocks jsonb NOT NULL DEFAULT '[]',
  status varchar(20) NOT NULL,
  changed_by uuid REFERENCES users(id),
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (lesson_id, version)
);

CREATE TABLE learning_progress (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  lesson_id uuid NOT NULL REFERENCES learning_lessons(id) ON DELETE CASCADE,
  lesson_version integer NOT NULL DEFAULT 1,
  started_at timestamptz NOT NULL DEFAULT now(),
  last_opened_at timestamptz NOT NULL DEFAULT now(),
  read_at timestamptz,
  quiz_attempts integer NOT NULL DEFAULT 0 CHECK (quiz_attempts >= 0),
  quiz_best_percent smallint CHECK (quiz_best_percent BETWEEN 0 AND 100),
  quiz_passed_at timestamptz,
  UNIQUE (organization_id, student_id, lesson_id)
);
CREATE INDEX learning_progress_student ON learning_progress (organization_id, student_id, last_opened_at DESC);

CREATE TABLE learning_assignments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  lesson_id uuid NOT NULL REFERENCES learning_lessons(id) ON DELETE CASCADE,
  assigned_by uuid REFERENCES users(id),
  due_on date,
  note varchar(200),
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, student_id, lesson_id)
);
CREATE INDEX learning_assignments_student ON learning_assignments (organization_id, student_id);

ALTER TABLE test_attempts ADD COLUMN learning_lesson_id uuid REFERENCES learning_lessons(id) ON DELETE SET NULL;

ALTER TABLE learning_courses ENABLE ROW LEVEL SECURITY;
ALTER TABLE learning_courses FORCE ROW LEVEL SECURITY;
CREATE POLICY learning_courses_scope ON learning_courses USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled' OR (organization_id IS NULL AND status = 'published')) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled');
ALTER TABLE learning_lessons ENABLE ROW LEVEL SECURITY;
ALTER TABLE learning_lessons FORCE ROW LEVEL SECURITY;
CREATE POLICY learning_lessons_scope ON learning_lessons USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled' OR (organization_id IS NULL AND status = 'published')) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled');
ALTER TABLE learning_chapters ENABLE ROW LEVEL SECURITY;
ALTER TABLE learning_chapters FORCE ROW LEVEL SECURITY;
CREATE POLICY learning_chapters_scope ON learning_chapters USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled' OR (organization_id IS NULL AND EXISTS (SELECT 1 FROM learning_courses c WHERE c.id = course_id AND c.status = 'published'))) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled');
ALTER TABLE learning_lesson_revisions ENABLE ROW LEVEL SECURITY;
ALTER TABLE learning_lesson_revisions FORCE ROW LEVEL SECURITY;
CREATE POLICY learning_lesson_revisions_scope ON learning_lesson_revisions USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled') WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid OR current_setting('autoskola.platform_operations', true) = 'enabled');
ALTER TABLE learning_progress ENABLE ROW LEVEL SECURITY;
ALTER TABLE learning_progress FORCE ROW LEVEL SECURITY;
CREATE POLICY learning_progress_scope ON learning_progress USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE learning_assignments ENABLE ROW LEVEL SECURITY;
ALTER TABLE learning_assignments FORCE ROW LEVEL SECURITY;
CREATE POLICY learning_assignments_scope ON learning_assignments USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

-- Sekcija 80: Integracija simulatora i evidencija voznje (vidi migraciju 080): katalog scenarija, dodjele, sesije, prekrsaji, voznja u autu, evidencija pravog ispita (skolska evidencija, nije sluzbeni dokument). Sve FORCE RLS.
CREATE TABLE simulator_scenarios (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  key varchar(80) NOT NULL,
  version varchar(20) NOT NULL,
  title varchar(160) NOT NULL,
  description varchar(500),
  category varchar(30) NOT NULL DEFAULT 'basics',
  difficulty smallint NOT NULL DEFAULT 1 CHECK (difficulty BETWEEN 1 AND 3),
  ruleset_key varchar(80) NOT NULL,
  ruleset_version varchar(20) NOT NULL,
  ruleset_official boolean NOT NULL DEFAULT false,
  fail_at_points integer NOT NULL CHECK (fail_at_points > 0),
  violation_rules jsonb NOT NULL DEFAULT '{}',
  is_active boolean NOT NULL DEFAULT true,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, key)
);
CREATE TABLE simulator_scenario_versions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  scenario_id uuid NOT NULL REFERENCES simulator_scenarios(id) ON DELETE CASCADE,
  scenario_key varchar(80) NOT NULL,
  scenario_version varchar(20) NOT NULL,
  ruleset_key varchar(80) NOT NULL,
  ruleset_version varchar(20) NOT NULL,
  ruleset_official boolean NOT NULL DEFAULT false,
  fail_at_points integer NOT NULL CHECK (fail_at_points > 0),
  violation_rules jsonb NOT NULL DEFAULT '{}',
  retired_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, scenario_key, scenario_version, ruleset_key, ruleset_version)
);
CREATE INDEX simulator_scenario_versions_scenario ON simulator_scenario_versions (organization_id, scenario_id);
CREATE TABLE simulator_assignments (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  scenario_id uuid NOT NULL REFERENCES simulator_scenarios(id) ON DELETE CASCADE,
  assigned_by uuid REFERENCES users(id) ON DELETE SET NULL,
  simulator_booking_id uuid REFERENCES simulator_bookings(id) ON DELETE SET NULL,
  due_on date,
  required_passes smallint NOT NULL DEFAULT 1 CHECK (required_passes BETWEEN 1 AND 20),
  note varchar(200),
  status varchar(12) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'cancelled')),
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX simulator_assignments_student ON simulator_assignments (organization_id, student_id, status);
CREATE TABLE simulator_sessions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  scenario_id uuid NOT NULL REFERENCES simulator_scenarios(id),
  assignment_id uuid REFERENCES simulator_assignments(id) ON DELETE SET NULL,
  simulator_booking_id uuid REFERENCES simulator_bookings(id) ON DELETE SET NULL,
  client_session_id varchar(64) NOT NULL,
  source varchar(10) NOT NULL CHECK (source IN ('web', 'cockpit')),
  station_id varchar(64),
  scenario_key varchar(80) NOT NULL,
  scenario_version varchar(20) NOT NULL,
  ruleset_key varchar(80) NOT NULL,
  ruleset_version varchar(20) NOT NULL,
  started_at timestamptz NOT NULL,
  duration_s integer NOT NULL CHECK (duration_s BETWEEN 0 AND 14400),
  points integer NOT NULL CHECK (points >= 0),
  passed boolean NOT NULL,
  content_hash char(64) NOT NULL,
  replay_meta jsonb,
  received_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (organization_id, client_session_id)
);
CREATE INDEX simulator_sessions_student ON simulator_sessions (organization_id, student_id, started_at DESC);
CREATE TABLE simulator_violations (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  session_id uuid NOT NULL REFERENCES simulator_sessions(id) ON DELETE CASCADE,
  type varchar(60) NOT NULL,
  t_s numeric(8,2) NOT NULL CHECK (t_s >= 0),
  z_m numeric(10,2),
  points smallint NOT NULL CHECK (points >= 0),
  note varchar(200)
);
CREATE INDEX simulator_violations_session ON simulator_violations (organization_id, session_id);
CREATE INDEX simulator_violations_type ON simulator_violations (organization_id, type);
CREATE TABLE driving_sessions (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  enrollment_id uuid REFERENCES enrollments(id) ON DELETE SET NULL,
  instructor_id uuid REFERENCES instructors(id) ON DELETE SET NULL,
  vehicle_id uuid REFERENCES vehicles(id) ON DELETE SET NULL,
  lesson_id uuid REFERENCES lessons(id) ON DELETE SET NULL,
  driven_on date NOT NULL,
  duration_minutes integer NOT NULL CHECK (duration_minutes BETWEEN 1 AND 600),
  route_notes varchar(300),
  topics jsonb NOT NULL DEFAULT '[]',
  skill_ratings jsonb NOT NULL DEFAULT '{}',
  notes varchar(1000),
  instructor_signed_at timestamptz,
  instructor_signed_by uuid REFERENCES users(id) ON DELETE SET NULL,
  signature_hash char(64),
  student_signed_at timestamptz,
  student_signed_by uuid REFERENCES users(id) ON DELETE SET NULL,
  created_by uuid REFERENCES users(id) ON DELETE SET NULL,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX driving_sessions_lesson ON driving_sessions (organization_id, lesson_id) WHERE lesson_id IS NOT NULL;
CREATE INDEX driving_sessions_student ON driving_sessions (organization_id, student_id, driven_on DESC);
CREATE TABLE real_exam_records (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  student_id uuid NOT NULL REFERENCES students(id) ON DELETE CASCADE,
  enrollment_id uuid REFERENCES enrollments(id) ON DELETE SET NULL,
  exam_id uuid REFERENCES exams(id) ON DELETE SET NULL,
  kind varchar(10) NOT NULL CHECK (kind IN ('theory', 'driving')),
  attempt_no smallint NOT NULL DEFAULT 1 CHECK (attempt_no BETWEEN 1 AND 50),
  taken_on date NOT NULL,
  result varchar(10) NOT NULL CHECK (result IN ('passed', 'failed', 'absent')),
  score integer CHECK (score IS NULL OR score >= 0),
  committee_ref varchar(60),
  note varchar(300),
  recorded_by uuid REFERENCES users(id) ON DELETE SET NULL,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX real_exam_records_student ON real_exam_records (organization_id, student_id, taken_on DESC);
ALTER TABLE simulator_scenarios ENABLE ROW LEVEL SECURITY;
ALTER TABLE simulator_scenarios FORCE ROW LEVEL SECURITY;
CREATE POLICY simulator_scenarios_tenant_isolation ON simulator_scenarios USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE simulator_scenario_versions ENABLE ROW LEVEL SECURITY;
ALTER TABLE simulator_scenario_versions FORCE ROW LEVEL SECURITY;
CREATE POLICY simulator_scenario_versions_tenant_isolation ON simulator_scenario_versions USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE simulator_assignments ENABLE ROW LEVEL SECURITY;
ALTER TABLE simulator_assignments FORCE ROW LEVEL SECURITY;
CREATE POLICY simulator_assignments_tenant_isolation ON simulator_assignments USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE simulator_sessions ENABLE ROW LEVEL SECURITY;
ALTER TABLE simulator_sessions FORCE ROW LEVEL SECURITY;
CREATE POLICY simulator_sessions_tenant_isolation ON simulator_sessions USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE simulator_violations ENABLE ROW LEVEL SECURITY;
ALTER TABLE simulator_violations FORCE ROW LEVEL SECURITY;
CREATE POLICY simulator_violations_tenant_isolation ON simulator_violations USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE driving_sessions ENABLE ROW LEVEL SECURITY;
ALTER TABLE driving_sessions FORCE ROW LEVEL SECURITY;
CREATE POLICY driving_sessions_tenant_isolation ON driving_sessions USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE real_exam_records ENABLE ROW LEVEL SECURITY;
ALTER TABLE real_exam_records FORCE ROW LEVEL SECURITY;
CREATE POLICY real_exam_records_tenant_isolation ON real_exam_records USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid) WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
ALTER TABLE exam_requirement_settings ADD COLUMN min_simulator_passed_sessions integer CHECK (min_simulator_passed_sessions >= 0);

-- Sekcija 84: legal_acceptances (pristanak na uslove i politiku privatnosti pri registraciji; globalna identitetska tabela bez RLS, vidi migraciju 084).
CREATE TABLE legal_acceptances (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    user_id uuid NOT NULL,
    version character varying(40) NOT NULL,
    documents jsonb DEFAULT '[]'::jsonb NOT NULL,
    source character varying(30) NOT NULL,
    accepted_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT legal_acceptances_source_check CHECK (((source)::text = ANY ((ARRAY['demo_registration'::character varying, 'school_invite'::character varying])::text[])))
);
ALTER TABLE ONLY legal_acceptances
    ADD CONSTRAINT legal_acceptances_pkey PRIMARY KEY (id);
ALTER TABLE ONLY legal_acceptances
    ADD CONSTRAINT legal_acceptances_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
CREATE INDEX legal_acceptances_user ON legal_acceptances (user_id, accepted_at);

-- Sekcija 83: integracija 2026-12 (geo gradovi: migracija 000099 u app/Support/Geo i 083; evidencija rotacije e-pošte: 082; naplata pretplate: 090). DDL izveden iz migrirane baze.
CREATE TABLE geo_cities (
    id bigint NOT NULL,
    geonames_id bigint NOT NULL,
    country_code character(2) NOT NULL,
    region_id bigint,
    area_code character varying(20),
    name character varying(255) NOT NULL,
    name_cyr character varying(255),
    name_en character varying(255),
    kind character varying(20) NOT NULL,
    postal_code character varying(12),
    lat double precision,
    lon double precision,
    population integer,
    aliases text,
    search text NOT NULL,
    is_active boolean DEFAULT true NOT NULL
);
CREATE SEQUENCE geo_cities_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
ALTER SEQUENCE geo_cities_id_seq OWNED BY geo_cities.id;
CREATE TABLE geo_countries (
    code character(2) NOT NULL,
    iso3 character(3),
    name_sr character varying(255),
    name_sr_cyrl character varying(255),
    name_bs character varying(255),
    name_hr character varying(255),
    name_en character varying(255),
    phone_code character varying(8),
    currency_code character(3),
    currency_name character varying(40),
    geonames_id bigint,
    separate_mode_only boolean DEFAULT false NOT NULL
);
CREATE TABLE geo_regions (
    id bigint NOT NULL,
    code character varying(40) NOT NULL,
    country_code character(2) NOT NULL,
    parent_id bigint,
    type character varying(20) NOT NULL,
    name character varying(255) NOT NULL,
    name_cyr character varying(255),
    name_en character varying(255),
    area_code character varying(20),
    geonames_id bigint,
    wikidata_id character varying(20),
    lat double precision,
    lon double precision,
    population integer
);
CREATE SEQUENCE geo_regions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
ALTER SEQUENCE geo_regions_id_seq OWNED BY geo_regions.id;
CREATE TABLE mail_rotation_stats (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    provider character varying(40) NOT NULL,
    bucket_hour timestamp(0) with time zone NOT NULL,
    priority character varying(16) NOT NULL,
    outcome character varying(40) NOT NULL,
    count integer DEFAULT 0 NOT NULL,
    duration_ms_total bigint DEFAULT '0'::bigint NOT NULL,
    created_at timestamp(0) with time zone,
    updated_at timestamp(0) with time zone
);
CREATE TABLE payment_webhook_events (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    driver character varying(16) NOT NULL,
    event_id character varying(120) NOT NULL,
    payment_id uuid,
    outcome character varying(24) NOT NULL,
    received_at timestamp with time zone DEFAULT now() NOT NULL
);
CREATE TABLE subscription_payments (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    organization_id uuid NOT NULL,
    plan_code character varying(100) NOT NULL,
    period_months smallint DEFAULT 1 NOT NULL,
    driver character varying(16) NOT NULL,
    status character varying(12) DEFAULT 'pending'::character varying NOT NULL,
    amount_minor bigint NOT NULL,
    currency character(3) NOT NULL,
    reference_number character varying(40) NOT NULL,
    provider_reference character varying(120),
    due_on date,
    paid_at timestamp with time zone,
    confirmed_by_user_id uuid,
    confirmation_note text,
    last_reminded_at timestamp with time zone,
    refunded_amount_minor bigint DEFAULT 0 NOT NULL,
    created_by_user_id uuid,
    created_at timestamp with time zone DEFAULT now() NOT NULL,
    updated_at timestamp with time zone DEFAULT now() NOT NULL,
    CONSTRAINT subscription_payments_amount_minor_check CHECK ((amount_minor > 0)),
    CONSTRAINT subscription_payments_period_months_check CHECK (((period_months >= 1) AND (period_months <= 24))),
    CONSTRAINT subscription_payments_refunded_amount_minor_check CHECK ((refunded_amount_minor >= 0)),
    CONSTRAINT subscription_payments_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'paid'::character varying, 'failed'::character varying, 'cancelled'::character varying, 'refunded'::character varying])::text[])))
);
ALTER TABLE ONLY subscription_payments FORCE ROW LEVEL SECURITY;
ALTER TABLE ONLY geo_cities ALTER COLUMN id SET DEFAULT nextval('geo_cities_id_seq'::regclass);
ALTER TABLE ONLY geo_regions ALTER COLUMN id SET DEFAULT nextval('geo_regions_id_seq'::regclass);
ALTER TABLE ONLY geo_cities
    ADD CONSTRAINT geo_cities_geonames_id_unique UNIQUE (geonames_id);
ALTER TABLE ONLY geo_cities
    ADD CONSTRAINT geo_cities_pkey PRIMARY KEY (id);
ALTER TABLE ONLY geo_countries
    ADD CONSTRAINT geo_countries_pkey PRIMARY KEY (code);
ALTER TABLE ONLY geo_regions
    ADD CONSTRAINT geo_regions_code_unique UNIQUE (code);
ALTER TABLE ONLY geo_regions
    ADD CONSTRAINT geo_regions_pkey PRIMARY KEY (id);
ALTER TABLE ONLY mail_rotation_stats
    ADD CONSTRAINT mail_rotation_stats_pkey PRIMARY KEY (id);
ALTER TABLE ONLY mail_rotation_stats
    ADD CONSTRAINT mail_rotation_stats_unique UNIQUE (provider, bucket_hour, priority, outcome);
ALTER TABLE ONLY payment_webhook_events
    ADD CONSTRAINT payment_webhook_events_driver_event_id_key UNIQUE (driver, event_id);
ALTER TABLE ONLY payment_webhook_events
    ADD CONSTRAINT payment_webhook_events_pkey PRIMARY KEY (id);
ALTER TABLE ONLY subscription_payments
    ADD CONSTRAINT subscription_payments_pkey PRIMARY KEY (id);
ALTER TABLE ONLY subscription_payments
    ADD CONSTRAINT subscription_payments_reference_number_key UNIQUE (reference_number);
CREATE INDEX geo_cities_country_code_area_code_index ON geo_cities USING btree (country_code, area_code);
CREATE INDEX geo_cities_country_code_population_index ON geo_cities USING btree (country_code, population);
CREATE INDEX geo_cities_name_index ON geo_cities USING btree (name);
CREATE INDEX geo_cities_region_id_index ON geo_cities USING btree (region_id);
CREATE INDEX geo_regions_country_code_index ON geo_regions USING btree (country_code);
CREATE INDEX geo_regions_country_code_type_index ON geo_regions USING btree (country_code, type);
CREATE INDEX geo_regions_parent_id_index ON geo_regions USING btree (parent_id);
CREATE INDEX mail_rotation_stats_bucket_hour_index ON mail_rotation_stats USING btree (bucket_hour);
CREATE INDEX subscription_payments_due ON subscription_payments USING btree (driver, status, due_on);
CREATE UNIQUE INDEX subscription_payments_one_pending ON subscription_payments USING btree (organization_id) WHERE ((status)::text = 'pending'::text);
CREATE INDEX subscription_payments_org ON subscription_payments USING btree (organization_id, status);
ALTER TABLE ONLY subscription_payments
    ADD CONSTRAINT subscription_payments_confirmed_by_user_id_fkey FOREIGN KEY (confirmed_by_user_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE ONLY subscription_payments
    ADD CONSTRAINT subscription_payments_created_by_user_id_fkey FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE ONLY subscription_payments
    ADD CONSTRAINT subscription_payments_organization_id_fkey FOREIGN KEY (organization_id) REFERENCES organizations(id);
ALTER TABLE subscription_payments ENABLE ROW LEVEL SECURITY;
CREATE POLICY subscription_payments_scope ON subscription_payments USING (((current_setting('autoskola.platform_operations'::text, true) = 'enabled'::text) OR (organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid))) WITH CHECK (((current_setting('autoskola.platform_operations'::text, true) = 'enabled'::text) OR (organization_id = (NULLIF(current_setting('autoskola.organization_id'::text, true), ''::text))::uuid)));
ALTER TABLE organizations ADD COLUMN city_id bigint;
ALTER TABLE directory_profiles ADD COLUMN city_id bigint;
ALTER TABLE ONLY organizations
    ADD CONSTRAINT organizations_city_id_foreign FOREIGN KEY (city_id) REFERENCES geo_cities(id) ON DELETE SET NULL;
ALTER TABLE ONLY directory_profiles
    ADD CONSTRAINT directory_profiles_city_id_foreign FOREIGN KEY (city_id) REFERENCES geo_cities(id) ON DELETE SET NULL;

-- Fiskalizacija (OFS, Republika Srpska): migracija 0001_01_01_000091
-- Fiskalizacija (OFS, Republika Srpska) — migracija 0001_01_01_000091. Sve tabele su tenant-scoped
-- sa FORCE RLS. U fiskalnim tabelama NEMA podataka o polazniku: samo nazivi usluga, iznosi, brojevi
-- fiskalnih racuna i stanje uredjaja. Tajna (API kljuc uredjaja) je sifrovana u aplikaciji
-- (Laravel `encrypted`), u bazi je samo sifrat.

-- Postavke fiskalizacije po skoli. mode=off: nista se ne salje (postojeci rezim
-- "external_device"). api_key_enc je sifrat; kljuc se nikad ne vraca u UI ni log.
CREATE TABLE fiscal_settings (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL UNIQUE REFERENCES organizations(id),
  jurisdiction text NOT NULL DEFAULT 'ba-srp' CHECK (jurisdiction IN ('ba-srp')),
  mode text NOT NULL DEFAULT 'off' CHECK (mode IN ('off','optional','required')),
  transport text NOT NULL DEFAULT 'local' CHECK (transport IN ('local','cloud')),
  base_url text,
  api_key_enc text,
  device_serial text,
  cashier text,
  default_tax_label text,
  receipt_layout text NOT NULL DEFAULT 'Slip' CHECK (receipt_layout IN ('Slip','Invoice')),
  image_format text NOT NULL DEFAULT 'Png' CHECK (image_format IN ('Png','Pdf','Html')),
  training_mode boolean NOT NULL DEFAULT false,
  device_state jsonb,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now()
);

-- Stabilan numericki kod stavke kataloga (OFS GTIN, 8-14 znakova = code_number dopunjen nulama).
-- price_item_id NULL = genericki kod za racune bez stavki. tax_label je opciono prepisivanje
-- oznake po usluzi (mora postojati u statusu uredjaja); fiscal_name opciono prepisuje naziv.
CREATE TABLE fiscal_item_codes (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  price_item_id uuid REFERENCES price_items(id),
  code_number bigint GENERATED BY DEFAULT AS IDENTITY NOT NULL UNIQUE,
  fiscal_name text,
  tax_label text,
  created_at timestamptz NOT NULL DEFAULT now(),
  CHECK (code_number BETWEEN 1 AND 99999999999999)
);
CREATE UNIQUE INDEX fiscal_item_codes_item_uidx ON fiscal_item_codes (organization_id, price_item_id) WHERE price_item_id IS NOT NULL;
CREATE UNIQUE INDEX fiscal_item_codes_generic_uidx ON fiscal_item_codes (organization_id) WHERE price_item_id IS NULL;

-- Outbox: jedan red po fiskalnom zahtjevu. HTTP poziv nikad nije unutar transakcije domena.
-- request_id = OFS zaglavlje RequestId (32 hex znaka). payload = neutralni zahtjev (nazivi usluga,
-- kodovi, iznosi, placanja, referenca) — bez podataka o polazniku.
CREATE TABLE fiscal_outbox (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  invoice_id uuid NOT NULL REFERENCES invoices(id),
  kind text NOT NULL CHECK (kind IN ('sale','refund','copy','training')),
  idempotency_key text NOT NULL UNIQUE,
  request_id text NOT NULL UNIQUE CHECK (request_id ~ '^[A-Za-z0-9]{1,32}$'),
  status text NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','sent','failed','needs_reconcile')),
  payload jsonb NOT NULL,
  attempts integer NOT NULL DEFAULT 0,
  post_attempts integer NOT NULL DEFAULT 0,
  next_attempt_at timestamptz,
  locked_until timestamptz,
  posted_at timestamptz,
  last_attempt_at timestamptz,
  last_error_class text,
  sent_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(),
  updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX fiscal_outbox_due_idx ON fiscal_outbox (status, next_attempt_at);
CREATE INDEX fiscal_outbox_invoice_idx ON fiscal_outbox (invoice_id);
CREATE INDEX fiscal_outbox_org_idx ON fiscal_outbox (organization_id, status);

-- Fiskalni racuni (odgovor uredjaja). `journal` se NAMJERNO ne cuva: OFS zabranjuje stampu tog
-- polja. image = izgled racuna iz odgovora (jedini dozvoljen za stampu/PDF).
CREATE TABLE fiscal_receipts (
  id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
  organization_id uuid NOT NULL REFERENCES organizations(id),
  invoice_id uuid NOT NULL REFERENCES invoices(id),
  outbox_id uuid NOT NULL UNIQUE REFERENCES fiscal_outbox(id),
  jurisdiction text NOT NULL,
  kind text NOT NULL CHECK (kind IN ('sale','refund','copy','training')),
  request_id text NOT NULL,
  fiscal_number text NOT NULL,
  counter text,
  total_amount numeric(12,2),
  issued_at timestamptz,
  verification_url text,
  qr_code text,
  signature text,
  signed_by text,
  device_serial text,
  tin text,
  tax_group_revision integer,
  tax_items jsonb NOT NULL DEFAULT '[]',
  messages text,
  image_format text,
  image text,
  print_error boolean NOT NULL DEFAULT false,
  referent_number text,
  referent_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX fiscal_receipts_number_uidx ON fiscal_receipts (organization_id, fiscal_number);
CREATE INDEX fiscal_receipts_invoice_idx ON fiscal_receipts (invoice_id);

ALTER TABLE fiscal_settings ENABLE ROW LEVEL SECURITY;
ALTER TABLE fiscal_settings FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON fiscal_settings
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

ALTER TABLE fiscal_item_codes ENABLE ROW LEVEL SECURITY;
ALTER TABLE fiscal_item_codes FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON fiscal_item_codes
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

ALTER TABLE fiscal_outbox ENABLE ROW LEVEL SECURITY;
ALTER TABLE fiscal_outbox FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON fiscal_outbox
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);

ALTER TABLE fiscal_receipts ENABLE ROW LEVEL SECURITY;
ALTER TABLE fiscal_receipts FORCE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON fiscal_receipts
  USING (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid)
  WITH CHECK (organization_id = NULLIF(current_setting('autoskola.organization_id', true), '')::uuid);
