(() => {
    const puedeMutar = window.SAD_ROLE_ID === '2';
    let categorias = [];

    function escaparHtml(valor) {
        return String(valor)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function formatearPrecio(valor) {
        return new Intl.NumberFormat('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(Number(valor));
    }

    function renderizarOpcionesCategoria(seleccionado = '') {
        const opciones = ['<option value="">Seleccione una categoria</option>'];
        categorias.forEach((categoria) => {
            const selected = String(categoria.id) === String(seleccionado) ? ' selected' : '';
            opciones.push(`<option value="${escaparHtml(categoria.id)}"${selected}>${escaparHtml(categoria.nombre)}</option>`);
        });
        return opciones.join('');
    }

    function poblarSelectsCategoria(valorCrear = '', valorEditar = '') {
        const crear = document.getElementById('crear-producto-categoria');
        const editar = document.getElementById('editar-producto-categoria');
        if (crear) {
            crear.innerHTML = renderizarOpcionesCategoria(valorCrear);
        }
        if (editar) {
            editar.innerHTML = renderizarOpcionesCategoria(valorEditar);
        }
    }

    async function cargarCategorias() {
        const response = await fetch('categorias/get_categorias.php', {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok || !result.success || !Array.isArray(result.data)) {
            throw new Error(result.message || 'No se pudieron cargar las categorias.');
        }
        categorias = result.data;
    }

    function construirFilas(productos) {
        if (!Array.isArray(productos) || productos.length === 0) {
            return '<tr><td colspan="6" class="text-center text-muted py-4">No hay productos registrados.</td></tr>';
        }

        return productos.map((producto) => `
            <tr>
                <td class="d-none">${escaparHtml(producto.id)}</td>
                <td>${escaparHtml(producto.nombre)}</td>
                <td>${escaparHtml(producto.categoria_nombre)}</td>
                <td>$${escaparHtml(formatearPrecio(producto.precio))}</td>
                <td>${escaparHtml(producto.stock)}</td>
                <td>${puedeMutar ? `
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-primary btn-editar-producto"
                            data-id="${escaparHtml(producto.id)}"
                            data-nombre="${escaparHtml(producto.nombre)}"
                            data-descripcion="${escaparHtml(producto.descripcion || '')}"
                            data-precio="${escaparHtml(producto.precio)}"
                            data-stock="${escaparHtml(producto.stock)}"
                            data-id-categoria="${escaparHtml(producto.id_categoria)}"
                            title="Editar">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-producto" data-id="${escaparHtml(producto.id)}" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>` : '<span class="text-muted small">Solo lectura</span>'}
                </td>
            </tr>
        `).join('');
    }

    function validarCamposNumericos(form) {
        const precioInput = form.querySelector('input[name="precio"]');
        const stockInput = form.querySelector('input[name="stock"]');

        if (!precioInput || !stockInput) {
            return true;
        }

        const precio = Number.parseFloat(precioInput.value);
        const stock = Number.parseInt(stockInput.value, 10);

        if (!Number.isFinite(precio) || precio < 0) {
            precioInput.setCustomValidity('invalido');
        } else {
            precioInput.setCustomValidity('');
        }

        if (!Number.isInteger(stock) || stock < 0) {
            stockInput.setCustomValidity('invalido');
        } else {
            stockInput.setCustomValidity('');
        }

        return form.checkValidity();
    }

    function esFilaDatosProducto(fila) {
        return fila instanceof HTMLTableRowElement && !fila.querySelector('td[colspan]');
    }

    function parsearPrecioCelda(fila) {
        const texto = fila.cells[3]?.textContent || '0';
        return Number.parseFloat(texto.replace(/[^0-9.-]+/g, '')) || 0;
    }

    function aplicarOrdenPrecioProductos() {
        const tbody = document.getElementById('productos-tbody');
        const selectPrecio = document.getElementById('productos-orden-precio');
        if (!tbody || !selectPrecio || selectPrecio.value === '') {
            return;
        }

        const descendente = selectPrecio.value === 'desc';
        const filas = Array.from(tbody.querySelectorAll('tr')).filter(esFilaDatosProducto);
        filas.sort((filaA, filaB) => {
            const diff = parsearPrecioCelda(filaA) - parsearPrecioCelda(filaB);
            return descendente ? -diff : diff;
        });
        filas.forEach((fila) => tbody.appendChild(fila));
    }

    function inicializarOrdenPrecioProductos() {
        const selectPrecio = document.getElementById('productos-orden-precio');
        if (!selectPrecio) {
            return;
        }

        selectPrecio.onchange = () => {
            if (selectPrecio.value === '') {
                cargarProductos();
                return;
            }
            aplicarOrdenPrecioProductos();
        };
    }

    async function cargarProductos() {
        const tbody = document.getElementById('productos-tbody');
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Cargando productos...</td></tr>';

        try {
            const response = await fetch('productos/get_productos.php', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo obtener la lista de productos.');
            }

            tbody.innerHTML = construirFilas(result.data);
            inicializarAccionesTabla();
            if (typeof window.initListadoTabla === 'function') {
                window.initListadoTabla({
                    tbodyId: 'productos-tbody',
                    buscarInputId: 'productos-buscar',
                    ordenSelectId: 'productos-orden',
                    columnaNombreIndice: 1
                });
            }
            inicializarOrdenPrecioProductos();
            aplicarOrdenPrecioProductos();
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Error al cargar productos.</td></tr>';
        }
    }

    function inicializarFormularioCrear() {
        const form = document.getElementById('form-crear-producto');
        const modalEl = document.getElementById('productoCrearModal');
        const btn = document.getElementById('btn-crear-producto');
        if (!form || !modalEl || !btn) {
            return;
        }

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            validarCamposNumericos(form);
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Guardando...';
            try {
                const response = await fetch('productos/guardar.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo crear el producto.');
                }

                modal.hide();
                form.reset();
                form.classList.remove('was-validated');
                poblarSelectsCategoria('', document.getElementById('editar-producto-categoria')?.value || '');
                await Swal.fire({ icon: 'success', title: 'Producto creado', text: result.message, confirmButtonText: 'Aceptar' });
                cargarProductos();
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Error al guardar', text: error.message || 'Ocurrio un error inesperado.', confirmButtonText: 'Reintentar' });
            } finally {
                btn.disabled = false;
                btn.textContent = 'Guardar';
            }
        });
    }

    function inicializarFormularioEditar() {
        const form = document.getElementById('form-editar-producto');
        const modalEl = document.getElementById('productoEditarModal');
        const btn = document.getElementById('btn-editar-producto');
        if (!form || !modalEl || !btn) {
            return;
        }

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            validarCamposNumericos(form);
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Actualizando...';
            try {
                const response = await fetch('productos/actualizar.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo actualizar el producto.');
                }

                modal.hide();
                form.reset();
                form.classList.remove('was-validated');
                await Swal.fire({ icon: 'success', title: 'Producto actualizado', text: result.message, confirmButtonText: 'Aceptar' });
                cargarProductos();
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Error al actualizar', text: error.message || 'Ocurrio un error inesperado.', confirmButtonText: 'Reintentar' });
            } finally {
                btn.disabled = false;
                btn.textContent = 'Actualizar';
            }
        });
    }

    function inicializarAccionesTabla() {
        const modalEditarEl = document.getElementById('productoEditarModal');
        const modalEditar = modalEditarEl ? bootstrap.Modal.getOrCreateInstance(modalEditarEl) : null;

        document.querySelectorAll('.btn-editar-producto').forEach((boton) => {
            boton.addEventListener('click', () => {
                if (!modalEditar) {
                    return;
                }
                document.getElementById('editar-producto-id').value = boton.getAttribute('data-id') || '';
                document.getElementById('editar-producto-nombre').value = boton.getAttribute('data-nombre') || '';
                document.getElementById('editar-producto-descripcion').value = boton.getAttribute('data-descripcion') || '';
                document.getElementById('editar-producto-precio').value = boton.getAttribute('data-precio') || '';
                document.getElementById('editar-producto-stock').value = boton.getAttribute('data-stock') || '';
                poblarSelectsCategoria(
                    document.getElementById('crear-producto-categoria')?.value || '',
                    boton.getAttribute('data-id-categoria') || ''
                );
                modalEditar.show();
            });
        });

        document.querySelectorAll('.btn-eliminar-producto').forEach((boton) => {
            boton.addEventListener('click', async () => {
                const id = boton.getAttribute('data-id');
                const nombreProducto = boton.closest('tr')?.querySelector('td:nth-child(2)')?.textContent?.trim() || 'seleccionado';
                if (!id) {
                    return;
                }

                const confirmacion = await Swal.fire({
                    icon: 'warning',
                    title: 'Eliminar producto',
                    text: `¿Estás seguro de eliminar el producto ${nombreProducto}?`,
                    showCancelButton: true,
                    confirmButtonText: 'Si, eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#dc3545'
                });
                if (!confirmacion.isConfirmed) {
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('id', id);
                    const response = await fetch('productos/eliminar.php', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                        credentials: 'same-origin'
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'No se pudo eliminar el producto.');
                    }

                    await Swal.fire({ icon: 'success', title: 'Producto eliminado', text: result.message, confirmButtonText: 'Aceptar' });
                    cargarProductos();
                } catch (error) {
                    Swal.fire({ icon: 'error', title: 'Error al eliminar', text: error.message || 'Ocurrio un error inesperado.', confirmButtonText: 'Aceptar' });
                }
            });
        });
    }

    function initProductosModule() {
        cargarCategorias()
            .then(() => {
                poblarSelectsCategoria('', '');
                inicializarFormularioCrear();
                inicializarFormularioEditar();
                cargarProductos();
            })
            .catch((error) => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error de configuracion',
                    text: error.message || 'No se pudo inicializar el modulo de productos.',
                    confirmButtonText: 'Aceptar'
                });
            });
    }

    window.initProductosModule = initProductosModule;
})();
