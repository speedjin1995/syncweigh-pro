<?php include 'layouts/session.php'; ?>
<?php include 'layouts/head-main.php'; ?>

<?php
require_once "php/db_connect.php";
require_once "php/requires/translation.php";
$translations = loadTranslations($db, $_SESSION['language'] ?? 'en');

if (!hasModulePermission('Stock Management', 'Stock Take', ['view', 'create', 'edit'])){
    header('Location: no-permission.php');
    exit;
}

if (hasModulePermission('Stock Management', 'Stock Take', ['view_all_plants'])){
    $plant = $db->query("SELECT * FROM Plant WHERE status = '0' ORDER BY name ASC");
    $plant2 = $db->query("SELECT * FROM Plant WHERE status = '0' ORDER BY name ASC");
}else{
    $username = implode("', '", $_SESSION["plant"]);
    $plant = $db->query("SELECT * FROM Plant WHERE status = '0' and plant_code IN ('$username') ORDER BY name ASC");
    $plant2 = $db->query("SELECT * FROM Plant WHERE status = '0' and plant_code IN ('$username') ORDER BY name ASC");
}

$destination = $db->query("SELECT * FROM Destination WHERE status = '0' ORDER BY name ASC");
$supplier = $db->query("SELECT * FROM Supplier WHERE status = '0' ORDER BY name ASC");
$supplier2 = $db->query("SELECT * FROM Supplier WHERE status = '0' ORDER BY name ASC");
$supplier3 = $db->query("SELECT * FROM Supplier WHERE status = '0' ORDER BY name ASC");
$supplier4 = $db->query("SELECT * FROM Supplier WHERE status = '0' ORDER BY name ASC");
$supplier5 = $db->query("SELECT * FROM Supplier WHERE status = '0' ORDER BY name ASC");
$rawMaterial = $db->query("SELECT * FROM Raw_Mat WHERE type = 'Bitumen' AND raw_mat_code NOT IN ('BTBI001', '3001/001')");

$lfoRawMatCode = null;
$lfoCheck = $db->query("SELECT raw_mat_code FROM Raw_Mat WHERE raw_mat_code IN ('LFFO001', '3003/002') LIMIT 1");
if ($row = mysqli_fetch_assoc($lfoCheck)) {
    $lfoRawMatCode = $row['raw_mat_code'];
}

$dieselRawMatCode = null;
$dieselCheck = $db->query("SELECT raw_mat_code FROM Raw_Mat WHERE raw_mat_code IN ('DIE001', '3003/001') LIMIT 1");
if ($row = mysqli_fetch_assoc($dieselCheck)) {
    $dieselRawMatCode = $row['raw_mat_code'];
}
?>

<head>

    <title><?=t('stock_take_code')?> | PWS - Weighing System</title>
    <?php include 'layouts/title-meta.php'; ?>

    <!-- jsvectormap css -->
    <link href="assets/libs/jsvectormap/css/jsvectormap.min.css" rel="stylesheet" type="text/css" />

    <!--Swiper slider css-->
    <link href="assets/libs/swiper/swiper-bundle.min.css" rel="stylesheet" type="text/css" />
    <!--datatable css-->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" />
    <!--datatable responsive css-->
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">

    <!-- Include jQuery library -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Include jQuery Validate plugin -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.3/jquery.validate.min.js"></script>

    <?php include 'layouts/head-css.php'; ?>
    <style>
        .mb-3 {
            margin-bottom: 0.5rem !important;
        }

        .modal-header {
            padding: var(1rem, 1rem) !important;
        }

        /* Level unit picker reads as header text: Level (m) */
        .form-select.level-unit {
            display: inline-block;
            width: auto;
            field-sizing: content;
            height: auto;
            padding: 0 14px 0 0;
            border: 0;
            border-radius: 2px;
            background-color: transparent;
            background-position: right center;
            background-size: 10px 8px;
            font: inherit;
            color: inherit;
            vertical-align: baseline;
            cursor: pointer;
        }

        .form-select.level-unit:hover {
            text-decoration: underline;
        }

        .form-select.level-unit:focus-visible {
            outline: 1px solid currentColor;
            outline-offset: 0;
        }
    </style>
</head>

<?php include 'layouts/body.php'; ?>

<!-- <div class="loading" id="spinnerLoading" style="display:none">
  <div class='mdi mdi-loading' style='transform:scale(0.79);'>
    <div></div>
  </div>
</div> -->

