<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

// Handle AJAX fetch for lazy loading
if (isset($_GET['ajax']) && $_GET['ajax'] === 'orders') {
    header('Content-Type: application/json; charset=utf-8');

    $filter = (isset($_GET['filter']) && $_GET['filter'] === 'today') ? 'today' : 'all';
    $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
    $limit  = isset($_GET['limit']) ? max(1, min(200, (int)$_GET['limit'])) : 100;

    $whereSql = '';
    if ($filter === 'today') {
        $whereSql = "WHERE DATE(order_date) = CURDATE()";
    }

    $sqlAjax = "
        SELECT id, name, phone, address, product_id, quantity, total_price,
               order_date, delivery, order_status, notes, remoteip, updated_at,
               product_name, expected_delivery_date, link, shipping_method,
               advanced_amount, due_amount, delivery_fee, product_price, courier_stat
        FROM orders
        $whereSql
        ORDER BY order_date DESC
        LIMIT ?, ?
    ";

    $stmt = $conn->prepare($sqlAjax);
    $stmt->bind_param('ii', $offset, $limit);
    $stmt->execute();
    $res = $stmt->get_result();

    $data = [];
    $rowNumber = $offset + 1;

    while ($row = $res->fetch_assoc()) {
        $invoice = "ALRUA-" . date('Ymd') . "-" . $row['id'];

        // Courier column HTML (same behavior as main table)
        if (empty($row['courier_stat'])) {
            $safeName    = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
            $safePhone   = htmlspecialchars($row['phone'], ENT_QUOTES, 'UTF-8');
            $safeAddress = htmlspecialchars($row['address'], ENT_QUOTES, 'UTF-8');
            $safeDue     = htmlspecialchars($row['due_amount'], ENT_QUOTES, 'UTF-8');

            $courierHtml = '<button class="sendRequestBtn"'
                . ' data-id="' . (int)$row['id'] . '"'
                . ' data-invoice="' . htmlspecialchars($invoice, ENT_QUOTES, 'UTF-8') . '"'
                . ' data-name="' . $safeName . '"'
                . ' data-phone="' . $safePhone . '"'
                . ' data-address="' . $safeAddress . '"'
                . ' data-price="' . $safeDue . '">Send Request</button>';
        } else {
            $safeCons = htmlspecialchars($row['courier_stat'], ENT_QUOTES, 'UTF-8');
            $courierHtml = '<a href="/buynow/tracking_details.html?id=' . $safeCons . '" target="_blank">' . $safeCons . '</a>';
        }

        $data[] = [
            $rowNumber++,
            htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['phone'], ENT_QUOTES, 'UTF-8'),
            '<span class="limited-width" title="' . htmlspecialchars($row['address'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($row['address'], ENT_QUOTES, 'UTF-8') . '</span>',
            htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['total_price'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['advanced_amount'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['due_amount'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['order_date'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['delivery'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['order_status'], ENT_QUOTES, 'UTF-8'),
            '<span class="limited-width" title="' . htmlspecialchars($row['notes'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($row['notes'], ENT_QUOTES, 'UTF-8') . '</span>',
            htmlspecialchars($row['remoteip'], ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($row['expected_delivery_date'], ENT_QUOTES, 'UTF-8'),
            $courierHtml
        ];
    }

    echo json_encode(['data' => $data]);
    exit;
}

/* =========================
   Summary calculations
   ========================= */

$todaysDate = date('Y-m-d');

// Overall totals
$sqlTotal = "SELECT COUNT(*) AS totalOrders, COALESCE(SUM(total_price),0) AS totalValue FROM orders";
$resTotal = $conn->query($sqlTotal);
$rowTotal = $resTotal->fetch_assoc();
$totalOrders = (int)$rowTotal['totalOrders'];
$totalValue  = (float)$rowTotal['totalValue'];

// Today's totals
$sqlToday = "SELECT COUNT(*) AS todaysOrders, COALESCE(SUM(total_price),0) AS todaysValue
             FROM orders WHERE DATE(order_date) = CURDATE()";
$resToday = $conn->query($sqlToday);
$rowToday = $resToday->fetch_assoc();
$todaysOrders = (int)$rowToday['todaysOrders'];
$todaysValue  = (float)$rowToday['todaysValue'];

// View mode: all or today
$filter = (isset($_GET['filter']) && $_GET['filter'] === 'today') ? 'today' : 'all';

$whereList = '';
if ($filter === 'today') {
    $whereList = "WHERE DATE(order_date) = CURDATE()";
}

// Initial chunk size
$chunkSize = 100;

$sqlList = "
    SELECT id, name, phone, address, product_id, quantity, total_price,
           order_date, delivery, order_status, notes, remoteip, updated_at,
           product_name, expected_delivery_date, link, shipping_method,
           advanced_amount, due_amount, delivery_fee, product_price, courier_stat
    FROM orders
    $whereList
    ORDER BY order_date DESC
    LIMIT $chunkSize
";
$result = $conn->query($sqlList);
$initialCount = $result ? $result->num_rows : 0;

// Total rows for current view
$listTotal = ($filter === 'today') ? $todaysOrders : $totalOrders;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://fonts.googleapis.com/css?family=Afacad' rel='stylesheet'>
    <title>Order List</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.0/css/responsive.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.4.0/js/dataTables.responsive.min.js"></script>
    <style>
        body {
            font-family: Afacad, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f3f4f6;
        }
        h1 {
            text-align: center;
            margin: 20px 10px 10px;
            font-size: 24px;
        }
        .summary-cards {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
            margin: 10px 12px 5px;
        }
        .summary-card {
            flex: 1 1 220px;
            color: white;
            padding: 14px 16px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.12);
            cursor: pointer;
            transition: transform 0.12s ease, box-shadow 0.12s ease, opacity 0.12s ease;
            min-width: 200px;
        }
        .summary-card h3 { margin: 0 0 6px; font-size: 18px; }
        .summary-card p { margin: 3px 0; font-size: 15px; }
        .summary-card.total-orders { background: linear-gradient(135deg,#2563eb,#1d4ed8); }
        .summary-card.todays-orders { background: linear-gradient(135deg,#16a34a,#15803d); }

        .summary-card.active {
            box-shadow: 0 0 0 3px rgba(56,189,248,0.8);
            transform: translateY(-2px);
        }
        .summary-card.inactive {
            opacity: 0.7;
        }

        .table-container {
            margin: 10px 10px 20px;
            overflow-x: auto;
            background: white;
            padding: 10px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.08);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        th, td {
            padding: 8px 10px;
            border: 1px solid #ddd;
            text-align: left;
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        th {
            background-color: #111827;
            color: white;
            text-align: center;
        }
        .limited-width {
            max-width: 180px;
            display: inline-block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sendRequestBtn {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 6px;
            border: none;
            background-color: #2563eb;
            color: #fff;
            cursor: pointer;
        }
        .sendRequestBtn:disabled {
            background-color: #9ca3af;
            cursor: default;
        }
        @media (max-width: 900px) {
            h1 { font-size: 20px; }
            th, td { font-size: 12px; padding: 6px 8px; }
        }
        @media (max-width: 600px) {
            .table-container {
                margin: 8px;
                padding: 6px;
            }
            th, td { font-size: 11px; padding: 5px; }
            .summary-card h3 { font-size: 16px; }
            .summary-card p { font-size: 13px; }
        }
    </style>
</head>
<body>
    <h1>Order List <?= ($filter === 'today') ? '(Today\'s Orders)' : '(All Orders)'; ?></h1>

    <div class="summary-cards">
        <div
            class="summary-card total-orders <?= $filter === 'all' ? 'active' : 'inactive'; ?>"
            id="cardAllOrders"
        >
            <h3>📦 Total Orders</h3>
            <p><strong><?= $totalOrders ?></strong> orders</p>
            <p>Total Value: ৳<?= number_format($totalValue, 2) ?></p>
        </div>
        <div
            class="summary-card todays-orders <?= $filter === 'today' ? 'active' : 'inactive'; ?>"
            id="cardTodaysOrders"
        >
            <h3>🗓️ Today's Orders</h3>
            <p><strong><?= $todaysOrders ?></strong> orders</p>
            <p>Today's Value: ৳<?= number_format($todaysValue, 2) ?></p>
        </div>
    </div>

    <div class="table-container">
        <table id="orderTable" class="display nowrap">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Product Name</th>
                    <th>Total Price</th>
                    <th>Advanced Amount</th>
                    <th>Due Amount</th>
                    <th>Order Date</th>
                    <th>Delivery</th>
                    <th>Order Status</th>
                    <th>Notes</th>
                    <th>IP</th>
                    <th>Expected Delivery Date</th>
                    <th>Courier Stat</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $customId = 1;
                if ($initialCount > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $invoice = "ALRUA-" . date('Ymd') . "-" . $row['id'];

                        echo "<tr>";
                        echo "<td>" . $customId++ . "</td>";
                        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['phone']) . "</td>";
                        echo "<td class='limited-width' title='" . htmlspecialchars($row['address']) . "'>" . htmlspecialchars($row['address']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['total_price']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['advanced_amount']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['due_amount']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['order_date']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['delivery']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['order_status']) . "</td>";
                        echo "<td class='limited-width' title='" . htmlspecialchars($row['notes']) . "'>" . htmlspecialchars($row['notes']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['remoteip']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['expected_delivery_date']) . "</td>";
                        echo "<td id='courier_stat_{$row['id']}'>";
                        if (empty($row['courier_stat'])) {
                            echo "<button class='sendRequestBtn' data-id='{$row['id']}' data-invoice='{$invoice}' data-name='" . htmlspecialchars($row['name'], ENT_QUOTES) . "' data-phone='" . htmlspecialchars($row['phone'], ENT_QUOTES) . "' data-address='" . htmlspecialchars($row['address'], ENT_QUOTES) . "' data-price='" . htmlspecialchars($row['due_amount'], ENT_QUOTES) . "'>Send Request</button>";
                        } else {
                            echo "<a href='/buynow/tracking_details.html?id=" . htmlspecialchars($row['courier_stat']) . "' target='_blank'>" . htmlspecialchars($row['courier_stat']) . "</a>";
                        }
                        echo "</td>";
                        echo "</tr>";
                    }
                }
                ?>
            </tbody>
        </table>
    </div>

    <script>
        $(document).ready(function () {
            const baseUrl      = window.location.pathname;
            const filterMode   = '<?= $filter ?>'; // 'all' or 'today'
            const listTotal    = <?= (int)$listTotal ?>;
            const chunkSize    = <?= (int)$chunkSize ?>;
            let   loadedCount  = <?= (int)$initialCount ?>;
            let   isLoading    = false;

            // Clickable summary cards to switch view
            $('#cardAllOrders').on('click', function () {
                if (filterMode !== 'all') {
                    window.location.href = baseUrl + '?filter=all';
                }
            });
            $('#cardTodaysOrders').on('click', function () {
                if (filterMode !== 'today') {
                    window.location.href = baseUrl + '?filter=today';
                }
            });

            const table = $('#orderTable').DataTable({
                paging: true,
                searching: true,
                ordering: true,
                responsive: false,      // 🔴 turn off child-row behavior
                scrollX: true,          // 🔁 allow horizontal scroll on smaller screens
                autoWidth: false,
                lengthMenu: [10, 25, 50, 100],
                pageLength: 25
            });

            // Lazy-load next chunks when user pages beyond what we have
            if (loadedCount < listTotal) {
                table.on('page', function () {
                    const info = table.page.info();

                    // When user is reaching the end of currently loaded rows
                    if (!isLoading && info.end >= loadedCount && loadedCount < listTotal) {
                        isLoading = true;

                        const url = `${baseUrl}?ajax=orders&filter=${encodeURIComponent(filterMode)}&offset=${loadedCount}&limit=${chunkSize}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => {
                                if (json && Array.isArray(json.data) && json.data.length > 0) {
                                    table.rows.add(json.data).draw(false);
                                    loadedCount += json.data.length;
                                }
                            })
                            .catch(err => {
                                console.error('Lazy-load error:', err);
                            })
                            .finally(() => {
                                isLoading = false;
                            });
                    }
                });
            }

            // Existing Packzy + DB update flow
            $(document).on("click", ".sendRequestBtn", function () {
                let button  = $(this)[0];
                let $btn    = $(this);
                let orderId = $btn.data("id");
                let invoice = $btn.data("invoice");
                let name    = $btn.data("name");
                let phone   = $btn.data("phone");
                let address = $btn.data("address");
                let price   = $btn.data("price");

                button.disabled = true;
                button.textContent = "Sending...";

                sendCreateOrderRequest(orderId, invoice, name, phone, address, price, button);
            });

            function sendCreateOrderRequest(orderId, invoice, name, phone, address, totalPrice, button) {
                console.log("Sending request for orderId:", orderId);

                const payload = {
                    invoice: invoice,
                    recipient_name: name,
                    recipient_phone: phone,
                    recipient_address: address,
                    cod_amount: totalPrice,
                    note: ""
                };

                fetch('https://portal.packzy.com/api/v1/create_order', {
                    method: 'POST',
                    headers: {
                        'Api-Key': '3ems59hcikxioxrtm2i99bedt8ntygs5',
                        'Secret-Key': 'sq6w9bdl22tad4mruhbabw4a',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 200) {
                        const consignmentId = data.consignment.consignment_id;

                        return fetch('update_courier_stat.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ orderId: orderId, consignmentId: consignmentId })
                        })
                        .then(res => res.json())
                        .then(updateData => {
                            if (updateData.success) {
                                alert(`✅ The parcel has been added to Steadfast.\n\n📦 Consignment ID: ${consignmentId}\n\nClick OK to reload.`);
                                location.reload();
                            } else {
                                alert("❌ Failed to update the database.");
                                button.disabled = false;
                                button.textContent = "Send Request";
                            }
                        });
                    } else {
                        alert("❌ Failed to create order on Packzy: " + data.message);
                        button.disabled = false;
                        button.textContent = "Send Request";
                    }
                })
                .catch(err => {
                    console.error("❌ Error:", err);
                    alert("⚠️ Network or system error occurred.");
                    button.disabled = false;
                    button.textContent = "Send Request";
                });
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
