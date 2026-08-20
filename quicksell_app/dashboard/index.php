<?php
// quicksell_app/dashboard/index.php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

session_start();

// Esta línea es la que hace la magia de "botar" al usuario si expiró
check_user_session($pdo);
// Si no ha iniciado sesión, fuera
if (!is_logged_in()) {
    redirect('../auth/login.php');
}

// Verifica al instante si fue congelado por el superadmin (usa la función global)
if (function_exists('check_account_status')) {
    check_account_status($pdo);
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'owner';
$parent_id = $_SESSION['parent_id'] ?? null;

// Lógica de contexto empresarial:
$context_user_id = ($role === 'owner' || empty($parent_id)) ? $user_id : $parent_id;

// Obtener datos del usuario en sesión
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Detección del parámetro de tienda en la URL o resolución por contexto
$store_slug_param = $_GET['store'] ?? $_GET['u'] ?? '';

if (!empty($store_slug_param)) {
    $stmt_owner = $pdo->prepare("SELECT * FROM users WHERE username = ? OR slug = ?");
    $stmt_owner->execute([$store_slug_param, $store_slug_param]);
    $store_owner = $stmt_owner->fetch();
}

if (empty($store_owner)) {
    $context_user_id = ($role === 'owner' || empty($parent_id)) ? $user_id : $parent_id;
    
    $stmt_owner = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt_owner->execute([$context_user_id]);
    $store_owner = $stmt_owner->fetch();
} else {
    $context_user_id = $store_owner['id'];
}

$store_slug = $store_owner['slug'] ?? $store_owner['username'];
$store_link = "http://" . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['PHP_SELF'])) . "/catalog.php?u=" . urlencode($store_slug);

