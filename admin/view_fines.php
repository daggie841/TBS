<?php
// fine-history.php
require 'session_init.php';
require 'config.php'; // must define $pdo (PDO instance)
include 'sidebar.php';
require '../admin/role_check.php';


allow_roles(['super_admin', 'auditor']);
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = time();
}

date_default_timezone_set("Africa/Nairobi");

// --- Config ---
$per_page = 20; // 20 records per page (as requested)
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// Helper: build WHERE + params
$whereClauses = [];
$params = [];

if ($search !== '') {
    $whereClauses[] = "(m.first_name LIKE :s OR m.last_name LIKE :s OR l.id LIKE :s OR CONCAT(m.first_name,' ',m.last_name) LIKE :s)";
    $params[':s'] = "%$search%";
}

$whereSQL = count($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// If this is an AJAX request, we'll return JSON with the table body and pagination html
$isAjax = isset($_GET['ajax']) && $_GET['ajax'] == '1';

// --- Count total for pagination ---
$countSql = "SELECT COUNT(*) FROM fines f
             JOIN members m ON f.member_id = m.id
             JOIN loans l ON f.loan_id = l.id
             $whereSQL";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total_fine = (int)$countStmt->fetchColumn();
$total_pages = $total_fine > 0 ? (int)ceil($total_fine / $per_page) : 1;

// --- Fetch page rows ---
$sql = "SELECT f.id, m.first_name, m.last_name, l.id AS loan_id,
               f.fine_amount, f.paid_amount, f.balance,
               f.reason, f.fine_date, f.status
        FROM fines f
        JOIN members m ON f.member_id = m.id
        JOIN loans l ON f.loan_id = l.id
        $whereSQL
        ORDER BY f.fine_date DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', (int)$per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Render helpers ---
function render_rows_html(array $rows, int $offset): string {
    $html = '';
    $count = $offset + 1;
    if (count($rows) === 0) {
        $html .= '<tr><td colspan="9" class="text-center py-3 text-gray-500">No fines found.</td></tr>';
        return $html;
    }
    foreach ($rows as $row) {
        $member = htmlspecialchars($row['first_name'] . ' ' . $row['last_name']);
        $loan_id = htmlspecialchars($row['loan_id']);
        $fine_amount = number_format((float)$row['fine_amount'], 2);
        $paid_amount = number_format((float)$row['paid_amount'], 2);
        $balance = number_format((float)$row['balance'], 2);
        $reason = htmlspecialchars($row['reason']);
        $fine_date = htmlspecialchars(date("d-M-Y", strtotime($row['fine_date'])));
        $status_label = '';
        if ($row['status'] === 'paid') {
            $status_label = '<span class="text-green-700 font-semibold">Paid</span>';
        } elseif ($row['status'] === 'partial') {
            $status_label = '<span class="text-yellow-600 font-semibold">Partial</span>';
        } else {
            $status_label = '<span class="text-red-600 font-semibold">Unpaid</span>';
        }

        $html .= "<tr class=\"border-b hover:bg-gray-50\">
            <td class=\"border px-2 py-1 text-xs\">{$count}</td>
            <td class=\"border px-2 py-1 text-xs\">{$member}</td>
            <td class=\"border px-2 py-1 text-xs\">Ksh {$fine_amount}</td>
            <td class=\"border px-2 py-1 text-xs\">Ksh {$paid_amount}</td>
            <td class=\"border px-2 py-1 text-xs\">Ksh {$balance}</td>
            <td class=\"border px-2 py-1 text-xs\">{$reason}</td>
            <td class=\"border px-2 py-1 text-xs\">{$fine_date}</td>
            <td class=\"border px-2 py-1 text-xs text-center\">{$status_label}</td>
        </tr>";
        $count++;
    }
    return $html;
}

function render_pagination_html(int $page, int $total_pages, string $search): string {
    $html = '';
    // simple numeric pagination; show up to 7 pages window
    $window = 3;
    $start = max(1, $page - $window);
    $end = min($total_pages, $page + $window);

    $html .= '<div class="flex justify-center gap-1 mt-3">';
    if ($page > 1) {
        $html .= '<button data-page="' . ($page - 1) . '" class="page-btn px-2 py-1 rounded border bg-gray-100 hover:bg-gray-200 text-sm">Prev</button>';
    }

    if ($start > 1) {
        $html .= '<button data-page="1" class="page-btn px-2 py-1 rounded border bg-gray-100 hover:bg-gray-200 text-sm">1</button>';
        if ($start > 2) $html .= '<span class="px-2 text-sm">...</span>';
    }

    for ($p = $start; $p <= $end; $p++) {
        $active = $p === $page ? 'bg-green-700 text-white' : 'bg-white text-gray-700 hover:bg-gray-100';
        $html .= '<button data-page="' . $p . '" class="page-btn px-2 py-1 rounded border ' . $active . ' text-sm">' . $p . '</button>';
    }

    if ($end < $total_pages) {
        if ($end < $total_pages - 1) $html .= '<span class="px-2 text-sm">...</span>';
        $html .= '<button data-page="' . $total_pages . '" class="page-btn px-2 py-1 rounded border bg-gray-100 hover:bg-gray-200 text-sm">' . $total_pages . '</button>';
    }

    if ($page < $total_pages) {
        $html .= '<button data-page="' . ($page + 1) . '" class="page-btn px-2 py-1 rounded border bg-gray-100 hover:bg-gray-200 text-sm">Next</button>';
    }
    $html .= '</div>';
    return $html;
}

// If AJAX, return JSON with table body HTML and pagination HTML
if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    $body = render_rows_html($rows, $offset);
    $pagination = render_pagination_html($page, $total_pages, htmlspecialchars($search));
    echo json_encode(['body' => $body, 'pagination' => $pagination]);
    exit;
}

