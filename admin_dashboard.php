<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("location: index.php"); exit; }
require_once "config.php";

$current_tab = isset($_GET['tab']) ? $_GET['tab'] : 'adduser';


if(isset($_POST['add_user'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $role = $_POST['role'];
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    
    // ENCRYPTION FIX: Hash the plain password securely
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $branch = ($role == 'student' && !empty($_POST['branch'])) ? "'" . mysqli_real_escape_string($conn, $_POST['branch']) . "'" : "NULL";
    $year = ($role == 'student' && !empty($_POST['year'])) ? intval($_POST['year']) : "NULL";

    // CHANGED: Insert $hashed_password instead of plain text $password
    $sql = "INSERT INTO users (username, password, role, name, branch, year) VALUES ('$username', '$hashed_password', '$role', '$name', $branch, $year)";
    
    if(mysqli_query($conn, $sql)) {
        echo "<script>alert('User Added Successfully!'); window.location.href='admin_dashboard.php?tab=adduser';</script>";
    } else {
        echo "<script>alert('Error: User ID might already exist.');</script>";
    }
}

$report_students = [];
$report_triggered = false;
$filter_branch = '';
$filter_year = '';

if(isset($_POST['view_report'])) {
    $filter_branch = mysqli_real_escape_string($conn, $_POST['filter_branch']);
    $filter_year = mysqli_real_escape_string($conn, $_POST['filter_year']);

    $total_classes_query = mysqli_query($conn, "
        SELECT COUNT(DISTINCT a.date, a.hour) as total_conducted 
        FROM attendance a 
        JOIN users u ON a.student_id = u.id 
        WHERE u.branch = '$filter_branch' AND u.year = '$filter_year'
    ");
    $total_classes = mysqli_fetch_assoc($total_classes_query)['total_conducted'];

    $s_query = mysqli_query($conn, "SELECT id, username, name FROM users WHERE role='student' AND branch='$filter_branch' AND year='$filter_year'");
    
    while($s = mysqli_fetch_assoc($s_query)) {
        $sid = $s['id'];
        $p_q = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as present FROM attendance WHERE student_id = $sid AND status = 'Present'"));
        $present = $p_q['present'];
        
        $pct = ($total_classes > 0) ? round(($present / $total_classes) * 100, 2) : 0;

        $s['percentage'] = $pct;
        $report_students[] = $s;
    }
    $report_triggered = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* CSS print rule to isolate only the report table grid when printing */
        @media print {
            body * { visibility: hidden; }
            #printable-report, #printable-report * { visibility: visible; }
            #printable-report { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">

    <header class="bg-white border-b border-slate-200 sticky top-0 z-10 no-print">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="bg-indigo-600 text-white w-10 h-10 rounded-xl flex items-center justify-center font-bold text-lg">A</div>
                <div>
                    <h1 class="text-md font-bold text-slate-900">Admin Control Center</h1>
                    <p class="text-xs text-slate-500">System Management</p>
                </div>
            </div>
            <a href="logout.php" class="bg-rose-50 hover:bg-rose-100 text-rose-600 px-4 py-2 rounded-xl text-sm font-medium transition-colors">Logout</a>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-8">
        
        <div class="flex border-b border-slate-200 mb-8 space-x-6 no-print">
            <a href="admin_dashboard.php?tab=adduser" 
               class="pb-4 text-sm font-semibold border-b-2 transition-all <?php echo ($current_tab == 'adduser') ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
               Add Users
            </a>
            <a href="admin_dashboard.php?tab=viewattendance" 
               class="pb-4 text-sm font-semibold border-b-2 transition-all <?php echo ($current_tab == 'viewattendance') ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
               View Attendance Report
            </a>
        </div>

        <?php if($current_tab == 'adduser') { ?>
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 max-w-3xl">
            <h2 class="text-xl font-bold text-slate-900 mb-1">Create User Identity Account</h2>
            <p class="text-sm text-slate-500 mb-6">Register students, faculty professors, or system administrators.</p>
            
            <form method="POST" class="space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">User ID / Roll Number</label>
                        <input type="text" name="username" placeholder="e.g., PROF404 or CSE2201" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Account Password</label>
                        <input type="password" name="password" placeholder="••••••••" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Full Legal Name</label>
                        <input type="text" name="name" placeholder="e.g., Dr. Alan Turing" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Assign Core System Role</label>
                        <select name="role" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm bg-white">
                            <option value="student">Student</option>
                            <option value="professor">Professor</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl space-y-4 border border-slate-100">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Academic Metadata (Students Only)</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Department Branch</label>
                            <input type="text" name="branch" placeholder="e.g., CSE" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm bg-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Current Academic Year</label>
                            <input type="number" name="year" min="1" max="4" placeholder="e.g., 1" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm bg-white">
                        </div>
                    </div>
                </div>

                <button type="submit" name="add_user" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-6 py-2.5 rounded-xl transition-colors text-sm shadow-sm">
                    Register User Account
                </button>
            </form>
        </div>
        <?php } ?>

        <?php if($current_tab == 'viewattendance') { ?>
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 no-print">
                <h2 class="text-xl font-bold text-slate-900 mb-1">Search Attendance Records</h2>
                <p class="text-sm text-slate-500 mb-6">Select criteria to review batch metrics.</p>
                
                <form method="POST" class="flex flex-col md:flex-row gap-4 items-end">
                    <div class="w-full md:w-1/3">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Department Branch</label>
                        <input type="text" name="filter_branch" placeholder="e.g., CSE" required value="<?php echo htmlspecialchars($filter_branch); ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm">
                    </div>
                    <div class="w-full md:w-1/3">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Academic Year </label>
                        <input type="number" name="filter_year" min="1" max="4" placeholder="e.g., 1" required value="<?php echo htmlspecialchars($filter_year); ?>" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm">
                    </div>
                    <button type="submit" name="view_report" class="w-full md:w-auto bg-indigo-600 hover:bg-indigo-700 text-white font-medium px-6 py-2.5 rounded-xl transition-colors text-sm shadow-sm">
                        Generate Report
                    </button>
                </form>
            </div>

            <?php if($report_triggered) { ?>
            <div id="printable-report" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-sm">Attendance Report for <?php echo htmlspecialchars($filter_branch) . " - Year " . htmlspecialchars($filter_year); ?></h3>
                    <button onclick="window.print()" class="no-print text-xs bg-white border border-slate-200 text-slate-600 font-medium px-3 py-1.5 rounded-lg shadow-2xs hover:bg-slate-50">Print Records</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-100 text-slate-600 text-xs font-semibold uppercase">
                                <th class="px-6 py-3">Roll Number</th>
                                <th class="px-6 py-3">Name</th>
                                <th class="px-6 py-3 text-right">Attendance Percentage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if(empty($report_students)) { ?>
                                <tr><td colspan="3" class="px-6 py-8 text-center text-slate-400 font-medium">No student records match this parameters.</td></tr>
                            <?php } ?>
                            <?php foreach($report_students as $student) { 
                                $is_low = ($student['percentage'] < 75);
                                $row_style = $is_low ? 'bg-rose-50/50 text-rose-900 hover:bg-rose-50' : 'hover:bg-slate-50/80';
                                $badge_style = $is_low ? 'bg-rose-100 text-rose-700' : 'bg-green-100 text-green-700';
                            ?>
                            <tr class="transition-colors <?php echo $row_style; ?>">
                                <td class="px-6 py-3.5 font-mono text-xs font-bold"><?php echo htmlspecialchars($student['username']); ?></td>
                                <td class="px-6 py-3.5 font-medium"><?php echo htmlspecialchars($student['name']); ?></td>
                                <td class="px-6 py-3.5 text-right font-semibold">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold <?php echo $badge_style; ?>">
                                        <?php echo $student['percentage']; ?>%
                                    </span>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php } ?>
        </div>
        <?php } ?>

    </main>

</body>
</html>