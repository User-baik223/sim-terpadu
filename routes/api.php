<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SimTerpaduController;
use App\Http\Controllers\Api\DssController;
use App\Http\Controllers\Api\ExpertSystemController;
use App\Http\Controllers\Api\ExecutiveInfoController;

Route::prefix('v1')->group(function () {
    // Akses minimal: User (Pelanggan / Semua Role)
    Route::middleware('role.min:user')->group(function () {
        // 1. Mengambil seluruh state & KPI Manajer (TPS + OAS + KMS)
        Route::get('/state', [SimTerpaduController::class, 'getFullState']);

        // 2. Modul TPS: Proses Checkout / Transaksi POS Atomik
        Route::post('/tps/checkout', [SimTerpaduController::class, 'storeTransaction']);
    });

    // Akses minimal: Staff
    Route::middleware('role.min:staff')->group(function () {
        // 3. Modul OAS: Unggah Arsip & Pembuatan Tugas
        Route::post('/oas/documents', [SimTerpaduController::class, 'storeDocument']);
        Route::post('/oas/tasks', [SimTerpaduController::class, 'storeTask']);

        // 4. Modul KMS: Tambah Artikel
        Route::post('/kms/articles', [SimTerpaduController::class, 'storeArticle']);
        
        // 2b. Modul TPS: Tambah Stok / Restock Produk
        Route::patch('/tps/products/{id}/restock', [SimTerpaduController::class, 'restockProduct']);

        // 3. Modul OAS: Unggah Arsip & Pembuatan Tugas
        Route::post('/oas/documents', [SimTerpaduController::class, 'storeDocument']);
        Route::post('/oas/tasks', [SimTerpaduController::class, 'storeTask']);

        // 4. Modul KMS: Tambah Artikel
        Route::post('/kms/articles', [SimTerpaduController::class, 'storeArticle']);

        // 6. Modul Expert System (ES) - Baca & Diagnosis
        Route::get('/es/overview', [ExpertSystemController::class, 'overview']);
        Route::post('/es/diagnose', [ExpertSystemController::class, 'diagnose']);
    });

    // Akses minimal: Manajer
    Route::middleware('role.min:manajer')->group(function () {
        // 4. Modul KMS: Verifikasi Solusi
        Route::patch('/kms/feedbacks/{id}/verify', [SimTerpaduController::class, 'verifyFeedback']);

        // 5. Endpoint Decision Support System (DSS)
        Route::get('/dss/overview', [DssController::class, 'overview']);
        Route::post('/dss/simulate', [DssController::class, 'simulate']);
        Route::post('/dss/execute', [DssController::class, 'executeDecision']);

        // 6. Modul Expert System (ES) - Manajemen Rule & Eksekusi
        Route::post('/es/rules', [ExpertSystemController::class, 'storeRule']);
        Route::post('/es/execute', [ExpertSystemController::class, 'execute']);

        // 7. Modul Executive Information System (EIS)
        Route::get('/eis/overview', [ExecutiveInfoController::class, 'overview']);
        Route::get('/eis/drilldown', [ExecutiveInfoController::class, 'drilldown']);
        Route::post('/eis/targets', [ExecutiveInfoController::class, 'updateTarget']);
        Route::post('/eis/directives', [ExecutiveInfoController::class, 'storeDirective']);
        Route::patch('/eis/directives/{id}/status', [ExecutiveInfoController::class, 'updateDirectiveStatus']);
    });
});