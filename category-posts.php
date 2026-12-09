<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categoría &bull; AI-TI Blog</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body class="d-flex flex-column min-vh-100">
    <?php
    include 'partials/header.php';

    if (isset($_GET['id'])) {
        $id = (int)filter_var($_GET['id'], FILTER_SANITIZE_NUMBER_INT);
    } else {
        header('location: ' . ROOT_URL . 'blog.php');
        die();
    }

    $posts = null;
    $categoria_titulo = 'Categoría';
    $all_categories = null;

    if (isset($conecction) && $conecction) {
        try {
            $stmt_cat = mysqli_prepare($conecction, "SELECT titulo FROM categoriasblog WHERE id = ? LIMIT 1");
            if ($stmt_cat) {
                mysqli_stmt_bind_param($stmt_cat, 'i', $id);
                mysqli_stmt_execute($stmt_cat);
                $cat_res = mysqli_stmt_get_result($stmt_cat);
                if ($cat_row = mysqli_fetch_assoc($cat_res)) {
                    $categoria_titulo = $cat_row['titulo'];
                }
                mysqli_stmt_close($stmt_cat);
            }

            $stmt_posts = mysqli_prepare($conecction, "SELECT * FROM posts_blog WHERE id_categoria = ? ORDER BY fecha_hora DESC");
            if ($stmt_posts) {
                mysqli_stmt_bind_param($stmt_posts, 'i', $id);
                mysqli_stmt_execute($stmt_posts);
                $posts = mysqli_stmt_get_result($stmt_posts);
            }

            $all_categories = mysqli_query($conecction, "SELECT * FROM categoriasblog ORDER BY titulo ASC");
        } catch (Throwable $e) {
            $posts = null;
        }
    }
    ?>

    <main class="blog-page-main">
        <header class="category__title">
            <h2 class="mb-0"><?= htmlspecialchars($categoria_titulo, ENT_QUOTES, 'UTF-8') ?></h2>
        </header>

        <?php if ($posts && mysqli_num_rows($posts) > 0) : ?>
            <section class="posts py-4">
                <div class="container posts__container">
                    <?php while ($post = mysqli_fetch_assoc($posts)) : ?>
                        <article class="post">
                            <div class="post__thumbnail">
                                <a href="<?= ROOT_URL ?>post.php?id=<?= (int)$post['id'] ?>">
                                    <img src="./img_cargas/<?= htmlspecialchars($post['foto'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                </a>
                            </div>
                            <div class="post__info">
                                <h2>
                                    <a href="<?= ROOT_URL ?>post.php?id=<?= (int)$post['id'] ?>">
                                        <?= htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h2>
                                <p class="post_body text-start">
                                    <?= htmlspecialchars(mb_substr(strip_tags(html_entity_decode($post['contenido'])), 0, 300), ENT_QUOTES, 'UTF-8') ?>...
                                </p>
                                <div class="post__author">
                                    <?php
                                    $id_autor = (int)$post['id_autor'];
                                    $autor_result = mysqli_query($conecction, "SELECT * FROM usuarios WHERE id = $id_autor LIMIT 1");
                                    $autor = $autor_result ? mysqli_fetch_assoc($autor_result) : null;
                                    ?>
                                    <?php if ($autor) : ?>
                                        <div class="post__author-avatar">
                                            <img src="./img_cargas/<?= htmlspecialchars($autor['avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($autor['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                        </div>
                                        <div class="post__author-info">
                                            <h5>Por: <?= htmlspecialchars("{$autor['nombre']} {$autor['apellido']}", ENT_QUOTES, 'UTF-8') ?></h5>
                                            <small><?= date("M d, Y - H:i", strtotime($post['fecha_hora'])) ?></small>
                                        </div>
                                    <?php endif ?>
                                </div>
                            </div>
                        </article>
                    <?php endwhile ?>
                </div>
            </section>
        <?php else : ?>
            <div class="container">
                <div class="blog-empty-state">
                    <h4 class="text-center mb-3" style="color: #073E63;">No se encontraron entradas para esta categoría</h4>
                    <a href="<?= ROOT_URL ?>blog.php" class="btn btn-primary">Volver al Blog</a>
                </div>
            </div>
        <?php endif ?>

        <!-- Botones Categorías -->
        <?php if ($all_categories && mysqli_num_rows($all_categories) > 0) : ?>
            <section class="category__buttons py-4">
                <div class="container d-flex flex-wrap justify-content-center gap-2">
                    <?php while ($cat_item = mysqli_fetch_assoc($all_categories)) : ?>
                        <a href="<?= ROOT_URL ?>category-posts.php?id=<?= (int)$cat_item['id'] ?>" class="category__button">
                            <?= htmlspecialchars($cat_item['titulo'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endwhile ?>
                </div>
            </section>
        <?php endif ?>
    </main>

    <?php
    include 'partials/footer_blog.php';
    ?>
</body>

</html>
