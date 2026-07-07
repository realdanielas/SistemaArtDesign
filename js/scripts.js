(() => {
    const contenidoDinamico = document.getElementById('contenido-dinamico');
    const menuLinks = document.querySelectorAll('.sidebar-link[data-url]');

    async function cargarContenido(url) {
        if (!contenidoDinamico || typeof url !== 'string' || url.trim() === '') {
            return;
        }

        contenidoDinamico.innerHTML = '<div class="text-muted">Cargando contenido...</div>';

        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            if (response.status === 401) {
                window.location.href = 'index.php';
                return;
            }

            if (!response.ok) {
                throw new Error('No se pudo cargar el recurso.');
            }

            const html = await response.text();
            contenidoDinamico.innerHTML = html;

            if (typeof window.initUsuariosModule === 'function' && url.startsWith('usuarios/') && url !== 'usuarios/perfil.php') {
                window.initUsuariosModule();
            }
            if (typeof window.initPerfilModule === 'function' && url === 'usuarios/perfil.php') {
                window.initPerfilModule();
            }
            if (typeof window.initCategoriasModule === 'function' && url.startsWith('categorias/')) {
                window.initCategoriasModule();
            }
            if (typeof window.initProductosModule === 'function' && url.startsWith('productos/')) {
                window.initProductosModule();
            }
            if (typeof window.initClientesModule === 'function' && url.startsWith('clientes/')) {
                window.initClientesModule();
            }
            if (typeof window.initPedidosModule === 'function' && url.startsWith('pedidos/') && url !== 'pedidos/nuevo.php') {
                window.initPedidosModule();
            }
            if (typeof window.initOrdenesModule === 'function' && (url.startsWith('ordenes/') || url === 'pedidos/nuevo.php')) {
                window.initOrdenesModule();
            }
            if (typeof window.initReportesModule === 'function' && url.startsWith('reportes/')) {
                window.initReportesModule();
            }
        } catch (error) {
            contenidoDinamico.innerHTML = `
                <div class="alert alert-danger mb-0" role="alert">
                    Ocurrió un error al cargar la vista solicitada.
                </div>
            `;
        }
    }

    function marcarActivo(linkActivo) {
        menuLinks.forEach((link) => link.classList.remove('active'));
        if (linkActivo) {
            linkActivo.classList.add('active');
        }
    }

    menuLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            const url = link.getAttribute('data-url');
            marcarActivo(link);
            cargarContenido(url);
        });
    });

    const defaultLink = document.querySelector('.sidebar-link[data-default="true"]');
    if (defaultLink) {
        marcarActivo(defaultLink);
        cargarContenido(defaultLink.getAttribute('data-url'));
    }

    async function cambiarEstadoPedido(id, accion) {
        const idPedido = Number.parseInt(String(id), 10);
        if (!Number.isInteger(idPedido) || idPedido <= 0) {
            await Swal.fire({
                icon: 'error',
                title: 'Pedido inválido',
                text: 'No se pudo identificar el pedido.',
                confirmButtonText: 'Aceptar'
            });
            return;
        }

        const confirmText = accion === 'cobrar'
            ? 'Se marcará el pedido como cobrado.'
            : 'Se marcará el pedido como entregado.';
        const confirmResult = await Swal.fire({
            icon: 'question',
            title: 'Confirmar acción',
            text: confirmText,
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar'
        });
        if (!confirmResult.isConfirmed) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('id', String(idPedido));
            formData.append('accion', String(accion));

            const response = await fetch('pedidos/actualizar_estado.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
                credentials: 'same-origin'
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'No se pudo actualizar el estado.');
            }

            await Swal.fire({
                icon: 'success',
                title: 'Estado actualizado',
                text: result.message,
                confirmButtonText: 'Aceptar'
            });
            await cargarContenido('pedidos/index.php');
        } catch (error) {
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'No se pudo actualizar el estado del pedido.',
                confirmButtonText: 'Aceptar'
            });
        }
    }

    window.cambiarEstadoPedido = cambiarEstadoPedido;
    window.cargarContenido = cargarContenido;
})();
