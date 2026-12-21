
<?php

/**
 * Record an administrative activity.
 *
 * @param PDO    $pdo
 * @param int    $adminUserId
 * @param string $actionType
 * @param string $targetTable
 * @param int|null $targetId
 * @param mixed  $oldValue
 * @param mixed  $newValue
 * @param string $details
 */

function auditLog(
    PDO $pdo,
    int $adminUserId,
    string $actionType,
    string $targetTable,
    ?int $targetId,
    $oldValue,
    $newValue,
    string $details
) {
    try {
        $sql = "INSERT INTO admin_audit_logs
                (
                    admin_user_id,
                    action_type,
                    target_table,
                    target_id,
                    old_value,
                    new_value,
                    details,
                    created_at
                )
                VALUES
                (
                    :admin_id,
                    :action_type,
                    :target_table,
                    :target_id,
                    :old_value,
                    :new_value,
                    :details,
                    NOW()
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':admin_id'    => $adminUserId,
            ':action_type' => $actionType,
            ':target_table'=> $targetTable,
            ':target_id'   => $targetId,
            ':old_value'   => $oldValue,
            ':new_value'   => $newValue,
            ':details'     => $details
        ]);

        return true;

    } catch (PDOException $e) {

        error_log("Audit logging failed: " . $e->getMessage());

        return false;
    }
}
