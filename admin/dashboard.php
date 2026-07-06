<?php
require_once "auth.php";
require_once "../db.php";

$totalCompanies = 0;
$totalRequests = 0;
$successfulRequests = 0;
$failedRequests = 0;
$successRate = 0;
$limit = 10; // dashboard small list

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$offset = ($page - 1) * $limit;


/* Total Companies */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM companies 
");

if ($result && ($row = $result->fetch_assoc())) {
    $totalCompanies = (int)$row['total'];
} else {
    $totalCompanies = 0;
}
$totalPages = max(1, ceil($totalCompanies / $limit));
/* Total Requests */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM api_logs
");

if ($result) {
    $row = $result->fetch_assoc();
    $totalRequests = $row['total'];
}

/* Successful Requests */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM api_logs
    WHERE status='success'
");

if ($result) {
    $row = $result->fetch_assoc();
    $successfulRequests = $row['total'];
}

/* Failed Requests */
$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM api_logs
    WHERE status='failed'
");

if ($result) {
    $row = $result->fetch_assoc();
    $failedRequests = $row['total'];
}

/* Success Rate */
if ($totalRequests > 0) {
    $successRate = round(
        ($successfulRequests / $totalRequests) * 100,
        1
    );
}
$companies = $conn->prepare("
    SELECT * FROM companies
   order by  last_updated DESC, created_at DESC
    LIMIT ? OFFSET ?
");

$companies->bind_param("ii", $limit, $offset);
$companies->execute();
$companiesResult = $companies->get_result();

/* ===== RECENT ACTIVITY PAGINATION ===== */
$activityPage = isset($_GET['activity_page']) ? (int)$_GET['activity_page'] : 1;
if ($activityPage < 1) $activityPage = 1;
$activityOffset = ($activityPage - 1) * $limit;

$activityCountResult = $conn->query("SELECT COUNT(*) AS total FROM api_logs");
$activityCountRow = $activityCountResult->fetch_assoc();
$totalActivityLogs = (int)$activityCountRow['total'];
$activityTotalPages = max(1, ceil($totalActivityLogs / $limit));

$recentLogs = $conn->query("
    SELECT domain, status, created_at
    FROM api_logs
    ORDER BY id DESC
    LIMIT $limit OFFSET $activityOffset
");

/* ===== FAILED REQUESTS PAGINATION ===== */
$failedPage = isset($_GET['failed_page']) ? (int)$_GET['failed_page'] : 1;
if ($failedPage < 1) $failedPage = 1;
$failedOffset = ($failedPage - 1) * $limit;

$failedCountResult = $conn->query("SELECT COUNT(*) AS total FROM api_logs WHERE status='failed'");
$failedCountRow = $failedCountResult->fetch_assoc();
$totalFailedLogs = (int)$failedCountRow['total'];
$failedTotalPages = max(1, ceil($totalFailedLogs / $limit));

$failedLogs = $conn->query("
    SELECT domain, created_at
    FROM api_logs
    WHERE status='failed'
    ORDER BY id DESC
    LIMIT $limit OFFSET $failedOffset
");
?>

<!DOCTYPE html>
<html>

<head>
    <title>Admin Dashboard</title>

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
        }

        .header {
            background: #111827;
            color: white;
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
        }

        .container {
            padding: 30px;
        }

        a {
            color: white;
            text-decoration: none;
        }

        .header-btn {
            display: inline-block;
            background: #2563eb;
            color: #fff;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            margin: 0 6px;
            transition: 0.3s;
        }

        .header-btn:hover {
            background: #1d4ed8;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, .08);
        }

        .card p {
            margin: 0;
            color: #666;
            font-size: 14px;
        }

        .card h2 {
            margin-top: 10px;
            font-size: 32px;
        }

        .activity-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 30px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, .08);
        }

        .activity-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .activity-table th,
        .activity-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .badge-failed {
            background: #fee2e2;
            color: #991b1b;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .failed-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-top: 30px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, .08);
        }

        .failed-item {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

      
  .pagination-info {
            margin-top: 15px;
            font-size: 13px;
            color: #666;
        }
        .logout-btn {
            display: inline-block;
            background: red;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            margin: 0 6px;
            transition: 0.3s;
        }

        .btn {
            padding: 6px 10px;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
            transition: .3s;
        }

        .view {
            background: #2563eb;
            color: #fff;
            border: 1px solid #2563eb;
        }

        .view:hover {
            background: #fff;
            color: #2563eb;
            border: 1px solid #2563eb;
        }

        .active-page {
            background: #fff;
            color: #2563eb;
            border: 1px solid #2563eb;
            font-weight: bold;
            cursor: default;
        }
    </style>
</head>

<body>

    <div class="header">

        <div>
            AI Website Analyzer Admin
        </div>

        <div>
            <?= htmlspecialchars($_SESSION["admin_username"]) ?>

            <a href="https://console.groq.com/keys"
                target="_blank"
                class="header-btn">
                Regenerate API Key
            </a>

            |

            <a href="companies.php" class="header-btn">Companies</a> |

            <a class="logout-btn" href="logout.php">Logout</a>
        </div>

    </div>

    <div class="container">

        <div class="cards">

            <div class="card">
                <p>Total Companies</p>
                <h2><?= $totalCompanies ?></h2>
            </div>

            <div class="card">
                <p>Total API Requests</p>
                <h2><?= $totalRequests ?></h2>
            </div>

            <div class="card">
                <p>Successful Requests</p>
                <h2><?= $successfulRequests ?></h2>
            </div>

            <div class="card">
                <p>Failed Requests</p>
                <h2><?= $failedRequests ?></h2>
            </div>

            <div class="card">
                <p>Success Rate</p>
                <h2><?= $successRate ?>%</h2>
            </div>

        </div>
        <div class="activity-card">
            <h3>Companies</h3>
            <div class="pagination-info">
                Total Records:
                <strong><?= $totalCompanies ?></strong>
                |
                Page:
                <strong><?= $page ?>/<?= $totalPages ?></strong>
            </div>
            <table class="activity-table">
                <tr>
                    <th>SNo.</th>
                    <th>Name</th>
                    <th>Domain</th>
                </tr>
                <?php $sr = $offset + 1; ?>
                <?php while ($row = $companiesResult->fetch_assoc()): ?>
                    <tr>
                        <td><?= $sr++ ?></td>
                        <td><?= htmlspecialchars($row['name']) ?></td>
                        <td><?= htmlspecialchars($row['domain']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>

            <!-- PAGINATION -->
            <div class="pagination-info">
                Showing
                <strong><?= $offset + 1 ?></strong>
                -
                <strong><?= min($offset + $limit, $totalCompanies) ?></strong>
                of
                <strong><?= $totalCompanies ?></strong>
                total records
            </div>
            <div style="margin-top:20px; text-align:center;">

                <?php if ($page > 1): ?>
                    <a class="btn view" style="margin-right:10px;"
                        href="?page=<?= $page - 1 ?>">
                        Previous
                    </a>
                <?php endif; ?>

                <?php

if ($totalPages <= 7) {

    for ($i = 1; $i <= $totalPages; $i++) {

        if ($i == $page) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?page=$i'>$i</a>";
        }
    }

} else {

    // First page
    if ($page == 1) {
        echo "<span class='btn active-page' style='margin-right:10px;'>1</span>";
    } else {
        echo "<a class='btn view' style='margin-right:10px;' href='?page=1'>1</a>";
    }

    // Second page
    if ($page == 2) {
        echo "<span class='btn active-page' style='margin-right:10px;'>2</span>";
    } else {
        echo "<a class='btn view' style='margin-right:10px;' href='?page=2'>2</a>";
    }

    if ($page > 4) {
        echo "<span style='margin:0 8px;'>...</span>";
    }

    for ($i = max(3, $page - 1); $i <= min($totalPages - 2, $page + 1); $i++) {

        if ($i == $page) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?page=$i'>$i</a>";
        }
    }

    if ($page < $totalPages - 3) {
        echo "<span style='margin:0 8px;'>...</span>";
    }

    // Second last
    if ($totalPages > 2) {

        $i = $totalPages - 1;

        if ($page == $i) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?page=$i'>$i</a>";
        }
    }

    // Last
    $i = $totalPages;

    if ($page == $i) {
        echo "<span class='btn active-page'>$i</span>";
    } else {
        echo "<a class='btn view' href='?page=$i'>$i</a>";
    }

}
?>

                <?php if ($page < $totalPages): ?>
                    <a class="btn view"
                        href="?page=<?= $page + 1 ?>">
                        Next
                    </a>
                <?php endif; ?>

            </div>

        </div>

        <!-- ===== RECENT ACTIVITY WITH PAGINATION ===== -->
        <div class="activity-card">

            <h3>Recent Activity</h3>
            <div class="pagination-info">
                Total Records:
                <strong><?= $totalActivityLogs ?></strong>
                |
                Page:
                <strong><?= $activityPage ?>/<?= $activityTotalPages ?></strong>
            </div>
            <div class="pagination-info">
                Showing
                <strong><?= $activityOffset + 1 ?></strong>
                -
                <strong><?= min($activityOffset + $limit, $totalActivityLogs) ?></strong>
                of
                <strong><?= $totalActivityLogs ?></strong>
                total requests
            </div>
            <table class="activity-table">

                <tr>
                    <th>SNo.</th>
                    <th>Domain</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>

                <?php $sr = $activityOffset + 1; ?>
                <?php while ($log = $recentLogs->fetch_assoc()): ?>

                    <tr>

                        <td><?= $sr++ ?></td>
                        <td><?= htmlspecialchars($log['domain']) ?></td>

                        <td>

                            <?php if ($log['status'] === 'success'): ?>

                                <span class="badge-success">
                                    Success
                                </span>

                            <?php else: ?>

                                <span class="badge-failed">
                                    Failed
                                </span>

                            <?php endif; ?>

                        </td>

                        <td><?= htmlspecialchars($log['created_at']) ?></td>

                    </tr>

                <?php endwhile; ?>

            </table>

            <!-- PAGINATION FOR RECENT ACTIVITY -->
            <div style="margin-top:20px; text-align:center;">

                <?php if ($activityPage > 1): ?>
                    <a class="btn view" style="margin-right:10px;"
                        href="?activity_page=<?= $activityPage - 1 ?>">
                        Previous
                    </a>
                <?php endif; ?>

              <?php

