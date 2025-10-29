<?php
require_once 'includes/db_connect.php';

// Assuming you receive a leave request ID from POST or GET
if (isset($_POST['leave_id'])) {
    $leave_id = (int) $_POST['leave_id'];

    // Step 1: Fetch the leave request details
    $sql = "
        SELECT lr.id, lr.employee_id, lr.status, lr.num_days, 
               e.leave_balance 
        FROM leave_requests lr
        JOIN employees e ON lr.employee_id = e.id
        WHERE lr.id = ?
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $leave_id);
    $stmt->execute();
    $leave = $stmt->get_result()->fetch_assoc();

    if ($leave) {
        // Only proceed if it’s not already cancelled
        if (strtolower($leave['status']) !== 'cancelled') {

            // Step 2: Calculate the restored leave balance
            $new_balance = $leave['leave_balance'] + $leave['num_days'];

            // Step 3: Update employee balance
            $updateEmp = $conn->prepare("UPDATE employees SET leave_balance = ? WHERE id = ?");
            $updateEmp->bind_param("di", $new_balance, $leave['employee_id']);
            $updateEmp->execute();

            // Step 4: Update leave request status
            $updateLeave = $conn->prepare("
                UPDATE leave_requests 
                SET status = 'Cancelled', cancelled_at = NOW()
                WHERE id = ?
            ");
            $updateLeave->bind_param("i", $leave_id);
            $updateLeave->execute();

            echo json_encode([
                'success' => true,
                'message' => 'Leave cancelled successfully and balance restored.',
                'new_balance' => $new_balance
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'This leave request is already cancelled.'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Leave request not found.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request. Missing leave_id.'
    ]);
}
?>
