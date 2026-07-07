/**
 * Utilidades compartidas para tablas de listado (Productos, Categorias, Usuarios).
 *
 * Proposito academico:
 * - Centralizar la logica de filtrado y ordenamiento en el cliente (sin recargar la pagina).
 * - Mantener los datos en el DOM (incluido ID oculto) para que editar/eliminar sigan funcionando.
 */
(() => {
    'use strict';

    /**
     * Normaliza cadenas para comparaciones de busqueda/orden insensibles a mayusculas.
     * @param {unknown} valor Texto proveniente de una celda o del input de busqueda.
     * @returns {string}
     */
    function normalizarTexto(valor) {
        return String(valor ?? '').toLowerCase().trim();
    }

    /**
     * Determina si una fila es fila de datos (excluye filas vacias con colspan).
     * @param {HTMLTableRowElement} fila
     * @returns {boolean}
     */
    function esFilaDatos(fila) {
        return !fila.querySelector('td[colspan]');
    }

    /**
     * Inicializa busqueda en tiempo real y orden alfabetico sobre un tbody.
     *
     * Como funciona el filtro:
     * - Lee el valor del input y recorre cada fila de datos.
     * - Si el texto concatenado de la fila NO contiene la palabra clave, aplica d-none.
     * - No se eliminan nodos: al borrar el filtro las filas vuelven a mostrarse.
     *
     * Como funciona el orden:
     * - Extrae filas validas, las ordena por la columna indicada (Nombre) con localeCompare('es').
     * - Reinserta las filas en el tbody en el nuevo orden y reaplica el filtro activo.
     *
     * @param {Object} config
     * @param {string} config.tbodyId ID del tbody (ej. productos-tbody).
     * @param {string} config.buscarInputId ID del input de busqueda.
     * @param {string} config.ordenSelectId ID del select A-Z / Z-A.
     * @param {number} config.columnaNombreIndice Indice 0-based de la columna Nombre.
     */
    function initListadoTabla(config) {
        const tbody = document.getElementById(config.tbodyId);
        const inputBuscar = document.getElementById(config.buscarInputId);
        const selectOrden = document.getElementById(config.ordenSelectId);

        if (!tbody || !inputBuscar || !selectOrden) {
            return;
        }

        const indiceNombre = Number(config.columnaNombreIndice ?? 1);

        /**
         * Oculta filas que no coinciden con la palabra clave ingresada.
         */
        function aplicarFiltroBusqueda() {
            const termino = normalizarTexto(inputBuscar.value);

            tbody.querySelectorAll('tr').forEach((fila) => {
                if (!esFilaDatos(fila)) {
                    return;
                }

                const coincide = termino === '' || normalizarTexto(fila.textContent).includes(termino);
                fila.classList.toggle('d-none', !coincide);
            });
        }

        /**
         * Ordena alfabeticamente las filas visibles en memoria segun la columna Nombre.
         */
        function aplicarOrdenAlfabetico() {
            const descendente = selectOrden.value === 'desc';
            const filas = Array.from(tbody.querySelectorAll('tr')).filter(esFilaDatos);

            filas.sort((filaA, filaB) => {
                const textoA = normalizarTexto(filaA.cells[indiceNombre]?.textContent || '');
                const textoB = normalizarTexto(filaB.cells[indiceNombre]?.textContent || '');
                const comparacion = textoA.localeCompare(textoB, 'es', { sensitivity: 'base' });
                return descendente ? -comparacion : comparacion;
            });

            filas.forEach((fila) => tbody.appendChild(fila));
            aplicarFiltroBusqueda();
        }

        inputBuscar.oninput = aplicarFiltroBusqueda;
        selectOrden.onchange = aplicarOrdenAlfabetico;
    }

    window.initListadoTabla = initListadoTabla;
})();
