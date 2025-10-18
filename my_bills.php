<?php
session_start();
if(!isset($_SESSION['UserName'])){ header("Location: login.html"); exit; }

$conn = new mysqli("localhost","root","","admin");
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);
$conn->set_charset("utf8mb4");

$userName = $_SESSION['UserName'];

$billId   = $_GET['bill_id']   ?? '';
$billType = $_GET['bill_type'] ?? '';
$fromDate = $_GET['from_date'] ?? '';
$toDate   = $_GET['to_date'] ?? '';

$query = "SELECT bill_id, bill_type, bill_details, amount, status, Submit_Date 
          FROM Bills 
          WHERE userName = ?";
$params = [$userName];
$types  = "s";

if($billId !== ''){
    $query .= " AND bill_id = ?";
    $params[] = $billId;
    $types .= "s";
}

if($billType !== ''){
    $query .= " AND bill_type = ?";
    $params[] = $billType;
    $types .= "s";
}

if($fromDate !== '' && $toDate !== ''){
    $query .= " AND DATE(Submit_Date) BETWEEN ? AND ?";
    $params[] = $fromDate;
    $params[] = $toDate;
    $types .= "ss";
}

$query .= " ORDER BY Submit_Date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Bills</title>
<style>
body {font-family: Arial, sans-serif;}
table {border-collapse:collapse;width:100%; table-layout:auto;}
th,td {border:1px solid #ccc;padding:6px;text-align:center; vertical-align: top;}
td.details {max-width: 300px; white-space: pre-wrap; word-wrap: break-word; overflow-x: auto;}
.filter-box {margin-bottom:15px;padding:10px;background:#f9f9f9;border:1px solid #ccc;border-radius:5px;}
.filter-box h4 {margin:0 0 8px 0;color:#333;}
.filter-group {display:inline-block;margin-right:10px;}
.filter-group label {display:block;font-size:13px;color:#333;margin-bottom:3px;}
.filter-group input,.filter-group select {padding:4px;min-width:140px;}
button {padding:5px 10px;cursor:pointer;border:none;border-radius:4px;}
.filter-btn {background:#007bff;color:#fff;}
.reset-btn {background:#6c757d;color:#fff;}
.update {background:#28a745;color:#fff;}
.print {background:#17a2b8;color:#fff;}
.delete {background:#dc3545;color:#fff;}
.print-all {background:#343a40;color:#fff;margin-bottom:10px;}
.home-btn{background:#007bff; color:#fff; padding:6px 12px; border-radius:4px; text-decoration:none; font-weight:bold;}
</style>
</head>
<body>

<!-- Home Button -->
<div style="text-align:right; margin-bottom:10px;">
    <a href="dashboard.php" class="home-btn">Home</a>
</div>

<h3>My Submitted Bills</h3>

<!-- Filter Section -->
<div class="filter-box">
<form method="GET">
    <div class="filter-group">
        <label>Bill ID</label>
        <input type="text" name="bill_id" value="<?php echo htmlspecialchars($billId); ?>">
    </div>

    <div class="filter-group">
        <label>Bill Type</label>
        <select name="bill_type">
            <option value="">Select Type</option>
            <option value="Internet_Bill" <?php if($billType=='Internet_Bill') echo 'selected'; ?>>Internet Bill</option>
            <option value="Conveyance_Bill" <?php if($billType=='Conveyance_Bill') echo 'selected'; ?>>Conveyance Bill</option>
            <option value="Fixed_Bill" <?php if($billType=='Fixed_Bill') echo 'selected'; ?>>Fixed Bill</option>
        </select>
    </div>

    <div class="filter-group">
        <label>From Date</label>
        <input type="date" name="from_date" value="<?php echo htmlspecialchars($fromDate); ?>">
    </div>

    <div class="filter-group">
        <label>To Date</label>
        <input type="date" name="to_date" value="<?php echo htmlspecialchars($toDate); ?>">
    </div>

    <button type="submit" class="filter-btn">Filter</button>
    <button type="button" class="reset-btn" onclick="window.location='my_bills.php'">Reset</button>
</form>
</div>

<!-- Print All Button -->
<button class="print-all" onclick="printAll()">Print All</button>

<table>
<tr>
<th>Bill ID</th>
<th>Type</th>
<th>Details</th>
<th>Amount</th>
<th>Status</th>
<th>Submit Date</th>
<th>Action</th>
</tr>

<?php if($res->num_rows > 0): ?>
<?php while($row = $res->fetch_assoc()): ?>
<tr>
<td><?php echo $row['bill_id']; ?></td>
<td><?php echo $row['bill_type']; ?></td>
<td class="details"><?php echo $row['bill_details']; ?></td>
<td><?php echo $row['amount']; ?></td>
<td><?php echo $row['status']; ?></td>
<td><?php echo $row['Submit_Date']; ?></td>
<td>
    <button class="update" onclick="window.location='update_bill.php?bill_id=<?php echo $row['bill_id']; ?>'">Update</button>
    <button class="print" onclick="printRow(this)">Print</button>
    <button class="delete" onclick="if(confirm('Are you sure to delete?')) window.location='delete_bill.php?bill_id=<?php echo $row['bill_id']; ?>'">Delete</button>
</td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="7">No bills found.</td></tr>
<?php endif; ?>
</table>

<script>
// Print single row neat
function printRow(btn){
    const row = btn.closest('tr').cloneNode(true);
    row.querySelectorAll('button').forEach(b=>b.remove());

    const table = document.createElement('table');
    table.style.borderCollapse = 'collapse';
    table.style.width = '100%';
    table.style.textAlign = 'center';
    const header = document.createElement('tr');
    ['Bill ID','Type','Details','Amount','Status','Submit Date'].forEach(t=>{
        const th = document.createElement('th');
        th.style.border='1px solid #000';
        th.style.padding='5px';
        th.textContent = t;
        header.appendChild(th);
    });
    table.appendChild(header);
    table.appendChild(row);

    const w = window.open('', '_blank');
    w.document.write(`<h2 style="text-align:center;margin-bottom:5px;">Sundarban Courier Service (Pvt.) Ltd.</h2>`);
    w.document.write(`<h4 style="text-align:center;margin-bottom:15px;">User: <?php echo $_SESSION['UserName']; ?></h4>`);
    w.document.body.appendChild(table);
    const style = document.createElement('style');
    style.textContent = `
        th,td {border:1px solid #000; padding:6px; text-align:center;}
        body {font-family: Arial, sans-serif; margin:20px;}
    `;
    w.document.head.appendChild(style);
    w.document.close();
    w.focus();
    w.print();
}

// Print all neat
function printAll(){
    const tableClone = document.querySelector('table').cloneNode(true);
    tableClone.querySelectorAll('button').forEach(b=>b.remove());
    tableClone.style.borderCollapse = 'collapse';
    tableClone.style.width = '100%';

    const w = window.open('', '_blank');
    w.document.write(`<h2 style="text-align:center;margin-bottom:5px;">Sundarban Courier Service (Pvt.) Ltd.</h2>`);
    w.document.write(`<h4 style="text-align:center;margin-bottom:15px;">User: <?php echo $_SESSION['UserName']; ?></h4>`);
    w.document.body.appendChild(tableClone);

    const style = document.createElement('style');
    style.textContent = `
        table {border-collapse: collapse; width: 100%;}
        th, td {border:1px solid #000; padding:6px; text-align:center;}
        td.details {max-width:300px; white-space:pre-wrap; word-wrap:break-word; overflow-x:auto;}
        body {font-family: Arial, sans-serif; margin:20px;}
    `;
    w.document.head.appendChild(style);
    w.document.close();
    w.focus();
    w.print();
}
</script>

</body>
</html>
