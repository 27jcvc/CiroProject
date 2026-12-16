// Node reinicia este archivo al cambiar una vista, un script o el tema.
// output.css queda fuera de las rutas vigiladas para evitar un bucle de compilación.
const { execFileSync } = require('node:child_process');
// La ejecución síncrona espera al final de la compilación y propaga el fallo si el proceso termina
// con error.
execFileSync(process.execPath, ['--run', 'build:css'], { cwd: __dirname, stdio: 'inherit' });
