<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') { header("location: index.php"); exit; }
require_once "config.php";

$student_id = $_SESSION['user_id'];

// Get student metadata (Branch and Year)
$user_query = mysqli_query($conn, "SELECT name, branch, year FROM users WHERE id = $student_id");
$user_data = mysqli_fetch_assoc($user_query);
$branch = $user_data['branch'];
$year = $user_data['year'];

// 1. Get total hours conducted for this entire batch (Branch and Year)
$total_classes_query = mysqli_query($conn, "
    SELECT COUNT(DISTINCT a.date, a.hour) as total_conducted 
    FROM attendance a 
    JOIN users u ON a.student_id = u.id 
    WHERE u.branch = '$branch' AND u.year = '$year'
");
$total_classes = mysqli_fetch_assoc($total_classes_query)['total_conducted'];

// 2. Get hours this specific student was actually marked 'Present'
$present_q = mysqli_query($conn, "
    SELECT COUNT(*) as present 
    FROM attendance 
    WHERE student_id = $student_id AND status = 'Present'
");
$present_classes = mysqli_fetch_assoc($present_q)['present'];

// 3. Calculate true percentage based on total semester classes conducted so far
$percentage = ($total_classes > 0) ? round(($present_classes / $total_classes) * 100, 2) : 0;


// --- MODIFIED: 6-HOUR EXPANDED CONFIGURATION ---
// These keys match the numeric prefix identifiers (e.g. "1st", "2nd", etc.)
$hour_columns = [
    "1st" => "1st Hour",
    "2nd" => "2nd Hour",
    "3rd" => "3rd Hour",
    "4th" => "4th Hour",
    "5th" => "5th Hour",
    "6th" => "6th Hour"
];

// Fetch all entries for this specific student sorted by date
$attendance_result = mysqli_query($conn, "SELECT date, hour, status FROM attendance WHERE student_id = $student_id ORDER BY date DESC");

// Group attendance records by date array structure
$matrix_data = [];
while($row = mysqli_fetch_assoc($attendance_result)) {
    $date = $row['date'];
    $db_hour = strtolower(trim($row['hour'])); // Clean text variances
    $status = $row['status'];
    
    // Check which of our 6 columns matches this database entry
    $matched_slot = null;
    foreach($hour_columns as $key => $label) {
        if (strpos($db_hour, $key) !== false) {
            $matched_slot = $key;
            break;
        }
    }
    
    if($matched_slot) {
        $matrix_data[$date][$matched_slot] = $status;
    } else {
        // Fallback: If no custom text matches, use raw string slug to prevent losing logs
        $matrix_data[$date][$db_hour] = $status;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="bg-indigo-600 text-white w-10 h-10 rounded-xl flex items-center justify-center font-bold text-lg">S</div>
                <div>
                    <h1 class="text-md font-bold text-slate-900"><?php echo htmlspecialchars($user_data['name']); ?></h1>
                    <p class="text-xs text-slate-500"><?php echo htmlspecialchars($branch); ?> — Year <?php echo htmlspecialchars($year); ?></p>
                </div>
            </div>
            <a href="logout.php" class="bg-rose-50 hover:bg-rose-100 text-rose-600 px-4 py-2 rounded-xl text-sm font-medium transition-colors">Logout</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Total Semester Hours</p>
                <p class="text-3xl font-black text-slate-900 mt-1"><?php echo $total_classes; ?> hrs</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Hours Attended</p>
                <p class="text-3xl font-black text-slate-900 mt-1"><?php echo $present_classes; ?> hrs</p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500 font-bold uppercase tracking-wider">Aggregate Percentage</p>
                <p class="text-3xl font-black mt-1 <?php echo ($percentage < 75) ? 'text-rose-600' : 'text-emerald-600'; ?>"><?php echo $percentage; ?>%</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-slate-900 text-sm">Attendance Timetable </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100 text-slate-600 text-xs font-semibold uppercase">
                            <th class="px-6 py-4 w-36">Date</th>
                            <?php foreach($hour_columns as $key => $label) { ?>
                                <th class="px-2 py-4 text-center tracking-wider w-28"><?php echo $label; ?></th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if(empty($matrix_data)) { ?>
                            <tr><td colspan="7" class="px-6 py-8 text-center text-slate-400 font-medium">No recorded session entries found.</td></tr>
                        <?php } ?>
                        
                        <?php foreach($matrix_data as $date_string => $hours_logged) { ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-4 font-semibold text-slate-600 whitespace-nowrap"><?php echo date("d M Y", strtotime($date_string)); ?></td>
                            
                            <?php foreach($hour_columns as $key => $label) { ?>
                                <td class="px-2 py-3 text-center">
                                    <?php 
                                    // Robust check against the key identifier
                                    if(isset($hours_logged[$key])) { 
                                        $status_val = $hours_logged[$key];
                                        $is_present = ($status_val == 'Present');
                                        $badge = $is_present ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200';
                                    ?>
                                        <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold border <?php echo $badge; ?>">
                                            <?php echo $status_val; ?>
                                        </span>
                                    <?php } else { ?>
                                        <span class="text-slate-300 font-bold">-</span>
                                    <?php } ?>
                                </td>
                            <?php } ?>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>