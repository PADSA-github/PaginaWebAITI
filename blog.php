<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog &bull; AI-TI</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Amaranth&family=Josefin+Slab&family=Montserrat:wght@400;500;600;700&family=Poppins&display=swap" rel="stylesheet">
</head>

<body class="d-flex flex-column min-vh-100">
    <?php
    include 'partials/header.php';

    $featured = null;
    $posts = null;
    $all_categories = null;
    $posts_count = 0;

    if (isset($conecction) && $conecction) {
        try {
            $featured_query = "SELECT * FROM posts_blog WHERE destacado = 1 ORDER BY fecha_hora DESC LIMIT 1";
            $featured_result = mysqli_query($conecction, $featured_query);
            if ($featured_result && mysqli_num_rows($featured_result) === 1) {
                $featured = mysqli_fetch_assoc($featured_result);
            }

            $post_query = "SELECT * FROM posts_blog ORDER BY fecha_hora DESC";
            $posts = mysqli_query($conecction, $post_query);
            $posts_count = $posts ? mysqli_num_rows($posts) : 0;

            $all_categories_query = "SELECT * FROM categoriasblog ORDER BY titulo ASC";
            $all_categories = mysqli_query($conecction, $all_categories_query);
        } catch (Throwable $e) {
            $featured = null;
            $posts = null;
            $all_categories = null;
            $posts_count = 0;
        }
    }
    ?>

    <main class="blog-page-main">
        <!-- Encabezado Blog -->
        <section class="blog-hero mt-0">
            <div class="container">
                <h1>Blog y Tendencias AI-TI</h1>
                <p>Artículos técnicos, innovación tecnológica y novedades de nuestra comunidad.</p>
            </div>
        </section>

        <!-- Entrada Destacada -->
        <?php if ($featured) : ?>
            <section class="featured">
                <div class="container featured__container">
                    <div class="post__thumbnail">
                        <a href="<?= ROOT_URL ?>post.php?id=<?= (int)$featured['id'] ?>">
                            <img src="./img_cargas/<?= htmlspecialchars($featured['foto'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($featured['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                        </a>
                    </div>
                    <div class="post__info">
                        <?php
                        $id_categoria = (int)$featured['id_categoria'];
                        $categoria_result = mysqli_query($conecction, "SELECT * FROM categoriasblog WHERE id = $id_categoria LIMIT 1");
                        $categoria = $categoria_result ? mysqli_fetch_assoc($categoria_result) : null;
                        ?>
                        <?php if ($categoria) : ?>
                            <a href="<?= ROOT_URL ?>category-posts.php?id=<?= $id_categoria ?>" class="category__button">
                                <?= htmlspecialchars($categoria['titulo'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endif ?>
                        <h2 class="post__title mt-2">
                            <a href="<?= ROOT_URL ?>post.php?id=<?= (int)$featured['id'] ?>">
                                <?= htmlspecialchars($featured['titulo'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h2>
                        <p class="post_body text-start">
                            <?= htmlspecialchars(mb_substr(strip_tags(html_entity_decode($featured['contenido'])), 0, 300), ENT_QUOTES, 'UTF-8') ?>...
                        </p>
                        <div class="post__author">
                            <?php
                            $id_autor = (int)$featured['id_autor'];
                            $autor_result = mysqli_query($conecction, "SELECT * FROM usuarios WHERE id = $id_autor LIMIT 1");
                            $autor = $autor_result ? mysqli_fetch_assoc($autor_result) : null;
                            ?>
                            <?php if ($autor) : ?>
                                <div class="post__author-avatar">
                                    <img src="./img_cargas/<?= htmlspecialchars($autor['avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($autor['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="post__author-info">
                                    <h5>Por: <?= htmlspecialchars("{$autor['nombre']} {$autor['apellido']}", ENT_QUOTES, 'UTF-8') ?></h5>
                                    <small><?= date("M d, Y - H:i", strtotime($featured['fecha_hora'])) ?></small>
                                </div>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif ?>

        <!-- Botones de Categorías -->
        <?php if ($all_categories && mysqli_num_rows($all_categories) > 0) : ?>
            <section class="category__buttons py-4">
                <div class="container d-flex flex-wrap justify-content-center gap-2">
                    <?php while ($categoria = mysqli_fetch_assoc($all_categories)) : ?>
                        <a href="<?= ROOT_URL ?>category-posts.php?id=<?= (int)$categoria['id'] ?>" class="category__button">
                            <?= htmlspecialchars($categoria['titulo'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endwhile ?>
                </div>
            </section>
        <?php endif ?>

        <!-- Listado de Entradas -->
        <section class="posts">
            <?php if ($posts && $posts_count > 0) : ?>
                <div class="container posts__container">
                    <?php while ($post = mysqli_fetch_assoc($posts)) : ?>
                        <article class="post">
                            <div class="post__thumbnail">
                                <a href="<?= ROOT_URL ?>post.php?id=<?= (int)$post['id'] ?>">
                                    <img src="./img_cargas/<?= htmlspecialchars($post['foto'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8') ?>">
                                </a>
                            </div>
                            <div class="post__info">
                                <?php
                                $id_categoria = (int)$post['id_categoria'];
                                $categoria_result = mysqli_query($conecction, "SELECT * FROM categoriasblog WHERE id = $id_categoria LIMIT 1");
                                $categoria = $categoria_result ? mysqli_fetch_assoc($categoria_result) : null;
                                ?>
                                <?php if ($categoria) : ?>
                                    <a href="<?= ROOT_URL ?>category-posts.php?id=<?= $id_categoria ?>" class="category__button">
                                        <?= htmlspecialchars($categoria['titulo'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                <?php endif ?>
                                <h2 class="mt-2">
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
            <?php else : ?>
                <div class="container">
                    <div class="blog-empty-state">
                        <i class="bi bi-journal-text fs-1" style="color: #073E63;"></i>
                        <h3 class="mt-3 fw-bold" style="color: #073E63;">Aún no hay publicaciones registradas</h3>
                        <p class="text-muted mb-4">
                            No se encontraron artículos en el blog en esta base de datos. Puedes publicar nuevos artículos desde el panel administrativo o volver al inicio.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="<?= ROOT_URL ?>home.php" class="btn btn-primary">Volver al Inicio</a>
                            <a href="<?= ROOT_URL ?>signin.php" class="btn btn-outline-primary">Iniciar Sesión Admin</a>
                        </div>
                    </div>
                </div>
            <?php endif ?>
        </section>
    </main>

    <?php
    include 'partials/footer_blog.php';
    ?>
</body>

</html>
