<?php
// CLI smoke test: php scripts/smoke-mailer-validation.php

require_once __DIR__ . '/../app/mailer.php';

if (!petrova_mail_address_valid('member@example.com')) {
    fwrite(STDERR, "Valid mail address rejected.\n");
    exit(1);
}
if (petrova_mail_address_valid("attacker@example.com\r\nBcc: leak@example.com")) {
    fwrite(STDERR, "Mail header injection address accepted.\n");
    exit(1);
}

echo "Mailer validation smoke OK: valid address accepted, header injection blocked.\n";
