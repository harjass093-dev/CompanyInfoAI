<?php
require_once "db.php";

$limit = 10; // Items per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$offset = ($page - 1) * $limit;
// Get search value
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// =======================
// COUNT TOTAL RECORDS
// =======================
if ($search != '') {

    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT domain) AS total
        FROM companies
        WHERE domain LIKE ?
    ");

    $like = "%{$search}%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $countRow = $stmt->get_result()->fetch_assoc();
} else {

    $countResult = $conn->query("
        SELECT COUNT(DISTINCT domain) AS total
        FROM companies
    ");

    $countRow = $countResult->fetch_assoc();
}

$totalDomains = (int)$countRow['total'];
$totalPages = max(1, ceil($totalDomains / $limit));


// =======================
// FETCH RECORDS
// =======================
if ($search != '') {

    $stmt = $conn->prepare("
        SELECT domain, MAX(last_updated) AS last_updated
        FROM companies
        WHERE domain LIKE ?
        GROUP BY domain
        ORDER BY last_updated DESC
        LIMIT ? OFFSET ?
    ");

    $like = "%{$search}%";
    $stmt->bind_param("sii", $like, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
} else {

    $result = $conn->query("
        SELECT domain, MAX(last_updated) AS last_updated
        FROM companies
        GROUP BY domain
        ORDER BY last_updated DESC
        LIMIT $limit OFFSET $offset
    ");
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Search History</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            background: #0f172a;
            color: white;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h1 {
            margin: 0;
        }

        .header-info {
            font-size: 14px;
            color: #94a3b8;
        }

        .back-btn {
            display: inline-block;
            background: #38bdf8;
            color: #0f172a;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #f1f3f4;
            text-decoration: none;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #1e293b;
            margin-bottom: 30px;
        }

        th,
        td {
            padding: 15px;
            border: 1px solid #334155;
            text-align: left;
        }

        th {
            background: #0f172a;
            font-weight: bold;
            color: #38bdf8;
        }

        tr:hover {
            background: #293548;
        }

        a {
            color: #38bdf8;
            text-decoration: none;
            transition: 0.3s;
        }

        a:hover {
            color: #0ea5e9;
            text-decoration: underline;
        }

        .view-btn {
            display: inline-block;
            background: #38bdf8;
            color: #0f172a;
            padding: 8px 16px;
            border-radius: 4px;
            font-weight: bold;
            text-decoration: none;
            transition: 0.3s;
        }

        .view-btn:hover {
            background: #f5f9fb;
            text-decoration: none;
        }

        /* PAGINATION */
        .pagination {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
            margin-bottom: 30px;
        }

        .pagination a,
        .pagination span {
            display: inline-block;
            padding: 10px 15px;
            background: #1e293b;
            color: #38bdf8;
            border: 1px solid #334155;
            border-radius: 6px;
            text-decoration: none;
            transition: 0.3s;
        }

        .pagination a:hover {
            background: #38bdf8;
            color: #0f172a;
            text-decoration: none;
        }

        .pagination .active {
            background: #38bdf8;
            color: #0f172a;
            font-weight: bold;
        }

        .pagination-info {
            text-align: center;
            margin-top: 20px;
            margin-bottom: 20px;
            font-size: 16px;
            color: #38bdf8;
            font-weight: bold;
            background: #1e293b;
            padding: 15px;
            border-radius: 6px;
        }
    </style>

    <script src="app.js"></script>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="header">
        <div>
            <h1>Search History</h1>
            <div class="header-info">
                📊 Total Domains: <strong><?= $totalDomains ?></strong>
            </div>
        </div>
        <div style="min-width: 50%;">
            <form class="search-box" onsubmit="event.preventDefault(); searchHistory();">

                <input
                    type="text"
                    id="historySearch"
                    value="<?= htmlspecialchars($search) ?>"
                    placeholder="Search company...">

                <button type="submit" class="back-btn" onclick="searchHistory()">
                    Search
                </button>

                <?php if ($search != ''): ?>
                    <button class="btn-danger" type="reset" onclick="window.location='history.php'">
                        Reset
                    </button>
                <?php endif; ?>

            </form>
        </div>
        <div>
            <a class="back-btn" href="index.php">
                ← Back To Search
            </a>
        </div>
    </div>
    <div>
        <?php if (isset($_GET['error'])) { ?>
            <div class="error-message" id="errorMessage">
                Error: Domain Not Found.
            </div>
            <script>
                showAlert();
            </script>
        <?php } ?>
        <div id="errorMessage" class="error-message"></div>
    </div>
    <div>
        <?php if ($result->num_rows) { ?>
            <table>
                <tr>
                    <th>SNo.</th>
                    <th>Domain</th>
                    <th>Last Updated</th>
                    <th>Action</th>
                </tr>

                <?php $sr = $offset + 1; ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $sr++ ?></td>
                        <td><?= htmlspecialchars($row['domain']) ?></td>
                        <td><?= htmlspecialchars($row['last_updated']) ?></td>
                        <td>
                            <a class="view-btn" href="company.php?domain=<?= urlencode($row['domain']) ?>">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
             <!-- PAGINATION -->
        <div class="pagination">

            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">
                    ‹ Prev
                </a>
            <?php endif; ?>

            <?php
            $startPage = max(1, $page - 2);
            $endPage   = min($totalPages, $page + 2);

            for ($i = $startPage; $i <= $endPage; $i++):
            ?>

                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
                    class="<?= ($i == $page) ? 'active' : '' ?>">
                    <?= $i ?>
                </a>

            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">
                    Next ›
                </a>
            <?php endif; ?>

        </div>

        <div class="pagination-info">
            Showing: <strong><?= $offset + 1 ?> - <?= min($offset + $limit, $totalDomains) ?></strong> of <strong><?= $totalDomains ?></strong> total domains
        </div>
        <?php } else { ?>
            <script>
                document.getElementById("errorMessage").innerText = "No records found.";
                showAlert();
            </script>
            <div class="error-message" id="errorMessage">
                No records found.
            </div>
        <?php } ?>

       
    </div>
</body>

</html>