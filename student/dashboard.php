<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../classes/Assignment.php';

// Login check
requireLogin();

// Admin redirect
if (currentUserRole() === 'admin') {
    redirect(BASE_URL . '/admin/dashboard.php');
}

// Student name & assignments
$studentName = $_SESSION['full_name'] ?? 'Student';
$userId = (int) currentUserId();

$assignmentModel = new Assignment();
$assignments = $assignmentModel->getAllByUserId($userId);

// Calculate statistics
$totalAssignments = count($assignments);
$pendingAssignments = 0;
$inProgressAssignments = 0;
$completedAssignments = 0;
$courseCounts = [];

foreach ($assignments as $item) {
    $status = $item['status'] ?? 'Pending';
    if ($status === 'Completed') {
        $completedAssignments++;
    } elseif ($status === 'In Progress') {
        $inProgressAssignments++;
    } else {
        $pendingAssignments++;
    }

    $courseLabel = !empty($item['course_code']) ? $item['course_code'] : 'Unassigned';
    $courseCounts[$courseLabel] = ($courseCounts[$courseLabel] ?? 0) + 1;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | AssignTrack</title>

    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .charts-section {
            margin-top: 28px;
        }
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 14px;
        }
        .chart-card {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .chart-card h3 {
            margin-top: 0;
            margin-bottom: 14px;
            font-size: 16px;
        }
    </style>
</head>

<body>

    <div class="dashboard-container">

        <!-- Sidebar -->
        <aside class="sidebar">

            <div class="logo">
                <h2>AssignTrack</h2>
                <p>Student Portal</p>
            </div>

            <!-- Navigation -->
            <nav class="sidebar-nav">

                <a href="dashboard.php" class="active">
                    Dashboard
                </a>

                <a href="assignments.php">
                    My Assignments
                </a>

                <a href="#deadlines">
                    Deadlines
                </a>

            </nav>

            <!-- Logout -->
            <div class="sidebar-bottom">

                <form action="<?= e(BASE_URL) ?>/logout.php" method="POST">

                    <?= csrfField() ?>

                    <button type="submit" class="logout-btn">
                        Logout
                    </button>

                </form>

            </div>

        </aside>


        <!-- Main Content -->
        <main class="main-content">

            <!-- Welcome Section -->
            <section class="welcome-section">

                <div>
                    <h1>
                        Welcome, <?= e($studentName) ?>!
                    </h1>

                    <p>
                        Manage your assignments and track your deadlines.
                    </p>
                </div>

            </section>


            <!-- Success Message -->
            <?php if (isset($_GET['success'])): ?>

                <div class="success-message">
                    Assignment saved successfully!
                </div>

            <?php endif; ?>


            <!-- Overview -->
            <section id="overview" class="overview-section">

                <h2>Overview</h2>

                <div class="stats-container">

                    <div class="stat-card">
                        <h3>Total Assignments</h3>
                        <p><?= $totalAssignments ?></p>
                    </div>

                    <div class="stat-card">
                        <h3>Pending Assignments</h3>
                        <p><?= $pendingAssignments ?></p>
                    </div>

                    <div class="stat-card">
                        <h3>Completed Assignments</h3>
                        <p><?= $completedAssignments ?></p>
                    </div>

                </div>

            </section>


            <!-- Charts -->
            <section class="charts-section">

                <h2>Visual Summary</h2>

                <div class="charts-grid">

                    <div class="chart-card">
                        <h3>Assignments by Status</h3>
                        <canvas id="statusChart"></canvas>
                    </div>

                    <div class="chart-card">
                        <h3>Assignments by Course</h3>
                        <canvas id="courseChart"></canvas>
                    </div>

                </div>

            </section>


            <!-- Quick Actions -->
            <section class="quick-actions">

                <h2>Quick Actions</h2>

                <div class="action-container">

                    <div class="action-card">

                        <h3>My Assignments</h3>

                        <p>
                            View and manage all your assignments.
                        </p>

                        <a href="assignments.php" class="action-btn">
                            View Assignments
                        </a>

                    </div>


                    <div class="action-card">

                        <h3>Add Assignment</h3>

                        <p>
                            Create a new assignment and set its deadline.
                        </p>

                        <a href="add_assignment.php" class="action-btn">
                            Add New Assignment
                        </a>

                    </div>


                    <div class="action-card" id="deadlines">

                        <h3>Deadlines</h3>

                        <p>
                            Keep track of your upcoming deadlines.
                        </p>

                        <a href="assignments.php" class="action-btn">
                            View Deadlines
                        </a>

                    </div>

                </div>

            </section>


            <!-- Footer -->
            <footer class="dashboard-footer">

                <p>
                    &copy; <?= date('Y') ?> AssignTrack.
                    All rights reserved.
                </p>

            </footer>

        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'In Progress', 'Completed'],
                    datasets: [{
                        data: [
                            <?= (int) $pendingAssignments ?>,
                            <?= (int) $inProgressAssignments ?>,
                            <?= (int) $completedAssignments ?>
                        ],
                        backgroundColor: ['#f59e0b', '#3b82f6', '#10b981']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        const courseCtx = document.getElementById('courseChart');
        if (courseCtx) {
            new Chart(courseCtx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_keys($courseCounts)) ?>,
                    datasets: [{
                        label: 'Assignments',
                        data: <?= json_encode(array_values($courseCounts)) ?>,
                        backgroundColor: '#2563eb',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    </script>

</body>
</html>