// --- If not AJAX, render full page (initial load) ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Fine History</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
    /* compressed rows: smaller padding + smaller font */
    table td, table th { padding: 4px 6px; font-size: 12px; }
    .table-container { max-height: calc(100vh - 260px); overflow: auto; } /* allow scrolling if many rows */
</style>
</head>
<body class="bg-gray-100 p-4">
<div class="max-w-7xl mx-auto bg-white p-4 rounded shadow">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-lg font-semibold">Fine History</h2>
        <div class="flex items-center gap-2">
            <input id="searchInput" type="text" placeholder="Search member or loan id" value="<?= htmlspecialchars($search) ?>"
                   class="border px-2 py-1 rounded text-sm" />
            <button id="searchBtn" class="bg-green-700 text-white px-3 py-1 rounded text-sm">Search</button>
        </div>
    </div>

    <div class="table-container overflow-x-auto">
        <table class="min-w-full border border-gray-200">
            <thead class="bg-gray-200 text-xs">
                <tr>
                    <th class="border px-2 py-1">#</th>
                    <th class="border px-2 py-1">Member</th>
                    <th class="border px-2 py-1">Fine Amount</th>
                    <th class="border px-2 py-1">Paid Amount</th>
                    <th class="border px-2 py-1">Balance</th>
                    <th class="border px-2 py-1">Reason</th>
                    <th class="border px-2 py-1">Fine Date</th>
                    <th class="border px-2 py-1">Status</th>
                </tr>
            </thead>
            <tbody id="finesBody">
                <?= render_rows_html($rows, $offset) ?>
            </tbody>
        </table>
    </div>

    <div id="paginationArea">
        <?= render_pagination_html($page, $total_pages, htmlspecialchars($search)) ?>
    </div>
</div>

<script>
(function(){
    const perPage = <?= json_encode($per_page ?? 20) ?>;
    const searchInput = document.getElementById('searchInput');
    const searchBtn = document.getElementById('searchBtn');
    const finesBody = document.getElementById('finesBody');
    const paginationArea = document.getElementById('paginationArea');

    // Fetch data function
    async function fetchPage(page = 1, search = '') {
        const params = new URLSearchParams();
        params.set('ajax', '1');
        params.set('page', page);
        if (search) params.set('search', search);

        try {
            const res = await fetch(window.location.pathname + '?' + params.toString(), { credentials: 'same-origin' });
            if (!res.ok) throw new Error('Network response was not ok');
            const data = await res.json();
            finesBody.innerHTML = data.body;
            paginationArea.innerHTML = data.pagination;
            attachPageButtons(); // reattach handlers
            // scroll to top of table for better UX
            window.scrollTo({ top: document.querySelector('.table-container').getBoundingClientRect().top + window.scrollY - 80, behavior: 'smooth' });
        } catch (err) {
            console.error('Fetch error:', err);
        }
    }

    // attach click handlers to pagination buttons
    function attachPageButtons() {
        document.querySelectorAll('.page-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const p = parseInt(btn.getAttribute('data-page'), 10) || 1;
                fetchPage(p, searchInput.value.trim());
            });
        });
    }

    // initial attach
    attachPageButtons();

    // search action
    searchBtn.addEventListener('click', (e) => {
        const q = searchInput.value.trim();
        fetchPage(1, q);
    });

    // allow Enter key in the search input to trigger search
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchBtn.click();
        }
    });

    // Optional: enable browser back/forward using history API
    window.addEventListener('popstate', (e) => {
        const state = (e.state && e.state.page) ? e.state : { page: 1, search: '' };
        fetchPage(state.page || 1, state.search || '');
    });

    // push state when clicking pagination (enhancement)
    document.addEventListener('click', function(e){
        const btn = e.target.closest('.page-btn');
        if (!btn) return;
        const p = btn.getAttribute('data-page');
        const q = searchInput.value.trim();
        history.pushState({page: parseInt(p,10), search: q}, '', '?page=' + p + (q ? '&search=' + encodeURIComponent(q) : ''));
    });
})();
</script>
</body>
</html>