// Obtener productos utilizando el ID de contexto correcto
$stmt_prod = $pdo->prepare("SELECT * FROM products WHERE user_id = ? ORDER BY created_at DESC");
$stmt_prod->execute([$context_user_id]);
$products = $stmt_prod->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control | <?php echo htmlspecialchars($store_owner['store_name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Vinculación a tu archivo de estilos externo (corregido) -->
    <link rel="stylesheet" href="style.css">
    <script>
        const targetStore = "<?php echo $store_slug; ?>";
        const urlParams = new URLSearchParams(window.location.search);
        
        if (targetStore && urlParams.get('store') !== targetStore) {
            urlParams.set('store', targetStore);
            window.history.replaceState({}, '', `${window.location.pathname}?${urlParams.toString()}`);
        }
    </script>
</head>
<body>
<?php if (!empty($_SESSION['is_impersonating'])): ?>
    <div style="background-color: #ff9800; color: white; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; font-family: 'Inter', sans-serif; position: sticky; top: 0; z-index: 9999; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
        <div>
            <strong>MODO EDICIÓN:</strong> Estás modificando la tienda: <strong><?php echo htmlspecialchars($_SESSION['impersonate_store_name']); ?></strong>
        </div>
        <div>
            <button onclick="window.close();" style="background-color: #fff; color: #ff9800; border: none; padding: 8px 16px; font-weight: bold; border-radius: 4px; cursor: pointer;">
                Actualizar y Cerrar
            </button>
        </div>
    </div>
<?php endif; ?>
    
 <!-- Navbar -->
    <div class="navbar">
        <div style="display: flex; align-items: center; gap: 10px;">
            <?php if(!empty($store_owner['logo_url'])): ?>
                <img src="../<?php echo htmlspecialchars($store_owner['logo_url']); ?>" alt="Logo" style="height: 32px; width: 32px; object-fit: cover; border-radius: 6px;">
            <?php endif; ?>
            <h2><?php echo htmlspecialchars($store_owner['store_name']); ?> • Panel</h2>
        </div>
        
        <div class="nav-links" style="display: flex; align-items: center; gap: 10px;">
            <!-- Panel Maestro exclusivo para tu ID de superadmin -->
            <?php if ($user_id == 1): ?>
                <a href="admin_stores.php" style="background: #0f172a; color: #fff; padding: 8px 14px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.9rem;">⚡ Panel Maestro (Tiendas)</a>
            <?php endif; ?>

            <!-- Botón exclusivo para tu correo principal de superadministrador -->
            <?php if (isset($user['email']) && trim($user['email']) === '1@gmail.com'): ?>
                <button onclick="window.open('crear_usuario.php', '_blank', 'width=500,height=650')" class="btn-admin" style="background: #0d9488; color: white; padding: 8px 15px; border-radius: 6px; border: none; cursor: pointer; font-weight: 600; font-size: 0.9rem; margin-right: 10px;">
                    + Crear Usuario Temporal
                </button>
            <?php endif; ?>
            
            <!-- Dueños y administradores pueden ver el botón de nuevo producto -->
            <?php if ($role === 'owner' || $role === 'admin'): ?>
                <a href="add_product.php" class="btn-add">+ Nuevo Producto</a>
            <?php endif; ?>

            <a href="../auth/logout.php" class="btn-logout">Cerrar Sesión</a>
        </div>
    </div>
    
    <!-- Contenido -->
    <div class="main-container">
        
        <?php if ($role !== 'owner'): ?>
            <div class="role-banner">
                <span>🏢 Estás operando como <strong><?php echo strtoupper($role); ?></strong> <?php echo !empty($user['branch_name']) ? 'en la sucursal: <b>' . htmlspecialchars($user['branch_name']) . '</b>' : ''; ?></span>
                <span style="font-size: 0.8rem; background: white; padding: 2px 8px; border-radius: 4px; color: #0d9488;">Vista Vinculada</span>
            </div>
        <?php endif; ?>

        <!-- Panel Superior -->
        <div class="top-grid">
            <div class="card">
                <div class="card-title">Tu Enlace de Ventas Digital</div>
                <div class="link-box">
                    <input type="text" id="storeLinkInput" value="<?php echo $store_link; ?>" readonly>
                    <button class="btn-copy" onclick="copyLink()">Copiar</button>
                </div>
                <div class="share-actions">
                    <a href="https://api.whatsapp.com/send?text=Visita%20mi%20cat%C3%A1logo%20digital:%20<?php echo urlencode($store_link); ?>" target="_blank" class="btn-share btn-wa">Compartir en WhatsApp</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($store_link); ?>" target="_blank" class="btn-share btn-fb">Compartir en Facebook</a>
                </div>
            </div>

            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <div class="card-title" style="margin-bottom: 4px;">Visitas (7 Días)</div>
                        <div class="stats-number">7</div>
                    </div>
                    <div>
                        <a href="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=<?php echo urlencode($store_link); ?>" target="_blank" title="Haz clic para ver el QR en grande" style="display: block; background: #ffffff; padding: 4px; border-radius: 8px; border: 1px solid var(--border); text-decoration: none;">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=70x70&data=<?php echo urlencode($store_link); ?>" alt="QR" style="width: 55px; height: 55px; display: block; border-radius: 4px;">
                        </a>
                    </div>
                </div>
                <div style="border-top: 1px solid var(--border); padding-top: 12px; margin-top: 12px; display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 0.8rem; font-weight: 600; color: var(--text-muted);">Pedidos de Clientes</span>
                    <a href="../orders.php" class="btn-add" style="padding: 6px 12px; font-size: 0.85rem; text-decoration: none;">📦 Ver Pedidos</a>
                   
<!-- Botón Ver Dashboard (ENLACE RELATIVO CORREGIDO) -->
<a href="client_dashboard.php" class="btn-add" style="padding: 6px 12px; font-size: 0.85rem; text-decoration: none; background: #0f172a; color: #fff; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px;">📊 Ver Dashboard</a>
                    </div>
            </div>
        </div>

        <!-- Tarjeta de Perfil de la Tienda (Datos de Configuración) -->
<div class="card" style="margin-bottom: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <div class="card-title" style="margin-bottom: 0;">Perfil de Tienda Actual</div>
        
        <?php if ($role === 'owner' || $role === 'admin'): ?>
            <a href="settings.php" style="font-size: 0.85rem; font-weight: 600; color: var(--primary); text-decoration: none;">
                ✏️ Editar Perfil
            </a>
        <?php endif; ?>
    </div>

    <div class="profile-info-grid">
        <div class="profile-item">
            <div class="profile-label">Nombre del Negocio</div>
            <div class="profile-value"><?php echo htmlspecialchars($store_owner['store_name'] ?? 'Sin registrar'); ?></div>
        </div>
        <div class="profile-item">
            <div class="profile-label">WhatsApp de Contacto</div>
            <div class="profile-value"><?php echo htmlspecialchars($store_owner['whatsapp_number'] ?? 'Sin registrar'); ?></div>
        </div>
        <div class="profile-item">
            <div class="profile-label">Dirección Física</div>
            <div class="profile-value"><?php echo htmlspecialchars($store_owner['store_address'] ?? 'Sin registrar'); ?></div>
        </div>
        <div class="profile-item">
            <div class="profile-label">Redes Sociales / Enlaces</div>
           <div class="profile-value" style="font-size: 0.85rem;">
                        <?php 
                            $socials = [];
                            if(!empty($store_owner['instagram_url'])) $socials[] = 'Instagram';
                            if(!empty($store_owner['facebook_url'])) $socials[] = 'FaceBook';
                            if(!empty($store_owner['tiktok_url'])) $socials[] = 'TikTok';
                            echo !empty($socials) ? implode(' | ', $socials) : 'Ninguna registrada';
                        ?>
                    </div>
                </div>
            </div>
        </div>
    
<!-- Sección de Personal y Sucursales (Solo visible para el Owner) -->
        <?php if ($role === 'owner'): 
            // Consultar los empleados y sucursales vinculados al owner actual
            $stmt_staff = $pdo->prepare("SELECT * FROM users WHERE parent_id = ? ORDER BY created_at DESC");
            $stmt_staff->execute([$user_id]);
            $staff_members = $stmt_staff->fetchAll();
        ?>
        <div class="card" style="margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <div>
                    <div class="card-title" style="margin-bottom: 4px;">Equipo de Trabajo y Sucursales</div>
                    <div style="font-size: 0.85rem; color: var(--text-muted);">Administradores de sucursal y personal de ventas vinculados a tu cuenta.</div>
                </div>
                <a href="add_staff.php" class="btn-add" style="font-size: 0.85rem; padding: 6px 14px;">+ Registrar Personal</a>
            </div>

            <?php if (empty($staff_members)): ?>
                <div style="text-align: center; padding: 20px; color: var(--text-muted); background: var(--bg-main); border-radius: 8px; font-size: 0.9rem;">
                    No tienes colaboradores registrados todavía. Usa el botón de arriba para dar de alta una sucursal o vendedor.
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border); color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase;">
                                <th style="padding-bottom: 10px;">Nombre</th>
                                <th style="padding-bottom: 10px;">Correo / Usuario</th>
                                <th style="padding-bottom: 10px;">Sucursal</th>
                                <th style="padding-bottom: 10px;">Rol</th>
                                <th style="padding-bottom: 10px; text-align: right;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staff_members as $staff): ?>
    <tr style="border-bottom: 1px solid var(--border);">
        <td style="padding: 12px 0; font-weight: 600; color: var(--text-main);">
            <?php echo htmlspecialchars($staff['username']); ?>
        </td>
        <td style="padding: 12px 0; color: var(--text-muted);">
            <?php echo htmlspecialchars($staff['email']); ?>
        </td>
        <td style="padding: 12px 0;">
            <span style="background: #e0f2fe; color: #0369a1; padding: 3px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: 600;">
                <?php echo htmlspecialchars($staff['branch_name'] ?? 'Principal'); ?>
            </span>
        </td>
        <td style="padding: 12px 0;">
            <span style="background: #f1f5f9; color: var(--text-main); padding: 3px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: 600; text-transform: uppercase;">
                <?php echo htmlspecialchars($staff['role']); ?>
            </span>
        </td>
        
        <td style="padding: 12px 0; text-align: right;">
            <a href="edit_staff.php?id=<?php echo $staff['id']; ?>" style="color: #2563eb; font-weight: 600; text-decoration: none; font-size: 0.85rem; margin-right: 12px;">Editar</a>
            <a href="delete_staff.php?id=<?php echo $staff['id']; ?>" onclick="return confirm('¿Estás seguro de eliminar el acceso a este colaborador?');" style="color: #ef4444; font-weight: 600; text-decoration: none; font-size: 0.85rem;">Eliminar</a>
        </td>

    </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Sección Mis Productos -->
        <div class="section-header">
            <div style="display: flex; align-items: center; gap: 12px;">
                <h3>Mis Productos</h3>
                <span class="badge-count"><?php echo count($products); ?> productos</span>
            </div>
            <a href="add_product.php" class="btn-add">+ Nuevo Producto</a>
        </div>

        <div class="products-grid">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <p>Aún no se ha registrado ningún producto en este catálogo.</p>
                    <a href="add_product.php" class="btn-add" style="display: inline-block; margin-top: 10px;">Crear mi primer producto</a>
                </div>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                    <div class="product-card">
                        <img src="../<?php echo !empty($p['image_url']) ? $p['image_url'] : 'assets/img/no-image.png'; ?>" class="product-img" alt="Producto">
                        <div class="product-body">
                            <span class="product-category"><?php echo htmlspecialchars($p['category'] ?? 'General'); ?></span>
                            <h4 class="product-name"><?php echo htmlspecialchars($p['name']); ?></h4>
                            <div class="product-price">$<?php echo number_format($p['price'], 2); ?></div>
                            
                            <?php if (!empty($p['datasheet_url'])): ?>
                                <div style="font-size: 0.75rem; color: var(--primary); font-weight: 600; margin-bottom: 8px;">
                                    📄 Ficha técnica disponible
                                </div>
                            <?php endif; ?>
                            <div class="product-footer">
                                <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="action-link edit-link">Editar</a>
                                <a href="delete_product.php?id=<?php echo $p['id']; ?>" class="action-link delete-link" onclick="return confirm('¿Estás seguro de eliminar este producto?');">Borrar</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

    <script>
        function copyLink() {
            const input = document.getElementById('storeLinkInput');
            input.select();
            input.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(input.value);
            alert("¡Enlace copiado al portapapeles!");
        }
    </script>
</body>
</html>
