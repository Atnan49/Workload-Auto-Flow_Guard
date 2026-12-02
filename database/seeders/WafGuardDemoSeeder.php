<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat Seeder: Database\Seeders\WafGuardDemoSeeder
 * - Seed 2 workspace utama:
 *   1) Demo Template (`slug = 'demo-template'`, `is_demo = true`, `demo_template = true`)
 *   2) Primary Company (`slug = 'nusashop'`, `is_demo = false`, `demo_template = false`)
 * - Seed minimal 5 member lintas divisi di tiap workspace:
 *   Andi (Backend / IT), Budi (Support / IT, is_standby=true), Citra (Frontend / Creative),
 *   Dina (CS Lead / Operations), Eko (Finance Ops / Finance).
 * - Seed akun login company untuk mode auth:
 *   lead@nusashop.test (role: lead), cs@nusashop.test (role: cs), budi@nusashop.test (role: member, linked ke Budi).
 * - Seed 3-4 tiket awal realistis + decision_logs agar Control Room & Audit langsung hidup.
 */
