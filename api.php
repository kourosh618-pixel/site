<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Content-Type: application/json; charset=UTF-8");

$conn = new mysqli('localhost', 'root', '', 'minecraft_project');
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database Connection Failed"]);
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
$input = json_decode(file_get_contents("php://input"), true);

// ==========================================
// 1. ADMIN AUTHENTICATION
// ==========================================

if ($action == 'login' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = isset($input['username']) ? $input['username'] : '';
    $pass = isset($input['password']) ? $input['password'] : '';

    if ($user === 'kourosh618' && $pass === '12345') {
        $_SESSION['admin_logged_in'] = true;
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid credentials"]);
    }
}
elseif ($action == 'check_auth') {
    echo json_encode(["logged_in" => isset($_SESSION['admin_logged_in'])]);
}
elseif ($action == 'logout') {
    unset($_SESSION['admin_logged_in']);
    echo json_encode(["status" => "success"]);
}

// ==========================================
// 2. MEMBER SYSTEM
// ==========================================

elseif ($action == 'register_member' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $input['username'];
    $pass = password_hash($input['password'], PASSWORD_DEFAULT);
    
    $check = $conn->prepare("SELECT id FROM players WHERE username = ?");
    $check->bind_param("s", $user);
    $check->execute();
    
    if($check->get_result()->num_rows > 0) {
        echo json_encode(["status"=>"error", "message"=>"Username taken"]);
    } else {
        $uuid = uniqid('web-');
        $stmt = $conn->prepare("INSERT INTO players (uuid, username, password, rank_prefix, xp_level, questions_solved) VALUES (?, ?, ?, 'Member', 0, 0)");
        $stmt->bind_param("sss", $uuid, $user, $pass);
        if($stmt->execute()) echo json_encode(["status"=>"success"]);
        else echo json_encode(["status"=>"error", "message"=>$conn->error]);
    }
}
elseif ($action == 'login_member' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $input['username'];
    $pass = $input['password'];
    
    $stmt = $conn->prepare("SELECT * FROM players WHERE username = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if($row = $res->fetch_assoc()) {
        if(password_verify($pass, $row['password'])) {
            $_SESSION['user_logged_in'] = true;
            $_SESSION['username'] = $user;
            echo json_encode(["status"=>"success"]);
        } else echo json_encode(["status"=>"error", "message"=>"Wrong password"]);
    } else echo json_encode(["status"=>"error", "message"=>"User not found"]);
}
elseif ($action == 'get_user_info') {
    if(isset($_SESSION['user_logged_in'])) {
        $user = $_SESSION['username'];
        $stmt = $conn->prepare("SELECT username, xp_level, questions_solved FROM players WHERE username = ?");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        echo json_encode(["logged_in"=>true, "data"=>$stmt->get_result()->fetch_assoc()]);
    } else echo json_encode(["logged_in"=>false]);
}
elseif ($action == 'logout_member') {
    unset($_SESSION['user_logged_in']);
    echo json_encode(["status"=>"success"]);
}
elseif ($action == 'update_stats') {
    if(isset($_SESSION['user_logged_in'])) {
        $user = $_SESSION['username'];
        $conn->query("UPDATE players SET questions_solved = questions_solved + 1, xp_level = xp_level + 10 WHERE username = '$user'");
        echo json_encode(["status"=>"success"]);
    } else echo json_encode(["status"=>"error"]);
}

// ==========================================
// 3. PUBLIC DATA (GET)
// ==========================================

elseif ($action == 'get_rankings') {
    $res = $conn->query("SELECT username, rank_prefix as player_rank, xp_level, questions_solved FROM players ORDER BY xp_level DESC LIMIT 10");
    $data = []; if($res) while($r=$res->fetch_assoc()) $data[] = $r;
    echo json_encode($data);
}
elseif ($action == 'get_maps') {
    $res = $conn->query("SELECT * FROM maps ORDER BY id DESC");
    $data = []; if($res) while($r=$res->fetch_assoc()) $data[] = $r;
    echo json_encode($data);
}
elseif ($action == 'get_quiz') {
    $sem = isset($_GET['semester']) ? intval($_GET['semester']) : 1;
    $sub = isset($_GET['subject']) ? $_GET['subject'] : '';
    $stmt = $conn->prepare("SELECT id, question_text, option_a, option_b, option_c, option_d, answer_correct FROM questions WHERE semester = ? AND subject = ?");
    $stmt->bind_param("is", $sem, $sub);
    $stmt->execute();
    $res = $stmt->get_result();
    $data = []; while($r=$res->fetch_assoc()) $data[] = $r;
    echo json_encode($data);
}

// ==========================================
// 4. ADMIN ACTIONS (POST)
// ==========================================

// دریافت لیست همه سوالات (برای مدیریت حذف)
elseif ($action == 'get_all_questions') {
    if (!isset($_SESSION['admin_logged_in'])) { echo json_encode([]); exit; }
    $res = $conn->query("SELECT id, subject, semester, question_text FROM questions ORDER BY id DESC");
    $data = []; while($r = $res->fetch_assoc()) $data[] = $r; echo json_encode($data);
}

// افزودن سوال
elseif ($action == 'add_question' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['admin_logged_in'])) { echo json_encode(["status"=>"error"]); exit; }
    
    $stmt = $conn->prepare("INSERT INTO questions (semester, subject, question_text, option_a, option_b, option_c, option_d, answer_correct, difficulty) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $diff = isset($input['difficulty']) ? $input['difficulty'] : 'Normal';
    $stmt->bind_param("issssssss", $input['semester'], $input['subject'], $input['text'], $input['a'], $input['b'], $input['c'], $input['d'], $input['correct'], $diff);
    
    if($stmt->execute()) echo json_encode(["status"=>"success"]);
    else echo json_encode(["status"=>"error", "message"=>$conn->error]);
}

// حذف سوال
elseif ($action == 'delete_question' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['admin_logged_in'])) { echo json_encode(["status"=>"error"]); exit; }
    $id = intval($input['id']);
    if($conn->query("DELETE FROM questions WHERE id=$id")) echo json_encode(["status"=>"success"]);
    else echo json_encode(["status"=>"error"]);
}

// افزودن مپ
elseif ($action == 'add_map' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['admin_logged_in'])) { echo json_encode(["status"=>"error"]); exit; }
    
    $stmt = $conn->prepare("INSERT INTO maps (title, description, level_tag, image_url, timer_minutes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $input['title'], $input['desc'], $input['tag'], $input['img'], $input['time']);
    
    if($stmt->execute()) echo json_encode(["status"=>"success"]);
    else echo json_encode(["status"=>"error", "message"=>$conn->error]);
}

// حذف مپ
elseif ($action == 'delete_map' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['admin_logged_in'])) { echo json_encode(["status"=>"error"]); exit; }
    $id = intval($input['id']);
    if($conn->query("DELETE FROM maps WHERE id=$id")) echo json_encode(["status"=>"success"]);
    else echo json_encode(["status"=>"error"]);
}

else {
    echo json_encode(["status" => "error", "message" => "Invalid Action"]);
}

$conn->close();
?>
