<?php
// Entrada de compatibilidad para código que cargaba la entidad y las consultas juntas.
// Operaciones sobre una joya por su ID. require_once evita repetir la
// carga.
// Esta ruta conserva la compatibilidad con los archivos antiguos. require_once evita declarar dos
// veces el modelo.
require_once __DIR__ . '/ArticleModel.php';
