<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artículo &bull; AI-TI Blog</title>
    <link rel="icon" href="img/aiti.png" />
    <!-- Bootstrap y CSS -->
    <link rel="stylesheet" href="./css/index.css">
    <link rel="stylesheet" href="./css/blog.css">
    <link rel="stylesheet" href="./css/header-nav-footer.css">
    <link rel="stylesheet" href="./css/movil.css">
    <link rel="stylesheet" href="./css/efectos.css">
    <link rel="stylesheet" href="./css/bootstrap.min.css">
    <link rel="stylesheet" href="./animate.css/animate.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.2/font/bootstrap-icons.css">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>

<body class="d-flex flex-column min-vh-100">
    <?php
    include 'partials/header.php';

    $post = null;
    $autor = null;

    if (isset($_GET['id']) && isset($conecction) && $conecction) {
        $id = (int)filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
        try {
            $stmt = mysqli_prepare($conecction, "SELECT * FROM posts_blog WHERE id = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $post = mysqli_fetch_assoc($res);
                mysqli_stmt_close($stmt);
            }

            if ($post) {
                $id_autor = (int)$post['id_autor'];
                $autor_res = mysqli_query($conecction, "SELECT * FROM usuarios WHERE id = $id_autor LIMIT 1");
                $autor = $autor_res ? mysqli_fetch_assoc($autor_res) : null;
            }
        } catch (Throwable $e) {
            $post = null;
        }
    }
    ?>

    <main class="blog-page-main">
        <?php if ($post) : ?>
            <section class="singlepost mt-2">
                <div class="container singlepost__container">
                    <h2 class="mb-3"><?= htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($autor) : ?>
                        <div class="post__author mb-3">
                            <div class="post__author-avatar">
                                <img src="./img_cargas/<?= htmlspecialchars($autor['avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($autor['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="post__author-info">
                                <h5 class="mb-0 text-white">Por: <?= htmlspecialchars("{$autor['nombre']} {$autor['apellido']}", ENT_QUOTES, 'UTF-8') ?></h5>
                                <small class="text-white-50"><?= date("M d, Y - H:i", strtotime($post['fecha_hora'])) ?></small>
                            </div>
                        </div>
                    <?php endif ?>
                    <div class="singlepost__thumbnail">
                        <img src="./img_cargas/<?= htmlspecialchars($post['foto'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="post__body-singlepost text-white">
                        <?= nl2br(htmlspecialchars(strip_tags(html_entity_decode($post['contenido'])), ENT_QUOTES, 'UTF-8')) ?>
                    </div>
                    <div class="mt-4">
                        <a href="<?= ROOT_URL ?>blog.php" class="btn btn-info">Volver al Blog</a>
                    </div>
                </div>
            </section>
        <?php else : ?>
            <div class="container">
                <div class="blog-empty-state">
                    <h3 class="fw-bold" style="color: #073E63;">Artículo no encontrado</h3>
                    <p class="text-muted mb-3">La publicación solicitada no está disponible.</p>
                    <a href="<?= ROOT_URL ?>blog.php" class="btn btn-primary">Volver al Blog</a>
                </div>
            </div>
        <?php endif ?>
    </main>

    <?php
    include 'partials/footer_blog.php';
    ?>
</body>

</html>

