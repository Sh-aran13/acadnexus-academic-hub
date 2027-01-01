-- migrations/002_registration_enhancement.sql
-- Incremental PostgreSQL migration for Student & Faculty Registration Enhancement

BEGIN;

-- 1. Add unique_code to users if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS unique_code VARCHAR(20);

-- Expand users.status check constraint to support pending & rejected
ALTER TABLE users DROP CONSTRAINT IF EXISTS users_status_check;
ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('active', 'inactive', 'suspended', 'pending', 'rejected'));

-- 2. Backfill unique_code for existing users using cryptographically random-like MD5/substr with AN prefix
DO $$
DECLARE
    u_rec RECORD;
    new_code VARCHAR(20);
    exists_count INT;
BEGIN
    FOR u_rec IN SELECT id FROM users WHERE unique_code IS NULL OR unique_code = '' LOOP
        LOOP
            new_code := 'AN' || UPPER(SUBSTRING(MD5(RANDOM()::TEXT || CLOCK_TIMESTAMP()::TEXT || u_rec.id::TEXT) FROM 1 FOR 6));
            SELECT COUNT(*) INTO exists_count FROM users WHERE unique_code = new_code;
            EXIT WHEN exists_count = 0;
        END LOOP;
        UPDATE users SET unique_code = new_code WHERE id = u_rec.id;
    END LOOP;
END $$;

-- 3. Apply UNIQUE and NOT NULL constraints on users.unique_code
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'users_unique_code_key'
    ) THEN
        ALTER TABLE users ADD CONSTRAINT users_unique_code_key UNIQUE (unique_code);
    END IF;
END $$;

ALTER TABLE users ALTER COLUMN unique_code SET NOT NULL;

-- 4. Update student_profiles: drop hardcoded defaults & add updated_at
ALTER TABLE student_profiles ALTER COLUMN cgpa DROP DEFAULT;
ALTER TABLE student_profiles ALTER COLUMN graduation_year DROP DEFAULT;
ALTER TABLE student_profiles ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- 5. Update faculty_profiles: drop hardcoded experience default & add missing columns
ALTER TABLE faculty_profiles ALTER COLUMN experience_years DROP DEFAULT;
ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL;
ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS research_interests TEXT DEFAULT NULL;
ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS linkedin_url VARCHAR(255) DEFAULT NULL;
ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS google_scholar_url VARCHAR(255) DEFAULT NULL;
ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS portfolio_url VARCHAR(255) DEFAULT NULL;
ALTER TABLE faculty_profiles ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- 6. Record migration
INSERT INTO schema_migrations (version, migration_name)
VALUES ('002_registration_enhancement', 'Student and Faculty Registration Enhancement')
ON CONFLICT (version) DO NOTHING;

COMMIT;
