<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

class DashboardController
{
    public function index()
    {
        Auth::requireAdmin();
        $pdo = Database::get();

        $stats = [
            'programs'     => (int)$pdo->query("SELECT COUNT(*) FROM programs")->fetchColumn(),
            'participants' => (int)$pdo->query("SELECT COUNT(*) FROM participants")->fetchColumn(),
            'approved'     => (int)$pdo->query("SELECT COUNT(*) FROM participants WHERE approved = 1")->fetchColumn(),
            'emailed'      => (int)$pdo->query("SELECT COUNT(*) FROM participants WHERE emailed_at IS NOT NULL AND emailed_at != ''")->fetchColumn(),
        ];

        $programs = $pdo->query("
            SELECT
                p.*,
                (SELECT COUNT(*) FROM participants pt WHERE pt.program_id = p.id) AS total_participants,
                (SELECT COUNT(*) FROM participants pt WHERE pt.program_id = p.id AND pt.approved = 1) AS approved_count,
                (SELECT COUNT(*) FROM participants pt WHERE pt.program_id = p.id AND pt.emailed_at IS NOT NULL AND pt.emailed_at != '') AS emailed_count
            FROM programs p
            ORDER BY p.id DESC
            LIMIT 8
        ")->fetchAll();

        $recentCerts = $pdo->query("
            SELECT pt.*, pr.name AS program_name
            FROM participants pt
            INNER JOIN programs pr ON pr.id = pt.program_id
            WHERE pt.approved = 1
            ORDER BY pt.approved_at DESC, pt.id DESC
            LIMIT 8
        ")->fetchAll();

        $content = view('admin/dashboard', [
            'stats'       => $stats,
            'programs'    => $programs,
            'recentCerts' => $recentCerts,
        ]);

        echo view('layouts/admin', [
            'metaTitle' => 'Dashboard — Certificate Studio',
            'activeNav' => 'dashboard',
            'content'   => $content,
        ]);
    }
}