<!-- Begin page -->
<div id="layout-wrapper">

    <?php include 'layouts/menu.php'; ?>

    <!-- ============================================================== -->
    <!-- Start right Content here -->
    <!-- ============================================================== -->
    <div class="main-content">
        <div class="page-content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col">
                        <div class="h-100">
                            <button type="button" hidden id="successBtn" data-toast data-toast-text="Welcome Back ! This is a Toast Notification" data-toast-gravity="top" data-toast-position="center" data-toast-duration="3000" data-toast-close="close" class="btn btn-light w-xs">Top Center</button>
                            <button type="button" hidden id="failBtn" data-toast data-toast-text="Welcome Back ! This is a Toast Notification" data-toast-gravity="top" data-toast-position="center" data-toast-duration="3000" data-toast-close="close" class="btn btn-light w-xs">Top Center</button>

                            <div class="row mb-3 pb-1">
                                <div class="col-12">
                                    <div class="d-flex align-items-lg-center flex-lg-row flex-column">
                                        <div class="flex-grow-1">
                                            <!--h4 class="fs-16 mb-1">Good Morning, Anna!</h4>
                                            <p class="text-muted mb-0">Here's what's happening with your store
                                                today.</p-->
                                        </div>
                                        <div class="mt-3 mt-lg-0">
                                            <form action="javascript:void(0);">
                                                <div class="row g-3 mb-0 align-items-center">

                                            </form>
                                        </div>
                                    </div><!-- end card header -->
                                </div>
                                <!--end col-->
                            </div>
                            <!--end row-->

                            <div class="col-xxl-12 col-lg-12">
                                <div class="card">
                                    <div class="card-header fs-5" href="#collapseSearch" data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="collapseSearch">
                                        <i class="mdi mdi-chevron-down pull-right"></i>
                                        <?=t('search_records_code')?>
                                    </div>
                                    <div id="collapseSearch" class="collapse" aria-labelledby="collapseSearch">                                    
                                        <div class="card-body">
                                            <form action="javascript:void(0);">
                                                <div class="row">
                                                    <div class="col-3">
                                                        <div class="mb-3">
                                                            <label for="fromDateSearch" class="form-label"><?=t('from_date_code')?></label>
                                                            <input type="date" class="form-control" data-provider="flatpickr" id="fromDateSearch">
                                                        </div>
                                                    </div><!--end col-->
                                                    <div class="col-3">
                                                        <div class="mb-3">
                                                            <label for="toDateSearch" class="form-label"><?=t('to_date_code')?></label>
                                                            <input type="date" class="form-control" data-provider="flatpickr" id="toDateSearch">
                                                        </div>
                                                    </div><!--end col-->
                                                    <div class="col-3">
                                                        <div class="mb-3">
                                                            <label for="ForminputState" class="form-label"><?=t('plant_code')?></label>
                                                            <select id="plantSearch" class="form-select" >
                                                                <?php while($rowPlantF=mysqli_fetch_assoc($plant)){ ?>
                                                                    <option value="<?=$rowPlantF['id'] ?>"><?=$rowPlantF['name'] ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </div>
                                                    </div><!--end col-->
                                                    <div class="col-3">
                                                        <div class="mb-3">
                                                            <label for="ForminputState" class="form-label"><?=t('batch_drum_code')?></label>
                                                            <select id="batchDrumSearch" class="form-select" >
                                                                <option value="">-</option>
                                                                <option value="Batch"><?=t('batch_code')?></option>
                                                                <option value="Drum"><?=t('drum_code')?></option>
                                                            </select>
                                                        </div>
                                                    </div><!--end col-->
                                                    <div class="col-lg-12">
                                                        <div class="text-end">
                                                            <button type="submit" class="btn btn-danger" id="filterSearch"><i class="bx bx-search-alt"></i> <?=t('search_code')?></button>
                                                        </div>
                                                    </div><!--end col-->
                                                </div><!--end row-->
                                            </form>                                                                        
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col">
                                    <div class="h-100">
                                        <!--datatable--> 
                                        <div class="row">
                                            <div class="col-lg-12">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <h5 class="card-title mb-0"><?=t('stock_take_code')?></h5>
                                                            </div>
                                                            <div class="flex-shrink-0">
                                                                <?php if (hasModulePermission('Stock Management', 'Stock Take', ['upload_bom_list'])){ ?>
                                                                <button type="button" id="uploadBom" class="btn btn-success waves-effect waves-light">
                                                                    <i class="ri-add-circle-line align-middle me-1"></i>
                                                                    <?=t('upload_bom_list_code')?>
                                                                </button>
                                                                <?php } ?>
                                                                <?php if (hasModulePermission('Stock Management', 'Stock Take', ['bulk_refresh'])){ ?>
                                                                <button type="button" id="bulkRefreshBtn" class="btn btn-warning waves-effect waves-light">
                                                                    <i class="ri-refresh-line align-middle me-1"></i>
                                                                    <?=t('refresh_code')?>
                                                                </button>
                                                                <?php } ?>
                                                                <?php if (hasModulePermission('Stock Management', 'Stock Take', ['create'])){ ?>
                                                                <button type="button" id="addWeight" class="btn btn-danger waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#addModal">
                                                                    <i class="ri-add-circle-line align-middle me-1"></i>
                                                                    <?=t('add_stock_take_code')?>
                                                                </button>
                                                                <?php } ?>
                                                            </div> 
                                                        </div> 
                                                    </div>
                                                    <div class="card-body">
                                                        <table id="weightTable" class="table table-bordered nowrap table-striped align-middle" style="width:100%">
                                                            <thead>
                                                                <tr>
                                                                    <th><?=t('no_code')?></th>
                                                                    <th><?=t('stock_take_no_code')?></th>
                                                                    <th><?=t('plant_code')?></th>
                                                                    <th><?=t('batch_drum_code')?></th>
                                                                    <th><?=t('declaration_date_code')?></th>
                                                                    <th><?=t('remarks_code')?></th>
                                                                    <!-- <th>Total (60/70) <br> Weight</th> -->
                                                                    <!-- <th>Total (60/70) <br> Temperature</th> -->
                                                                    <!-- <th>Total (60/70) <br> Level</th> -->
                                                                    <!-- <th>Total <br> LFO</th> -->
                                                                    <!-- <th>Total <br> Diesel</th> -->
                                                                    <!-- <th>Total <br> Hotoil</th> -->
                                                                    <!-- <th>Total <br> PG76</th> -->
                                                                    <th><?=t('action_code')?></th>
                                                                </tr>
                                                            </thead>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div><!--end row-->
                                    </div> <!-- end .h-100-->
                                </div> <!-- end col -->
                            </div><!-- container-fluid -->

                        </div> <!-- end .h-100-->

                    </div> <!-- end col -->
                </div>
                <!-- container-fluid -->
            </div>
            <!-- End Page-content -->
            </div>

            <?php include 'layouts/footer.php'; ?>
        </div>
        <!-- end main content-->
        <!-- /.modal-dialog -->
        <div class="modal fade" id="addModal" tabindex="-1" role="dialog" data-bs-focus="false" aria-labelledby="exampleModalScrollableTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable custom-xxl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalScrollableTitle"><?=t('add_stock_take_code')?></h5>
                        <div class="d-flex gap-2 align-items-center">
                            <?php if (hasModulePermission('Stock Management', 'Stock Take', ['refresh'])){ ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="refreshBtn" title="<?=t('refresh_previous_tooltip_code')?>">
                                <i class="ri-refresh-line"></i> <?=t('refresh_code')?>
                            </button>
                            <?php } ?>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    </div>
                    <div class="modal-body">
                        <form role="form" id="siteForm" class="needs-validation" novalidate autocomplete="off">
                            <input type="hidden" class="form-control" id="id" name="id">
                            <div class="row col-12">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-lg-4 col-md-6 mb-3">
                                                    <label for="stockTakeNo" class="col-form-label"><?=t('stock_take_no_code')?></label>
                                                    <input type="text" class="form-control" id="stockTakeNo" placeholder="<?=t('assigned_on_save_code')?>" readonly>
                                                </div>
                                                <div class="col-lg-4 col-md-6 mb-3">
                                                    <div class="row">
                                                        <label for="plant" class="col-12 col-form-label"><?=t('plant_code')?> <span class="text-danger">*</span></label>
                                                        <div class="col-12">
                                                            <select class="form-select select2" id="plant" name="plant" required>
                                                                <?php while($rowPlant=mysqli_fetch_assoc($plant2)){ ?>
                                                                    <option value="<?=$rowPlant['id'] ?>" data-code="<?=$rowPlant['plant_code'] ?>"><?=$rowPlant['name'] ?></option>
                                                                <?php } ?>
                                                            </select>  
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-6 mb-3">
                                                    <div class="row">
                                                        <label for="batchDrum" class="col-12 col-form-label"><?=t('by_batch_drum_code')?> <span class="text-danger">*</span></label>
                                                        <div class="col-12">
                                                            <select id="batchDrum" name="batchDrum" class="form-select select2" required>
                                                                <option value="" selected><?=t('please_select_code')?></option>
                                                                <option value="Batch"><?=t('batch_code')?></option>
                                                                <option value="Drum"><?=t('drum_code')?></option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-6 mb-3">
                                                    <div class="row">
                                                        <label for="declarationDate" class="col-12 col-form-label"><?=t('date_code')?> <span class="text-danger">*</span></label>
                                                        <div class="col-12">
                                                            <input type="text" class="form-control" id="declarationDate" name="declarationDate" required>
                                                            <input type="hidden" id="datetime" name="datetime">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-6 mb-3">
                                                    <div class="row">
                                                        <label for="declarationTime" class="col-12 col-form-label"><?=t('time_code')?> <span class="text-danger">*</span></label>
                                                        <div class="col-12">
                                                            <input type="text" class="form-control" id="declarationTime" name="declarationTime" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-4 col-md-6 mb-3">
                                                    <div class="row">
                                                        <label for="productionQty" class="col-12 col-form-label"><?=t('production_qty_code')?> <span class="text-danger">*</span></label>
                                                        <div class="col-12">
                                                            <input type="number" class="form-control" id="productionQty" name="productionQty" required>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12 mb-3">
                                                    <label for="remarks" class="col-form-label"><?=t('remarks_code')?></label>
                                                    <textarea class="form-control" id="remarks" name="remarks" rows="2"></textarea>
                                                </div>
                                                <input type="hidden" class="form-control" id="bitumenId" name="bitumenId"> 
                                                <input type="hidden" class="form-control" id="plantCode" name="plantCode">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row col-12">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <div class="row">
                                                <div class="col-12 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title mb-0"><?=t('bitumen_code')?></h5>
                                                    <button type="button" class="btn btn-danger add-bitumen" id="addBitumen"><?=t('add_bitumen_code')?></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <thead>
                                                        <tr>
                                                            <th width="10%"><?=t('no_code')?></th>
                                                            <th><?=t('name_code')?></th>
                                                            <th><?=t('status_code')?></th>
                                                            <th><?=t('temperature_code')?> (&deg;C)</th>
                                                            <th class="text-nowrap">
                                                                <?=t('level_code')?> (<select class="form-select level-unit" id="bitumenLevelUnit" name="bitumenLevelUnit" data-unit="mm" aria-label="<?=t('level_code')?> (mm / cm / m)">
                                                                    <option value="mm" selected>mm</option>
                                                                    <option value="cm">cm</option>
                                                                    <option value="m">m</option>
                                                                </select>)
                                                            </th>
                                                            <th><?=t('actual_level_code')?> (<span id="bitumenLevelUnitText">mm</span>)</th>
                                                            <th>MT</th>
                                                            <th><?=t('action_code')?></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="bitumenTable"></tbody>
                                                    <tfoot>
                                                        <th colspan="2"><?=t('incoming_code')?> (MT) <i class="ri-information-line text-info" id="bitumenIncomingTooltip" data-bs-toggle="tooltip" data-bs-placement="top" title=""></i></th>
                                                        <th colspan="3"><input type="number" class="form-control" id="bitumenIncoming" name="bitumenIncoming" style="background-color:white;text-align: center;" value="0"></th>
                                                        <th><?=t('total_code')?></th>
                                                        <th><input type="number" class="form-control" id="totalSixtySeventy" name="totalSixtySeventy" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                        <!-- <th><input type="number" class="form-control" id="totalTemp" name="totalTemp" style="background-color:white;text-align: center; visibility:hidden;" value="0" readonly></th>
                                                        <th><input type="number" class="form-control" id="totalLevel" name="totalLevel" style="background-color:white;text-align: center;" value="0" readonly></th> -->
                                                        <th></th>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row col-12">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <div class="row">
                                                <div class="col-12 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title mb-0">LFO</h5>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <label for="previousLfoReading" class="form-label mb-0"><?=t('previous_reading_code')?> (&#76;):</label>
                                                        <input type="number" class="form-control" id="previousLfoReading" name="previousLfoReading" value="0" style="width: 120px;">
                                                        <button type="button" class="btn btn-danger add-lfo ms-4" id="addLFO"><?=t('add_lfo_code')?></button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <thead>
                                                        <tr>
                                                            <th width="20%"><?=t('supplier_code')?></th>
                                                            <th><?=t('name_code')?></th>
                                                            <th><?=t('status_code')?></th>
                                                            <th><?=t('incoming_code')?> (&#76;)</th>
                                                            <th class="text-nowrap">
                                                                <?=t('level_code')?> (<select class="form-select level-unit" id="lfoLevelUnit" name="lfoLevelUnit" data-unit="m" aria-label="<?=t('level_code')?> (mm / cm / m)">
                                                                    <option value="mm">mm</option>
                                                                    <option value="cm">cm</option>
                                                                    <option value="m" selected>m</option>
                                                                </select>)
                                                            </th>
                                                            <th><?=t('actual_level_code')?> (<span id="lfoLevelUnitText">m</span>)</th>
                                                            <th><?=t('volume_code')?> (&#76;)</th>
                                                            <th><?=t('weight_code')?> (MT)</th>
                                                            <th><?=t('action_code')?></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="lfoTable"></tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th colspan="3"><?=t('incoming_code')?> (&#76;) <i class="ri-information-line text-info" id="lfoIncomingTooltip" data-bs-toggle="tooltip" data-bs-placement="top" title=""></i></th>
                                                            <th><input type="number" class="form-control" id="lfoIncoming" name="lfoIncoming" style="background-color:white;text-align: center;" value="0"></th>
                                                            <th></th>
                                                            <!-- <th>Last Meter Reading</th>
                                                            <th><input type="number" class="form-control" id="lfoLastMeterReading" name="lfoLastMeterReading" style="background-color:white;text-align: center;" value="0"></th> -->
                                                            <th><?=t('total_code')?> (&#76;)</th>
                                                            <th><input type="number" class="form-control" id="totalLfoLitre" name="totalLfoLitre" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                            <th>
                                                                <input type="hidden" id="totalLfo" name="totalLfo" value="0">
                                                                <span id="totalLfoMTDisplay">0</span> MT
                                                            </th>
                                                            <th></th>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="5"></th>
                                                            <th><?=t('total_usage_code')?> (&#76;)</th>
                                                            <th><input type="number" class="form-control" id="totalLfoUsage" name="totalLfoUsage" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                            <th></th>
                                                            <th></th>
                                                            <!-- <th colspan="2">
                                                                <input type="hidden" id="totalLfoUsageMT" name="totalLfoUsageMT" value="0">
                                                                <span id="totalLfoUsageMTDisplay">0</span> MT
                                                            </th> -->
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row col-12">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <div class="row">
                                                <div class="col-12 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title mb-0"><?=t('diesel_code')?></h5>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <label for="previousDieselReading" class="form-label mb-0"><?=t('previous_reading_code')?> (&#76;):</label>
                                                        <input type="number" class="form-control" id="previousDieselReading" name="previousDieselReading" value="0" style="width: 120px;">
                                                        <button type="button" class="btn btn-danger add-diesel ms-4" id="addDiesel"><?=t('add_diesel_code')?></button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <thead>
                                                        <tr>
                                                            <th width="10%"><?=t('no_code')?></th>
                                                            <th><?=t('name_code')?></th>
                                                            <th><?=t('status_code')?></th>
                                                            <th><?=t('incoming_code')?> (&#76;)</th>
                                                            <th class="text-nowrap">
                                                                <?=t('level_code')?> (<select class="form-select level-unit" id="dieselLevelUnit" name="dieselLevelUnit" data-unit="m" aria-label="<?=t('level_code')?> (mm / cm / m)">
                                                                    <option value="mm">mm</option>
                                                                    <option value="cm">cm</option>
                                                                    <option value="m" selected>m</option>
                                                                </select>)
                                                            </th>
                                                            <th><?=t('actual_level_code')?> (<span id="dieselLevelUnitText">m</span>)</th>
                                                            <th><?=t('volume_code')?> (&#76;)</th>
                                                            <!-- <th>MT</th> -->
                                                            <th><?=t('action_code')?></th>
                                                        </tr>
                                                    </thead>
                                                    <!-- Transport -->
                                                    <!-- <tr>
                                                        <td>
                                                            <select class="form-select select2" id="dieselSupplierTransport" name="dieselSupplierTransport">
                                                                <?php while($rowSupplier=mysqli_fetch_assoc($supplier)){ ?>
                                                                    <option value="<?=$rowSupplier['id'] ?>"><?=$rowSupplier['name'] ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control text-center" id="dieselUsageTransport" name="dieselUsageTransport" value="Transport" readonly>
                                                        </td>
                                                        <td><input type="number" class="form-control text-center" id="dieselWeightTransport" name="dieselWeightTransport" value="0.00"></td>
                                                        <td></td>
                                                    </tr> -->
                                                    <!-- Hotoil -->
                                                    <!-- <tr>
                                                        <td>
                                                            <select class="form-select select2" id="dieselSupplierHotoil" name="dieselSupplierHotoil">
                                                                <?php while($rowSupplier=mysqli_fetch_assoc($supplier2)){ ?>
                                                                    <option value="<?=$rowSupplier['id'] ?>"><?=$rowSupplier['name'] ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control text-center" id="dieselUsageHotoil" name="dieselUsageHotoil" value="Hotoil" readonly>
                                                        </td>
                                                        <td><input type="number" class="form-control text-center" id="dieselWeightHotoil" name="dieselWeightHotoil" value="0.00"></td>
                                                        <td></td>
                                                    </tr> -->
                                                    <!-- Burner -->
                                                    <!-- <tr>
                                                        <td>
                                                            <select class="form-select select2" id="dieselSupplierBurner" name="dieselSupplierBurner">
                                                                <?php while($rowSupplier=mysqli_fetch_assoc($supplier3)){ ?>
                                                                    <option value="<?=$rowSupplier['id'] ?>"><?=$rowSupplier['name'] ?></option>
                                                                <?php } ?>
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control text-center" id="dieselUsageBurner" name="dieselUsageBurner" value="Burner" readonly>
                                                        </td>
                                                        <td><input type="number" class="form-control text-center" id="dieselWeightBurner" name="dieselWeightBurner" value="0.00"></td>
                                                        <td></td>
                                                    </tr> -->
                                                    <tbody id="dieselTable"></tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th colspan="3"><?=t('incoming_code')?> (&#76;) <i class="ri-information-line text-info" id="dieselIncomingTooltip" data-bs-toggle="tooltip" data-bs-placement="top" title=""></i></th>
                                                            <th><input type="number" class="form-control" id="dieselIncoming" name="dieselIncoming" style="background-color:white;text-align: center;" value="0"></th>
                                                            <th></th>
                                                            <!-- <th>Last Meter Reading</th>
                                                            <th><input type="number" class="form-control" id="dieselLastMeterReading" name="dieselLastMeterReading" style="background-color:white;text-align: center;" value="0"></th> -->
                                                            <th><?=t('total_code')?></th>
                                                            <th><input type="number" class="form-control" id="totalDiesel" name="totalDiesel" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                            <th></th>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="5"></th>
                                                            <th><?=t('total_usage_code')?></th>                                                            
                                                            <th><input type="number" class="form-control" id="totalDieselUsage" name="totalDieselUsage" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                            <th></th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                            <div class="row mb-3">
                                                <div class="col-12 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title mb-0"><?=t('transport_code')?> / <?=t('burner_code')?></h5>
                                                    <button type="button" class="btn btn-danger add-other-diesel" id="addOtherDiesel"><?=t('add_code')?></button>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <thead>
                                                        <tr>
                                                            <th width="10%"><?=t('no_code')?></th>
                                                            <th><?=t('type_code')?></th>
                                                            <th><?=t('vehicle_no_others_code')?></th>
                                                            <th><?=t('first_reading_code')?></th>
                                                            <th><?=t('second_reading_code')?></th>
                                                            <th><?=t('usage_code')?></th>
                                                            <th><?=t('action_code')?></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="otherDieselTable"></tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th colspan="4"></th>
                                                            <th><?=t('total_transport_usage_code')?></th>
                                                            <th><input type="number" class="form-control" id="otherDieselTotalTransportUsage" name="otherDieselTotalTransportUsage" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                            <th></th>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="2"><?=t('burner_usage_code')?></th>
                                                            <th><input type="number" class="form-control" id="otherDieselBurnerUsage" name="otherDieselBurnerUsage" style="background-color:white;text-align: center;" value="0"></th>
                                                            <th></th>
                                                            <th><?=t('total_production_code')?></th>
                                                            <th><input type="number" class="form-control" id="totalDieselProduction" name="totalDieselProduction" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                            <th></th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row col-12" style="display: none;">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <div class="row">
                                                <div class="col-12 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title mb-0"><?=t('hotoil_code')?></h5>
                                                    <button type="button" class="btn btn-danger add-hotoil" id="addHotoil"><?=t('add_hotoil_code')?></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <thead>
                                                        <tr>
                                                            <th width="10%"><?=t('no_code')?></th>
                                                            <th><?=t('hotoil_code')?></th>
                                                            <th><?=t('action_code')?></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="hotoilTable"></tbody>
                                                    <tfoot>
                                                        <th><?=t('total_code')?></th>
                                                        <th><input type="number" class="form-control" id="totalHotoil" name="totalHotoil" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                        <th></th>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row col-12">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <div class="row">
                                                <div class="col-12 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title mb-0"><?=t('other_bitumen_code')?></h5>
                                                    <button type="button" class="btn btn-danger add-pg-76" id="addpg76"><?=t('add_code')?></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <thead>
                                                        <tr>
                                                            <th><?=t('name_code')?></th>
                                                            <th><?=t('incoming_code')?></th>
                                                            <th><?=t('status_code')?></th>
                                                            <!-- <th><?=t('temperature_code')?> (&deg;C)</th> -->
                                                            <th><?=t('level_code')?> (mm)</th>
                                                            <th><?=t('actual_level_code')?> (mm)</th>
                                                            <th>MT</th>
                                                            <th><?=t('action_code')?></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="pg76Table"></tbody>
                                                    <tfoot>
                                                        <th colspan="4"></th>
                                                        <th><?=t('total_code')?></th>
                                                        <th><input type="number" class="form-control" id="totalPg76" name="totalPg76" style="background-color:white;text-align: center;" value="0" readonly></th>
                                                        <!-- <th><input type="number" class="form-control" id="totalTemp" name="totalTemp" style="background-color:white;text-align: center; visibility:hidden;" value="0" readonly></th>
                                                        <th><input type="number" class="form-control" id="totalLevel" name="totalLevel" style="background-color:white;text-align: center;" value="0" readonly></th> -->
                                                        <th></th>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row col-12">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-header">
                                            <div class="row">
                                                <div class="col-12 d-flex justify-content-between align-items-center">
                                                    <h5 class="card-title mb-0"><?=t('fiber_additive_code')?></h5>
                                                    <button type="button" class="btn btn-danger add-fibre" id="addFibre"><?=t('add_code')?></button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <thead>
                                                        <tr>
                                                            <th><?=t('name_code')?></th>
                                                            <th><?=t('type_code')?> (kg/bag)</th>
                                                            <th><?=t('no_of_bags_code')?></th>
                                                            <th><?=t('quantity_code')?> (mt)</th>
                                                            <th><?=t('action_code')?></th>
                                                        </tr>
                                                    </thead>
                                                    <tr>
                                                        <td><input type="text" class="form-control text-center" id="fibreNameMr6" name="fibreNameMr6" value="MR6" readonly></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreTypeMr6" name="fibreTypeMr6" min="0" onkeydown="return event.key !== '-'" value="0.00"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreBagsMr6" name="fibreBagsMr6" min="0" onkeydown="return event.key !== '-'" value="0"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreQtyMr6" name="fibreQtyMr6" value="0.00" readonly></td>
                                                        <td></td>
                                                    </tr>
                                                    <tr>
                                                        <td><input type="text" class="form-control text-center" id="fibreNameRpf" name="fibreNameRpf" value="RPF" readonly></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreTypeRpf" name="fibreTypeRpf" min="0" onkeydown="return event.key !== '-'" value="0.00"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreBagsRpf" name="fibreBagsRpf" min="0" onkeydown="return event.key !== '-'" value="0"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreQtyRpf" name="fibreQtyRpf" value="0.00" readonly></td>
                                                        <td></td>
                                                    </tr>
                                                    <tr>
                                                        <td><input type="text" class="form-control text-center" id="fibreNameNova" name="fibreNameNova" value="Nova Fiber" readonly></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreTypeNova" name="fibreTypeNova" min="0" onkeydown="return event.key !== '-'" value="0.00"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreBagsNova" name="fibreBagsNova" min="0" onkeydown="return event.key !== '-'" value="0"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreQtyNova" name="fibreQtyNova" value="0.00" readonly></td>
                                                        <td></td>
                                                    </tr>
                                                    <tr>
                                                        <td><input type="text" class="form-control text-center" id="fibreNameForta" name="fibreNameForta" value="Forta Fiber" readonly></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreTypeForta" name="fibreTypeForta" min="0" onkeydown="return event.key !== '-'" value="0.00"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreBagsForta" name="fibreBagsForta" min="0" onkeydown="return event.key !== '-'" value="0"></td>
                                                        <td><input type="number" class="form-control text-center" id="fibreQtyForta" name="fibreQtyForta" value="0.00" readonly></td>
                                                        <td></td>
                                                    </tr>
                                                    <tbody id="fibreTable"></tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row col-12">
                                <div class="col-xxl-12 col-lg-12">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <div class="row">
                                                <table class="table table-primary" style="text-align: center;">
                                                    <tbody>
                                                        <tr>
                                                            <th><?=t('aggregates_code')?></th>
                                                            <th>40mm</th>
                                                            <th>28mm</th>
                                                            <th>20mm</th>
                                                            <th>14mm</th>
                                                            <th>10mm</th>
                                                            <th>QD</th>
                                                        </tr>
                                                        <tr>
                                                            <td><?=t('quantity_code')?> (mt)</td>
                                                            <td><input type="number" class="form-control" id="40mm" name="40mm"></td>
                                                            <td><input type="number" class="form-control" id="28mm" name="28mm"></td>
                                                            <td><input type="number" class="form-control" id="20mm" name="20mm"></td>
                                                            <td><input type="number" class="form-control" id="14mm" name="14mm"></td>
                                                            <td><input type="number" class="form-control" id="10mm" name="10mm"></td>
                                                            <td><input type="number" class="form-control" id="QD" name="QD"></td>
                                                        </tr>
                                                        <tr>
                                                            <th><?=t('emulsion_code')?></th>
                                                            <th>RS1-K</th>
                                                            <th>K1-40</th>
                                                            <th>SS1K</th>
                                                            <th><?=t('others_code')?></th>
                                                            <th><?=t('transport_code')?></th>
                                                            <th><?=t('burner_code')?></th>
                                                        </tr>
                                                        <tr>
                                                            <td><?=t('quantity_code')?> (dr)</td>
                                                            <td><input type="number" class="form-control" id="rs1k" name="rs1k"></td>
                                                            <td><input type="number" class="form-control" id="k140" name="k140"></td>
                                                            <td><input type="number" class="form-control" id="ss1k" name="ss1k"></td>
                                                            <td><input type="number" class="form-control" id="others" name="others"></td>
                                                            <td><input type="number" class="form-control" id="transport" name="transport"></td>
                                                            <td><input type="number" class="form-control" id="burner" name="burner"></td>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="3">OPC</th>
                                                            <th colspan="3"><?=t('lime_filler_code')?></th>
                                                            <th></th>
                                                        </tr>
                                                        <tr>
                                                            <td><?=t('do_no_code')?></td>
                                                            <td><?=t('incoming_code')?> (mt)</td>
                                                            <td><?=t('quantity_code')?> (mt)</td>
                                                            <td><?=t('do_no_code')?></td>
                                                            <td><?=t('incoming_code')?> (mt)</td>
                                                            <td><?=t('quantity_code')?> (mt)</td>
                                                            <td></td>
                                                        </tr>
                                                        <tr>
                                                            <td><input type="number" class="form-control" id="opcDo" name="opcDo"></td>
                                                            <td><input type="number" class="form-control" id="opcIncoming" name="opcIncoming"></td>
                                                            <td><input type="number" class="form-control" id="opcQty" name="opcQty"></td>
                                                            <td><input type="number" class="form-control" id="limeDo" name="limeDo"></td>
                                                            <td><input type="number" class="form-control" id="limeIncoming" name="limeIncoming"></td>
                                                            <td><input type="number" class="form-control" id="limeQty" name="limeQty"></td>
                                                            <td></td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="hstack gap-2 justify-content-end">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal"><?=t('close_code')?></button>
                                    <button type="button" class="btn btn-danger" id="submitSite"><?=t('submit_code')?></button>
                                </div>
                            </div><!--end col-->                                                               
                        </form>
                    </div>
                </div><!-- /.modal-content -->
            </div><!-- /.modal-dialog -->
        </div><!-- /.modal -->
        <style>
            #printModal .modal-content { border: 0; border-radius: 16px; }
            #printModal .report-option { display: flex; gap: 16px; width: 100%; padding: 18px; margin-bottom: 12px; text-align: left; background: #fff; border: 1px solid #e2e5ec; border-radius: 12px; }
            #printModal .report-option:hover, #printModal .report-option:focus-visible { background: #f0f9f6; border-color: #57a58b; outline: none; }
            #printModal .report-option i { font-size: 22px; line-height: 1; color: #57a58b; }
        </style>
        <div class="modal fade" id="printModal" tabindex="-1" aria-labelledby="printModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body p-4">
                        <h4 class="mb-1" id="printModalTitle"><?=t('print_stock_take_code')?></h4>
                        <p class="text-muted mb-4"><?=t('select_report_type_code')?></p>
                        <button type="button" class="report-option" data-url="php/printStockDeclaration.php">
                            <i class="ri-table-line" aria-hidden="true"></i>
                            <span>
                                <span class="d-block fs-16 fw-medium text-dark"><?=t('daily_stock_analysis_code')?></span>
                                <span class="text-muted"><?=t('daily_stock_analysis_desc_code')?></span>
                            </span>
                        </button>
                        <button type="button" class="report-option" data-url="php/printFiberAdditiveStock.php">
                            <i class="ri-file-list-3-line" aria-hidden="true"></i>
                            <span>
                                <span class="d-block fs-16 fw-medium text-dark"><?=t('fiber_additive_stock_code')?></span>
                                <span class="text-muted"><?=t('fiber_additive_stock_desc_code')?></span>
                            </span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary w-100 mt-2" data-bs-dismiss="modal"><?=t('cancel_code')?></button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="cancelModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form role="form" id="cancelForm">
                        <div class="modal-header bg-gray-dark color-palette">
                            <h4 class="modal-title"><?=t('cancel_stock_take_code')?></h4>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="cancelId" name="id">
                            <div class="form-group">
                                <label for="cancelReason"><?=t('cancel_reason_code')?> *</label>
                                <textarea class="form-control" id="cancelReason" name="cancelReason" rows="3" required></textarea>
                                <div class="invalid-feedback"><?=t('fill_cancel_reason_code')?></div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between bg-gray-dark color-palette">
                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal"><?=t('close_code')?></button>
                            <button type="button" class="btn btn-danger" id="submitCancel"><?=t('cancel_stock_take_code')?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal fade" id="bulkRefreshModal">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-gray-dark color-palette">
                        <h4 class="modal-title"><?=t('bulk_refresh_stock_take_code')?></h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="bulkFromDate" class="form-label"><?=t('from_date_code')?> *</label>
                            <input type="text" class="form-control" id="bulkFromDate" placeholder="<?=t('please_select_code')?>">
                        </div>
                        <div class="mb-3">
                            <label for="bulkToDate" class="form-label"><?=t('to_date_code')?> *</label>
                            <input type="text" class="form-control" id="bulkToDate" placeholder="<?=t('please_select_code')?>">
                        </div>
                        <div class="mb-3">
                            <label for="bulkPlant" class="form-label"><?=t('plant_code')?></label>
                            <select id="bulkPlant" class="form-select">
                                <?php mysqli_data_seek($plant, 0); ?>
                                <?php while($rowPlantB=mysqli_fetch_assoc($plant)){ ?>
                                    <option value="<?=$rowPlantB['id'] ?>"><?=$rowPlantB['name'] ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="bulkBatchDrum" class="form-label"><?=t('batch_drum_code')?></label>
                            <select id="bulkBatchDrum" class="form-select">
                                <option value="">-</option>
                                <option value="Batch"><?=t('batch_code')?></option>
                                <option value="Drum"><?=t('drum_code')?></option>
                            </select>
                        </div>
                        <div id="bulkProgress" class="text-muted small"></div>
                    </div>
                    <div class="modal-footer justify-content-between bg-gray-dark color-palette">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal"><?=t('close_code')?></button>
                        <button type="button" class="btn btn-warning" id="startBulkRefresh"><?=t('start_refresh_code')?></button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="uploadModal">
            <div class="modal-dialog modal-xl" style="max-width: 90%;">
                <div class="modal-content">
                    <form role="form" id="uploadForm">
                        <div class="modal-header bg-gray-dark color-palette">
                            <h4 class="modal-title"><?=t('upload_excel_file_code')?></h4>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <input type="file" id="fileInput" accept=".xlsx,.xls">
                            <button type="button" class="btn btn-info btn-sm" id="previewButton"><?=t('preview_data_code')?></button>
                            <div id="sheetTabs" class="mt-3" style="display:none;">
                                <ul class="nav nav-tabs" id="sheetTabList" role="tablist"></ul>
                            </div>
                            <div id="previewTable" class="mt-2" style="overflow: auto; max-height: 500px;"></div>
                            <input type="hidden" id="excelSheetData" name="excelSheetData">
                            <input type="hidden" id="excelActiveSheet" name="excelActiveSheet">
                        </div>
                        <div class="modal-footer justify-content-between bg-gray-dark color-palette">
                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal"><?=t('close_code')?></button>
                            <button type="button" class="btn btn-danger" id="submitBom"><?=t('save_changes_code')?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal fade" id="errorModal" style="display:none">
            <div class="modal-dialog modal-xl" style="max-width: 50%;">
                <div class="modal-content">
                    <div class="modal-header bg-gray-dark color-palette">
                        <h4 class="modal-title"><?=t('error_log_code')?></h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="form-group">
                                <ol id="errorList" class="text-danger mt-2" style="padding-left: 20px;"></ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div> 
    </div>
    <!-- END layout-wrapper -->

    <script type="text/html" id="bitumenDetail">
        <tr class="details">
            <td>
                <input type="text" class="form-control" id="no" name="no" readonly>
                <input type="hidden" id="bitumenLength" name="bitumenLength">
                <input type="hidden" id="bitumenHeight" name="bitumenHeight">
                <input type="hidden" id="bitumenDiameter" name="bitumenDiameter">
                <input type="hidden" id="assetId" name="assetId">
            </td>
            <td>
                <input type="text" class="form-control" id="name" name="name">
            </td>
            <td>
                <select class="form-select" id="bitumenStatus" name="bitumenStatus">
                    <option value="Filled"><?=t('filled_code')?></option>
                    <option value="Empty"><?=t('empty_code')?></option>
                </select>
            </td>
            <td>
                <input type="number" class="form-control" id="temp" name="temp" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="100.00" required>
            </td>
            <td>
                <select class="form-select" id="level" name="level" required>
                    <option value="0.00">0.00</option>
                </select>
            </td>
            <td>
                <input type="number" class="form-control" id="actualLevel" name="actualLevel" style="background-color:white;" value="0.00" required readonly>
            </td>
            <td>
                <input type="number" class="form-control" id="sixtyseventy" name="sixtyseventy" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td class="d-flex justify-content-center">
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script>

    <script type="text/html" id="lfoDetail">
        <tr class="details">
            <td>
                <input type="hidden" class="form-control" id="lfoNo" name="lfoNo" readonly>
                <input type="hidden" id="lfoLength" name="lfoLength">
                <input type="hidden" id="lfoHeight" name="lfoHeight">
                <input type="hidden" id="lfoDiameter" name="lfoDiameter">
                <input type="hidden" id="lfoAssetId" name="lfoAssetId">
                <select class="form-select select2" id="lfoSupplier" name="lfoSupplier">
                    <option selected="-">-</option>
                    <?php while($rowSupplier=mysqli_fetch_assoc($supplier5)){ ?>
                        <option value="<?=$rowSupplier['id'] ?>" data-code="<?=$rowSupplier['supplier_code'] ?>"><?=$rowSupplier['name'] ?></option>
                    <?php } ?>
                </select>
            </td>
            <td>
                <input type="text" class="form-control" id="lfoName" name="lfoName">
            </td>
            <td>
                <select class="form-select" id="lfoStatus" name="lfoStatus">
                    <option value="Filled"><?=t('filled_code')?></option>
                    <option value="Empty"><?=t('empty_code')?></option>
                </select>
            </td>
            <td>
                <input type="number" class="form-control" id="lfoIncomingVolume" name="lfoIncomingVolume" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="lfoLevel" name="lfoLevel" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="lfoActualLevel" name="lfoActualLevel" style="background-color:white;" value="0.00" required readonly>
            </td>
            <td>
                <input type="number" class="form-control" id="lfoVolume" name="lfoVolume" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="lfoWeight" name="lfoWeight" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>            
            </td>
            <td class="text-center">
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script>

    <script type="text/html" id="dieselDetail">
        <tr class="details">
            <td>
                <input type="text" class="form-control" id="dieselNo" name="dieselNo" readonly>
                <input type="hidden" id="dieselLength" name="dieselLength">
                <input type="hidden" id="dieselHeight" name="dieselHeight">
                <input type="hidden" id="dieselDiameter" name="dieselDiameter">
                <input type="hidden" id="dieselAssetId" name="dieselAssetId">
            </td>
            <td>
                <input type="text" class="form-control" id="dieselName" name="dieselName">
            </td>
            <td>
                <select class="form-select" id="dieselStatus" name="dieselStatus">
                    <option value="Filled"><?=t('filled_code')?></option>
                    <option value="Empty"><?=t('empty_code')?></option>
                </select>
            </td>
            <td>
                <input type="number" class="form-control" id="dieselIncomingVolume" name="dieselIncomingVolume" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="dieselLevel" name="dieselLevel" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="dieselActualLevel" name="dieselActualLevel" style="background-color:white;" value="0.00" required readonly>
            </td>
            <td>
                <input type="number" class="form-control" id="dieselVolume" name="dieselVolume" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td style="display:none">
                <input type="number" class="form-control" id="dieselWeight" name="dieselWeight" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td class="d-flex justify-content-center">
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script>

    <script type="text/html" id="otherDieselDetail">
        <tr class="details">
            <td>
                <input type="text" class="form-control" id="otherDieselNo" name="otherDieselNo" readonly>
            </td>
            <td>
                <select class="form-select" id="otherDieselType" name="otherDieselType">
                    <option value="Transport"><?=t('transport_code')?></option>
                    <!-- <option value="Hotoil">Hotoil</option> -->
                    <!-- <option value="Burner">Burner</option> -->
                </select>
            </td>
            <td>
                <input type="text" class="form-control" id="otherDieselVehicleNo" name="otherDieselVehicleNo" style="background-color:white;" required>
            </td>
            <td>
                <input type="number" class="form-control" id="otherDieselFirstReading" name="otherDieselFirstReading" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="otherDieselSecondReading" name="otherDieselSecondReading" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="otherDieselUsage" name="otherDieselUsage" style="background-color:white;" value="0.00" required readonly>
            </td>
            <td class="d-flex justify-content-center">
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script>

    <!-- <script type="text/html" id="dieselDetail">
        <tr class="details">
            <td>
                <input type="text" class="form-control" id="dieselNo" name="dieselNo" hidden>
                <select class="form-select select2" id="dieselSupplier" name="dieselSupplier" required>
                    <?php while($rowSupplier=mysqli_fetch_assoc($supplier4)){ ?>
                        <option value="<?=$rowSupplier['id'] ?>" data-code="<?=$rowSupplier['supplier_code'] ?>"><?=$rowSupplier['name'] ?></option>
                    <?php } ?>
                </select>
            </td>
            <td>
                <input type="text" class="form-control" id="dieselUsage" name="dieselUsage" required>
            </td>
            <td>
                <input type="number" class="form-control" id="dieselWeight" name="dieselWeight" style="background-color:white;" value="0.00" required>
            </td>
            <td class="d-flex justify-content-center">
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script> -->

    <script type="text/html" id="hotoilDetail">
        <tr class="details">
            <td>
                <input type="text" class="form-control" id="hotoilNo" name="hotoilNo" readonly>
            </td>
            <td>
                <input type="number" class="form-control" id="hotoilWeight" name="hotoilWeight" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td class="d-flex justify-content-center">
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script>

    <script type="text/html" id="pg76Detail">
        <tr class="details">
            <input type="hidden" class="form-control" id="pg76No" name="pg76No" readonly>
            <input type="hidden" id="pg76Length" name="pg76Length">
            <input type="hidden" id="pg76Height" name="pg76Height">
            <input type="hidden" id="pg76Diameter" name="pg76Diameter">
            <input type="hidden" id="pg76AssetId" name="pg76AssetId">
            <td>
                <select class="form-control select2" id="pg76Name" name="pg76Name">
                    <?php while($rowRawMat=mysqli_fetch_assoc($rawMaterial)){ ?>
                        <option value="<?=$rowRawMat['id']?>"><?=$rowRawMat['name'] ?></option>
                    <?php } ?>
                </select>
            </td>
            <td>
                <input type="number" class="form-control" id="pg76Incoming" name="pg76Incoming" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00">
            </td>
            <td>
                <select class="form-select" id="pg76Status" name="pg76Status">
                    <option value="Filled"><?=t('filled_code')?></option>
                    <option value="Empty"><?=t('empty_code')?></option>
                </select>
            </td>
            <td style="display: none;">
                <input type="number" class="form-control" id="pg76Temp" name="pg76Temp" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="pg76Level" name="pg76Level" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td>
                <input type="number" class="form-control" id="pg76ActualLevel" name="pg76ActualLevel" style="background-color:white;" value="0.00" required readonly>
            </td>
            <td>
                <input type="number" class="form-control" id="pgSeventySix" name="pgSeventySix" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0.00" required>
            </td>
            <td class="d-flex justify-content-center">
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script>

    <script type="text/html" id="fibreDetail">
        <tr class="details">
            <td>
                <input type="text" class="form-control" id="fibreNo" name="fibreNo" hidden>
                <input type="text" class="form-control" id="fibreName" name="fibreName" style="background-color:white;" required>
            </td>
            <td>
                <input type="number" class="form-control" id="fibreType" name="fibreType" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0" required>
            </td>
            <td>
                <input type="number" class="form-control" id="fibreNoOfBags" name="fibreNoOfBags" min="0" onkeydown="return event.key !== '-'" style="background-color:white;" value="0" required>
            </td>
            <td>
                <input type="number" class="form-control" id="fibreQty" name="fibreQty" style="background-color:white;" value="0" readonly>
            </td>
            <td>
                <button class="btn btn-danger" id="remove" style="background-color: #f06548;">
                    <i class="fa fa-times"></i>
                </button>
            </td>
        </tr>
    </script>

    <?php include 'layouts/customizer.php'; ?>
    <?php include 'layouts/vendor-scripts.php'; ?>
    <!-- apexcharts -->
    <script src="assets/libs/apexcharts/apexcharts.min.js"></script>
    <!-- Vector map-->
    <script src="assets/libs/jsvectormap/js/jsvectormap.min.js"></script>
    <script src="assets/libs/jsvectormap/maps/world-merc.js"></script>
    <!--Swiper slider js-->
    <script src="assets/libs/swiper/swiper-bundle.min.js"></script>
    <!-- Dashboard init -->
    <script src="assets/js/pages/dashboard-ecommerce.init.js"></script>   
    <!-- App js -->
    <script src="assets/js/app.js"></script>
    <!-- prismjs plugin -->
    <script src="assets/libs/prismjs/prism.js"></script>
    <!-- notifications init -->
    <script src="assets/js/pages/notifications.init.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="assets/js/pages/datatables.init.js"></script>
    <!-- Additional js -->
    <script src="assets/js/additional.js?v=<?= JS_VERSION ?>"></script>

    <script type="text/javascript">

    var MSG = <?= json_encode($translations, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    var permissions = <?= json_encode($_SESSION['permissions']) ?>;
    var isSADMIN = <?= json_encode($_SESSION['roles'] == 'SADMIN') ?>;
    var lfoRawMatCode = <?= json_encode($lfoRawMatCode ?? 'LFFO001') ?>;
    var dieselRawMatCode = <?= json_encode($dieselRawMatCode ?? 'DIE001') ?>;
    var uploadWorkbook = null;
    var allSheetsData = {};
    var activeSheetName = '';

    var bitumenCount = $("#bitumenTable").find(".details").length;
    var lfoCount = $("#lfoTable").find(".details").length;
    var lfoIncomingBySupplier = {};
    var dieselCount = $("#dieselTable").find(".details").length;
    var otherDieselCount = $("#otherDieselTable").find(".details").length;
    var hotoilCount = $("#hotoilTable").find(".details").length;
    var pg76Count = $("#pg76Table").find(".details").length;
    var fibreCount = $("#fibreTable").find(".details").length;
    var bitumenIncomingTooltipText = MSG.incoming_tooltip_code;
    var lfoIncomingTooltipText = MSG.incoming_tooltip_code;
    var dieselIncomingTooltipText = MSG.incoming_tooltip_code;
    var bitumenLevels = [];

    $(function () {
        const today = new Date();
        const tomorrow = new Date(today);
        const yesterday = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        yesterday.setDate(yesterday.getDate() - 1);

        // Initialize all Select2 elements in the modal
        $('#addModal select.select2').select2({
            allowClear: true,
            placeholder: MSG.please_select_code,
            dropdownParent: $('#addModal') // Ensures dropdown is not cut off
        });

        // Apply custom styling to Select2 elements in addModal
        $('#addModal .select2-container .select2-selection--single').css({
            'padding-top': '4px',
            'padding-bottom': '4px',
            'height': 'auto'
        });

        $('#addModal .select2-container .select2-selection__arrow').css({
            'padding-top': '33px',
            'height': 'auto'
        });

        $('#fromDateSearch').flatpickr({
            dateFormat: "d-m-Y H:i",
            enableTime: true,
            time_24hr: true,
            defaultDate: new Date(yesterday.setHours(0, 0, 0, 0))
        });

        $('#toDateSearch').flatpickr({
            dateFormat: "d-m-Y H:i",
            enableTime: true,
            time_24hr: true,
            defaultDate: new Date(new Date(today).setHours(23, 59, 0, 0))
        });
        
        $('#declarationDate').flatpickr({
            dateFormat: "d-m-Y",
            defaultDate: today,
            maxDate: "today",
            allowInput: true,
            parseDate: function(str) {
                // accept "7-12-2026", "07/12/2026", "07.12.2026", "07122026"
                var s = str.trim();
                var m = s.match(/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/) || s.match(/^(\d{2})(\d{2})(\d{4})$/);
                if (!m) return undefined;
                var dd = +m[1], mm = +m[2], yy = +m[3];
                var d = new Date(yy, mm - 1, dd);
                if (d.getFullYear() !== yy || d.getMonth() !== mm - 1 || d.getDate() !== dd) return undefined;
                return d;
            }
        });

        $('#declarationTime').flatpickr({
            enableTime: true,
            noCalendar: true,
            time_24hr: true,
            dateFormat: "H:i",
            allowInput: true,
            parseDate: function(str) {
                // accept "9:30", "09:30", "0930", "930", "9.30"
                var s = str.trim().replace(/[.\s]/g, ':');
                var m = s.match(/^(\d{1,2}):?(\d{2})$/);
                if (!m) return undefined;
                var h = +m[1], i = +m[2];
                if (h > 23 || i > 59) return undefined;
                var d = new Date();
                d.setHours(h, i, 0, 0);
                return d;
            }
        });

        // Combine date + time into hidden #datetime (d-m-Y H:i)
        $('#declarationDate, #declarationTime').on('change', function(){
            var d = $('#declarationDate').val();
            var t = $('#declarationTime').val();
            $('#datetime').val(d && t ? d + ' ' + t : '').trigger('change');
        });

        $('#bulkFromDate, #bulkToDate').flatpickr({
            dateFormat: "d-m-Y H:i",
            enableTime: true,
            time_24hr: true
        });

        var fromDateI = $('#fromDateSearch').val();
        var toDateI = $('#toDateSearch').val();
        var plantNoI = $('#plantSearch').val() ? $('#plantSearch').val() : '';
        var batchDrumNoI = $('#batchDrumSearch').val() ? $('#batchDrumSearch').val() : '';

        var table = $("#weightTable").DataTable({
            "responsive": true,
            "autoWidth": false,
            'processing': true,
            'serverSide': true,
            'searching': true,
            'serverMethod': 'post',
            'order': [[ 2, 'asc' ]],
            'columnDefs': [ 
                { orderable: false, targets: [0] },
                // { orderable: false, targets: [4] },
                // { orderable: false, targets: [5] },
                // { orderable: false, targets: [6] },
                // { orderable: false, targets: [7] },            
            ],
            'ajax': {
                'url':'php/filterBitumen.php',
                'data': {
                    fromDate: fromDateI,
                    toDate: toDateI,
                    plant: plantNoI,
                    batchDrum: batchDrumNoI
                } 
            },
            'columns': [
                { data: 'no' },
                { data: 'stock_take_no' },
                { data: 'plant' },
                { data: 'batch_drum' },
                { data: 'declaration_datetime' },
                { data: 'remarks' },
                // { data: 'totalSixtySeventy' },
                // { data: 'totalTemperature' },
                // { data: 'totalLevel' },
                //{ data: 'totalLfo' },
                // { data: 'totalDiesel' },
                // { data: 'totalHotoil' },
                // { data: 'totalPgSevenNine' },
                { 
                    data: 'id',
                    responsivePriority: 1,
                    orderable: false,
                    render: function ( data, type, row ) {
                        var buttons = '';

                        if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && ['edit', 'print', 'cancelled'].some(p => permissions['Stock Management']['Stock Take'].includes(p)))) {
                            buttons += `
                                <div class="dropdown d-inline-block">
                                    <button class="btn btn-soft-secondary btn-sm dropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="ri-more-fill align-middle"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end">`;

                                    if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && permissions['Stock Management']['Stock Take'].includes('edit'))){
                                        buttons += `
                                            <li>
                                                <a class="dropdown-item edit-item-btn" id="edit${data}" onclick="edit(${data})">
                                                    <i class="ri-edit-line align-bottom me-2 text-muted"></i> ${MSG.edit_code}
                                                </a>
                                            </li>
                                        `;
                                    }

                                    if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && permissions['Stock Management']['Stock Take'].includes('print'))){
                                        buttons += `
                                            <li>
                                                <a class="dropdown-item" onclick="printDeclaration(${data})">
                                                    <i class="ri-printer-line align-bottom me-2 text-muted"></i> ${MSG.print_code}
                                                </a>
                                            </li>
                                        `;
                                    }

                                    if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && permissions['Stock Management']['Stock Take'].includes('cancelled'))){
                                        buttons += `
                                            <li>
                                                <a class="dropdown-item" onclick="deactivate(${data})">
                                                    <i class="ri-close-circle-line align-bottom me-2 text-muted"></i> ${MSG.cancel_code}
                                                </a>
                                            </li>
                                        `;
                                    }
                            buttons += `
                                    </ul>
                                </div>
                            `;
                        }

                        return buttons;
                    }
                }
            ] 
        });

        $('#filterSearch').on('click', function(){
            var fromDateI = $('#fromDateSearch').val();
            var toDateI = $('#toDateSearch').val();
            var plantNoI = $('#plantSearch').val() ? $('#plantSearch').val() : '';
            var batchDrumNoI = $('#batchDrumSearch').val() ? $('#batchDrumSearch').val() : '';

            $("#weightTable").DataTable().clear().destroy();

            table = $("#weightTable").DataTable({
                "responsive": true,
                "autoWidth": false,
                'processing': true,
                'serverSide': true,
                'searching': true,
                'serverMethod': 'post',
                'order': [[ 2, 'asc' ]],
                'columnDefs': [ 
                    { orderable: false, targets: [0] },
                    // { orderable: false, targets: [4] },
                    // { orderable: false, targets: [5] },
                    // { orderable: false, targets: [6] },
                    // { orderable: false, targets: [7] },
                ],
                'ajax': {
                    'url':'php/filterBitumen.php',
                    'data': {
                        fromDate: fromDateI,
                        toDate: toDateI,
                        plant: plantNoI,
                        batchDrum: batchDrumNoI
                    } 
                },
                'columns': [
                    { data: 'no' },
                    { data: 'stock_take_no' },
                    { data: 'plant' },
                    { data: 'batch_drum' },
                    { data: 'declaration_datetime' },
                    { data: 'remarks' },
                    // { data: 'totalSixtySeventy' },
                    // { data: 'totalTemperature' },
                    // { data: 'totalLevel' },
                    // { data: 'totalLfo' },
                    // { data: 'totalDiesel' },
                    // { data: 'totalHotoil' },
                    // { data: 'totalPgSevenNine' },
                    { 
                        data: 'id',
                        responsivePriority: 1,
                        orderable: false,
                        render: function ( data, type, row ) {
                            var buttons = '';

                            if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && ['edit', 'print', 'cancelled'].some(p => permissions['Stock Management']['Stock Take'].includes(p)))) {
                                buttons += `
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-soft-secondary btn-sm dropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="ri-more-fill align-middle"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">`;

                                        if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && permissions['Stock Management']['Stock Take'].includes('edit'))){
                                            buttons += `
                                                <li>
                                                    <a class="dropdown-item edit-item-btn" id="edit${data}" onclick="edit(${data})">
                                                        <i class="ri-edit-line align-bottom me-2 text-muted"></i> ${MSG.edit_code}
                                                    </a>
                                                </li>
                                            `;
                                        }

                                        if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && permissions['Stock Management']['Stock Take'].includes('print'))){
                                            buttons += `
                                                <li>
                                                    <a class="dropdown-item" onclick="printDeclaration(${data})">
                                                        <i class="ri-printer-line align-bottom me-2 text-muted"></i> ${MSG.print_code}
                                                    </a>
                                                </li>
                                            `;
                                        }

                                        if (isSADMIN || (permissions['Stock Management'] && permissions['Stock Management']['Stock Take'] && permissions['Stock Management']['Stock Take'].includes('cancelled'))){
                                            buttons += `
                                                <li>
                                                    <a class="dropdown-item" onclick="deactivate(${data})">
                                                        <i class="ri-close-circle-line align-bottom me-2 text-muted"></i> ${MSG.cancel_code}
                                                    </a>
                                                </li>
                                            `;
                                        }
                                buttons += `
                                        </ul>
                                    </div>
                                `;
                            }

                            return buttons;
                        }
                    }
                ] 
            });
        });

        $('#addWeight').on('click', function(){
            // Reset counts to 0
            bitumenCount = 0;
            lfoCount = 0;
            dieselCount = 0;
            otherDieselCount = 0;
            hotoilCount = 0;
            pg79Count = 0;
            fibreCount = 0;

            bitumenIncomingTooltipText = MSG.incoming_tooltip_code;
            lfoIncomingTooltipText = MSG.incoming_tooltip_code;
            dieselIncomingTooltipText = MSG.incoming_tooltip_code;

            $('#bitumenIncomingTooltip').attr('title', bitumenIncomingTooltipText).tooltip();
            $('#lfoIncomingTooltip').attr('title', lfoIncomingTooltipText).tooltip();
            $('#dieselIncomingTooltip').attr('title', dieselIncomingTooltipText).tooltip();

            $('#addModal').find('#bitumenId').val("");
            $('#addModal').find('#plant').val("").trigger('change');
            $('#addModal').find('#batchDrum').val("").trigger('change');
            $('#addModal').find('#remarks').val('');
            $('#addModal').find('#stockTakeNo').val('');
            $('#addModal').find('#productionQty').val('');
            // Refresh max so a page left open past midnight allows the new day
            $('#declarationDate')[0]._flatpickr.set('maxDate', new Date());
            $('#declarationDate')[0]._flatpickr.setDate(today);
            $('#declarationTime')[0]._flatpickr.clear();
            $('#addModal').find('#datetime').val('');
            $('#bitumenTable').html('');
            $('#addModal').find('#totalSixtySeventy').val(0);
            $('#addModal').find('#bitumenIncoming').val(0);
            // $('#addModal').find('#totalTemp').val(0);
            $('#addModal').find('#totalLevel').val(0);
            setLevelUnit('bitumenLevelUnit', 'mm');
            setLevelUnit('lfoLevelUnit', 'm');
            setLevelUnit('dieselLevelUnit', 'm');
            $('#lfoTable').html('');
            $('#addModal').find('#previousLfoReading').val(0);
            $('#addModal').find('#lfoLastMeterReading').val(0);
            $('#addModal').find('#lfoIncoming').val(0);
            $('#addModal').find('#totalLfoLitre').val(0);
            $('#addModal').find('#totalLfo').val(0);
            $('#addModal').find('#totalLfoMTDisplay').text('0');
            $('#addModal').find('#totalLfoUsage').val(0);
            // $('#addModal').find('#totalLfoUsageMT').val(0);
            // $('#addModal').find('#totalLfoUsageMTDisplay').text('0');
            $('#dieselTable').html('');
            $('#addModal').find('#previousDieselReading').val(0.00);
            $('#addModal').find('#dieselSupplierTransport').val('').trigger('change');
            $('#addModal').find('#dieselSupplierHotoil').val('').trigger('change');
            $('#addModal').find('#dieselSupplierBurner').val('').trigger('change');
            $('#addModal').find('#dieselWeightTransport').val(0.00).trigger('change');
            $('#addModal').find('#dieselWeightHotoil').val(0.00).trigger('change');
            $('#addModal').find('#dieselWeightBurner').val(0.00).trigger('change');
            $('#addModal').find('#totalDiesel').val(0);
            $('#addModal').find('#dieselIncoming').val(0);
            $('#addModal').find('#dieselLastMeterReading').val(0);
            $('#addModal').find('#otherDieselTable').html('');
            $('#addModal').find('#otherDieselBurnerUsage').val(0);
            $('#addModal').find('#otherDieselTotalTransportUsage').val(0);
            $('#addModal').find('#totalDieselProduction').val(0);
            $('#hotoilTable').html('');
            $('#addModal').find('#totalHotoil').val(0);
            $('#pg76Table').html('');
            $('#addModal').find('#totalPg76').val(0);
            $('#addModal').find('#fibreTypeMr6').val(0.00);
            $('#addModal').find('#fibreBagsMr6').val(0);
            $('#addModal').find('#fibreQtyMr6').val(0.00);
            $('#addModal').find('#fibreTypeRpf').val(0.00);
            $('#addModal').find('#fibreBagsRpf').val(0);
            $('#addModal').find('#fibreQtyRpf').val(0.00);
            $('#addModal').find('#fibreTypeNova').val(0.00);
            $('#addModal').find('#fibreBagsNova').val(0);
            $('#addModal').find('#fibreQtyNova').val(0.00);
            $('#addModal').find('#fibreTypeForta').val(0.00);
            $('#addModal').find('#fibreBagsForta').val(0);
            $('#addModal').find('#fibreQtyForta').val(0.00);
            $('#fibreTable').html('');
            addDefaultFibres();
            $('#addModal').find('#40mm').val("");
            $('#addModal').find('#28mm').val("");
            $('#addModal').find('#20mm').val("");
            $('#addModal').find('#14mm').val("");
            $('#addModal').find('#10mm').val("");
            $('#addModal').find('#QD').val("");
            $('#addModal').find('#rs1k').val("");
            $('#addModal').find('#k140').val("");
            $('#addModal').find('#ss1k').val("");
            $('#addModal').find('#others').val("");
            $('#addModal').find('#transport').val("");
            $('#addModal').find('#burner').val("");
            $('#addModal').find('#limeDo').val("");
            $('#addModal').find('#limeIncoming').val("");
            $('#addModal').find('#limeQty').val("");
            $('#addModal').find('#opcDo').val("");
            $('#addModal').find('#opcIncoming').val("");
            $('#addModal').find('#opcQty').val("");

            // Remove Validation Error Message
            $('#addModal .is-invalid').removeClass('is-invalid');

            $('#addModal .select2[required]').each(function () {
                var select2Field = $(this);
                var select2Container = select2Field.next('.select2-container');
                
                select2Container.find('.select2-selection').css('border', ''); // Remove red border
                select2Container.next('.select2-error').remove(); // Remove error message
            });

            $('#addModal').modal('show');
            
            $('#siteForm').validate({
                errorElement: 'span',
                errorPlacement: function (error, element) {
                    error.addClass('invalid-feedback');
                    element.closest('.form-group').append(error);
                },
                highlight: function (element, errorClass, validClass) {
                    $(element).addClass('is-invalid');
                },
                unhighlight: function (element, errorClass, validClass) {
                    $(element).removeClass('is-invalid');
                }
            });
        });

        $('#submitSite').on('click', function(){
            // custom validation for select2
            $('#addModal .select2[required]').each(function () {
                var select2Field = $(this);
                var select2Container = select2Field.next('.select2-container'); // Get Select2 UI
                var errorMsg = "<span class='select2-error text-danger' style='font-size: 11.375px;'>" + MSG.fill_field_code + "</span>";

                // Check if the value is empty
                if (select2Field.val() === "" || select2Field.val() === null) {
                    select2Container.find('.select2-selection').css('border', '1px solid red'); // Add red border

                    // Add error message if not already present
                    if (select2Container.next('.select2-error').length === 0) {
                        select2Container.after(errorMsg);
                    }

                    isValid = false;
                } else {
                    select2Container.find('.select2-selection').css('border', ''); // Remove red border
                    select2Container.next('.select2-error').remove(); // Remove error message
                }
            });

            if($('#siteForm').valid()){
                $('#spinnerLoading').show();
                $.post('php/bitumen.php', $('#siteForm').serialize(), function(data){
                    var obj = JSON.parse(data); 
                    
                    if(obj.status === 'success'){
                        table.ajax.reload();
                        $('#spinnerLoading').hide();
                        $('#addModal').modal('hide');
                        $("#successBtn").attr('data-toast-text', obj.message);
                        $("#successBtn").click();
                    }
                    else{
                        $('#spinnerLoading').hide();
                        $("#failBtn").attr('data-toast-text', obj.message || MSG.failed_to_save_code);
                        $("#failBtn").click();
                    }
                }).fail(function(){
                    $('#spinnerLoading').hide();
                    $("#failBtn").attr('data-toast-text', MSG.failed_save_try_again_code);
                    $("#failBtn").click();
                });
            }
        });

        $('#exportPdf').on('click', function(){
            var fromDateI = $('#fromDateSearch').val();
            var toDateI = $('#toDateSearch').val();
            var statusI = $('#statusSearch').val() ? $('#statusSearch').val() : '';
            var customerNoI = $('#customerNoSearch').val() ? $('#customerNoSearch').val() : '';
            var vehicleNoI = $('#vehicleNo').val() ? $('#vehicleNo').val() : '';
            var invoiceNoI = $('#invoiceNoSearch').val() ? $('#invoiceNoSearch').val() : '';
            var transactionStatusI = $('#transactionStatusSearch').val() ? $('#transactionStatusSearch').val() : '';

            $.post('php/exportPdf.php', {
                file: 'weight',
                fromDate: fromDateI,
                toDate: toDateI,
                status: statusI,
                customer: customerNoI,
                vehicle: vehicleNoI,
                weighingType: invoiceNoI,
                product: transactionStatusI
            }, function(response){
                var obj = JSON.parse(response);

                if(obj.status === 'success'){
                    var printWindow = window.open('', '', 'height=400,width=800');
                    printWindow.document.write(obj.message);
                    printWindow.document.close();
                    setTimeout(function(){
                        printWindow.print();
                        printWindow.close();
                    }, 500);
                }
                else if(obj.status === 'failed'){
                    toastr["error"](obj.message, MSG.failed_code);
                }
                else{
                    toastr["error"](MSG.something_wrong_code, MSG.failed_code);
                }
            }).fail(function(error){
                console.error("Error exporting PDF:", error);
                alert(MSG.pdf_error_code);
            });
        });

        $('#exportExcel').on('click', function(){
            var fromDateI = $('#fromDateSearch').val();
            var toDateI = $('#toDateSearch').val();
            var statusI = $('#statusSearch').val() ? $('#statusSearch').val() : '';
            var customerNoI = $('#customerNoSearch').val() ? $('#customerNoSearch').val() : '';
            var vehicleNoI = $('#vehicleNo').val() ? $('#vehicleNo').val() : '';
            var invoiceNoI = $('#invoiceNoSearch').val() ? $('#invoiceNoSearch').val() : '';
            var transactionStatusI = $('#transactionStatusSearch').val() ? $('#transactionStatusSearch').val() : '';
            
            window.open("php/export.php?file=weight&fromDate="+fromDateI+"&toDate="+toDateI+
            "&status="+statusI+"&customer="+customerNoI+"&vehicle="+vehicleNoI+
            "&weighingType="+invoiceNoI+"&product="+transactionStatusI);
        });

        $('#plant').on('change', function(){
            var plantId = $(this).val();
            $('#plantCode').val($('#plant :selected').data('code'));

            if (plantId){
                $.post('php/getPlant.php', {userID: plantId}, function(data)
                {
                    var obj = JSON.parse(data);
                    if(obj.status === 'success'){
                        $('#addModal').find('#batchDrum').val(obj.message.default_type).trigger('change');
                    }
                    else if(obj.status === 'failed'){
                        $('#spinnerLoading').hide();
                        $("#failBtn").attr('data-toast-text', obj.message );
                        $("#failBtn").click();
                    }
                    else{
                        $('#spinnerLoading').hide();
                        $("#failBtn").attr('data-toast-text', obj.message );
                        $("#failBtn").click();
                    }
                    $('#spinnerLoading').hide();
                });

            }
        });

        $('#datetime').on('change', function(){
            var declarationDate = $(this).val();
            var plantId = $('#plant').val();
            var plantCode = $('#plantCode').val();
            var batchDrum = $('#batchDrum').val();

            if (!declarationDate) return;

            if (plantId && batchDrum){
                // Get Previous Stock Take
                getPrevStockTake(plantId, batchDrum, declarationDate);

                if (plantCode){
                    // getPo(plantCode, batchDrum, declarationDate);
                    getIncoming(plantCode, batchDrum, declarationDate, applyLfoIncoming);
                }
            }
        });

        $('#batchDrum').on('change', function(){
            var declarationDate = $('#datetime').val();
            var plantId = $('#plant').val();
            var plantCode = $('#plantCode').val();
            var batchDrum = $(this).val();

            if (plantId && batchDrum){
                // Load Bitumen Level options from Calculation Setup
                loadBitumenLevels(plantId, batchDrum);

                // Load Assets based on selected plant and batch drum
                loadAssets(plantId, batchDrum);

                // Get Previous Stock Take
                getPrevStockTake(plantId, batchDrum, declarationDate);

                if (plantCode){
                    // getPo(plantCode, batchDrum, declarationDate);
                    getIncoming(plantCode, batchDrum, declarationDate, applyLfoIncoming);
                }
            }
        });

        // Level unit changed: convert what is shown, no recalculation (keeps volumes typed in by hand)
        $("#addModal").on('change', '.level-unit', function(){
            var from = $(this).attr('data-unit');
            var to = $(this).val();
            setLevelUnit(this.id, to);

            if (this.id === 'bitumenLevelUnit'){
                $('#bitumenTable').find('select[id^="level"]').each(function(){
                    fillLevelSelect($(this), $(this).val());
                });
            }

            $(this).closest('table').find('input[id^="lfoLevel"], input[id^="dieselLevel"], input[id^="actualLevel"], input[id^="lfoActualLevel"], input[id^="dieselActualLevel"]').each(function(){
                $(this).val(convertLevel($(this).val(), from, to));
            });
        });

        /* Bitumen Table Start */
        // Find and remove selected table rows for bitumenTable
        $("#bitumenTable").on('click', 'button[id^="remove"]', function () {
            $(this).parents("tr").remove();

            $("#bitumenTable tr").each(function (index) {
                $(this).find('input[name^="no"]').val(index + 1);
            });

            bitumenCount--;
        });

        // Event delegation for status
        $("#bitumenTable").on('change', 'select[id^="bitumenStatus"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = $(this).val();
            var temp = row.find('input[id^="temp"]').val();
            var level = row.find('select[id^="level"]').val();
            var height = (parseFloat(row.find('input[id^="bitumenHeight"]').val()) || 0) * 1000;
            var assetId = row.find('input[id^="assetId"]').val();
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="actualLevel"]').val(formatLevel(actualLevel, 'mm', $('#bitumenLevelUnit').val()));
            
            // Calculate Weight MT
            if (plantId && batchDrum && actualLevel && temp){
                calculateBitumenWeight(plantId, batchDrum, actualLevel, temp, assetId, function(weight){
                    row.find('input[id^="sixtyseventy"]').val(weight.toFixed(2));
                    $('#addModal').find("#totalSixtySeventy").trigger('change');
                });
            } else {
                row.find('input[id^="sixtyseventy"]').val('0.00');
                $('#addModal').find("#totalSixtySeventy").trigger('change');
            }
        });

        // Event delegation for temp
        $("#bitumenTable").on('change', 'input[id^="temp"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status =row.find('select[id^="bitumenStatus"]').val();
            var temp = $(this).val();
            var level = row.find('select[id^="level"]').val();
            var height = (parseFloat(row.find('input[id^="bitumenHeight"]').val()) || 0) * 1000;
            var assetId = row.find('input[id^="assetId"]').val();
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="actualLevel"]').val(formatLevel(actualLevel, 'mm', $('#bitumenLevelUnit').val()));

            // Calculate Weight MT
            if (plantId && batchDrum && actualLevel && temp){
                calculateBitumenWeight(plantId, batchDrum, actualLevel, temp, assetId, function(weight){
                    row.find('input[id^="sixtyseventy"]').val(weight.toFixed(2));
                    $('#addModal').find("#totalSixtySeventy").trigger('change');
                });
            } else {
                row.find('input[id^="sixtyseventy"]').val('0.00');
                $('#addModal').find("#totalSixtySeventy").trigger('change');
            }
        });

        // Event delegation for level
        $("#bitumenTable").on('change', 'select[id^="level"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = row.find('select[id^="bitumenStatus"]').val();
            var temp = row.find('input[id^="temp"]').val();
            var level = $(this).val();
            var height = (parseFloat(row.find('input[id^="bitumenHeight"]').val()) || 0) * 1000;
            var assetId = row.find('input[id^="assetId"]').val();
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="actualLevel"]').val(formatLevel(actualLevel, 'mm', $('#bitumenLevelUnit').val()));

            // Calculate Weight MT
            if (plantId && batchDrum && actualLevel && temp){
                calculateBitumenWeight(plantId, batchDrum, actualLevel, temp, assetId, function(weight){
                    row.find('input[id^="sixtyseventy"]').val(weight.toFixed(2));
                    $('#addModal').find("#totalSixtySeventy").trigger('change');
                });
            } else {
                row.find('input[id^="sixtyseventy"]').val('0.00');
                $('#addModal').find("#totalSixtySeventy").trigger('change');
            }

        });

        // Event delegation for level
        $("#bitumenTable").on('change', 'input[id^="sixtyseventy"]', function(){
            $('#addModal').find("#totalSixtySeventy").trigger('change');
        });

        // Calculate Total MT on totalSixtySeventy change
        $("#addModal").on('change', '#totalSixtySeventy', function(){
            var totalWeight = 0.00;
            $('#bitumenTable').find('input[id^="sixtyseventy"]').each(function(){
                var weight = parseFloat($(this).val()) || 0;
                totalWeight += weight;
            });

            $(this).val(totalWeight.toFixed(2));
        });

        $(".add-bitumen").click(function(event, asset){
            var $addContents = $("#bitumenDetail").clone();
            $("#bitumenTable").append($addContents.html());

            $("#bitumenTable").find('.details:last').attr("id", "detail" + bitumenCount);
            $("#bitumenTable").find('.details:last').attr("data-index", bitumenCount);
            $("#bitumenTable").find('#remove:last').attr("id", "remove" + bitumenCount);

            $("#bitumenTable").find('#no:last').attr('name', 'no['+bitumenCount+']').attr("id", "no" + bitumenCount).css("text-align", "center").val(bitumenCount + 1);
            $("#bitumenTable").find('#name:last').attr('name', 'name['+bitumenCount+']').attr("id", "name" + bitumenCount).css("text-align", "center").val(asset ? asset.name : '').prop('readonly', asset ? true : false);
            $("#bitumenTable").find('#bitumenStatus:last').attr('name', 'bitumenStatus['+bitumenCount+']').attr("id", "bitumenStatus" + bitumenCount);
            $("#bitumenTable").find('#temp:last').attr('name', 'temp['+bitumenCount+']').attr("id", "temp" + bitumenCount).css("text-align", "center");
            fillLevelSelect($("#bitumenTable").find('#level:last').attr('name', 'level['+bitumenCount+']').attr("id", "level" + bitumenCount).css("text-align", "center"), '');
            $("#bitumenTable").find('#actualLevel:last').attr('name', 'actualLevel['+bitumenCount+']').attr("id", "actualLevel" + bitumenCount).css("text-align", "center");
            $("#bitumenTable").find('#sixtyseventy:last').attr('name', 'sixtyseventy['+bitumenCount+']').attr("id", "sixtyseventy" + bitumenCount).css("text-align", "center");

            // Hidden fields
            $("#bitumenTable").find('#bitumenLength:last').attr('name', 'bitumenLength['+bitumenCount+']').attr("id", "bitumenLength" + bitumenCount).val(asset ? asset.length || '' : '');
            $("#bitumenTable").find('#bitumenHeight:last').attr('name', 'bitumenHeight['+bitumenCount+']').attr("id", "bitumenHeight" + bitumenCount).val(asset ? asset.height || '' : '');
            $("#bitumenTable").find('#bitumenDiameter:last').attr('name', 'bitumenDiameter['+bitumenCount+']').attr("id", "bitumenDiameter" + bitumenCount).val(asset ? asset.diameter || '' : '');
            $("#bitumenTable").find('#assetId:last').attr('name', 'assetId['+bitumenCount+']').attr("id", "assetId" + bitumenCount).val(asset ? asset.id || '' : '');
            bitumenCount++;
        });

        /* Bitumen Table End */


        /* LFO Table Start */
        // Find and remove selected table rows for lfoTable
        $("#lfoTable").on('click', 'button[id^="remove"]', function () {
            $(this).parents("tr").remove();

            $("#lfoTable tr").each(function (index) {
                $(this).find('input[name^="lfoNo"]').val(index + 1);
            });

            $('input[id^="lfoWeight"]').trigger('change');

            lfoCount--;
        });

        // Supplier picked by hand: re-allocate LFO incoming
        $("#lfoTable").on('change', 'select[id^="lfoSupplier"]', function(){
            applyLfoIncoming();
        });

        // Event delegation for lfoIncomingVolume
        $("#lfoTable").on('change', 'input[id^="lfoIncomingVolume"]', function(){
            var totalLfoIncomingVolume = 0;
            $('#lfoTable').find('input[id^="lfoIncomingVolume"]').each(function(){
                totalLfoIncomingVolume += parseFloat($(this).val()) || 0;
            });
            $('#addModal').find('#lfoIncoming').val(totalLfoIncomingVolume.toFixed(0));
            $('#addModal').find('#totalLfo').trigger('change');
        });
        
        // Event delegation for lfoStatus
        $("#lfoTable").on('change', 'select[id^="lfoStatus"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = $(this).val();
            var level = convertLevel(row.find('input[id^="lfoLevel"]').val(), $('#lfoLevelUnit').val(), 'm');
            var height = parseFloat(row.find('input[id^="lfoHeight"]').val()) || 0;
            var diameter = parseFloat(row.find('input[id^="lfoDiameter"]').val()) || 0;
            var length = parseFloat(row.find('input[id^="lfoLength"]').val()) || 0;
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="lfoActualLevel"]').val(formatLevel(actualLevel, 'm', $('#lfoLevelUnit').val()));  
            
            // Calculate Weight MT
            if (actualLevel){
                calculateLiquid(lfoRawMatCode, diameter, length, actualLevel, plantId, batchDrum, function(calculationData){
                    row.find('input[id^="lfoVolume"]').val(calculationData.volume.toFixed(0));
                    row.find('input[id^="lfoWeight"]').val(calculationData.volumeMt.toFixed(2));
                    $('#addModal').find('#totalLfo').trigger('change');
                });
            } else {
                row.find('input[id^="lfoVolume"]').val('0');
                row.find('input[id^="lfoWeight"]').val('0.00');
                $('#addModal').find('#totalLfo').trigger('change');
            }
        });

        // Event delegation for lfoLevel
        $("#lfoTable").on('change', 'input[id^="lfoLevel"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = row.find('select[id^="lfoStatus"]').val();
            var level = convertLevel($(this).val(), $('#lfoLevelUnit').val(), 'm');
            var height = parseFloat(row.find('input[id^="lfoHeight"]').val()) || 0;
            var diameter = parseFloat(row.find('input[id^="lfoDiameter"]').val()) || 0;
            var length = parseFloat(row.find('input[id^="lfoLength"]').val()) || 0;
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="lfoActualLevel"]').val(formatLevel(actualLevel, 'm', $('#lfoLevelUnit').val()));  

            // Calculate Weight MT
            if (actualLevel){
                calculateLiquid(lfoRawMatCode, diameter, length, actualLevel, plantId, batchDrum, function(calculationData){
                    row.find('input[id^="lfoVolume"]').val(calculationData.volume.toFixed(0));
                    row.find('input[id^="lfoWeight"]').val(calculationData.volumeMt.toFixed(2));
                    $('#addModal').find('#totalLfo').trigger('change');
                });
            } else {
                row.find('input[id^="lfoVolume"]').val('0');
                row.find('input[id^="lfoWeight"]').val('0.00');
                $('#addModal').find('#totalLfo').trigger('change');
            }
        });

        // Event delegation for volume
        $("#lfoTable").on('change', 'input[id^="lfoVolume"]', function(){
            $('#addModal').find("#totalLfo").trigger('change');
        });

        // Event delegation for weight
        $("#lfoTable").on('change', 'input[id^="lfoWeight"]', function(){
            $('#addModal').find("#totalLfo").trigger('change');
        });

        // Calculate totalLfoUsage
        $("#addModal").on('change', '#lfoIncoming, #previousLfoReading', function(){
            $('#addModal').find('#totalLfo').trigger('change');
        });

        // Calculate Total MT on totalLfo change
        $("#addModal").find('#totalLfo').on('change', function(){
            var previousReading = parseFloat($('#addModal').find('#previousLfoReading').val()) || 0;
            var incomingVolume = parseFloat($('#addModal').find('#lfoIncoming').val()) || 0;
            var totalVolume = 0.00;
            var totalWeight = 0.00;
            $('#lfoTable').find('input[id^="lfoVolume"]').each(function(){
                var volume = parseFloat($(this).val()) || 0;
                totalVolume += volume;
            });

            $('#lfoTable').find('input[id^="lfoWeight"]').each(function(){
                var weight = parseFloat($(this).val()) || 0;
                totalWeight += weight;
            });

            $('#addModal').find('#totalLfoLitre').val(totalVolume.toFixed(0));
            $(this).val(totalWeight.toFixed(2));
            $('#addModal').find('#totalLfoMTDisplay').text(totalWeight.toFixed(2));

            // Calculate Usage
            // if (incomingVolume > 0){
                var usage = previousReading + incomingVolume - totalVolume;
                $('#addModal').find('#totalLfoUsage').val(usage.toFixed(0));
            // }
        });

        $(".add-lfo").click(function(event, asset){
            var $addContents = $("#lfoDetail").clone();
            $("#lfoTable").append($addContents.html());

            $("#lfoTable").find('.details:last').attr("id", "detail" + lfoCount);
            $("#lfoTable").find('.details:last').attr("data-index", lfoCount);
            $("#lfoTable").find('#remove:last').attr("id", "remove" + lfoCount);

            $("#lfoTable").find('#lfoNo:last').attr('name', 'lfoNo['+lfoCount+']').attr("id", "lfoNo" + lfoCount).css("text-align", "center").val(lfoCount + 1);
            $("#lfoTable").find('#lfoSupplier:last').attr('name', 'lfoSupplier['+lfoCount+']').attr("id", "lfoSupplier" + lfoCount).css("text-align", "center").select2({
                allowClear: true,
                placeholder: MSG.please_select_code,
                dropdownParent: $('#lfoTable') // Prevents dropdown cutoff inside modals/tables
            }).val(asset ? asset.supplier_id || '' : '').trigger('change.select2');
            $("#lfoTable").find('#lfoName:last').attr('name', 'lfoName['+lfoCount+']').attr("id", "lfoName" + lfoCount).css("text-align", "center").val(asset ? asset.name : '').prop('readonly', asset ? true : false);
            $("#lfoTable").find('#lfoStatus:last').attr('name', 'lfoStatus['+lfoCount+']').attr("id", "lfoStatus" + lfoCount);
            $("#lfoTable").find('#lfoIncomingVolume:last').attr('name', 'lfoIncomingVolume['+lfoCount+']').attr("id", "lfoIncomingVolume" + lfoCount);
            $("#lfoTable").find('#lfoLevel:last').attr('name', 'lfoLevel['+lfoCount+']').attr("id", "lfoLevel" + lfoCount);
            $("#lfoTable").find('#lfoActualLevel:last').attr('name', 'lfoActualLevel['+lfoCount+']').attr("id", "lfoActualLevel" + lfoCount);
            $("#lfoTable").find('#lfoVolume:last').attr('name', 'lfoVolume['+lfoCount+']').attr("id", "lfoVolume" + lfoCount);
            $("#lfoTable").find('#lfoWeight:last').attr('name', 'lfoWeight['+lfoCount+']').attr("id", "lfoWeight" + lfoCount).css("text-align", "center");

            // Hidden fields
            $("#lfoTable").find('#lfoLength:last').attr('name', 'lfoLength['+lfoCount+']').attr("id", "lfoLength" + lfoCount).val(asset ? asset.length || '' : '');
            $("#lfoTable").find('#lfoHeight:last').attr('name', 'lfoHeight['+lfoCount+']').attr("id", "lfoHeight" + lfoCount).val(asset ? asset.height || '' : '');
            $("#lfoTable").find('#lfoDiameter:last').attr('name', 'lfoDiameter['+lfoCount+']').attr("id", "lfoDiameter" + lfoCount).val(asset ? asset.diameter || '' : '');
            $("#lfoTable").find('#lfoAssetId:last').attr('name', 'lfoAssetId['+lfoCount+']').attr("id", "lfoAssetId" + lfoCount).val(asset ? asset.id || '' : '');

            lfoCount++;

            // Apply custom styling to Select2 elements in addModal
            $('#addModal .select2-container .select2-selection--single').css({
                'padding-top': '4px',
                'padding-bottom': '4px',
                'height': 'auto'
            });

            $('#addModal .select2-container .select2-selection__arrow').css({
                'padding-top': '33px',
                'height': 'auto'
            });
        });

        /* LFO Table End */

        /* Diesel Table Start */
        // Find and remove selected table rows for dieselTable  
        $("#dieselTable").on('click', 'button[id^="remove"]', function () {
            $(this).parents("tr").remove();

            $("#dieselTable tr").each(function (index) {
                $(this).find('input[name^="dieselNo"]').val(index + 1);
            });

            $('input[id^="dieselWeight"]').trigger('change');

            dieselCount--;
        });

        
        // Event delegation for dieselStatus
        $("#dieselTable").on('change', 'select[id^="dieselStatus"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = $(this).val();
            var level = convertLevel(row.find('input[id^="dieselLevel"]').val(), $('#dieselLevelUnit').val(), 'm');
            var height = parseFloat(row.find('input[id^="dieselHeight"]').val()) || 0;
            var diameter = parseFloat(row.find('input[id^="dieselDiameter"]').val()) || 0;
            var length = parseFloat(row.find('input[id^="dieselLength"]').val()) || 0;
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="dieselActualLevel"]').val(formatLevel(actualLevel, 'm', $('#dieselLevelUnit').val()));  
            
            // Calculate Weight MT
            if (actualLevel){
                calculateLiquid(dieselRawMatCode, diameter, length, actualLevel, plantId, batchDrum, function(calculationData){
                    row.find('input[id^="dieselVolume"]').val(calculationData.volume.toFixed(0));
                    row.find('input[id^="dieselWeight"]').val(calculationData.volumeMt.toFixed(2));
                    $('#addModal').find('#totalDiesel').trigger('change');
                });
            } else {
                // No level: keep the volume the user typed in by hand
                row.find('input[id^="dieselWeight"]').val('0.00');
                $('#addModal').find('#totalDiesel').trigger('change');
            }
        });

        // Event delegation for dieselIncomingVolume
        $("#dieselTable").on('change', 'input[id^="dieselIncomingVolume"]', function(){
            var totalDieselIncomingVolume = 0;
            $('#dieselTable').find('input[id^="dieselIncomingVolume"]').each(function(){
                totalDieselIncomingVolume += parseFloat($(this).val()) || 0;
            });
            $('#addModal').find('#dieselIncoming').val(totalDieselIncomingVolume.toFixed(0));
            $('#addModal').find('#totalDiesel').trigger('change');
        });

        // Event delegation for level
        $("#dieselTable").on('change', 'input[id^="dieselLevel"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = row.find('select[id^="dieselStatus"]').val();
            var level = convertLevel($(this).val(), $('#dieselLevelUnit').val(), 'm');
            var height = parseFloat(row.find('input[id^="dieselHeight"]').val()) || 0;
            var diameter = parseFloat(row.find('input[id^="dieselDiameter"]').val()) || 0;
            var length = parseFloat(row.find('input[id^="dieselLength"]').val()) || 0;
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="dieselActualLevel"]').val(formatLevel(actualLevel, 'm', $('#dieselLevelUnit').val()));  

            // Calculate Weight MT
            if (actualLevel){
                calculateLiquid(dieselRawMatCode, diameter, length, actualLevel, plantId, batchDrum, function(calculationData){
                    row.find('input[id^="dieselVolume"]').val(calculationData.volume.toFixed(0));
                    row.find('input[id^="dieselWeight"]').val(calculationData.volumeMt.toFixed(2));
                    $('#addModal').find('#totalDiesel').trigger('change');
                });
            } else {
                // No level: keep the volume the user typed in by hand
                row.find('input[id^="dieselWeight"]').val('0.00');
                $('#addModal').find('#totalDiesel').trigger('change');
            }
        });

        // Event delegation for level
        $("#dieselTable").on('change', 'input[id^="dieselVolume"]', function(){
            $('#addModal').find("#totalDiesel").trigger('change');
        });

        // Trigger Change for previousDieselReading
        $('#addModal').find('#previousDieselReading').on('change', function(){
            $('#addModal').find('#totalDiesel').trigger('change');
        });

        // Trigger Change for dieselIncoming
        $('#addModal').find('#dieselIncoming').on('change', function(){
            $('#addModal').find('#totalDiesel').trigger('change');
        });

        // Calculate Total MT on totalDiesel change
        $("#addModal").find('#totalDiesel').on('change', function(){
            var previousReading = parseFloat($('#addModal').find('#previousDieselReading').val()) || 0;
            var incoming = parseFloat($('#addModal').find('#dieselIncoming').val()) || 0;
            var totalWeight = 0.00;
            var usage = 0.00;
            $('#dieselTable').find('input[id^="dieselVolume"]').each(function(){
                var weight = parseFloat($(this).val()) || 0;
                totalWeight += weight;
            });

            // Calculate Usage
            //if (incoming > 0){
                usage = previousReading + incoming - totalWeight;
            //}

            $('#addModal').find('#totalDieselUsage').val(usage.toFixed(0));
            $(this).val(totalWeight.toFixed(0));
            $('#addModal').find('#otherDieselTotalTransportUsage').trigger('change');
        });

        $(".add-diesel").click(function(event, asset){
            var $addContents = $("#dieselDetail").clone();
            $("#dieselTable").append($addContents.html());

            $("#dieselTable").find('.details:last').attr("id", "detail" + dieselCount);
            $("#dieselTable").find('.details:last').attr("data-index", dieselCount);
            $("#dieselTable").find('#remove:last').attr("id", "remove" + dieselCount);

            $("#dieselTable").find('#dieselNo:last').attr('name', 'dieselNo['+dieselCount+']').attr("id", "dieselNo" + dieselCount).css("text-align", "center").val(dieselCount + 1);
            $("#dieselTable").find('#dieselName:last').attr('name', 'dieselName['+dieselCount+']').attr("id", "dieselName" + dieselCount).css("text-align", "center").val(asset ? asset.name : '').prop('readonly', asset ? true : false);
            $("#dieselTable").find('#dieselStatus:last').attr('name', 'dieselStatus['+dieselCount+']').attr("id", "dieselStatus" + dieselCount);
            $("#dieselTable").find('#dieselIncomingVolume:last').attr('name', 'dieselIncomingVolume['+dieselCount+']').attr("id", "dieselIncomingVolume" + dieselCount);
            $("#dieselTable").find('#dieselLevel:last').attr('name', 'dieselLevel['+dieselCount+']').attr("id", "dieselLevel" + dieselCount);
            $("#dieselTable").find('#dieselActualLevel:last').attr('name', 'dieselActualLevel['+dieselCount+']').attr("id", "dieselActualLevel" + dieselCount);
            $("#dieselTable").find('#dieselVolume:last').attr('name', 'dieselVolume['+dieselCount+']').attr("id", "dieselVolume" + dieselCount);
            $("#dieselTable").find('#dieselWeight:last').attr('name', 'dieselWeight['+dieselCount+']').attr("id", "dieselWeight" + dieselCount).css("text-align", "center");

            // Hidden fields
            $("#dieselTable").find('#dieselLength:last').attr('name', 'dieselLength['+dieselCount+']').attr("id", "dieselLength" + dieselCount).val(asset ? asset.length || '' : '');
            $("#dieselTable").find('#dieselHeight:last').attr('name', 'dieselHeight['+dieselCount+']').attr("id", "dieselHeight" + dieselCount).val(asset ? asset.height || '' : '');
            $("#dieselTable").find('#dieselDiameter:last').attr('name', 'dieselDiameter['+dieselCount+']').attr("id", "dieselDiameter" + dieselCount).val(asset ? asset.diameter || '' : '');
            $("#dieselTable").find('#dieselAssetId:last').attr('name', 'dieselAssetId['+dieselCount+']').attr("id", "dieselAssetId" + dieselCount).val(asset ? asset.id || '' : '');

            dieselCount++;

            // var $addContents = $("#dieselDetail").clone();
            // $("#dieselTable").append($addContents.html());

            // $("#dieselTable").find('.details:last').attr("id", "detail" + dieselCount);
            // $("#dieselTable").find('.details:last').attr("data-index", dieselCount);
            // $("#dieselTable").find('#remove:last').attr("id", "remove" + dieselCount);

            // $("#dieselTable").find('#dieselNo:last').attr('name', 'dieselNo['+dieselCount+']').attr("id", "dieselNo" + dieselCount).css("text-align", "center").val(dieselCount + 1);
            // $("#dieselTable").find('#dieselSupplier:last').attr('name', 'dieselSupplier['+dieselCount+']').attr("id", "dieselSupplier" + dieselCount).css("text-align", "center").val('').trigger('change');
            // $("#dieselTable").find('#dieselUsage:last').attr('name', 'dieselUsage['+dieselCount+']').attr("id", "dieselUsage" + dieselCount).css("text-align", "center").val('').trigger('change');
            // $("#dieselTable").find('#dieselWeight:last').attr('name', 'dieselWeight['+dieselCount+']').attr("id", "dieselWeight" + dieselCount).css("text-align", "center");

            // // Initialize all Select2 elements in the modal
            // $('#addModal select.select2').select2({
            //     allowClear: true,
            //     placeholder: MSG.please_select_code,
            //     dropdownParent: $('#addModal') // Ensures dropdown is not cut off
            // });

            // // Apply custom styling to Select2 elements in addModal
            // $('#addModal .select2-container .select2-selection--single').css({
            //     'padding-top': '4px',
            //     'padding-bottom': '4px',
            //     'height': 'auto'
            // });

            // $('#addModal .select2-container .select2-selection__arrow').css({
            //     'padding-top': '33px',
            //     'height': 'auto'
            // });

            // dieselCount++;
        });
        /* Diesel Table End */


        /* Other Diesel Table Start */

        // Find and remove selected table rows for otherDieselTable  
        $("#otherDieselTable").on('click', 'button[id^="remove"]', function () {
            $(this).parents("tr").remove();

            $("#otherDieselTable tr").each(function (index) {
                $(this).find('input[name^="otherDieselNo"]').val(index + 1);
            });

            otherDieselCount--;
        });

        // Event delegation for otherDieselType
        $("#otherDieselTable").on('change', 'select[id^="otherDieselType"]', function(){
            var row = $(this).closest('tr');
            var type = $(this).val();

            if (type == 'Transport'){
                row.find('input[id^="otherDieselVehicleNo"]').prop('readonly', false).prop('required', true);
            }else{
                row.find('input[id^="otherDieselVehicleNo"]').prop('readonly', true).prop('required', false);
            }
        });

        // Event delegation for otherDieselFirstReading
        $("#otherDieselTable").on('change', 'input[id^="otherDieselFirstReading"]', function(){
            var row = $(this).closest('tr');
            row.find('input[id^="otherDieselUsage"]').trigger('change');
        });

        // Event delegation for otherDieselSecondReading
        $("#otherDieselTable").on('change', 'input[id^="otherDieselSecondReading"]', function(){
            var row = $(this).closest('tr');
            row.find('input[id^="otherDieselUsage"]').trigger('change');
        });

        // Event delegation for otherDieselUsage
        $("#otherDieselTable").on('change', 'input[id^="otherDieselUsage"]', function(){
            var row = $(this).closest('tr');
            var otherDieselType = row.find('select[id^="otherDieselType"]').val();
            var firstReading = parseFloat(row.find('input[id^="otherDieselFirstReading"]').val()) || 0;
            var secondReading = parseFloat(row.find('input[id^="otherDieselSecondReading"]').val()) || 0;

            var usage = 0;
            if (otherDieselType == 'Burner'){
                usage = firstReading - secondReading;
            }else{
                usage = secondReading - firstReading;
            }

            $(this).val(usage.toFixed(2));
            $('#addModal').find('#otherDieselTotalTransportUsage').trigger('change');
        });

        $('#addModal').find('#otherDieselTotalTransportUsage').on('change', function(){
            var totalDieselUsage = parseFloat($('#addModal').find('#totalDieselUsage').val()) || 0;
            var totalUsage = 0.00;

            // Sum up all transport usage from otherDieselTable
            $('#otherDieselTable').find('input[id^="otherDieselUsage"]').each(function(){
                var usage = parseFloat($(this).val()) || 0;
                totalUsage += usage;
            });

            $(this).val(totalUsage.toFixed(2));
            
            // Total Production Calculation
            var totalProduction = totalDieselUsage - totalUsage;
            $('#addModal').find('#totalDieselProduction').val(totalProduction.toFixed(2));
        });

        $('#addOtherDiesel').click(function(){
            var $addContents = $("#otherDieselDetail").clone();
            $("#otherDieselTable").append($addContents.html());

            $("#otherDieselTable").find('.details:last').attr("id", "detail" + otherDieselCount);
            $("#otherDieselTable").find('.details:last').attr("data-index", otherDieselCount);
            $("#otherDieselTable").find('#remove:last').attr("id", "remove" + otherDieselCount);

            $("#otherDieselTable").find('#otherDieselNo:last').attr('name', 'otherDieselNo['+otherDieselCount+']').attr("id", "otherDieselNo" + otherDieselCount).css("text-align", "center").val(otherDieselCount + 1);
            $("#otherDieselTable").find('#otherDieselType:last').attr('name', 'otherDieselType['+otherDieselCount+']').attr("id", "otherDieselType" + otherDieselCount);
            $("#otherDieselTable").find('#otherDieselVehicleNo:last').attr('name', 'otherDieselVehicleNo['+otherDieselCount+']').attr("id", "otherDieselVehicleNo" + otherDieselCount).css("text-align", "center");
            $("#otherDieselTable").find('#otherDieselFirstReading:last').attr('name', 'otherDieselFirstReading['+otherDieselCount+']').attr("id", "otherDieselFirstReading" + otherDieselCount).css("text-align", "center");
            $("#otherDieselTable").find('#otherDieselSecondReading:last').attr('name', 'otherDieselSecondReading['+otherDieselCount+']').attr("id", "otherDieselSecondReading" + otherDieselCount).css("text-align", "center");
            $("#otherDieselTable").find('#otherDieselUsage:last').attr('name', 'otherDieselUsage['+otherDieselCount+']').attr("id", "otherDieselUsage" + otherDieselCount).css("text-align", "center");

            otherDieselCount++;
        });

        /* Other Diesel Table End */


        // Find and remove selected table rows for hotoilTable
        $("#hotoilTable").on('click', 'button[id^="remove"]', function () {
            $(this).parents("tr").remove();

            $("#hotoilTable tr").each(function (index) {
                $(this).find('input[name^="hotoilNo"]').val(index + 1);
            });

            $('input[id^="hotoilWeight"]').trigger('change');

            hotoilCount--;
        });

        // Event delegation for order weight to calculate hotoil total
        $("#hotoilTable").on('change', 'input[id^="hotoilWeight"]', function(){
            var totalSum = 0;

            // Loop through each hotoil input and sum up the values
            $('input[id^="hotoilWeight"]').each(function(){
                totalSum += parseFloat($(this).val()) || 0;
            });

            // Set the total sum into the hotoil input field
            $('#totalHotoil').val(totalSum.toFixed(2));
        });

        $(".add-hotoil").click(function(){
            var $addContents = $("#hotoilDetail").clone();
            $("#hotoilTable").append($addContents.html());

            $("#hotoilTable").find('.details:last').attr("id", "detail" + hotoilCount);
            $("#hotoilTable").find('.details:last').attr("data-index", hotoilCount);
            $("#hotoilTable").find('#remove:last').attr("id", "remove" + hotoilCount);

            $("#hotoilTable").find('#hotoilNo:last').attr('name', 'hotoilNo['+hotoilCount+']').attr("id", "hotoilNo" + hotoilCount).css("text-align", "center").val(hotoilCount + 1);
            $("#hotoilTable").find('#hotoilWeight:last').attr('name', 'hotoilWeight['+hotoilCount+']').attr("id", "hotoilWeight" + hotoilCount).css("text-align", "center");

            hotoilCount++;
        });

        /* PG 76 Table Start */
        // Find and remove selected table rows for lfoTable
        $("#pg76Table").on('click', 'button[id^="remove"]', function () {
            $(this).parents("tr").remove();

            // $("#pg76Table tr").each(function (index) {
            //     $(this).find('input[name^="pg76No"]').val(index + 1);
            // });

            $('input[id^="pgSeventySix"]').trigger('change');

            pg76Count--;
        });

        // Event delegation for pg76Status
        $("#pg76Table").on('change', 'select[id^="pg76Status"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = $(this).val();
            var temp = row.find('input[id^="pg76Temp"]').val();
            var level = row.find('input[id^="pg76Level"]').val();
            var height = (parseFloat(row.find('input[id^="pg76Height"]').val()) || 0) * 1000;
            var assetId = row.find('input[id^="pg76AssetId"]').val();
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="pg76ActualLevel"]').val(actualLevel.toFixed(2));  
            
            // Calculate Weight MT
            if (plantId && batchDrum && actualLevel && temp){
                calculateBitumenWeight(plantId, batchDrum, actualLevel, temp, assetId, function(weight){
                    row.find('input[id^="pgSeventySix"]').val(weight.toFixed(2));
                    $('#addModal').find("#totalPg76").trigger('change');
                });
            } else {
                row.find('input[id^="pgSeventySix"]').val('0.00');
                $('#addModal').find("#totalPg76").trigger('change');
            }
        });

        // Event delegation for pg76Temp
        $("#pg76Table").on('change', 'input[id^="pg76Temp"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status =row.find('select[id^="pg76Status"]').val();
            var temp = $(this).val();
            var level = row.find('input[id^="pg76Level"]').val();
            var height = (parseFloat(row.find('input[id^="pg76Height"]').val()) || 0) * 1000;
            var assetId = row.find('input[id^="pg76AssetId"]').val();
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="pg76ActualLevel"]').val(actualLevel.toFixed(2));

            // Calculate Weight MT
            if (plantId && batchDrum && actualLevel && temp){
                calculateBitumenWeight(plantId, batchDrum, actualLevel, temp, assetId, function(weight){
                    row.find('input[id^="pgSeventySix"]').val(weight.toFixed(2));
                    $('#addModal').find("#totalPg76").trigger('change');
                });
            } else {
                row.find('input[id^="pgSeventySix"]').val('0.00');
                $('#addModal').find("#totalPg76").trigger('change');
            }
        });

        // Event delegation for pg76Level
        $("#pg76Table").on('change', 'input[id^="pg76Level"]', function(){
            var plantId = $('#plant').val();
            var batchDrum = $('#batchDrum').val();
            var row = $(this).closest('tr');
            var status = row.find('select[id^="pg76Status"]').val();
            var temp = row.find('input[id^="pg76Temp"]').val();
            var level = $(this).val();
            var height = (parseFloat(row.find('input[id^="pg76Height"]').val()) || 0) * 1000;
            var assetId = row.find('input[id^="pg76AssetId"]').val();
            var actualLevel = 0;

            // Calculate actual level based on status, level, and height
            if (status && level){
                actualLevel = calculateActualLevel(status, level, height);
            }

            row.find('input[id^="pg76ActualLevel"]').val(actualLevel.toFixed(2));

            // Calculate Weight MT
            if (plantId && batchDrum && actualLevel && temp){
                calculateBitumenWeight(plantId, batchDrum, actualLevel, temp, assetId, function(weight){
                    row.find('input[id^="pgSeventySix"]').val(weight.toFixed(2));
                    $('#addModal').find("#totalPg76").trigger('change');
                });
            } else {
                row.find('input[id^="pgSeventySix"]').val('0.00');
                $('#addModal').find("#totalPg76").trigger('change');
            }
        });

        // Event delegation for level
        $("#pg76Table").on('change', 'input[id^="pgSeventySix"]', function(){
            $('#addModal').find("#totalPg76").trigger('change');
        });

        // Calculate Total MT on totalPg76 change
        $("#addModal").on('change', '#totalPg76', function(){
            var totalWeight = 0.00;
            $('#pg76Table').find('input[id^="pgSeventySix"]').each(function(){
                var weight = parseFloat($(this).val()) || 0;
                totalWeight += weight;
            });

            $(this).val(totalWeight.toFixed(2));
        });

        $(".add-pg-76").click(function(event, asset){
            var $addContents = $("#pg76Detail").clone();
            $("#pg76Table").append($addContents.html());

            $("#pg76Table").find('.details:last').attr("id", "detail" + pg76Count);
            $("#pg76Table").find('.details:last').attr("data-index", pg76Count);
            $("#pg76Table").find('#remove:last').attr("id", "remove" + pg76Count);

            $("#pg76Table").find('#pg76No:last').attr('name', 'pg76No['+pg76Count+']').attr("id", "pg76No" + pg76Count).css("text-align", "center").val(pg76Count + 1);
            $("#pg76Table").find('#pg76Name:last').attr('name', 'pg76Name['+pg76Count+']').attr("id", "pg76Name" + pg76Count).css("text-align", "center").select2({
                allowClear: true,
                placeholder: MSG.please_select_code,
                dropdownParent: $('#pg76Table') // Prevents dropdown cutoff inside modals/tables
            });;
            $("#pg76Table").find('#pg76Incoming:last').attr('name', 'pg76Incoming['+pg76Count+']').attr("id", "pg76Incoming" + pg76Count).css("text-align", "center");
            $("#pg76Table").find('#pg76Status:last').attr('name', 'pg76Status['+pg76Count+']').attr("id", "pg76Status" + pg76Count);
            $("#pg76Table").find('#pg76Temp:last').attr('name', 'pg76Temp['+pg76Count+']').attr("id", "pg76Temp" + pg76Count).css("text-align", "center");
            $("#pg76Table").find('#pg76Level:last').attr('name', 'pg76Level['+pg76Count+']').attr("id", "pg76Level" + pg76Count).css("text-align", "center");
            $("#pg76Table").find('#pg76ActualLevel:last').attr('name', 'pg76ActualLevel['+pg76Count+']').attr("id", "pg76ActualLevel" + pg76Count).css("text-align", "center");
            $("#pg76Table").find('#pgSeventySix:last').attr('name', 'pgSeventySix['+pg76Count+']').attr("id", "pgSeventySix" + pg76Count).css("text-align", "center");

            // Hidden fields
            $("#pg76Table").find('#pg76Length:last').attr('name', 'pg76Length['+pg76Count+']').attr("id", "pg76Length" + pg76Count).val(asset ? asset.length || '' : '');
            $("#pg76Table").find('#pg76Height:last').attr('name', 'pg76Height['+pg76Count+']').attr("id", "pg76Height" + pg76Count).val(asset ? asset.height || '' : '');
            $("#pg76Table").find('#pg76Diameter:last').attr('name', 'pg76Diameter['+pg76Count+']').attr("id", "pg76Diameter" + pg76Count).val(asset ? asset.diameter || '' : '');
            $("#pg76Table").find('#pg76AssetId:last').attr('name', 'pg76AssetId['+pg76Count+']').attr("id", "pg76AssetId" + pg76Count).val(asset ? asset.id || '' : '');

            pg76Count++;

            // Apply custom styling to Select2 elements in addModal
            $('#addModal .select2-container .select2-selection--single').css({
                'padding-top': '4px',
                'padding-bottom': '4px',
                'height': 'auto'
            });

            $('#addModal .select2-container .select2-selection__arrow').css({
                'padding-top': '33px',
                'height': 'auto'
            });
        });

        /* PG 76 Table End */

        // Find and remove selected table rows for fibreTable
        $("#fibreTable").on('click', 'button[id^="remove"]', function () {
            $(this).parents("tr").remove();

            $("#fibreTable tr").each(function (index) {
                $(this).find('input[name^="fibreNo["]').val(index + 1);
            });
        });

        $('#printModal').on('click', '.report-option', function () {
            window.open($(this).data('url') + '?id=' + $('#printModal').data('id'), '_blank');
            $('#printModal').modal('hide');
        });

        // Event delegation for order weight to calculate fibreQty for each fibre type
        $("#fibreTable").on('change', 'input[id^="fibreType"]', function(){
            $(this).closest('.details').find('input[id^="fibreQty"]').trigger('change');
        });

        $("#fibreTable").on('change', 'input[id^="fibreNoOfBags"]', function(){
            $(this).closest('.details').find('input[id^="fibreQty"]').trigger('change');
        });

        $("#fibreTable").on('change', 'input[id^="fibreQty"]', function(){
            var type = parseFloat($(this).closest('.details').find('input[id^="fibreType"]').val()) || 0;
            var bags = parseFloat($(this).closest('.details').find('input[id^="fibreNoOfBags"]').val()) || 0;

            var qty = type * bags;
            $(this).val(qty.toFixed(2));
        });

        $(".add-fibre").click(function(){
            var $addContents = $("#fibreDetail").clone();
            $("#fibreTable").append($addContents.html());

            $("#fibreTable").find('.details:last').attr("id", "detail" + fibreCount);
            $("#fibreTable").find('.details:last').attr("data-index", fibreCount);
            $("#fibreTable").find('#remove:last').attr("id", "remove" + fibreCount);

            $("#fibreTable").find('#fibreNo:last').attr('name', 'fibreNo['+fibreCount+']').attr("id", "fibreNo" + fibreCount).css("text-align", "center").val(fibreCount + 1);
            $("#fibreTable").find('#fibreName:last').attr('name', 'fibreName['+fibreCount+']').attr("id", "fibreName" + fibreCount).css("text-align", "center");
            $("#fibreTable").find('#fibreType:last').attr('name', 'fibreType['+fibreCount+']').attr("id", "fibreType" + fibreCount).css("text-align", "center");
            $("#fibreTable").find('#fibreNoOfBags:last').attr('name', 'fibreNoOfBags['+fibreCount+']').attr("id", "fibreNoOfBags" + fibreCount).css("text-align", "center");
            $("#fibreTable").find('#fibreQty:last').attr('name', 'fibreQty['+fibreCount+']').attr("id", "fibreQty" + fibreCount).css("text-align", "center");

            fibreCount++;
        });

        $('#fibreTypeMr6').on('keyup', function(){
            $('#fibreQtyMr6').trigger('change');
        });

        $('#fibreBagsMr6').on('keyup', function(){
            $('#fibreQtyMr6').trigger('change');
        });

        $('#fibreQtyMr6').on('change', function(){
            // Handle the change event for fibreQtyMr6
            var type = parseFloat($('#fibreTypeMr6').val());
            var bags = parseFloat($('#fibreBagsMr6').val());
            var qty = type * bags;
            $(this).val(qty.toFixed(2));
        });

        $('#fibreTypeRpf').on('keyup', function(){
            $('#fibreQtyRpf').trigger('change');
        });

        $('#fibreBagsRpf').on('keyup', function(){
            $('#fibreQtyRpf').trigger('change');
        });

        $('#fibreQtyRpf').on('change', function(){
            // Handle the change event for fibreQtyRpf
            var type = parseFloat($('#fibreTypeRpf').val());
            var bags = parseFloat($('#fibreBagsRpf').val());
            var qty = type * bags;
            $(this).val(qty.toFixed(2));
        });

        $('#fibreTypeNova').on('keyup', function(){
            $('#fibreQtyNova').trigger('change');
        });

        $('#fibreBagsNova').on('keyup', function(){
            $('#fibreQtyNova').trigger('change');
        });

        $('#fibreQtyNova').on('change', function(){
            // Handle the change event for fibreQtyNova
            var type = parseFloat($('#fibreTypeNova').val());
            var bags = parseFloat($('#fibreBagsNova').val());
            var qty = type * bags;
            $(this).val(qty.toFixed(2));
        });

        $('#fibreTypeForta').on('keyup', function(){
            $('#fibreQtyForta').trigger('change');
        });

        $('#fibreBagsForta').on('keyup', function(){
            $('#fibreQtyForta').trigger('change');
        });

        $('#fibreQtyForta').on('change', function(){
            // Handle the change event for fibreQtyForta
            var type = parseFloat($('#fibreTypeForta').val());
            var bags = parseFloat($('#fibreBagsForta').val());
            var qty = type * bags;
            $(this).val(qty.toFixed(2));
        });

        $('#refreshBtn').on('click', function(){
            if (!confirm(MSG.confirm_refresh_code)){
                return;
            } 
            var declarationDate = $('#addModal').find('#datetime').val();
            var plantId = $('#addModal').find('#plant').val();
            var plantCode = $('#addModal').find('#plantCode').val();
            var batchDrum = $('#addModal').find('#batchDrum').val();

            if (plantId && batchDrum && declarationDate) {
                getPrevStockTake(plantId, batchDrum, declarationDate, function(){
                    $('#addModal').find('#totalLfo').trigger('change');
                    $('#addModal').find('#totalDiesel').trigger('change');
                });
                if (plantCode) {
                    getIncoming(plantCode, batchDrum, declarationDate, function(){
                        // applyLfoIncoming();
                        $('#bitumenTable').find('select[id^="level"]').trigger('change');
                        $('#lfoTable').find('input[id^="lfoLevel"]').trigger('change');
                        $('#dieselTable').find('input[id^="dieselLevel"]').trigger('change');
                        $('#addModal').find('#totalLfo').trigger('change');
                        $('#addModal').find('#totalDiesel').trigger('change');
                    });
                }
            }
        });

        $('#bulkRefreshBtn').on('click', function(){
            $('#bulkFromDate').val($('#fromDateSearch').val());
            $('#bulkToDate').val($('#toDateSearch').val());
            $('#bulkPlant').val($('#plantSearch').val());
            $('#bulkBatchDrum').val($('#batchDrumSearch').val() || '-');
            $('#bulkProgress').text('');
            $('#bulkRefreshModal').modal('show');
        });

        // One request: the server checks the range (max 1 month), recalculates and saves every stock take in it
        $('#startBulkRefresh').on('click', function(){
            if (!confirm(MSG.confirm_bulk_refresh_code)) {
                return;
            }

            $('#startBulkRefresh').prop('disabled', true);
            $('#spinnerLoading').show();
            $.post('php/bulkRefreshStockTake.php', {
                fromDate: $('#bulkFromDate').val(),
                toDate: $('#bulkToDate').val(),
                plant: $('#bulkPlant').val() || '',
                batchDrum: $('#bulkBatchDrum').val() || ''
            }, function(data){
                var obj = JSON.parse(data);
                if (obj.status === 'success') {
                    finishBulk(MSG.refreshed_stock_takes_code.replace('{n}', obj.refreshed), true);
                }
                else {
                    finishBulk(obj.message, false);
                }
            }).fail(function(){
                finishBulk(MSG.save_failed_code, false);
            });
        });

        $('#uploadBom').on('click', function(){
            $('#uploadModal').modal('show');

            $('#uploadForm').validate({
                errorElement: 'span',
                errorPlacement: function (error, element) {
                    error.addClass('invalid-feedback');
                    element.closest('.form-group').append(error);
                },
                highlight: function (element, errorClass, validClass) {
                    $(element).addClass('is-invalid');
                },
                unhighlight: function (element, errorClass, validClass) {
                    $(element).removeClass('is-invalid');
                }
            });
        });

        $('#uploadModal').find('#previewButton').on('click', function() {
            var file = $('#fileInput')[0].files[0];
            if (!file) { alert(MSG.select_file_first_code); return; }
            var reader = new FileReader();
            reader.onload = function(e) {
                uploadWorkbook = XLSX.read(e.target.result, { type: 'array' });
                var sheets = uploadWorkbook.SheetNames;
                allSheetsData = {};
                sheets.forEach(function(name) {
                    allSheetsData[name] = XLSX.utils.sheet_to_json(uploadWorkbook.Sheets[name], { defval: '', range: 1 });
                });
                var tabHtml = '';
                sheets.forEach(function(name, i) {
                    tabHtml += '<li class="nav-item" role="presentation">' +
                        '<button class="nav-link' + (i === 0 ? ' active' : '') + '" type="button" data-sheet="' + name + '">' + name + '</button></li>';
                });
                $('#sheetTabList').html(tabHtml);
                $('#sheetTabs').show();
                renderSheet(sheets[0]);
            };
            reader.readAsArrayBuffer(file);
        });

        $(document).on('click', '#sheetTabList .nav-link', function() {
            $('#sheetTabList .nav-link').removeClass('active');
            $(this).addClass('active');
            renderSheet($(this).data('sheet'));
        });

        $('#submitBom').on('click', function() {
            if (!uploadWorkbook || Object.keys(allSheetsData).length === 0) {
                alert(MSG.upload_preview_first_code);
                return;
            }
            $('#spinnerLoading').show();
            $.ajax({
                url: 'php/uploadBomList.php',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(Object.fromEntries(Object.entries(allSheetsData).map(function(entry) {
                    var rows = entry[1];
                    if (rows.length < 2) return [entry[0], []];
                    var keyRow = rows[0];
                    var origKeys = Object.keys(keyRow);
                    var newKeys = origKeys.map(function(k) { return String(keyRow[k]); });
                    var dataRows = rows.slice(1).map(function(row) {
                        var obj = {};
                        origKeys.forEach(function(k, i) { obj[newKeys[i]] = row[k]; });
                        if (row['Item Code'] !== undefined) obj['Item Code'] = row['Item Code'];
                        return obj;
                    });
                    return [entry[0], dataRows];
                }))),
                success: function(response) {
                    var obj = JSON.parse(response);
                    $('#spinnerLoading').hide();
                    if (obj.status === 'success') {
                        $('#uploadModal').modal('hide');
                        $("#successBtn").attr('data-toast-text', obj.message);
                        $("#successBtn").click();
                    }
                    else if (obj.status === 'error') {
                        var errors = Array.isArray(obj.message) ? obj.message : [obj.message];
                        var html = '';
                        errors.forEach(function(err) { html += '<li>' + err + '</li>'; });
                        $('#errorList').html(html);
                        $('#uploadModal').modal('hide');
                        $('#errorModal').modal('show');
                    } 
                    else {
                        $('#uploadModal').modal('hide');
                        $("#failBtn").attr('data-toast-text', obj.message);
                        $("#failBtn").click();
                    }
                },
                error: function() {
                    $('#spinnerLoading').hide();
                    alert(MSG.upload_error_code);
                }
            });
        });

        $('#submitCancel').on('click', function(){
            var reason = $('#cancelReason').val().trim();

            if (!reason) {
                $('#cancelReason').addClass('is-invalid');
                return;
            }

            $('#cancelReason').removeClass('is-invalid');
            $('#spinnerLoading').show();

            $.post('php/cancelBitumen.php', {id: $('#cancelId').val(), cancelReason: reason}, function(data){
                var obj = {};
                try {
                    obj = JSON.parse(data);
                } catch (e) {
                    obj = {status: 'failed', message: 'Unexpected server response'};
                }

                $('#spinnerLoading').hide();

                if (obj.status === 'success') {
                    $('#cancelModal').modal('hide');
                    $("#successBtn").attr('data-toast-text', obj.message);
                    $("#successBtn").click();
                    // table var is local to $(function), so look it up by selector
                    $('#weightTable').DataTable().ajax.reload();
                }
                else {
                    $("#failBtn").attr('data-toast-text', obj.message || MSG.failed_to_cancel_code);
                    $("#failBtn").click();
                }
            }).fail(function(){
                $('#spinnerLoading').hide();
                $("#failBtn").attr('data-toast-text', MSG.failed_cancel_try_again_code);
                $("#failBtn").click();
            });
        });

    });

    function finishBulk(message, ok){
        $('#startBulkRefresh').prop('disabled', false);
        $('#spinnerLoading').hide();
        $('#bulkProgress').text(message);
        $('#weightTable').DataTable().ajax.reload();

        if (ok) {
            $('#bulkRefreshModal').modal('hide');
            $("#successBtn").attr('data-toast-text', message);
            $("#successBtn").click();
        }
        else {
            $("#failBtn").attr('data-toast-text', message);
            $("#failBtn").click();
        }
    }


    function renderSheet(sheetName) {
        if (!uploadWorkbook) return;
        activeSheetName = sheetName;
        $('#excelActiveSheet').val(sheetName);
        $('#excelSheetData').val(JSON.stringify(allSheetsData));
        var rows = allSheetsData[sheetName];
        if (!rows || rows.length === 0) {
            $('#previewTable').html('<p class="text-muted">' + MSG.no_data_sheet_code + '</p>');
            return;
        }
        var headers = Object.keys(rows[0]);
        var html = '<div class="table-responsive"><table class="table table-bordered table-striped table-sm"><thead><tr>';
        headers.forEach(function(h) { html += '<th>' + h + '</th>'; });
        html += '</tr></thead><tbody>';
        rows.forEach(function(row, rIdx) {
            html += '<tr>';
            headers.forEach(function(h) {
                var isEditable = rIdx !== 0;
                html += '<td' + (isEditable ? ' contenteditable="true"' : '') + ' data-row="' + rIdx + '" data-col="' + h + '"' + (!isEditable ? ' style="background-color:#e9ecef;"' : '') + '>' + (row[h] !== undefined ? row[h] : '') + '</td>';
            });
            html += '</tr>';
        });
        html += '</tbody></table></div>';
        $('#previewTable').html(html);

        $('#previewTable').off('blur', 'td[contenteditable]').on('blur', 'td[contenteditable]', function() {
            var rIdx = $(this).data('row');
            var col = $(this).data('col');
            allSheetsData[activeSheetName][rIdx][col] = $(this).text().trim();
        });
    }

    function calculateActualLevel(status, level, height) {
        var actualLevel = 0;
        if (status == 'Empty') {
            actualLevel = parseFloat(height) - parseFloat(level);
        }else{
            actualLevel = parseFloat(level);
        }

        return actualLevel;
    }

    // Levels are saved and calculated in mm (bitumen) or m (LFO / diesel); the unit is display only
    function convertLevel(value, from, to) {
        if (value === null || value === undefined || value === '' || from === to) {
            return value;
        }
        if (!parseFloat(value)) {
            return '0.00';
        }
        var mm = { mm: 1, cm: 10, m: 1000 };
        return String(parseFloat((parseFloat(value) * mm[from] / mm[to]).toFixed(6)));
    }

    function formatLevel(level, from, to) {
        return parseFloat(convertLevel(level, from, to)).toFixed(to === 'm' ? 3 : 2);
    }

    function setLevelUnit(id, unit) {
        $('#' + id).val(unit).attr('data-unit', unit);
        $('#' + id + 'Text').text(unit);
    }

    function calculateBitumenWeight(plantId, batchDrum, level, temp, assetId, callback){
        $.post('php/calculateBitumen.php', {
            plantId: plantId,
            batchDrum: batchDrum,
            level: level,
            temp: temp,
            assetId: assetId
        }, function(data)
        {
            var obj = JSON.parse(data);
            if(obj.status === 'success'){
                callback(parseFloat(obj.message.observedMT));
            }
            else if(obj.status === 'failed'){
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
                callback(0);
            }
            else{
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
                callback(0);
            }
        });
    }

    function calculateLiquid(rawMatCode, diameter, length, height, plantId, batchDrum, callback){
        $.post('php/calculateLiquid.php', {
            rawMatCode: rawMatCode,
            diameter: diameter,
            length: length,
            height: height,
            plantId: plantId,
            batchDrum: batchDrum
        }, function(data)
        {
            var obj = JSON.parse(data);
            if(obj.status === 'success'){
                var calculationData = {
                    'volume': parseFloat(obj.message.volumeLitres),
                    'volumeKg': parseFloat(obj.message.volumeKg),
                    'volumeMt': parseFloat(obj.message.volumeMt)
                }
                callback(calculationData);
            }
            else if(obj.status === 'failed'){
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
                callback(0);
            }
            else{
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
                callback(0);
            }
        });
    }

    function getPrevStockTake(plantId, batchDrum, declarationDate, callback){
        if (declarationDate && plantId && batchDrum){
            // load previous diesel reading
            $('#spinnerLoading').show();
            $.post('php/getPreviousStockTake.php', {declarationDate: declarationDate, plantId: plantId, batchDrum: batchDrum}, function(data)
            {
                var obj = JSON.parse(data);
                if(obj.status === 'success'){
                    $('#addModal').find('#previousLfoReading').val(obj.message.previous_lfo || '0.00');
                    $('#addModal').find('#previousDieselReading').val(obj.message.previous_diesel || '0.00');
                    if (typeof callback === 'function') callback();
                }
                else if(obj.status === 'failed'){
                    $('#spinnerLoading').hide();
                    $("#failBtn").attr('data-toast-text', obj.message );
                    $("#failBtn").click();
                }
                else{
                    $('#spinnerLoading').hide();
                    $("#failBtn").attr('data-toast-text', obj.message );
                    $("#failBtn").click();
                }
                $('#spinnerLoading').hide();
            });
        }
    }

    function getPo(plantCode, batchDrum, declarationDate){
        if (declarationDate && plantCode && batchDrum){
            // load previous diesel reading
            $('#spinnerLoading').show();
            $.post('php/getPurchaseOrder.php', {type: 'StockTake', declarationDate: declarationDate, userID: plantCode, batchDrum: batchDrum}, function(data)
            {
                var obj = JSON.parse(data);
                if(obj.status === 'success'){
                    $('#addModal').find('#bitumenIncoming').val(obj.message.bitumenIncoming || 0);
                    $('#addModal').find('#dieselIncoming').val(obj.message.dieselIncoming || 0);
                    $('#addModal').find('#lfoIncoming').val(obj.message.lfoIncoming || 0);
                }
                else if(obj.status === 'failed'){
                    $('#spinnerLoading').hide();
                    $("#failBtn").attr('data-toast-text', obj.message );
                    $("#failBtn").click();
                }
                else{
                    $('#spinnerLoading').hide();
                    $("#failBtn").attr('data-toast-text', obj.message );
                    $("#failBtn").click();
                }
                $('#spinnerLoading').hide();
            });
        }
    }

    // Rebuild level options; keep a saved value even if no longer in setup
    function fillLevelSelect($sel, value){
        if (value === null || value === undefined || value === '' || !parseFloat(value)) {
            value = '0.00';
        }
        else {
            value = String(value);
        }

        // Option value stays in mm, only the text follows the unit
        var unit = $('#bitumenLevelUnit').val();

        $sel.empty().append($('<option>').val('0.00').text('0.00'));
        var found = (value === '0.00');

        bitumenLevels.forEach(function(level){
            // 0.00 already on top
            if (!parseFloat(level)) {
                return;
            }

            if (parseFloat(level) === parseFloat(value)) {
                value = level;
                found = true;
            }

            $sel.append($('<option>').val(level).text(convertLevel(level, 'mm', unit)));
        });

        if (!found) {
            $sel.append($('<option>').val(value).text(convertLevel(value, 'mm', unit)));
        }

        if (!$sel.hasClass('select2-hidden-accessible')) {
            $sel.select2({ dropdownParent: $('#bitumenTable'), width: '100%' });
        }
        $sel.val(value).trigger('change.select2');

        // Same custom styling as the other Select2 elements in addModal
        $sel.next('.select2-container').find('.select2-selection--single').css({
            'padding-top': '4px',
            'padding-bottom': '4px',
            'height': 'auto'
        });
        $sel.next('.select2-container').find('.select2-selection__arrow').css({
            'padding-top': '33px',
            'height': 'auto'
        });
    }

    function loadBitumenLevels(plantId, batchDrum){
        $.post('php/getCalculations.php', {plantId: plantId, batchDrum: batchDrum, type: 'BITULEVEL'}, function(data)
        {
            var obj = JSON.parse(data);
            if(obj.status === 'success'){
                bitumenLevels = (obj.message.values || [])
                    .map(function(v){ return v.level; })
                    .filter(function(l){ return l !== null && l !== ''; })
                    .sort(function(a, b){ return parseFloat(a) - parseFloat(b); });
            }else{
                bitumenLevels = [];
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
            }

            $('#bitumenTable').find('select[id^="level"]').each(function(){
                fillLevelSelect($(this), $(this).val());
            });
        });
    }

    function loadAssets(plant, batchDrum){
        $('#spinnerLoading').show();
        $.post('php/getPlantAssets.php', {plantId: plant, batchDrum: batchDrum}, function(data)
        {
            var obj = JSON.parse(data);
            if(obj.status === 'success'){
                if (obj.message.length > 0){
                    // Reset Bitumen Table
                    $('#bitumenTable').html('');
                    bitumenCount = 0;

                    // Reset LFO Table
                    $('#lfoTable').html('');
                    lfoCount = 0;
                    
                    // Reset Diesel Table
                    $('#dieselTable').html('');
                    dieselCount = 0;
                    
                    // Reset PG76 Table
                    $('#pg76Table').html('');
                    pg76Count = 0;
                    
                    obj.message.forEach(function(asset) {
                        if(asset.type == 'Bitumen') {
                            $('.add-bitumen').trigger('click', [asset]);
                        }else if(asset.type == 'LFO') {
                            $('.add-lfo').trigger('click', [asset]);
                        }else if (asset.type == 'Diesel') {
                            $('.add-diesel').trigger('click', [asset]);
                        }else if (asset.type == 'PG 76') {
                            $('.add-pg-76').trigger('click', [asset]);
                        }
                    });
                    applyLfoIncoming();
                }else{
                    // Reset Bitumen Table
                    $('#bitumenTable').html('');
                    bitumenCount = 0;

                    // Reset LFO Table
                    $('#lfoTable').html('');
                    lfoCount = 0;

                    // Reset Diesel Table
                    $('#dieselTable').html('');
                    dieselCount = 0;

                    // Reset PG76 Table
                    $('#pg76Table').html('');
                    pg76Count = 0;
                }
                
                $('#spinnerLoading').hide();
            }
            else if(obj.status === 'failed'){
                $('#spinnerLoading').hide();
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
            }
            else{
                $('#spinnerLoading').hide();
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
            }
        });
    }

    // Fill each LFO row's incoming from its supplier's purchases; a supplier's total goes to its first tank only
    function applyLfoIncoming(){
        var usedCodes = {};
        var $selects = $('#lfoTable').find('select[id^="lfoSupplier"]');

        $selects.each(function(){
            var code = $(this).find('option:selected').data('code') || '';
            var volume = 0;

            if (code && !usedCodes[code] && lfoIncomingBySupplier[code]) {
                volume = parseFloat(lfoIncomingBySupplier[code]) || 0;
            }
            if (code) {
                usedCodes[code] = true;
            }

            $(this).closest('.details').find('input[id^="lfoIncomingVolume"]').val(volume.toFixed(0));
        });

        // Refresh header total and usage
        $('#lfoTable').find('input[id^="lfoIncomingVolume"]').first().trigger('change');
    }

    function getIncoming(plantCode, batchDrum, declarationDate, callback){
        if (declarationDate && plantCode && batchDrum){
            // load previous diesel reading
            $('#spinnerLoading').show();
            $.post('php/getWeight.php', {format: 'STOCKTAKE', declarationDate: declarationDate, userID: plantCode, batchDrum: batchDrum}, function(data)
            {
                var obj = JSON.parse(data);
                if(obj.status === 'success'){
                    var bitumenIncomingTooltipText = MSG.total_incoming_weight_code + ': ' + parseFloat(obj.message.bitumenIncoming || 0).toFixed(2) + ' MT (' + MSG.pulled_from_purchase_code + ')';
                    var lfoIncomingTooltipText = MSG.total_incoming_weight_code + ': ' + parseFloat(obj.message.lfoIncoming || 0).toFixed(0) + ' L (' + MSG.pulled_from_purchase_code + ')';
                    var dieselIncomingTooltipText = MSG.total_incoming_weight_code + ': ' + parseFloat(obj.message.dieselIncoming || 0).toFixed(0) + ' L (' + MSG.pulled_from_purchase_code + ')';
                    
                    $('#bitumenIncomingTooltip').tooltip('dispose').attr('title', bitumenIncomingTooltipText).tooltip();
                    $('#lfoIncomingTooltip').tooltip('dispose').attr('title', lfoIncomingTooltipText).tooltip();
                    $('#dieselIncomingTooltip').tooltip('dispose').attr('title', dieselIncomingTooltipText).tooltip();

                    // $('#addModal').find('#bitumenIncoming').val(parseFloat(obj.message.bitumenIncoming || 0).toFixed(2));
                    // $('#addModal').find('#dieselIncoming').val(parseFloat(obj.message.dieselIncoming || 0).toFixed(2));
                    // $('#addModal').find('#lfoIncoming').val(parseFloat(obj.message.lfoIncoming || 0).toFixed(2));
                    lfoIncomingBySupplier = obj.message.lfoIncomingBySupplier || {};
                    if (typeof callback === 'function') callback();
                }
                else if(obj.status === 'failed'){
                    $('#spinnerLoading').hide();
                    $("#failBtn").attr('data-toast-text', obj.message );
                    $("#failBtn").click();
                }
                else{
                    $('#spinnerLoading').hide();
                    $("#failBtn").attr('data-toast-text', obj.message );
                    $("#failBtn").click();
                }
                $('#spinnerLoading').hide();
            });
        }
    }

    function edit(id){
        $('#spinnerLoading').show();
        $.post('php/getBitumen.php', {userID: id}, function(data)
        {
            var obj = JSON.parse(data);
            if(obj.status === 'success'){
                $('#addModal').find('#bitumenId').val(obj.message.id);
                $('#addModal').find('#plant').val(obj.message.plant_id).select2('destroy').select2();
                $('#addModal').find('#plantCode').val(obj.message.plant_code);
                $('#addModal').find('#batchDrum').val(obj.message.batch_drum).select2('destroy').select2();
                $('#addModal').find('#remarks').val(obj.message.remarks || '');
                $('#addModal').find('#stockTakeNo').val(obj.message.stock_take_no || '');
                $('#addModal').find('#productionQty').val(obj.message.production_qty || '');
                var declarationDt = new Date(obj.message.declaration_datetime);
                // Date only: with the time, a record from today is past maxDate (today 00:00) and flatpickr clears it
                $('#declarationDate')[0]._flatpickr.setDate(new Date(declarationDt.getFullYear(), declarationDt.getMonth(), declarationDt.getDate()));
                $('#declarationTime')[0]._flatpickr.setDate(declarationDt);
                $('#addModal').find('#datetime').val(formatDate4(declarationDt));

                if (obj.message.plant_code) {
                    // Tooltips only: Edit shows saved values, recalculation happens on Refresh
                    getIncoming(obj.message.plant_code, obj.message.batch_drum, formatDate4(new Date(obj.message.declaration_datetime)));
                }

                setLevelUnit('bitumenLevelUnit', obj.message.bitumenLevelUnit);
                setLevelUnit('lfoLevelUnit', obj.message.lfoLevelUnit);
                setLevelUnit('dieselLevelUnit', obj.message.dieselLevelUnit);

                // Bitumen Table Processing
                $('#bitumenTable').html('');
                bitumenCount = 0;
                if (obj.message.sixtysevn.length > 0){
                    for(var i = 0; i < obj.message.sixtysevn.length; i++){
                        var item = obj.message.sixtysevn[i]; 
                        var $addContents = $("#bitumenDetail").clone();
                        $("#bitumenTable").append($addContents.html());

                        $("#bitumenTable").find('.details:last').attr("id", "detail" + bitumenCount);
                        $("#bitumenTable").find('.details:last').attr("data-index", bitumenCount);
                        $("#bitumenTable").find('#remove:last').attr("id", "remove" + bitumenCount);

                        $("#bitumenTable").find('#no:last').attr('name', 'no['+bitumenCount+']').attr("id", "no" + bitumenCount).css("text-align", "center").val(bitumenCount + 1);
                        $("#bitumenTable").find('#name:last').attr('name', 'name['+bitumenCount+']').attr("id", "name" + bitumenCount).css("text-align", "center").val(item.name || '');
                        $("#bitumenTable").find('#bitumenStatus:last').attr('name', 'bitumenStatus['+bitumenCount+']').attr("id", "bitumenStatus" + bitumenCount).val(item.bitumenStatus || '');
                        $("#bitumenTable").find('#temp:last').attr('name', 'temp['+bitumenCount+']').attr("id", "temp" + bitumenCount).css("text-align", "center").val(item.temperature);
                        fillLevelSelect($("#bitumenTable").find('#level:last').attr('name', 'level['+bitumenCount+']').attr("id", "level" + bitumenCount).css("text-align", "center"), item.level);
                        $("#bitumenTable").find('#actualLevel:last').attr('name', 'actualLevel['+bitumenCount+']').attr("id", "actualLevel" + bitumenCount).css("text-align", "center").val(convertLevel(item.actualLevel || '0.00', 'mm', $('#bitumenLevelUnit').val()));
                        $("#bitumenTable").find('#sixtyseventy:last').attr('name', 'sixtyseventy['+bitumenCount+']').attr("id", "sixtyseventy" + bitumenCount).css("text-align", "center").val(item.sixtyseventy);

                        // Hidden fields
                        $("#bitumenTable").find('#assetId:last').attr('name', 'assetId['+bitumenCount+']').attr("id", "assetId" + bitumenCount).val(item.assetId || '');
                        $("#bitumenTable").find('#bitumenLength:last').attr('name', 'bitumenLength['+bitumenCount+']').attr("id", "bitumenLength" + bitumenCount).val(item.assetLength || '');
                        $("#bitumenTable").find('#bitumenHeight:last').attr('name', 'bitumenHeight['+bitumenCount+']').attr("id", "bitumenHeight" + bitumenCount).val(item.assetHeight || '');
                        $("#bitumenTable").find('#bitumenDiameter:last').attr('name', 'bitumenDiameter['+bitumenCount+']').attr("id", "bitumenDiameter" + bitumenCount).val(item.assetDiameter || '');

                        bitumenCount++;
                    }
                }
                loadBitumenLevels(obj.message.plant_id, obj.message.batch_drum);
                $('#addModal').find('#bitumenIncoming').val(obj.message.bitumenIncoming);
                $('#addModal').find('#totalSixtySeventy').val(obj.message.totalSixtySeventy);
                // $('#addModal').find('#totalTemp').val(obj.message.totalTemp);
                // $('#addModal').find('#totalLevel').val(obj.message.totalLevel);

                // LFO Table Processing
                $('#lfoTable').html('');
                lfoCount = 0;
                if (obj.message.lfo.length > 0){
                    for(var i = 0; i < obj.message.lfo.length; i++){
                        var item = obj.message.lfo[i]; 
                        var $addContents = $("#lfoDetail").clone();
                        $("#lfoTable").append($addContents.html());

                        $("#lfoTable").find('.details:last').attr("id", "detail" + lfoCount);
                        $("#lfoTable").find('.details:last').attr("data-index", lfoCount);
                        $("#lfoTable").find('#remove:last').attr("id", "remove" + lfoCount);

                        $("#lfoTable").find('#lfoNo:last').attr('name', 'lfoNo['+lfoCount+']').attr("id", "lfoNo" + lfoCount).css("text-align", "center").val(lfoCount + 1);
                        $("#lfoTable").find('#lfoSupplier:last').attr('name', 'lfoSupplier['+lfoCount+']').attr("id", "lfoSupplier" + lfoCount).css("text-align", "center").val(item.lfoSupplier);
                        $("#lfoTable").find('#lfoName:last').attr('name', 'lfoName['+lfoCount+']').attr("id", "lfoName" + lfoCount).css("text-align", "center").val(item.lfoName);
                        $("#lfoTable").find('#lfoStatus:last').attr('name', 'lfoStatus['+lfoCount+']').attr("id", "lfoStatus" + lfoCount).val(item.lfoStatus);
                        $("#lfoTable").find('#lfoIncomingVolume:last').attr('name', 'lfoIncomingVolume['+lfoCount+']').attr("id", "lfoIncomingVolume" + lfoCount).val(item.lfoIncomingVolume);
                        $("#lfoTable").find('#lfoLevel:last').attr('name', 'lfoLevel['+lfoCount+']').attr("id", "lfoLevel" + lfoCount).css("text-align", "center").val(convertLevel(item.lfoLevel, 'm', $('#lfoLevelUnit').val()));
                        $("#lfoTable").find('#lfoActualLevel:last').attr('name', 'lfoActualLevel['+lfoCount+']').attr("id", "lfoActualLevel" + lfoCount).css("text-align", "center").val(convertLevel(item.lfoActualLevel, 'm', $('#lfoLevelUnit').val()));
                        $("#lfoTable").find('#lfoVolume:last').attr('name', 'lfoVolume['+lfoCount+']').attr("id", "lfoVolume" + lfoCount).css("text-align", "center").val(item.lfoVolume);
                        $("#lfoTable").find('#lfoWeight:last').attr('name', 'lfoWeight['+lfoCount+']').attr("id", "lfoWeight" + lfoCount).css("text-align", "center").val(item.lfoWeight);

                        $("#lfoTable").find('#lfoAssetId:last').attr('name', 'lfoAssetId['+lfoCount+']').attr("id", "lfoAssetId" + lfoCount).val(item.lfoAssetId || '');
                        $("#lfoTable").find('#lfoLength:last').attr('name', 'lfoLength['+lfoCount+']').attr("id", "lfoLength" + lfoCount).val(item.lfoLength || '');
                        $("#lfoTable").find('#lfoHeight:last').attr('name', 'lfoHeight['+lfoCount+']').attr("id", "lfoHeight" + lfoCount).val(item.lfoHeight || '');
                        $("#lfoTable").find('#lfoDiameter:last').attr('name', 'lfoDiameter['+lfoCount+']').attr("id", "lfoDiameter" + lfoCount).val(item.lfoDiameter || '');

                        lfoCount++;
                    }
                }

                $('#addModal').find('#previousLfoReading').val(obj.message.previousLfoReading);
                $('#addModal').find('#lfoIncoming').val(obj.message.lfoIncoming);
                $('#addModal').find('#lfoLastMeterReading').val(obj.message.lfoLastMeterReading);
                $('#addModal').find('#totalLfoLitre').val(obj.message.totalLfoLitre);
                $('#addModal').find('#totalLfo').val(obj.message.totalLfo);
                $('#addModal').find('#totalLfoMTDisplay').text(obj.message.totalLfo);
                $('#addModal').find('#totalLfoUsage').val(obj.message.totalLfoUsage);

                // Diesel Table Processing
                // $('#addModal').find('#dieselSupplierTransport').val(obj.message.dieselSupplierTransport);
                // $('#addModal').find('#dieselSupplierHotoil').val(obj.message.dieselSupplierHotoil);
                // $('#addModal').find('#dieselSupplierBurner').val(obj.message.dieselSupplierBurner);
                // $('#addModal').find('#dieselWeightTransport').val(obj.message.dieselWeightTransport);
                // $('#addModal').find('#dieselWeightHotoil').val(obj.message.dieselWeightHotoil);
                // $('#addModal').find('#dieselWeightBurner').val(obj.message.dieselWeightBurner);

                $('#dieselTable').html('');
                dieselCount = 0;
                if (obj.message.diesel.length > 0){
                    for(var i = 0; i < obj.message.diesel.length; i++){
                        var item = obj.message.diesel[i]; 
                        var $addContents = $("#dieselDetail").clone();
                        $("#dieselTable").append($addContents.html());

                        $("#dieselTable").find('.details:last').attr("id", "detail" + dieselCount);
                        $("#dieselTable").find('.details:last').attr("data-index", dieselCount);
                        $("#dieselTable").find('#remove:last').attr("id", "remove" + dieselCount);

                        $("#dieselTable").find('#dieselNo:last').attr('name', 'dieselNo['+dieselCount+']').attr("id", "dieselNo" + dieselCount).css("text-align", "center").val(dieselCount + 1);
                        $("#dieselTable").find('#dieselName:last').attr('name', 'dieselName['+dieselCount+']').attr("id", "dieselName" + dieselCount).css("text-align", "center").val(item.dieselName);
                        $("#dieselTable").find('#dieselStatus:last').attr('name', 'dieselStatus['+dieselCount+']').attr("id", "dieselStatus" + dieselCount).val(item.dieselStatus);
                        $("#dieselTable").find('#dieselIncomingVolume:last').attr('name', 'dieselIncomingVolume['+dieselCount+']').attr("id", "dieselIncomingVolume" + dieselCount).val(item.dieselIncomingVolume);
                        $("#dieselTable").find('#dieselLevel:last').attr('name', 'dieselLevel['+dieselCount+']').attr("id", "dieselLevel" + dieselCount).css("text-align", "center").val(convertLevel(item.dieselLevel, 'm', $('#dieselLevelUnit').val()));
                        $("#dieselTable").find('#dieselActualLevel:last').attr('name', 'dieselActualLevel['+dieselCount+']').attr("id", "dieselActualLevel" + dieselCount).css("text-align", "center").val(convertLevel(item.dieselActualLevel, 'm', $('#dieselLevelUnit').val()));
                        $("#dieselTable").find('#dieselVolume:last').attr('name', 'dieselVolume['+dieselCount+']').attr("id", "dieselVolume" + dieselCount).css("text-align", "center").val(item.dieselVolume);
                        $("#dieselTable").find('#dieselWeight:last').attr('name', 'dieselWeight['+dieselCount+']').attr("id", "dieselWeight" + dieselCount).css("text-align", "center").val(item.dieselWeight);
                        // $("#dieselTable").find('#dieselSupplier:last').attr('name', 'dieselSupplier['+dieselCount+']').attr("id", "dieselSupplier" + dieselCount).css("text-align", "center").val(item.dieselSupplier).trigger('change');
                        // $("#dieselTable").find('#dieselUsage:last').attr('name', 'dieselUsage['+dieselCount+']').attr("id", "dieselUsage" + dieselCount).css("text-align", "center").val(item.dieselUsage).trigger('change');

                        // Hidden fields
                        $("#dieselTable").find('#dieselAssetId:last').attr('name', 'dieselAssetId['+dieselCount+']').attr("id", "dieselAssetId" + dieselCount).val(item.dieselAssetId || '');
                        $("#dieselTable").find('#dieselLength:last').attr('name', 'dieselLength['+dieselCount+']').attr("id", "dieselLength" + dieselCount).val(item.dieselLength || '');
                        $("#dieselTable").find('#dieselHeight:last').attr('name', 'dieselHeight['+dieselCount+']').attr("id", "dieselHeight" + dieselCount).val(item.dieselHeight || '');
                        $("#dieselTable").find('#dieselDiameter:last').attr('name', 'dieselDiameter['+dieselCount+']').attr("id", "dieselDiameter" + dieselCount).val(item.dieselDiameter || '');


                        // Initialize all Select2 elements in the modal
                        $('#addModal select.select2').select2({
                            allowClear: true,
                            placeholder: MSG.please_select_code,
                            dropdownParent: $('#addModal') // Ensures dropdown is not cut off
                        });

                        // Apply custom styling to Select2 elements in addModal
                        $('#addModal .select2-container .select2-selection--single').css({
                            'padding-top': '4px',
                            'padding-bottom': '4px',
                            'height': 'auto'
                        });

                        $('#addModal .select2-container .select2-selection__arrow').css({
                            'padding-top': '33px',
                            'height': 'auto'
                        });

                        dieselCount++;
                    }
                }
                $('#addModal').find('#dieselIncoming').val(obj.message.dieselIncoming);
                $('#addModal').find('#previousDieselReading').val(obj.message.previousDieselReading);
                $('#addModal').find('#dieselLastMeterReading').val(obj.message.dieselLastMeterReading);
                $('#addModal').find('#totalDiesel').val(obj.message.totalDiesel);
                $('#addModal').find('#totalDieselUsage').val(obj.message.totalDieselUsage);

                // Other Diesel Table Processing
                $('#otherDieselTable').html('');
                otherDieselCount = 0;
                if (obj.message.other_diesel.length > 0){
                    for(var i = 0; i < obj.message.other_diesel.length; i++){
                        var item = obj.message.other_diesel[i]; 
                        var $addContents = $("#otherDieselDetail").clone();
                        $("#otherDieselTable").append($addContents.html());

                        $("#otherDieselTable").find('.details:last').attr("id", "detail" + otherDieselCount);
                        $("#otherDieselTable").find('.details:last').attr("data-index", otherDieselCount);
                        $("#otherDieselTable").find('#remove:last').attr("id", "remove" + otherDieselCount);

                        $("#otherDieselTable").find('#otherDieselNo:last').attr('name', 'otherDieselNo['+otherDieselCount+']').attr("id", "otherDieselNo" + otherDieselCount).css("text-align", "center").val(otherDieselCount + 1);
                        $("#otherDieselTable").find('#otherDieselType:last').attr('name', 'otherDieselType['+otherDieselCount+']').attr("id", "otherDieselType" + otherDieselCount).val(item.otherDieselType);
                        $("#otherDieselTable").find('#otherDieselVehicleNo:last').attr('name', 'otherDieselVehicleNo['+otherDieselCount+']').attr("id", "otherDieselVehicleNo" + otherDieselCount).css("text-align", "center").val(item.otherDieselVehicleNo);
                        $("#otherDieselTable").find('#otherDieselFirstReading:last').attr('name', 'otherDieselFirstReading['+otherDieselCount+']').attr("id", "otherDieselFirstReading" + otherDieselCount).css("text-align", "center").val(item.otherDieselFirstReading);
                        $("#otherDieselTable").find('#otherDieselSecondReading:last').attr('name', 'otherDieselSecondReading['+otherDieselCount+']').attr("id", "otherDieselSecondReading" + otherDieselCount).css("text-align", "center").val(item.otherDieselSecondReading);
                        $("#otherDieselTable").find('#otherDieselUsage:last').attr('name', 'otherDieselUsage['+otherDieselCount+']').attr("id", "otherDieselUsage" + otherDieselCount).css("text-align", "center").val(item.otherDieselUsage);

                        otherDieselCount++;
                    }
                }

                $('#addModal').find('#otherDieselBurnerUsage').val(obj.message.otherDieselBurnerUsage);
                $('#addModal').find('#otherDieselTotalTransportUsage').val(obj.message.otherDieselTotalTransportUsage);
                $('#addModal').find('#totalDieselProduction').val(obj.message.totalDieselProduction);

                // Hotoil Table Processing
                $('#hotoilTable').html('');
                hotoilCount = 0;
                if (obj.message.hotoil.length > 0){
                    for(var i = 0; i < obj.message.hotoil.length; i++){
                        var item = obj.message.hotoil[i]; 
                        var $addContents = $("#hotoilDetail").clone();
                        $("#hotoilTable").append($addContents.html());

                        $("#hotoilTable").find('.details:last').attr("id", "detail" + hotoilCount);
                        $("#hotoilTable").find('.details:last').attr("data-index", hotoilCount);
                        $("#hotoilTable").find('#remove:last').attr("id", "remove" + hotoilCount);

                        $("#hotoilTable").find('#hotoilNo:last').attr('name', 'hotoilNo['+hotoilCount+']').attr("id", "hotoilNo" + hotoilCount).css("text-align", "center").val(hotoilCount + 1);
                        $("#hotoilTable").find('#hotoilWeight:last').attr('name', 'hotoilWeight['+hotoilCount+']').attr("id", "hotoilWeight" + hotoilCount).css("text-align", "center").val(item.hotoilWeight);

                        hotoilCount++;
                    }
                }
                $('#addModal').find('#totalHotoil').val(obj.message.totalHotoil);

                // PG79 Table Processing
                $('#pg76Table').html('');
                pg76Count = 0;
                if (obj.message.pg76.length > 0){ 
                    for(var i = 0; i < obj.message.pg76.length; i++){
                        var item = obj.message.pg76[i];
                        var $addContents = $("#pg76Detail").clone();
                        $("#pg76Table").append($addContents.html());

                        $("#pg76Table").find('.details:last').attr("id", "detail" + pg76Count);
                        $("#pg76Table").find('.details:last').attr("data-index", pg76Count);
                        $("#pg76Table").find('#remove:last').attr("id", "remove" + pg76Count);

                        $("#pg76Table").find('#pg76No:last').attr('name', 'pg76No['+pg76Count+']').attr("id", "pg76No" + pg76Count).css("text-align", "center").val(pg76Count + 1);
                        $("#pg76Table").find('#pg76Name:last').attr('name', 'pg76Name['+pg76Count+']').attr("id", "pg76Name" + pg76Count).css("text-align", "center").val(item.pg76Name || '');
                        $("#pg76Table").find('#pg76Incoming:last').attr('name', 'pg76Incoming['+pg76Count+']').attr("id", "pg76Incoming" + pg76Count).css("text-align", "center").val(item.pg76Incoming || '0.00');
                        $("#pg76Table").find('#pg76Status:last').attr('name', 'pg76Status['+pg76Count+']').attr("id", "pg76Status" + pg76Count).val(item.pg76Status || '');
                        $("#pg76Table").find('#pg76Temp:last').attr('name', 'pg76Temp['+pg76Count+']').attr("id", "pg76Temp" + pg76Count).css("text-align", "center").val(item.pg76Temp);
                        $("#pg76Table").find('#pg76Level:last').attr('name', 'pg76Level['+pg76Count+']').attr("id", "pg76Level" + pg76Count).css("text-align", "center").val(item.pg76Level);
                        $("#pg76Table").find('#pg76ActualLevel:last').attr('name', 'pg76ActualLevel['+pg76Count+']').attr("id", "pg76ActualLevel" + pg76Count).css("text-align", "center").val(item.pg76ActualLevel || '0.00');
                        $("#pg76Table").find('#pgSeventySix:last').attr('name', 'pgSeventySix['+pg76Count+']').attr("id", "pgSeventySix" + pg76Count).css("text-align", "center").val(item.pgSeventySix);

                        // Hidden fields
                        $("#pg76Table").find('#pg76AssetId:last').attr('name', 'pg76AssetId['+pg76Count+']').attr("id", "pg76AssetId" + pg76Count).val(item.pg76AssetId || '');
                        $("#pg76Table").find('#pg76Length:last').attr('name', 'pg76Length['+pg76Count+']').attr("id", "pg76Length" + pg76Count).val(item.pg76Length || '');
                        $("#pg76Table").find('#pg76Height:last').attr('name', 'pg76Height['+pg76Count+']').attr("id", "pg76Height" + pg76Count).val(item.pg76Height || '');
                        $("#pg76Table").find('#pg76Diameter:last').attr('name', 'pg76Diameter['+pg76Count+']').attr("id", "pg76Diameter" + pg76Count).val(item.pg76Diameter || '');

                        pg76Count++;
                    }
                }
                $('#addModal').find('#totalPg76').val(obj.message.totalPg76);

                // Fibre Table Processing
                $('#addModal').find('#fibreNameMr6').val(obj.message.fibreNameMr6);
                $('#addModal').find('#fibreTypeMr6').val(obj.message.fibreTypeMr6);
                $('#addModal').find('#fibreBagsMr6').val(obj.message.fibreBagsMr6);
                $('#addModal').find('#fibreQtyMr6').val(obj.message.fibreQtyMr6);
                $('#addModal').find('#fibreNameRpf').val(obj.message.fibreNameRpf);
                $('#addModal').find('#fibreTypeRpf').val(obj.message.fibreTypeRpf);
                $('#addModal').find('#fibreBagsRpf').val(obj.message.fibreBagsRpf);
                $('#addModal').find('#fibreQtyRpf').val(obj.message.fibreQtyRpf);
                $('#addModal').find('#fibreNameNova').val(obj.message.fibreNameNova);
                $('#addModal').find('#fibreTypeNova').val(obj.message.fibreTypeNova);
                $('#addModal').find('#fibreBagsNova').val(obj.message.fibreBagsNova);
                $('#addModal').find('#fibreQtyNova').val(obj.message.fibreQtyNova);
                $('#addModal').find('#fibreNameForta').val(obj.message.fibreNameForta);
                $('#addModal').find('#fibreTypeForta').val(obj.message.fibreTypeForta);
                $('#addModal').find('#fibreBagsForta').val(obj.message.fibreBagsForta);
                $('#addModal').find('#fibreQtyForta').val(obj.message.fibreQtyForta);

                $('#fibreTable').html('');
                fibreCount = 0;
                if (obj.message.fibre.length > 0){ 
                    for(var i = 0; i < obj.message.fibre.length; i++){
                        var item = obj.message.fibre[i];
                        var $addContents = $("#fibreDetail").clone();
                        $("#fibreTable").append($addContents.html());

                        $("#fibreTable").find('.details:last').attr("id", "detail" + fibreCount);
                        $("#fibreTable").find('.details:last').attr("data-index", fibreCount);
                        $("#fibreTable").find('#remove:last').attr("id", "remove" + fibreCount);

                        $("#fibreTable").find('#fibreNo:last').attr('name', 'fibreNo['+fibreCount+']').attr("id", "fibreNo" + fibreCount).css("text-align", "center").val(fibreCount + 1);
                        $("#fibreTable").find('#fibreName:last').attr('name', 'fibreName['+fibreCount+']').attr("id", "fibreName" + fibreCount).css("text-align", "center").val(item.fibreName);
                        $("#fibreTable").find('#fibreType:last').attr('name', 'fibreType['+fibreCount+']').attr("id", "fibreType" + fibreCount).css("text-align", "center").val(item.fibreType);
                        $("#fibreTable").find('#fibreNoOfBags:last').attr('name', 'fibreNoOfBags['+fibreCount+']').attr("id", "fibreNoOfBags" + fibreCount).css("text-align", "center").val(item.fibreBags);
                        $("#fibreTable").find('#fibreQty:last').attr('name', 'fibreQty['+fibreCount+']').attr("id", "fibreQty" + fibreCount).css("text-align", "center").val(item.fibreQty);

                        fibreCount++;
                    }
                }
                addDefaultFibres();

                // Remaining Fields Processing
                $('#addModal').find('#40mm').val(obj.message.fortymm);
                $('#addModal').find('#28mm').val(obj.message.twentyeightmm);
                $('#addModal').find('#20mm').val(obj.message.twentyMM);
                $('#addModal').find('#14mm').val(obj.message.fourteenMM);
                $('#addModal').find('#10mm').val(obj.message.tenMM);
                $('#addModal').find('#QD').val(obj.message.QD);
                $('#addModal').find('#rs1k').val(obj.message.rs1k);
                $('#addModal').find('#k140').val(obj.message.k140);
                $('#addModal').find('#ss1k').val(obj.message.ss1k);
                $('#addModal').find('#others').val(obj.message.others);
                $('#addModal').find('#transport').val(obj.message.transport);
                $('#addModal').find('#burner').val(obj.message.burner);
                $('#addModal').find('#opcDo').val(obj.message.opcDo);
                $('#addModal').find('#opcIncoming').val(obj.message.opcIncoming);
                $('#addModal').find('#opcQty').val(obj.message.opcQty);
                $('#addModal').find('#limeDo').val(obj.message.limeDo);
                $('#addModal').find('#limeIncoming').val(obj.message.limeIncoming);
                $('#addModal').find('#limeQty').val(obj.message.limeQty);

                // Initialize all Select2 elements in the modal
                $('#addModal select.select2').select2({
                    allowClear: true,
                    placeholder: MSG.please_select_code,
                    dropdownParent: $('#addModal') // Ensures dropdown is not cut off
                });

                // Apply custom styling to Select2 elements in addModal
                $('#addModal .select2-container .select2-selection--single').css({
                    'padding-top': '4px',
                    'padding-bottom': '4px',
                    'height': 'auto'
                });

                $('#addModal .select2-container .select2-selection__arrow').css({
                    'padding-top': '33px',
                    'height': 'auto'
                });

                $('#addModal').modal('show');
            
                $('#siteForm').validate({
                    errorElement: 'span',
                    errorPlacement: function (error, element) {
                        error.addClass('invalid-feedback');
                        element.closest('.form-group').append(error);
                    },
                    highlight: function (element, errorClass, validClass) {
                        $(element).addClass('is-invalid');
                    },
                    unhighlight: function (element, errorClass, validClass) {
                        $(element).removeClass('is-invalid');
                    }
                });
            }
            else if(obj.status === 'failed'){
                $('#spinnerLoading').hide();
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
            }
            else{
                $('#spinnerLoading').hide();
                $("#failBtn").attr('data-toast-text', obj.message );
                $("#failBtn").click();
            }
            $('#spinnerLoading').hide();
        });
    }

    function deactivate(id){
        $('#cancelModal').find('#cancelId').val(id);
        $('#cancelModal').find('#cancelReason').val('').removeClass('is-invalid');
        $('#cancelModal').modal('show');
    }

    function printDeclaration(id) {
        $('#printModal').data('id', id).modal('show');
    }

    // Older records hold these products as hand-typed rows, so match on name before adding
    function addDefaultFibres() {
        var normalise = name => name.replace(/\s+/g, '').toUpperCase();

        ['VE Additive', 'RW Plus', 'Asphalt +', 'Evotherm'].forEach(function (name) {
            var $row = $('#fibreTable .details').filter(function () {
                return normalise($(this).find('input[name^="fibreName"]').val()) === normalise(name);
            }).first();

            if (!$row.length) {
                $('#addFibre').trigger('click');
                $row = $('#fibreTable .details:last');
            }
            $row.find('input[name^="fibreName"]').val(name).prop('readonly', true);
            $row.find('button').remove();
            // Saved zeros come back as "0.00"; show 0 like the rows above
            $row.find('input[type="number"]').filter((i, el) => Number(el.value) === 0).val(0);
        });
    }
    </script>
</body>
</html>