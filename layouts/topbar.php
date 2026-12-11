<?php
require_once "php/db_connect.php";

$compids = '1';
$stmtComp = $db->prepare("SELECT * FROM Company WHERE id=?");
$stmtComp->bind_param('s', $compids);
$stmtComp->execute();
$resultC = $stmtComp->get_result();
$compname = '';

if ($rowc = $resultC->fetch_assoc()) {
    $compname = $rowc['name'];
}

// Topbar bells: pending weighings by type, and SO/PO pending verification
// Pending tabs follow the weighing Transaction Status options; 'Local' is shown as Public
$pendingLists = array('Sales' => array(), 'Purchase' => array());
if (hasModulePermission('Weighing', 'Public', ['view'])) {
    $pendingLists['Local'] = array();
}
$pendingLists['WIP'] = array();
$pendingLists['Return'] = array();
$tabLabels = array('Local' => 'Public');
$verifyLists = array('Sales' => array(), 'Purchase' => array());

$notiSql = "SELECT id, transaction_id, weight_type, transaction_status, is_complete, purchase_order FROM Weight WHERE status = '0' AND is_cancel = 'N' AND (is_complete = 'N' OR purchase_order IN ('Pending SO verification', 'Pending PO verification'))";
$notiPlants = array();
if (!hasPermission('Weighing', ['view_all_plants'])) {
    if (isset($_SESSION['plant']) && is_array($_SESSION['plant'])) {
        $notiPlants = array_values($_SESSION['plant']);
    }
    if (count($notiPlants) > 0) {
        $notiSql .= " AND plant_code IN (" . implode(',', array_fill(0, count($notiPlants), '?')) . ")";
    } else {
        $notiSql .= " AND 1 = 0";
    }
}
$notiSql .= " ORDER BY id DESC";

$notiStmt = $db->prepare($notiSql);
if ($notiStmt) {
    if (count($notiPlants) > 0) {
        $notiStmt->bind_param(str_repeat('s', count($notiPlants)), ...$notiPlants);
    }
    if ($notiStmt->execute()) {
        $notiResult = $notiStmt->get_result();
        while ($notiRow = $notiResult->fetch_assoc()) {
            $notiItem = array(
                'id' => $notiRow['id'],
                'transaction_id' => $notiRow['transaction_id'],
                'weight_type' => $notiRow['weight_type']
            );

            $notiType = $notiRow['transaction_status'];
            if ($notiRow['is_complete'] == 'N' && isset($pendingLists[$notiType])) {
                $notiItem['status_text'] = 'Pending';
                $pendingLists[$notiType][] = $notiItem;
            }

            if ($notiRow['transaction_status'] == 'Sales' && $notiRow['purchase_order'] == 'Pending SO verification') {
                $notiItem['status_text'] = 'Pending SO verification';
                $verifyLists['Sales'][] = $notiItem;
            } elseif ($notiRow['transaction_status'] == 'Purchase' && $notiRow['purchase_order'] == 'Pending PO verification') {
                $notiItem['status_text'] = 'Pending PO verification';
                $verifyLists['Purchase'][] = $notiItem;
            }
        }
    }
    $notiStmt->close();
}

$pendingCount = 0;
foreach ($pendingLists as $notiList) {
    $pendingCount += count($notiList);
}
$verifyCount = count($verifyLists['Sales']) + count($verifyLists['Purchase']);

