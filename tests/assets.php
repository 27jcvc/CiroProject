<?php
// Detecta estilos y scripts incrustados en las plantillas sin ejecutar la aplicación.
// Ejecutar con php tests/assets.php desde la raíz. Devuelve 1 si hay coincidencias.
if (PHP_SAPI !== 'cli') exit;
$errors = 0; // Un archivo con varias coincidencias cuenta una sola vez.
$views = new RecursiveDirectoryIterator(__DIR__ . '/../view', FilesystemIterator::SKIP_DOTS);
foreach (new RecursiveIteratorIterator($views) as $file) {
    if ($file->getExtension() !== 'php') continue;
    $html = '';
    // El analizador de PHP distingue los comentarios del HTML que se imprime. Así los ejemplos de
    // etiquetas en la documentación no cuentan como recursos.
    foreach (token_get_all(file_get_contents($file->getPathname())) as $token) {
        // Incluye los fragmentos HTML construidos con echo y heredoc en ArticlesPage.
        $html .= is_array($token) && in_array($token[0], [
            T_INLINE_HTML, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE
        ], true) ? $token[1] : ' ';
    }
    if (preg_match('~<style\b|<script\b(?![^>]*\bsrc\s*=)|<[^>]+\s(?:style|on[a-z]+)\s*=|cdn\.tailwindcss\.com~i', $html)) {
        echo $file->getPathname(), PHP_EOL;
        $errors++;
    }
}
echo "Vistas con recursos incrustados: $errors", PHP_EOL;
exit($errors ? 1 : 0);
