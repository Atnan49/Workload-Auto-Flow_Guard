<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * File route khusus action POST Demo & Auth (terpisah dari routes/web.php milik Wibi
 * agar Atnan dan Wibi tidak pernah bentrok di file route yang sama):
 * - POST /demo/enter -> [DemoEntryController::class, 'enter'] (name: demo.enter)
 * - POST /demo/reset -> [DemoEntryController::class, 'reset'] (name: demo.reset)
 * - POST /login      -> [AuthController::class, 'login'] (name: auth.login.submit)
 * - POST /logout     -> [AuthController::class, 'logout'] (name: auth.logout)
 */
