-- Jam sesi lama tercampur UTC dan zona server. Susun ulang ke WIB dari kolom yang sudah benar.
-- Aman dijalankan ulang.
SET time_zone = '+07:00';
UPDATE capture_sessions s SET
  s.started_at = s.created_at,
  s.last_seen_at = COALESCE((SELECT MAX(p.last_seen) FROM payloads p JOIN endpoints e ON e.id = p.endpoint_id
    WHERE p.session_id = s.session_id AND e.project_id = s.project_id), s.last_seen_at);
-- Kode pairing dan hitungan percobaan berumur pendek; buang yang masih memakai jam lama.
DELETE FROM pairing_codes;
DELETE FROM auth_attempts;
