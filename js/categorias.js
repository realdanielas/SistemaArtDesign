(() => {
    const puedeMutar = window.SAD_ROLE_ID === '2';

    function escaparHtml(valor) {
        return String(valor)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function construirFilas(categorias) {
        if (!Array.isArray(categorias) || categorias.length === 0) {
            return '<tr><td colspan="3" class="text-center text-muted py-4">No hay categorias registradas.</td></tr>';
        }

        return categorias.map((categoria) => `
            <tr>
                <td class="d-none">${escaparHtml(categoria.id)}</td>
                <td>${escaparHtml(categoria.nombre)}</td>
                <td>${puedeMutar ? `
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-primary btn-editar-categoria" data-id="${escaparHtml(categoria.id)}" title="Editar">
                            <i class="bi bi-pencil-square"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-categoria" data-id="${escaparHtml(categoria.id)}" title="Eliminar">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>` : '<span class="text-muted small">Solo lectura</span>'}
                </td>
            </tr>
        `).join('');
    }

    async function cargarCategorias() {
        const tbody = document.getElementById('categorias-tbody');
        if (!tbody) {
            return;
        }

        tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-4">Cargando categorias...</td></tr>';

        try {
            const response = await fetch('categorias/get_categorias.php', {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo obtener el listado de categorias.');
            }

            tbody.innerHTML = construirFilas(result.data);
            inicializarAccionesTabla();
            if (typeof window.initListadoTabla === 'function') {
                window.initListadoTabla({
                    tbodyId: 'categorias-tbody',
                    buscarInputId: 'categorias-buscar',
                    ordenSelectId: 'categorias-orden',
                    columnaNombreIndice: 1
                });
            }
        } catch (error) {
            tbody.innerHTML = '<tr><td colspan="3" class="text-center text-danger py-4">Error al cargar categorias.</td></tr>';
        }
    }

    function inicializarFormularioCrear() {
        const form = document.getElementById('form-crear-categoria');
        const modalEl = document.getElementById('categoriaCrearModal');
        const btnGuardar = document.getElementById('btn-crear-categoria');
        if (!form || !modalEl || !btnGuardar) {
            return;
        }

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }

            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando...';

            try {
                const response = await fetch('categorias/guardar.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo crear la categoria.');
                }

                modal.hide();
                form.reset();
                form.classList.remove('was-validated');
                await Swal.fire({
                    icon: 'success',
                    title: 'Categoria creada',
                    text: result.message,
                    confirmButtonText: 'Aceptar'
                });
                cargarCategorias();
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error al guardar',
                    text: error.message || 'Ocurrio un error inesperado.',
                    confirmButtonText: 'Reintentar'
                });
            } finally {
                btnGuardar.disabled = false;
                btnGuardar.textContent = 'Guardar';
            }
        });
    }

    function inicializarFormularioEditar() {
        const form = document.getElementById('form-editar-categoria');
        const modalEl = document.getElementById('categoriaEditarModal');
        const btnEditar = document.getElementById('btn-editar-categoria');
        if (!form || !modalEl || !btnEditar) {
            return;
        }

        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }

            btnEditar.disabled = true;
            btnEditar.textContent = 'Actualizando...';

            try {
                const response = await fetch('categorias/actualizar.php', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(form),
                    credentials: 'same-origin'
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'No se pudo actualizar la categoria.');
                }

                modal.hide();
                form.reset();
                form.classList.remove('was-validated');
                await Swal.fire({
                    icon: 'success',
                    title: 'Categoria actualizada',
                    text: result.message,
                    confirmButtonText: 'Aceptar'
                });
                cargarCategorias();
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error al actualizar',
                    text: error.message || 'Ocurrio un error inesperado.',
                    confirmButtonText: 'Reintentar'
                });
            } finally {
                btnEditar.disabled = false;
                btnEditar.textContent = 'Actualizar';
            }
        });
    }

    function inicializarAccionesTabla() {
        const modalEl = document.getElementById('categoriaEditarModal');
        const modalEditar = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;

        document.querySelectorAll('.btn-editar-categoria').forEach((boton) => {
            boton.addEventListener('click', async () => {
                const id = boton.getAttribute('data-id');
                if (!id || !modalEditar) {
                    return;
                }

                try {
                    const response = await fetch(`categorias/get_categoria.php?id=${encodeURIComponent(id)}`, {
                        method: 'GET',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'No se pudo cargar la categoria.');
                    }

                    document.getElementById('editar-categoria-id').value = result.data.id;
                    document.getElementById('editar-categoria-nombre').value = result.data.nombre;
                    modalEditar.show();
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al abrir categoria',
                        text: error.message || 'Ocurrio un error inesperado.',
                        confirmButtonText: 'Aceptar'
                    });
                }
            });
        });

        document.querySelectorAll('.btn-eliminar-categoria').forEach((boton) => {
            boton.addEventListener('click', async () => {
                const id = boton.getAttribute('data-id');
                if (!id) {
                    return;
                }

                const confirmacion = await Swal.fire({
                    icon: 'warning',
                    title: 'Eliminar categoria',
                    text: 'Esta accion no se puede deshacer. Deseas continuar?',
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

                    const response = await fetch('categorias/eliminar.php', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData,
                        credentials: 'same-origin'
                    });
                    const result = await response.json();

                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'No se pudo eliminar la categoria.');
                    }

                    await Swal.fire({
                        icon: 'success',
                        title: 'Categoria eliminada',
                        text: result.message,
                        confirmButtonText: 'Aceptar'
                    });
                    cargarCategorias();
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error al eliminar',
                        text: error.message || 'Ocurrio un error inesperado.',
                        confirmButtonText: 'Aceptar'
                    });
                }
            });
        });
    }

    function initCategoriasModule() {
        inicializarFormularioCrear();
        inicializarFormularioEditar();
        cargarCategorias();
    }

    window.initCategoriasModule = initCategoriasModule;
})();