if ($totalPages <= 7) {

    for ($i = 1; $i <= $totalPages; $i++) {

        if ($i == $page) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?page=$i'>$i</a>";
        }
    }

} else {

    // First page
    if ($page == 1) {
        echo "<span class='btn active-page' style='margin-right:10px;'>1</span>";
    } else {
        echo "<a class='btn view' style='margin-right:10px;' href='?page=1'>1</a>";
    }

    // Second page
    if ($page == 2) {
        echo "<span class='btn active-page' style='margin-right:10px;'>2</span>";
    } else {
        echo "<a class='btn view' style='margin-right:10px;' href='?page=2'>2</a>";
    }

    if ($page > 4) {
        echo "<span style='margin:0 8px;'>...</span>";
    }

    for ($i = max(3, $page - 1); $i <= min($totalPages - 2, $page + 1); $i++) {

        if ($i == $page) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?page=$i'>$i</a>";
        }
    }

    if ($page < $totalPages - 3) {
        echo "<span style='margin:0 8px;'>...</span>";
    }

    // Second last
    if ($totalPages > 2) {

        $i = $totalPages - 1;

        if ($page == $i) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?page=$i'>$i</a>";
        }
    }

    // Last
    $i = $totalPages;

    if ($page == $i) {
        echo "<span class='btn active-page'>$i</span>";
    } else {
        echo "<a class='btn view' href='?page=$i'>$i</a>";
    }

}
?>

                <?php if ($activityPage < $activityTotalPages): ?>
                    <a class="btn view"
                        href="?activity_page=<?= $activityPage + 1 ?>">
                        Next
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== RECENT FAILED REQUESTS WITH PAGINATION ===== -->
        <div class="failed-card">

            <h3>Recent Failed Requests</h3>
            <div class="pagination-info">
                Total Records:
                <strong><?= $totalFailedLogs ?></strong>
                |
                Page:
                <strong><?= $failedPage ?>/<?= $failedTotalPages ?></strong>
            </div>
            <div class="pagination-info">
                Showing
                <strong><?= $failedOffset + 1 ?></strong>
                -
                <strong><?= min($failedOffset + $limit, $totalFailedLogs) ?></strong>
                of
                <strong><?= $totalFailedLogs ?></strong>
                total failed requests
            </div>
            <?php if ($totalFailedLogs > 0): ?>

                <?php $sr = $failedOffset + 1; ?>
                <?php while ($failed = $failedLogs->fetch_assoc()): ?>

                    <div class="failed-item">

                        <strong>
                            <?= $sr++ ?> . <?= htmlspecialchars($failed['domain']) ?>
                        </strong>

                        <br>

                        <small>
                            <?= htmlspecialchars($failed['created_at']) ?>
                        </small>

                    </div>

                <?php endwhile; ?>

                <!-- PAGINATION FOR FAILED REQUESTS -->
                <div style="margin-top:20px; text-align:center;">

                    <?php if ($failedPage > 1): ?>
                        <a class="btn view" style="margin-right:10px;"
                            href="?failed_page=<?= $failedPage - 1 ?>">
                            Previous
                        </a>
                    <?php endif; ?>

                    <?php
