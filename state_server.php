<?php
// server_stats.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

$conn = new mysqli('localhost', 'root', '', 'minecraft_project');
$conn->set_charset("utf8mb4");

if ($conn->connect_error) { echo json_encode([]); exit; }

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. دریافت 5 نفر برتر
if ($action == 'get_top_players') {
    $sql = "SELECT username, rank_prefix, xp_level, questions_solved, 
            IF(playtime > 100, 'Online', 'Offline') as status 
            FROM players ORDER BY xp_level DESC LIMIT 5";
            
    $result = $conn->query($sql);
    $data = [];
    if($result) while($row = $result->fetch_assoc()) $data[] = $row;
    echo json_encode($data);
}

// 2. دریافت آمار من (اطلاعات شخصی)
elseif ($action == 'get_my_stats') {
    $user = $_GET['username'];
    $sql = "SELECT * FROM players WHERE username = '$user'";
    $res = $conn->query($sql);
    if($r = $res->fetch_assoc()) {
        echo json_encode([
            "rank" => $r['rank_prefix'],
            "xp" => $r['xp_level'],
            "questions" => $r['questions_solved'],
            "coins" => 0, 
            "playtime" => floor($r['playtime'] / 60) . " ساعت"
        ]);
    } else echo json_encode(["status"=>"error"]);
}
?>
