-- Wegwerf-Datenbank mit Fixtures: Konto abonniert vor 3 Tagen, die Wunschadresse gestern abgemeldet.
UPDATE user SET email='user@endlech.lu', marketing_consent_at=NOW()-INTERVAL 3 DAY, pending_email='neu@endlech.lu', pending_email_token='ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69', pending_email_token_expires_at=NOW()+INTERVAL 1 DAY WHERE id=2;
DELETE FROM marketing_contact WHERE email IN ('user@endlech.lu','neu@endlech.lu');
INSERT INTO marketing_contact (email,locale,origin,consent_at,revoked_at,sync_state,synced_at,attempts,created_at,updated_at) VALUES
('user@endlech.lu','de','account',NOW()-INTERVAL 3 DAY,NULL,'synced',NOW()-INTERVAL 3 DAY,0,NOW(),NOW()),
('neu@endlech.lu','de','app',NOW()-INTERVAL 9 DAY,NOW()-INTERVAL 1 DAY,'synced',NOW()-INTERVAL 9 DAY,0,NOW(),NOW());
