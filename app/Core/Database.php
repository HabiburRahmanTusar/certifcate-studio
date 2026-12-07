<?php

namespace App\Core;

use PDO;
use App\Libraries\ImageOptimizer;

class Database
{
    /** @var PDO|null */
    private static $pdo = null;

    /**
     * @return PDO
     */
    public static function get()
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        if (!is_dir(STORAGE_PATH)) {
            mkdir(STORAGE_PATH, 0775, true);
        }

        $dbPath = STORAGE_PATH . '/database.sqlite';
        $isNew = !is_file($dbPath);

        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        self::$pdo = $pdo;
        self::initSchema($pdo);
        self::migrateSchema($pdo);

        if ($isNew || self::isEmpty($pdo)) {
            self::seedDefaults($pdo);
        } else {
            self::upgradeSeededDemo($pdo);
        }

        return self::$pdo;
    }

    protected static function initSchema(PDO $pdo)
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                email TEXT DEFAULT '',
                password_hash TEXT NOT NULL,
                display_name TEXT NOT NULL DEFAULT 'Administrator',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT
            );

            CREATE TABLE IF NOT EXISTS programs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                subtitle TEXT DEFAULT '',
                certificate_title TEXT NOT NULL DEFAULT 'CERTIFICATE OF PARTICIPATION',
                certificate_subtitle TEXT NOT NULL DEFAULT 'PROUDLY PRESENTED TO',
                body_text TEXT NOT NULL DEFAULT '',
                organizer_name TEXT NOT NULL DEFAULT '',
                event_date TEXT NOT NULL DEFAULT '',
                venue TEXT NOT NULL DEFAULT '',
                sl_prefix TEXT NOT NULL DEFAULT 'CERT',
                sl_padding INTEGER NOT NULL DEFAULT 4,
                template_style TEXT NOT NULL DEFAULT 'classic',
                primary_color TEXT NOT NULL DEFAULT '#192244',
                accent_color TEXT NOT NULL DEFAULT '#c9982d',
                logo_left TEXT DEFAULT '',
                logo_center TEXT DEFAULT '',
                logo_right TEXT DEFAULT '',
                background_image TEXT DEFAULT '',
                bg_opacity INTEGER NOT NULL DEFAULT 100,
                show_waves INTEGER NOT NULL DEFAULT 1,
                name_font TEXT NOT NULL DEFAULT 'script',
                layout_json TEXT DEFAULT '{}',
                show_qr INTEGER NOT NULL DEFAULT 1,
                allow_public_download INTEGER NOT NULL DEFAULT 1,
                email_subject TEXT DEFAULT '',
                email_body TEXT DEFAULT '',
                status TEXT NOT NULL DEFAULT 'active',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS program_signatories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                program_id INTEGER NOT NULL,
                sort_order INTEGER NOT NULL DEFAULT 1,
                name TEXT NOT NULL,
                title TEXT DEFAULT '',
                organization TEXT DEFAULT '',
                signature_image TEXT DEFAULT '',
                FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS participants (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                program_id INTEGER NOT NULL,
                full_name TEXT NOT NULL,
                certificate_name TEXT NOT NULL DEFAULT '',
                email TEXT DEFAULT '',
                phone TEXT DEFAULT '',
                organization TEXT DEFAULT '',
                designation TEXT DEFAULT '',
                role TEXT DEFAULT 'Participant',
                extra_info TEXT DEFAULT '',
                sl_code TEXT NOT NULL UNIQUE,
                approved INTEGER NOT NULL DEFAULT 0,
                approved_at TEXT DEFAULT NULL,
                emailed_at TEXT DEFAULT NULL,
                emailed_to TEXT DEFAULT '',
                last_mail_error TEXT DEFAULT '',
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE
            );

            CREATE INDEX IF NOT EXISTS idx_participants_program ON participants(program_id);
            CREATE INDEX IF NOT EXISTS idx_participants_sl ON participants(sl_code);
            CREATE INDEX IF NOT EXISTS idx_signatories_program ON program_signatories(program_id);

            CREATE TABLE IF NOT EXISTS custom_templates (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                template_style TEXT NOT NULL DEFAULT 'sqat',
                primary_color TEXT NOT NULL DEFAULT '#142b72',
                accent_color TEXT NOT NULL DEFAULT '#d49e2a',
                name_font TEXT NOT NULL DEFAULT 'script',
                show_waves INTEGER NOT NULL DEFAULT 1,
                bg_opacity INTEGER NOT NULL DEFAULT 100,
                background_image TEXT DEFAULT '',
                logo_left TEXT DEFAULT '',
                logo_center TEXT DEFAULT '',
                logo_right TEXT DEFAULT '',
                certificate_title TEXT DEFAULT '',
                certificate_subtitle TEXT DEFAULT '',
                body_text TEXT DEFAULT '',
                layout_json TEXT DEFAULT '{}',
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                email TEXT NOT NULL,
                token_hash TEXT NOT NULL,
                code_hash TEXT NOT NULL,
                expires_at TEXT NOT NULL,
                used_at TEXT DEFAULT NULL,
                created_at TEXT NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );
            CREATE INDEX IF NOT EXISTS idx_password_resets_user ON password_resets(user_id);
            CREATE INDEX IF NOT EXISTS idx_password_resets_token ON password_resets(token_hash);
        ");
    }

    protected static function migrateSchema(PDO $pdo)
    {
        $userCols = [];
        $uRows = $pdo->query("PRAGMA table_info(users)")->fetchAll();
        foreach ($uRows as $uRow) {
            if (!empty($uRow['name'])) {
                $userCols[$uRow['name']] = true;
            }
        }
        if (!isset($userCols['email'])) {
            $pdo->exec("ALTER TABLE users ADD COLUMN email TEXT DEFAULT ''");
        }

        $cols = [];
        $rows = $pdo->query("PRAGMA table_info(programs)")->fetchAll();
        foreach ($rows as $row) {
            if (!empty($row['name'])) {
                $cols[$row['name']] = true;
            }
        }

        $additions = [
            'logo_center' => "ALTER TABLE programs ADD COLUMN logo_center TEXT DEFAULT ''",
            'bg_opacity'  => "ALTER TABLE programs ADD COLUMN bg_opacity INTEGER NOT NULL DEFAULT 100",
            'show_waves'  => "ALTER TABLE programs ADD COLUMN show_waves INTEGER NOT NULL DEFAULT 1",
            'name_font'   => "ALTER TABLE programs ADD COLUMN name_font TEXT NOT NULL DEFAULT 'script'",
            'layout_json' => "ALTER TABLE programs ADD COLUMN layout_json TEXT DEFAULT '{}'",
        ];

        foreach ($additions as $col => $sql) {
            if (!isset($cols[$col])) {
                $pdo->exec($sql);
            }
        }
    }

    protected static function upgradeSeededDemo(PDO $pdo)
    {
        // Upgrade the default seeded sample program from classic -> sqat once if unmodified
        $stmt = $pdo->prepare("SELECT id, template_style, certificate_title FROM programs WHERE code = 'AIQE-2026' LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch();
        if ($row && $row['template_style'] === 'classic' && strtoupper((string)$row['certificate_title']) === 'CERTIFICATE OF PARTICIPATION') {
            $body = "has participated in the **{{program}}**\nheld on {{date}} at {{venue}}.\n\nThe participant attended keynote sessions, expert talks, panel discussions,\nand **two exclusive master classes** on the theme, **\"Quality in the Age of AI\"**.";
            $up = $pdo->prepare("
                UPDATE programs SET
                    template_style = 'sqat',
                    primary_color = '#142b72',
                    accent_color = '#d49e2a',
                    certificate_title = 'Certificate of Participation',
                    certificate_subtitle = 'THIS IS TO CERTIFY THAT',
                    body_text = ?,
                    name_font = 'script',
                    show_waves = 1,
                    bg_opacity = 100
                WHERE id = ?
            ");
            $up->execute([$body, (int)$row['id']]);
        }
    }

    protected static function isEmpty(PDO $pdo)
    {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        return $count === 0;
    }

    protected static function seedDefaults(PDO $pdo)
    {
        $now = date('Y-m-d H:i:s');

        // 1. Default admin user
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO users (username, password_hash, display_name, created_at, updated_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            'admin',
            password_hash('admin123', PASSWORD_DEFAULT),
            'Certificate Admin',
            $now,
            $now,
        ]);

        // 2. Default global settings
        $defaultSettings = [
            'org_name'             => 'Certificate Studio',
            'org_email'            => 'certificates@example.org',
            'org_website'          => '',
            'smtp_host'            => '',
            'smtp_port'            => '587',
            'smtp_encryption'      => 'tls',
            'smtp_username'        => '',
            'smtp_password'        => '',
            'mail_from_email'      => '',
            'mail_from_name'       => 'Certificate Studio',
            'default_email_subject'=> 'Your Certificate — {{program}} (SL: {{sl}})',
            'default_email_body'   => "Dear {{name}},\n\nCongratulations! Please find attached your official certificate for {{program}}.\n\nCertificate Serial: {{sl}}\nDate: {{date}}\nVenue: {{venue}}\nVerify Online: {{verify_url}}\n\nWarm regards,\n{{organizer}}",
        ];

        $setStmt = $pdo->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)");
        foreach ($defaultSettings as $k => $v) {
            $setStmt->execute([$k, $v]);
        }

        // 3. Seed 1 sample program if none exist
        $progCount = (int)$pdo->query("SELECT COUNT(*) FROM programs")->fetchColumn();
        if ($progCount === 0) {
            $sigDir = PUBLIC_PATH . '/uploads/signatures';
            if (!is_dir($sigDir)) {
                mkdir($sigDir, 0775, true);
            }

            $sig1Rel = 'uploads/signatures/demo_sig_1.png';
            $sig2Rel = 'uploads/signatures/demo_sig_2.png';
            if (class_exists('App\\Libraries\\ImageOptimizer')) {
                ImageOptimizer::createDemoSignature('A. Rahman', PUBLIC_PATH . '/' . $sig1Rel);
                ImageOptimizer::createDemoSignature('N. Sultana', PUBLIC_PATH . '/' . $sig2Rel);
            }

            $pStmt = $pdo->prepare("
                INSERT INTO programs (
                    code, name, subtitle, certificate_title, certificate_subtitle, body_text,
                    organizer_name, event_date, venue, sl_prefix, sl_padding, template_style,
                    primary_color, accent_color, show_waves, name_font, bg_opacity, layout_json,
                    show_qr, allow_public_download, email_subject, email_body, status, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)
            ");
            $pStmt->execute([
                'AIQE-2026',
                'AI Quality Engineering Workshop 2026',
                'National Hands-On Bootcamp on Software Quality & AI Testing',
                'Certificate of Participation',
                'THIS IS TO CERTIFY THAT',
                "has participated in the **{{program}}**\nheld on {{date}} at {{venue}}.\n\nThe participant attended keynote sessions, expert talks, panel discussions,\nand **two exclusive master classes** on the theme, **\"Quality in the Age of AI\"**.",
                'Bangladesh Software Testing Board (BSTB)',
                'December 15, 2026',
                'Dhaka Innovation Center',
                'AIQE-26',
                4,
                'sqat',
                '#142b72',
                '#d49e2a',
                1,
                'script',
                100,
                '{}',
                1,
                1,
                'Your Certificate for {{program}} (SL: {{sl}})',
                "Dear {{name}},\n\nThank you for attending {{program}}.\nYour official certificate PDF is attached.\n\nSerial Number: {{sl}}\nVerify Online: {{verify_url}}\n\nBest regards,\n{{organizer}}",
                $now,
                $now,
            ]);
            $programId = (int)$pdo->lastInsertId();

            $sStmt = $pdo->prepare("
                INSERT INTO program_signatories (program_id, sort_order, name, title, organization, signature_image)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $sStmt->execute([$programId, 1, 'Anisur Rahman', 'Program Chair', 'BSTB', $sig1Rel]);
            $sStmt->execute([$programId, 2, 'Nusrat Sultana', 'Chief Guest & Lead Mentor', 'Quality Hub BD', $sig2Rel]);

            $partStmt = $pdo->prepare("
                INSERT INTO participants (
                    program_id, full_name, certificate_name, email, phone, organization, designation,
                    role, sl_code, approved, approved_at, created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $partStmt->execute([
                $programId, 'Tahmid Hasan', 'Tahmid Hasan', 'tahmid@example.org', '+8801700000001',
                'Daffodil International University', 'Senior QA Engineer', 'Participant',
                'AIQE-26-0001', 1, $now, $now, $now,
            ]);
            $partStmt->execute([
                $programId, 'Farhana Akter', 'Farhana Akter', 'farhana@example.org', '+8801700000002',
                'Brain Station 23', 'Lead Automation Engineer', 'Speaker',
                'AIQE-26-0002', 1, $now, $now, $now,
            ]);
            $partStmt->execute([
                $programId, 'Rakibul Islam', 'Rakibul Islam', 'rakib@example.org', '+8801700000003',
                'TigerIT Bangladesh', 'QA Analyst', 'Participant',
                'AIQE-26-0003', 0, null, $now, $now,
            ]);
        }
    }

    public static function getSettings()
    {
        $pdo = self::get();
        $rows = $pdo->query("SELECT key, value FROM settings")->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['key']] = $row['value'];
        }
        return $out;
    }

    public static function saveSettings(array $pairs)
    {
        $pdo = self::get();
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
        foreach ($pairs as $k => $v) {
            $stmt->execute([(string)$k, (string)$v]);
        }
    }
}
