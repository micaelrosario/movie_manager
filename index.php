<?php

// ==============================
// CONFIGURAÇÃO DO BANCO
// ==============================

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "movie_manager";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    http_response_code(500);
    die("Erro ao conectar no banco: " . $e->getMessage());
}



// ==============================
// ROTEAMENTO
// ==============================

// Captura o caminho da URL sem parâmetros
$uri = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

// Divide em partes
$parts = array_values(array_filter(explode("/", $uri)));

// Descobre onde está "filmes" independentemente da pasta
$index = array_search("filmes", $parts);

if ($index === false) {
    http_response_code(404);
    echo "Rota não encontrada";
    exit;
}

$metodo = $_SERVER["REQUEST_METHOD"];

// Tenta pegar o ID (se existir)
$id = isset($parts[$index + 1]) ? intval($parts[$index + 1]) : null;


// ==============================
// TRATAR MÉTODO GET
// ==============================
if ($metodo == 'GET') {

    // GET /filmes?id=1
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("SELECT * FROM filmes WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
        exit;
    }

    // GET /filmes (listagem)
    $stmt = $conn->query("SELECT * FROM filmes");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}


// ==============================
// TRATAR MÉTODO POST (cadastrar)
// ==============================
if ($metodo === "POST") {

    $titulo  = $_POST['titulo']  ?? null;
    $sinopse = $_POST['sinopse'] ?? null;
    $genero  = $_POST['genero']  ?? null;
    $ano     = $_POST['ano']     ?? null;

    if (!$titulo || !$sinopse || !$genero || !$ano) {
        http_response_code(400);
        die("Preencha todos os campos");
    }

    $sql = $conn->prepare("
        INSERT INTO filmes (titulo, sinopse, genero, ano)
        VALUES (?, ?, ?, ?)
    ");

    $ok = $sql->execute([$titulo, $sinopse, $genero, $ano]);

    if ($ok) {
        echo "Filme cadastrado com sucesso!";
    } else {
        http_response_code(500);
        echo "Erro ao cadastrar filme.";
    }

    exit;
}



// ==============================
// TRATAR MÉTODO PUT (alterar)
// ==============================
if ($metodo === "PUT") {

    if ($id === null) {
        http_response_code(400);
        die("Informe o ID do filme para alterar.");
    }

    // Receber dados do PUT
    parse_str(file_get_contents("php://input"), $put);

    $titulo  = $put['titulo']  ?? null;
    $sinopse = $put['sinopse'] ?? null;
    $genero  = $put['genero']  ?? null;
    $ano     = $put['ano']     ?? null;

    $sql = $conn->prepare("
        UPDATE filmes SET titulo=?, sinopse=?, genero=?, ano=?
        WHERE id=?
    ");

    $ok = $sql->execute([$titulo, $sinopse, $genero, $ano, $id]);

    echo $ok ? "Filme atualizado!" : "Erro ao atualizar.";
    exit;
}



// ==============================
// TRATAR MÉTODO DELETE
// ==============================
if ($metodo === "DELETE") {

    if ($id === null) {
        http_response_code(400);
        die("Informe o ID do filme para excluir.");
    }

    $sql = $conn->prepare("DELETE FROM filmes WHERE id=?");
    $ok = $sql->execute([$id]);

    echo $ok ? "Filme removido!" : "Erro ao remover.";
    exit;
}



// ==============================
// ROTA DESCONHECIDA
// ==============================
http_response_code(405);
echo "Método não suportado";
exit;
