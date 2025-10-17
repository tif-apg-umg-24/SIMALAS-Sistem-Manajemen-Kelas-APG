<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');
 
// Konfigurasi
$data_dir = 'data/';
$upload_dir = 'uploads/';
 
// Fungsi untuk membaca file JSON
function readJSON($filename) {
    global $data_dir;
    if (!file_exists($data_dir . $filename)) {
        return [];
    }
    $data = file_get_contents($data_dir . $filename);
    return json_decode($data, true) ?: [];
}
 
// Fungsi untuk menulis file JSON
function writeJSON($filename, $data) {
    global $data_dir;
    if (!file_exists($data_dir)) {
        mkdir($data_dir, 0777, true);
    }
    file_put_contents($data_dir . $filename, json_encode($data, JSON_PRETTY_PRINT));
    return true;
}
 
// Fungsi untuk response JSON
function jsonResponse($success, $data = null, $message = '') {
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ]);
    exit;
}
 
// Fungsi untuk mendapatkan ID terbaru
function getNextId($data) {
    if (empty($data)) return 1;
    $ids = array_column($data, 'id');
    return max($ids) + 1;
}
 
// Get action from request
$action = $_POST['action'] ?? $_GET['action'] ?? '';
 
try {
    switch ($action) {
        // ===== AUTHENTICATION =====
        case 'login':
            $nim = $_POST['nim'] ?? '';
            $password = $_POST['password'] ?? '';
 
            $users = readJSON('users.json');
            $user = null;
 
            foreach ($users as $u) {
                if ($u['nim'] === $nim && $u['password'] === $password) {
                    $user = $u;
                    break;
                }
            }
 
            if ($user) {
                // Jangan kirim password ke frontend
                unset($user['password']);
                jsonResponse(true, $user, 'Login berhasil');
            } else {
                jsonResponse(false, null, 'NIM atau password salah');
            }
            break;
 
        case 'updatePassword':
            $nim = $_POST['nim'] ?? '';
            $currentPassword = $_POST['currentPassword'] ?? '';
            $newPassword = $_POST['newPassword'] ?? '';
 
            $users = readJSON('users.json');
            $userIndex = -1;
 
            foreach ($users as $index => $user) {
                if ($user['nim'] === $nim) {
                    $userIndex = $index;
                    break;
                }
            }
 
            if ($userIndex === -1) {
                jsonResponse(false, null, 'User tidak ditemukan');
            }
 
            if ($users[$userIndex]['password'] !== $currentPassword) {
                jsonResponse(false, null, 'Password saat ini salah');
            }
 
            $users[$userIndex]['password'] = $newPassword;
            writeJSON('users.json', $users);
 
            jsonResponse(true, null, 'Password berhasil diubah');
            break;
 
        // ===== USERS =====
        case 'getUsers':
            $users = readJSON('users.json');
            // Jangan kirim password
            foreach ($users as &$user) {
                unset($user['password']);
            }
            jsonResponse(true, $users);
            break;
 
        case 'updateUser':
            $nim = $_POST['nim'] ?? '';
            $name = $_POST['name'] ?? '';
 
            $users = readJSON('users.json');
            $userIndex = -1;
 
            foreach ($users as $index => $user) {
                if ($user['nim'] === $nim) {
                    $userIndex = $index;
                    break;
                }
            }
 
            if ($userIndex === -1) {
                jsonResponse(false, null, 'User tidak ditemukan');
            }
 
            $users[$userIndex]['name'] = $name;
            writeJSON('users.json', $users);
 
            jsonResponse(true, null, 'Profil berhasil diperbarui');
            break;
 
        // ===== MATAKULIAH =====
        case 'getMatakuliah':
            $matakuliah = readJSON('matakuliah.json');
            jsonResponse(true, $matakuliah);
            break;
 
        // ===== MATERIALS =====
        case 'getMaterials':
            $materials = readJSON('materials.json');
            jsonResponse(true, $materials);
            break;
 
        case 'addMaterial':
            $title = $_POST['title'] ?? '';
            $matkul = $_POST['matkul'] ?? '';
            $description = $_POST['description'] ?? '';
            $uploadedBy = $_POST['uploadedBy'] ?? '';
 
            if (empty($title) || empty($matkul)) {
                jsonResponse(false, null, 'Judul dan mata kuliah harus diisi');
            }
 
            $materials = readJSON('materials.json');
            $newMaterial = [
                'id' => getNextId($materials),
                'title' => $title,
                'matkul' => $matkul,
                'description' => $description,
                'file' => 'new-material.pdf', // Dalam implementasi nyata, handle file upload
                'uploadedBy' => $uploadedBy,
                'uploadDate' => date('Y-m-d')
            ];
 
            $materials[] = $newMaterial;
            writeJSON('materials.json', $materials);
 
            jsonResponse(true, $newMaterial, 'Materi berhasil diupload');
            break;
 
        // ===== TASKS =====
        case 'getTasks':
            $tasks = readJSON('tasks.json');
            jsonResponse(true, $tasks);
            break;
 
        case 'addTask':
            $title = $_POST['title'] ?? '';
            $matkul = $_POST['matkul'] ?? '';
            $description = $_POST['description'] ?? '';
            $deadline = $_POST['deadline'] ?? '';
            $submissionLink = $_POST['submissionLink'] ?? '';
            $createdBy = $_POST['createdBy'] ?? '';
 
            if (empty($title) || empty($matkul) || empty($deadline)) {
                jsonResponse(false, null, 'Judul, mata kuliah, dan deadline harus diisi');
            }
 
            $tasks = readJSON('tasks.json');
            $newTask = [
                'id' => getNextId($tasks),
                'title' => $title,
                'matkul' => $matkul,
                'description' => $description,
                'deadline' => $deadline,
                'createdBy' => $createdBy,
                'submissionLink' => $submissionLink
            ];
 
            $tasks[] = $newTask;
            writeJSON('tasks.json', $tasks);
 
            // Initialize task status for all students
            $users = readJSON('users.json');
            $taskStatus = readJSON('taskStatus.json');
 
            foreach ($users as $user) {
                if ($user['role'] === 'mahasiswa') {
                    $taskStatus[] = [
                        'nim' => $user['nim'],
                        'taskId' => $newTask['id'],
                        'status' => 'belum'
                    ];
                }
            }
 
            writeJSON('taskStatus.json', $taskStatus);
 
            jsonResponse(true, $newTask, 'Tugas berhasil ditambahkan');
            break;
 
        // ===== TASK STATUS =====
        case 'getTaskStatus':
            $taskStatus = readJSON('taskStatus.json');
            jsonResponse(true, $taskStatus);
            break;
 
        case 'updateTaskStatus':
            $nim = $_POST['nim'] ?? '';
            $taskId = intval($_POST['taskId'] ?? 0);
            $status = $_POST['status'] ?? 'belum';
 
            $taskStatus = readJSON('taskStatus.json');
            $found = false;
 
            foreach ($taskStatus as &$ts) {
                if ($ts['nim'] === $nim && $ts['taskId'] === $taskId) {
                    $ts['status'] = $status;
                    $found = true;
                    break;
                }
            }
 
            if (!$found) {
                $taskStatus[] = [
                    'nim' => $nim,
                    'taskId' => $taskId,
                    'status' => $status
                ];
            }
 
            writeJSON('taskStatus.json', $taskStatus);
            jsonResponse(true, null, 'Status tugas berhasil diperbarui');
            break;
 
        // ===== KAS =====
        case 'getKas':
            $kas = readJSON('kas.json');
            jsonResponse(true, $kas);
            break;
 
        case 'updateKas':
            $kasData = $_POST['kasData'] ?? '';
 
            if (empty($kasData)) {
                jsonResponse(false, null, 'Data kas tidak valid');
            }
 
            $kasArray = json_decode($kasData, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                jsonResponse(false, null, 'Format data kas tidak valid');
            }
 
            writeJSON('kas.json', $kasArray);
            jsonResponse(true, null, 'Status kas berhasil diperbarui');
            break;
 
        default:
            jsonResponse(false, null, 'Action tidak dikenali');
    }
} catch (Exception $e) {
    jsonResponse(false, null, 'Terjadi kesalahan: ' . $e->getMessage());
}
?>