$notiBells = array(
    array('key' => 'pending', 'label' => 'Pending', 'title' => 'Pending Weighing', 'icon' => 'bx-bell', 'count' => $pendingCount, 'lists' => $pendingLists),
    array('key' => 'verify', 'label' => 'Verify', 'title' => 'Pending Verification', 'icon' => 'bx-badge-check', 'count' => $verifyCount, 'lists' => $verifyLists)
);
?>
<header id="page-topbar">
    <div class="layout-width">
        <div class="navbar-header">
            <div class="d-flex align-items-center">
                <!-- LOGO -->
                <div class="navbar-brand-box horizontal-logo">
                    <a href="index.php" class="logo logo-dark">
                        <span class="logo-sm">
                            <img src="assets/images/logo-sm2.png" alt="" height="22">
                        </span>
                        <span class="logo-lg">
                            <img src="assets/images/logo-lg.png" alt="" height="17">
                        </span>
                    </a>

                    <a href="index.php" class="logo logo-light">
                        <span class="logo-sm">
                            <img src="assets/images/logo-sm2.png" alt="" height="22">
                        </span>
                        <span class="logo-lg">
                            <img src="assets/images/logo-lg.png" alt="" height="17">
                        </span>
                    </a>
                </div>

                <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger"
                    id="topnav-hamburger-icon">
                    <span class="hamburger-icon">
                        <span></span>
                        <span></span>
                        <span></span>
                    </span>
                </button>
                 <h3><?=$compname ?></h3>
            </div>

            <div class="d-flex align-items-center">
                <div id="indicatorStatus" class="border-end pe-3 me-2" style="display: none;">
                    <div id="indicatorInactive" class="d-flex align-items-center">
                        <div class="status-dot me-2" style="width: 8px; height: 8px; background-color: #ffc107; border-radius: 50%;"></div>
                        <span class="text-muted">Indicator inactive</span>
                    </div>
                    <div id="indicatorActive" class="d-none align-items-center">
                        <div class="status-dot me-2" style="width: 8px; height: 8px; background-color: green; border-radius: 50%;"></div>
                        <span class="text-muted">Indicator Active</span>
                    </div>
                </div>

                <?php foreach ($notiBells as $bell) { ?>
                    <div class="dropdown topbar-head-dropdown ms-2 header-item d-flex align-items-center" id="<?=$bell['key'] ?>NotiDropdown">
                        <span class="fw-semibold fs-13 me-1"><?=$bell['label'] ?></span>
                        <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle"
                            id="page-header-<?=$bell['key'] ?>-dropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                            aria-haspopup="true" aria-expanded="false" title="<?=$bell['title'] ?>">
                            <i class='bx <?=$bell['icon'] ?> fs-22'></i>
                            <?php if ($bell['count'] > 0) { ?>
                            <span class="position-absolute topbar-badge fs-10 translate-middle badge rounded-pill bg-danger"><?=$bell['count'] ?>
                            <span class="visually-hidden"><?=$bell['title'] ?></span></span>
                            <?php } ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-0" style="width: 440px; max-width: 95vw;"
                            aria-labelledby="page-header-<?=$bell['key'] ?>-dropdown">

                            <div class="dropdown-head bg-pattern rounded-top" style="background-color: var(--vz-vertical-menu-bg-dark);">
                                <div class="p-3">
                                    <div class="row align-items-center">
                                        <div class="col">
                                            <h6 class="m-0 fs-16 fw-semibold text-white"> <?=$bell['title'] ?> </h6>
                                        </div>
                                        <div class="col-auto dropdown-tabs">
                                            <span class="badge badge-soft-light fs-13"> <?=$bell['count'] ?> New</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-2 pt-2">
                                    <ul class="nav nav-tabs dropdown-tabs nav-tabs-custom" data-dropdown-tabs="true" role="tablist">
                                        <?php $tabIndex = 0; ?>
                                        <?php foreach ($bell['lists'] as $tabName => $tabItems) { ?>
                                        <?php
                                        $tabClass = 'nav-link';
                                        if ($tabIndex == 0) {
                                            $tabClass .= ' active';
                                        }
                                        ?>
                                        <li class="nav-item waves-effect waves-light">
                                            <a class="<?=$tabClass ?>" data-bs-toggle="tab" href="#<?=$bell['key'] ?>-<?=strtolower($tabName) ?>-tab" role="tab">
                                                <?php
                                                $tabLabel = $tabName;
                                                if (isset($tabLabels[$tabName])) {
                                                    $tabLabel = $tabLabels[$tabName];
                                                }
                                                ?>
                                                <?=$tabLabel ?><?php if (count($tabItems) > 0) { ?> (<?=count($tabItems) ?>)<?php } ?>
                                            </a>
                                        </li>
                                        <?php $tabIndex++; ?>
                                        <?php } ?>
                                    </ul>
                                </div>
                            </div>

                            <div class="tab-content position-relative">
                                <?php $tabIndex = 0; ?>
                                <?php foreach ($bell['lists'] as $tabName => $tabItems) { ?>
                                <?php
                                $paneClass = 'tab-pane fade py-2 ps-2';
                                if ($tabIndex == 0) {
                                    $paneClass .= ' show active';
                                }
                                ?>
                                <div class="<?=$paneClass ?>" id="<?=$bell['key'] ?>-<?=strtolower($tabName) ?>-tab" role="tabpanel">
                                    <div data-simplebar style="max-height: 300px;" class="pe-2">
                                        <?php if (count($tabItems) == 0) { ?>
                                        <div class="w-25 w-sm-50 pt-3 mx-auto">
                                            <img src="assets/images/svg/bell.svg" class="img-fluid" alt="">
                                        </div>
                                        <div class="text-center pb-4 mt-2">
                                            <h6 class="fs-15 lh-base fw-semibold">No <?=strtolower($bell['title']) ?> records</h6>
                                        </div>
                                        <?php } ?>
                                        <?php foreach ($tabItems as $notiItem) { ?>
                                        <div class="text-reset notification-item d-block dropdown-item position-relative">
                                            <div class="d-flex">
                                                <div class="flex-1">
                                                    <a href="index.php?weight=<?=(int)$notiItem['id'] ?>" class="stretched-link">
                                                        <h6 class="mt-0 mb-2 lh-base">There is a <?=htmlspecialchars($notiItem['weight_type']) ?> weighing with <b><?=htmlspecialchars($notiItem['transaction_id']) ?></b>
                                                            is <span class="text-secondary"><?=$notiItem['status_text'] ?></span>
                                                        </h6>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <?php } ?>
                                    </div>
                                </div>
                                <?php $tabIndex++; ?>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <div class="dropdown ms-sm-3 header-item topbar-user">
                    <button type="button" class="btn" id="page-header-user-dropdown" data-bs-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                        <span class="d-flex align-items-center">
                            <!--img class="rounded-circle header-profile-user" src="assets/images/users/avatar-1.jpg"
                                alt="Header Avatar"-->
                            <span class="text-start ms-xl-2">
                                <span class="d-none d-xl-inline-block ms-1 fw-medium user-name-text"><?=$_SESSION["username"] ?></span>
                                <span class="d-none d-xl-block ms-1 fs-12 text-muted user-name-sub-text"><?=$_SESSION["roles"] ?></span>
                            </span>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <!-- item-->
                        <h6 class="dropdown-header">Welcome <?=$_SESSION["username"] ?>!</h6>
                        <a class="dropdown-item" href="myProfile.php"><i
                                class="mdi mdi-account-circle text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle">Profile</span></a>
                        <!--a class="dropdown-item" href="apps-chat.php"><i
                                class="mdi mdi-message-text-outline text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle">Messages</span></a>
                        <a class="dropdown-item" href="apps-tasks-kanban.php"><i
                                class="mdi mdi-calendar-check-outline text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle">Taskboard</span></a>
                        <a class="dropdown-item" href="pages-faqs.php"><i
                                class="mdi mdi-lifebuoy text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle">Help</span></a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="pages-profile.php"><i
                                class="mdi mdi-wallet text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle">Balance : <b>$5971.67</b></span></a>
                        <a class="dropdown-item" href="pages-profile-settings.php"><span
                                class="badge bg-soft-success text-success mt-1 float-end">New</span><i
                                class="mdi mdi-cog-outline text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle">Settings</span></a>
                        <a class="dropdown-item" href="auth-lockscreen-basic.php"><i
                                class="mdi mdi-lock text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle">Lock screen</span></a-->
                        <a class="dropdown-item" href="php/logout.php"><i
                                class="mdi mdi-logout text-muted fs-16 align-middle me-1"></i> <span
                                class="align-middle" data-key=t-logout><?=$lang['t-logout']?></span></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- removeNotificationModal -->
<div id="removeNotificationModal" class="modal fade zoomIn" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="NotificationModalbtn-close"></button>
            </div>
            <div class="modal-body">
                <div class="mt-2 text-center">
                    <lord-icon src="https://cdn.lordicon.com/gsqxdxog.json" trigger="loop" colors="primary:#f7b84b,secondary:#f06548" style="width:100px;height:100px"></lord-icon>
                    <div class="mt-4 pt-2 fs-15 mx-4 mx-sm-5">
                        <h4>Are you sure ?</h4>
                        <p class="text-muted mx-4 mb-0">Are you sure you want to remove this Notification ?</p>
                    </div>
                </div>
                <div class="d-flex gap-2 justify-content-center mt-4 mb-2">
                    <button type="button" class="btn w-sm btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn w-sm btn-primary" id="delete-notification">Yes, Delete It!</button>
                </div>
            </div>

        </div><!-- /.modal-content -->
    </div><!-- /.modal-dialog -->
</div><!-- /.modal -->