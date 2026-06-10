<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'professor') { header("location: index.php"); exit; }
require_once "config.php";

$students = [];
$search_triggered = false;
$branch = $year = $date = $hour = '';
$existing_attendance = [];

// Fetch distinct metadata to populate form fields dynamically
$dynamic_branches = [];
$branch_query = mysqli_query($conn, "SELECT DISTINCT branch FROM users WHERE role='student' AND branch IS NOT NULL AND branch != ''");
while($b_row = mysqli_fetch_assoc($branch_query)) { $dynamic_branches[] = $b_row['branch']; }

$dynamic_years = [];
$year_query = mysqli_query($conn, "SELECT DISTINCT year FROM users WHERE role='student' AND year IS NOT NULL ORDER BY year ASC");
while($y_row = mysqli_fetch_assoc($year_query)) { $dynamic_years[] = $y_row['year']; }

// Form submission to view a specific class slot
if (isset($_POST['find_students'])) {
    $branch = mysqli_real_escape_string($conn, $_POST['branch']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    $date = $_POST['date'];
    $hour = mysqli_real_escape_string($conn, $_POST['hour']);
    
    // 1. Check if attendance records already exist for this combination
    $check_attendance_sql = "
        SELECT student_id, status 
        FROM attendance a
        JOIN users u ON a.student_id = u.id
        WHERE u.branch = '$branch' AND u.year = '$year' AND a.date = '$date' AND a.hour = '$hour'
    ";
    $check_result = mysqli_query($conn, $check_attendance_sql);
    
    $is_already_marked = false;
    if ($check_result && mysqli_num_rows($check_result) > 0) {
        $is_already_marked = true;
        while ($att_row = mysqli_fetch_assoc($check_result)) {
            $existing_attendance[$att_row['student_id']] = $att_row['status'];
        }
    }

    // 2. Load the base list of registered students for this cohort
    $query = "SELECT id, username, name FROM users WHERE role='student' AND branch='$branch' AND year='$year'";
    $result = mysqli_query($conn, $query);
    while($row = mysqli_fetch_assoc($result)) {
        if ($is_already_marked) {
            $row['saved_status'] = isset($existing_attendance[$row['id']]) ? $existing_attendance[$row['id']] : 'Absent';
            $row['mode'] = 'edit';
        } else {
            $row['saved_status'] = ''; 
            $row['mode'] = 'new';
        }
        $students[] = $row;
    }
    $search_triggered = true;
}

// Processing the saved log submissions
if (isset($_POST['submit_attendance'])) {
    $date = $_POST['date'];
    $hour = mysqli_real_escape_string($conn, $_POST['hour']);
    $student_ids = $_POST['student_ids'] ?? [];
    $attendance_status = $_POST['status'] ?? [];
    $submission_mode = $_POST['submission_mode'];

    foreach ($student_ids as $s_id) {
        $status = isset($attendance_status[$s_id]) ? 'Present' : 'Absent';
        
        if ($submission_mode === 'edit') {
            $verify_exists = mysqli_query($conn, "SELECT id FROM attendance WHERE student_id = '$s_id' AND date = '$date' AND hour = '$hour'");
            if (mysqli_num_rows($verify_exists) > 0) {
                mysqli_query($conn, "UPDATE attendance SET status = '$status' WHERE student_id = '$s_id' AND date = '$date' AND hour = '$hour'");
            } else {
                mysqli_query($conn, "INSERT INTO attendance (student_id, date, hour, status) VALUES ('$s_id', '$date', '$hour', '$status')");
            }
        } else {
            mysqli_query($conn, "INSERT INTO attendance (student_id, date, hour, status) VALUES ('$s_id', '$date', '$hour', '$status')");
        }
    }
    echo "<script>alert('Attendance updated successfully!'); window.location.href='professor_dashboard.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professor Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800">
    <header class="bg-white border-b border-slate-200 sticky top-0 z-10">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="bg-indigo-600 text-white w-10 h-10 rounded-xl flex items-center justify-center font-bold text-lg">P</div>
                <div>
                    <h1 class="text-md font-bold text-slate-900">Faculty Dashboard</h1>
                    
                </div>
            </div>
            <a href="logout.php" class="bg-rose-50 hover:bg-rose-100 text-rose-600 px-4 py-2 rounded-xl text-sm font-medium transition-colors">Logout</a>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
            <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Branch</label>
                    <select name="branch" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm bg-white">
                        <option value="">-- Select --</option>
                        <?php foreach($dynamic_branches as $db) { echo "<option value='$db' ".($db==$branch?'selected':'').">$db</option>"; } ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Year</label>
                    <select name="year" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm bg-white">
                        <option value="">-- Select --</option>
                        <?php foreach($dynamic_years as $dy) { echo "<option value='$dy' ".($dy==$year?'selected':'').">Year $dy</option>"; } ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Date</label>
                    <input type="date" name="date" value="<?php echo $date ? $date : date('Y-m-d'); ?>" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Hour</label>
                    <select name="hour" required class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-indigo-600 text-sm bg-white">
                        <option value="1st Hour" <?php if($hour == '1st Hour') echo 'selected'; ?>>1st Hour</option>
                        <option value="2nd Hour" <?php if($hour == '2nd Hour') echo 'selected'; ?>>2nd Hour</option>
                        <option value="3rd Hour" <?php if($hour == '3rd Hour') echo 'selected'; ?>>3rd Hour</option>
                        <option value="4th Hour" <?php if($hour == '4th Hour') echo 'selected'; ?>>4th Hour</option>
                        <option value="5th Hour" <?php if($hour == '5th Hour') echo 'selected'; ?>>5th Hour</option>
                        <option value="6th Hour" <?php if($hour == '6th Hour') echo 'selected'; ?>>6th Hour</option>
                    </select>
                </div>
                <button type="submit" name="find_students" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 rounded-xl transition-colors text-sm shadow-sm h-9">Load List</button>
            </form>
        </div>

        <?php if ($search_triggered) { 
            $current_mode = isset($students[0]['mode']) ? $students[0]['mode'] : 'new';
        ?>
        <form method="POST" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <input type="hidden" name="date" value="<?php echo $date; ?>">
            <input type="hidden" name="hour" value="<?php echo $hour; ?>">
            <input type="hidden" name="submission_mode" value="<?php echo $current_mode; ?>">
            
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">Session: <?php echo htmlspecialchars($branch)." - Year ".htmlspecialchars($year); ?></h3>
                    <p class="text-xs text-slate-500 mt-0.5">Slot: <?php echo htmlspecialchars($hour); ?> on <?php echo htmlspecialchars($date); ?></p>
                </div>
                <div>
                    <?php if ($current_mode === 'edit') { ?>
                        <span class="inline-block bg-amber-50 text-amber-700 border border-amber-200 px-3 py-1 rounded-lg text-xs font-bold">⚠️ Modifying Saved Attendance</span>
                    <?php } else { ?>
                        <span class="inline-block bg-blue-50 text-blue-700 border border-blue-200 px-3 py-1 rounded-lg text-xs font-bold">✨ Fresh Entry Session</span>
                    <?php } ?>
                </div>
            </div>
            
            <?php if(empty($students)) { ?>
                <p class="p-6 text-center text-slate-500 text-sm font-medium">No students registered here.</p>
            <?php } else { ?>
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100 text-slate-600 text-xs font-semibold uppercase">
                            <th class="px-6 py-3">Roll Number</th>
                            <th class="px-6 py-3">Name</th>
                            <th class="px-6 py-3">Mark Present</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach($students as $student) { 
                            if ($current_mode === 'edit') {
                                $is_checked = ($student['saved_status'] === 'Present') ? 'checked' : '';
                            } else {
                                $is_checked = ''; // Default to clean unchecked boxes for fresh entry sessions
                            }
                        ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-3.5 font-mono text-xs font-bold"><?php echo htmlspecialchars($student['username']); ?></td>
                            <td class="px-6 py-3.5 font-medium text-slate-700"><?php echo htmlspecialchars($student['name']); ?></td>
                            <td class="px-6 py-3.5">
                                <input type="hidden" name="student_ids[]" value="<?php echo $student['id']; ?>">
                                <input type="checkbox" name="status[<?php echo $student['id']; ?>]" value="Present" <?php echo $is_checked; ?> class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 transition-all">
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200">
                    <button type="submit" name="submit_attendance" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-6 py-2 rounded-xl transition-colors text-sm shadow-sm">
                        <?php echo ($current_mode === 'edit') ? 'Update Attendance Log' : 'Commit Attendance Log'; ?>
                    </button>
                </div>
            <?php } ?>
        </form>
        <?php } ?>
    </main>
</body>
</html>