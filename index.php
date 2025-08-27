<?php

// set headers untuk json
header('Content-Type: application/json; charset=utf-8');
header('Acces-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

//Mensimulasi data database dengan array PHP 
$users = [
    ['id' => 1, 'nama' => 'Budi Santoso', 'email' => 'budi@gmail.com'],
    ['id' => 2, 'nama' => 'Siti Aminah', 'email' => 'siti@gmail.com']
];

//helper untuk response error
function send_error($code, $message) {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

//helper untuk ambil input json dari body request 
function get_json_input() {
    $raw = file_get_contents("php://input");
    // Periksa apakah input kosong atau tidak valid
    if ($raw === '' || $raw === false) {
        return [];
    }
    $data = json_decode($raw, true);
    // Pastikan hasil decode adalah array, jika tidak, kembalikan array kosong
    return is_array($data) ? $data : [];
}

//metode dan url dari permintaan
$Method = $_SERVER['REQUEST_METHOD'];
$url = $_SERVER["REQUEST_URI"];
$url_segment = explode('/', trim($url, '/'));

//analisis URL 
if(!isset($url_segment[1]) || $url_segment[1] !== 'users') {
    send_error(404, 'Endpoint not found');
}
$id = $url_segment[2] ?? null; //tentukan id jika ada

//logic untuk get 
if($Method === 'GET'){
    if($id === null) {
        //ambil semua pengguna
        echo json_encode($users);
    }else{
        //ambil satu pengguna berdasarkan ID
        $users = array_filter($users,fn($u) => $u['id'] == $id);
        if ($users) {
            echo json_encode(array_values($users)[0]);
        }else {
            send_error(404, 'User not found');
        }
    }
}else if ($Method === 'POST') {
  //ambil data json dari body permintaan 
  $data = get_json_input();

  //validasi input 
  if(empty($data['nama']) || empty($data['email'])) {
    send_error(400, 'Name and email are required');
  }

  //Buat data pengguna baru 
  //ambil id terakhir dan tambahkan 1 
  $new_id = end($users)['id'] + 1;
  $new_users = [
    'id' => $new_id,
    'nama' => $data['nama'],
    'email' => $data['email']
  ];

  //tambahkan pengguna baru ke array 
  $users[] = $new_users;

  //kirim response sukses
  http_response_code(201);
  echo json_encode($new_users);
}else if($Method === 'PUT') {
    // pastikan ID ada di URL 

    if ($id === null) {
        send_error(400, 'User ID is required for update');
    }

    //ambil data dari body permintaan
    $data = get_json_input();

    $user_found = false; //tanda user belum ketemu
    foreach ($users as &$user) {
      if($user['id'] == $id) {
        //update data
        $user['nama'] = $data['nama'] ?? $user['nama'];
        $user['email'] = $data['email'] ?? $user['email'];
        $user_found = true; // tanda user sudah ketemu
        echo json_encode($user);
        break;
      }
    }

    if(!$user_found){
        send_error(404, 'User not found');
    }
}else if($Method === 'DELETE') {
    //Pastikan ID ada di url
    if($id === null) {
        send_error(400, 'User ID is required for deletion');
    }

    $initial_count = count($users);
    //filter array untuk menghapus user dengan ID yang cocok
    $users = array_filter($users, fn($u) => $u['id'] != $id);

    //cek apakah ada data yang berhasil di hapus
    if (count($users) < $initial_count) {
        http_response_code(204); // No Content
    }else {
        send_error(404, 'user not found');
    }

}else {
    send_error(405, 'method not allowed');
}


?>