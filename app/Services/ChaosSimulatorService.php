<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\ChaosSimulatorService
 * - runPreset(Workspace $workspace, string $presetKey): array
 *   4 Skenario siap demo:
 *   1) 'night_storm'          -> set simulated_clock '22:30', suntikkan 1 bug kritis + 1 revisi palsu "urgent"
 *   2) 'daytime_deep_focus'   -> set simulated_clock '10:30', posisikan senior Deep Focus, suntik bug baru
 *   3) 'overloaded_revision'  -> set simulated_clock '15:00', bikin pemilik awal overload -> revisi besar di-REROUTE/TRIP
 *   4) 'cross_division_vip'   -> komplain VIP dari CS Desk dirutekan ke Operations/Finance
 */