if ($failedTotalPages <= 7) {

    for ($i = 1; $i <= $failedTotalPages; $i++) {

        if ($i == $failedPage) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?failed_page=$i'>$i</a>";
        }
    }

} else {

    if ($failedPage == 1) {
        echo "<span class='btn active-page' style='margin-right:10px;'>1</span>";
    } else {
        echo "<a class='btn view' style='margin-right:10px;' href='?failed_page=1'>1</a>";
    }

    if ($failedPage == 2) {
        echo "<span class='btn active-page' style='margin-right:10px;'>2</span>";
    } else {
        echo "<a class='btn view' style='margin-right:10px;' href='?failed_page=2'>2</a>";
    }

    if ($failedPage > 4) {
        echo "<span style='margin:0 8px;'>...</span>";
    }

    for ($i = max(3, $failedPage - 1); $i <= min($failedTotalPages - 2, $failedPage + 1); $i++) {

        if ($i == $failedPage) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?failed_page=$i'>$i</a>";
        }
    }

    if ($failedPage < $failedTotalPages - 3) {
        echo "<span style='margin:0 8px;'>...</span>";
    }

    if ($failedTotalPages > 2) {

        $i = $failedTotalPages - 1;

        if ($failedPage == $i) {
            echo "<span class='btn active-page' style='margin-right:10px;'>$i</span>";
        } else {
            echo "<a class='btn view' style='margin-right:10px;' href='?failed_page=$i'>$i</a>";
        }
    }

    $i = $failedTotalPages;

    if ($failedPage == $i) {
        echo "<span class='btn active-page'>$i</span>";
    } else {
        echo "<a class='btn view' href='?failed_page=$i'>$i</a>";
    }

}
?>

                    <?php if ($failedPage < $failedTotalPages): ?>
                        <a class="btn view"
                            href="?failed_page=<?= $failedPage + 1 ?>">
                            Next
                        </a>
                    <?php endif; ?>

                </div>

            <?php else: ?>

                <div class="failed-item" style="text-align:center; color:#666;">
                    No records available.
                </div>

            <?php endif; ?>

        </div>
    </div>

</body>

</html>