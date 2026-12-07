<?php
/**
 * Helpers transaksi stok ruangan Screen. Panggil hanya di dalam PDO transaction.
 */
function inventory_record(PDO $pdo, int $materialId, string $type, float $qty, float $before, float $after, ?int $activityId, ?string $purpose, ?string $notes, ?int $userId, ?string $reference = null): int {
    $stmt = $pdo->prepare("INSERT INTO screen_material_transactions
        (material_id, transaction_type, quantity, stock_before, stock_after, activity_id, purpose, notes, user_id, reference_no)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$materialId, $type, $qty, $before, $after, $activityId, $purpose, $notes, $userId, $reference]);
    $transactionId = (int)$pdo->lastInsertId();
    $audit = $pdo->prepare('INSERT INTO audit_logs(user_id, action, detail) VALUES(?,?,?)');
    $audit->execute([$userId, 'screen_material_'.$type, 'Transaksi #'.$transactionId.' material #'.$materialId.' qty '.$qty.'; saldo '.$before.' -> '.$after.($activityId ? '; aktivitas #'.$activityId : '')]);
    return $transactionId;
}

/** Simpan pemakaian aktivitas secara atomik; mengganti pemakaian lama tanpa double deduction. */
function replace_activity_materials(PDO $pdo, int $activityId, array $materialIds, array $quantities, int $userId): void {
    $oldStmt = $pdo->prepare('SELECT material_id, quantity FROM activity_material_usages WHERE activity_id = ? ORDER BY material_id');
    $oldStmt->execute([$activityId]);
    $oldRows = $oldStmt->fetchAll();
    $old = [];
    foreach ($oldRows as $row) $old[(int)$row['material_id']] = (float)$row['quantity'];

    $new = [];
    foreach ($materialIds as $index => $rawId) {
        $materialId = filter_var($rawId, FILTER_VALIDATE_INT);
        $qty = isset($quantities[$index]) && is_numeric($quantities[$index]) ? (float)$quantities[$index] : 0;
        if (!$materialId || $materialId < 1 || !is_finite($qty) || $qty <= 0) {
            throw new RuntimeException('Pilih material dan masukkan jumlah pemakaian lebih dari nol.');
        }
        $new[$materialId] = ($new[$materialId] ?? 0) + $qty;
    }

    $ids = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
    sort($ids, SORT_NUMERIC);
    $stocks = [];
    if ($ids) {
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $lock = $pdo->prepare("SELECT material_id, stock_qty FROM screen_material_stock WHERE material_id IN ($marks) ORDER BY material_id FOR UPDATE");
        $lock->execute($ids);
        foreach ($lock->fetchAll() as $row) $stocks[(int)$row['material_id']] = (float)$row['stock_qty'];
    }
    foreach ($ids as $id) {
        if (!array_key_exists($id, $stocks)) throw new RuntimeException('Saldo ruangan untuk salah satu material belum tersedia. Jalankan migration atau hubungi administrator.');
        $availableAfterRestore = $stocks[$id] + ($old[$id] ?? 0);
        if (($new[$id] ?? 0) > $availableAfterRestore) {
            $nameStmt = $pdo->prepare('SELECT item_name, unit FROM materials WHERE id=?');
            $nameStmt->execute([$id]); $m = $nameStmt->fetch();
            throw new RuntimeException('Stok ruangan tidak mencukupi untuk '.($m['item_name'] ?? 'material').' (tersedia setelah koreksi: '.number_format($availableAfterRestore,2).' '.($m['unit'] ?? '').').');
        }
    }

    // Kembalikan pemakaian lama ke saldo terlebih dahulu, dengan jejak transaksi return.
    foreach ($old as $id => $qty) {
        $before = $stocks[$id]; $after = $before + $qty;
        $pdo->prepare('UPDATE screen_material_stock SET stock_qty=? WHERE material_id=?')->execute([$after, $id]);
        inventory_record($pdo, $id, 'return', $qty, $before, $after, $activityId, 'Koreksi pemakaian aktivitas', 'Pengembalian otomatis sebelum memperbarui pemakaian aktivitas.', $userId);
        $stocks[$id] = $after;
    }

    $pdo->prepare('DELETE FROM activity_material_usages WHERE activity_id=?')->execute([$activityId]);
    foreach ($new as $id => $qty) {
        $before = $stocks[$id]; $after = $before - $qty;
        if ($after < -0.00001) throw new RuntimeException('Stok material tidak boleh negatif.');
        $after = max(0, $after);
        $pdo->prepare('UPDATE screen_material_stock SET stock_qty=? WHERE material_id=?')->execute([$after, $id]);
        $txId = inventory_record($pdo, $id, 'use', $qty, $before, $after, $activityId, 'Pemakaian aktivitas harian', 'Pemakaian material pada aktivitas #'.$activityId, $userId);
        $ins = $pdo->prepare('INSERT INTO activity_material_usages(activity_id,material_id,quantity,transaction_id) VALUES(?,?,?,?)');
        $ins->execute([$activityId, $id, $qty, $txId]);
        $stocks[$id] = $after;
    }
}

/** Mengembalikan semua material ketika aktivitas dihapus; harus dalam transaksi. */
function restore_activity_materials(PDO $pdo, int $activityId, int $userId): void {
    $stmt = $pdo->prepare('SELECT material_id, quantity FROM activity_material_usages WHERE activity_id=? ORDER BY material_id');
    $stmt->execute([$activityId]); $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        $id = (int)$row['material_id']; $qty = (float)$row['quantity'];
        $lock = $pdo->prepare('SELECT stock_qty FROM screen_material_stock WHERE material_id=? FOR UPDATE');
        $lock->execute([$id]); $before = $lock->fetchColumn();
        if ($before === false) throw new RuntimeException('Saldo material ruangan tidak ditemukan.');
        $after = (float)$before + $qty;
        $pdo->prepare('UPDATE screen_material_stock SET stock_qty=? WHERE material_id=?')->execute([$after, $id]);
        inventory_record($pdo, $id, 'return', $qty, (float)$before, $after, $activityId, 'Penghapusan aktivitas', 'Stok dikembalikan otomatis karena aktivitas dihapus.', $userId);
    }
}
