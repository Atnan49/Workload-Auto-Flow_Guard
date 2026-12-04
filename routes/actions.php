<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * File route khusus action POST Auth & Workspace (terpisah dari routes/web.php milik Wibi
 * agar Atnan dan Wibi tidak pernah bentrok di file route yang sama):
 * - POST /register   -> [AuthController::class, 'register'] (name: auth.register.submit)
 * - POST /login      -> [AuthController::class, 'login'] (name: auth.login.submit)
 * - POST /logout     -> [AuthController::class, 'logout'] (name: auth.logout)
 */
