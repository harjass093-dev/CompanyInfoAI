<?php
require_once "auth.php";
require_once "../db.php";
$limit = 10;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$offset = ($page - 1) * $limit;
$result = $conn->query("SELECT COUNT(*) AS total FROM companies");
$row = $result->fetch_assoc();
$totalCompanies = $row['total'];

$totalPages = max(1, ceil($totalCompanies / $limit));
$search = trim($_GET['search'] ?? '');

if ($search !== '') {

    /* Total matching records */
    $countStmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM companies
        WHERE domain LIKE ?
        OR name LIKE ?
    ");

    $like = "%{$search}%";
    $countStmt->bind_param("ss", $like, $like);
    $countStmt->execute();

    $countResult = $countStmt->get_result();
    $totalCompanies = $countResult->fetch_assoc()['total'];
    $totalPages = ceil($totalCompanies / $limit);

    /* Fetch only current page */
    $stmt = $conn->prepare("
        SELECT *
        FROM companies
        WHERE domain LIKE ?
        OR name LIKE ?
        ORDER BY id DESC
        LIMIT ? OFFSET ?
    ");

    $stmt->bind_param("ssii", $like, $like, $limit, $offset);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->prepare("
        SELECT *
        FROM companies
        ORDER BY id DESC
        LIMIT ? OFFSET ?
    ");

    $result->bind_param("ii", $limit, $offset);
    $result->execute();

    $result = $result->get_result();
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Companies</title>
<style>

body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f4f6f9;
}

.header{
    background:#111827;
    color:white;
    padding:15px 25px;
    display:flex;
    justify-content:space-between;
}

.header a{
    color:white;
    text-decoration:none;
}

.container{
    padding:25px;
}

.search-box{
    margin-bottom:20px;
}

.search-box input{
    padding:10px;
    width:300px;
}

.search-box button{
    padding:10px 15px;
}

table{
    width:100%;
    border-collapse:collapse;
    background:white;
}

th,td{
    padding:12px;
    border:1px solid #ddd;
    text-align:left;
}

th{
    background:#f9fafb;
}

.btn{
    padding:6px 10px;
    text-decoration:none;
    border-radius:4px;
}

.view{
    background:#2563eb;
    color:white;
}

.delete{
    background:#dc2626;
    color:white;
}
.header-btn{
    display:inline-block;
    background:#2563eb;
    color:#fff;
    padding:8px 16px;
    border-radius:6px;
    text-decoration:none;
    font-size:14px;
    font-weight:600;
    margin:0 6px;
    transition:0.3s;
}
.logout-btn{
    display:inline-block;
    background:#dc2626;
    color:red;
    padding:8px 16px;
    border-radius:6px;
    text-decoration:none;
    font-size:14px;
    font-weight:600;
    margin:0 6px;
    transition:0.3s;
}

.cust-actions{
        display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-content: center;
    justify-content: center;
}

.btn-danger {
  display: inline-block;
  background: #dc3545;
  color: white;
  display: inline-block;
  padding: 10px 15px;
  border-radius: 8px;
  text-decoration: none;
  text-decoration: none;
}

.btn-danger:hover {
  text-decoration: none;
  opacity: 0.9;
  background-color: white;
  color: #dc3545;
}
  .pagination-info {
            margin-top: 15px;
            font-size: 13px;
            color: #666;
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
        <a class="header-btn" href="dashboard.php">Dashboard</a> |
        <a class="logout-btn" href="logout.php" onclick="return confirm('Are you sure you want to logout?');">
            Logout</a>
    </div>
</div>

<div class="container">

<h2>Companies</h2>

<form class="search-box" method="get">

    <input
        type="text"
        name="search"
        placeholder="Search company..."
        value="<?= htmlspecialchars($search) ?>"
    >

    <button class="header-btn" type="submit">
        Search
    </button>
<?php if ($search != ''): ?>
                    <button class="btn-danger" type="reset" onclick="window.location='companies.php'">
                        Reset
                    </button>
                <?php endif; ?>

</form>
<?php if ($result->num_rows) { ?>
<table>

<tr>
<th>S.No</th>
    <th>Domain</th>
    <th>Name</th>
    <th>Industry</th>
    <th>Updated</th>
    <th>Action</th>
</tr>
<?php $sr = $offset + 1; ?>
<?php while($row = $result->fetch_assoc()): ?>

<tr>

<td><?= $sr++ ?></td>

<td><?= htmlspecialchars($row['domain']) ?></td>

<td><?= htmlspecialchars($row['name']) ?></td>

<td><?= htmlspecialchars($row['industry']) ?></td>

<td><?= htmlspecialchars($row['last_updated']) ?></td>

<td class="cust-actions">

<a
class="btn view" style="margin-right: 10px;"
href="company-view.php?id=<?= $row['id'] ?>">
View
</a>

<a
class="btn delete"
href="delete-company.php?id=<?= $row['id'] ?>"
onclick="return confirm('Delete company?')">
Delete
</a>

</td>

</tr>

<?php endwhile; ?>

</table>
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
</div>
</body>
</html>