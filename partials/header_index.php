<?php
require 'config/database.php';
header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
header("Expires: Sat, 1 Jul 2000 05:00:00 GMT"); // Fecha en el pasado
?>
<body class="grid-container">
<header class="header fixed-top" id="header">
        <nav class="navbar navbar-expand-md navbar-dark">
            <div class="container-fluid">
                <!--Logotipo-->
                <a class="navbar-brand" href="home.php" id="logo"> 
                    <img src="img/aiti.png" alt="AI-TI"> 
                </a>
                <!--Botón Menu-->
                <button class="navbar-toggler" type="button" 
                    data-bs-toggle="collapse" 
                    data-bs-target="#menu-collapse" 
                    aria-controls="menu-collapse" 
                    aria-expanded="false" 
                    aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <!--Menu colapsable-->
                <div class="collapse navbar-collapse" id="menu-collapse" style="background-color: #073E63;">
                    <ul class="navbar-nav mx-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="<?= ROOT_URL ?>conocenos.php">Conoce AI-TI</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= ROOT_URL ?>soluciones.php">Soluciones</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= ROOT_URL ?>blog.php">Blog</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= ROOT_URL ?>empleos.php">Oportunidades de Empleo</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= ROOT_URL ?>examen/">Evaluación Técnica</a>
                        </li>                      
                    </ul>
                    <!--Redes Sociales-->
                    <ul class="navbar-nav flex-row flex-wrap md-auto">
                        <li class="nav-item col-4 col-md-auto">
                            <a class="nav-link" target="_blank" rel="noopener noreferrer" href="https://www.facebook.com/profile.php?id=100083620180531" aria-label="Facebook"> 
                                <i class="bi bi-facebook"></i> 
                            </a>
                        </li>
                        <li class="nav-item col-4 col-md-auto">
                            <a class="nav-link" target="_blank" rel="noopener noreferrer" href="https://www.instagram.com/aiti.mx" aria-label="Instagram"> 
                                <i class="bi bi-instagram"></i> 
                            </a>
                        </li>
                        <li class="nav-item col-4 col-md-auto">
                            <a class="nav-link" target="_blank" rel="noopener noreferrer" href="https://www.linkedin.com/in/ai-ti-sa-de-cv-5577b823b/" aria-label="LinkedIn">
                                <i class="bi bi-linkedin"></i> 
                            </a>
                        </li>
                    </ul>
                    <!--Boton Contacto-->
                    <div class="d-flex my-2 my-md-0">
                        <a href="<?= ROOT_URL ?>contacto.php" class="btn btn-info" role="button">Contacto</a>
                    </div>
                </div>
             </div>
        </nav>
    </header>
