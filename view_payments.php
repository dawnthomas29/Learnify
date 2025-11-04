<?php
include '../Databaseconnection.php';
session_start();

// ------------------ MONTHLY REPORT DOWNLOAD ------------------
if (isset($_POST['report_month'])) {
    $month = $_POST['report_month'];
    $start_date = date('Y-m-01', strtotime($month));
    $end_date = date('Y-m-t', strtotime($month));

    // Fetch monthly payments
    $report_sql = "SELECT * FROM dummy_payments WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date' ORDER BY created_at DESC";
    $report_result = $conn->query($report_sql);

    if ($report_result->num_rows > 0) {
        // Set headers for download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="Payment_Report_' . $month . '.csv"');

        $output = fopen('php://output', 'w');
        // CSV header row
        fputcsv($output, ['ID', 'User ID', 'Course ID', 'Transaction ID', 'Amount', 'Status', 'Captured At']);

        // Output each row
        while ($row = $report_result->fetch_assoc()) {
            fputcsv($output, [
                $row['id'],
                $row['user_id'],
                $row['course_id'],
                $row['transaction_id'],
                $row['amount'],
                $row['status'],
                $row['created_at']
            ]);
        }

        fclose($output);
        exit();
    } else {
        echo "<script>alert('No payments found for the selected month');</script>";
    }
}

// ------------------ PAYMENT STATISTICS ------------------
$stats_sql = "SELECT 
                COUNT(*) AS total_payments,
                SUM(amount) AS total_amount,
                SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) AS success_count,
                SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS failed_count,
                AVG(amount) AS avg_amount
              FROM dummy_payments";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>View Payments - Admin Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .mt-5 {
            margin-left: 290px;
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="container mt-5">
        <h2 class="mb-4">Payments Overview</h2>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="card text-center bg-light p-2">
                    <h5>Total Payments</h5>
                    <p><?php echo $stats['total_payments'] ?? 0; ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center bg-success text-white p-2">
                    <h5>Successful Payments</h5>
                    <p><?php echo $stats['success_count'] ?? 0; ?></p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center bg-danger text-white p-2">
                    <h5>Failed Payments</h5>
                    <p><?php echo $stats['failed_count'] ?? 0; ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center bg-info text-white p-2">
                    <h5>Total Amount Received</h5>
                    <p>₹<?php echo number_format($stats['total_amount'] ?? 0, 2); ?></p>
                </div>
            </div>
        </div>

        <!-- Monthly Report Download -->
                    <div class="row mb-4">
            <div class="col-12">
                <!-- Full-width white section -->
                <div class="p-4 border rounded shadow-sm bg-light w-100">
                <form method="post" action="">
                    <div class="d-flex align-items-end justify-content-between flex-wrap gap-3">
                    <div style="min-width: 250px; max-width: 300px;">
                        <label for="report_month" class="form-label mb-2 fw-semibold">Select Month:</label>
                        <input 
                        type="month" 
                        id="report_month" 
                        name="report_month" 
                        class="form-control" 
                        required
                        >
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary mt-3">
                        <i class="bi bi-download me-1"></i> Download Report
                        </button>
                    </div>
                    </div>
                </form>
                </div>
            </div>
            </div>



        <!-- Payments Table -->
        <table class="table table-bordered table-striped">
            <thead class="thead-dark">
                <tr>
                    <th>ID</th>
                    <th>User ID</th>
                    <th>Course ID</th>
                    <th>Transaction ID</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Captured At</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT * FROM dummy_payments ORDER BY created_at DESC";
                $result = $conn->query($sql);

                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['user_id']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['course_id']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['transaction_id']) . "</td>";
                        echo "<td>₹" . number_format($row['amount'], 2) . "</td>";
                        echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='7'>No payments found.</td></tr>";
                }
                ?>
            </tbody>
        </table>

        <!-- Payment Chart -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="chart-container" style="background-color: #f8f9fa; padding: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.1);">
                    <canvas id="paymentChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart.js Script -->
    <script>
    const ctx = document.getElementById('paymentChart').getContext('2d');
    
    const gradient1 = ctx.createLinearGradient(0, 0, 0, 400);
    gradient1.addColorStop(0, 'rgba(54, 162, 235, 0.9)');
    gradient1.addColorStop(1, 'rgba(54, 162, 235, 0.3)');
    
    const gradient2 = ctx.createLinearGradient(0, 0, 0, 400);
    gradient2.addColorStop(0, 'rgba(75, 192, 192, 0.9)');
    gradient2.addColorStop(1, 'rgba(255, 255, 255, 1)');
    
    const gradient3 = ctx.createLinearGradient(0, 0, 0, 400);
    gradient3.addColorStop(0, 'rgba(255, 99, 132, 0.9)');
    gradient3.addColorStop(1, 'rgba(255, 99, 132, 0.3)');
    
    const paymentChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Total Payments', 'Successful Payments', 'Failed Payments'],
            datasets: [{
                label: 'Payment Statistics',
                data: [
                    <?php echo $stats['total_payments'] ?? 0; ?>,
                    <?php echo $stats['success_count'] ?? 0; ?>,
                    <?php echo $stats['failed_count'] ?? 0; ?>
                ],
                backgroundColor: [gradient1, gradient2, gradient3],
                borderColor: [
                    'rgba(54, 162, 235, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(255, 99, 132, 1)'
                ],
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
                barThickness: 50,
                maxBarThickness: 70
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            animation: {
                duration: 1500,
                easing: 'easeOutQuart'
            },
            plugins: {
                legend: { display: true, position: 'top' },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff'
                }
            },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } }
            }
        }
    });
    </script>
</body>
</html>
