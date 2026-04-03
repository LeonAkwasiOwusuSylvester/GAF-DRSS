<?php
session_start();
include 'config/db_connect.php';

/**
 * SEQUENTIAL FLOW STEP 6: summary_form.php
 * Final Internal Review before generating the Appointment Slip.
 */

// SECURITY GATE
if (!isset($_SESSION['applicant_authenticated']) || $_SESSION['application_status'] !== 'Qualified' || !isset($_SESSION['screening_center'])) {
    header("Location: index.php");
    exit();
}

/**
 * CONSISTENT REFERENCE NUMBER
 */
if (!isset($_SESSION['final_ref_no'])) {
    $branch_initial = strtoupper(substr($_SESSION['branch_choice'] ?? 'X', 0, 1));
    $random_id = str_pad(rand(1, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['final_ref_no'] = "GAF-" . $branch_initial . "-" . $random_id;
}

$ref_no = $_SESSION['final_ref_no'];
$full_name = strtoupper($_SESSION['first_name'] . " " . $_SESSION['last_name']);

/* ============================
   QR CODE DATA
   ============================ */
$qr_data = "ID: $ref_no | NAME: $full_name | STATUS: QUALIFIED | CTR: " . $_SESSION['screening_center'];
$qr_api  = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($qr_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Application Summary Report | <?php echo $ref_no; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --gaf-olive: #3d4621;
            --gaf-gold: #d4af37;
        }

        body {
            background: #e9ecef;
            font-family: 'Times New Roman', Times, serif; 
            font-size: 13px;
            color: #000;
            -webkit-print-color-adjust: exact; /* Forces background colors to print */
            print-color-adjust: exact;
        }

        /* A4 Paper Styling with Official Borders */
        .printable-area {
            background: white;
            width: 210mm;
            min-height: 297mm;
            margin: 30px auto;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            position: relative;
            outline: 2px solid #000;
            outline-offset: -15px;
            border: 8px solid white; /* Creates the double border effect */
            overflow: hidden;
        }

        /* WATERMARK */
        .gaf-seal {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 500px;
            opacity: 0.05; 
            z-index: 0;
            pointer-events: none;
        }

        /* HEADER BOX */
        .header-box {
            border-bottom: 4px double var(--gaf-olive);
            margin-bottom: 25px;
            padding-bottom: 15px;
            position: relative;
            z-index: 1;
            text-align: center;
        }
        .gaf-logo-top { width: 85px; margin-bottom: 10px; }
        .header-box h2 { font-family: Arial, sans-serif; letter-spacing: 2px; color: var(--gaf-olive); }
        .header-box h5 { letter-spacing: 1px; font-weight: bold; }

        /* SECTION HEADERS */
        .section-header { 
            background: var(--gaf-olive);
            color: white;
            font-weight: bold; 
            padding: 6px 12px; 
            margin-top: 25px; 
            margin-bottom: 15px;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
            position: relative;
            z-index: 1;
        }

        /* TOP SUMMARY LAYOUT */
        .top-summary-grid { 
            display: flex; 
            justify-content: space-between; 
            align-items: flex-start; 
            position: relative; 
            z-index: 1;
        }
        
        .passport-box img { 
            width: 130px; 
            height: 150px; 
            object-fit: cover; 
            border: 3px solid #000; 
            padding: 3px;
            display: block;
        }
        
        .qr-box img { 
            width: 120px; 
            height: 120px; 
            border: 2px solid #000; 
            padding: 4px; 
            background: white;
        }

        .summary-details {
            flex-grow: 1; 
            padding: 0 25px; 
        }

        /* DATA LABELS */
        .data-label { 
            font-weight: bold; 
            font-size: 11px;
            color: #444; 
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .data-value { 
            font-weight: bold; 
            color: #000; 
            text-transform: uppercase; 
            font-size: 13px;
            border-bottom: 1px dotted #ccc;
            padding-left: 5px;
        }
        
        .text-green { color: #008000 !important; font-size: 15px; } 
        .text-red { color: #cc0000 !important; font-size: 15px; }

        /* GRID SYSTEM */
        .data-grid { 
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 30px;
            position: relative; 
            z-index: 1; 
        }
        .data-item {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 1px solid #eee;
            padding-bottom: 3px;
        }

        /* DECLARATION */
        .declaration-text { 
            font-size: 13px; 
            text-align: justify; 
            line-height: 1.6; 
            position: relative; 
            z-index: 1;
            padding: 10px;
            background: rgba(212, 175, 55, 0.1); /* Very light gold */
            border-left: 4px solid var(--gaf-gold);
        }

        /* SIGNATURE LINES */
        .signature-section {
            margin-top: 70px;
            display: flex;
            justify-content: space-between;
            position: relative; 
            z-index: 1;
            padding: 0 20px;
        }
        .sig-box {
            width: 35%;
            text-align: center;
        }
        .sig-line {
            border-top: 1px solid #000;
            margin-bottom: 8px;
        }
        .sig-label {
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        @media print {
            @page { size: A4; margin: 0; }
            body { background: white; margin: 0; }
            .no-print { display: none !important; }
            .printable-area { 
                margin: 0; 
                box-shadow: none; 
                width: 100%; 
                max-width: none; 
                outline-offset: -10px; 
                padding: 15mm; 
                border: none;
            }
        }
    </style>
</head>
<body>

<div class="container no-print mt-4 text-center mb-4">
    <button onclick="window.print()" class="btn btn-dark fw-bold px-4 shadow-sm"><i class="fas fa-print me-2"></i> PRINT OFFICIAL REPORT</button>
    <a href="general_application.php" class="btn btn-success fw-bold px-4 ms-3 shadow-sm">FINISH <i class="fas fa-check-circle ms-2"></i></a>
</div>

<div class="printable-area">
    <img src="assets/img/GAFB.jpg" class="gaf-seal" alt="GAF Watermark">

    <div class="header-box">
        <img src="assets/img/GAFB.jpg" class="gaf-logo-top" alt="GAF Logo">
        <h2 class="fw-bold mb-1 text-uppercase">Ghana Armed Forces</h2>
        <h5 class="text-uppercase mb-1">Recruitment Application Summary</h5>
        <h6 class="text-muted small fw-bold">2026 ENLISTMENT PHASE 1</h6>
    </div>

    <div class="top-summary-grid">
        <div class="passport-box">
            <?php if(!empty($_SESSION['passport_path'])): ?>
                <img src="<?php echo $_SESSION['passport_path']; ?>">
            <?php else: ?>
                <img src="assets/img/placeholder.jpg">
            <?php endif; ?>
        </div>

        <div class="summary-details">
            <div class="data-item mb-2">
                <span class="data-label">APPLICANT ID:</span> 
                <span class="data-value text-red"><?php echo $ref_no; ?></span>
            </div>
            <div class="data-item mb-2">
                <span class="data-label">CATEGORY:</span> 
                <span class="data-value"><?php echo $_SESSION['branch_choice']; ?></span>
            </div>
            <div class="data-item mb-2">
                <span class="data-label">SCREENING CENTER:</span> 
                <span class="data-value"><?php echo strtoupper($_SESSION['screening_center']); ?></span>
            </div>
            <div class="data-item mb-2">
                <span class="data-label">UNIT PREFERENCE:</span> 
                <span class="data-value"><?php echo strtoupper($_SESSION['unit_choice'] ?? 'GENERAL RECRUIT'); ?></span>
            </div>
            <div class="data-item mb-2">
                <span class="data-label">AGE:</span> 
                <span class="data-value"><?php echo $_SESSION['age']; ?> YEARS</span>
            </div>
            <div class="data-item">
                <span class="data-label">FINAL STATUS:</span> 
                <span class="data-value text-green">QUALIFIED</span>
            </div>
        </div>

        <div class="qr-box">
            <img src="<?php echo $qr_api; ?>">
        </div>
    </div>

    <div class="section-header">1. Applicant Bio Data</div>
    <div class="data-grid">
        <div class="data-item"><span class="data-label">SURNAME:</span> <span class="data-value"><?php echo $_SESSION['last_name']; ?></span></div>
        <div class="data-item"><span class="data-label">HOMETOWN REGION:</span> <span class="data-value"><?php echo strtoupper($_SESSION['hometown_region'] ?? 'N/A'); ?></span></div>
        
        <div class="data-item"><span class="data-label">FIRST NAME:</span> <span class="data-value"><?php echo $_SESSION['first_name']; ?></span></div>
        <div class="data-item"><span class="data-label">HOMETOWN DISTRICT:</span> <span class="data-value"><?php echo strtoupper($_SESSION['hometown_district'] ?? 'N/A'); ?></span></div>
        
        <div class="data-item"><span class="data-label">GENDER:</span> <span class="data-value"><?php echo substr($_SESSION['gender'], 0, 1); ?></span></div>
        <div class="data-item"><span class="data-label">HOMETOWN:</span> <span class="data-value"><?php echo strtoupper($_SESSION['hometown'] ?? 'N/A'); ?></span></div>
        
        <div class="data-item"><span class="data-label">DATE OF BIRTH:</span> <span class="data-value"><?php echo $_SESSION['dob']; ?></span></div>
        <div class="data-item"><span class="data-label">NATIONALITY:</span> <span class="data-value"><?php echo strtoupper($_SESSION['nationality'] ?? 'GHANAIAN'); ?></span></div>
        
        <div class="data-item"><span class="data-label">MARITAL STATUS:</span> <span class="data-value"><?php echo strtoupper($_SESSION['marital_status'] ?? 'SINGLE'); ?></span></div>
        <div class="data-item"><span class="data-label">PHONE NUMBER:</span> <span class="data-value"><?php echo $_SESSION['phone_number']; ?></span></div>
        
        <div class="data-item"><span class="data-label">EMAIL ADDRESS:</span> <span class="data-value" style="text-transform: lowercase;"><?php echo $_SESSION['email']; ?></span></div>
        <div class="data-item"><span class="data-label">HEIGHT / WEIGHT:</span> <span class="data-value"><?php echo $_SESSION['height']; ?> FT / <?php echo $_SESSION['weight']; ?> KG</span></div>
    </div>

    <div class="section-header">2. Academic Record (WASSCE)</div>
    <div class="p-3 mb-3" style="background: #f8f9fa; border: 1px solid #ddd;">
        <div class="d-flex justify-content-between border-bottom pb-2 mb-2">
            <div><span class="data-label">INSTITUTION:</span> <span class="data-value border-0"><?php echo $_SESSION['shs_name']; ?></span></div>
            <div><span class="data-label">INDEX NO:</span> <span class="data-value border-0"><?php echo $_SESSION['shs_index']; ?></span></div>
            <div><span class="data-label">COMPLETION YEAR:</span> <span class="data-value border-0"><?php echo $_SESSION['shs_year'] ?? 'N/A'; ?></span></div>
        </div>
        
        <div class="data-grid" style="row-gap: 5px;">
            <div class="data-item"><span class="data-label">ENGLISH LANGUAGE:</span> <span class="data-value"><?php echo $_SESSION['eng_grade']; ?></span></div>
            <div class="data-item"><span class="data-label">CORE MATHEMATICS:</span> <span class="data-value"><?php echo $_SESSION['math_grade']; ?></span></div>
            <?php for($i=1; $i<=4; $i++): ?>
                <?php if(isset($_SESSION["el_n_$i"])): ?>
                <div class="data-item">
                    <span class="data-label"><?php echo substr($_SESSION["el_n_$i"], 0, 20); ?>:</span> 
                    <span class="data-value"><?php echo $_SESSION["el_g_$i"]; ?></span>
                </div>
                <?php endif; ?>
            <?php endfor; ?>
        </div>
    </div>

    <div class="section-header">3. Official Declaration</div>
    <div class="declaration-text">
        I, <strong><?php echo $full_name; ?></strong>, DECLARE THAT ALL THE INFORMATION PROVIDED ON THIS FORM IS CORRECT TO THE BEST OF MY KNOWLEDGE. I FULLY UNDERSTAND THAT ANY FALSE STATEMENT, FORGERY, OR OMISSION MAY RENDER ME LIABLE TO IMMEDIATE DISQUALIFICATION AND CRIMINAL PROSECUTION BY THE GHANA ARMED FORCES.
    </div>

    <div class="signature-section">
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-label">Applicant's Signature & Date</div>
        </div>
        <div class="sig-box">
            <div class="sig-line"></div>
            <div class="sig-label">Official Command Seal</div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>